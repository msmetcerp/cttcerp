<?php

declare(strict_types=1);

use App\Models\ApprovedLocation;
use App\Models\AttendanceDevice;
use App\Models\AttendanceTransaction;
use App\Models\BedAllocation;
use App\Models\GeofenceSetting;
use App\Models\HostelBed;
use App\Models\HostelBuilding;
use App\Models\HostelFloor;
use App\Models\HostelRoom;
use App\Models\MobileApiToken;
use App\Models\MovementException;
use App\Models\Student;
use App\Models\User;
use App\Services\SmartAttendance\LocationIntegrityService;
use Carbon\Carbon;
use Database\Seeders\HostelRoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function setupLocationTestContext(): array
{
    app(HostelRoleAndPermissionSeeder::class)->run();

    $user = User::create([
        'name' => 'Loc Student',
        'email' => 'loc.' . Str::random(5) . '@cttc.gov.in',
        'username' => 'loc_' . Str::random(5),
        'password' => bcrypt('Password@123'),
    ]);
    $user->assignRole('student');

    $building = HostelBuilding::create([
        'name' => 'Ramanujan Block',
        'code' => 'RB-' . strtoupper(Str::random(4)),
        'gender_type' => 'boys',
        'total_floors' => 1,
        'status' => 'active',
    ]);
    $floor = HostelFloor::create([
        'building_id' => $building->id,
        'floor_number' => 1,
        'floor_name' => 'First',
        'rooms_count' => 1,
        'status' => 'active',
    ]);
    $room = HostelRoom::create([
        'floor_id' => $floor->id,
        'room_number' => '102',
        'room_type' => 'double',
        'ac_type' => 'non_ac',
        'capacity' => 2,
        'base_rent' => 3000,
        'status' => 'active',
    ]);
    $bed = HostelBed::create([
        'hostel_room_id' => $room->id,
        'bed_number' => 'A',
        'status' => 'occupied',
    ]);
    $student = Student::create([
        'user_id' => $user->id,
        'roll_no' => 'LOC-' . strtoupper(Str::random(5)),
        'batch' => '2026',
        'current_movement_status' => 'INSIDE',
        'biometric_consent_status' => 'GRANTED',
    ]);
    $allocation = BedAllocation::create([
        'bed_id' => $bed->id,
        'student_id' => $student->id,
        'academic_year' => '2026-27',
        'allocation_date' => '2026-06-01',
        'status' => 'active',
    ]);

    $bssidRaw = 'AA:BB:CC:DD:EE:FF';
    $location = ApprovedLocation::create([
        'hostel_building_id' => $building->id,
        'name' => 'Ramanujan Main Gate',
        'location_type' => 'HOSTEL_GATE',
        'center_latitude' => 20.2961000,
        'center_longitude' => 85.8245000,
        'radius_meters' => 45,
        'polygon_geojson' => [
            'type' => 'Polygon',
            'coordinates' => [[
                [85.8240, 20.2957],
                [85.8250, 20.2957],
                [85.8250, 20.2965],
                [85.8240, 20.2965],
                [85.8240, 20.2957],
            ]],
        ],
        'wifi_bssid_hashes' => [hash('sha256', strtolower($bssidRaw))],
        'is_active' => true,
    ]);

    GeofenceSetting::create([
        'approved_location_id' => $location->id,
        'max_gps_accuracy_meters' => 35,
        'block_mock_location' => true,
        'max_plausible_speed_kmh' => 120,
        'allow_wifi_bssid_fallback' => true,
        'allow_dynamic_qr_fallback' => true,
    ]);

    return compact('user', 'building', 'allocation', 'student', 'location', 'bssidRaw');
}

it('validates GPS geofence radius and GeoJSON polygon containment', function () {
    $ctx = setupLocationTestContext();
    $service = app(LocationIntegrityService::class);

    // Inside radius & polygon
    $inside = $service->evaluateLocation($ctx['student'], [
        'latitude' => 20.29615,
        'longitude' => 85.82455,
        'gps_accuracy_meters' => 10.0,
        'is_mocked' => false,
    ], $ctx['building']);

    expect($inside['valid'])->toBeTrue();
    expect($inside['location_method'])->toBe('GPS_GEOFENCE');

    // Outside radius & polygon (~1 km away)
    $outside = $service->evaluateLocation($ctx['student'], [
        'latitude' => 20.3060,
        'longitude' => 85.8350,
        'gps_accuracy_meters' => 10.0,
        'is_mocked' => false,
    ], $ctx['building']);

    expect($outside['valid'])->toBeFalse();
    expect($outside['error_code'])->toBe('OUT_OF_GEOFENCE');

    // Direct ray-casting polygon check
    expect($service->isPointInPolygon(20.2961, 85.8245, $ctx['location']->polygon_geojson))->toBeTrue();
    expect($service->isPointInPolygon(20.2990, 85.8290, $ctx['location']->polygon_geojson))->toBeFalse();
});

it('rejects mock GPS location even when Wi-Fi BSSID or Gate QR fallback is present and logs GPS_SPOOF_ATTEMPT on submit', function () {
    $ctx = setupLocationTestContext();
    $service = app(LocationIntegrityService::class);

    $qr = $service->generateGateQrToken($ctx['location']);

    $res = $service->evaluateLocation($ctx['student'], [
        'latitude' => 20.2961,
        'longitude' => 85.8245,
        'gps_accuracy_meters' => 5.0,
        'is_mocked' => true,
        'wifi_bssid_hash' => hash('sha256', strtolower($ctx['bssidRaw'])),
        'gate_qr_token' => $qr['token'],
    ], $ctx['building']);

    expect($res['valid'])->toBeFalse();
    expect($res['error_code'])->toBe('GPS_SPOOF_DETECTED');

    // End-to-end mobile submit with mocked GPS logs GPS_SPOOF_ATTEMPT exception
    $device = AttendanceDevice::create([
        'device_uuid' => (string) Str::uuid(),
        'device_type' => 'STUDENT_MOBILE',
        'user_id' => $ctx['user']->id,
        'hostel_building_id' => $ctx['building']->id,
        'device_name' => 'Mocked Phone',
        'device_fingerprint_hash' => hash('sha256', 'mock-fp'),
        'status' => 'ACTIVE',
    ]);
    $pair = MobileApiToken::issuePair($ctx['user'], $device, $device->device_fingerprint_hash);

    $c = $this->withHeaders([
        'Authorization' => "Bearer {$pair['access_token']}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/challenge');

    $submit = $this->withHeaders([
        'Authorization' => "Bearer {$pair['access_token']}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/submit', [
        'idempotency_key' => (string) Str::uuid(),
        'direction' => 'OUT',
        'challenge_nonce' => $c->json('challenge_nonce'),
        'frames_base64' => [base64_encode('f1')],
        'latitude' => 20.2961,
        'longitude' => 85.8245,
        'gps_accuracy_meters' => 5.0,
        'is_mocked' => true,
    ]);

    $submit->assertStatus(403)->assertJsonPath('error_code', 'GPS_SPOOF_DETECTED');
    expect(MovementException::where('student_id', $ctx['student']->id)->where('exception_type', 'GPS_SPOOF_ATTEMPT')->exists())->toBeTrue();
});

it('rejects GPS accuracy worse than 35 meters', function () {
    $ctx = setupLocationTestContext();
    $service = app(LocationIntegrityService::class);

    $res = $service->evaluateLocation($ctx['student'], [
        'latitude' => 20.2961,
        'longitude' => 85.8245,
        'gps_accuracy_meters' => 42.5,
        'is_mocked' => false,
    ], $ctx['building']);

    expect($res['valid'])->toBeFalse();
    expect($res['error_code'])->toBe('GPS_ACCURACY_TOO_LOW');
});

it('rejects impossible travel velocity exceeding 120 km/h', function () {
    $ctx = setupLocationTestContext();
    $service = app(LocationIntegrityService::class);

    // Prior geotagged transaction in Cuttack (~25 km away) 60 seconds ago => ~1,500 km/h
    AttendanceTransaction::create([
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $ctx['student']->id,
        'bed_allocation_id' => $ctx['allocation']->id,
        'hostel_building_id' => $ctx['building']->id,
        'direction' => 'OUT',
        'source_channel' => 'MOBILE_APP',
        'verification_status' => 'VERIFIED',
        'latitude' => 20.4625,
        'longitude' => 85.8830,
        'gps_accuracy_meters' => 10.0,
        'location_method' => 'GPS_GEOFENCE',
        'client_captured_at' => Carbon::now()->subSeconds(60),
        'occurred_at' => Carbon::now()->subSeconds(60),
        'created_at' => Carbon::now()->subSeconds(60),
    ]);

    $res = $service->evaluateLocation($ctx['student'], [
        'latitude' => 20.2961,
        'longitude' => 85.8245,
        'gps_accuracy_meters' => 10.0,
        'is_mocked' => false,
        'captured_at' => Carbon::now('UTC')->toIso8601String(),
    ], $ctx['building']);

    expect($res['valid'])->toBeFalse();
    expect($res['error_code'])->toBe('IMPOSSIBLE_TRAVEL_DETECTED');
    expect($res['implied_speed_kmh'])->toBeGreaterThan(120);
});

it('supports Wi-Fi BSSID SHA-256 fallback and rotating Gate QR token fallback', function () {
    $ctx = setupLocationTestContext();
    $service = app(LocationIntegrityService::class);

    // 1) GPS unavailable, valid Wi-Fi BSSID fallback
    $wifiRes = $service->evaluateLocation($ctx['student'], [
        'wifi_bssid_hash' => $ctx['bssidRaw'],
    ], $ctx['building']);

    expect($wifiRes['valid'])->toBeTrue();
    expect($wifiRes['location_method'])->toBe('WIFI_BSSID');

    // 2) GPS inaccurate (>35m), valid rotating Gate QR token
    $qr = $service->generateGateQrToken($ctx['location'], time());
    $qrRes = $service->evaluateLocation($ctx['student'], [
        'latitude' => 20.2961,
        'longitude' => 85.8245,
        'gps_accuracy_meters' => 60.0,
        'gate_qr_token' => $qr['token'],
    ], $ctx['building']);

    expect($qrRes['valid'])->toBeTrue();
    expect($qrRes['location_method'])->toBe('GATE_QR');

    // 3) Expired Gate QR token rejected
    $expiredQr = $service->generateGateQrToken($ctx['location'], time() - 300);
    $expiredRes = $service->verifyGateQrToken($expiredQr['token'], $ctx['building'], time());
    expect($expiredRes['valid'])->toBeFalse();
    expect($expiredRes['error_code'])->toBe('GATE_QR_EXPIRED');
});

it('verifies hardware-backed ECDSA P-256 device signatures and rejects tampered or rooted devices', function () {
    $ctx = setupLocationTestContext();
    $service = app(LocationIntegrityService::class);

    $ecConfig = [
        'private_key_type' => OPENSSL_KEYTYPE_EC,
        'curve_name' => 'prime256v1',
    ];
    $privKey = @openssl_pkey_new($ecConfig);
    if ($privKey === false) {
        $sslCnf = dirname(PHP_BINARY) . DIRECTORY_SEPARATOR . 'extras' . DIRECTORY_SEPARATOR . 'ssl' . DIRECTORY_SEPARATOR . 'openssl.cnf';
        if (is_file($sslCnf)) {
            $ecConfig['config'] = $sslCnf;
            $privKey = openssl_pkey_new($ecConfig);
        }
    }
    expect($privKey)->not->toBeFalse();
    $details = openssl_pkey_get_details($privKey);
    $pubPem = $details['key'];

    $device = AttendanceDevice::create([
        'device_uuid' => (string) Str::uuid(),
        'device_type' => 'STUDENT_MOBILE',
        'user_id' => $ctx['user']->id,
        'hostel_building_id' => $ctx['building']->id,
        'device_name' => 'iPhone 15',
        'device_fingerprint_hash' => hash('sha256', 'iphone-fp'),
        'public_key_pem' => $pubPem,
        'status' => 'ACTIVE',
    ]);

    $canonicalPayload = "OUT|{$device->device_uuid}|nonce123|20.2961|85.8245";
    $rawSig = '';
    openssl_sign($canonicalPayload, $rawSig, $privKey, OPENSSL_ALGO_SHA256);
    $sigB64 = base64_encode($rawSig);

    // Valid signature & attestation
    $ok = $service->verifyDeviceAttestation($device, [
        'device_fingerprint_hash' => $device->device_fingerprint_hash,
        'is_rooted' => false,
        'canonical_payload' => $canonicalPayload,
        'signature' => $sigB64,
    ]);
    expect($ok['valid'])->toBeTrue();

    // Tampered payload rejected
    $tampered = $service->verifyDeviceAttestation($device, [
        'device_fingerprint_hash' => $device->device_fingerprint_hash,
        'is_rooted' => false,
        'canonical_payload' => $canonicalPayload . '|TAMPERED',
        'signature' => $sigB64,
    ]);
    expect($tampered['valid'])->toBeFalse();
    expect($tampered['error_code'])->toBe('INVALID_HARDWARE_SIGNATURE');

    // Rooted device rejected
    $rooted = $service->verifyDeviceAttestation($device, [
        'is_rooted' => true,
    ]);
    expect($rooted['valid'])->toBeFalse();
    expect($rooted['error_code'])->toBe('DEVICE_INTEGRITY_FAILED');

    // Revoked device rejected
    $device->update(['status' => 'REVOKED']);
    $revoked = $service->verifyDeviceAttestation($device, []);
    expect($revoked['valid'])->toBeFalse();
    expect($revoked['error_code'])->toBe('DEVICE_NOT_ACTIVE');
});
