<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FaceEmbedding;
use App\Models\FaceProfile;
use App\Models\MobileApiToken;
use App\Models\Student;
use App\Models\User;
use App\Services\SmartAttendance\AuditChainService;
use App\Services\SmartAttendance\BiometricCryptoService;
use App\Services\SmartAttendance\FaceAuthGatewayService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class EnrollmentController extends Controller
{
    public const REQUIRED_POSES = [
        'FRONTAL',
        'LEFT_15',
        'RIGHT_15',
        'PITCH_10',
        'VARIANT_GLASSES',
    ];

    public function __construct(
        private readonly FaceAuthGatewayService $faceGateway,
        private readonly BiometricCryptoService $crypto,
        private readonly AuditChainService $auditChain,
    ) {}

    public function enroll(Request $request): JsonResponse
    {
        $actor = $this->resolveActor($request);
        if (! $actor) {
            return response()->json([
                'success' => false,
                'error_code' => 'UNAUTHENTICATED',
                'message' => 'Authentication is required for biometric enrollment.',
            ], 401);
        }

        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'enrollment_reason' => ['nullable', 'in:INITIAL,APPEARANCE_CHANGE,QUALITY_DRIFT,ANNUAL_RENEWAL'],
            'frames' => ['required', 'array', 'size:5'],
            'frames.*.pose_type' => ['required', 'in:FRONTAL,LEFT_15,RIGHT_15,PITCH_10,VARIANT_GLASSES'],
            'frames.*.image_b64' => ['required', 'string'],
            'auto_approve' => ['nullable', 'boolean'],
        ]);

        $student = Student::with(['user', 'activeAllocation.bed.room.floor.building'])->findOrFail((int) $validated['student_id']);

        $isAuthorizedStaff = $actor->hasRole([
            'super_admin',
            'Super Admin',
            'Admin',
            'director',
            'Director',
            'attendance_admin',
            'hostel_warden',
            'assistant_warden',
        ]);

        if (! $isAuthorizedStaff && (int) $student->user_id !== (int) $actor->id) {
            return response()->json([
                'success' => false,
                'error_code' => 'FORBIDDEN',
                'message' => 'You are not authorized to enroll this student.',
            ], 403);
        }

        if ($student->biometric_consent_status !== 'GRANTED') {
            return response()->json([
                'success' => false,
                'error_code' => 'BIOMETRIC_CONSENT_REQUIRED',
                'message' => 'Explicit DPDP biometric consent (and guardian consent if <18) must be granted prior to face enrollment.',
            ], 403);
        }

        $posesProvided = array_map(static fn (array $f): string => (string) $f['pose_type'], $validated['frames']);
        if (count(array_unique($posesProvided)) !== count(self::REQUIRED_POSES)) {
            return response()->json([
                'success' => false,
                'error_code' => 'INVALID_POSES',
                'message' => 'All 5 distinct standardized enrollment poses (FRONTAL, LEFT_15, RIGHT_15, PITCH_10, VARIANT_GLASSES) are required.',
            ], 422);
        }

        $extractedPoses = [];
        $twinDisambiguationRequired = false;
        $duplicateAlertCandidates = [];

        foreach ($validated['frames'] as $frame) {
            $poseType = (string) $frame['pose_type'];
            $res = $this->faceGateway->enrollValidateAndExtract(
                studentId: (int) $student->id,
                poseType: $poseType,
                imageBase64: (string) $frame['image_b64'],
                checkDuplicate: true,
            );

            if (! ($res['success'] ?? false)) {
                $errCode = (string) ($res['error_code'] ?? 'QUALITY_GATE_FAILED');
                $status = match ($errCode) {
                    'DUPLICATE_IDENTITY_DETECTED' => 409,
                    'AI_SERVICE_UNAVAILABLE' => 503,
                    default => 422,
                };

                return response()->json([
                    'success' => false,
                    'error_code' => $errCode,
                    'pose_type' => $poseType,
                    'message' => (string) ($res['message'] ?? 'Enrollment pose failed validation.'),
                    'details' => $res['raw'] ?? [],
                ], $status);
            }

            foreach (($res['duplicate_candidates'] ?? []) as $candidate) {
                $candStudentId = (int) ($candidate['student_id'] ?? 0);
                $candSim = (float) ($candidate['similarity'] ?? 0.0);

                if ($candStudentId > 0 && $candStudentId !== (int) $student->id) {
                    if ($candSim >= 0.58) {
                        $duplicateAlertCandidates[] = $candidate;
                    } elseif ($candSim >= 0.42) {
                        $twinDisambiguationRequired = true;
                    }
                }
            }

            $vector = $this->decodeVector($res);
            if (empty($vector)) {
                return response()->json([
                    'success' => false,
                    'error_code' => 'EMBEDDING_EXTRACTION_FAILED',
                    'pose_type' => $poseType,
                    'message' => 'AI service did not return a valid embedding vector.',
                ], 422);
            }

            $extractedPoses[] = [
                'pose_type' => $poseType,
                'vector' => $vector,
                'quality' => $res['quality'] ?? [],
            ];
        }

        $nextVersion = ((int) FaceProfile::query()->where('student_id', $student->id)->max('version')) + 1;
        $consentVersion = (string) config('smart_attendance.consent_version', 'v1.2-2026');

        // Hard 1:N duplicate identity collision -> lock as flagged_duplicate
        if (! empty($duplicateAlertCandidates)) {
            $flaggedProfile = FaceProfile::create([
                'student_id' => $student->id,
                'version' => $nextVersion,
                'model_name' => 'opencv_sface_2021dec',
                'status' => 'flagged_duplicate',
                'enrollment_reason' => (string) ($validated['enrollment_reason'] ?? 'INITIAL'),
                'twin_disambiguation_required' => false,
                'consent_version' => $consentVersion,
                'consented_at' => Carbon::now('UTC'),
                'consented_by_user_id' => $student->user_id,
            ]);

            $this->auditChain->record(
                action: 'ENROLLMENT_DUPLICATE_FLAGGED',
                entityType: 'face_profiles',
                entityId: (int) $flaggedProfile->id,
                oldValues: null,
                newValues: [
                    'student_id' => (int) $student->id,
                    'duplicate_candidates' => $duplicateAlertCandidates,
                ],
                actorUserId: $actor->id,
                actorRole: $actor->roles()->value('name') ?? 'system',
                ipAddress: $request->ip(),
            );

            return response()->json([
                'success' => false,
                'error_code' => 'DUPLICATE_IDENTITY_DETECTED',
                'message' => '1:N duplicate identity detected against another enrolled student.',
                'face_profile_id' => (int) $flaggedProfile->id,
                'duplicate_candidates' => $duplicateAlertCandidates,
            ], 409);
        }

        // Compute L2-normalized centroid across all 5 pose vectors
        $centroidVector = $this->computeCentroid(array_column($extractedPoses, 'vector'));
        $shouldApprove = $isAuthorizedStaff && (bool) ($validated['auto_approve'] ?? true);
        $buildingId = $student->activeAllocation?->bed?->room?->floor?->building?->id;

        $profile = null;
        $upsertPoints = [];

        DB::transaction(function () use (
            $student,
            $actor,
            $validated,
            $nextVersion,
            $consentVersion,
            $twinDisambiguationRequired,
            $shouldApprove,
            $extractedPoses,
            $centroidVector,
            &$profile,
            &$upsertPoints
        ): void {
            if ($shouldApprove) {
                FaceProfile::query()
                    ->where('student_id', $student->id)
                    ->where('status', 'active')
                    ->update(['status' => 'archived']);
            }

            $profile = FaceProfile::create([
                'student_id' => $student->id,
                'version' => $nextVersion,
                'model_name' => 'opencv_sface_2021dec',
                'status' => $shouldApprove ? 'active' : 'pending_approval',
                'enrollment_reason' => (string) ($validated['enrollment_reason'] ?? ($nextVersion > 1 ? 'APPEARANCE_CHANGE' : 'INITIAL')),
                'twin_disambiguation_required' => $twinDisambiguationRequired,
                'consent_version' => $consentVersion,
                'consented_at' => Carbon::now('UTC'),
                'consented_by_user_id' => $student->user_id,
                'approved_by_warden_id' => $shouldApprove ? $actor->id : null,
                'approved_at' => $shouldApprove ? Carbon::now('UTC') : null,
            ]);

            foreach ($extractedPoses as $pose) {
                $pointId = (string) Str::uuid();
                $encrypted = $this->crypto->encryptEmbedding($pose['vector'], $student->id, $nextVersion);
                $quality = $pose['quality'];

                FaceEmbedding::create([
                    'face_profile_id' => $profile->id,
                    'student_id' => $student->id,
                    'qdrant_point_id' => $pointId,
                    'pose_type' => $pose['pose_type'],
                    'is_centroid' => false,
                    'embedding_encrypted' => $encrypted['ciphertext'],
                    'kms_key_id' => $encrypted['kms_key_id'],
                    'quality_score' => (float) ($quality['quality_score'] ?? 0.9000),
                    'blur_laplacian' => (float) ($quality['laplacian'] ?? 150.00),
                    'yaw_deg' => (float) ($quality['yaw'] ?? 0.00),
                    'pitch_deg' => (float) ($quality['pitch'] ?? 0.00),
                    'created_at' => Carbon::now('UTC'),
                ]);

                $upsertPoints[] = [
                    'point_id' => $pointId,
                    'pose_type' => $pose['pose_type'],
                    'vector' => $pose['vector'],
                ];
            }

            $centroidPointId = (string) Str::uuid();
            $encryptedCentroid = $this->crypto->encryptEmbedding($centroidVector, $student->id, $nextVersion);

            FaceEmbedding::create([
                'face_profile_id' => $profile->id,
                'student_id' => $student->id,
                'qdrant_point_id' => $centroidPointId,
                'pose_type' => 'CENTROID',
                'is_centroid' => true,
                'embedding_encrypted' => $encryptedCentroid['ciphertext'],
                'kms_key_id' => $encryptedCentroid['kms_key_id'],
                'quality_score' => 0.9500,
                'blur_laplacian' => 150.00,
                'yaw_deg' => 0.00,
                'pitch_deg' => 0.00,
                'created_at' => Carbon::now('UTC'),
            ]);

            $upsertPoints[] = [
                'point_id' => $centroidPointId,
                'pose_type' => 'CENTROID',
                'vector' => $centroidVector,
            ];
        });

        if ($shouldApprove && ! empty($upsertPoints)) {
            $this->faceGateway->upsertVectors((int) $student->id, $buildingId !== null ? (int) $buildingId : null, $upsertPoints);
        }

        $this->auditChain->record(
            action: 'FACE_PROFILE_ENROLLED',
            entityType: 'face_profiles',
            entityId: (int) $profile->id,
            oldValues: null,
            newValues: [
                'student_id' => (int) $student->id,
                'version' => $nextVersion,
                'status' => $profile->status,
                'twin_disambiguation_required' => $twinDisambiguationRequired,
                'embeddings_count' => count($upsertPoints),
            ],
            actorUserId: $actor->id,
            actorRole: $actor->roles()->value('name') ?? 'system',
            ipAddress: $request->ip(),
        );

        return response()->json([
            'success' => true,
            'face_profile_id' => (int) $profile->id,
            'version' => $nextVersion,
            'status' => $profile->status,
            'twin_disambiguation_required' => $twinDisambiguationRequired,
            'embeddings_stored' => count($upsertPoints),
        ], 201);
    }

    public function withdrawAndErase(Request $request): JsonResponse
    {
        $actor = $this->resolveActor($request);
        if (! $actor) {
            return response()->json([
                'success' => false,
                'error_code' => 'UNAUTHENTICATED',
                'message' => 'Authentication is required for DPDP consent withdrawal.',
            ], 401);
        }

        $validated = $request->validate([
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'non_biometric_pin' => ['required', 'string', 'digits_between:4,6'],
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $student = isset($validated['student_id'])
            ? Student::findOrFail((int) $validated['student_id'])
            : $actor->student;

        if (! $student) {
            return response()->json([
                'success' => false,
                'error_code' => 'STUDENT_PROFILE_REQUIRED',
                'message' => 'Target student profile could not be resolved.',
            ], 404);
        }

        $isAuthorized = (int) $student->user_id === (int) $actor->id
            || $actor->isParentOf($student->id)
            || $actor->hasRole([
                'super_admin',
                'Super Admin',
                'Admin',
                'director',
                'Director',
                'attendance_admin',
                'hostel_warden',
            ]);

        if (! $isAuthorized) {
            return response()->json([
                'success' => false,
                'error_code' => 'FORBIDDEN',
                'message' => 'You are not authorized to withdraw biometric consent for this student.',
            ], 403);
        }

        $profiles = FaceProfile::query()
            ->where('student_id', $student->id)
            ->where('status', '!=', 'revoked')
            ->get();

        $shreddedProfiles = 0;
        $shreddedEmbeddings = 0;
        $actorRole = $actor->roles()->value('name') ?? 'student';

        foreach ($profiles as $profile) {
            $result = $this->crypto->cryptoShredProfile(
                profile: $profile,
                actorUserId: $actor->id,
                actorRole: $actorRole,
                ipAddress: $request->ip(),
            );
            $shreddedProfiles++;
            $shreddedEmbeddings += (int) ($result['shredded_embeddings'] ?? 0);
        }

        $oldConsent = $student->biometric_consent_status;

        $student->forceFill([
            'biometric_consent_status' => 'WITHDRAWN',
            'non_biometric_pin_hash' => Hash::make($validated['non_biometric_pin']),
        ])->save();

        $this->auditChain->record(
            action: 'DPDP_CONSENT_WITHDRAWN_AND_ERASED',
            entityType: 'students',
            entityId: (int) $student->id,
            oldValues: ['biometric_consent_status' => $oldConsent],
            newValues: [
                'biometric_consent_status' => 'WITHDRAWN',
                'pin_fallback_enabled' => true,
                'shredded_profiles' => $shreddedProfiles,
                'shredded_embeddings' => $shreddedEmbeddings,
                'reason' => $validated['reason'] ?? 'DPDP Section 6(4) opt-out',
            ],
            actorUserId: $actor->id,
            actorRole: $actorRole,
            ipAddress: $request->ip(),
        );

        return response()->json([
            'success' => true,
            'student_id' => (int) $student->id,
            'biometric_consent_status' => 'WITHDRAWN',
            'pin_fallback_enabled' => true,
            'shredded_profiles' => $shreddedProfiles,
            'shredded_embeddings' => $shreddedEmbeddings,
        ], 200);
    }

    private function resolveActor(Request $request): ?User
    {
        if ($request->user() !== null) {
            return $request->user();
        }

        $plainToken = $request->bearerToken();
        if (! is_string($plainToken) || $plainToken === '') {
            return null;
        }

        $token = MobileApiToken::query()
            ->with('user')
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();

        if (! $token || ! $token->isActive()) {
            return null;
        }

        return $token->user;
    }

    /**
     * Decode embedding vector from AI service response (`embedding` array or `embedding_b64` float32 bytes).
     *
     * @param  array<string, mixed>  $res
     * @return array<int, float>
     */
    private function decodeVector(array $res): array
    {
        if (is_array($res['embedding'] ?? null) && ! empty($res['embedding'])) {
            return array_map(static fn (mixed $v): float => (float) $v, array_values($res['embedding']));
        }

        $b64 = $res['embedding_b64'] ?? null;
        if (! is_string($b64) || $b64 === '') {
            return [];
        }

        $raw = base64_decode($b64, true);
        if ($raw === false || $raw === '' || (strlen($raw) % 4) !== 0) {
            return [];
        }

        $unpacked = unpack('g*', $raw);

        return $unpacked === false ? [] : array_values($unpacked);
    }

    /**
     * Compute L2-normalized centroid vector across multiple pose embeddings.
     *
     * @param  array<int, array<int, float>>  $vectors
     * @return array<int, float>
     */
    private function computeCentroid(array $vectors): array
    {
        $count = count($vectors);
        $dim = count($vectors[0]);
        $sum = array_fill(0, $dim, 0.0);

        foreach ($vectors as $vec) {
            for ($i = 0; $i < $dim; $i++) {
                $sum[$i] += (float) ($vec[$i] ?? 0.0);
            }
        }

        $normSq = 0.0;
        for ($i = 0; $i < $dim; $i++) {
            $sum[$i] /= $count;
            $normSq += $sum[$i] * $sum[$i];
        }

        $norm = sqrt($normSq);
        if ($norm > 1e-12) {
            for ($i = 0; $i < $dim; $i++) {
                $sum[$i] /= $norm;
            }
        }

        return $sum;
    }
}
