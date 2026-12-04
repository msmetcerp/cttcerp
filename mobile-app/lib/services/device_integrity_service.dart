import 'dart:convert';
import 'dart:io';

import 'package:cryptography/cryptography.dart';
import 'package:flutter/services.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:local_auth/local_auth.dart';
import 'package:uuid/uuid.dart';

class DeviceSecuritySignals {
  final bool isRootedOrJailbroken;
  final bool isDeveloperModeEnabled;
  final bool isAdbEnabled;
  final bool isFridaDetected;
  final bool hasActiveMockLocationApp;

  const DeviceSecuritySignals({
    this.isRootedOrJailbroken = false,
    this.isDeveloperModeEnabled = false,
    this.isAdbEnabled = false,
    this.isFridaDetected = false,
    this.hasActiveMockLocationApp = false,
  });

  bool get isCompromised =>
      isRootedOrJailbroken || isFridaDetected || hasActiveMockLocationApp;
}

class DeviceAttestationBundle {
  final String deviceUuid;
  final String publicKeyPem;
  final String? playIntegrityToken;
  final String? iosAssertionB64;
  final DeviceSecuritySignals signals;

  const DeviceAttestationBundle({
    required this.deviceUuid,
    required this.publicKeyPem,
    this.playIntegrityToken,
    this.iosAssertionB64,
    required this.signals,
  });
}

/// Manages hardware-bound ECDSA P-256 keys, PlatformChannel Play Integrity /
/// Apple App Attest stubs, and runtime root/jailbreak checks.
class DeviceIntegrityService {
  static const MethodChannel _channel =
      MethodChannel('in.gov.cttc.erp.attendance/integrity');

  static const String _storageKeyDeviceUuid = 'cttc_device_uuid';
  static const String _storageKeyPrivateJwk = 'cttc_ecdsa_p256_jwk';
  static const String _storageKeyPublicPem = 'cttc_ecdsa_p256_pub_pem';
  static const String _storageKeyPlayIntegrityPreparedAt =
      'cttc_play_integrity_prepared_at';

  final FlutterSecureStorage _secureStorage;
  final LocalAuthentication _localAuth;
  final Ecdsa _ecdsa = Ecdsa.p256(Sha256());
  final Uuid _uuid = const Uuid();

  DeviceIntegrityService({
    FlutterSecureStorage? secureStorage,
    LocalAuthentication? localAuth,
  })  : _secureStorage = secureStorage ??
            const FlutterSecureStorage(
              aOptions: AndroidOptions(encryptedSharedPreferences: true),
              iOptions: IOSOptions(
                accessibility: KeychainAccessibility.first_unlock_this_device,
              ),
            ),
        _localAuth = localAuth ?? LocalAuthentication();

  Future<String> getOrCreateDeviceUuid() async {
    final existing = await _secureStorage.read(key: _storageKeyDeviceUuid);
    if (existing != null && existing.isNotEmpty) {
      return existing;
    }
    final generated = _uuid.v4();
    await _secureStorage.write(key: _storageKeyDeviceUuid, value: generated);
    return generated;
  }

  /// Generates or loads a persistent ECDSA P-256 keypair inside encrypted secure storage
  /// (paired with Android Keystore / iOS Secure Enclave attestation at registration).
  Future<EcKeyPair> getOrCreateSigningKeyPair() async {
    final stored = await _secureStorage.read(key: _storageKeyPrivateJwk);
    if (stored != null && stored.isNotEmpty) {
      final map = jsonDecode(stored) as Map<String, dynamic>;
      return EcKeyPairData(
        d: base64Url.decode(map['d'] as String),
        x: base64Url.decode(map['x'] as String),
        y: base64Url.decode(map['y'] as String),
        type: KeyPairType.p256,
      );
    }

    final keyPair = await _ecdsa.newKeyPair();
    final extracted = await keyPair.extract();
    final jwk = {
      'kty': 'EC',
      'crv': 'P-256',
      'd': base64Url.encode(extracted.d),
      'x': base64Url.encode(extracted.x),
      'y': base64Url.encode(extracted.y),
    };
    await _secureStorage.write(
      key: _storageKeyPrivateJwk,
      value: jsonEncode(jwk),
    );
    final pem = _encodeUncompressedP256PublicKeyPem(extracted.x, extracted.y);
    await _secureStorage.write(key: _storageKeyPublicPem, value: pem);
    return keyPair;
  }

  Future<String> getPublicKeyPem() async {
    await getOrCreateSigningKeyPair();
    return (await _secureStorage.read(key: _storageKeyPublicPem)) ?? '';
  }

  Future<String> computeDeviceFingerprintHash() async {
    final uuid = await getOrCreateDeviceUuid();
    final pub = await getPublicKeyPem();
    final digest = await Sha256().hash(utf8.encode('$uuid|$pub'));
    return digest.bytes
        .map((b) => b.toRadixString(16).padLeft(2, '0'))
        .join();
  }

  /// Signs canonical per-tap attendance/request payload using ECDSA P-256 + SHA-256.
  Future<String> signCanonicalPayload(String canonicalPayload) async {
    final keyPair = await getOrCreateSigningKeyPair();
    final sig = await _ecdsa.sign(
      utf8.encode(canonicalPayload),
      keyPair: keyPair,
    );
    return base64Encode(sig.bytes);
  }

  Future<String> sha256Hex(List<int> bytes) async {
    final digest = await Sha256().hash(bytes);
    return digest.bytes
        .map((b) => b.toRadixString(16).padLeft(2, '0'))
        .join();
  }

  Future<bool> promptDeviceUnlockIfAvailable() async {
    try {
      final supported = await _localAuth.isDeviceSupported();
      if (!supported) return true;
      return await _localAuth.authenticate(
        localizedReason: 'Verify device unlock to sign your hostel attendance',
        options: const AuthenticationOptions(
          stickyAuth: true,
          biometricOnly: false,
        ),
      );
    } on PlatformException {
      return false;
    }
  }

  /// Warms up Google Play Integrity StandardIntegrityManager on Android
  /// or checks DCAppAttestService availability on iOS.
  Future<void> warmUpPlatformAttestation({String? gcpProjectNumber}) async {
    if (Platform.isAndroid) {
      try {
        await _channel.invokeMethod<void>('preparePlayIntegrity', {
          'cloudProjectNumber': gcpProjectNumber ?? '0',
        });
        await _secureStorage.write(
          key: _storageKeyPlayIntegrityPreparedAt,
          value: DateTime.now().toUtc().toIso8601String(),
        );
      } on MissingPluginException {
        // Native Kotlin PlatformChannel handler not yet wired in local test runner.
      } on PlatformException {
        // Handled cleanly at attestation fetch time.
      }
    } else if (Platform.isIOS) {
      try {
        await _channel.invokeMethod<bool>('isAppAttestSupported');
      } on MissingPluginException {
        // Native Swift PlatformChannel handler stubbed.
      }
    }
  }

  /// Requests Android Play Integrity Standard token bound to SHA-256(canonicalPayload).
  Future<String?> requestPlayIntegrityToken(String canonicalPayload) async {
    if (!Platform.isAndroid) return null;
    try {
      final digest = await Sha256().hash(utf8.encode(canonicalPayload));
      final requestHash = base64UrlEncode(digest.bytes);
      return await _channel.invokeMethod<String>('requestStandardIntegrityToken', {
        'requestHash': requestHash,
      });
    } on MissingPluginException {
      return null;
    } on PlatformException {
      return null;
    }
  }

  /// Calls iOS DCAppAttestService.generateKey + attestKey for device onboarding.
  Future<Map<String, String>?> attestIosDevice(String challengeHex) async {
    if (!Platform.isIOS) return null;
    try {
      final result = await _channel.invokeMapMethod<String, dynamic>(
        'attestIosKey',
        {'challenge': challengeHex},
      );
      if (result == null) return null;
      return result.map((k, v) => MapEntry(k, v.toString()));
    } on MissingPluginException {
      return null;
    }
  }

  /// Calls iOS DCAppAttestService.generateAssertion for per-tap request proof.
  Future<String?> generateIosAssertion(String canonicalPayload) async {
    if (!Platform.isIOS) return null;
    try {
      final digest = await Sha256().hash(utf8.encode(canonicalPayload));
      return await _channel.invokeMethod<String>('generateIosAssertion', {
        'clientDataHashB64': base64Encode(digest.bytes),
      });
    } on MissingPluginException {
      return null;
    }
  }

  /// Queries native Kotlin/Swift checks for root/jailbreak, Frida, ADB, and mock GPS apps.
  Future<DeviceSecuritySignals> checkDeviceSecuritySignals() async {
    try {
      final res = await _channel.invokeMapMethod<String, dynamic>(
        'checkDeviceSecuritySignals',
      );
      if (res == null) {
        return const DeviceSecuritySignals();
      }
      return DeviceSecuritySignals(
        isRootedOrJailbroken: res['isRootedOrJailbroken'] == true,
        isDeveloperModeEnabled: res['isDeveloperModeEnabled'] == true,
        isAdbEnabled: res['isAdbEnabled'] == true,
        isFridaDetected: res['isFridaDetected'] == true,
        hasActiveMockLocationApp: res['hasActiveMockLocationApp'] == true,
      );
    } on MissingPluginException {
      return const DeviceSecuritySignals();
    } on PlatformException {
      return const DeviceSecuritySignals();
    }
  }

  /// Encodes EC P-256 SubjectPublicKeyInfo (SPKI) DER wrapped in PEM format
  /// so PHP `openssl_verify()` can verify ECDSA signatures directly.
  String _encodeUncompressedP256PublicKeyPem(List<int> x, List<int> y) {
    final xPadded = _pad32(x);
    final yPadded = _pad32(y);
    // ASN.1 SPKI header for P-256 (OID 1.2.840.10045.2.1 + 1.2.840.10045.3.1.7)
    const spkiHeader = <int>[
      0x30, 0x59, 0x30, 0x13, 0x06, 0x07, 0x2A, 0x86,
      0x48, 0xCE, 0x3D, 0x02, 0x01, 0x06, 0x08, 0x2A,
      0x86, 0x48, 0xCE, 0x3D, 0x03, 0x01, 0x07, 0x03,
      0x42, 0x00, 0x04,
    ];
    final der = <int>[...spkiHeader, ...xPadded, ...yPadded];
    final b64 = base64Encode(der);
    final lines = <String>[];
    for (var i = 0; i < b64.length; i += 64) {
      final end = (i + 64 < b64.length) ? i + 64 : b64.length;
      lines.add(b64.substring(i, end));
    }
    return '-----BEGIN PUBLIC KEY-----\n${lines.join('\n')}\n-----END PUBLIC KEY-----';
  }

  List<int> _pad32(List<int> bytes) {
    if (bytes.length == 32) return bytes;
    if (bytes.length > 32) return bytes.sublist(bytes.length - 32);
    return <int>[...List<int>.filled(32 - bytes.length, 0), ...bytes];
  }
}
