<?php

declare(strict_types=1);

use App\Models\AttendanceDevice;
use App\Models\AttendanceTransaction;
use App\Models\AuthenticationLog;
use App\Models\BedAllocation;
use App\Models\HostelBed;
use App\Models\HostelBuilding;
use App\Models\HostelFloor;
use App\Models\HostelRoom;
use App\Models\MovementException;
use App\Models\Student;
use App\Models\User;
use App\Models\WardenApproval;
use Carbon\Carbon;
use Database\Seeders\HostelRoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function signDeskHttpRequest(AttendanceDevice $desk, string $secretKey, string $method, string $uri, string $rawBody): array
{
    $timestamp = (string) now()->timestamp;
    $path = '/' . ltrim(parse_url($uri, PHP_URL_PATH) ?: $uri, '/');
    $canonical = strtoupper($method) . "\n{$path}\n{$timestamp}\n" . hash('sha256', $rawBody);
    $sig = base64_encode(sodium_crypto_sign_detached($canonical, $secretKey));

    return [
        'CONTENT_TYPE' => 'application/json',
        'HTTP_ACCEPT' => 'application/json',
        'HTTP_X_DEVICE_ID' => $desk->device_uuid,
        'HTTP_X_DEVICE_TIMESTAMP' => $timestamp,
        'HTTP_X_DEVICE_SIGNATURE' => $sig,
    ];
}

function signOfflineRecord(array $record, string $secretKey): array
{
    $canonical = implode('|', [
        (string) $record['local_seq'],
        (string) $record['idempotency_key'],
        (string) $record['student_id'],
        strtoupper((string) $record['direction']),
        (string) $record['captured_at'],
        (string) $record['frame_sha256'],
    ]);

    $record['signature_ed25519'] = base64_encode(sodium_crypto_sign_detached($canonical, $secretKey));

    return $record;
}

function setupExceptionsContext(): array
{
    app(HostelRoleAndPermissionSeeder::class)->run();

    $warden = User::create([
        'name' => 'Primary Warden',
        'email' => 'pwarden.' . Str::random(5) . '@cttc.gov.in',
        'username' => 'pwarden_' . Str::random(5),
        'password' => Hash::make('Password@123'),
    ]);
    $warden->assignRole('hostel_warden');

    $adminApprover = User::create([
        'name' => 'Attendance Admin',
        'email' => 'attadmin.' . Str::random(5) . '@cttc.gov.in',
        'username' => 'attadmin_' . Str::random(5),
        'password' => Hash::make('Password@123'),
    ]);
    $adminApprover->assignRole('attendance_admin');

    $studentUser = User::create([
        'name' => 'Offline Student',
        'email' => 'offstud.' . Str::random(5) . '@cttc.gov.in',
        'username' => 'offstud_' . Str::random(5),
        'password' => Hash::make('Password@123'),
    ]);
    $studentUser->assignRole('student');

    $building = HostelBuilding::create([
        'name' => 'Bose Hostel',
        'code' => 'BH-' . strtoupper(Str::random(4)),
        'gender_type' => 'boys',
        'total_floors' => 1,
        'warden_id' => $warden->id,
        'status' => 'active',
    ]);
    $floor = HostelFloor::create([
        'building_id' => $building->id,
        'floor_number' => 1,
        'floor_name' => 'Floor 1',
        'rooms_count' => 1,
        'warden_id' => $warden->id,
        'status' => 'active',
    ]);
    $room = HostelRoom::create([
        'floor_id' => $floor->id,
        'room_number' => '105',
        'room_type' => 'double',
        'ac_type' => 'non_ac',
        'capacity' => 2,
        'base_rent' => 3000,
        'status' => 'active',
    ]);
    $bed = HostelBed::create([
        'hostel_room_id' => $room->id,
        'bed_number' => 'B2',
        'status' => 'occupied',
    ]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'roll_no' => 'OFF-' . strtoupper(Str::random(5)),
        'batch' => '2026',
        'current_movement_status' => 'INSIDE',
        'biometric_consent_status' => 'OPT_OUT_PIN',
        'non_biometric_pin_hash' => Hash::make('246810'),
    ]);
    BedAllocation::create([
        'bed_id' => $bed->id,
        'student_id' => $student->id,
        'academic_year' => '2026-27',
        'allocation_date' => '2026-06-01',
        'status' => 'active',
    ]);

    $kp = sodium_crypto_sign_keypair();
    $pubB64 = base64_encode(sodium_crypto_sign_publickey($kp));
    $privKey = sodium_crypto_sign_secretkey($kp);

    $deskDevice = AttendanceDevice::create([
        'device_uuid' => (string) Str::uuid(),
        'device_type' => 'WARDEN_DESK_PC',
        'hostel_building_id' => $building->id,
        'device_name' => 'Bose Desk PC',
        'device_fingerprint_hash' => hash('sha256', 'bose-desk-fp'),
        'public_key_pem' => $pubB64,
        'last_synced_seq' => 0,
        'status' => 'ACTIVE',
    ]);

    $wardenToken = 'warden-session-' . Str::random(16);
    Cache::put("desk:warden_session:{$wardenToken}", ['user_id' => $warden->id], now()->addMinutes(30));

    return compact('warden', 'adminApprover', 'studentUser', 'building', 'student', 'deskDevice', 'privKey', 'wardenToken');
}

it('supports all 9 Smart Attendance movement exception types and their resolution lifecycle', function () {
    $ctx = setupExceptionsContext();

    $types = [
        'MISSING_OUT',
        'MISSING_IN',
        'UNPAIRED_LATE',
        'LIVENESS_FAILURE',
        'LOW_CONFIDENCE_FACE',
        'GPS_SPOOF_ATTEMPT',
        'DEVICE_INTEGRITY_FAIL',
        'OFFLINE_CONFLICT',
        'MANUAL_OVERRIDE',
    ];

    foreach ($types as $idx => $type) {
        MovementException::create([
            'student_id' => $ctx['student']->id,
            'hostel_building_id' => $ctx['building']->id,
            'exception_type' => $type,
            'severity' => $idx % 2 === 0 ? 'HIGH' : 'CRITICAL',
            'status' => 'OPEN',
            'evidence_json' => ['case' => $type],
            'detected_at' => Carbon::now('UTC'),
        ]);
    }

    expect(MovementException::where('student_id', $ctx['student']->id)->count())->toBe(9);
    foreach ($types as $type) {
        expect(MovementException::where('exception_type', $type)->exists())->toBeTrue();
    }
});

it('executes Warden manual override to resolve an exception and enforces dual-approval for >24h retroactive entries', function () {
    $ctx = setupExceptionsContext();
    $desk = $ctx['deskDevice'];
    $priv = $ctx['privKey'];

    $openException = MovementException::create([
        'student_id' => $ctx['student']->id,
        'hostel_building_id' => $ctx['building']->id,
        'exception_type' => 'MISSING_OUT',
        'severity' => 'HIGH',
        'status' => 'OPEN',
        'detected_at' => Carbon::now('UTC')->subHours(2),
    ]);

    // 1) Retroactive >24h override WITHOUT secondary_approver_user_id -> 403 SECONDARY_APPROVAL_REQUIRED
    $oldTimestamp = Carbon::now('UTC')->subHours(30)->toIso8601String();
    $bodyNoDual = json_encode([
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $ctx['student']->id,
        'direction' => 'OUT',
        'mode' => 'MANUAL_OVERRIDE',
        'reason_code' => 'GATE_POWER_OUTAGE',
        'remarks' => 'Power failure at gate yesterday',
        'warden_auth_token' => $ctx['wardenToken'],
        'occurred_at' => $oldTimestamp,
        'exception_id' => $openException->id,
    ]);

    $respNoDual = $this->call(
        'POST',
        '/api/v1/desk/warden/override',
        [],
        [],
        [],
        signDeskHttpRequest($desk, $priv, 'POST', '/api/v1/desk/warden/override', $bodyNoDual),
        $bodyNoDual
    );

    $respNoDual->assertStatus(403)->assertJsonPath('error_code', 'SECONDARY_APPROVAL_REQUIRED');
    expect($openException->fresh()->status)->toBe('OPEN');

    // 2) Retroactive >24h override WITH distinct secondary_approver_user_id -> 201 and resolves exception
    $bodyWithDual = json_encode([
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $ctx['student']->id,
        'direction' => 'OUT',
        'mode' => 'MANUAL_OVERRIDE',
        'reason_code' => 'GATE_POWER_OUTAGE',
        'remarks' => 'Co-approved by Attendance Admin',
        'warden_auth_token' => $ctx['wardenToken'],
        'secondary_approver_user_id' => $ctx['adminApprover']->id,
        'occurred_at' => $oldTimestamp,
        'exception_id' => $openException->id,
    ]);

    $respDual = $this->call(
        'POST',
        '/api/v1/desk/warden/override',
        [],
        [],
        [],
        signDeskHttpRequest($desk, $priv, 'POST', '/api/v1/desk/warden/override', $bodyWithDual),
        $bodyWithDual
    );

    $respDual->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('source_channel', 'WARDEN_MANUAL')
        ->assertJsonPath('verification_status', 'MANUAL_OVERRIDE');

    $resolved = $openException->fresh();
    expect($resolved->status)->toBe('RESOLVED');
    expect($resolved->compensating_transaction_id)->toBe($respDual->json('transaction_id'));

    $approval = WardenApproval::findOrFail($resolved->warden_approval_id);
    expect($approval->approver_user_id)->toBe($ctx['warden']->id);
    expect($approval->secondary_approver_user_id)->toBe($ctx['adminApprover']->id);
});

it('syncs Ed25519-signed offline desk records, handles replay, and rejects tampered signatures and sequence gaps', function () {
    $ctx = setupExceptionsContext();
    $desk = $ctx['deskDevice'];
    $priv = $ctx['privKey'];
    $student = $ctx['student'];

    $t1 = Carbon::create(2026, 11, 27, 10, 0, 0, 'Asia/Kolkata')->utc()->toIso8601String();
    $t2 = Carbon::create(2026, 11, 27, 12, 0, 0, 'Asia/Kolkata')->utc()->toIso8601String();

    $rec1 = signOfflineRecord([
        'local_seq' => 1,
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $student->id,
        'direction' => 'OUT',
        'captured_at' => $t1,
        'face_score' => 0.85,
        'liveness_score' => 0.94,
        'frame_sha256' => hash('sha256', 'offline-frame-1'),
    ], $priv);

    $rec2 = signOfflineRecord([
        'local_seq' => 2,
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $student->id,
        'direction' => 'IN',
        'captured_at' => $t2,
        'face_score' => 0.87,
        'liveness_score' => 0.96,
        'frame_sha256' => hash('sha256', 'offline-frame-2'),
    ], $priv);

    // 1) Valid sequential batch (seq 1 & 2)
    $batchBody = json_encode([
        'device_uuid' => $desk->device_uuid,
        'records' => [$rec1, $rec2],
    ]);

    $syncOk = $this->call(
        'POST',
        '/api/v1/desk/sync-offline',
        [],
        [],
        [],
        signDeskHttpRequest($desk, $priv, 'POST', '/api/v1/desk/sync-offline', $batchBody),
        $batchBody
    );

    $syncOk->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('acked_seq', 2)
        ->assertJsonPath('committed_count', 2)
        ->assertJsonPath('conflict_count', 0);

    expect($desk->fresh()->last_synced_seq)->toBe(2);
    expect($student->fresh()->current_movement_status)->toBe('INSIDE');

    // 2) Replaying already-acked seq 1 & 2 is idempotently skipped (committed_count = 0)
    $replayResp = $this->call(
        'POST',
        '/api/v1/desk/sync-offline',
        [],
        [],
        [],
        signDeskHttpRequest($desk, $priv, 'POST', '/api/v1/desk/sync-offline', $batchBody),
        $batchBody
    );
    $replayResp->assertStatus(200)
        ->assertJsonPath('acked_seq', 2)
        ->assertJsonPath('committed_count', 0);

    // 3) Sequence gap (sending seq 4 when expected is 3) -> 409 SEQUENCE_GAP_DETECTED
    $recGap = signOfflineRecord([
        'local_seq' => 4,
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $student->id,
        'direction' => 'OUT',
        'captured_at' => Carbon::create(2026, 11, 27, 13, 0, 0, 'Asia/Kolkata')->utc()->toIso8601String(),
        'frame_sha256' => hash('sha256', 'gap-frame'),
    ], $priv);

    $gapBody = json_encode(['device_uuid' => $desk->device_uuid, 'records' => [$recGap]]);
    $gapResp = $this->call(
        'POST',
        '/api/v1/desk/sync-offline',
        [],
        [],
        [],
        signDeskHttpRequest($desk, $priv, 'POST', '/api/v1/desk/sync-offline', $gapBody),
        $gapBody
    );
    $gapResp->assertStatus(409)->assertJsonPath('error_code', 'SEQUENCE_GAP_DETECTED');

    // 4) Tampered Ed25519 record signature at seq 3 -> 400 INVALID_OFFLINE_SIGNATURE
    $recTampered = signOfflineRecord([
        'local_seq' => 3,
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $student->id,
        'direction' => 'OUT',
        'captured_at' => Carbon::create(2026, 11, 27, 13, 5, 0, 'Asia/Kolkata')->utc()->toIso8601String(),
        'frame_sha256' => hash('sha256', 'tamper-frame'),
    ], $priv);
    $recTampered['direction'] = 'IN'; // Tamper after signing

    $tamperBody = json_encode(['device_uuid' => $desk->device_uuid, 'records' => [$recTampered]]);
    $tamperResp = $this->call(
        'POST',
        '/api/v1/desk/sync-offline',
        [],
        [],
        [],
        signDeskHttpRequest($desk, $priv, 'POST', '/api/v1/desk/sync-offline', $tamperBody),
        $tamperBody
    );
    $tamperResp->assertStatus(400)->assertJsonPath('error_code', 'INVALID_OFFLINE_SIGNATURE');
});

it('processes DPDP non-biometric PIN fallback at the Warden Desk and rejects invalid PINs', function () {
    $ctx = setupExceptionsContext();
    $desk = $ctx['deskDevice'];
    $priv = $ctx['privKey'];

    Carbon::setTestNow(Carbon::create(2026, 11, 27, 15, 0, 0, 'Asia/Kolkata')->utc());

    // Wrong PIN -> 401 INVALID_PIN
    $wrongBody = json_encode([
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $ctx['student']->id,
        'direction' => 'OUT',
        'mode' => 'PIN_FALLBACK',
        'pin' => '000000',
        'warden_auth_token' => $ctx['wardenToken'],
    ]);

    $wrongResp = $this->call(
        'POST',
        '/api/v1/desk/warden/override',
        [],
        [],
        [],
        signDeskHttpRequest($desk, $priv, 'POST', '/api/v1/desk/warden/override', $wrongBody),
        $wrongBody
    );
    $wrongResp->assertStatus(401)->assertJsonPath('error_code', 'INVALID_PIN');
    expect(AuthenticationLog::where('channel', 'PIN_FALLBACK')->where('auth_outcome', 'POLICY_DENIED')->exists())->toBeTrue();

    // Correct PIN -> 201 PIN_FALLBACK transaction
    $okBody = json_encode([
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $ctx['student']->id,
        'direction' => 'OUT',
        'mode' => 'PIN_FALLBACK',
        'pin' => '246810',
        'warden_auth_token' => $ctx['wardenToken'],
    ]);

    $okResp = $this->call(
        'POST',
        '/api/v1/desk/warden/override',
        [],
        [],
        [],
        signDeskHttpRequest($desk, $priv, 'POST', '/api/v1/desk/warden/override', $okBody),
        $okBody
    );

    $okResp->assertStatus(201)
        ->assertJsonPath('success', true)
        ->assertJsonPath('source_channel', 'PIN_FALLBACK')
        ->assertJsonPath('current_status', 'OUTSIDE');

    expect(AttendanceTransaction::where('id', $okResp->json('transaction_id'))->where('source_channel', 'PIN_FALLBACK')->exists())->toBeTrue();

    Carbon::setTestNow();
});
