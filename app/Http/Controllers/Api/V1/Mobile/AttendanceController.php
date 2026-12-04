<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Mobile;

use App\Http\Controllers\Controller;
use App\Models\AttendanceDevice;
use App\Models\AttendanceTransaction;
use App\Models\AuthenticationLog;
use App\Models\HostelGatePass;
use App\Models\LivenessVerification;
use App\Models\MovementException;
use App\Models\Student;
use App\Services\SmartAttendance\AtomicAttendanceService;
use App\Services\SmartAttendance\Exceptions\PolicyViolationException;
use App\Services\SmartAttendance\Exceptions\StateConflictException;
use App\Services\SmartAttendance\FaceAuthGatewayService;
use App\Services\SmartAttendance\LocationIntegrityService;
use App\Services\SmartAttendance\NotificationDispatcherService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttendanceController extends Controller
{
    public function __construct(
        private readonly LocationIntegrityService $locationIntegrity,
        private readonly FaceAuthGatewayService $faceGateway,
        private readonly AtomicAttendanceService $atomicAttendance,
        private readonly NotificationDispatcherService $notifications,
    ) {}

    public function challenge(Request $request): JsonResponse
    {
        $request->validate([
            'direction' => ['nullable', 'in:OUT,IN'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
        ]);

        $user = $request->user();
        $student = $user?->student;
        if (! $student) {
            return response()->json([
                'success' => false,
                'error_code' => 'STUDENT_PROFILE_REQUIRED',
                'message' => 'Student profile not found.',
            ], 403);
        }

        /** @var AttendanceDevice|null $device */
        $device = $request->attributes->get('attendance_device');

        $ttl = max(15, (int) config('smart_attendance.challenge_nonce_ttl_seconds', 60));
        $nonce = bin2hex(random_bytes(32));
        $challenges = ['PASSIVE_BURST', 'ACTIVE_BLINK', 'ACTIVE_HEAD_TURN'];
        $challengeType = $challenges[array_rand($challenges)];

        Cache::put("liveness:nonce:{$nonce}", [
            'user_id' => (int) $user->id,
            'student_id' => (int) $student->id,
            'device_id' => $device?->id,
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

    public function submit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:36'],
            'direction' => ['required', 'in:OUT,IN'],
            'challenge_nonce' => ['required', 'string', 'size:64'],
            'frames_base64' => ['required', 'array', 'min:1', 'max:5'],
            'frames_base64.*' => ['required', 'string'],
            'gps' => ['nullable', 'array'],
            'latitude' => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'gps_accuracy_meters' => ['nullable', 'numeric'],
            'is_mocked' => ['nullable', 'boolean'],
            'wifi_bssid_hash' => ['nullable', 'string', 'max:128'],
            'gate_qr_token' => ['nullable', 'string', 'max:256'],
            'client_captured_at' => ['nullable', 'date'],
            'device_signature' => ['nullable', 'string'],
            'canonical_payload' => ['nullable', 'string'],
            'is_rooted' => ['nullable', 'boolean'],
            'student_permission_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $student = $user?->student;
        if (! $student) {
            return response()->json([
                'success' => false,
                'error_code' => 'STUDENT_PROFILE_REQUIRED',
                'message' => 'Student profile not found.',
            ], 403);
        }

        /** @var AttendanceDevice|null $device */
        $device = $request->attributes->get('attendance_device');

        // Fast idempotency replay check before consuming nonce
        $idempotencyKey = $validated['idempotency_key'];
        $cachedReceipt = Cache::get("idem:att:{$idempotencyKey}");
        if (is_array($cachedReceipt)) {
            $cachedReceipt['idempotent_replay'] = true;

            return response()->json(array_merge(['success' => true], $cachedReceipt), 200);
        }

        $existingTx = AttendanceTransaction::query()
            ->where('idempotency_key', $idempotencyKey)
            ->first();
        if ($existingTx !== null) {
            return response()->json([
                'success' => true,
                'transaction_id' => (int) $existingTx->id,
                'idempotency_key' => (string) $existingTx->idempotency_key,
                'student_id' => (int) $existingTx->student_id,
                'direction' => (string) $existingTx->direction,
                'current_status' => $existingTx->direction === 'OUT' ? 'OUTSIDE' : 'INSIDE',
                'occurred_at' => $existingTx->occurred_at?->toIso8601String(),
                'idempotent_replay' => true,
            ], 200);
        }

        if ($student->biometric_consent_status !== 'GRANTED') {
            $this->logAuthAttempt($student, $device, null, 'MOBILE_APP', 'POLICY_DENIED', null, $request->ip(), [
                'reason' => 'BIOMETRIC_CONSENT_REQUIRED',
                'consent_status' => $student->biometric_consent_status,
            ]);

            return response()->json([
                'success' => false,
                'error_code' => 'BIOMETRIC_CONSENT_REQUIRED',
                'message' => 'Active DPDP biometric consent is required for mobile face attendance. Use Warden Desk PIN fallback if opted out.',
            ], 403);
        }

        // Single-use nonce verification & atomic consumption
        $nonce = $validated['challenge_nonce'];
        $nonceRecord = Cache::pull("liveness:nonce:{$nonce}");

        if (
            ! is_array($nonceRecord)
            || (int) ($nonceRecord['user_id'] ?? 0) !== (int) $user->id
            || ($device !== null && isset($nonceRecord['device_id']) && (int) $nonceRecord['device_id'] !== (int) $device->id)
        ) {
            $this->logAuthAttempt($student, $device, null, 'MOBILE_APP', 'NONCE_REPLAY', null, $request->ip(), [
                'reason' => 'Challenge nonce missing, expired, or already consumed.',
            ]);

            return response()->json([
                'success' => false,
                'error_code' => 'NONCE_REPLAY',
                'message' => 'Challenge nonce is invalid, expired, or has already been used.',
            ], 401);
        }

        // Hardware device attestation check
        if ($device !== null) {
            $attestation = $this->locationIntegrity->verifyDeviceAttestation($device, [
                'device_fingerprint_hash' => $request->header('X-Device-Fingerprint'),
                'is_rooted' => $request->boolean('is_rooted'),
                'signature' => $validated['device_signature'] ?? null,
                'canonical_payload' => $validated['canonical_payload'] ?? null,
            ]);

            if (! $attestation['valid']) {
                $this->logAuthAttempt($student, $device, null, 'MOBILE_APP', 'POLICY_DENIED', null, $request->ip(), [
                    'error_code' => $attestation['error_code'],
                    'reason' => $attestation['reason'],
                ]);

                return response()->json([
                    'success' => false,
                    'error_code' => $attestation['error_code'],
                    'message' => $attestation['reason'],
                ], 403);
            }
        }

        $student->loadMissing('activeAllocation.bed.room.floor.building');
        $building = $student->activeAllocation?->bed?->room?->floor?->building;

        // Location & geofence integrity check
        $locResult = $this->locationIntegrity->evaluateLocation($student, $request->all(), $building);
        if (! $locResult['valid']) {
            $authOutcome = (string) ($locResult['auth_outcome'] ?? 'GPS_OUT_OF_BOUNDS');
            $this->logAuthAttempt($student, $device, null, 'MOBILE_APP', $authOutcome, null, $request->ip(), $locResult);

            if (in_array($locResult['error_code'], ['GPS_SPOOF_DETECTED', 'IMPOSSIBLE_TRAVEL_DETECTED'], true) && $building !== null) {
                MovementException::create([
                    'student_id' => $student->id,
                    'hostel_building_id' => $building->id,
                    'exception_type' => 'GPS_SPOOF_ATTEMPT',
                    'severity' => 'CRITICAL',
                    'status' => 'OPEN',
                    'evidence_json' => $locResult,
                    'detected_at' => Carbon::now('UTC'),
                ]);

                $this->notifications->dispatchSecurityAlert(
                    NotificationDispatcherService::EVENT_SUSPICIOUS_ACTIVITY,
                    $student,
                    array_merge($locResult, ['reason' => $locResult['reason'] ?? 'GPS spoofing detected']),
                    $building,
                );
            }

            return response()->json([
                'success' => false,
                'error_code' => $locResult['error_code'],
                'message' => $locResult['reason'] ?? 'Location verification failed.',
            ], 403);
        }

        // Separate AI Liveness + 1:1 Face Verification via FastAPI Gateway
        $challengeType = (string) ($nonceRecord['challenge_type'] ?? 'PASSIVE_BURST');
        $faceResult = $this->faceGateway->verify(
            studentId: (int) $student->id,
            framesBase64: $validated['frames_base64'],
            challengeType: $challengeType,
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

        if (! ($faceResult['success'] ?? false)) {
            $errorCode = (string) ($faceResult['error_code'] ?? 'FACE_MISMATCH');
            $authOutcome = $errorCode === 'LIVENESS_FAILED' ? 'LIVENESS_FAIL' : 'FACE_MISMATCH';

            $this->logAuthAttempt(
                $student,
                $device,
                $livenessRecord,
                'MOBILE_APP',
                $authOutcome,
                isset($faceResult['similarity']) ? (float) $faceResult['similarity'] : null,
                $request->ip(),
                ['error_code' => $errorCode, 'message' => $faceResult['message'] ?? null],
            );

            $httpStatus = $errorCode === 'AI_SERVICE_UNAVAILABLE' ? 503 : 422;

            return response()->json([
                'success' => false,
                'error_code' => $errorCode,
                'message' => (string) ($faceResult['message'] ?? 'Biometric verification failed.'),
            ], $httpStatus);
        }

        try {
            $receipt = $this->atomicAttendance->markAttendance([
                'idempotency_key' => $idempotencyKey,
                'student_id' => $student->id,
                'direction' => $validated['direction'],
                'source_channel' => 'MOBILE_APP',
                'verification_status' => 'VERIFIED',
                'attendance_device_id' => $device?->id,
                'approved_location_id' => $locResult['approved_location_id'] ?? null,
                'liveness_verification_id' => $livenessRecord?->id,
                'student_permission_id' => $validated['student_permission_id'] ?? null,
                'face_match_score' => $faceResult['similarity'] ?? null,
                'latitude' => $locResult['latitude'] ?? null,
                'longitude' => $locResult['longitude'] ?? null,
                'gps_accuracy_meters' => $locResult['gps_accuracy_meters'] ?? null,
                'location_method' => $locResult['location_method'] ?? 'GPS_GEOFENCE',
                'client_captured_at' => $validated['client_captured_at'] ?? Carbon::now('UTC'),
                'actor_user_id' => $user->id,
                'actor_role' => 'student',
                'ip_address' => $request->ip(),
            ]);
        } catch (StateConflictException $e) {
            $this->logAuthAttempt($student, $device, $livenessRecord, 'MOBILE_APP', 'STATE_CONFLICT', (float) ($faceResult['similarity'] ?? 0.0), $request->ip(), [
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
            $this->logAuthAttempt($student, $device, $livenessRecord, 'MOBILE_APP', 'POLICY_DENIED', (float) ($faceResult['similarity'] ?? 0.0), $request->ip(), [
                'error_code' => $e->errorCode,
            ]);

            return response()->json([
                'success' => false,
                'error_code' => $e->errorCode,
                'message' => $e->getMessage(),
            ], $e->getCode() >= 400 ? $e->getCode() : 403);
        }

        $this->logAuthAttempt($student, $device, $livenessRecord, 'MOBILE_APP', 'SUCCESS', (float) ($faceResult['similarity'] ?? 0.0), $request->ip(), [
            'transaction_id' => $receipt['transaction_id'] ?? null,
            'location_method' => $locResult['location_method'] ?? 'GPS_GEOFENCE',
        ]);

        $statusCode = ($receipt['idempotent_replay'] ?? false) ? 200 : 201;

        return response()->json(array_merge(['success' => true], $receipt), $statusCode);
    }

    public function status(Request $request): JsonResponse
    {
        $user = $request->user();
        $student = $user?->student;

        if (! $student) {
            return response()->json([
                'success' => false,
                'error_code' => 'STUDENT_PROFILE_REQUIRED',
                'message' => 'Student profile not found.',
            ], 403);
        }

        $limit = min(50, max(1, (int) $request->query('limit', 20)));

        $student->load(['lastTransaction', 'activeAllocation.bed.room.floor.building']);

        $activeGatePass = HostelGatePass::query()
            ->where('student_id', $student->id)
            ->whereIn('approval_status', ['pending', 'approved'])
            ->orderByDesc('id')
            ->first();

        $recentTransactions = AttendanceTransaction::query()
            ->where('student_id', $student->id)
            ->orderByDesc('occurred_at')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'current_status' => $student->current_movement_status,
            'biometric_consent_status' => $student->biometric_consent_status,
            'student' => [
                'id' => $student->id,
                'roll_no' => $student->roll_no,
                'batch' => $student->batch,
                'is_minor' => (bool) $student->is_minor,
                'hostel_building' => $student->activeAllocation?->bed?->room?->floor?->building?->name,
                'room_number' => $student->activeAllocation?->bed?->room?->room_number,
            ],
            'last_transaction' => $student->lastTransaction,
            'active_gate_pass' => $activeGatePass,
            'recent_transactions' => $recentTransactions,
        ], 200);
    }

    public function storeGatePass(Request $request): JsonResponse
    {
        $user = $request->user();
        $student = $user?->student;

        if (! $student) {
            return response()->json([
                'success' => false,
                'error_code' => 'STUDENT_PROFILE_REQUIRED',
                'message' => 'Student profile not found.',
            ], 403);
        }

        $validated = $request->validate([
            'departure_time' => ['required', 'date'],
            'expected_return_time' => ['required', 'date', 'after:departure_time'],
            'destination' => ['required', 'string', 'max:255'],
            'purpose' => ['required', 'string', 'max:1000'],
            'parent_consent' => ['nullable', 'boolean'],
            'parent_consent_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $pass = HostelGatePass::create([
            'pass_number' => 'GP-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6)),
            'student_id' => $student->id,
            'departure_time' => Carbon::parse($validated['departure_time']),
            'expected_return_time' => Carbon::parse($validated['expected_return_time']),
            'destination' => $validated['destination'],
            'purpose' => $validated['purpose'],
            'approval_status' => 'pending',
            'status' => 'inside',
            'parent_consent' => (bool) ($validated['parent_consent'] ?? false),
            'parent_consent_notes' => $validated['parent_consent_notes'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'gate_pass_id' => (int) $pass->id,
            'pass_number' => $pass->pass_number,
            'approval_status' => $pass->approval_status,
            'departure_time' => $pass->departure_time?->toIso8601String(),
            'expected_return_time' => $pass->expected_return_time?->toIso8601String(),
        ], 201);
    }

    public function notifications(Request $request): JsonResponse
    {
        $user = $request->user();
        $unreadOnly = filter_var($request->query('unread', 'false'), FILTER_VALIDATE_BOOLEAN);
        $limit = min(50, max(1, (int) $request->query('limit', 20)));

        $query = DB::table('notifications')
            ->where('notifiable_type', $user::class)
            ->where('notifiable_id', $user->id)
            ->when($unreadOnly, fn ($q) => $q->whereNull('read_at'))
            ->orderByDesc('created_at');

        $unreadCount = DB::table('notifications')
            ->where('notifiable_type', $user::class)
            ->where('notifiable_id', $user->id)
            ->whereNull('read_at')
            ->count();

        $items = $query->limit($limit)->get()->map(static function (object $row): array {
            return [
                'id' => $row->id,
                'type' => $row->type,
                'channel' => $row->channel ?? 'DATABASE',
                'delivery_status' => $row->delivery_status ?? 'DELIVERED',
                'data' => is_string($row->data) ? json_decode($row->data, true) : $row->data,
                'read_at' => $row->read_at,
                'created_at' => $row->created_at,
            ];
        });

        return response()->json([
            'success' => true,
            'unread_count' => $unreadCount,
            'items' => $items,
        ], 200);
    }

    /**
     * @param  array<string, mixed>|null  $failureDetails
     */
    private function logAuthAttempt(
        ?Student $student,
        ?AttendanceDevice $device,
        ?LivenessVerification $liveness,
        string $channel,
        string $outcome,
        ?float $similarity,
        ?string $ipAddress,
        ?array $failureDetails = null,
    ): void {
        AuthenticationLog::create([
            'student_id' => $student?->id,
            'attendance_device_id' => $device?->id,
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
