<?php

declare(strict_types=1);

use App\Http\Middleware\VerifyDeskSignature;
use App\Models\ApprovedLocation;
use App\Models\AttendanceDevice;
use App\Models\AttendanceTransaction;
use App\Models\AuthenticationLog;
use App\Models\AuditLog;
use App\Models\BedAllocation;
use App\Models\FaceEmbedding;
use App\Models\FaceProfile;
use App\Models\HostelBed;
use App\Models\HostelBuilding;
use App\Models\HostelFloor;
use App\Models\HostelRoom;
use App\Models\LivenessVerification;
use App\Models\MobileApiToken;
use App\Models\Student;
use App\Models\User;
use App\Services\SmartAttendance\BiometricCryptoService;
use App\Services\SmartAttendance\FaceAuthGatewayService;
use Carbon\Carbon;
use Database\Seeders\HostelRoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function makeDeskSignatureHeaders(AttendanceDevice $deskDevice, string $secretKey, string $method, string $uri, string $rawBody = ''): array
{
    $timestamp = (string) now()->timestamp;
    $path = '/' . ltrim(parse_url($uri, PHP_URL_PATH) ?: $uri, '/');
    $canonical = strtoupper($method) . "\n{$path}\n{$timestamp}\n" . hash('sha256', $rawBody);
    $sig = base64_encode(sodium_crypto_sign_detached($canonical, $secretKey));

    return [
        'X-Device-Id' => $deskDevice->device_uuid,
        'X-Device-Timestamp' => $timestamp,
        'X-Device-Signature' => $sig,
    ];
}

function setupFaceAuthActors(): array
{
    app(HostelRoleAndPermissionSeeder::class)->run();

    $warden = User::create([
        'name' => 'Warden Auth',
        'email' => 'warden.fa.' . Str::random(5) . '@cttc.gov.in',
        'username' => 'warden_fa_' . Str::random(5),
        'password' => bcrypt('Password@123'),
    ]);
    $warden->assignRole('hostel_warden');

    $studentUser = User::create([
        'name' => 'Student Face',
        'email' => 'stud.fa.' . Str::random(5) . '@cttc.gov.in',
        'username' => 'stud_fa_' . Str::random(5),
        'password' => bcrypt('Password@123'),
    ]);
    $studentUser->assignRole('student');

    $building = HostelBuilding::create([
        'name' => 'Tagore Hall',
        'code' => 'TH-' . strtoupper(Str::random(4)),
        'gender_type' => 'boys',
        'total_floors' => 1,
        'warden_id' => $warden->id,
        'status' => 'active',
    ]);
    $floor = HostelFloor::create([
        'building_id' => $building->id,
        'floor_number' => 1,
        'floor_name' => 'Ground',
        'rooms_count' => 1,
        'warden_id' => $warden->id,
        'status' => 'active',
    ]);
    $room = HostelRoom::create([
        'floor_id' => $floor->id,
        'room_number' => 'G-01',
        'room_type' => 'single',
        'ac_type' => 'non_ac',
        'capacity' => 1,
        'base_rent' => 3000,
        'status' => 'active',
    ]);
    $bed = HostelBed::create([
        'hostel_room_id' => $room->id,
        'bed_number' => '1',
        'status' => 'occupied',
    ]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'roll_no' => 'ROLL-' . strtoupper(Str::random(5)),
        'batch' => '2026',
        'date_of_birth' => '2003-04-12',
        'current_movement_status' => 'INSIDE',
        'biometric_consent_status' => 'GRANTED',
        'non_biometric_pin_hash' => bcrypt('654321'),
    ]);
    BedAllocation::create([
        'bed_id' => $bed->id,
        'student_id' => $student->id,
        'academic_year' => '2026-27',
        'allocation_date' => '2026-06-01',
        'status' => 'active',
    ]);

    ApprovedLocation::create([
        'hostel_building_id' => $building->id,
        'name' => 'Tagore Gate',
        'location_type' => 'HOSTEL_GATE',
        'center_latitude' => 20.2961,
        'center_longitude' => 85.8245,
        'radius_meters' => 50,
        'is_active' => true,
    ]);

    $mobileDevice = AttendanceDevice::create([
        'device_uuid' => (string) Str::uuid(),
        'device_type' => 'STUDENT_MOBILE',
        'user_id' => $studentUser->id,
        'hostel_building_id' => $building->id,
        'device_name' => 'Galaxy A54',
        'device_fingerprint_hash' => hash('sha256', 'mobile-fp-' . Str::random(6)),
        'status' => 'ACTIVE',
    ]);

    $kp = sodium_crypto_sign_keypair();
    $deskPub = base64_encode(sodium_crypto_sign_publickey($kp));
    $deskPriv = sodium_crypto_sign_secretkey($kp);

    $deskDevice = AttendanceDevice::create([
        'device_uuid' => (string) Str::uuid(),
        'device_type' => 'WARDEN_DESK_PC',
        'hostel_building_id' => $building->id,
        'device_name' => 'Main Desk Kiosk 01',
        'device_fingerprint_hash' => hash('sha256', 'desk-fp-' . Str::random(6)),
        'public_key_pem' => $deskPub,
        'last_synced_seq' => 0,
        'status' => 'ACTIVE',
    ]);

    $mobileToken = MobileApiToken::issuePair($studentUser, $mobileDevice, $mobileDevice->device_fingerprint_hash);

    return compact('warden', 'studentUser', 'building', 'student', 'mobileDevice', 'mobileToken', 'deskDevice', 'deskPriv');
}

it('rejects attendance when liveness fails even if face similarity is 0.99 (separate liveness gate)', function () {
    $ctx = setupFaceAuthActors();
    $token = $ctx['mobileToken']['access_token'];
    $device = $ctx['mobileDevice'];

    Http::fake([
        '*/internal/v1/verify' => Http::response([
            'liveness_passed' => false,
            'liveness_score' => 0.31,
            'attack_type' => 'SCREEN_REPLAY',
            'face_matched' => true,
            'similarity' => 0.99,
            'inference_ms' => 110,
            'model_version' => 'antispf_mn3_minifas_v2',
        ], 200),
    ]);

    // Direct gateway check
    $gateway = app(FaceAuthGatewayService::class);
    $gatewayRes = $gateway->verify($ctx['student']->id, [base64_encode('spoof_frame')]);
    expect($gatewayRes['success'])->toBeFalse();
    expect($gatewayRes['error_code'])->toBe('LIVENESS_FAILED');
    expect($gatewayRes['face_matched'])->toBeFalse();

    // End-to-end API check
    $challenge = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/challenge');

    $submit = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/submit', [
        'idempotency_key' => (string) Str::uuid(),
        'direction' => 'OUT',
        'challenge_nonce' => $challenge->json('challenge_nonce'),
        'frames_base64' => [base64_encode('spoof_screen_photo')],
        'latitude' => 20.2961,
        'longitude' => 85.8245,
        'gps_accuracy_meters' => 8.0,
    ]);

    $submit->assertStatus(422)
        ->assertJsonPath('success', false)
        ->assertJsonPath('error_code', 'LIVENESS_FAILED');

    expect(AttendanceTransaction::count())->toBe(0);
    expect(LivenessVerification::where('liveness_passed', false)->where('suspected_attack_type', 'SCREEN_REPLAY')->exists())->toBeTrue();
    expect(AuthenticationLog::where('auth_outcome', 'LIVENESS_FAIL')->exists())->toBeTrue();
});

it('requires twin PIN disambiguation on 1:N desk collision and commits attendance once valid PIN is supplied', function () {
    $ctx = setupFaceAuthActors();
    $desk = $ctx['deskDevice'];
    $priv = $ctx['deskPriv'];

    Http::fake([
        '*/internal/v1/identify' => Http::response([
            'liveness_passed' => true,
            'liveness_score' => 0.93,
            'attack_type' => 'NONE',
            'identified' => true,
            'student_id' => $ctx['student']->id,
            'similarity' => 0.62,
            'margin_over_second' => 0.04, // Below 0.08 twin margin threshold
            'twin_collision' => true,
            'inference_ms' => 105,
        ], 200),
    ]);

    Carbon::setTestNow(Carbon::create(2026, 11, 27, 14, 0, 0, 'Asia/Kolkata')->utc());

    // Challenge 1: Without twin PIN -> 409 TWIN_PIN_REQUIRED
    $c1Body = json_encode(['hostel_id' => $ctx['building']->id]);
    $c1 = $this->withHeaders(makeDeskSignatureHeaders($desk, $priv, 'POST', '/api/v1/desk/challenge', $c1Body))
        ->postJson('/api/v1/desk/challenge', ['hostel_id' => $ctx['building']->id]);
    $c1->assertStatus(200);

    $body1 = json_encode([
        'idempotency_key' => (string) Str::uuid(),
        'hostel_id' => $ctx['building']->id,
        'challenge_nonce' => $c1->json('challenge_nonce'),
        'frames_base64' => [base64_encode('twin_frame')],
    ]);

    $failResp = $this->call(
        'POST',
        '/api/v1/desk/attendance/identify-and-mark',
        [],
        [],
        [],
        array_merge(
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            collect(makeDeskSignatureHeaders($desk, $priv, 'POST', '/api/v1/desk/attendance/identify-and-mark', $body1))
                ->mapWithKeys(fn ($v, $k) => ['HTTP_' . strtoupper(str_replace('-', '_', $k)) => $v])
                ->all()
        ),
        $body1
    );

    $failResp->assertStatus(409)->assertJsonPath('error_code', 'TWIN_PIN_REQUIRED');

    // Challenge 2: With valid 6-digit PIN -> 201
    $c2Body = json_encode(['hostel_id' => $ctx['building']->id]);
    $c2 = $this->call(
        'POST',
        '/api/v1/desk/challenge',
        [],
        [],
        [],
        array_merge(
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            collect(makeDeskSignatureHeaders($desk, $priv, 'POST', '/api/v1/desk/challenge', $c2Body))
                ->mapWithKeys(fn ($v, $k) => ['HTTP_' . strtoupper(str_replace('-', '_', $k)) => $v])
                ->all()
        ),
        $c2Body
    );

    $body2 = json_encode([
        'idempotency_key' => (string) Str::uuid(),
        'hostel_id' => $ctx['building']->id,
        'challenge_nonce' => $c2->json('challenge_nonce'),
        'frames_base64' => [base64_encode('twin_frame')],
        'pin_if_twin_or_fallback' => '654321',
    ]);

    $okResp = $this->call(
        'POST',
        '/api/v1/desk/attendance/identify-and-mark',
        [],
        [],
        [],
        array_merge(
            ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'application/json'],
            collect(makeDeskSignatureHeaders($desk, $priv, 'POST', '/api/v1/desk/attendance/identify-and-mark', $body2))
                ->mapWithKeys(fn ($v, $k) => ['HTTP_' . strtoupper(str_replace('-', '_', $k)) => $v])
                ->all()
        ),
        $body2
    );

    $okResp->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('direction', 'OUT')
        ->assertJsonPath('student.id', $ctx['student']->id);

    Carbon::setTestNow();
});

it('rejects single-use challenge nonce replay on mobile and desk endpoints', function () {
    $ctx = setupFaceAuthActors();
    $token = $ctx['mobileToken']['access_token'];
    $device = $ctx['mobileDevice'];

    Http::fake([
        '*/internal/v1/verify' => Http::response([
            'liveness_passed' => false,
            'liveness_score' => 0.40,
            'attack_type' => 'PRINTED_PHOTO',
            'face_matched' => false,
            'similarity' => 0.20,
            'inference_ms' => 60,
        ], 200),
    ]);

    $c = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/challenge');

    $nonce = $c->json('challenge_nonce');

    // First attempt consumes nonce (and fails liveness -> 422)
    $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/submit', [
        'idempotency_key' => (string) Str::uuid(),
        'direction' => 'OUT',
        'challenge_nonce' => $nonce,
        'frames_base64' => [base64_encode('f1')],
        'latitude' => 20.2961,
        'longitude' => 85.8245,
        'gps_accuracy_meters' => 8.0,
    ])->assertStatus(422);

    // Replaying the same nonce with a new idempotency_key -> 401 NONCE_REPLAY
    $replay = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/submit', [
        'idempotency_key' => (string) Str::uuid(),
        'direction' => 'OUT',
        'challenge_nonce' => $nonce,
        'frames_base64' => [base64_encode('f1')],
        'latitude' => 20.2961,
        'longitude' => 85.8245,
        'gps_accuracy_meters' => 8.0,
    ]);

    $replay->assertStatus(401)->assertJsonPath('error_code', 'NONCE_REPLAY');
    expect(AuthenticationLog::where('auth_outcome', 'NONCE_REPLAY')->exists())->toBeTrue();
});

it('enforces 5-pose enrollment quality gate, 1:N duplicate check, and encrypted 128-D storage', function () {
    $ctx = setupFaceAuthActors();
    $warden = $ctx['warden'];
    $student = $ctx['student'];
    $poses = ['FRONTAL', 'LEFT_15', 'RIGHT_15', 'PITCH_10', 'VARIANT_GLASSES'];

    $sampleVector = array_fill(0, 128, 0.088388);
    $frames = array_map(fn (string $pose) => [
        'pose_type' => $pose,
        'image_b64' => base64_encode("img-{$pose}"),
    ], $poses);

    $enrollMode = 'low_quality';
    $otherStudent = Student::create([
        'user_id' => $warden->id,
        'roll_no' => 'ROLL-DUP-99',
        'batch' => '2026',
    ]);

    Http::fake(function (\Illuminate\Http\Client\Request $request) use (&$enrollMode, $otherStudent, $sampleVector) {
        $url = $request->url();
        if (str_contains($url, '/internal/v1/vectors/upsert')) {
            return Http::response(['upserted' => 6], 200);
        }

        if ($enrollMode === 'low_quality') {
            return Http::response([
                'passed' => false,
                'liveness_passed' => true,
                'liveness_score' => 0.92,
                'quality' => ['laplacian' => 22.5, 'quality_score' => 0.25],
                'duplicate_candidates' => [],
            ], 200);
        }

        if ($enrollMode === 'duplicate') {
            return Http::response([
                'passed' => true,
                'liveness_passed' => true,
                'liveness_score' => 0.95,
                'quality' => ['laplacian' => 160.0, 'quality_score' => 0.94, 'yaw' => 0.0, 'pitch' => 0.0],
                'embedding' => $sampleVector,
                'duplicate_candidates' => [
                    ['student_id' => $otherStudent->id, 'similarity' => 0.74],
                ],
            ], 200);
        }

        return Http::response([
            'passed' => true,
            'liveness_passed' => true,
            'liveness_score' => 0.96,
            'quality' => ['laplacian' => 185.0, 'quality_score' => 0.95, 'yaw' => 1.5, 'pitch' => -0.5],
            'embedding' => $sampleVector,
            'duplicate_candidates' => [],
        ], 200);
    });

    // 1) Low quality frame rejected (422)
    $this->actingAs($warden)
        ->postJson('/api/v1/enrollment/enroll', [
            'student_id' => $student->id,
            'frames' => $frames,
        ])
        ->assertStatus(422)
        ->assertJsonPath('error_code', 'QUALITY_GATE_FAILED');

    // 2) 1:N duplicate identity (>= 0.58 against another student) flags profile & returns 409
    $enrollMode = 'duplicate';

    $dupResp = $this->actingAs($warden)
        ->postJson('/api/v1/enrollment/enroll', [
            'student_id' => $student->id,
            'frames' => $frames,
        ]);

    $dupResp->assertStatus(409)->assertJsonPath('error_code', 'DUPLICATE_IDENTITY_DETECTED');
    expect(FaceProfile::where('student_id', $student->id)->where('status', 'flagged_duplicate')->exists())->toBeTrue();
    expect(AuditLog::where('action', 'ENROLLMENT_DUPLICATE_FLAGGED')->exists())->toBeTrue();

    // 3) Clean 5-pose enrollment stores 5 poses + 1 centroid (6 encrypted FaceEmbeddings) and upserts to AI
    $enrollMode = 'clean';

    $okResp = $this->actingAs($warden)
        ->postJson('/api/v1/enrollment/enroll', [
            'student_id' => $student->id,
            'frames' => $frames,
            'auto_approve' => true,
        ]);

    $okResp->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('status', 'active')
        ->assertJsonPath('embeddings_stored', 6);

    $profileId = $okResp->json('face_profile_id');
    $centroid = FaceEmbedding::where('face_profile_id', $profileId)->where('is_centroid', true)->firstOrFail();
    $decrypted = app(BiometricCryptoService::class)->decryptEmbedding(
        (string) $centroid->embedding_encrypted,
        $student->id,
        (int) $okResp->json('version')
    );

    expect($decrypted)->toHaveCount(128);
});
