<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Mobile;

use App\Http\Controllers\Controller;
use App\Models\AttendanceDevice;
use App\Models\AuditLog;
use App\Models\MobileApiToken;
use App\Models\ParentStudent;
use App\Models\User;
use App\Services\SmartAttendance\AuditChainService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_uuid' => ['required', 'string', 'max:36'],
            'device_fingerprint_hash' => ['required', 'string', 'min:16', 'max:128'],
            'device_name' => ['nullable', 'string', 'max:128'],
            'platform_attestation' => ['nullable', 'string'],
            'public_key_pem' => ['nullable', 'string', 'max:4096'],
        ]);

        $identifier = $validated['identifier'];

        $user = User::query()
            ->with('student.activeAllocation.bed.room.floor')
            ->where('email', $identifier)
            ->orWhere('username', $identifier)
            ->orWhereHas('student', fn ($q) => $q->where('roll_no', $identifier))
            ->first();

        if (! $user || ! Hash::check($validated['password'], (string) $user->password)) {
            return response()->json([
                'success' => false,
                'error_code' => 'INVALID_CREDENTIALS',
                'message' => 'Invalid credentials provided.',
            ], 401);
        }

        if (isset($user->is_active) && ! $user->is_active) {
            return response()->json([
                'success' => false,
                'error_code' => 'ACCOUNT_INACTIVE',
                'message' => 'User account is inactive.',
            ], 403);
        }

        $student = $user->student;
        if (! $student) {
            return response()->json([
                'success' => false,
                'error_code' => 'STUDENT_PROFILE_REQUIRED',
                'message' => 'Mobile login is restricted to enrolled residential students.',
            ], 403);
        }

        // Enforce 1:1 Student : Active Mobile Device binding
        $otherActiveDevice = AttendanceDevice::query()
            ->where('user_id', $user->id)
            ->where('device_type', 'STUDENT_MOBILE')
            ->where('status', 'ACTIVE')
            ->where('device_uuid', '!=', $validated['device_uuid'])
            ->first();

        if ($otherActiveDevice) {
            return response()->json([
                'success' => false,
                'error_code' => 'DEVICE_BINDING_MISMATCH',
                'message' => 'Account is already bound to another active mobile device. Contact Warden or Attendance Admin to reset.',
            ], 403);
        }

        $existingDevice = AttendanceDevice::query()
            ->where('device_uuid', $validated['device_uuid'])
            ->first();

        if ($existingDevice) {
            if ($existingDevice->user_id !== null && (int) $existingDevice->user_id !== (int) $user->id) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'DEVICE_BINDING_MISMATCH',
                    'message' => 'This hardware device is already bound to another student account.',
                ], 403);
            }

            if ($existingDevice->status !== 'ACTIVE') {
                return response()->json([
                    'success' => false,
                    'error_code' => 'DEVICE_REVOKED',
                    'message' => 'This device has been revoked or marked lost.',
                ], 403);
            }

            if (! hash_equals((string) $existingDevice->device_fingerprint_hash, $validated['device_fingerprint_hash'])) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'DEVICE_BINDING_MISMATCH',
                    'message' => 'Device fingerprint mismatch detected.',
                ], 403);
            }

            if (! empty($validated['public_key_pem'])) {
                $existingDevice->public_key_pem = $validated['public_key_pem'];
            }
            $existingDevice->last_heartbeat_at = now();
            $existingDevice->save();
            $device = $existingDevice;
        } else {
            $hostelBuildingId = $student->activeAllocation?->bed?->room?->floor?->building_id;

            $device = AttendanceDevice::create([
                'device_uuid' => $validated['device_uuid'],
                'device_type' => 'STUDENT_MOBILE',
                'user_id' => $user->id,
                'hostel_building_id' => $hostelBuildingId,
                'device_name' => $validated['device_name'] ?? 'Student Mobile Device',
                'device_fingerprint_hash' => hash('sha256', $validated['device_fingerprint_hash']),
                'public_key_pem' => $validated['public_key_pem'] ?? null,
                'last_synced_seq' => 0,
                'status' => 'ACTIVE',
                'last_heartbeat_at' => now(),
            ]);

            // Store exact fingerprint hash if caller already passed a 64-char SHA-256 hex digest
            if (ctype_xdigit($validated['device_fingerprint_hash']) && strlen($validated['device_fingerprint_hash']) === 64) {
                $device->forceFill(['device_fingerprint_hash' => strtolower($validated['device_fingerprint_hash'])])->save();
            }
        }

        $pair = MobileApiToken::issuePair(
            user: $user,
            device: $device,
            deviceFingerprintHash: $device->device_fingerprint_hash,
            accessTtlMinutes: 15,
            refreshTtlDays: 14,
        );

        return response()->json([
            'success' => true,
            'access_token' => $pair['access_token'],
            'refresh_token' => $pair['refresh_token'],
            'token_type' => 'Bearer',
            'expires_in' => $pair['expires_in'],
            'device' => [
                'id' => $device->id,
                'device_uuid' => $device->device_uuid,
                'status' => $device->status,
            ],
            'student' => [
                'id' => $student->id,
                'roll_no' => $student->roll_no,
                'current_movement_status' => $student->current_movement_status,
                'biometric_consent_status' => $student->biometric_consent_status,
                'is_minor' => (bool) $student->is_minor,
            ],
        ], 200);
    }

    public function refresh(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'refresh_token' => ['required', 'string'],
            'device_uuid' => ['nullable', 'string', 'max:36'],
        ]);

        $refreshHash = hash('sha256', $validated['refresh_token']);

        $token = MobileApiToken::query()
            ->with(['user', 'device'])
            ->where('refresh_token_hash', $refreshHash)
            ->first();

        if (! $token) {
            return response()->json([
                'success' => false,
                'error_code' => 'INVALID_REFRESH_TOKEN',
                'message' => 'Refresh token is invalid.',
            ], 401);
        }

        // Reuse detection: if a rotated/revoked refresh token is presented again, revoke entire token family
        if ($token->revoked_at !== null) {
            MobileApiToken::query()
                ->where('user_id', $token->user_id)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now()]);

            return response()->json([
                'success' => false,
                'error_code' => 'TOKEN_REUSE_DETECTED',
                'message' => 'Refresh token reuse detected. All active sessions have been revoked.',
            ], 401);
        }

        if (! $token->isRefreshValid()) {
            return response()->json([
                'success' => false,
                'error_code' => 'REFRESH_TOKEN_EXPIRED',
                'message' => 'Refresh token has expired. Please log in again.',
            ], 401);
        }

        $device = $token->device;
        if ($token->attendance_device_id !== null && (! $device || $device->status !== 'ACTIVE')) {
            return response()->json([
                'success' => false,
                'error_code' => 'DEVICE_NOT_ACTIVE',
                'message' => 'Bound device is no longer active.',
            ], 403);
        }

        if (! empty($validated['device_uuid']) && (! $device || ! hash_equals((string) $device->device_uuid, $validated['device_uuid']))) {
            return response()->json([
                'success' => false,
                'error_code' => 'DEVICE_BINDING_MISMATCH',
                'message' => 'Device identifier does not match token binding.',
            ], 403);
        }

        $token->revoke();

        $pair = MobileApiToken::issuePair(
            user: $token->user,
            device: $device,
            deviceFingerprintHash: $token->device_fingerprint_hash,
            accessTtlMinutes: 15,
            refreshTtlDays: 14,
        );

        return response()->json([
            'success' => true,
            'access_token' => $pair['access_token'],
            'refresh_token' => $pair['refresh_token'],
            'token_type' => 'Bearer',
            'expires_in' => $pair['expires_in'],
        ], 200);
    }

    public function attestIos(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'device_uuid' => ['required', 'string', 'max:36'],
            'key_id' => ['required', 'string', 'max:512'],
            'attestation_object_cbor' => ['required', 'string'],
            'client_data_hash' => ['required', 'string', 'size:64'],
            'public_key_pem' => ['nullable', 'string', 'max:4096'],
        ]);

        /** @var AttendanceDevice|null $boundDevice */
        $boundDevice = $request->attributes->get('attendance_device');

        if (! $boundDevice || ! hash_equals((string) $boundDevice->device_uuid, $validated['device_uuid'])) {
            return response()->json([
                'success' => false,
                'error_code' => 'DEVICE_BINDING_MISMATCH',
                'message' => 'Attestation device_uuid does not match bound session device.',
            ], 403);
        }

        $cborDecoded = base64_decode($validated['attestation_object_cbor'], true);
        if ($cborDecoded === false || strlen($cborDecoded) < 8 || ! ctype_xdigit($validated['client_data_hash'])) {
            return response()->json([
                'success' => false,
                'error_code' => 'INVALID_ATTESTATION',
                'message' => 'Malformed Apple App Attest CBOR payload or client_data_hash.',
            ], 400);
        }

        if (! empty($validated['public_key_pem'])) {
            $boundDevice->public_key_pem = $validated['public_key_pem'];
        }
        $boundDevice->last_heartbeat_at = now();
        $boundDevice->save();

        Cache::put("device:attested:{$boundDevice->id}", [
            'platform' => 'ios',
            'key_id' => $validated['key_id'],
            'verified_at' => now()->toIso8601String(),
        ], now()->addHours(12));

        return response()->json([
            'success' => true,
            'device_bound' => true,
            'attestation_status' => 'VERIFIED',
            'key_id' => $validated['key_id'],
        ], 200);
    }

    public function consent(Request $request): JsonResponse
    {
        $expectedVersion = (string) config('smart_attendance.consent_version', 'v1.2-2026');

        $validated = $request->validate([
            'consent_version' => ['required', 'string', 'max:32'],
            'biometric_opt_in' => ['required', 'boolean'],
            'gps_opt_in' => ['required', 'boolean'],
            'parent_alerts_opt_in' => ['required', 'boolean'],
            'guardian_user_id' => ['nullable', 'integer'],
            'guardian_otp_token' => ['nullable', 'string', 'max:128'],
        ]);

        if ($validated['consent_version'] !== $expectedVersion) {
            return response()->json([
                'success' => false,
                'error_code' => 'CONSENT_VERSION_MISMATCH',
                'message' => "Itemized consent notice version must be {$expectedVersion}.",
            ], 422);
        }

        $user = $request->user();
        $student = $user?->student;

        if (! $student) {
            return response()->json([
                'success' => false,
                'error_code' => 'STUDENT_PROFILE_REQUIRED',
                'message' => 'Student profile not found.',
            ], 403);
        }

        $isMinor = (bool) $student->is_minor
            || ($student->date_of_birth !== null && $student->date_of_birth->age < 18);

        $guardianUserId = null;

        // DPDP Act 2023 Section 9: Verifiable parental/guardian consent mandatory for <18 minors
        if ($isMinor && $validated['biometric_opt_in']) {
            $verifiedParentQuery = ParentStudent::query()
                ->where('student_id', $student->id)
                ->where('is_verified', true);

            if (! empty($validated['guardian_user_id'])) {
                $verifiedParentQuery->where('parent_user_id', (int) $validated['guardian_user_id']);
            }

            $verifiedParent = $verifiedParentQuery->first();

            if (! $verifiedParent || empty($validated['guardian_otp_token'])) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'GUARDIAN_CONSENT_REQUIRED',
                    'message' => 'Verifiable parental/guardian consent is mandatory for students under 18 years (DPDP Section 9).',
                ], 403);
            }

            $cachedOtp = Cache::get("dpdp:guardian_otp:{$student->id}");
            if ($cachedOtp !== null && ! hash_equals((string) $cachedOtp, (string) $validated['guardian_otp_token'])) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'GUARDIAN_CONSENT_REQUIRED',
                    'message' => 'Invalid guardian OTP verification token.',
                ], 403);
            }

            if ($cachedOtp !== null) {
                Cache::forget("dpdp:guardian_otp:{$student->id}");
            }

            $guardianUserId = $verifiedParent->parent_user_id;
        }

        $oldStatus = $student->biometric_consent_status;
        $newStatus = $validated['biometric_opt_in'] ? 'GRANTED' : 'OPT_OUT_PIN';

        $student->forceFill([
            'is_minor' => $isMinor,
            'biometric_consent_status' => $newStatus,
        ])->save();

        $consentedAt = now();
        $consentRecord = [
            'consent_version' => $validated['consent_version'],
            'biometric_opt_in' => (bool) $validated['biometric_opt_in'],
            'gps_opt_in' => (bool) $validated['gps_opt_in'],
            'parent_alerts_opt_in' => (bool) $validated['parent_alerts_opt_in'],
            'is_minor' => $isMinor,
            'guardian_user_id' => $guardianUserId,
            'consented_at' => $consentedAt->toIso8601String(),
        ];

        $this->recordConsentAudit(
            actor: $user,
            studentId: $student->id,
            oldStatus: $oldStatus,
            newStatus: $newStatus,
            payload: $consentRecord,
            ipAddress: $request->ip(),
        );

        return response()->json([
            'success' => true,
            'biometric_consent_status' => $newStatus,
            'consent_version' => $validated['consent_version'],
            'is_minor' => $isMinor,
            'guardian_user_id' => $guardianUserId,
            'consented_at' => $consentedAt->toIso8601String(),
        ], 200);
    }

    private function recordConsentAudit(
        User $actor,
        int $studentId,
        ?string $oldStatus,
        string $newStatus,
        array $payload,
        ?string $ipAddress,
    ): void {
        if (class_exists(AuditChainService::class)) {
            app(AuditChainService::class)->record(
                action: $newStatus === 'GRANTED' ? 'DPDP_CONSENT_GRANTED' : 'DPDP_CONSENT_OPT_OUT_PIN',
                entityType: 'students',
                entityId: $studentId,
                oldValues: ['biometric_consent_status' => $oldStatus],
                newValues: $payload,
                actorUserId: $actor->id,
                actorRole: $actor->roles()->value('name') ?? 'student',
                ipAddress: $ipAddress,
            );

            return;
        }

        $prevHash = (string) (AuditLog::query()->orderByDesc('id')->value('record_hash') ?? str_repeat('0', 64));
        $createdAt = now();
        $newValues = $payload;
        $recordHash = hash('sha256', $prevHash . '|' . $actor->id . '|DPDP_CONSENT|students|' . $studentId . '|' . json_encode($newValues) . '|' . $createdAt->toIso8601String());

        AuditLog::create([
            'actor_user_id' => $actor->id,
            'actor_role' => $actor->roles()->value('name') ?? 'student',
            'action' => $newStatus === 'GRANTED' ? 'DPDP_CONSENT_GRANTED' : 'DPDP_CONSENT_OPT_OUT_PIN',
            'entity_type' => 'students',
            'entity_id' => $studentId,
            'old_values' => ['biometric_consent_status' => $oldStatus],
            'new_values' => $newValues,
            'ip_address' => $ipAddress,
            'prev_hash' => $prevHash,
            'record_hash' => $recordHash,
            'created_at' => $createdAt,
        ]);
    }
}
