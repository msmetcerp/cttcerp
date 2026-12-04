import 'package:latlong2/latlong.dart';

class StudentProfile {
  final int id;
  final String rollNo;
  final String name;
  final String roomLabel;
  final String hostelName;
  final String currentMovementStatus; // INSIDE | OUTSIDE | UNKNOWN
  final String biometricConsentStatus; // PENDING | GRANTED | WITHDRAWN | OPT_OUT_PIN
  final bool isMinor;

  const StudentProfile({
    required this.id,
    required this.rollNo,
    required this.name,
    required this.roomLabel,
    required this.hostelName,
    required this.currentMovementStatus,
    required this.biometricConsentStatus,
    required this.isMinor,
  });

  factory StudentProfile.fromJson(Map<String, dynamic> json) {
    return StudentProfile(
      id: (json['id'] as num).toInt(),
      rollNo: (json['roll_no'] ?? '').toString(),
      name: (json['name'] ?? '').toString(),
      roomLabel: (json['room_label'] ?? json['room'] ?? 'Hostel').toString(),
      hostelName: (json['hostel_name'] ?? 'CTTC Hostel').toString(),
      currentMovementStatus:
          (json['current_movement_status'] ?? json['status'] ?? 'INSIDE')
              .toString(),
      biometricConsentStatus:
          (json['biometric_consent_status'] ?? json['biometric_consent'] ?? 'PENDING')
              .toString(),
      isMinor: json['is_minor'] == true,
    );
  }
}

class AttendanceChallenge {
  final String challengeNonce;
  final String challengeType; // PASSIVE_BURST | ACTIVE_BLINK | ACTIVE_HEAD_TURN
  final int expiresInSeconds;
  final DateTime issuedAt;

  const AttendanceChallenge({
    required this.challengeNonce,
    required this.challengeType,
    required this.expiresInSeconds,
    required this.issuedAt,
  });

  factory AttendanceChallenge.fromJson(Map<String, dynamic> json) {
    return AttendanceChallenge(
      challengeNonce: (json['challenge_nonce'] ?? json['nonce'] ?? '').toString(),
      challengeType: (json['challenge_type'] ?? 'PASSIVE_BURST').toString(),
      expiresInSeconds: (json['expires_in'] as num?)?.toInt() ?? 60,
      issuedAt: DateTime.now().toUtc(),
    );
  }

  String get instructionText {
    switch (challengeType.toUpperCase()) {
      case 'ACTIVE_BLINK':
        return 'Look inside the oval and blink naturally once.';
      case 'ACTIVE_HEAD_TURN':
        return 'Hold steady, then gently turn your head slightly left or right.';
      default:
        return 'Look straight at the camera in even lighting.';
    }
  }
}

class LocationTelemetry {
  final double latitude;
  final double longitude;
  final double accuracyMeters;
  final double altitudeMeters;
  final double speedMps;
  final bool isMocked;
  final String provider;
  final int locationAgeMs;
  final DateTime capturedAtUtc;

  const LocationTelemetry({
    required this.latitude,
    required this.longitude,
    required this.accuracyMeters,
    required this.altitudeMeters,
    required this.speedMps,
    required this.isMocked,
    required this.provider,
    required this.locationAgeMs,
    required this.capturedAtUtc,
  });

  LatLng get latLng => LatLng(latitude, longitude);

  Map<String, dynamic> toJson() => {
        'lat': latitude,
        'lng': longitude,
        'accuracy_m': accuracyMeters,
        'altitude_m': altitudeMeters,
        'speed_mps': speedMps,
        'is_mocked': isMocked,
        'provider': provider,
        'location_age_ms': locationAgeMs,
      };
}

class ApprovedGateZone {
  final String name;
  final LatLng center;
  final double radiusMeters;
  final List<LatLng> polygonPoints;

  const ApprovedGateZone({
    required this.name,
    required this.center,
    required this.radiusMeters,
    this.polygonPoints = const [],
  });

  factory ApprovedGateZone.defaultCttc() => const ApprovedGateZone(
        name: 'CTTC Hostel Main Gate',
        center: LatLng(20.341251, 85.806512),
        radiusMeters: 45,
        polygonPoints: [
          LatLng(20.34165, 85.80605),
          LatLng(20.34165, 85.80705),
          LatLng(20.34085, 85.80705),
          LatLng(20.34085, 85.80605),
        ],
      );
}

class AttendanceTransactionSummary {
  final int id;
  final String direction;
  final String sourceChannel;
  final String locationMethod;
  final String occurredAt;
  final bool isLate;
  final int? durationOutsideMinutes;

  const AttendanceTransactionSummary({
    required this.id,
    required this.direction,
    required this.sourceChannel,
    required this.locationMethod,
    required this.occurredAt,
    required this.isLate,
    this.durationOutsideMinutes,
  });

  factory AttendanceTransactionSummary.fromJson(Map<String, dynamic> json) {
    return AttendanceTransactionSummary(
      id: (json['id'] as num?)?.toInt() ?? 0,
      direction: (json['direction'] ?? 'OUT').toString(),
      sourceChannel: (json['source_channel'] ?? 'MOBILE_APP').toString(),
      locationMethod: (json['location_method'] ?? 'GPS_GEOFENCE').toString(),
      occurredAt: (json['occurred_at'] ?? '').toString(),
      isLate: json['is_late'] == true,
      durationOutsideMinutes: (json['duration_outside_minutes'] as num?)?.toInt(),
    );
  }
}

class GatePassRecord {
  final int id;
  final String passNumber;
  final String permissionType;
  final String status;
  final String departureTime;
  final String expectedReturnTime;
  final String destination;
  final String purpose;

  const GatePassRecord({
    required this.id,
    required this.passNumber,
    required this.permissionType,
    required this.status,
    required this.departureTime,
    required this.expectedReturnTime,
    required this.destination,
    required this.purpose,
  });

  factory GatePassRecord.fromJson(Map<String, dynamic> json) {
    return GatePassRecord(
      id: (json['id'] as num?)?.toInt() ?? (json['gate_pass_id'] as num?)?.toInt() ?? 0,
      passNumber: (json['pass_number'] ?? '').toString(),
      permissionType: (json['permission_type'] ?? 'DAY_OUTING').toString(),
      status: (json['approval_status'] ?? json['status'] ?? 'pending').toString(),
      departureTime: (json['departure_time'] ?? '').toString(),
      expectedReturnTime: (json['expected_return_time'] ?? '').toString(),
      destination: (json['destination'] ?? '').toString(),
      purpose: (json['purpose'] ?? '').toString(),
    );
  }
}

class ConsentPayload {
  final String consentVersion;
  final bool biometricOptIn;
  final bool gpsOptIn;
  final bool parentAlertsOptIn;
  final String? guardianOtpToken;

  const ConsentPayload({
    this.consentVersion = 'v1.2-2026',
    required this.biometricOptIn,
    required this.gpsOptIn,
    required this.parentAlertsOptIn,
    this.guardianOtpToken,
  });

  Map<String, dynamic> toJson() => {
        'consent_version': consentVersion,
        'biometric_opt_in': biometricOptIn,
        'gps_opt_in': gpsOptIn,
        'parent_alerts_opt_in': parentAlertsOptIn,
        if (guardianOtpToken != null && guardianOtpToken!.isNotEmpty)
          'guardian_otp_token': guardianOtpToken,
      };
}
