import 'dart:async';
import 'dart:convert';

import 'package:camera/camera.dart';
import 'package:flutter/material.dart';
import 'package:mobile_scanner/mobile_scanner.dart';
import 'package:permission_handler/permission_handler.dart';
import 'package:uuid/uuid.dart';

import '../models/attendance_models.dart';
import '../services/api_client.dart';
import '../services/device_integrity_service.dart';
import '../services/location_service.dart';

/// SCR-06: Mobile Attendance Screen
/// - 3-pill Pre-Flight Readiness Strip (GPS, Device Integrity, Server Nonce)
/// - OpenStreetMap flutter_map geofence display
/// - Randomized active/passive liveness instruction
/// - 3-frame burst capture + ECDSA hardware-bound submission
/// - mobile_scanner dynamic 30s Gate QR fallback when indoor GPS > 35m
class AttendanceCaptureScreen extends StatefulWidget {
  final ApiClient apiClient;
  final DeviceIntegrityService integrityService;
  final LocationService locationService;
  final StudentProfile student;
  final VoidCallback onCompleted;

  const AttendanceCaptureScreen({
    super.key,
    required this.apiClient,
    required this.integrityService,
    required this.locationService,
    required this.student,
    required this.onCompleted,
  });

  @override
  State<AttendanceCaptureScreen> createState() =>
      _AttendanceCaptureScreenState();
}

class _AttendanceCaptureScreenState extends State<AttendanceCaptureScreen> {
  final Uuid _uuid = const Uuid();
  final ApprovedGateZone _zone = ApprovedGateZone.defaultCttc();

  CameraController? _cameraController;
  LocationValidationResult? _gpsResult;
  DeviceSecuritySignals? _signals;
  AttendanceChallenge? _challenge;

  String? _gateQrToken;
  bool _initializing = true;
  bool _capturing = false;
  String? _statusMessage;
  String? _errorMessage;

  String get _targetDirection =>
      widget.student.currentMovementStatus.toUpperCase() == 'INSIDE'
          ? 'OUT'
          : 'IN';

  @override
  void initState() {
    super.initState();
    _runPreflight();
  }

  Future<void> _runPreflight() async {
    setState(() {
      _initializing = true;
      _errorMessage = null;
    });

    try {
      await Permission.camera.request();
      final signals = await widget.integrityService.checkDeviceSecuritySignals();
      final gps = await widget.locationService.captureAndValidate(zone: _zone);

      AttendanceChallenge? challenge;
      if (!signals.isCompromised) {
        final lat = gps.telemetry?.latitude ?? _zone.center.latitude;
        final lng = gps.telemetry?.longitude ?? _zone.center.longitude;
        challenge = await widget.apiClient.requestChallenge(
          direction: _targetDirection,
          latitude: lat,
          longitude: lng,
        );
      }

      final cameras = await availableCameras();
      final frontCam = cameras.firstWhere(
        (c) => c.lensDirection == CameraLensDirection.front,
        orElse: () => cameras.first,
      );
      final camCtrl = CameraController(
        frontCam,
        ResolutionPreset.high,
        enableAudio: false,
      );
      await camCtrl.initialize();

      if (!mounted) {
        await camCtrl.dispose();
        return;
      }
      setState(() {
        _signals = signals;
        _gpsResult = gps;
        _challenge = challenge;
        _cameraController = camCtrl;
      });
    } catch (e) {
      if (mounted) {
        setState(() => _errorMessage = 'Pre-flight setup failed: $e');
      }
    } finally {
      if (mounted) setState(() => _initializing = false);
    }
  }

  Future<void> _scanGateQrFallback() async {
    final scanned = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      builder: (ctx) => SizedBox(
        height: 360,
        child: Column(
          children: [
            const Padding(
              padding: EdgeInsets.all(12),
              child: Text(
                'Scan 30s Rotating Gate QR on Warden Desk',
                style: TextStyle(fontWeight: FontWeight.bold),
              ),
            ),
            Expanded(
              child: MobileScanner(
                onDetect: (capture) {
                  final code = capture.barcodes.firstOrNull?.rawValue;
                  if (code != null && code.isNotEmpty) {
                    Navigator.of(ctx).pop(code);
                  }
                },
              ),
            ),
          ],
        ),
      ),
    );
    if (scanned != null && mounted) {
      setState(() {
        _gateQrToken = scanned;
        _statusMessage = 'Gate QR token attached for indoor fallback.';
      });
    }
  }

  Future<void> _captureBurstAndSubmit() async {
    final cam = _cameraController;
    final challenge = _challenge;
    if (cam == null || !cam.value.isInitialized || challenge == null) return;

    final gpsValid = (_gpsResult?.valid ?? false) || _gateQrToken != null;
    if (!gpsValid) {
      setState(() {
        _errorMessage =
            'Move inside the hostel gate geofence (<= 35m GPS) or scan Gate QR.';
      });
      return;
    }

    setState(() {
      _capturing = true;
      _errorMessage = null;
      _statusMessage = 'Capturing 3-frame liveness burst...';
    });

    try {
      final List<String> framesB64 = [];
      for (int i = 0; i < 3; i++) {
        final xfile = await cam.takePicture();
        final bytes = await xfile.readAsBytes();
        framesB64.add(base64Encode(bytes));
        if (i < 2) {
          await Future<void>.delayed(const Duration(milliseconds: 220));
        }
      }

      setState(() => _statusMessage = 'Verifying liveness & identity...');

      final telemetry = _gpsResult?.telemetry ??
          LocationTelemetry(
            latitude: _zone.center.latitude,
            longitude: _zone.center.longitude,
            accuracyMeters: 25.0,
            altitudeMeters: 0.0,
            speedMps: 0.0,
            isMocked: false,
            provider: 'gate_qr',
            locationAgeMs: 0,
            capturedAtUtc: DateTime.now().toUtc(),
          );

      final result = await widget.apiClient.submitAttendance(
        studentId: widget.student.id,
        idempotencyKey: _uuid.v4(),
        direction: _targetDirection,
        challengeNonce: challenge.challengeNonce,
        framesBase64: framesB64,
        gps: telemetry,
        gateQrToken: _gateQrToken,
      );

      if (!mounted) return;
      await showDialog<void>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: Text('Marked $_targetDirection Successfully'),
          content: Text(
            'Transaction #${result['transaction_id'] ?? '-'}\n'
            'Status: ${result['current_status'] ?? '-'}\n'
            'Occurred At: ${result['occurred_at'] ?? 'Just now'}',
          ),
          actions: [
            FilledButton(
              onPressed: () => Navigator.of(ctx).pop(),
              child: const Text('Done'),
            ),
          ],
        ),
      );
      widget.onCompleted();
    } catch (e) {
      if (mounted) {
        setState(() => _errorMessage = 'Attendance submission failed: $e');
      }
    } finally {
      if (mounted) {
        setState(() {
          _capturing = false;
          _statusMessage = null;
        });
      }
    }
  }

  @override
  void dispose() {
    _cameraController?.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final gpsOk = (_gpsResult?.valid ?? false) || _gateQrToken != null;
    final deviceOk = _signals != null && !_signals!.isCompromised;
    final nonceOk = _challenge != null;

    return Scaffold(
      appBar: AppBar(title: Text('Mark $_targetDirection Attendance')),
      body: _initializing
          ? const Center(child: CircularProgressIndicator())
          : SingleChildScrollView(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  // Pre-Flight Readiness Strip
                  Wrap(
                    spacing: 8,
                    runSpacing: 6,
                    children: [
                      _ReadinessPill(
                        label: _gateQrToken != null
                            ? 'Gate QR: Ready'
                            : (gpsOk ? 'GPS: Inside Zone' : 'GPS: Check Zone'),
                        ok: gpsOk,
                      ),
                      _ReadinessPill(
                        label: deviceOk ? 'Device: Attested' : 'Device: Blocked',
                        ok: deviceOk,
                      ),
                      _ReadinessPill(
                        label: nonceOk
                            ? 'Nonce: ${_challenge!.challengeType}'
                            : 'Nonce: Pending',
                        ok: nonceOk,
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  OsmGeofenceMapWidget(
                    zone: _zone,
                    studentPosition: _gpsResult?.telemetry?.latLng,
                    height: 140,
                  ),
                  const SizedBox(height: 10),
                  Container(
                    padding: const EdgeInsets.all(10),
                    decoration: BoxDecoration(
                      color: Colors.teal.shade50,
                      borderRadius: BorderRadius.circular(10),
                    ),
                    child: Text(
                      _challenge?.instructionText ??
                          'Look straight at the camera.',
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontWeight: FontWeight.w600),
                    ),
                  ),
                  const SizedBox(height: 10),
                  if (_cameraController != null &&
                      _cameraController!.value.isInitialized)
                    ClipRRect(
                      borderRadius: BorderRadius.circular(16),
                      child: AspectRatio(
                        aspectRatio: 3 / 4,
                        child: Stack(
                          fit: StackFit.expand,
                          children: [
                            CameraPreview(_cameraController!),
                            Center(
                              child: Container(
                                width: 210,
                                height: 270,
                                decoration: BoxDecoration(
                                  border: Border.all(
                                    color: Colors.tealAccent,
                                    width: 3,
                                  ),
                                  borderRadius: BorderRadius.circular(140),
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  if (_statusMessage != null) ...[
                    const SizedBox(height: 10),
                    Text(_statusMessage!, textAlign: TextAlign.center),
                  ],
                  if (_errorMessage != null) ...[
                    const SizedBox(height: 10),
                    Text(
                      _errorMessage!,
                      style: const TextStyle(color: Colors.red),
                    ),
                  ],
                  const SizedBox(height: 12),
                  FilledButton.icon(
                    onPressed: _capturing ? null : _captureBurstAndSubmit,
                    icon: const Icon(Icons.camera_alt),
                    label: Text(
                      _capturing
                          ? 'Submitting...'
                          : 'Capture 3-Frame Burst & Mark $_targetDirection',
                    ),
                    style: FilledButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                  ),
                  const SizedBox(height: 8),
                  if (!(_gpsResult?.valid ?? false))
                    OutlinedButton.icon(
                      onPressed: _scanGateQrFallback,
                      icon: const Icon(Icons.qr_code_scanner),
                      label: const Text('Weak GPS? Scan Dynamic Desk Gate QR'),
                    ),
                ],
              ),
            ),
    );
  }
}

class _ReadinessPill extends StatelessWidget {
  final String label;
  final bool ok;

  const _ReadinessPill({required this.label, required this.ok});

  @override
  Widget build(BuildContext context) {
    return Chip(
      avatar: Icon(
        ok ? Icons.check_circle : Icons.warning_amber,
        size: 16,
        color: ok ? Colors.teal : Colors.orange,
      ),
      label: Text(label, style: const TextStyle(fontSize: 12)),
    );
  }
}
