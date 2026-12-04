<?php

declare(strict_types=1);

use App\Models\AttendanceDevice;
use App\Models\AttendanceTransaction;
use App\Models\AuditLog;
use App\Models\BedAllocation;
use App\Models\FaceEmbedding;
use App\Models\FaceProfile;
use App\Models\HostelBed;
use App\Models\HostelBuilding;
use App\Models\HostelFloor;
use App\Models\HostelRoom;
use App\Models\MobileApiToken;
use App\Models\MovementException;
use App\Models\ParentStudent;
use App\Models\Student;
use App\Models\User;
use App\Services\SmartAttendance\BiometricCryptoService;
use Database\Seeders\HostelRoleAndPermissionSeeder;
use Filament\Panel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function setupDpdpRbacContext(): array
{
    app(HostelRoleAndPermissionSeeder::class)->run();

    $makeUser = function (string $name, string $role): User {
        $u = User::create([
            'name' => $name,
            'email' => Str::slug($name) . '.' . Str::random(5) . '@cttc.gov.in',
            'username' => Str::slug($name, '_') . '_' . Str::random(5),
            'password' => Hash::make('Password@123'),
        ]);
        $u->assignRole($role);

        return $u;
    };

    $superAdmin = $makeUser('Super Admin User', 'super_admin');
    $wardenA = $makeUser('Warden Alpha', 'hostel_warden');
    $wardenB = $makeUser('Warden Beta', 'hostel_warden');
    $assistantWarden = $makeUser('Asst Warden', 'assistant_warden');
    $securityGuard = $makeUser('Gate Guard', 'security_guard');
    $attendanceAdmin = $makeUser('Att Admin', 'attendance_admin');
    $principal = $makeUser('Principal User', 'management_principal');
    $parentVerified = $makeUser('Verified Parent', 'parent');
    $parentUnverified = $makeUser('Unverified Parent', 'parent');
    $parentOther = $makeUser('Other Parent', 'parent');
    $minorUser = $makeUser('Minor Student', 'student');
    $otherStudentUser = $makeUser('Other Student', 'student');

    $buildingA = HostelBuilding::create([
        'name' => 'Alpha Hostel',
        'code' => 'ALP-' . strtoupper(Str::random(4)),
        'gender_type' => 'boys',
        'total_floors' => 1,
        'warden_id' => $wardenA->id,
        'status' => 'active',
    ]);
    $floorA = HostelFloor::create([
        'building_id' => $buildingA->id,
        'floor_number' => 1,
        'floor_name' => 'A1',
        'rooms_count' => 1,
        'warden_id' => $assistantWarden->id,
        'status' => 'active',
    ]);
    $roomA = HostelRoom::create([
        'floor_id' => $floorA->id,
        'room_number' => 'A101',
        'room_type' => 'double',
        'ac_type' => 'non_ac',
        'capacity' => 2,
        'base_rent' => 3000,
        'status' => 'active',
    ]);
    $bedA = HostelBed::create([
        'hostel_room_id' => $roomA->id,
        'bed_number' => '1',
        'status' => 'occupied',
    ]);

    $buildingB = HostelBuilding::create([
        'name' => 'Beta Hostel',
        'code' => 'BET-' . strtoupper(Str::random(4)),
        'gender_type' => 'girls',
        'total_floors' => 1,
        'warden_id' => $wardenB->id,
        'status' => 'active',
    ]);
    $floorB = HostelFloor::create([
        'building_id' => $buildingB->id,
        'floor_number' => 1,
        'floor_name' => 'B1',
        'rooms_count' => 1,
        'warden_id' => $wardenB->id,
        'status' => 'active',
    ]);
    $roomB = HostelRoom::create([
        'floor_id' => $floorB->id,
        'room_number' => 'B101',
        'room_type' => 'single',
        'ac_type' => 'non_ac',
        'capacity' => 1,
        'base_rent' => 3500,
        'status' => 'active',
    ]);
    $bedB = HostelBed::create([
        'hostel_room_id' => $roomB->id,
        'bed_number' => '1',
        'status' => 'occupied',
    ]);

    $minorStudent = Student::create([
        'user_id' => $minorUser->id,
        'roll_no' => 'MIN-' . strtoupper(Str::random(5)),
        'batch' => '2026',
        'date_of_birth' => now()->subYears(16)->toDateString(),
        'current_movement_status' => 'INSIDE',
        'biometric_consent_status' => 'PENDING',
        'is_minor' => true,
    ]);
    $allocA = BedAllocation::create([
        'bed_id' => $bedA->id,
        'student_id' => $minorStudent->id,
        'academic_year' => '2026-27',
        'allocation_date' => '2026-06-01',
        'status' => 'active',
    ]);

    $otherStudent = Student::create([
        'user_id' => $otherStudentUser->id,
        'roll_no' => 'OTH-' . strtoupper(Str::random(5)),
        'batch' => '2026',
        'date_of_birth' => now()->subYears(20)->toDateString(),
        'current_movement_status' => 'INSIDE',
        'biometric_consent_status' => 'GRANTED',
        'is_minor' => false,
    ]);
    $allocB = BedAllocation::create([
        'bed_id' => $bedB->id,
        'student_id' => $otherStudent->id,
        'academic_year' => '2026-27',
        'allocation_date' => '2026-06-01',
        'status' => 'active',
    ]);

    ParentStudent::create([
        'parent_user_id' => $parentVerified->id,
        'student_id' => $minorStudent->id,
        'relationship' => 'father',
        'is_primary_contact' => true,
        'is_verified' => true,
    ]);
    ParentStudent::create([
        'parent_user_id' => $parentUnverified->id,
        'student_id' => $minorStudent->id,
        'relationship' => 'guardian',
        'is_primary_contact' => false,
        'is_verified' => false,
    ]);
    ParentStudent::create([
        'parent_user_id' => $parentOther->id,
        'student_id' => $otherStudent->id,
        'relationship' => 'mother',
        'is_primary_contact' => true,
        'is_verified' => true,
    ]);

    $minorDevice = AttendanceDevice::create([
        'device_uuid' => (string) Str::uuid(),
        'device_type' => 'STUDENT_MOBILE',
        'user_id' => $minorUser->id,
        'hostel_building_id' => $buildingA->id,
        'device_name' => 'Minor Mobile',
        'device_fingerprint_hash' => hash('sha256', 'minor-fp'),
        'status' => 'ACTIVE',
    ]);
    $minorToken = MobileApiToken::issuePair($minorUser, $minorDevice, $minorDevice->device_fingerprint_hash);

    return compact(
        'superAdmin',
        'wardenA',
        'wardenB',
        'assistantWarden',
        'securityGuard',
        'attendanceAdmin',
        'principal',
        'parentVerified',
        'parentUnverified',
        'parentOther',
        'minorUser',
        'otherStudentUser',
        'buildingA',
        'buildingB',
        'allocA',
        'allocB',
        'minorStudent',
        'otherStudent',
        'minorDevice',
        'minorToken'
    );
}

it('enforces DPDP Section 9 verifiable guardian consent for <18 minors', function () {
    $ctx = setupDpdpRbacContext();
    $token = $ctx['minorToken']['access_token'];
    $device = $ctx['minorDevice'];
    $version = (string) config('smart_attendance.consent_version', 'v1.2-2026');

    // 1) Wrong consent version -> 422
    $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/consent', [
        'consent_version' => 'v0.1-stale',
        'biometric_opt_in' => true,
        'gps_opt_in' => true,
        'parent_alerts_opt_in' => true,
    ])->assertStatus(422)->assertJsonPath('error_code', 'CONSENT_VERSION_MISMATCH');

    // 2) Minor opting into biometrics WITHOUT guardian OTP -> 403 GUARDIAN_CONSENT_REQUIRED
    $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/consent', [
        'consent_version' => $version,
        'biometric_opt_in' => true,
        'gps_opt_in' => true,
        'parent_alerts_opt_in' => true,
    ])->assertStatus(403)->assertJsonPath('error_code', 'GUARDIAN_CONSENT_REQUIRED');

    // 3) Unverified parent rejected even with OTP token
    Cache::put("dpdp:guardian_otp:{$ctx['minorStudent']->id}", 'OTP-998877', now()->addMinutes(10));
    $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/consent', [
        'consent_version' => $version,
        'biometric_opt_in' => true,
        'gps_opt_in' => true,
        'parent_alerts_opt_in' => true,
        'guardian_user_id' => $ctx['parentUnverified']->id,
        'guardian_otp_token' => 'OTP-998877',
    ])->assertStatus(403)->assertJsonPath('error_code', 'GUARDIAN_CONSENT_REQUIRED');

    // 4) Verified parent + valid OTP -> 200 GRANTED
    $ok = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/consent', [
        'consent_version' => $version,
        'biometric_opt_in' => true,
        'gps_opt_in' => true,
        'parent_alerts_opt_in' => true,
        'guardian_user_id' => $ctx['parentVerified']->id,
        'guardian_otp_token' => 'OTP-998877',
    ]);

    $ok->assertStatus(200)
        ->assertJsonPath('biometric_consent_status', 'GRANTED')
        ->assertJsonPath('guardian_user_id', $ctx['parentVerified']->id);

    expect($ctx['minorStudent']->fresh()->biometric_consent_status)->toBe('GRANTED');
});

it('executes DPDP Section 6(4) consent withdrawal, crypto-shreds face embeddings, and blocks mobile biometric submit', function () {
    $ctx = setupDpdpRbacContext();
    $student = $ctx['minorStudent'];
    $student->update(['biometric_consent_status' => 'GRANTED']);

    $crypto = app(BiometricCryptoService::class);
    $enc = $crypto->encryptEmbedding(array_fill(0, 128, 0.05), $student->id, 1);

    $profile = FaceProfile::create([
        'student_id' => $student->id,
        'version' => 1,
        'model_name' => 'opencv_sface_2021dec',
        'status' => 'active',
        'enrollment_reason' => 'INITIAL',
        'consent_version' => 'v1.2-2026',
        'consented_at' => now(),
        'consented_by_user_id' => $ctx['minorUser']->id,
    ]);

    $embedding = FaceEmbedding::create([
        'face_profile_id' => $profile->id,
        'student_id' => $student->id,
        'qdrant_point_id' => (string) Str::uuid(),
        'pose_type' => 'CENTROID',
        'is_centroid' => true,
        'embedding_encrypted' => $enc['ciphertext'],
        'kms_key_id' => $enc['kms_key_id'],
        'quality_score' => 0.95,
        'blur_laplacian' => 150.0,
        'yaw_deg' => 0.0,
        'pitch_deg' => 0.0,
    ]);

    $token = $ctx['minorToken']['access_token'];
    $device = $ctx['minorDevice'];

    $withdraw = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
    ])->postJson('/api/v1/enrollment/withdraw', [
        'non_biometric_pin' => '135790',
        'reason' => 'Student opted for non-biometric PIN',
    ]);

    $withdraw->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('biometric_consent_status', 'WITHDRAWN')
        ->assertJsonPath('pin_fallback_enabled', true)
        ->assertJsonPath('shredded_profiles', 1)
        ->assertJsonPath('shredded_embeddings', 1);

    expect($profile->fresh()->status)->toBe('revoked');

    $shredded = $embedding->fresh();
    expect($shredded->kms_key_id)->toBe('REVOKED');
    expect((string) $shredded->embedding_encrypted)->toStartWith('SHREDDED:');
    expect(fn () => $crypto->decryptEmbedding((string) $shredded->embedding_encrypted, $student->id, 1))
        ->toThrow(RuntimeException::class);

    // Subsequent mobile face attendance submit must be blocked (403 BIOMETRIC_CONSENT_REQUIRED)
    $c = $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/challenge');

    $this->withHeaders([
        'Authorization' => "Bearer {$token}",
        'X-Device-Id' => $device->device_uuid,
    ])->postJson('/api/v1/mobile/attendance/submit', [
        'idempotency_key' => (string) Str::uuid(),
        'direction' => 'OUT',
        'challenge_nonce' => $c->json('challenge_nonce'),
        'frames_base64' => [base64_encode('f1')],
        'latitude' => 20.2961,
        'longitude' => 85.8245,
        'gps_accuracy_meters' => 10.0,
    ])->assertStatus(403)->assertJsonPath('error_code', 'BIOMETRIC_CONSENT_REQUIRED');
});

it('enforces Parent-Student isolation, 7-role RBAC scoping, and immutable ledger policies', function () {
    $ctx = setupDpdpRbacContext();

    // All 7 core Smart Attendance roles (+ director & parent) exist
    foreach (['super_admin', 'hostel_warden', 'assistant_warden', 'security_guard', 'student', 'attendance_admin', 'management_principal', 'director', 'parent'] as $roleName) {
        expect(Role::where('name', $roleName)->exists())->toBeTrue();
    }

    $txA = AttendanceTransaction::create([
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $ctx['minorStudent']->id,
        'bed_allocation_id' => $ctx['allocA']->id,
        'hostel_building_id' => $ctx['buildingA']->id,
        'direction' => 'OUT',
        'source_channel' => 'MOBILE_APP',
        'verification_status' => 'VERIFIED',
        'location_method' => 'GPS_GEOFENCE',
        'client_captured_at' => now(),
        'occurred_at' => now(),
        'created_at' => now(),
    ]);

    $txB = AttendanceTransaction::create([
        'idempotency_key' => (string) Str::uuid(),
        'student_id' => $ctx['otherStudent']->id,
        'bed_allocation_id' => $ctx['allocB']->id,
        'hostel_building_id' => $ctx['buildingB']->id,
        'direction' => 'OUT',
        'source_channel' => 'MOBILE_APP',
        'verification_status' => 'VERIFIED',
        'location_method' => 'GPS_GEOFENCE',
        'client_captured_at' => now(),
        'occurred_at' => now(),
        'created_at' => now(),
    ]);

    $excA = MovementException::create([
        'student_id' => $ctx['minorStudent']->id,
        'hostel_building_id' => $ctx['buildingA']->id,
        'exception_type' => 'MISSING_IN',
        'severity' => 'HIGH',
        'status' => 'OPEN',
        'detected_at' => now(),
    ]);

    $audit = AuditLog::create([
        'actor_user_id' => $ctx['superAdmin']->id,
        'actor_role' => 'super_admin',
        'action' => 'TEST_AUDIT',
        'entity_type' => 'students',
        'entity_id' => $ctx['minorStudent']->id,
        'prev_hash' => str_repeat('0', 64),
        'record_hash' => hash('sha256', 'test-audit-1'),
        'created_at' => now(),
    ]);

    // Parent-Student strict isolation
    expect(Gate::forUser($ctx['parentVerified'])->allows('view', $txA))->toBeTrue();
    expect(Gate::forUser($ctx['parentVerified'])->allows('view', $txB))->toBeFalse();
    expect(Gate::forUser($ctx['parentUnverified'])->allows('view', $txA))->toBeFalse();
    expect(Gate::forUser($ctx['parentOther'])->allows('view', $txA))->toBeFalse();

    // Student self-only isolation
    expect(Gate::forUser($ctx['minorUser'])->allows('view', $txA))->toBeTrue();
    expect(Gate::forUser($ctx['minorUser'])->allows('view', $txB))->toBeFalse();

    // Hostel Warden building scoping
    expect(Gate::forUser($ctx['wardenA'])->allows('view', $txA))->toBeTrue();
    expect(Gate::forUser($ctx['wardenA'])->allows('resolve', $excA))->toBeTrue();
    expect(Gate::forUser($ctx['wardenA'])->allows('view', $txB))->toBeFalse();
    expect(Gate::forUser($ctx['wardenB'])->allows('resolve', $excA))->toBeFalse();

    // Assistant Warden floor scoping
    expect(Gate::forUser($ctx['assistantWarden'])->allows('view', $txA))->toBeTrue();
    expect(Gate::forUser($ctx['assistantWarden'])->allows('view', $txB))->toBeFalse();

    // Security Guard cannot resolve exceptions or verify audit chain
    expect(Gate::forUser($ctx['securityGuard'])->allows('view', $txA))->toBeTrue();
    expect(Gate::forUser($ctx['securityGuard'])->allows('resolve', $excA))->toBeFalse();
    expect(Gate::forUser($ctx['securityGuard'])->allows('verifyChain', AuditLog::class))->toBeFalse();

    // Management / Principal is strictly read-only
    expect(Gate::forUser($ctx['principal'])->allows('view', $txA))->toBeTrue();
    expect(Gate::forUser($ctx['principal'])->allows('view', $audit))->toBeTrue();
    expect(Gate::forUser($ctx['principal'])->allows('resolve', $excA))->toBeFalse();
    expect(Gate::forUser($ctx['principal'])->allows('override', $txA))->toBeFalse();

    // Attendance Admin can verify audit chain & resolve exceptions
    expect(Gate::forUser($ctx['attendanceAdmin'])->allows('verifyChain', AuditLog::class))->toBeTrue();
    expect(Gate::forUser($ctx['attendanceAdmin'])->allows('resolve', $excA))->toBeTrue();

    // Append-only immutability: AttendanceTransactionPolicy & AuditLogPolicy deny update/delete for all roles
    $txPolicy = new \App\Policies\AttendanceTransactionPolicy();
    $auditPolicy = new \App\Policies\AuditLogPolicy();
    expect($txPolicy->before($ctx['superAdmin'], 'update'))->toBeFalse();
    expect($txPolicy->before($ctx['superAdmin'], 'delete'))->toBeFalse();
    expect($auditPolicy->before($ctx['superAdmin'], 'update'))->toBeFalse();
    expect($auditPolicy->before($ctx['superAdmin'], 'delete'))->toBeFalse();
    expect(Gate::forUser($ctx['attendanceAdmin'])->allows('update', $txA))->toBeFalse();
    expect(Gate::forUser($ctx['attendanceAdmin'])->allows('delete', $txA))->toBeFalse();
    expect(Gate::forUser($ctx['attendanceAdmin'])->allows('update', $audit))->toBeFalse();
    expect(Gate::forUser($ctx['attendanceAdmin'])->allows('delete', $audit))->toBeFalse();

    // Multi-panel User::canAccessPanel isolation
    $adminPanel = Panel::make()->id('admin');
    $studentPanel = Panel::make()->id('student');
    $parentPanel = Panel::make()->id('parent');

    expect($ctx['wardenA']->canAccessPanel($adminPanel))->toBeTrue();
    expect($ctx['minorUser']->canAccessPanel($adminPanel))->toBeFalse();
    expect($ctx['minorUser']->canAccessPanel($studentPanel))->toBeTrue();
    expect($ctx['parentVerified']->canAccessPanel($adminPanel))->toBeFalse();
    expect($ctx['parentVerified']->canAccessPanel($parentPanel))->toBeTrue();
    expect($ctx['parentUnverified']->canAccessPanel($parentPanel))->toBeFalse();
});
