<?php

declare(strict_types=1);

use App\Models\ApprovedLocation;
use App\Models\AttendanceDevice;
use App\Models\AttendanceTransaction;
use App\Models\AuditLog;
use App\Models\BedAllocation;
use App\Models\HostelAttendance;
use App\Models\HostelBed;
use App\Models\HostelBuilding;
use App\Models\HostelFloor;
use App\Models\HostelGatePass;
use App\Models\HostelRoom;
use App\Models\MobileApiToken;
use App\Models\MovementException;
use App\Models\ParentStudent;
use App\Models\Student;
use App\Models\StudentPermission;
use App\Models\User;
use App\Services\SmartAttendance\AtomicAttendanceService;
use App\Services\SmartAttendance\Exceptions\PolicyViolationException;
use Carbon\Carbon;
use Database\Seeders\HostelRoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function setupMobileStudentContext(array $overrides = []): array
{
    app(HostelRoleAndPermissionSeeder::class)->run();

    $warden = User::create([
        'name' => 'Warden One',
        'email' => 'warden.' . Str::random(6) . '@cttc.gov.in',
        'username' => 'warden_' . Str::random(6),
        'password' => Hash::make('Password@123'),
    ]);
    $warden->assignRole('hostel_warden');

    $parentUser = User::create([
        'name' => 'Parent One',
        'email' => 'parent.' . Str::random(6) . '@cttc.gov.in',
        'username' => 'parent_' . Str::random(6),
        'password' => Hash::make('Password@123'),
    ]);
    $parentUser->assignRole('parent');

    $studentUser = User::create([
        'name' => 'Student One',
        'email' => 'student.' . Str::random(6) . '@cttc.gov.in',
        'username' => 'stud_' . Str::random(6),
        'password' => Hash::make('Password@123'),
    ]);
    $studentUser->assignRole('student');

    $building = HostelBuilding::create([
        'name' => 'Kalam Boys Hostel',
        'code' => 'KBH-' . strtoupper(Str::random(4)),
        'gender_type' => 'boys',
        'total_floors' => 2,
        'warden_id' => $warden->id,
        'status' => 'active',
        'curfew_start_time' => $overrides['curfew_start_time'] ?? '21:00:00',
        'curfew_end_time' => $overrides['curfew_end_time'] ?? '06:00:00',
        'curfew_grace_minutes' => $overrides['curfew_grace_minutes'] ?? 10,
    ]);

    $floor = HostelFloor::create([
        'building_id' => $building->id,
        'floor_number' => 1,
        'floor_name' => 'First Floor',
        'rooms_count' => 1,
        'warden_id' => $warden->id,
        'status' => 'active',
    ]);

    $room = HostelRoom::create([
        'floor_id' => $floor->id,
        'room_number' => '101',
        'room_type' => 'double',
        'ac_type' => 'non_ac',
        'capacity' => 2,
        'base_rent' => 3500,
        'status' => 'active',
    ]);

    $bed = HostelBed::create([
        'hostel_room_id' => $room->id,
        'bed_number' => 'B1',
        'status' => 'occupied',
    ]);

    $student = Student::create([
        'user_id' => $studentUser->id,
        'roll_no' => 'CTTC-' . strtoupper(Str::random(6)),
        'batch' => '2026',
        'date_of_birth' => '2004-05-10',
        'phone' => '9876543210',
        'current_movement_status' => $overrides['current_movement_status'] ?? 'INSIDE',
        'biometric_consent_status' => $overrides['biometric_consent_status'] ?? 'GRANTED',
        'is_minor' => false,
    ]);

    $allocation = BedAllocation::create([
        'bed_id' => $bed->id,
        'student_id' => $student->id,
        'academic_year' => '2026-27',
        'allocation_date' => '2026-06-01',
        'deposit_amount' => 5000,
        'status' => 'active',
    ]);

    ParentStudent::create([
        'parent_user_id' => $parentUser->id,
        'student_id' => $student->id,
        'relationship' => 'father',
        'is_primary_contact' => true,
        'emergency_phone' => '9876543211',
        'is_verified' => true,
    ]);

    $location = ApprovedLocation::create([
        'hostel_building_id' => $building->id,
        'name' => 'Kalam Main Gate',
        'location_type' => 'HOSTEL_GATE',
        'center_latitude' => 20.2961000,
        'center_longitude' => 85.8245000,
        'radius_meters' => 50,
        'is_active' => true,
    ]);

    $device = AttendanceDevice::create([
        'device_uuid' => (string) Str::uuid(),
        'device_type' => 'STUDENT_MOBILE',
        'user_id' => $studentUser->id,
        'hostel_building_id' => $building->id,
        'device_name' => 'Pixel 8',
        'device_fingerprint_hash' => hash('sha256', 'fp-' . Str::random(8)),
        'status' => 'ACTIVE',
        'last_heartbeat_at' => now(),
    ]);

    $tokenPair = MobileApiToken::issuePair(
        user: $studentUser,
        device: $device,
        deviceFingerprintHash: $device->device_fingerprint_hash,
    );

    return compact(
        'warden',
        'parentUser',
        'studentUser',
        'building',
        'allocation',
        'student',
        'location',
        'device',
        'tokenPair'
    );
}

it('completes atomic OUT -> IN attendance flow, calculates duration_outside_minutes, and syncs hostel records', function () {
    $ctx = setupMobileStudentContext();
    $student = $ctx['student'];
    $device = $ctx['device'];
    $token = $ctx['tokenPair']['access_token'];

    Http::fake([
        '*/internal/v1/verify' => Http::response([
            'liveness_passed' => true,
            'liveness_score' => 0.94,
            'attack_type' => 'NONE',
            'face_matched' => true,
            'similarity' => 0.82,
            'matched_point_id' => (string) Str::uuid(),
            'inference_ms' => 95,
            'model_version' => 'antispf_mn3_minifas_v2',
        ], 200),
    ]);

    // 14:00 IST (08:30 UTC) -> Outside curfew window (21:00 - 06:00 IST)
    Carbon::setTestNow(Carbon::create(2026, 11, 27, 14, 0, 0, 'Asia/Kolkata')->utc());

    $outChallenge = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/challenge', ['direction' => 'OUT']);

    $outChallenge->assertStatus(200)->assertJsonStructure(['challenge_nonce', 'challenge_type']);

    $outKey = (string) Str::uuid();
    $outResp = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/submit', [
        'idempotency_key' => $outKey,
        'direction' => 'OUT',
        'challenge_nonce' => $outChallenge->json('challenge_nonce'),
        'frames_base64' => [base64_encode('frame1'), base64_encode('frame2')],
        'latitude' => 20.29612,
        'longitude' => 85.82452,
        'gps_accuracy_meters' => 10.5,
        'is_mocked' => false,
    ]);

    $outResp->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('direction', 'OUT')
        ->assertJsonPath('current_status', 'OUTSIDE')
        ->assertJsonPath('idempotent_replay', false);

    $outTxId = $outResp->json('transaction_id');
    expect($student->fresh()->current_movement_status)->toBe('OUTSIDE');

    // Return 75 minutes later at 15:15 IST (before 21:00 curfew)
    Carbon::setTestNow(Carbon::create(2026, 11, 27, 15, 15, 0, 'Asia/Kolkata')->utc());

    $inChallenge = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/challenge', ['direction' => 'IN']);

    $inChallenge->assertStatus(200);

    $inKey = (string) Str::uuid();
    $inResp = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/submit', [
        'idempotency_key' => $inKey,
        'direction' => 'IN',
        'challenge_nonce' => $inChallenge->json('challenge_nonce'),
        'frames_base64' => [base64_encode('frame1')],
        'latitude' => 20.29611,
        'longitude' => 85.82451,
        'gps_accuracy_meters' => 8.0,
        'is_mocked' => false,
    ]);

    $inResp->assertStatus(201)
        ->assertJsonPath('direction', 'IN')
        ->assertJsonPath('current_status', 'INSIDE')
        ->assertJsonPath('duration_outside_minutes', 75)
        ->assertJsonPath('is_late', false)
        ->assertJsonPath('late_by_minutes', 0)
        ->assertJsonPath('paired_transaction_id', $outTxId);

    $outTx = AttendanceTransaction::findOrFail($outTxId);
    expect($outTx->paired_transaction_id)->toBe($inResp->json('transaction_id'));
    expect($student->fresh()->current_movement_status)->toBe('INSIDE');

    $daily = HostelAttendance::where('bed_allocation_id', $ctx['allocation']->id)->first();
    expect($daily)->not->toBeNull();
    expect($daily->status)->toBe('present');

    // Parent & student database notifications dispatched for OUT and IN
    expect(DB::table('notifications')->where('notifiable_id', $ctx['parentUser']->id)->count())->toBeGreaterThanOrEqual(2);

    Carbon::setTestNow();
});

it('calculates curfew lateness after grace period and enforces curfew exit pass requirement', function () {
    $ctx = setupMobileStudentContext([
        'curfew_start_time' => '21:00:00',
        'curfew_end_time' => '06:00:00',
        'curfew_grace_minutes' => 10,
    ]);
    $student = $ctx['student'];
    $service = app(AtomicAttendanceService::class);

    // Attempting OUT at 21:30 IST without a pass must throw CURFEW_PASS_REQUIRED (403)
    $curfewExitUtc = Carbon::create(2026, 11, 27, 21, 30, 0, 'Asia/Kolkata')->utc();
    expect(fn () => $service->markAttendance([
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $student->id,
        'direction' => 'OUT',
        'occurred_at' => $curfewExitUtc,
    ]))->toThrow(PolicyViolationException::class, 'curfew hours');

    // Student exits legitimately at 18:00 IST with no special extension
    $service->markAttendance([
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $student->id,
        'direction' => 'OUT',
        'occurred_at' => Carbon::create(2026, 11, 27, 18, 0, 0, 'Asia/Kolkata')->utc(),
    ]);

    // Returns at 21:35 IST (curfew 21:00 + 10m grace = 21:10 cutoff -> 35 min late)
    $inReceipt = $service->markAttendance([
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $student->id,
        'direction' => 'IN',
        'occurred_at' => Carbon::create(2026, 11, 27, 21, 35, 0, 'Asia/Kolkata')->utc(),
    ]);

    expect($inReceipt['is_late'])->toBeTrue();
    expect($inReceipt['late_by_minutes'])->toBe(35);
    expect($inReceipt['duration_outside_minutes'])->toBe(215);

    // Warden and parent notified of LATE_RETURN
    expect(DB::table('notifications')->where('notifiable_id', $ctx['warden']->id)->count())->toBeGreaterThanOrEqual(1);

    // Active curfew-exempt StudentPermission allows exit during curfew & syncs gate pass
    $gatePass = HostelGatePass::create([
        'pass_number' => 'GP-' . strtoupper(Str::random(6)),
        'student_id' => $student->id,
        'departure_time' => Carbon::create(2026, 11, 28, 21, 15, 0, 'Asia/Kolkata')->utc(),
        'expected_return_time' => Carbon::create(2026, 11, 29, 8, 0, 0, 'Asia/Kolkata')->utc(),
        'purpose' => 'Family Emergency',
        'destination' => 'Bhubaneswar',
        'approval_status' => 'approved',
        'approved_by' => $ctx['warden']->id,
        'approved_at' => now(),
        'status' => 'inside',
    ]);

    $perm = StudentPermission::create([
        'student_id' => $student->id,
        'gate_pass_id' => $gatePass->id,
        'permission_type' => 'NIGHT_OUT',
        'valid_from' => Carbon::create(2026, 11, 28, 20, 0, 0, 'Asia/Kolkata')->utc(),
        'valid_until' => Carbon::create(2026, 11, 29, 8, 0, 0, 'Asia/Kolkata')->utc(),
        'curfew_exempt' => true,
        'status' => 'ACTIVE',
        'approved_by_user_id' => $ctx['warden']->id,
    ]);

    $nightOutReceipt = $service->markAttendance([
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $student->id,
        'direction' => 'OUT',
        'student_permission_id' => $perm->id,
        'occurred_at' => Carbon::create(2026, 11, 28, 21, 30, 0, 'Asia/Kolkata')->utc(),
    ]);

    expect($nightOutReceipt['direction'])->toBe('OUT');
    expect($gatePass->fresh()->status)->toBe('outside');
});

it('returns 409 and persists MISSING_OUT and MISSING_IN exceptions on state conflict / double-tap', function () {
    $ctx = setupMobileStudentContext(['current_movement_status' => 'INSIDE']);
    $device = $ctx['device'];
    $token = $ctx['tokenPair']['access_token'];

    Http::fake([
        '*/internal/v1/verify' => Http::response([
            'liveness_passed' => true,
            'liveness_score' => 0.92,
            'attack_type' => 'NONE',
            'face_matched' => true,
            'similarity' => 0.78,
            'inference_ms' => 80,
        ], 200),
    ]);

    Carbon::setTestNow(Carbon::create(2026, 11, 27, 12, 0, 0, 'Asia/Kolkata')->utc());

    // 1) Student is INSIDE and taps IN -> 409 STATE_CONFLICT_MISSING_OUT
    $c1 = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/challenge', ['direction' => 'IN']);

    $resp1 = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/submit', [
        'idempotency_key' => (string) Str::uuid(),
        'direction' => 'IN',
        'challenge_nonce' => $c1->json('challenge_nonce'),
        'frames_base64' => [base64_encode('f1')],
        'latitude' => 20.2961,
        'longitude' => 85.8245,
        'gps_accuracy_meters' => 10,
    ]);

    $resp1->assertStatus(409)
        ->assertJsonPath('success', false)
        ->assertJsonPath('error_code', 'STATE_CONFLICT_MISSING_OUT');

    $ex1 = MovementException::findOrFail($resp1->json('exception_id'));
    expect($ex1->exception_type)->toBe('MISSING_OUT');
    expect($ex1->status)->toBe('OPEN');
    expect(AuditLog::where('action', 'STATE_CONFLICT_MISSING_OUT')->exists())->toBeTrue();

    // 2) Transition student to OUTSIDE, then double-tap OUT -> 409 STATE_CONFLICT_MISSING_IN
    $c2 = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/challenge', ['direction' => 'OUT']);

    $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/submit', [
        'idempotency_key' => (string) Str::uuid(),
        'direction' => 'OUT',
        'challenge_nonce' => $c2->json('challenge_nonce'),
        'frames_base64' => [base64_encode('f1')],
        'latitude' => 20.2961,
        'longitude' => 85.8245,
        'gps_accuracy_meters' => 10,
    ])->assertStatus(201);

    $c3 = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/challenge', ['direction' => 'OUT']);

    $resp2 = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/submit', [
        'idempotency_key' => (string) Str::uuid(),
        'direction' => 'OUT',
        'challenge_nonce' => $c3->json('challenge_nonce'),
        'frames_base64' => [base64_encode('f1')],
        'latitude' => 20.2961,
        'longitude' => 85.8245,
        'gps_accuracy_meters' => 10,
    ]);

    $resp2->assertStatus(409)
        ->assertJsonPath('error_code', 'STATE_CONFLICT_MISSING_IN');

    $ex2 = MovementException::findOrFail($resp2->json('exception_id'));
    expect($ex2->exception_type)->toBe('MISSING_IN');
    expect($ex2->status)->toBe('OPEN');

    Carbon::setTestNow();
});

it('replays idempotent attendance submission without creating duplicate transactions', function () {
    $ctx = setupMobileStudentContext();
    $device = $ctx['device'];
    $token = $ctx['tokenPair']['access_token'];

    Http::fake([
        '*/internal/v1/verify' => Http::response([
            'liveness_passed' => true,
            'liveness_score' => 0.95,
            'attack_type' => 'NONE',
            'face_matched' => true,
            'similarity' => 0.88,
            'inference_ms' => 70,
        ], 200),
    ]);

    Carbon::setTestNow(Carbon::create(2026, 11, 27, 11, 0, 0, 'Asia/Kolkata')->utc());

    $c = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/challenge', ['direction' => 'OUT']);

    $nonce = $c->json('challenge_nonce');
    $idemKey = (string) Str::uuid();

    $payload = [
        'idempotency_key' => $idemKey,
        'direction' => 'OUT',
        'challenge_nonce' => $nonce,
        'frames_base64' => [base64_encode('frame')],
        'latitude' => 20.2961,
        'longitude' => 85.8245,
        'gps_accuracy_meters' => 9.0,
    ];

    $first = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/submit', $payload);

    $first->assertStatus(201)->assertJsonPath('idempotent_replay', false);

    // Network retry with the exact same idempotency_key and already-consumed nonce
    $replay = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/submit', $payload);

    $replay->assertStatus(200)
        ->assertJsonPath('idempotent_replay', true)
        ->assertJsonPath('transaction_id', $first->json('transaction_id'));

    expect(AttendanceTransaction::where('idempotency_key', $idemKey)->count())->toBe(1);

    Carbon::setTestNow();
});
