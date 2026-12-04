import 'package:flutter/material.dart';

import '../models/attendance_models.dart';
import '../services/api_client.dart';

/// DPDP Act 2023 & DPDP Rules 2025 Itemized Notice + Unbundled Consent + <18 Guardian Gate.
class ConsentScreen extends StatefulWidget {
  final ApiClient apiClient;
  final StudentProfile student;
  final VoidCallback onConsentSaved;

  const ConsentScreen({
    super.key,
    required this.apiClient,
    required this.student,
    required this.onConsentSaved,
  });

  @override
  State<ConsentScreen> createState() => _ConsentScreenState();
}

class _ConsentScreenState extends State<ConsentScreen> {
  bool _biometricOptIn = true;
  bool _gpsOptIn = true;
  bool _parentAlertsOptIn = true;
  final _guardianOtpCtrl = TextEditingController();

  bool _submitting = false;
  String? _error;

  @override
  void dispose() {
    _guardianOtpCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit({required bool useNonBiometricPinFallback}) async {
    if (widget.student.isMinor &&
        !useNonBiometricPinFallback &&
        _guardianOtpCtrl.text.trim().isEmpty) {
      setState(() {
        _error =
            'DPDP Section 9 requires Verifiable Parent/Guardian Consent OTP for students under 18.';
      });
      return;
    }

    setState(() {
      _submitting = true;
      _error = null;
    });

    try {
      await widget.apiClient.submitConsent(
        ConsentPayload(
          biometricOptIn: useNonBiometricPinFallback ? false : _biometricOptIn,
          gpsOptIn: useNonBiometricPinFallback ? false : _gpsOptIn,
          parentAlertsOptIn: _parentAlertsOptIn,
          guardianOtpToken:
              widget.student.isMinor ? _guardianOtpCtrl.text.trim() : null,
        ),
      );
      if (!mounted) return;
      widget.onConsentSaved();
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = 'Failed to record consent: $e');
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Privacy & DPDP Consent (v1.2-2026)')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Card(
              color: Colors.teal.shade50,
              child: const Padding(
                padding: EdgeInsets.all(14),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Itemized Privacy Notice (DPDP Act, 2023 Sec. 5 & Rule 3)',
                      style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
                    ),
                    SizedBox(height: 8),
                    Text(
                      '• Data Fiduciary: Central Tool Room & Training Centre (CTTC), Bhubaneswar.\n'
                      '• Purpose: Hostel IN/OUT safety attendance, curfew monitoring, and verified guardian alerts.\n'
                      '• Biometric Storage: Encrypted 128-D mathematical face vectors (OpenCV SFace, self-hosted). Zero external cloud AI APIs.\n'
                      '• Location Minimization: GPS is sampled ONLY at tap time — zero background tracking.\n'
                      '• Retention & Rights: Biometric vectors are erased within 7 days of hostel exit or consent withdrawal. Grievance Officer: gro@cttc.gov.in.',
                      style: TextStyle(fontSize: 13, height: 1.4),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 14),
            if (widget.student.isMinor)
              Card(
                color: Colors.amber.shade50,
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      const Row(
                        children: [
                          Icon(Icons.family_restroom, color: Colors.deepOrange),
                          SizedBox(width: 8),
                          Expanded(
                            child: Text(
                              'Under-18 Guardian Consent Gate (DPDP Section 9)',
                              style: TextStyle(fontWeight: FontWeight.bold),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      const Text(
                        'Your DOB indicates you are under 18. Enter the verification OTP/token approved by your verified parent/guardian in the CTTC Parent Portal.',
                        style: TextStyle(fontSize: 12.5),
                      ),
                      const SizedBox(height: 10),
                      TextField(
                        controller: _guardianOtpCtrl,
                        decoration: const InputDecoration(
                          labelText: 'Guardian Verification OTP / Token',
                          border: OutlineInputBorder(),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            const SizedBox(height: 10),
            const Text(
              'Unbundled Consent Choices',
              style: TextStyle(fontWeight: FontWeight.bold, fontSize: 15),
            ),
            SwitchListTile(
              value: _biometricOptIn,
              onChanged: (v) => setState(() => _biometricOptIn = v),
              title: const Text('1. Facial Biometric Authentication'),
              subtitle: const Text(
                'Extract encrypted 128-D embedding & liveness check for IN/OUT verification.',
              ),
            ),
            SwitchListTile(
              value: _gpsOptIn,
              onChanged: (v) => setState(() => _gpsOptIn = v),
              title: const Text('2. Moment-of-Tap GPS Geofence Check'),
              subtitle: const Text(
                'Verify hostel gate proximity only when you press Mark IN / OUT.',
              ),
            ),
            SwitchListTile(
              value: _parentAlertsOptIn,
              onChanged: (v) => setState(() => _parentAlertsOptIn = v),
              title: const Text('3. Parent / Guardian Movement Alerts'),
              subtitle: const Text(
                'Send IN/OUT & late return alerts to your verified parent.',
              ),
            ),
            if (_error != null) ...[
              const SizedBox(height: 10),
              Text(_error!, style: const TextStyle(color: Colors.red)),
            ],
            const SizedBox(height: 16),
            FilledButton.icon(
              onPressed: _submitting
                  ? null
                  : () => _submit(useNonBiometricPinFallback: false),
              icon: const Icon(Icons.check_circle_outline),
              label: Text(
                _submitting ? 'Saving Consent...' : 'Confirm & Continue',
              ),
            ),
            const SizedBox(height: 10),
            OutlinedButton.icon(
              onPressed: _submitting
                  ? null
                  : () => _submit(useNonBiometricPinFallback: true),
              icon: const Icon(Icons.pin_outlined),
              label: const Text(
                'Use Non-Biometric Alternative (RFID + 6-Digit PIN at Desk)',
              ),
            ),
          ],
        ),
      ),
    );
  }
}
