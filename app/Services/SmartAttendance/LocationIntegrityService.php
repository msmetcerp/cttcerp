<?php

namespace App\Services\SmartAttendance;

use App\Models\ApprovedLocation;
use App\Models\AttendanceDevice;
use App\Models\AttendanceTransaction;
use App\Models\HostelBuilding;
use App\Models\Student;
use Carbon\Carbon;

class LocationIntegrityService
{
    private const EARTH_RADIUS_METERS = 6371000.0;

    /**
     * Unified location evaluation for mobile attendance (GPS -> Wi-Fi BSSID -> Gate QR).
     * Never allows Wi-Fi or QR fallback to bypass an explicit mock GPS spoof signal.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    public function evaluateLocation(Student $student, array $payload, ?HostelBuilding $building = null): array
    {
        $gpsPayload = is_array($payload['gps'] ?? null) ? $payload['gps'] : $payload;
        $hasCoords = isset($gpsPayload['latitude']) || isset($gpsPayload['lat']);

        if ($hasCoords) {
            $gpsResult = $this->evaluateGps($student, $gpsPayload, $building);
            if ($gpsResult['valid']) {
                return $gpsResult;
            }

            // Hard stop on active spoofing / impossible travel
            if (in_array($gpsResult['error_code'], ['GPS_SPOOF_DETECTED', 'IMPOSSIBLE_TRAVEL_DETECTED'], true)) {
                return $gpsResult;
            }
        } else {
            $gpsResult = [
                'valid' => false,
                'error_code' => 'GPS_UNAVAILABLE',
                'auth_outcome' => 'GPS_OUT_OF_BOUNDS',
                'reason' => 'No GPS coordinates supplied.',
            ];
        }

        $bssid = $payload['wifi_bssid_hash'] ?? $payload['wifi_bssid'] ?? null;
        if (is_string($bssid) && $bssid !== '') {
            $wifiResult = $this->verifyWifiBssid($bssid, $building);
            if ($wifiResult['valid']) {
                return $wifiResult;
            }
        }

        $qrToken = $payload['gate_qr_token'] ?? null;
        if (is_string($qrToken) && $qrToken !== '') {
            $qrResult = $this->verifyGateQrToken($qrToken, $building);
            if ($qrResult['valid']) {
                return $qrResult;
            }
        }

        return $gpsResult;
    }

    /**
     * Evaluate GPS fix: mock detection, accuracy cap, impossible travel velocity, and geofence containment.
     *
     * @param  array<string, mixed>  $gps
     * @return array<string, mixed>
     */
    public function evaluateGps(Student $student, array $gps, ?HostelBuilding $building = null): array
    {
        $lat = isset($gps['latitude']) ? (float) $gps['latitude'] : (float) ($gps['lat'] ?? 0.0);
        $lon = isset($gps['longitude']) ? (float) $gps['longitude'] : (float) ($gps['lng'] ?? ($gps['lon'] ?? 0.0));
        $accuracy = isset($gps['gps_accuracy_meters'])
            ? (float) $gps['gps_accuracy_meters']
            : (float) ($gps['accuracy_m'] ?? ($gps['accuracy'] ?? 0.0));
        $isMocked = (bool) ($gps['is_mocked'] ?? $gps['is_mock_flag'] ?? $gps['is_mock_location_detected'] ?? false);

        if ($isMocked) {
            return [
                'valid' => false,
                'error_code' => 'GPS_SPOOF_DETECTED',
                'auth_outcome' => 'GPS_SPOOF',
                'reason' => 'Mock location provider detected on client device.',
                'latitude' => $lat,
                'longitude' => $lon,
                'gps_accuracy_meters' => $accuracy,
            ];
        }

        if ($lat < -90.0 || $lat > 90.0 || $lon < -180.0 || $lon > 180.0 || ($lat === 0.0 && $lon === 0.0)) {
            return [
                'valid' => false,
                'error_code' => 'GPS_INVALID_COORDINATES',
                'auth_outcome' => 'GPS_OUT_OF_BOUNDS',
                'reason' => 'Invalid WGS84 GPS coordinates.',
                'latitude' => $lat,
                'longitude' => $lon,
                'gps_accuracy_meters' => $accuracy,
            ];
        }

        $maxAccuracyDefault = (float) config('smart_attendance.max_gps_accuracy_meters', 35);
        if ($accuracy <= 0.0 || $accuracy > $maxAccuracyDefault) {
            return [
                'valid' => false,
                'error_code' => 'GPS_ACCURACY_TOO_LOW',
                'auth_outcome' => 'GPS_OUT_OF_BOUNDS',
                'reason' => "GPS accuracy {$accuracy}m exceeds maximum {$maxAccuracyDefault}m.",
                'latitude' => $lat,
                'longitude' => $lon,
                'gps_accuracy_meters' => $accuracy,
            ];
        }

        if (isset($gps['speed']) && (float) $gps['speed'] > (float) config('smart_attendance.max_gps_speed_mps', 6.0)) {
            return [
                'valid' => false,
                'error_code' => 'GPS_SPEED_EXCEEDED',
                'auth_outcome' => 'GPS_SPOOF',
                'reason' => 'Reported device travel speed exceeds walking limit at gate.',
                'latitude' => $lat,
                'longitude' => $lon,
                'gps_accuracy_meters' => $accuracy,
            ];
        }

        if (isset($gps['location_age_ms']) && (int) $gps['location_age_ms'] > (int) config('smart_attendance.max_gps_age_ms', 15000)) {
            return [
                'valid' => false,
                'error_code' => 'GPS_STALE_FIX',
                'auth_outcome' => 'GPS_OUT_OF_BOUNDS',
                'reason' => 'GPS location fix is stale.',
                'latitude' => $lat,
                'longitude' => $lon,
                'gps_accuracy_meters' => $accuracy,
            ];
        }

        $locations = $this->candidateLocations($building);

        // Velocity / impossible travel check against most recent geotagged transaction
        $maxSpeedKmh = (float) config('smart_attendance.max_plausible_speed_kmh', 120);
        $lastGeoTx = AttendanceTransaction::query()
            ->where('student_id', $student->id)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->orderByDesc('occurred_at')
            ->first();

        if ($lastGeoTx !== null && ($lastGeoTx->getRawOriginal('occurred_at') !== null || $lastGeoTx->occurred_at !== null)) {
            $appTz = (string) config('app.timezone', 'UTC');
            $nowUtc = isset($gps['captured_at'])
                ? Carbon::parse((string) $gps['captured_at'], $appTz)->utc()
                : Carbon::now('UTC');
            $rawOccurred = $lastGeoTx->getRawOriginal('occurred_at');
            $lastOccurredUtc = (is_string($rawOccurred) && $rawOccurred !== '')
                ? Carbon::parse($rawOccurred, $appTz)->utc()
                : $lastGeoTx->occurred_at->copy()->utc();
            $elapsedSeconds = max(1, (int) abs($nowUtc->diffInSeconds($lastOccurredUtc, true)));
            $distanceMeters = $this->haversineDistanceMeters(
                (float) $lastGeoTx->latitude,
                (float) $lastGeoTx->longitude,
                $lat,
                $lon,
            );
            $impliedSpeedKmh = ($distanceMeters / 1000.0) / ($elapsedSeconds / 3600.0);

            if ($distanceMeters > 100.0 && $impliedSpeedKmh > $maxSpeedKmh) {
                return [
                    'valid' => false,
                    'error_code' => 'IMPOSSIBLE_TRAVEL_DETECTED',
                    'auth_outcome' => 'GPS_SPOOF',
                    'reason' => sprintf('Impossible travel velocity detected: %.1f km/h.', $impliedSpeedKmh),
                    'implied_speed_kmh' => round($impliedSpeedKmh, 2),
                    'distance_delta_meters' => round($distanceMeters, 2),
                    'latitude' => $lat,
                    'longitude' => $lon,
                    'gps_accuracy_meters' => $accuracy,
                ];
            }
        }

        $maxAccuracyBuffer = (float) config('smart_attendance.max_accuracy_buffer_meters', 20);
        $bestMatch = null;
        $bestDistance = null;
        $nearestDistance = null;

        foreach ($locations as $location) {
            $setting = $location->geofenceSetting;
            if ($setting !== null && $accuracy > (float) $setting->max_gps_accuracy_meters) {
                continue;
            }

            $distance = $this->haversineDistanceMeters(
                (float) $location->center_latitude,
                (float) $location->center_longitude,
                $lat,
                $lon,
            );

            if ($nearestDistance === null || $distance < $nearestDistance) {
                $nearestDistance = $distance;
            }

            $insidePolygon = true;
            if (is_array($location->polygon_geojson) && ! empty($location->polygon_geojson)) {
                $insidePolygon = $this->isPointInPolygon($lat, $lon, $location->polygon_geojson);
            }

            $effectiveRadius = (float) $location->radius_meters + min($accuracy, $maxAccuracyBuffer);
            $insideRadius = $distance <= $effectiveRadius;

            $contained = is_array($location->polygon_geojson) && ! empty($location->polygon_geojson)
                ? ($insidePolygon || $insideRadius)
                : $insideRadius;

            if ($contained && ($bestDistance === null || $distance < $bestDistance)) {
                $bestMatch = $location;
                $bestDistance = $distance;
            }
        }

        if ($bestMatch !== null) {
            return [
                'valid' => true,
                'error_code' => null,
                'auth_outcome' => 'SUCCESS',
                'location_method' => 'GPS_GEOFENCE',
                'approved_location_id' => (int) $bestMatch->id,
                'distance_meters' => round((float) $bestDistance, 2),
                'latitude' => $lat,
                'longitude' => $lon,
                'gps_accuracy_meters' => $accuracy,
            ];
        }

        return [
            'valid' => false,
            'error_code' => 'OUT_OF_GEOFENCE',
            'auth_outcome' => 'GPS_OUT_OF_BOUNDS',
            'reason' => 'Device coordinates are outside all approved hostel/campus geofences.',
            'distance_meters' => $nearestDistance !== null ? round($nearestDistance, 2) : null,
            'latitude' => $lat,
            'longitude' => $lon,
            'gps_accuracy_meters' => $accuracy,
        ];
    }

    /**
     * Haversine great-circle distance in meters between two WGS84 coordinates.
     */
    public function haversineDistanceMeters(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $deltaPhi = deg2rad($lat2 - $lat1);
        $deltaLambda = deg2rad($lon2 - $lon1);

        $a = sin($deltaPhi / 2) ** 2
            + cos($phi1) * cos($phi2) * (sin($deltaLambda / 2) ** 2);

        $c = 2 * asin(min(1.0, sqrt($a)));

        return self::EARTH_RADIUS_METERS * $c;
    }

    /**
     * GeoJSON Ray-Casting point-in-polygon check (coordinates are [longitude, latitude]).
     *
     * @param  array<string, mixed>  $geoJson
     */
    public function isPointInPolygon(float $lat, float $lon, array $geoJson): bool
    {
        $geometry = ($geoJson['type'] ?? '') === 'Feature' && is_array($geoJson['geometry'] ?? null)
            ? $geoJson['geometry']
            : $geoJson;

        $type = $geometry['type'] ?? '';
        $coords = $geometry['coordinates'] ?? [];

        if ($type === 'Polygon' && is_array($coords) && ! empty($coords)) {
            return $this->pointInPolygonRings($lat, $lon, $coords);
        }

        if ($type === 'MultiPolygon' && is_array($coords)) {
            foreach ($coords as $polygonRings) {
                if (is_array($polygonRings) && $this->pointInPolygonRings($lat, $lon, $polygonRings)) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Verify SHA-256 Wi-Fi BSSID hash against approved gate APs.
     *
     * @return array<string, mixed>
     */
    public function verifyWifiBssid(string $bssidOrHash, ?HostelBuilding $building = null): array
    {
        $candidateHashes = $this->normalizeBssidHashes($bssidOrHash);

        foreach ($this->candidateLocations($building) as $location) {
            if ($location->geofenceSetting !== null && ! $location->geofenceSetting->allow_wifi_bssid_fallback) {
                continue;
            }

            $stored = $location->wifi_bssid_hashes;
            if (! is_array($stored) || empty($stored)) {
                continue;
            }

            $normalizedStored = array_map(static fn (mixed $h): string => strtolower((string) $h), $stored);
            foreach ($candidateHashes as $hash) {
                if (in_array($hash, $normalizedStored, true)) {
                    return [
                        'valid' => true,
                        'error_code' => null,
                        'auth_outcome' => 'SUCCESS',
                        'location_method' => 'WIFI_BSSID',
                        'approved_location_id' => (int) $location->id,
                    ];
                }
            }
        }

        return [
            'valid' => false,
            'error_code' => 'WIFI_BSSID_MISMATCH',
            'auth_outcome' => 'GPS_OUT_OF_BOUNDS',
            'reason' => 'Connected Wi-Fi BSSID does not match any approved hostel gate AP.',
        ];
    }

    /**
     * Generate a rotating dynamic gate QR token valid for the configured time window.
     *
     * @return array{token: string, approved_location_id: int, expires_at: string}
     */
    public function generateGateQrToken(ApprovedLocation $location, ?int $timestamp = null): array
    {
        $now = $timestamp ?? time();
        $window = max(10, (int) config('smart_attendance.gate_qr_window_seconds', 30));
        $bucket = (int) floor($now / $window);
        $secret = (string) config('smart_attendance.gate_qr_secret', 'cttc-gate-qr-totp-secret-dev');
        $sig = hash_hmac('sha256', "{$location->id}|{$bucket}", $secret);

        return [
            'token' => "{$location->id}.{$bucket}.{$sig}",
            'approved_location_id' => (int) $location->id,
            'expires_at' => Carbon::createFromTimestamp(($bucket + 1) * $window, 'UTC')->toIso8601String(),
        ];
    }

    /**
     * Verify a dynamic rotating gate QR token (allows current and immediately preceding window).
     *
     * @return array<string, mixed>
     */
    public function verifyGateQrToken(string $token, ?HostelBuilding $building = null, ?int $timestamp = null): array
    {
        $parts = explode('.', trim($token));
        if (count($parts) !== 3 || ! ctype_digit($parts[0]) || ! ctype_digit($parts[1])) {
            return [
                'valid' => false,
                'error_code' => 'GATE_QR_INVALID',
                'auth_outcome' => 'GPS_OUT_OF_BOUNDS',
                'reason' => 'Malformed gate QR token.',
            ];
        }

        $locationId = (int) $parts[0];
        $tokenBucket = (int) $parts[1];
        $providedSig = $parts[2];

        $now = $timestamp ?? time();
        $window = max(10, (int) config('smart_attendance.gate_qr_window_seconds', 30));
        $currentBucket = (int) floor($now / $window);

        if ($tokenBucket < ($currentBucket - 1) || $tokenBucket > $currentBucket) {
            return [
                'valid' => false,
                'error_code' => 'GATE_QR_EXPIRED',
                'auth_outcome' => 'NONCE_REPLAY',
                'reason' => 'Dynamic gate QR token has expired.',
            ];
        }

        $secret = (string) config('smart_attendance.gate_qr_secret', 'cttc-gate-qr-totp-secret-dev');
        $expectedSig = hash_hmac('sha256', "{$locationId}|{$tokenBucket}", $secret);

        if (! hash_equals($expectedSig, $providedSig)) {
            return [
                'valid' => false,
                'error_code' => 'GATE_QR_INVALID',
                'auth_outcome' => 'GPS_SPOOF',
                'reason' => 'Gate QR HMAC signature verification failed.',
            ];
        }

        $location = ApprovedLocation::query()
            ->with('geofenceSetting')
            ->whereKey($locationId)
            ->where('is_active', true)
            ->when($building !== null, function ($q) use ($building): void {
                $q->where(function ($sub) use ($building): void {
                    $sub->where('hostel_building_id', $building->id)
                        ->orWhereNull('hostel_building_id');
                });
            })
            ->first();

        if ($location === null) {
            return [
                'valid' => false,
                'error_code' => 'GATE_QR_LOCATION_INVALID',
                'auth_outcome' => 'GPS_OUT_OF_BOUNDS',
                'reason' => 'Gate QR location is inactive or outside assigned hostel.',
            ];
        }

        if ($location->geofenceSetting !== null && ! $location->geofenceSetting->allow_dynamic_qr_fallback) {
            return [
                'valid' => false,
                'error_code' => 'GATE_QR_DISABLED',
                'auth_outcome' => 'POLICY_DENIED',
                'reason' => 'Dynamic QR fallback is disabled for this location.',
            ];
        }

        return [
            'valid' => true,
            'error_code' => null,
            'auth_outcome' => 'SUCCESS',
            'location_method' => 'GATE_QR',
            'approved_location_id' => (int) $location->id,
        ];
    }

    /**
     * Verify a hardware-backed ECDSA P-256 signature from Android Keystore / Apple Secure Enclave.
     */
    public function verifyHardwareEcdsaSignature(
        AttendanceDevice $device,
        string $canonicalPayload,
        string $signatureBase64,
    ): bool {
        if ($device->status !== 'ACTIVE' || empty($device->public_key_pem)) {
            return false;
        }

        $signature = base64_decode($signatureBase64, true);
        if ($signature === false || $signature === '') {
            return false;
        }

        $publicKey = @openssl_pkey_get_public((string) $device->public_key_pem);
        if ($publicKey === false) {
            return false;
        }

        $verified = @openssl_verify($canonicalPayload, $signature, $publicKey, OPENSSL_ALGO_SHA256);

        return $verified === 1;
    }

    /**
     * Verify mobile device trust state and optional per-tap hardware ECDSA signature.
     *
     * @param  array<string, mixed>  $attestationContext
     * @return array{valid: bool, error_code: ?string, reason: string}
     */
    public function verifyDeviceAttestation(AttendanceDevice $device, array $attestationContext = []): array
    {
        if ($device->status !== 'ACTIVE') {
            return [
                'valid' => false,
                'error_code' => 'DEVICE_NOT_ACTIVE',
                'reason' => "Device status is {$device->status}.",
            ];
        }

        if (! empty($attestationContext['device_fingerprint_hash'])) {
            if (! hash_equals((string) $device->device_fingerprint_hash, (string) $attestationContext['device_fingerprint_hash'])) {
                return [
                    'valid' => false,
                    'error_code' => 'DEVICE_FINGERPRINT_MISMATCH',
                    'reason' => 'Device fingerprint mismatch.',
                ];
            }
        }

        if (isset($attestationContext['is_rooted']) && $attestationContext['is_rooted'] === true) {
            return [
                'valid' => false,
                'error_code' => 'DEVICE_INTEGRITY_FAILED',
                'reason' => 'Rooted or jailbroken device rejected.',
            ];
        }

        if (! empty($attestationContext['signature']) && isset($attestationContext['canonical_payload'])) {
            $ok = $this->verifyHardwareEcdsaSignature(
                $device,
                (string) $attestationContext['canonical_payload'],
                (string) $attestationContext['signature'],
            );

            if (! $ok) {
                return [
                    'valid' => false,
                    'error_code' => 'INVALID_HARDWARE_SIGNATURE',
                    'reason' => 'Hardware-backed ECDSA P-256 signature verification failed.',
                ];
            }
        }

        return [
            'valid' => true,
            'error_code' => null,
            'reason' => 'Device attestation verified.',
        ];
    }

    /**
     * @return \Illuminate\Database\Eloquent\Collection<int, ApprovedLocation>
     */
    private function candidateLocations(?HostelBuilding $building = null)
    {
        return ApprovedLocation::query()
            ->with('geofenceSetting')
            ->where('is_active', true)
            ->when($building !== null, function ($q) use ($building): void {
                $q->where(function ($sub) use ($building): void {
                    $sub->where('hostel_building_id', $building->id)
                        ->orWhereNull('hostel_building_id');
                });
            })
            ->get();
    }

    /**
     * @param  array<int, array<int, array<int, float|int>>>  $rings
     */
    private function pointInPolygonRings(float $lat, float $lon, array $rings): bool
    {
        if (empty($rings) || ! $this->rayCast($lon, $lat, $rings[0])) {
            return false;
        }

        // Subtract interior hole rings if present
        $count = count($rings);
        for ($i = 1; $i < $count; $i++) {
            if ($this->rayCast($lon, $lat, $rings[$i])) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, array<int, float|int>>  $ring
     */
    private function rayCast(float $x, float $y, array $ring): bool
    {
        $n = count($ring);
        if ($n < 3) {
            return false;
        }

        $inside = false;
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            $xi = (float) $ring[$i][0];
            $yi = (float) $ring[$i][1];
            $xj = (float) $ring[$j][0];
            $yj = (float) $ring[$j][1];

            $intersects = (($yi > $y) !== ($yj > $y))
                && ($x < ($xj - $xi) * ($y - $yi) / (($yj - $yi) ?: 1e-12) + $xi);

            if ($intersects) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    /**
     * @return array<int, string>
     */
    private function normalizeBssidHashes(string $bssidOrHash): array
    {
        $trimmed = trim($bssidOrHash);
        if (strlen($trimmed) === 64 && ctype_xdigit($trimmed)) {
            return [strtolower($trimmed)];
        }

        $colon = str_replace('-', ':', $trimmed);

        return array_values(array_unique([
            hash('sha256', strtolower($trimmed)),
            hash('sha256', strtoupper($trimmed)),
            hash('sha256', strtolower($colon)),
            hash('sha256', strtoupper($colon)),
        ]));
    }
}
