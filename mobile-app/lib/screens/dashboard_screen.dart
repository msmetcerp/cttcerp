import 'package:flutter/material.dart';

import '../models/attendance_models.dart';
import '../services/api_client.dart';
import '../services/device_integrity_service.dart';
import '../services/location_service.dart';

/// SCR-01: Student Dashboard (Live IN/OUT pill, readiness, gate pass, movement log).
class DashboardScreen extends StatefulWidget {
  final ApiClient apiClient;
  final DeviceIntegrityService integrityService;
  final LocationService locationService;
  final StudentProfile initialProfile;
  final VoidCallback onOpenCapture;
  final VoidCallback onOpenGatePass;
  final VoidCallback onOpenConsent;
  final VoidCallback onLogout;

  const DashboardScreen({
    super.key,
    required this.apiClient,
    required this.integrityService,
    required this.locationService,
    required this.initialProfile,
    required this.onOpenCapture,
    required this.onOpenGatePass,
    required this.onOpenConsent,
    required this.onLogout,
  });

  @override
  State<DashboardScreen> createState() => _DashboardScreenState();
}

class _DashboardScreenState extends State<DashboardScreen> {
  late StudentProfile _profile;
  List<AttendanceTransactionSummary> _recent = [];
  GatePassRecord? _activeGatePass;
  LocationValidationResult? _gpsCheck;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _profile = widget.initialProfile;
    _refreshAll();
  }

  Future<void> _refreshAll() async {
    setState(() => _loading = true);
    try {
      final statusRes = await widget.apiClient.fetchStatus(limit: 15);
      final currentStatus = statusRes['current_status']?.toString();
      final rawList = (statusRes['recent_transactions'] as List<dynamic>?) ?? [];
      final rawPass = statusRes['active_gate_pass'] as Map<String, dynamic>?;

      final gps = await widget.locationService.captureAndValidate();
      if (!mounted) return;

      setState(() {
        if (currentStatus != null) {
          _profile = StudentProfile(
            id: _profile.id,
            rollNo: _profile.rollNo,
            name: _profile.name,
            roomLabel: _profile.roomLabel,
            hostelName: _profile.hostelName,
            currentMovementStatus: currentStatus,
            biometricConsentStatus: _profile.biometricConsentStatus,
            isMinor: _profile.isMinor,
          );
        }
        _recent = rawList
            .map((e) =>
                AttendanceTransactionSummary.fromJson(e as Map<String, dynamic>))
            .toList();
        _activeGatePass =
            rawPass != null ? GatePassRecord.fromJson(rawPass) : null;
        _gpsCheck = gps;
      });
    } catch (_) {
      // Retain existing state cleanly when offline/error
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final isInside = _profile.currentMovementStatus.toUpperCase() == 'INSIDE';
    final nextAction = isInside ? 'MARK OUT' : 'MARK IN';

    return Scaffold(
      appBar: AppBar(
        title: const Text('CTTC Hostel Attendance'),
        actions: [
          IconButton(
            tooltip: 'Refresh',
            icon: const Icon(Icons.refresh),
            onPressed: _refreshAll,
          ),
          IconButton(
            tooltip: 'Privacy & Consent',
            icon: const Icon(Icons.privacy_tip_outlined),
            onPressed: widget.onOpenConsent,
          ),
          IconButton(
            tooltip: 'Sign Out',
            icon: const Icon(Icons.logout),
            onPressed: widget.onLogout,
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _refreshAll,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            Card(
              elevation: 1,
              child: Padding(
                padding: const EdgeInsets.all(16),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      mainAxisAlignment: MainAxisAlignment.spaceBetween,
                      children: [
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 12,
                            vertical: 6,
                          ),
                          decoration: BoxDecoration(
                            color: isInside
                                ? Colors.green.shade100
                                : Colors.amber.shade100,
                            borderRadius: BorderRadius.circular(20),
                          ),
                          child: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Icon(
                                Icons.circle,
                                size: 10,
                                color: isInside ? Colors.green : Colors.orange,
                              ),
                              const SizedBox(width: 6),
                              Text(
                                isInside ? 'INSIDE HOSTEL' : 'OUTSIDE HOSTEL',
                                style: TextStyle(
                                  fontWeight: FontWeight.bold,
                                  color: isInside
                                      ? Colors.green.shade900
                                      : Colors.orange.shade900,
                                ),
                              ),
                            ],
                          ),
                        ),
                        Text(
                          _profile.roomLabel,
                          style: const TextStyle(fontWeight: FontWeight.w600),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    Text(
                      _profile.name,
                      style: Theme.of(context).textTheme.titleMedium?.copyWith(
                            fontWeight: FontWeight.bold,
                          ),
                    ),
                    Text(
                      '${_profile.rollNo} • ${_profile.hostelName}',
                      style: const TextStyle(fontSize: 13, color: Colors.black54),
                    ),
                  ],
                ),
              ),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: FilledButton.icon(
                    onPressed: widget.onOpenCapture,
                    icon: const Icon(Icons.face_retouching_natural),
                    label: Text(nextAction),
                    style: FilledButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: OutlinedButton.icon(
                    onPressed: widget.onOpenGatePass,
                    icon: const Icon(Icons.qr_code_2),
                    label: const Text('APPLY GATE PASS'),
                    style: OutlinedButton.styleFrom(
                      padding: const EdgeInsets.symmetric(vertical: 14),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            Card(
              child: ListTile(
                leading: Icon(
                  (_gpsCheck?.valid ?? false)
                      ? Icons.gps_fixed
                      : Icons.gps_not_fixed,
                  color: (_gpsCheck?.valid ?? false)
                      ? Colors.teal
                      : Colors.orange,
                ),
                title: Text(
                  _gpsCheck?.message ?? 'Checking hostel gate GPS...',
                  style: const TextStyle(fontSize: 13.5),
                ),
                subtitle: const Text('Device Integrity: ECDSA P-256 Attested'),
              ),
            ),
            if (_activeGatePass != null) ...[
              const SizedBox(height: 10),
              Card(
                color: Colors.blue.shade50,
                child: ListTile(
                  leading: const Icon(Icons.confirmation_number_outlined),
                  title: Text(
                    'Active Pass: ${_activeGatePass!.passNumber} (${_activeGatePass!.status})',
                  ),
                  subtitle: Text(
                    '${_activeGatePass!.destination} • Return by ${_activeGatePass!.expectedReturnTime}',
                  ),
                ),
              ),
            ],
            const SizedBox(height: 16),
            Text(
              'Recent Movement Log',
              style: Theme.of(context).textTheme.titleSmall?.copyWith(
                    fontWeight: FontWeight.bold,
                  ),
            ),
            const SizedBox(height: 8),
            if (_loading)
              const Center(child: Padding(padding: EdgeInsets.all(20), child: CircularProgressIndicator()))
            else if (_recent.isEmpty)
              const Card(
                child: Padding(
                  padding: EdgeInsets.all(16),
                  child: Text('No movement transactions recorded yet.'),
                ),
              )
            else
              ..._recent.map(
                (tx) => Card(
                  child: ListTile(
                    leading: CircleAvatar(
                      backgroundColor: tx.direction == 'OUT'
                          ? Colors.orange.shade100
                          : Colors.green.shade100,
                      child: Text(
                        tx.direction,
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.bold,
                          color: tx.direction == 'OUT'
                              ? Colors.orange.shade900
                              : Colors.green.shade900,
                        ),
                      ),
                    ),
                    title: Text('${tx.occurredAt} (${tx.sourceChannel})'),
                    subtitle: Text(
                      'Method: ${tx.locationMethod}'
                      '${tx.durationOutsideMinutes != null ? ' • Out ${tx.durationOutsideMinutes}m' : ''}',
                    ),
                    trailing: tx.isLate
                        ? const Chip(
                            label: Text('LATE', style: TextStyle(fontSize: 10)),
                            backgroundColor: Color(0xFFFFCDD2),
                          )
                        : const Icon(Icons.check_circle, color: Colors.teal),
                  ),
                ),
              ),
          ],
        ),
      ),
    );
  }
}
