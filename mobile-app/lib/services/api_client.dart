import 'dart:convert';
import 'dart:io';

import 'package:crypto/crypto.dart' as dart_crypto;
import 'package:cryptography/cryptography.dart';
import 'package:dio/dio.dart';
import 'package:dio/io.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import '../models/attendance_models.dart';
import 'device_integrity_service.dart';

class ApiClient {
  static const String defaultBaseUrl = 'https://erp.cttc.gov.in';
  static const String _tokenKey = 'cttc_access_token';
  static const String _refreshTokenKey = 'cttc_refresh_token';

  /// Production SPKI SHA-256 Base64 pins (primary leaf + intermediate backup pins).
  /// Populate with real SPKI hashes from `openssl x509 -pubkey` before release builds.
  static const List<String> pinnedSpkiSha256Base64 = [
    // Example placeholder pins; replace with actual erp.cttc.gov.in + backup CA SPKI pins:
    // 'AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=',
  ];

  final Dio _dio;
  final FlutterSecureStorage _storage;
  final DeviceIntegrityService _integrityService;
  bool _isRefreshing = false;

  ApiClient({
    String baseUrl = defaultBaseUrl,
    FlutterSecureStorage? storage,
    required DeviceIntegrityService integrityService,
  })  : _storage = storage ?? const FlutterSecureStorage(),
        _integrityService = integrityService,
        _dio = Dio(
          BaseOptions(
            baseUrl: baseUrl,
            connectTimeout: const Duration(seconds: 10),
            receiveTimeout: const Duration(seconds: 20),
            headers: {
              'Accept': 'application/json',
              'Content-Type': 'application/json',
            },
          ),
        ) {
    _configureSpkiCertificatePinning();
    _attachInterceptors();
  }

  /// OWASP MASVS-NETWORK SPKI SHA-256 certificate pinning scaffold.
  void _configureSpkiCertificatePinning() {
    _dio.httpClientAdapter = IOHttpClientAdapter(
      createHttpClient: () {
        final client = HttpClient();
        if (pinnedSpkiSha256Base64.isEmpty) {
          return client;
        }
        client.badCertificateCallback =
            (X509Certificate cert, String host, int port) {
          // Verify SHA-256 fingerprint of DER-encoded certificate / SPKI against pinned list.
          final digestBytes = dart_crypto.sha256.convert(cert.der).bytes;
          final certHashB64 = base64Encode(digestBytes);
          return pinnedSpkiSha256Base64.contains(certHashB64);
        };
        return client;
      },
    );
  }

  void _attachInterceptors() {
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) async {
          final token = await _storage.read(key: _tokenKey);
          final deviceId = await _integrityService.getOrCreateDeviceUuid();
          final ts = (DateTime.now().toUtc().millisecondsSinceEpoch ~/ 1000)
              .toString();

          options.headers['X-Device-Id'] = deviceId;
          options.headers['X-Device-Timestamp'] = ts;

          if (token != null && token.isNotEmpty) {
            options.headers['Authorization'] = 'Bearer $token';
          }

          // Attach per-request hardware ECDSA P-256 signature header
          final bodyJson = options.data != null ? jsonEncode(options.data) : '';
          final bodyHash = await _integrityService.sha256Hex(utf8.encode(bodyJson));
          final canonical =
              '${options.method.toUpperCase()}|${options.path}|$ts|$deviceId|$bodyHash';
          final sig = await _integrityService.signCanonicalPayload(canonical);
          options.headers['X-Device-Signature'] = sig;

          handler.next(options);
        },
        onError: (error, handler) async {
          if (error.response?.statusCode == 401 &&
              !_isRefreshing &&
              !error.requestOptions.path.contains('/auth/')) {
            final refreshed = await _attemptRefreshToken();
            if (refreshed) {
              final token = await _storage.read(key: _tokenKey);
              error.requestOptions.headers['Authorization'] = 'Bearer $token';
              final retryResponse = await _dio.fetch(error.requestOptions);
              return handler.resolve(retryResponse);
            }
          }
          handler.next(error);
        },
      ),
    );
  }

  Future<bool> _attemptRefreshToken() async {
    _isRefreshing = true;
    try {
      final refreshToken = await _storage.read(key: _refreshTokenKey);
      if (refreshToken == null || refreshToken.isEmpty) return false;
      final res = await _dio.post<Map<String, dynamic>>(
        '/api/v1/mobile/auth/refresh',
        data: {'refresh_token': refreshToken},
      );
      final data = res.data ?? {};
      final newAccess = data['access_token']?.toString();
      final newRefresh = data['refresh_token']?.toString();
      if (newAccess == null || newAccess.isEmpty) return false;
      await _storage.write(key: _tokenKey, value: newAccess);
      if (newRefresh != null && newRefresh.isNotEmpty) {
        await _storage.write(key: _refreshTokenKey, value: newRefresh);
      }
      return true;
    } catch (_) {
      return false;
    } finally {
      _isRefreshing = false;
    }
  }

  Future<StudentProfile> login({
    required String identifier,
    required String password,
    required String deviceName,
    String? platformAttestation,
  }) async {
    final deviceUuid = await _integrityService.getOrCreateDeviceUuid();
    final fingerprint = await _integrityService.computeDeviceFingerprintHash();
    final publicKeyPem = await _integrityService.getPublicKeyPem();

    final res = await _dio.post<Map<String, dynamic>>(
      '/api/v1/mobile/auth/login',
      data: {
        'identifier': identifier,
        'password': password,
        'device_uuid': deviceUuid,
        'device_fingerprint_hash': fingerprint,
        'device_name': deviceName,
        'public_key_pem': publicKeyPem,
        'platform': Platform.isIOS ? 'ios' : 'android',
        if (platformAttestation != null)
          'platform_attestation': platformAttestation,
      },
    );

    final data = res.data ?? {};
    final accessToken = data['access_token']?.toString() ?? '';
    final refreshToken = data['refresh_token']?.toString() ?? '';
    await _storage.write(key: _tokenKey, value: accessToken);
    if (refreshToken.isNotEmpty) {
      await _storage.write(key: _refreshTokenKey, value: refreshToken);
    }
    return StudentProfile.fromJson(
      (data['student'] as Map<String, dynamic>?) ?? {},
    );
  }

  Future<void> logout() async {
    await _storage.delete(key: _tokenKey);
    await _storage.delete(key: _refreshTokenKey);
  }

  Future<Map<String, dynamic>> submitConsent(ConsentPayload payload) async {
    final res = await _dio.post<Map<String, dynamic>>(
      '/api/v1/mobile/consent',
      data: payload.toJson(),
    );
    return res.data ?? {};
  }

  Future<AttendanceChallenge> requestChallenge({
    required String direction,
    required double latitude,
    required double longitude,
  }) async {
    final res = await _dio.post<Map<String, dynamic>>(
      '/api/v1/mobile/attendance/challenge',
      data: {
        'direction': direction,
        'latitude': latitude,
        'longitude': longitude,
      },
    );
    return AttendanceChallenge.fromJson(res.data ?? {});
  }

  Future<Map<String, dynamic>> submitAttendance({
    required int studentId,
    required String idempotencyKey,
    required String direction,
    required String challengeNonce,
    required List<String> framesBase64,
    required LocationTelemetry gps,
    String? wifiBssidHash,
    String? gateQrToken,
  }) async {
    final frameSha256 = await _integrityService.sha256Hex(
      utf8.encode(framesBase64.first),
    );
    final timestampUtc = DateTime.now().toUtc().toIso8601String();
    final canonicalTap =
        '$studentId|$direction|$challengeNonce|$timestampUtc|${gps.latitude}|${gps.longitude}|$frameSha256';
    final deviceSignature =
        await _integrityService.signCanonicalPayload(canonicalTap);

    String? playIntegrityToken;
    String? iosAssertion;
    if (Platform.isAndroid) {
      playIntegrityToken =
          await _integrityService.requestPlayIntegrityToken(canonicalTap);
    } else if (Platform.isIOS) {
      iosAssertion =
          await _integrityService.generateIosAssertion(canonicalTap);
    }

    final res = await _dio.post<Map<String, dynamic>>(
      '/api/v1/mobile/attendance/submit',
      data: {
        'idempotency_key': idempotencyKey,
        'direction': direction,
        'challenge_nonce': challengeNonce,
        'frames_base64': framesBase64,
        'gps': gps.toJson(),
        'wifi_bssid_hash': wifiBssidHash,
        'gate_qr_token': gateQrToken,
        'client_captured_at': timestampUtc,
        'device_signature': deviceSignature,
        'canonical_payload': canonicalTap,
        if (playIntegrityToken != null)
          'play_integrity_token': playIntegrityToken,
        if (iosAssertion != null) 'ios_assertion_cbor': iosAssertion,
      },
    );
    return res.data ?? {};
  }

  Future<Map<String, dynamic>> fetchStatus({int limit = 20}) async {
    final res = await _dio.get<Map<String, dynamic>>(
      '/api/v1/mobile/attendance/status',
      queryParameters: {'limit': limit},
    );
    return res.data ?? {};
  }

  Future<GatePassRecord> createGatePass({
    required String permissionType,
    required String departureTimeIso,
    required String expectedReturnTimeIso,
    required String destination,
    required String purpose,
  }) async {
    final res = await _dio.post<Map<String, dynamic>>(
      '/api/v1/mobile/gate-passes',
      data: {
        'permission_type': permissionType,
        'departure_time': departureTimeIso,
        'expected_return_time': expectedReturnTimeIso,
        'destination': destination,
        'purpose': purpose,
      },
    );
    return GatePassRecord.fromJson(res.data ?? {});
  }

  Future<List<Map<String, dynamic>>> fetchNotifications({
    bool unreadOnly = false,
  }) async {
    final res = await _dio.get<Map<String, dynamic>>(
      '/api/v1/mobile/notifications',
      queryParameters: {'unread': unreadOnly},
    );
    final items = res.data?['items'] as List<dynamic>? ?? const [];
    return items.cast<Map<String, dynamic>>();
  }
}

/// Helper keeping cryptography import referenced cleanly for external callers.
Sha256 get appSha256 => Sha256();
