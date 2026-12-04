import 'dart:io';

import 'package:flutter/material.dart';

import '../models/attendance_models.dart';
import '../services/api_client.dart';
import '../services/device_integrity_service.dart';

class LoginScreen extends StatefulWidget {
  final ApiClient apiClient;
  final DeviceIntegrityService integrityService;
  final void Function(StudentProfile profile) onAuthenticated;

  const LoginScreen({
    super.key,
    required this.apiClient,
    required this.integrityService,
    required this.onAuthenticated,
  });

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  final _identifierCtrl = TextEditingController();
  final _passwordCtrl = TextEditingController();

  bool _loading = false;
  bool _obscure = true;
  String? _error;
  DeviceSecuritySignals? _signals;

  @override
  void initState() {
    super.initState();
    _prepareDevice();
  }

  Future<void> _prepareDevice() async {
    await widget.integrityService.warmUpPlatformAttestation();
    final sigs = await widget.integrityService.checkDeviceSecuritySignals();
    if (mounted) {
      setState(() => _signals = sigs);
    }
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;

    if (_signals != null && _signals!.isCompromised) {
      setState(() {
        _error =
            'Device integrity check failed (root/jailbreak or mock location app active). Report to Warden Desk Terminal.';
      });
      return;
    }

    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      final deviceName = Platform.isIOS
          ? 'CTTC-iOS-Student-Device'
          : 'CTTC-Android-Student-Device';
      final profile = await widget.apiClient.login(
        identifier: _identifierCtrl.text.trim(),
        password: _passwordCtrl.text,
        deviceName: deviceName,
      );
      if (!mounted) return;
      widget.onAuthenticated(profile);
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = 'Sign-in failed: $e');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  void dispose() {
    _identifierCtrl.dispose();
    _passwordCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final signalsOk = _signals == null || !_signals!.isCompromised;
    return Scaffold(
      body: SafeArea(
        child: Center(
          child: SingleChildScrollView(
            padding: const EdgeInsets.all(24),
            child: ConstrainedBox(
              constraints: const BoxConstraints(maxWidth: 420),
              child: Form(
                key: _formKey,
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Icon(Icons.verified_user, size: 56, color: Colors.teal),
                    const SizedBox(height: 12),
                    Text(
                      'CTTC Hostel Attendance',
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.headlineSmall?.copyWith(
                            fontWeight: FontWeight.bold,
                          ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      'erp.cttc.gov.in — Hardware-Bound Student Sign-In',
                      textAlign: TextAlign.center,
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                    const SizedBox(height: 24),
                    Container(
                      padding: const EdgeInsets.all(12),
                      decoration: BoxDecoration(
                        color: signalsOk
                            ? Colors.teal.withValues(alpha: 0.08)
                            : Colors.red.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(
                          color: signalsOk ? Colors.teal : Colors.red,
                        ),
                      ),
                      child: Row(
                        children: [
                          Icon(
                            signalsOk ? Icons.shield_outlined : Icons.gpp_bad,
                            color: signalsOk ? Colors.teal : Colors.red,
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Text(
                              signalsOk
                                  ? 'ECDSA P-256 device binding & integrity attestation ready'
                                  : 'Root / Jailbreak / Mock GPS detected — self-attendance blocked',
                              style: const TextStyle(fontSize: 12.5),
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(height: 20),
                    TextFormField(
                      controller: _identifierCtrl,
                      decoration: const InputDecoration(
                        labelText: 'Roll Number / CTTC Username / Email',
                        prefixIcon: Icon(Icons.badge_outlined),
                        border: OutlineInputBorder(),
                      ),
                      validator: (v) =>
                          (v == null || v.trim().isEmpty) ? 'Required' : null,
                    ),
                    const SizedBox(height: 14),
                    TextFormField(
                      controller: _passwordCtrl,
                      obscureText: _obscure,
                      decoration: InputDecoration(
                        labelText: 'ERP Password',
                        prefixIcon: const Icon(Icons.lock_outline),
                        border: const OutlineInputBorder(),
                        suffixIcon: IconButton(
                          icon: Icon(
                            _obscure ? Icons.visibility : Icons.visibility_off,
                          ),
                          onPressed: () => setState(() => _obscure = !_obscure),
                        ),
                      ),
                      validator: (v) =>
                          (v == null || v.isEmpty) ? 'Required' : null,
                    ),
                    if (_error != null) ...[
                      const SizedBox(height: 12),
                      Text(
                        _error!,
                        style: const TextStyle(color: Colors.red, fontSize: 13),
                      ),
                    ],
                    const SizedBox(height: 20),
                    FilledButton.icon(
                      onPressed: _loading ? null : _submit,
                      icon: _loading
                          ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                          : const Icon(Icons.login),
                      label: Text(_loading ? 'Binding Device...' : 'Sign In & Bind Device'),
                      style: FilledButton.styleFrom(
                        padding: const EdgeInsets.symmetric(vertical: 14),
                      ),
                    ),
                    const SizedBox(height: 12),
                    const Text(
                      'Note: Only 1 active mobile device may be bound per student. Switching phones requires Warden approval.',
                      textAlign: TextAlign.center,
                      style: TextStyle(fontSize: 11.5, color: Colors.black54),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ),
      ),
    );
  }
}
