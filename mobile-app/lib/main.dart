import 'package:flutter/material.dart';

import 'models/attendance_models.dart';
import 'screens/attendance_capture_screen.dart';
import 'screens/consent_screen.dart';
import 'screens/dashboard_screen.dart';
import 'screens/gate_pass_screen.dart';
import 'screens/login_screen.dart';
import 'services/api_client.dart';
import 'services/device_integrity_service.dart';
import 'services/location_service.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const CttcAttendanceApp());
}

class CttcAttendanceApp extends StatefulWidget {
  const CttcAttendanceApp({super.key});

  @override
  State<CttcAttendanceApp> createState() => _CttcAttendanceAppState();
}

class _CttcAttendanceAppState extends State<CttcAttendanceApp> {
  late final DeviceIntegrityService _integrityService;
  late final ApiClient _apiClient;
  late final LocationService _locationService;

  StudentProfile? _student;
  bool _consentCompleted = false;

  @override
  void initState() {
    super.initState();
    _integrityService = DeviceIntegrityService();
    _apiClient = ApiClient(integrityService: _integrityService);
    _locationService = LocationService();
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'CTTC Hostel Attendance',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        colorScheme: ColorScheme.fromSeed(seedColor: Colors.teal),
        useMaterial3: true,
      ),
      home: _buildRootScreen(),
    );
  }

  Widget _buildRootScreen() {
    final student = _student;
    if (student == null) {
      return LoginScreen(
        apiClient: _apiClient,
        integrityService: _integrityService,
        onAuthenticated: (profile) {
          setState(() {
            _student = profile;
            _consentCompleted =
                profile.biometricConsentStatus.toUpperCase() != 'PENDING';
          });
        },
      );
    }

    if (!_consentCompleted) {
      return ConsentScreen(
        apiClient: _apiClient,
        student: student,
        onConsentSaved: () => setState(() => _consentCompleted = true),
      );
    }

    return Builder(
      builder: (navCtx) => DashboardScreen(
        apiClient: _apiClient,
        integrityService: _integrityService,
        locationService: _locationService,
        initialProfile: student,
        onOpenCapture: () {
          Navigator.of(navCtx).push(
            MaterialPageRoute<void>(
              builder: (_) => AttendanceCaptureScreen(
                apiClient: _apiClient,
                integrityService: _integrityService,
                locationService: _locationService,
                student: student,
                onCompleted: () => Navigator.of(navCtx).pop(),
              ),
            ),
          );
        },
        onOpenGatePass: () {
          Navigator.of(navCtx).push(
            MaterialPageRoute<void>(
              builder: (_) => GatePassScreen(apiClient: _apiClient),
            ),
          );
        },
        onOpenConsent: () {
          Navigator.of(navCtx).push(
            MaterialPageRoute<void>(
              builder: (_) => ConsentScreen(
                apiClient: _apiClient,
                student: student,
                onConsentSaved: () => Navigator.of(navCtx).pop(),
              ),
            ),
          );
        },
        onLogout: () async {
          await _apiClient.logout();
          if (mounted) {
            setState(() {
              _student = null;
              _consentCompleted = false;
            });
          }
        },
      ),
    );
  }
}
