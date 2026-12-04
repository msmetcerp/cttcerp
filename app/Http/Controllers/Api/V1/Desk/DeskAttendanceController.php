<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Desk;

use App\Http\Controllers\Controller;
use App\Models\AttendanceDevice;
use App\Models\AttendanceTransaction;
use App\Models\AuthenticationLog;
use App\Models\BedAllocation;
use App\Models\LivenessVerification;
use App\Models\MovementException;
use App\Models\Student;
use App\Models\User;
use App\Services\SmartAttendance\AtomicAttendanceService;
use App\Services\SmartAttendance\Exceptions\PolicyViolationException;
use App\Services\SmartAttendance\Exceptions\StateConflictException;
use App\Services\SmartAttendance\FaceAuthGatewayService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class DeskAttendanceController extends Controller
{
    public function __construct(
        private readonly FaceAuthGatewayService $faceGateway,
        private readonly AtomicAttendanceService $atomicAttendance,
    ) {}

    public function rosterSync(Request $request): JsonResponse
    {
        /** @var AttendanceDevice $deskDevice */
        $deskDevice = $request->attributes->get('desk_device');

        $hostelId = (int) ($request->query('hostel_id') ?: $deskDevice->hostel_building_id);
        $since = $request->query('since');

        if ($hostelId <= 0) {
            return response()->json([
                'success' => false,
                'error_code' => 'HOSTEL_ID_REQUIRED',
                'message' => 'A valid hostel_id or device building assignment is required for roster sync.',
            ], 422);
        }

        $query = BedAllocation::query()
            ->with([
                'student.user',
                'student.activeFaceProfile.centroidEmbedding',
                'bed.room.floor',
            ])
            ->where('status', 'active')
            ->whereHas('bed.room.floor', fn ($q) => $q->where('building_id', $hostelId));

        if (is_string($since) && $since !== '') {
            $sinceUtc = Carbon::parse($since, 'UTC');
            $query->whereHas('student', fn ($q) => $q->where('updated_at', '>=', $sinceUtc));
        }

        $students = $query->get()->map(static function (BedAllocation $allocation): ?array {
            $student = $allocation->student;
            if (! $student) {
                return null;
            }

            return [
                'id' => (int) $student->id,
                'roll_no' => $student->roll_no,
                'name' => $student->user?->name,
                'room' => $allocation->bed?->room?->room_number,
                'current_status' => $student->current_movement_status,
                'biometric_consent_status' => $student->biometric_consent_status,
                'twin_disambiguation_required' => (bool) ($student->activeFaceProfile?->twin_disambiguation_required ?? false),
                'pin_hash' => $student->non_biometric_pin_hash,
                'encrypted_centroid_b64' => $student->activeFaceProfile?->centroidEmbedding?->embedding_encrypted,
            ];
        })->filter()->values();

        return response()->json([
            'success' => true,
            'hostel_id' => $hostelId,
            'sync_timestamp' => Carbon::now('UTC')->toIso8601String(),
            'students' => $students,
        ], 200);
    }

    public function challenge(Request $request): JsonResponse
    {
        /** @var AttendanceDevice $deskDevice */
        $deskDevice = $request->attributes->get('desk_device');

        $validated = $request->validate([
            'hostel_id' => ['nullable', 'integer'],
            'capture_trigger' => ['nullable', 'string', 'max:64'],
        ]);

        $hostelId = (int) ($validated['hostel_id'] ?? $deskDevice->hostel_building_id ?? 0);
        $ttl = max(15, (int) config('smart_attendance.challenge_nonce_ttl_seconds', 60));
        $nonce = bin2hex(random_bytes(32));
        $challenges = ['PASSIVE_BURST', 'ACTIVE_BLINK'];
        $challengeType = $challenges[array_rand($challenges)];

        Cache::put("liveness:desk_nonce:{$nonce}", [
            'device_id' => (int) $deskDevice->id,
            'hostel_id' => $hostelId,
            'challenge_type' => $challengeType,
            'issued_at' => Carbon::now('UTC')->toIso8601String(),
        ], now()->addSeconds($ttl));

        return response()->json([
            'success' => true,
            'challenge_nonce' => $nonce,
            'challenge_type' => $challengeType,
            'expires_in' => $ttl,
        ], 200);
    }

    public function identifyAndMark(Request $request): JsonResponse
    {
        /** @var AttendanceDevice $deskDevice */
        $deskDevice = $request->attributes->get('desk_device');

        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:36'],
            'hostel_id' => ['nullable', 'integer'],
            'challenge_nonce' => ['required', 'string', 'size:64'],
            'frames_base64' => ['required', 'array', 'min:1', 'max:5'],
            'frames_base64.*' => ['required', 'string'],
            'direction_override' => ['nullable', 'in:OUT,IN'],
            'pin_if_twin_or_fallback' => ['nullable', 'string', 'max:12'],
        ]);

        $idempotencyKey = $validated['idempotency_key'];
        $cachedReceipt = Cache::get("idem:att:{$idempotencyKey}");
        if (is_array($cachedReceipt)) {
            $cachedReceipt['idempotent_replay'] = true;

            return response()->json(array_merge(['success' => true], $cachedReceipt), 200);
        }

        $nonce = $validated['challenge_nonce'];
        $nonceRecord = Cache::pull("liveness:desk_nonce:{$nonce}");

        if (! is_array($nonceRecord) || (int) ($nonceRecord['device_id'] ?? 0) !== (int) $deskDevice->id) {
            $this->logAuthAttempt(null, $deskDevice, null, 'WARDEN_DESK', 'NONCE_REPLAY', null, $request->ip(), [
                'reason' => 'Desk challenge nonce missing, expired, or already used.',
            ]);

            return response()->json([
                'success' => false,
                'error_code' => 'NONCE_REPLAY',
                'message' => 'Desk challenge nonce is invalid, expired, or already consumed.',
            ], 401);
        }

        $hostelId = (int) ($validated['hostel_id'] ?? $nonceRecord['hostel_id'] ?? $deskDevice->hostel_building_id ?? 0);
        $challengeType = (string) ($nonceRecord['challenge_type'] ?? 'PASSIVE_BURST');

        $faceResult = $this->faceGateway->identify(
            hostelId: $hostelId,
            framesBase64: $validated['frames_base64'],
        );

        $livenessRecord = null;
        if ($faceResult['error_code'] !== 'AI_SERVICE_UNAVAILABLE' && $faceResult['error_code'] !== 'AI_SERVICE_ERROR') {
            $livenessRecord = LivenessVerification::create([
                'challenge_nonce' => $nonce,
                'challenge_type' => $challengeType,
                'liveness_passed' => (bool) ($faceResult['liveness_passed'] ?? false),
                'liveness_score' => (float) ($faceResult['liveness_score'] ?? 0.0),
                'suspected_attack_type' => (string) ($faceResult['attack_type'] ?? 'NONE'),
                'frames_analyzed' => count($validated['frames_base64']),
                'model_version' => (string) ($faceResult['model_version'] ?? 'antispf_mn3_minifas_v2'),
                'inference_ms' => (int) ($faceResult['inference_ms'] ?? 0),
                'created_at' => Carbon::now('UTC'),
            ]);
        }

        $candidateStudentId = isset($faceResult['student_id']) ? (int) $faceResult['student_id'] : null;
        $student = $candidateStudentId !== null
            ? Student::with(['user', 'activeAllocation.bed.room', 'activeFaceProfile'])->find($candidateStudentId)
            : null;

        // Twin collision or explicit twin_disambiguation_required check
        $requiresTwinPin = ($faceResult['error_code'] === 'TWIN_PIN_REQUIRED')
            || (($faceResult['success'] ?? false) && (bool) ($student?->activeFaceProfile?->twin_disambiguation_required ?? false));

        if ($requiresTwinPin) {
            $pin = $validated['pin_if_twin_or_fallback'] ?? null;

            if (
                $student === null
                || ! is_string($pin)
                || $pin === ''
                || empty($student->non_biometric_pin_hash)
                || ! Hash::check($pin, (string) $student->non_biometric_pin_hash)
            ) {
                $this->logAuthAttempt($student, $deskDevice, $livenessRecord, 'WARDEN_DESK', 'POLICY_DENIED', isset($faceResult['similarity']) ? (float) $faceResult['similarity'] : null, $request->ip(), [
                    'error_code' => 'TWIN_PIN_REQUIRED',
                ]);

                return response()->json([
                    'success' => false,
                    'error_code' => 'TWIN_PIN_REQUIRED',
                    'message' => 'Twin collision or disambiguation flag active; valid PIN is required.',
                ], 409);
            }
        } elseif (! ($faceResult['success'] ?? false) || $student === null) {
            $errorCode = (string) ($faceResult['error_code'] ?? 'FACE_NOT_IDENTIFIED');
            $authOutcome = $errorCode === 'LIVENESS_FAILED' ? 'LIVENESS_FAIL' : 'FACE_MISMATCH';

            $this->logAuthAttempt($student, $deskDevice, $livenessRecord, 'WARDEN_DESK', $authOutcome, isset($faceResult['similarity']) ? (float) $faceResult['similarity'] : null, $request->ip(), [
                'error_code' => $errorCode,
            ]);

            $httpStatus = $errorCode === 'AI_SERVICE_UNAVAILABLE' ? 503 : 422;

            return response()->json([
                'success' => false,
                'error_code' => $errorCode,
                'message' => (string) ($faceResult['message'] ?? 'Desk biometric identification failed.'),
            ], $httpStatus);
        }

        $direction = $validated['direction_override']
            ?? ($student->current_movement_status === 'OUTSIDE' ? 'IN' : 'OUT');

        try {
            $receipt = $this->atomicAttendance->markAttendance([
                'idempotency_key' => $idempotencyKey,
                'student_id' => $student->id,
                'direction' => $direction,
                'source_channel' => 'WARDEN_DESK',
                'verification_status' => 'VERIFIED',
                'attendance_device_id' => $deskDevice->id,
                'liveness_verification_id' => $livenessRecord?->id,
                'face_match_score' => $faceResult['similarity'] ?? null,
                'location_method' => 'DESK_FIXED',
                'client_captured_at' => Carbon::now('UTC'),
                'actor_user_id' => $student->user_id,
                'actor_role' => 'hostel_warden',
                'ip_address' => $request->ip(),
            ]);
        } catch (StateConflictException $e) {
            $this->logAuthAttempt($student, $deskDevice, $livenessRecord, 'WARDEN_DESK', 'STATE_CONFLICT', (float) ($faceResult['similarity'] ?? 0.0), $request->ip(), [
                'error_code' => $e->errorCode,
                'exception_id' => $e->movementException?->id,
            ]);

            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
                'exception_id' => $e->movementException?->id,
            ], 409);
        } catch (PolicyViolationException $e) {
            $this->logAuthAttempt($student, $deskDevice, $livenessRecord, 'WARDEN_DESK', 'POLICY_DENIED', (float) ($faceResult['similarity'] ?? 0.0), $request->ip(), [
                'error_code' => $e->errorCode,
            ]);

            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->getCode() >= 400 ? $e->getCode() : 403);
        }

        $this->logAuthAttempt($student, $deskDevice, $livenessRecord, 'WARDEN_DESK', 'SUCCESS', (float) ($faceResult['similarity'] ?? 0.0), $request->ip(), [
            'transaction_id' => $receipt['transaction_id'] ?? null,
        ]);

        $statusCode = ($receipt['idempotent_replay'] ?? false) ? 200 : 201;

        return response()->json(array_merge([
            'success' => true,
            'student' => [
                'id' => $student->id,
                'name' => $student->user?->name,
                'roll_no' => $student->roll_no,
                'room' => $student->activeAllocation?->bed?->room?->room_number,
            ],
            'face_score' => $faceResult['similarity'] ?? null,
        ], $receipt), $statusCode);
    }

    public function wardenOverride(Request $request): JsonResponse
    {
        /** @var AttendanceDevice $deskDevice */
        $deskDevice = $request->attributes->get('desk_device');

        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:36'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'direction' => ['required', 'in:OUT,IN'],
            'mode' => ['nullable', 'in:MANUAL_OVERRIDE,PIN_FALLBACK'],
            'pin' => ['nullable', 'string', 'max:12'],
            'reason_code' => ['required_unless:mode,PIN_FALLBACK', 'nullable', 'string', 'max:64'],
            'remarks' => ['required_unless:mode,PIN_FALLBACK', 'nullable', 'string', 'max:1000'],
            'warden_auth_token' => ['nullable', 'string'],
            'warden_user_id' => ['nullable', 'integer'],
            'secondary_approver_user_id' => ['nullable', 'integer'],
            'exception_id' => ['nullable', 'integer'],
            'occurred_at' => ['nullable', 'date'],
            'allow_same_state_compensating' => ['nullable', 'boolean'],
            'auth_method' => ['nullable', 'in:FILAMENT_MFA,DESK_BADGE_PIN'],
        ]);

        $warden = $this->resolveActiveWarden($request, $validated['warden_auth_token'] ?? null, isset($validated['warden_user_id']) ? (int) $validated['warden_user_id'] : null);

        if (! $warden) {
            return response()->json([
                'success' => false,
                'error_code' => 'WARDEN_AUTH_REQUIRED',
                'message' => 'Active authenticated Warden or Attendance Admin session is required for desk overrides.',
            ], 403);
        }

        $student = Student::findOrFail((int) $validated['student_id']);

        try {
            if (($validated['mode'] ?? 'MANUAL_OVERRIDE') === 'PIN_FALLBACK') {
                if (empty($validated['pin'])) {
                    return response()->json([
                        'success' => false,
                        'error_code' => 'PIN_REQUIRED',
                        'message' => 'Student non-biometric PIN is required for PIN_FALLBACK mode.',
                    ], 422);
                }

                $receipt = $this->atomicAttendance->recordPinFallback(
                    student: $student,
                    pin: $validated['pin'],
                    direction: $validated['direction'],
                    warden: $warden,
                    deskDevice: $deskDevice,
                    idempotencyKey: $validated['idempotency_key'],
                    extra: ['ip_address' => $request->ip()],
                );
            } else {
                $receipt = $this->atomicAttendance->recordWardenManualOverride(
                    student: $student,
                    direction: $validated['direction'],
                    warden: $warden,
                    reasonCode: (string) $validated['reason_code'],
                    remarks: (string) $validated['remarks'],
                    idempotencyKey: $validated['idempotency_key'],
                    options: [
                        'attendance_device_id' => $deskDevice->id,
                        'occurred_at' => $validated['occurred_at'] ?? null,
                        'secondary_approver_user_id' => $validated['secondary_approver_user_id'] ?? null,
                        'exception_id' => $validated['exception_id'] ?? null,
                        'allow_same_state_compensating' => (bool) ($validated['allow_same_state_compensating'] ?? false),
                        'auth_method' => $validated['auth_method'] ?? 'DESK_BADGE_PIN',
                        'actor_role' => $warden->roles()->value('name') ?? 'hostel_warden',
                        'ip_address' => $request->ip(),
                    ],
                );
            }
        } catch (PolicyViolationException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->getCode() >= 400 ? $e->getCode() : 403);
        } catch (StateConflictException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
                'exception_id' => $e->movementException?->id,
            ], 409);
        }

        $statusCode = ($receipt['idempotent_replay'] ?? false) ? 200 : 201;

        return response()->json(array_merge(['success' => true], $receipt), $statusCode);
    }

    public function syncOffline(Request $request): JsonResponse
    {
        /** @var AttendanceDevice $deskDevice */
        $deskDevice = $request->attributes->get('desk_device');

        $validated = $request->validate([
            'device_uuid' => ['required', 'string', 'max:36'],
            'records' => ['required', 'array', 'min:1', 'max:100'],
            'records.*.local_seq' => ['required', 'integer', 'min:1'],
            'records.*.idempotency_key' => ['required', 'string', 'max:36'],
            'records.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'records.*.direction' => ['required', 'in:OUT,IN'],
            'records.*.captured_at' => ['required', 'date'],
            'records.*.face_score' => ['nullable', 'numeric'],
            'records.*.liveness_score' => ['nullable', 'numeric'],
            'records.*.frame_sha256' => ['required', 'string', 'max:64'],
            'records.*.signature_ed25519' => ['required', 'string'],
        ]);

        if (! hash_equals((string) $deskDevice->device_uuid, $validated['device_uuid'])) {
            return response()->json([
                'success' => false,
                'error_code' => 'DEVICE_BINDING_MISMATCH',
                'message' => 'Payload device_uuid does not match signed X-Device-Id.',
            ], 403);
        }

        try {
            $summary = $this->atomicAttendance->syncOfflineDeskBatch(
                deskDevice: $deskDevice,
                records: $validated['records'],
                actor: $request->user(),
            );
        } catch (PolicyViolationException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->getCode() >= 400 ? $e->getCode() : 400);
        } catch (StateConflictException $e) {
            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], 409);
        }

        return response()->json(array_merge(['success' => true], $summary), 200);
    }

    public function heartbeat(Request $request): JsonResponse
    {
        /** @var AttendanceDevice $deskDevice */
        $deskDevice = $request->attributes->get('desk_device');

        $validated = $request->validate([
            'camera_status' => ['required', 'string', 'max:32'],
            'fps' => ['nullable', 'numeric', 'min:0'],
            'offline_queue_depth' => ['nullable', 'integer', 'min:0'],
            'disk_free_mb' => ['nullable', 'integer', 'min:0'],
            'clock_utc' => ['nullable', 'date'],
        ]);

        $deskDevice->forceFill([
            'last_heartbeat_at' => Carbon::now('UTC'),
        ])->save();

        Cache::put("desk:telemetry:{$deskDevice->id}", array_merge($validated, [
            'device_id' => $deskDevice->id,
            'received_at' => Carbon::now('UTC')->toIso8601String(),
        ]), now()->addMinutes(10));

        return response()->json([
            'success' => true,
            'server_utc' => Carbon::now('UTC')->toIso8601String(),
            'config_version' => 1,
            'last_synced_seq' => (int) $deskDevice->last_synced_seq,
        ], 200);
    }

    private function resolveActiveWarden(Request $request, ?string $wardenAuthToken, ?int $wardenUserId): ?User
    {
        $allowedRoles = [
            'super_admin',
            'Super Admin',
            'Admin',
            'director',
            'Director',
            'hostel_warden',
            'assistant_warden',
            'attendance_admin',
        ];

        $candidate = null;

        if (is_string($wardenAuthToken) && $wardenAuthToken !== '') {
            $cachedSession = Cache::get("desk:warden_session:{$wardenAuthToken}");
            if (is_array($cachedSession) && isset($cachedSession['user_id'])) {
                $candidate = User::find((int) $cachedSession['user_id']);
            } elseif (is_numeric($cachedSession)) {
                $candidate = User::find((int) $cachedSession);
            } else {
                $tokenHash = hash('sha256', $wardenAuthToken);
                $mobileToken = \App\Models\MobileApiToken::query()
                    ->with('user')
                    ->where('token_hash', $tokenHash)
                    ->first();

                if ($mobileToken !== null && $mobileToken->isActive()) {
                    $candidate = $mobileToken->user;
                }
            }
        }

        if ($candidate === null && $request->user() !== null) {
            $candidate = $request->user();
        }

        if ($candidate === null) {
            return null;
        }

        if ($wardenUserId !== null && (int) $candidate->id !== $wardenUserId) {
            return null;
        }

        if (isset($candidate->is_active) && ! $candidate->is_active) {
            return null;
        }

        if (! $candidate->hasRole($allowedRoles)) {
            return null;
        }

        return $candidate;
    }

    /**
     * @param  array<string, mixed>|null  $failureDetails
     */
    private function logAuthAttempt(
        ?Student $student,
        AttendanceDevice $device,
        ?LivenessVerification $liveness,
        string $channel,
        string $outcome,
        ?float $similarity,
        ?string $ipAddress,
        ?array $failureDetails = null,
    ): void {
        AuthenticationLog::create([
            'student_id' => $student?->id,
            'attendance_device_id' => $device->id,
            'liveness_verification_id' => $liveness?->id,
            'channel' => $channel,
            'auth_outcome' => $outcome,
            'similarity_score' => $similarity,
            'ip_address' => $ipAddress ?? '127.0.0.1',
            'failure_details' => $failureDetails,
            'created_at' => Carbon::now('UTC'),
        ]);
    }
}
