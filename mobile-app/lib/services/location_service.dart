import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter_map/flutter_map.dart';
import 'package:geolocator/geolocator.dart';
import 'package:latlong2/latlong.dart';

import '../models/attendance_models.dart';

class LocationValidationResult {
  final bool valid;
  final LocationTelemetry? telemetry;
  final double? distanceFromGateMeters;
  final bool insideGeofence;
  final String? errorCode;
  final String message;

  const LocationValidationResult({
    required this.valid,
    this.telemetry,
    this.distanceFromGateMeters,
    this.insideGeofence = false,
    this.errorCode,
    required this.message,
  });
}

/// Handles GNSS sampling, isMocked rejection, accuracy <= 35m validation,
/// Haversine/polygon geofence checks, and OpenStreetMap flutter_map rendering.
class LocationService {
  static const double maxAllowedAccuracyMeters = 35.0;
  static const double maxAllowedSpeedMps = 6.0;
  static const int maxFixAgeMs = 15000;

  Future<bool> ensurePermissions() async {
    final serviceEnabled = await Geolocator.isLocationServiceEnabled();
    if (!serviceEnabled) return false;

    var permission = await Geolocator.checkPermission();
    if (permission == LocationPermission.denied) {
      permission = await Geolocator.requestPermission();
    }
    return permission == LocationPermission.whileInUse ||
        permission == LocationPermission.always;
  }

  /// Captures a high-accuracy GNSS fix, rejects OS mock providers and accuracy > 35m.
  Future<LocationValidationResult> captureAndValidate({
    ApprovedGateZone? zone,
  }) async {
    final permitted = await ensurePermissions();
    if (!permitted) {
      return const LocationValidationResult(
        valid: false,
        errorCode: 'LOCATION_PERMISSION_DENIED',
        message: 'Location permission or GPS service is disabled.',
      );
    }

    final position = await Geolocator.getCurrentPosition(
      locationSettings: const LocationSettings(
        accuracy: LocationAccuracy.best,
        timeLimit: Duration(seconds: 10),
      ),
    );

    if (position.isMocked) {
      return const LocationValidationResult(
        valid: false,
        errorCode: 'GPS_MOCK_DETECTED',
        message: 'Mock location provider detected. Disable fake GPS apps.',
      );
    }

    if (position.accuracy <= 0 || position.accuracy > maxAllowedAccuracyMeters) {
      return LocationValidationResult(
        valid: false,
        errorCode: 'GPS_ACCURACY_LOW',
        message:
            'GPS accuracy (${position.accuracy.toStringAsFixed(1)}m) exceeds ${maxAllowedAccuracyMeters.toInt()}m limit. Move near gate or use Gate QR.',
      );
    }

    if (position.speed > maxAllowedSpeedMps) {
      return const LocationValidationResult(
        valid: false,
        errorCode: 'GPS_SPEED_EXCEEDED',
        message: 'Stand still at the gate while marking attendance.',
      );
    }

    final fixTime = position.timestamp.toUtc();
    final ageMs =
        DateTime.now().toUtc().difference(fixTime).inMilliseconds.abs();
    if (ageMs > maxFixAgeMs) {
      return const LocationValidationResult(
        valid: false,
        errorCode: 'GPS_STALE_FIX',
        message: 'Stale GPS fix detected; retrying fresh satellite lock.',
      );
    }

    final telemetry = LocationTelemetry(
      latitude: position.latitude,
      longitude: position.longitude,
      accuracyMeters: position.accuracy,
      altitudeMeters: position.altitude,
      speedMps: position.speed < 0 ? 0.0 : position.speed,
      isMocked: position.isMocked,
      provider: 'gps',
      locationAgeMs: ageMs,
      capturedAtUtc: DateTime.now().toUtc(),
    );

    final targetZone = zone ?? ApprovedGateZone.defaultCttc();
    final distanceM = haversineMeters(
      telemetry.latitude,
      telemetry.longitude,
      targetZone.center.latitude,
      targetZone.center.longitude,
    );

    final effectiveBuffer = math.min(position.accuracy, 20.0);
    final insideCircle =
        distanceM <= (targetZone.radiusMeters + effectiveBuffer);
    final insidePoly = targetZone.polygonPoints.length >= 3 &&
        isPointInPolygon(telemetry.latLng, targetZone.polygonPoints);
    final inside = insideCircle || insidePoly;

    return LocationValidationResult(
      valid: inside,
      telemetry: telemetry,
      distanceFromGateMeters: distanceM,
      insideGeofence: inside,
      errorCode: inside ? null : 'OUTSIDE_GEOFENCE',
      message: inside
          ? 'Inside ${targetZone.name} (${position.accuracy.toStringAsFixed(1)}m accuracy)'
          : 'Outside geofence (${distanceM.toStringAsFixed(0)}m from ${targetZone.name})',
    );
  }

  static double haversineMeters(
    double lat1,
    double lon1,
    double lat2,
    double lon2,
  ) {
    const r = 6371000.0;
    final dLat = _deg2rad(lat2 - lat1);
    final dLon = _deg2rad(lon2 - lon1);
    final a = math.sin(dLat / 2) * math.sin(dLat / 2) +
        math.cos(_deg2rad(lat1)) *
            math.cos(_deg2rad(lat2)) *
            math.sin(dLon / 2) *
            math.sin(dLon / 2);
    final c = 2 * math.atan2(math.sqrt(a), math.sqrt(1 - a));
    return r * c;
  }

  static bool isPointInPolygon(LatLng point, List<LatLng> polygon) {
    var inside = false;
    for (int i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
      final xi = polygon[i].latitude;
      final yi = polygon[i].longitude;
      final xj = polygon[j].latitude;
      final yj = polygon[j].longitude;

      final intersect = ((yi > point.longitude) != (yj > point.longitude)) &&
          (point.latitude <
              (xj - xi) * (point.longitude - yi) / (yj - yi + 1e-12) + xi);
      if (intersect) inside = !inside;
    }
    return inside;
  }

  static double _deg2rad(double deg) => deg * (math.pi / 180.0);
}

/// 100% OSS OpenStreetMap + flutter_map (BSD-3) geofence polygon & radius display.
class OsmGeofenceMapWidget extends StatelessWidget {
  final ApprovedGateZone zone;
  final LatLng? studentPosition;
  final double height;

  const OsmGeofenceMapWidget({
    super.key,
    required this.zone,
    this.studentPosition,
    this.height = 170,
  });

  @override
  Widget build(BuildContext context) {
    final center = studentPosition ?? zone.center;
    return ClipRRect(
      borderRadius: BorderRadius.circular(12),
      child: SizedBox(
        height: height,
        child: FlutterMap(
          options: MapOptions(
            initialCenter: center,
            initialZoom: 17.2,
            interactionOptions: const InteractionOptions(
              flags: InteractiveFlag.pinchZoom | InteractiveFlag.drag,
            ),
          ),
          children: [
            TileLayer(
              urlTemplate: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
              userAgentPackageName: 'in.gov.cttc.erp.attendance',
            ),
            if (zone.polygonPoints.length >= 3)
              PolygonLayer(
                polygons: [
                  Polygon(
                    points: zone.polygonPoints,
                    color: Colors.teal.withValues(alpha: 0.18),
                    borderColor: Colors.teal.shade700,
                    borderStrokeWidth: 2,
                  ),
                ],
              ),
            CircleLayer(
              circles: [
                CircleMarker(
                  point: zone.center,
                  radius: zone.radiusMeters,
                  useRadiusInMeter: true,
                  color: Colors.blue.withValues(alpha: 0.14),
                  borderColor: Colors.blue.shade700,
                  borderStrokeWidth: 2,
                ),
              ],
            ),
            MarkerLayer(
              markers: [
                Marker(
                  point: zone.center,
                  width: 32,
                  height: 32,
                  child: const Icon(
                    Icons.security,
                    color: Colors.teal,
                    size: 26,
                  ),
                ),
                if (studentPosition != null)
                  Marker(
                    point: studentPosition!,
                    width: 32,
                    height: 32,
                    child: const Icon(
                      Icons.my_location,
                      color: Colors.deepOrange,
                      size: 24,
                    ),
                  ),
              ],
            ),
            const RichAttributionWidget(
              attributions: [
                TextSourceAttribution('OpenStreetMap contributors'),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
