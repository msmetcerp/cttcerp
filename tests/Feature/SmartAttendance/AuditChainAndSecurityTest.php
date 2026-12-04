<?php

declare(strict_types=1);

use App\Models\AttendanceDevice;
use App\Models\BedAllocation;
use App\Models\HostelBed;
use App\Models\HostelBuilding;
use App\Models\HostelFloor;
use App\Models\HostelRoom;
use App\Models\MobileApiToken;
use App\Models\Student;
use App\Models\User;
use App\Services\SmartAttendance\AuditChainService;
use App\Services\SmartAttendance\BiometricCryptoService;
use Database\Seeders\HostelRoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

it('encrypts and decrypts 128-D biometric embeddings with AES-256-GCM envelope encryption and rejects AAD mismatches', function () {
    $crypto = app(BiometricCryptoService::class);
    $embedding = [];
    for ($i = 0; $i < 128; $i++) {
        $embedding[] = sin($i * 0.1) * 0.125;
    }

    $encrypted = $crypto->encryptEmbedding($embedding, studentId: 42, profileVersion: 2);

    expect($encrypted)->toHaveKeys(['ciphertext', 'kms_key_id']);
    expect($encrypted['ciphertext'])->not->toBeEmpty();

    $decrypted = $crypto->decryptEmbedding($encrypted['ciphertext'], studentId: 42, profileVersion: 2);
    expect($decrypted)->toBeArray()->toHaveCount(128);
    expect(abs($decrypted[1] - $embedding[1]))->toBeLessThan(0.00001);

    // Wrong student_id AAD fails authentication tag verification
    expect(fn () => $crypto->decryptEmbedding($encrypted['ciphertext'], studentId: 99, profileVersion: 2))
        ->toThrow(RuntimeException::class);

    // Wrong profileVersion AAD fails authentication tag verification
    expect(fn () => $crypto->decryptEmbedding($encrypted['ciphertext'], studentId: 42, profileVersion: 1))
        ->toThrow(RuntimeException::class);

    // Tampered envelope ciphertext fails authentication tag verification
    $raw = base64_decode($encrypted['ciphertext'], true);
    $raw[strlen($raw) - 1] = chr(ord($raw[strlen($raw) - 1]) ^ 0xFF);
    $tampered = base64_encode($raw);

    expect(fn () => $crypto->decryptEmbedding($tampered, studentId: 42, profileVersion: 2))
        ->toThrow(RuntimeException::class);
});

it('builds a SHA-256 audit hash chain and detects mid-chain or payload tampering', function () {
    $chain = app(AuditChainService::class);

    $log1 = $chain->record('TEST_EVENT_1', 'students', 10, null, ['status' => 'INSIDE'], null, 'system', '127.0.0.1');
    $log2 = $chain->record('TEST_EVENT_2', 'students', 10, ['status' => 'INSIDE'], ['status' => 'OUTSIDE'], null, 'student', '10.0.0.5');
    $log3 = $chain->record('TEST_EVENT_3', 'students', 10, ['status' => 'OUTSIDE'], ['status' => 'INSIDE'], null, 'student', '10.0.0.5');

    expect($log1->prev_hash)->toBe(AuditChainService::GENESIS_HASH);
    expect($log2->prev_hash)->toBe($log1->record_hash);
    expect($log3->prev_hash)->toBe($log2->record_hash);

    $report = $chain->verifyIntegrity();
    expect($report['valid'])->toBeTrue();
    expect($report['total_records'])->toBe(3);
    expect($report['verified_records'])->toBe(3);
    expect($report['head_hash'])->toBe($log3->record_hash);
    expect($report['errors'])->toBeEmpty();

    // Tamper with log2 payload directly in DB without recomputing hashes
    DB::table('audit_logs')
        ->where('id', $log2->id)
        ->update(['new_values' => json_encode(['status' => 'TAMPERED'])]);

    $tamperedReport = $chain->verifyIntegrity();
    expect($tamperedReport['valid'])->toBeFalse();
    expect($tamperedReport['verified_records'])->toBe(2);
    expect($tamperedReport['errors'])->not->toBeEmpty();
    expect($tamperedReport['errors'][0]['audit_log_id'])->toBe($log2->id);
    expect($tamperedReport['errors'][0]['type'])->toBe('RECORD_HASH_MISMATCH');

    // Tamper with prev_hash link on log3
    DB::table('audit_logs')
        ->where('id', $log3->id)
        ->update(['prev_hash' => str_repeat('a', 64)]);

    $brokenLinkReport = $chain->verifyIntegrity();
    expect($brokenLinkReport['valid'])->toBeFalse();
    $errorTypes = array_column($brokenLinkReport['errors'], 'type');
    expect($errorTypes)->toContain('PREV_HASH_MISMATCH');
});

it('enforces 1:1 mobile device binding and rotating refresh token reuse revocation', function () {
    app(HostelRoleAndPermissionSeeder::class)->run();

    $user = User::create([
        'name' => 'Token Student',
        'email' => 'tok.' . Str::random(5) . '@cttc.gov.in',
        'username' => 'tok_' . Str::random(5),
        'password' => Hash::make('Secret@123'),
    ]);
    $user->assignRole('student');

    $building = HostelBuilding::create([
        'name' => 'Security Block',
        'code' => 'SEC-' . strtoupper(Str::random(4)),
        'gender_type' => 'boys',
        'total_floors' => 1,
        'status' => 'active',
    ]);
    $floor = HostelFloor::create([
        'building_id' => $building->id,
        'floor_number' => 1,
        'floor_name' => 'F1',
        'rooms_count' => 1,
        'status' => 'active',
    ]);
    $room = HostelRoom::create([
        'floor_id' => $floor->id,
        'room_number' => '11',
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
        'user_id' => $user->id,
        'roll_no' => 'TOK-' . strtoupper(Str::random(5)),
        'batch' => '2026',
    ]);
    BedAllocation::create([
        'bed_id' => $bed->id,
        'student_id' => $student->id,
        'academic_year' => '2026-27',
        'allocation_date' => '2026-06-01',
        'status' => 'active',
    ]);

    $device1 = (string) Str::uuid();
    $fp1 = hash('sha256', 'hardware-fp-1');

    // Login binds device1
    $login1 = $this->postJson('/api/v1/mobile/auth/login', [
        'identifier' => $student->roll_no,
        'password' => 'Secret@123',
        'device_uuid' => $device1,
        'device_fingerprint_hash' => $fp1,
    ]);
    $login1->assertStatus(200)->assertJsonStructure(['access_token', 'refresh_token']);

    $refresh1 = $login1->json('refresh_token');

    // Attempting login from a second device while device1 is ACTIVE -> 403 DEVICE_BINDING_MISMATCH
    $this->postJson('/api/v1/mobile/auth/login', [
        'identifier' => $student->roll_no,
        'password' => 'Secret@123',
        'device_uuid' => (string) Str::uuid(),
        'device_fingerprint_hash' => hash('sha256', 'hardware-fp-2'),
    ])->assertStatus(403)->assertJsonPath('error_code', 'DEVICE_BINDING_MISMATCH');

    // Refresh rotates token pair
    $refreshed = $this->postJson('/api/v1/mobile/auth/refresh', [
        'refresh_token' => $refresh1,
        'device_uuid' => $device1,
    ]);
    $refreshed->assertStatus(200)->assertJsonStructure(['access_token', 'refresh_token']);
    $newAccess = $refreshed->json('access_token');

    // Reusing old rotated refresh_token triggers TOKEN_REUSE_DETECTED and revokes entire session family
    $this->postJson('/api/v1/mobile/auth/refresh', [
        'refresh_token' => $refresh1,
        'device_uuid' => $device1,
    ])->assertStatus(401)->assertJsonPath('error_code', 'TOKEN_REUSE_DETECTED');

    expect(MobileApiToken::where('user_id', $user->id)->whereNull('revoked_at')->count())->toBe(0);

    // Even the newly rotated access token is now revoked
    $this->withHeaders([
        'Authorization' => "Bearer {$newAccess}",
        'X-Device-Id' => $device1,
    ])->getJson('/api/v1/mobile/attendance/status')->assertStatus(401)->assertJsonPath('error_code', 'TOKEN_REVOKED');
});
