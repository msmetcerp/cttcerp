<?php

namespace App\Services\SmartAttendance;

use App\Models\AttendanceDevice;
use App\Models\AttendanceTransaction;
use App\Models\AuthenticationLog;
use App\Models\BedAllocation;
use App\Models\HostelAttendance;
use App\Models\HostelBuilding;
use App\Models\HostelGatePass;
use App\Models\MovementException;
use App\Models\Student;
use App\Models\StudentPermission;
use App\Models\User;
use App\Models\WardenApproval;
use App\Services\SmartAttendance\Exceptions\PolicyViolationException;
use App\Services\SmartAttendance\Exceptions\StateConflictException;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AtomicAttendanceService
{
    public function __construct(
        private readonly AuditChainService $auditChain,
        private readonly NotificationDispatcherService $notifications,
    ) {}

    /**
     * Execute the 3-layer atomic IN/OUT state machine:
     * Layer 1: Idempotency key cache + DB unique guard
     * Layer 2: Distributed Cache::lock("attendance:student:{$studentId}")
     * Layer 3: DB::transaction with Student::whereKey()->lockForUpdate()
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function markAttendance(array $data): array
    {
        $studentId = (int) $data['student_id'];
        $direction = strtoupper((string) $data['direction']);
        if (! in_array($direction, ['OUT', 'IN'], true)) {
            throw new PolicyViolationException('INVALID_DIRECTION', "Unsupported attendance direction: {$direction}.", 422);
        }

        $idempotencyKey = (string) ($data['idempotency_key'] ?? Str::uuid());
        $idempotencyCacheKey = "idem:att:{$idempotencyKey}";

        // LAYER 1: Fast idempotency cache hit
        $cached = Cache::get($idempotencyCacheKey);
        if (is_array($cached)) {
            $cached['idempotent_replay'] = true;

            return $cached;
        }

        // LAYER 2: Per-student distributed lock
        $result = Cache::lock("attendance:student:{$studentId}", 10)->block(5, function () use (
            $data,
            $studentId,
            $direction,
            $idempotencyKey,
            $idempotencyCacheKey
        ): array {
            $cachedInsideLock = Cache::get($idempotencyCacheKey);
            if (is_array($cachedInsideLock)) {
                $cachedInsideLock['idempotent_replay'] = true;

                return $cachedInsideLock;
            }

            $existingTx = AttendanceTransaction::query()
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existingTx !== null) {
                $receipt = $this->formatReceipt($existingTx, true);
                Cache::put($idempotencyCacheKey, $receipt, now()->addHours(24));

                return $receipt;
            }

            $occurredAt = isset($data['occurred_at'])
                ? Carbon::parse($data['occurred_at'], 'UTC')->utc()
                : Carbon::now('UTC');
            $clientCapturedAt = isset($data['client_captured_at'])
                ? Carbon::parse($data['client_captured_at'], 'UTC')->utc()
                : $occurredAt->copy();

            $sourceChannel = strtoupper((string) ($data['source_channel'] ?? 'MOBILE_APP'));
            $verificationStatus = strtoupper((string) ($data['verification_status'] ?? 'VERIFIED'));
            $locationMethod = strtoupper((string) ($data['location_method'] ?? 'GPS_GEOFENCE'));
            $bypassPolicy = (bool) ($data['bypass_policy'] ?? false);
            $bypassCooldown = (bool) ($data['bypass_cooldown'] ?? false);
            $allowSameStateCompensating = (bool) ($data['allow_same_state_compensating'] ?? false);

            // LAYER 3: Pessimistic row lock inside DB transaction (3 deadlock retries)
            $txResult = DB::transaction(function () use (
                $data,
                $studentId,
                $direction,
                $idempotencyKey,
                $occurredAt,
                $clientCapturedAt,
                $sourceChannel,
                $verificationStatus,
                $locationMethod,
                $bypassPolicy,
                $bypassCooldown,
                $allowSameStateCompensating
            ): array {
                /** @var Student $student */
                $student = Student::query()->whereKey($studentId)->lockForUpdate()->firstOrFail();

                $allocation = $student->activeAllocation()
                    ->with('bed.room.floor.building')
                    ->first();

                if ($allocation === null) {
                    throw new PolicyViolationException(
                        'NO_ACTIVE_ALLOCATION',
                        'Student does not have an active hostel bed allocation.',
                        422,
                    );
                }

                $building = $allocation->bed?->room?->floor?->building;
                if ($building === null) {
                    throw new PolicyViolationException(
                        'NO_HOSTEL_BUILDING',
                        'Active bed allocation is not linked to a hostel building.',
                        422,
                    );
                }

                $priorStatus = (string) ($student->current_movement_status ?? 'INSIDE');
                $expectedPrior = ($direction === 'OUT') ? 'INSIDE' : 'OUTSIDE';

                if ($priorStatus !== $expectedPrior && ! $allowSameStateCompensating) {
                    return [
                        'conflict' => true,
                        'student' => $student,
                        'building' => $building,
                        'prior_status' => $priorStatus,
                        'exception_type' => ($direction === 'IN') ? 'MISSING_OUT' : 'MISSING_IN',
                    ];
                }

                // Optional rapid re-entry cooldown check
                $cooldownSeconds = (int) config('smart_attendance.min_reentry_cooldown_seconds', 0);
                if (! $bypassCooldown && $cooldownSeconds > 0 && $student->last_transaction_id !== null) {
                    $lastTx = AttendanceTransaction::find($student->last_transaction_id);
                    $lastTxOccurredAt = $lastTx !== null ? $this->fromDbTimestamp($lastTx, 'occurred_at') : null;
                    if ($lastTxOccurredAt !== null) {
                        $secondsSince = abs($lastTxOccurredAt->diffInSeconds($occurredAt, false));
                        if ($secondsSince < $cooldownSeconds) {
                            throw new StateConflictException(
                                "Duplicate re-scan within {$cooldownSeconds}s cooldown.",
                                'DUPLICATE_COOLDOWN',
                            );
                        }
                    }
                }

                $permission = null;
                $gatePass = null;
                $durationOutsideMinutes = null;
                $isLate = false;
                $lateByMinutes = 0;
                $pairedOutTx = null;

                if ($direction === 'OUT') {
                    [$permission, $gatePass] = $this->resolveAndValidateOutAuthorization(
                        student: $student,
                        building: $building,
                        occurredAt: $occurredAt,
                        permissionId: isset($data['student_permission_id']) ? (int) $data['student_permission_id'] : null,
                        bypassPolicy: $bypassPolicy,
                    );
                } else {
                    $pairedOutTx = $this->findOpenOutTransaction($student);
                    $permission = $pairedOutTx?->studentPermission;
                    $gatePass = $permission?->gatePass ?? $this->findActiveGatePassForReturn($student);

                    $pairedOutOccurredAt = $pairedOutTx !== null ? $this->fromDbTimestamp($pairedOutTx, 'occurred_at') : null;
                    if ($pairedOutOccurredAt !== null) {
                        $durationOutsideMinutes = (int) max(
                            0,
                            floor($pairedOutOccurredAt->diffInSeconds($occurredAt, false) / 60)
                        );
                    }

                    [$isLate, $lateByMinutes] = $this->evaluateReturnLateness(
                        building: $building,
                        occurredAt: $occurredAt,
                        outTx: $pairedOutTx,
                        permission: $permission,
                        gatePass: $gatePass,
                    );
                }

                $tx = AttendanceTransaction::create([
                    'idempotency_key' => $idempotencyKey,
                    'student_id' => $student->id,
                    'bed_allocation_id' => $allocation->id,
                    'hostel_building_id' => $building->id,
                    'direction' => $direction,
                    'source_channel' => $sourceChannel,
                    'verification_status' => $verificationStatus,
                    'attendance_device_id' => $data['attendance_device_id'] ?? null,
                    'approved_location_id' => $data['approved_location_id'] ?? null,
                    'liveness_verification_id' => $data['liveness_verification_id'] ?? null,
                    'student_permission_id' => $permission?->id,
                    'paired_transaction_id' => $pairedOutTx?->id,
                    'face_match_score' => $data['face_match_score'] ?? null,
                    'latitude' => $data['latitude'] ?? null,
                    'longitude' => $data['longitude'] ?? null,
                    'gps_accuracy_meters' => $data['gps_accuracy_meters'] ?? null,
                    'location_method' => $locationMethod,
                    'duration_outside_minutes' => $durationOutsideMinutes,
                    'is_late' => $isLate,
                    'late_by_minutes' => $lateByMinutes,
                    'is_retroactive' => (bool) ($data['is_retroactive'] ?? false),
                    'supersedes_transaction_id' => $data['supersedes_transaction_id'] ?? null,
                    'audit_photo_encrypted_path' => $data['audit_photo_encrypted_path'] ?? null,
                    'client_captured_at' => $this->toDbTimestamp($clientCapturedAt),
                    'occurred_at' => $this->toDbTimestamp($occurredAt),
                    'created_at' => $this->toDbTimestamp(Carbon::now('UTC')),
                ]);

                if ($pairedOutTx !== null) {
                    $pairedOutTx->update(['paired_transaction_id' => $tx->id]);
                }

                $newStatus = ($direction === 'OUT') ? 'OUTSIDE' : 'INSIDE';
                $student->update([
                    'current_movement_status' => $newStatus,
                    'last_transaction_id' => $tx->id,
                ]);

                $this->syncGatePassAndDailyAttendance(
                    direction: $direction,
                    student: $student,
                    allocation: $allocation,
                    occurredAt: $occurredAt,
                    isLate: $isLate,
                    gatePass: $gatePass,
                    permission: $permission,
                    actorUserId: isset($data['actor_user_id']) ? (int) $data['actor_user_id'] : null,
                );

                return [
                    'conflict' => false,
                    'transaction' => $tx,
                    'student' => $student->fresh(),
                    'building' => $building,
                    'prior_status' => $priorStatus,
                    'gate_pass' => $gatePass,
                ];
            }, 3);

            // Handle state conflict OUTSIDE the DB transaction so MovementException is permanently persisted!
            if ($txResult['conflict'] === true) {
                /** @var Student $student */
                $student = $txResult['student'];
                /** @var HostelBuilding $building */
                $building = $txResult['building'];
                $exceptionType = (string) $txResult['exception_type'];

                $exception = MovementException::create([
                    'student_id' => $student->id,
                    'hostel_building_id' => $building->id,
                    'exception_type' => $exceptionType,
                    'severity' => 'HIGH',
                    'status' => 'OPEN',
                    'source_transaction_id' => $student->last_transaction_id,
                    'evidence_json' => [
                        'attempted_direction' => $direction,
                        'current_status' => $txResult['prior_status'],
                        'source_channel' => $sourceChannel,
                        'occurred_at' => $occurredAt->toIso8601String(),
                    ],
                    'detected_at' => $this->toDbTimestamp(Carbon::now('UTC')),
                ]);

                $this->auditChain->record(
                    action: "STATE_CONFLICT_{$exceptionType}",
                    entityType: 'movement_exceptions',
                    entityId: (int) $exception->id,
                    oldValues: ['current_movement_status' => $txResult['prior_status']],
                    newValues: ['attempted_direction' => $direction, 'exception_type' => $exceptionType],
                    actorUserId: isset($data['actor_user_id']) ? (int) $data['actor_user_id'] : null,
                    actorRole: (string) ($data['actor_role'] ?? 'student'),
                    ipAddress: $data['ip_address'] ?? null,
                );

                $this->notifications->dispatchSecurityAlert(
                    eventType: $exceptionType,
                    student: $student,
                    context: [
                        'exception_id' => $exception->id,
                        'attempted_direction' => $direction,
                        'current_status' => $txResult['prior_status'],
                        'reason' => "Attempted {$direction} while student status is {$txResult['prior_status']}.",
                    ],
                    building: $building,
                );

                throw new StateConflictException(
                    message: "Cannot mark {$direction} while student status is {$txResult['prior_status']}.",
                    errorCode: "STATE_CONFLICT_{$exceptionType}",
                    movementException: $exception,
                    code: 409,
                );
            }

            /** @var AttendanceTransaction $tx */
            $tx = $txResult['transaction'];
            /** @var Student $student */
            $student = $txResult['student'];
            /** @var HostelBuilding $building */
            $building = $txResult['building'];

            $this->auditChain->record(
                action: "ATTENDANCE_{$direction}_COMMITTED",
                entityType: 'attendance_transactions',
                entityId: (int) $tx->id,
                oldValues: ['current_movement_status' => $txResult['prior_status']],
                newValues: [
                    'current_movement_status' => $student->current_movement_status,
                    'direction' => $direction,
                    'source_channel' => $sourceChannel,
                    'duration_outside_minutes' => $tx->duration_outside_minutes,
                    'is_late' => $tx->is_late,
                    'late_by_minutes' => $tx->late_by_minutes,
                ],
                actorUserId: isset($data['actor_user_id']) ? (int) $data['actor_user_id'] : $student->user_id,
                actorRole: (string) ($data['actor_role'] ?? 'student'),
                ipAddress: $data['ip_address'] ?? null,
            );

            $notifContext = [
                'transaction_id' => $tx->id,
                'direction' => $direction,
                'occurred_at' => $tx->occurred_at?->copy()->timezone($this->timezone())->toDateTimeString(),
                'duration_outside_minutes' => $tx->duration_outside_minutes,
                'is_late' => $tx->is_late,
                'late_by_minutes' => $tx->late_by_minutes,
                'hostel_building_name' => $building->name,
            ];

            $this->notifications->dispatchMovement($direction, $student, $notifContext, $building);

            if ($direction === 'IN' && $tx->is_late) {
                $this->notifications->dispatchSecurityAlert(
                    NotificationDispatcherService::EVENT_LATE_RETURN,
                    $student,
                    array_merge($notifContext, ['reason' => "Student returned {$tx->late_by_minutes} minutes past deadline."]),
                    $building,
                );
            }

            $receipt = $this->formatReceipt($tx, false);
            Cache::put($idempotencyCacheKey, $receipt, now()->addHours(24));

            return $receipt;
        });

        return $result;
    }

    /**
     * Record DPDP-compliant non-biometric PIN fallback attendance at the Warden Desk.
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    public function recordPinFallback(
        Student $student,
        string $pin,
        string $direction,
        User $warden,
        AttendanceDevice $deskDevice,
        string $idempotencyKey,
        array $extra = [],
    ): array {
        if (empty($student->non_biometric_pin_hash) || ! Hash::check($pin, (string) $student->non_biometric_pin_hash)) {
            AuthenticationLog::create([
                'student_id' => $student->id,
                'attendance_device_id' => $deskDevice->id,
                'channel' => 'PIN_FALLBACK',
                'auth_outcome' => 'POLICY_DENIED',
                'ip_address' => (string) ($extra['ip_address'] ?? '127.0.0.1'),
                'failure_details' => ['reason' => 'INVALID_NON_BIOMETRIC_PIN'],
                'created_at' => $this->toDbTimestamp(Carbon::now('UTC')),
            ]);

            throw new PolicyViolationException('INVALID_PIN', 'Invalid non-biometric fallback PIN.', 401);
        }

        AuthenticationLog::create([
            'student_id' => $student->id,
            'attendance_device_id' => $deskDevice->id,
            'channel' => 'PIN_FALLBACK',
            'auth_outcome' => 'SUCCESS',
            'ip_address' => (string) ($extra['ip_address'] ?? '127.0.0.1'),
            'failure_details' => ['verified_by_warden_id' => $warden->id],
            'created_at' => $this->toDbTimestamp(Carbon::now('UTC')),
        ]);

        return $this->markAttendance(array_merge($extra, [
            'idempotency_key' => $idempotencyKey,
            'student_id' => $student->id,
            'direction' => $direction,
            'source_channel' => 'PIN_FALLBACK',
            'verification_status' => 'VERIFIED',
            'location_method' => 'DESK_FIXED',
            'attendance_device_id' => $deskDevice->id,
            'actor_user_id' => $warden->id,
            'actor_role' => 'hostel_warden',
        ]));
    }

    /**
     * Record a Warden manual override / exception resolution, enforcing dual-approval for >24h retroactive entries.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function recordWardenManualOverride(
        Student $student,
        string $direction,
        User $warden,
        string $reasonCode,
        string $remarks,
        string $idempotencyKey,
        array $options = [],
    ): array {
        $occurredAt = isset($options['occurred_at'])
            ? Carbon::parse($options['occurred_at'], 'UTC')->utc()
            : Carbon::now('UTC');

        $isRetroactive = $occurredAt->lt(Carbon::now('UTC')->subMinutes(5));
        $requiresDualApproval = $occurredAt->lt(Carbon::now('UTC')->subHours(24));
        $secondaryApproverId = isset($options['secondary_approver_user_id'])
            ? (int) $options['secondary_approver_user_id']
            : null;

        if ($requiresDualApproval && ($secondaryApproverId === null || $secondaryApproverId === (int) $warden->id)) {
            throw new PolicyViolationException(
                'SECONDARY_APPROVAL_REQUIRED',
                'Retroactive overrides older than 24 hours require a distinct secondary approver.',
                403,
            );
        }

        $approval = WardenApproval::create([
            'approver_user_id' => $warden->id,
            'secondary_approver_user_id' => $secondaryApproverId,
            'approval_type' => (string) ($options['approval_type'] ?? 'MANUAL_ATTENDANCE'),
            'auth_method' => (string) ($options['auth_method'] ?? 'FILAMENT_MFA'),
            'decision' => 'APPROVED',
            'reason_code' => $reasonCode,
            'remarks' => $remarks,
            'approved_at' => $this->toDbTimestamp(Carbon::now('UTC')),
            'secondary_approved_at' => $secondaryApproverId !== null ? $this->toDbTimestamp(Carbon::now('UTC')) : null,
        ]);

        $receipt = $this->markAttendance([
            'idempotency_key' => $idempotencyKey,
            'student_id' => $student->id,
            'direction' => $direction,
            'source_channel' => 'WARDEN_MANUAL',
            'verification_status' => 'MANUAL_OVERRIDE',
            'location_method' => 'MANUAL',
            'attendance_device_id' => $options['attendance_device_id'] ?? null,
            'occurred_at' => $occurredAt,
            'client_captured_at' => $occurredAt,
            'is_retroactive' => $isRetroactive,
            'supersedes_transaction_id' => $options['supersedes_transaction_id'] ?? null,
            'bypass_policy' => true,
            'bypass_cooldown' => true,
            'allow_same_state_compensating' => (bool) ($options['allow_same_state_compensating'] ?? false),
            'actor_user_id' => $warden->id,
            'actor_role' => (string) ($options['actor_role'] ?? 'hostel_warden'),
            'ip_address' => $options['ip_address'] ?? null,
        ]);

        $allocation = $student->activeAllocation()->with('bed.room.floor.building')->first();
        $buildingId = $allocation?->bed?->room?->floor?->building?->id;

        if (! empty($options['exception_id'])) {
            $exception = MovementException::find((int) $options['exception_id']);
            if ($exception !== null) {
                $exception->update([
                    'status' => 'RESOLVED',
                    'compensating_transaction_id' => $receipt['transaction_id'],
                    'warden_approval_id' => $approval->id,
                    'resolved_at' => $this->toDbTimestamp(Carbon::now('UTC')),
                ]);
            }
        } elseif ($buildingId !== null) {
            $exception = MovementException::create([
                'student_id' => $student->id,
                'hostel_building_id' => $buildingId,
                'exception_type' => 'MANUAL_OVERRIDE',
                'severity' => 'MEDIUM',
                'status' => 'RESOLVED',
                'compensating_transaction_id' => $receipt['transaction_id'],
                'warden_approval_id' => $approval->id,
                'evidence_json' => ['reason_code' => $reasonCode, 'remarks' => $remarks],
                'detected_at' => $this->toDbTimestamp(Carbon::now('UTC')),
                'resolved_at' => $this->toDbTimestamp(Carbon::now('UTC')),
            ]);
        }

        $receipt['approval_id'] = (int) $approval->id;

        return $receipt;
    }

    /**
     * Synchronize an Ed25519-signed offline batch from a Warden Desk Terminal.
     *
     * @param  array<int, array<string, mixed>>  $records
     * @return array{
     *     acked_seq: int,
     *     committed_count: int,
     *     conflict_count: int,
     *     conflicts: array<int, array<string, mixed>>
     * }
     */
    public function syncOfflineDeskBatch(AttendanceDevice $deskDevice, array $records, ?User $actor = null): array
    {
        if (! in_array($deskDevice->device_type, ['WARDEN_DESK_PC', 'WARDEN_TABLET'], true) || $deskDevice->status !== 'ACTIVE') {
            throw new PolicyViolationException('INVALID_DESK_DEVICE', 'Device is not an active Warden Desk terminal.', 403);
        }

        if (empty($deskDevice->public_key_pem)) {
            throw new PolicyViolationException('MISSING_DESK_PUBLIC_KEY', 'Desk device has no Ed25519 public key.', 400);
        }

        usort($records, static fn (array $a, array $b): int => ((int) ($a['local_seq'] ?? 0)) <=> ((int) ($b['local_seq'] ?? 0)));

        $expectedSeq = (int) $deskDevice->last_synced_seq + 1;
        $ackedSeq = (int) $deskDevice->last_synced_seq;
        $committedCount = 0;
        $conflicts = [];

        foreach ($records as $record) {
            $localSeq = (int) ($record['local_seq'] ?? 0);

            if ($localSeq < $expectedSeq) {
                // Already synced sequence (idempotent replay)
                continue;
            }

            if ($localSeq > $expectedSeq) {
                throw new StateConflictException(
                    "Offline sequence gap detected: expected {$expectedSeq}, got {$localSeq}.",
                    'SEQUENCE_GAP_DETECTED',
                );
            }

            if (! $this->verifyEd25519RecordSignature($deskDevice, $record)) {
                throw new PolicyViolationException(
                    'INVALID_OFFLINE_SIGNATURE',
                    "Ed25519 signature verification failed for local_seq {$localSeq}.",
                    400,
                );
            }

            $capturedAt = Carbon::parse((string) $record['captured_at'], 'UTC')->utc();
            $maxSkew = (int) config('smart_attendance.max_clock_skew_seconds', 120);
            $clockSkewFlagged = $capturedAt->gt(Carbon::now('UTC')->addSeconds($maxSkew));

            try {
                $this->markAttendance([
                    'idempotency_key' => (string) $record['idempotency_key'],
                    'student_id' => (int) $record['student_id'],
                    'direction' => (string) $record['direction'],
                    'source_channel' => 'OFFLINE_SYNC',
                    'verification_status' => $clockSkewFlagged ? 'PROVISIONAL_CONFLICT' : 'VERIFIED',
                    'location_method' => 'DESK_FIXED',
                    'attendance_device_id' => $deskDevice->id,
                    'face_match_score' => $record['face_score'] ?? null,
                    'client_captured_at' => $capturedAt,
                    'occurred_at' => $capturedAt,
                    'is_retroactive' => true,
                    'bypass_policy' => true,
                    'bypass_cooldown' => true,
                    'actor_user_id' => $actor?->id,
                    'actor_role' => 'hostel_warden',
                ]);
                $committedCount++;
            } catch (StateConflictException $e) {
                $student = Student::with('activeAllocation.bed.room.floor.building')->find((int) $record['student_id']);
                $buildingId = $student?->activeAllocation?->bed?->room?->floor?->building?->id ?? $deskDevice->hostel_building_id;

                if ($student !== null && $buildingId !== null) {
                    $conflictException = MovementException::create([
                        'student_id' => $student->id,
                        'hostel_building_id' => $buildingId,
                        'exception_type' => 'OFFLINE_CONFLICT',
                        'severity' => 'HIGH',
                        'status' => 'OPEN',
                        'source_transaction_id' => $student->last_transaction_id,
                        'evidence_json' => [
                            'local_seq' => $localSeq,
                            'offline_record' => $record,
                            'prior_conflict_code' => $e->errorCode,
                        ],
                        'detected_at' => $this->toDbTimestamp(Carbon::now('UTC')),
                    ]);

                    $conflicts[] = [
                        'local_seq' => $localSeq,
                        'student_id' => (int) $record['student_id'],
                        'exception_id' => (int) $conflictException->id,
                        'reason' => $e->getMessage(),
                    ];
                }
            }

            $ackedSeq = $localSeq;
            $expectedSeq = $localSeq + 1;
        }

        $deskDevice->update([
            'last_synced_seq' => $ackedSeq,
            'last_heartbeat_at' => $this->toDbTimestamp(Carbon::now('UTC')),
        ]);

        return [
            'acked_seq' => $ackedSeq,
            'committed_count' => $committedCount,
            'conflict_count' => count($conflicts),
            'conflicts' => $conflicts,
        ];
    }

    /**
     * Verify Ed25519 detached signature for an offline desk attendance record.
     *
     * @param  array<string, mixed>  $record
     */
    public function verifyEd25519RecordSignature(AttendanceDevice $deskDevice, array $record): bool
    {
        $signatureB64 = (string) ($record['signature_ed25519'] ?? '');
        $signature = base64_decode($signatureB64, true);
        if ($signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return false;
        }

        $rawPublicKey = $this->extractEd25519PublicKey((string) $deskDevice->public_key_pem);
        if ($rawPublicKey === null || strlen($rawPublicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            return false;
        }

        $canonical = implode('|', [
            (string) ($record['local_seq'] ?? ''),
            (string) ($record['idempotency_key'] ?? ''),
            (string) ($record['student_id'] ?? ''),
            strtoupper((string) ($record['direction'] ?? '')),
            (string) ($record['captured_at'] ?? ''),
            (string) ($record['frame_sha256'] ?? ''),
        ]);

        return sodium_crypto_sign_verify_detached($signature, $canonical, $rawPublicKey);
    }

    /**
     * Extract raw 32-byte Ed25519 public key from either PEM SPKI or raw base64.
     */
    private function extractEd25519PublicKey(string $pemOrBase64): ?string
    {
        $trimmed = trim($pemOrBase64);
        if ($trimmed === '') {
            return null;
        }

        if (str_contains($trimmed, 'BEGIN PUBLIC KEY')) {
            $stripped = preg_replace('/-----.*?-----|\s+/', '', $trimmed) ?? '';
            $der = base64_decode($stripped, true);
            if ($der === false || strlen($der) < 32) {
                return null;
            }

            // Standard X.509 SPKI header for Ed25519 is 12 bytes followed by 32-byte key
            return substr($der, -32);
        }

        $raw = base64_decode($trimmed, true);

        return ($raw !== false && strlen($raw) === 32) ? $raw : null;
    }

    /**
     * @return array{0: ?StudentPermission, 1: ?HostelGatePass}
     */
    private function resolveAndValidateOutAuthorization(
        Student $student,
        HostelBuilding $building,
        Carbon $occurredAt,
        ?int $permissionId,
        bool $bypassPolicy,
    ): array {
        $occurredAtDb = $this->toDbTimestamp($occurredAt);
        $permission = null;
        if ($permissionId !== null) {
            $permission = StudentPermission::query()
                ->whereKey($permissionId)
                ->where('student_id', $student->id)
                ->where('status', 'ACTIVE')
                ->first();
        } else {
            $permission = StudentPermission::query()
                ->where('student_id', $student->id)
                ->where('status', 'ACTIVE')
                ->where('valid_from', '<=', $occurredAtDb)
                ->where('valid_until', '>=', $occurredAtDb)
                ->orderByDesc('curfew_exempt')
                ->first();
        }

        $gatePass = $permission?->gatePass ?? HostelGatePass::query()
            ->where('student_id', $student->id)
            ->where('approval_status', 'approved')
            ->whereIn('status', ['inside', 'outside'])
            ->where('departure_time', '<=', $occurredAtDb->copy()->addMinutes(30))
            ->where('expected_return_time', '>=', $occurredAtDb)
            ->orderByDesc('id')
            ->first();

        if (! $bypassPolicy && $this->isWithinCurfew($building, $occurredAt)) {
            $permValidUntil = $permission !== null ? $this->fromDbTimestamp($permission, 'valid_until') : null;
            $hasCurfewExemption = ($permission !== null && $permission->curfew_exempt)
                || ($permValidUntil !== null && $permValidUntil->gte($occurredAt))
                || ($gatePass !== null);

            if (! $hasCurfewExemption) {
                throw new PolicyViolationException(
                    'CURFEW_PASS_REQUIRED',
                    'Hostel exit during curfew hours requires an approved gate pass or active student permission.',
                    403,
                );
            }
        }

        return [$permission, $gatePass];
    }

    private function isWithinCurfew(HostelBuilding $building, Carbon $occurredAtUtc): bool
    {
        $tz = $this->timezone();
        $localTime = $occurredAtUtc->copy()->timezone($tz)->format('H:i:s');

        $start = (string) ($building->curfew_start_time ?? config('smart_attendance.default_curfew_start', '21:00:00'));
        $end = (string) ($building->curfew_end_time ?? config('smart_attendance.default_curfew_end', '06:00:00'));

        if ($start > $end) {
            return $localTime >= $start || $localTime <= $end;
        }

        return $localTime >= $start && $localTime <= $end;
    }

    private function findOpenOutTransaction(Student $student): ?AttendanceTransaction
    {
        if ($student->last_transaction_id !== null) {
            $last = AttendanceTransaction::with('studentPermission.gatePass')->find($student->last_transaction_id);
            if ($last !== null && $last->direction === 'OUT') {
                return $last;
            }
        }

        return AttendanceTransaction::query()
            ->with('studentPermission.gatePass')
            ->where('student_id', $student->id)
            ->where('direction', 'OUT')
            ->whereNull('paired_transaction_id')
            ->orderByDesc('occurred_at')
            ->first();
    }

    private function findActiveGatePassForReturn(Student $student): ?HostelGatePass
    {
        return HostelGatePass::query()
            ->where('student_id', $student->id)
            ->where('approval_status', 'approved')
            ->where('status', 'outside')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Evaluate whether a student's IN return is past expected return / curfew deadline + grace period.
     *
     * @return array{0: bool, 1: int}
     */
    private function evaluateReturnLateness(
        HostelBuilding $building,
        Carbon $occurredAt,
        ?AttendanceTransaction $outTx,
        ?StudentPermission $permission,
        ?HostelGatePass $gatePass,
    ): array {
        $graceMinutes = (int) ($building->curfew_grace_minutes ?? config('smart_attendance.default_curfew_grace_minutes', 10));

        $expectedReturn = null;
        if ($permission !== null && ($permValidUntil = $this->fromDbTimestamp($permission, 'valid_until')) !== null) {
            $expectedReturn = $permValidUntil;
        } elseif ($gatePass !== null && ($gpReturn = $this->fromDbTimestamp($gatePass, 'expected_return_time')) !== null) {
            $expectedReturn = $gpReturn;
        } else {
            $tz = $this->timezone();
            $curfewStart = (string) ($building->curfew_start_time ?? config('smart_attendance.default_curfew_start', '21:00:00'));
            $curfewEnd = (string) ($building->curfew_end_time ?? config('smart_attendance.default_curfew_end', '06:00:00'));

            $outOccurredAt = $outTx !== null ? ($this->fromDbTimestamp($outTx, 'occurred_at') ?? $occurredAt) : $occurredAt;
            $referenceLocal = $outOccurredAt->copy()->timezone($tz);
            $deadlineLocal = $referenceLocal->copy()->setTimeFromTimeString($curfewStart);

            // If student left before curfewEnd (e.g., 02:00 AM overnight window), curfew deadline was previous evening
            if ($curfewStart > $curfewEnd && $referenceLocal->format('H:i:s') < $curfewEnd) {
                $deadlineLocal->subDay();
            }

            $expectedReturn = $deadlineLocal->utc();
        }

        $graceCutoff = $expectedReturn->copy()->addMinutes($graceMinutes);
        if ($occurredAt->gt($graceCutoff)) {
            $lateByMinutes = (int) ceil($expectedReturn->diffInSeconds($occurredAt) / 60);

            return [true, max(1, $lateByMinutes)];
        }

        return [false, 0];
    }

    private function syncGatePassAndDailyAttendance(
        string $direction,
        Student $student,
        BedAllocation $allocation,
        Carbon $occurredAt,
        bool $isLate,
        ?HostelGatePass $gatePass,
        ?StudentPermission $permission,
        ?int $actorUserId,
    ): void {
        $localDate = $occurredAt->copy()->timezone($this->timezone())->toDateString();

        if ($direction === 'OUT') {
            if ($gatePass !== null) {
                $gatePass->update([
                    'security_guard_out_time' => $this->toDbTimestamp($occurredAt),
                    'security_guard_out_id' => $actorUserId ?? $gatePass->security_guard_out_id,
                    'status' => 'outside',
                ]);
            }

            if ($permission !== null && in_array($permission->permission_type, ['HOME_LEAVE', 'NIGHT_OUT', 'INDUSTRIAL_VISIT'], true)) {
                HostelAttendance::updateOrCreate(
                    ['bed_allocation_id' => $allocation->id, 'date' => $localDate],
                    [
                        'student_id' => $student->id,
                        'status' => 'on_leave',
                        'remarks' => "Auto-synced from {$permission->permission_type}",
                    ],
                );
            }
        } else {
            if ($gatePass !== null) {
                $gatePass->update([
                    'actual_return_time' => $this->toDbTimestamp($occurredAt),
                    'security_guard_in_time' => $this->toDbTimestamp($occurredAt),
                    'security_guard_in_id' => $actorUserId ?? $gatePass->security_guard_in_id,
                    'status' => $isLate ? 'late' : 'inside',
                ]);
            }

            if ($permission !== null && $permission->status === 'ACTIVE') {
                $permission->update(['status' => 'USED']);
            }

            HostelAttendance::updateOrCreate(
                ['bed_allocation_id' => $allocation->id, 'date' => $localDate],
                [
                    'student_id' => $student->id,
                    'status' => 'present',
                    'remarks' => $isLate ? 'Returned late via smart attendance' : 'Present via smart attendance',
                ],
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function formatReceipt(AttendanceTransaction $tx, bool $idempotentReplay): array
    {
        return [
            'transaction_id' => (int) $tx->id,
            'idempotency_key' => (string) $tx->idempotency_key,
            'student_id' => (int) $tx->student_id,
            'direction' => (string) $tx->direction,
            'current_status' => $tx->direction === 'OUT' ? 'OUTSIDE' : 'INSIDE',
            'source_channel' => (string) $tx->source_channel,
            'verification_status' => (string) $tx->verification_status,
            'duration_outside_minutes' => $tx->duration_outside_minutes,
            'is_late' => (bool) $tx->is_late,
            'late_by_minutes' => (int) $tx->late_by_minutes,
            'occurred_at' => $tx->occurred_at?->toIso8601String(),
            'paired_transaction_id' => $tx->paired_transaction_id,
            'idempotent_replay' => $idempotentReplay,
        ];
    }

    private function toDbTimestamp(Carbon $utcCarbon): Carbon
    {
        return $utcCarbon->copy()->timezone((string) config('app.timezone', 'UTC'));
    }

    private function fromDbTimestamp(\Illuminate\Database\Eloquent\Model $model, string $column): ?Carbon
    {
        $appTz = (string) config('app.timezone', 'UTC');
        $raw = $model->getRawOriginal($column);

        if (is_string($raw) && $raw !== '') {
            return Carbon::parse($raw, $appTz)->utc();
        }

        $value = $model->getAttribute($column);
        if ($value instanceof Carbon) {
            return $value->copy()->utc();
        }

        return is_string($value) && $value !== ''
            ? Carbon::parse($value, $appTz)->utc()
            : null;
    }

    private function timezone(): string
    {
        return (string) config('smart_attendance.timezone', 'Asia/Kolkata');
    }
}
