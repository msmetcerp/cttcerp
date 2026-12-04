import 'package:flutter/material.dart';

import '../models/attendance_models.dart';
import '../services/api_client.dart';

class GatePassScreen extends StatefulWidget {
  final ApiClient apiClient;

  const GatePassScreen({super.key, required this.apiClient});

  @override
  State<GatePassScreen> createState() => _GatePassScreenState();
}

class _GatePassScreenState extends State<GatePassScreen> {
  final _formKey = GlobalKey<FormState>();
  final _destinationCtrl = TextEditingController();
  final _purposeCtrl = TextEditingController();

  String _permissionType = 'DAY_OUTING';
  DateTime _departure = DateTime.now().add(const Duration(minutes: 15));
  DateTime _expectedReturn = DateTime.now().add(const Duration(hours: 4));

  bool _submitting = false;
  GatePassRecord? _created;
  String? _error;

  Future<void> _pickDateTime({required bool isDeparture}) async {
    final initial = isDeparture ? _departure : _expectedReturn;
    final date = await showDatePicker(
      context: context,
      initialDate: initial,
      firstDate: DateTime.now(),
      lastDate: DateTime.now().add(const Duration(days: 60)),
    );
    if (date == null || !mounted) return;
    final time = await showTimePicker(
      context: context,
      initialTime: TimeOfDay.fromDateTime(initial),
    );
    if (time == null || !mounted) return;
    final combined =
        DateTime(date.year, date.month, date.day, time.hour, time.minute);
    setState(() {
      if (isDeparture) {
        _departure = combined;
      } else {
        _expectedReturn = combined;
      }
    });
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false)) return;
    setState(() {
      _submitting = true;
      _error = null;
    });

    try {
      final pass = await widget.apiClient.createGatePass(
        permissionType: _permissionType,
        departureTimeIso: _departure.toUtc().toIso8601String(),
        expectedReturnTimeIso: _expectedReturn.toUtc().toIso8601String(),
        destination: _destinationCtrl.text.trim(),
        purpose: _purposeCtrl.text.trim(),
      );
      if (!mounted) return;
      setState(() => _created = pass);
    } catch (e) {
      if (!mounted) return;
      setState(() => _error = 'Failed to apply for gate pass: $e');
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  void dispose() {
    _destinationCtrl.dispose();
    _purposeCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Apply Hostel Gate Pass')),
      body: SingleChildScrollView(
        padding: const EdgeInsets.all(16),
        child: Form(
          key: _formKey,
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              DropdownButtonFormField<String>(
                initialValue: _permissionType,
                decoration: const InputDecoration(
                  labelText: 'Permission Category',
                  border: OutlineInputBorder(),
                ),
                items: const [
                  DropdownMenuItem(value: 'DAY_OUTING', child: Text('Day Outing')),
                  DropdownMenuItem(value: 'NIGHT_OUT', child: Text('Night Out')),
                  DropdownMenuItem(value: 'HOME_LEAVE', child: Text('Home Leave')),
                  DropdownMenuItem(
                      value: 'MEDICAL_EXEMPTION', child: Text('Medical Exemption')),
                  DropdownMenuItem(
                      value: 'INDUSTRIAL_VISIT', child: Text('Industrial Visit')),
                ],
                onChanged: (v) {
                  if (v != null) setState(() => _permissionType = v);
                },
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _destinationCtrl,
                decoration: const InputDecoration(
                  labelText: 'Destination',
                  border: OutlineInputBorder(),
                ),
                validator: (v) =>
                    (v == null || v.trim().isEmpty) ? 'Required' : null,
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _purposeCtrl,
                maxLines: 3,
                decoration: const InputDecoration(
                  labelText: 'Purpose / Reason',
                  border: OutlineInputBorder(),
                ),
                validator: (v) =>
                    (v == null || v.trim().isEmpty) ? 'Required' : null,
              ),
              const SizedBox(height: 12),
              ListTile(
                title: const Text('Departure Time'),
                subtitle: Text(_departure.toLocal().toString()),
                trailing: const Icon(Icons.edit_calendar),
                onTap: () => _pickDateTime(isDeparture: true),
              ),
              ListTile(
                title: const Text('Expected Return Time'),
                subtitle: Text(_expectedReturn.toLocal().toString()),
                trailing: const Icon(Icons.edit_calendar),
                onTap: () => _pickDateTime(isDeparture: false),
              ),
              if (_error != null) ...[
                const SizedBox(height: 8),
                Text(_error!, style: const TextStyle(color: Colors.red)),
              ],
              if (_created != null) ...[
                const SizedBox(height: 10),
                Card(
                  color: Colors.green.shade50,
                  child: ListTile(
                    leading: const Icon(Icons.check_circle, color: Colors.green),
                    title: Text('Pass Submitted: ${_created!.passNumber}'),
                    subtitle: Text('Status: ${_created!.status}'),
                  ),
                ),
              ],
              const SizedBox(height: 16),
              FilledButton.icon(
                onPressed: _submitting ? null : _submit,
                icon: const Icon(Icons.send),
                label: Text(_submitting ? 'Submitting...' : 'Submit Gate Pass Request'),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
