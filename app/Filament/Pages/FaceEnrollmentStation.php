<?php

namespace App\Filament\Pages;

use App\Models\FaceEmbedding;
use App\Models\FaceProfile;
use App\Models\Student;
use App\Models\WardenApproval;
use App\Services\SmartAttendance\AuditChainService;
use App\Services\SmartAttendance\BiometricCryptoService;
use App\Services\SmartAttendance\FaceAuthGatewayService;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class FaceEnrollmentStation extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCamera;

    protected static string|\UnitEnum|null $navigationGroup = 'Smart Attendance & Security';

    protected static ?string $navigationLabel = 'Face Enrollment Station';

    protected static ?string $title = 'Student Face Enrollment & DPDP Consent (SCR-05)';

    protected static ?int $navigationSort = 10;

    public ?int $selectedStudentId = null;

    public bool $isUpdatingProfile = false;

    public string $enrollmentReason = 'INITIAL';

    // DPDP Act 2023 Explicit Unbundled Consent & <18 Guardian Gate
    public bool $consentBiometric = false;

    public bool $consentGps = false;

    public bool $consentParentAlerts = false;

    public ?int $guardianUserId = null;

    public bool $guardianVerifiedConfirmed = false;

    // Non-Biometric Alternative (6-digit PIN)
    public string $nonBiometricPin = '';

    public string $nonBiometricPinConfirm = '';

    // 5-Angle Guided Capture Slots
    public string $activeCaptureSlot = 'FRONTAL';

    public array $capturedPoses = [
        'FRONTAL' => null,
        'LEFT_15' => null,
        'RIGHT_15' => null,
        'PITCH_10' => null,
        'VARIANT_GLASSES' => null,
    ];

    // Real-time per-pose quality status & guidance
    public array $poseQualityStatus = [
        'FRONTAL' => null,
        'LEFT_15' => null,
        'RIGHT_15' => null,
        'PITCH_10' => null,
        'VARIANT_GLASSES' => null,
    ];

    public ?string $statusMessage = null;

    public string $statusLevel = 'info';

    public ?array $duplicateWarning = null;

    public bool $twinDisambiguationFlagged = false;

    public static function canAccess(): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }

        return $user->hasRole([
            'Super Admin',
            'Admin',
            'super_admin',
            'Director',
            'director',
            'hostel_warden',
            'assistant_warden',
            'attendance_admin',
        ]);
    }

    public function getView(): string
    {
        return 'filament.pages.face-enrollment-station';
    }

    public function mount(): void
    {
        $studentId = request()->query('student_id');
        if ($studentId) {
            $this->loadStudentData((int) $studentId);
        }
    }

    public function updatedSelectedStudentId($value): void
    {
        $this->loadStudentData($value ? (int) $value : null);
    }

    public function loadStudentData(?int $studentId): void
    {
        $this->statusMessage = null;
        $this->statusLevel = 'info';
        $this->duplicateWarning = null;
        $this->twinDisambiguationFlagged = false;
        $this->isUpdatingProfile = false;
        $this->capturedPoses = [
            'FRONTAL' => null,
            'LEFT_15' => null,
            'RIGHT_15' => null,
            'PITCH_10' => null,
            'VARIANT_GLASSES' => null,
        ];
        $this->poseQualityStatus = [
            'FRONTAL' => null,
            'LEFT_15' => null,
            'RIGHT_15' => null,
            'PITCH_10' => null,
            'VARIANT_GLASSES' => null,
        ];

        if ($studentId) {
            $this->selectedStudentId = $studentId;
            $student = $this->selectedStudent;
            if ($student && $student->activeFaceProfile) {
                $this->consentBiometric = true;
                $this->consentGps = true;
                $this->consentParentAlerts = true;
                $this->enrollmentReason = 'APPEARANCE_CHANGE';
            } else {
                $this->consentBiometric = false;
                $this->consentGps = false;
                $this->consentParentAlerts = false;
                $this->enrollmentReason = 'INITIAL';
            }
        } else {
            $this->selectedStudentId = null;
        }
    }

    public function startReEnrollment(): void
    {
        $this->isUpdatingProfile = true;
        $this->enrollmentReason = 'APPEARANCE_CHANGE';
        $this->capturedPoses = [
            'FRONTAL' => null,
            'LEFT_15' => null,
            'RIGHT_15' => null,
            'PITCH_10' => null,
            'VARIANT_GLASSES' => null,
        ];
        $this->poseQualityStatus = [
            'FRONTAL' => null,
            'LEFT_15' => null,
            'RIGHT_15' => null,
            'PITCH_10' => null,
            'VARIANT_GLASSES' => null,
        ];
        $this->statusMessage = null;
    }

    public function cancelReEnrollment(): void
    {
        $this->isUpdatingProfile = false;
        $this->capturedPoses = [
            'FRONTAL' => null,
            'LEFT_15' => null,
            'RIGHT_15' => null,
            'PITCH_10' => null,
            'VARIANT_GLASSES' => null,
        ];
        $this->poseQualityStatus = [
            'FRONTAL' => null,
            'LEFT_15' => null,
            'RIGHT_15' => null,
            'PITCH_10' => null,
            'VARIANT_GLASSES' => null,
        ];
    }

    public function getStudentsProperty()
    {
        return Student::query()
            ->with(['user', 'activeAllocation.bed.room.floor.building'])
            ->orderBy('roll_no')
            ->limit(500)
            ->get();
    }

    public function getSelectedStudentProperty(): ?Student
    {
        if (! $this->selectedStudentId) {
            return null;
        }

        return Student::with([
            'user',
            'activeAllocation.bed.room.floor.building',
            'activeFaceProfile.embeddings',
            'activeFaceProfile.approvedByWarden',
            'parents',
        ])->find($this->selectedStudentId);
    }

    public function getIsStudentMinorProperty(): bool
    {
        $student = $this->selectedStudent;
        if (! $student) {
            return false;
        }

        if ($student->is_minor) {
            return true;
        }

        if ($student->date_of_birth) {
            return Carbon::parse($student->date_of_birth)->age < 18;
        }

        return false;
    }

    public function getVerifiedGuardiansProperty()
    {
        $student = $this->selectedStudent;
        if (! $student) {
            return collect();
        }

        return $student->parents()->wherePivot('is_verified', true)->get();
    }

    public function storePoseFrame(string $poseKey, string $base64Frame): void
    {
        if (! array_key_exists($poseKey, $this->capturedPoses)) {
            return;
        }

        $this->capturedPoses[$poseKey] = $base64Frame;

        // Perform instant quality gate check for this angle so the user sees immediate feedback
        if (class_exists(FaceAuthGatewayService::class)) {
            try {
                $gateway = app(FaceAuthGatewayService::class);
                $studentId = $this->selectedStudentId ?? 1;
                $resp = $gateway->enrollValidateAndExtract(
                    (int) $studentId,
                    $poseKey,
                    $base64Frame,
                    false // Don't check 1:N duplicates during single pose capture
                );

                if ($resp['passed'] ?? false) {
                    $score = round(($resp['quality']['score'] ?? 0.9) * 100);
                    $yaw = round($resp['quality']['yaw'] ?? 0, 1);
                    $pitch = round($resp['quality']['pitch'] ?? 0, 1);
                    $this->poseQualityStatus[$poseKey] = [
                        'passed' => true,
                        'score' => $score,
                        'message' => "Quality OK ({$score}%) • Angle: yaw {$yaw}°, pitch {$pitch}°",
                        'guidance' => null,
                    ];

                    Notification::make()
                        ->title("Pose Captured: {$poseKey}")
                        ->success()
                        ->body("Quality verified ({$score}%). Frame accepted.")
                        ->duration(4000)
                        ->send();

                    $slots = ['FRONTAL', 'LEFT_15', 'RIGHT_15', 'PITCH_10', 'VARIANT_GLASSES'];
                    foreach ($slots as $nextSlot) {
                        if (empty($this->capturedPoses[$nextSlot]) || ($this->poseQualityStatus[$nextSlot]['passed'] ?? false) !== true) {
                            $this->activeCaptureSlot = $nextSlot;
                            break;
                        }
                    }
                } else {
                    $rawMsg = (string) ($resp['message'] ?? $resp['reason'] ?? 'Quality gate check failed.');
                    // Clean up message for cleaner display
                    $cleanMsg = preg_replace('/^Enrollment quality failed \([^)]+\)\.?\s*/i', '', $rawMsg);
                    if (empty($cleanMsg)) {
                        $cleanMsg = $rawMsg;
                    }

                    $this->poseQualityStatus[$poseKey] = [
                        'passed' => false,
                        'score' => null,
                        'message' => $cleanMsg,
                        'guidance' => $rawMsg,
                    ];

                    Notification::make()
                        ->title("Quality Check: {$poseKey}")
                        ->warning()
                        ->body($rawMsg)
                        ->duration(7000)
                        ->send();
                }
            } catch (\Throwable $e) {
                $this->poseQualityStatus[$poseKey] = [
                    'passed' => false,
                    'score' => null,
                    'message' => 'Quality check error: ' . $e->getMessage(),
                    'guidance' => null,
                ];
            }
        }
    }

    public function setActiveCaptureSlot(string $slot): void
    {
        if (array_key_exists($slot, $this->capturedPoses)) {
            $this->activeCaptureSlot = $slot;
        }
    }

    public function clearPoseFrame(string $poseKey): void
    {
        if (array_key_exists($poseKey, $this->capturedPoses)) {
            $this->capturedPoses[$poseKey] = null;
            $this->poseQualityStatus[$poseKey] = null;
        }
    }

    public function saveNonBiometricOptOut(): void
    {
        $student = $this->selectedStudent;
        if (! $student) {
            $this->statusMessage = 'Select a student first.';
            $this->statusLevel = 'danger';

            return;
        }

        $this->validate([
            'nonBiometricPin' => ['required', 'digits:6'],
            'nonBiometricPinConfirm' => ['required', 'same:nonBiometricPin'],
        ]);

        if ($this->isStudentMinor && (! $this->guardianUserId || ! $this->guardianVerifiedConfirmed)) {
            $this->statusMessage = 'DPDP Section 9: Verifiable Guardian Consent is required for students under 18.';
            $this->statusLevel = 'danger';

            return;
        }

        DB::transaction(function () use ($student): void {
            $student->update([
                'biometric_consent_status' => 'OPT_OUT_PIN',
                'non_biometric_pin_hash' => Hash::make($this->nonBiometricPin),
            ]);

            if (class_exists(AuditChainService::class)) {
                app(AuditChainService::class)->record(
                    action: 'NON_BIOMETRIC_PIN_ENROLLED',
                    entityType: 'students',
                    entityId: $student->id,
                    oldValues: ['biometric_consent_status' => $student->getOriginal('biometric_consent_status')],
                    newValues: ['biometric_consent_status' => 'OPT_OUT_PIN'],
                    actorUserId: auth()->id(),
                    actorRole: auth()->user()?->roles?->first()?->name ?? 'hostel_warden',
                    ipAddress: request()?->ip(),
                );
            }
        });

        $this->nonBiometricPin = '';
        $this->nonBiometricPinConfirm = '';
        $this->statusMessage = "Non-Biometric 6-digit PIN configured for {$student->roll_no}. Student can use RFID/Roll No + PIN at Warden Desk with zero penalty.";
        $this->statusLevel = 'success';
    }

    public function submitEnrollment(): void
    {
        $student = $this->selectedStudent;
        if (! $student) {
            $this->statusMessage = 'Please select a student before enrolling.';
            $this->statusLevel = 'danger';

            return;
        }

        $isUpdate = $student->activeFaceProfile !== null;

        if (! $this->consentBiometric) {
            $this->statusMessage = 'Explicit unbundled biometric consent checkbox is required, or choose the Non-Biometric PIN option.';
            $this->statusLevel = 'danger';

            return;
        }

        if ($this->isStudentMinor) {
            if ($this->verifiedGuardians->isEmpty()) {
                $this->statusMessage = 'DPDP Section 9 Block: Student is <18 and has no verified parent/guardian linked. Verify a guardian first or use Non-Biometric PIN fallback.';
                $this->statusLevel = 'danger';

                return;
            }

            if (! $this->guardianUserId || ! $this->guardianVerifiedConfirmed) {
                $this->statusMessage = 'Select the verified guardian and confirm verifiable parental consent before submitting.';
                $this->statusLevel = 'danger';

                return;
            }
        }

        $missing = collect($this->capturedPoses)->filter(fn ($v) => empty($v))->keys()->all();
        if (! empty($missing)) {
            $this->statusMessage = 'Capture all 5 required angles before submitting. Missing: ' . implode(', ', $missing);
            $this->statusLevel = 'warning';

            return;
        }

        $failedPoses = collect($this->poseQualityStatus)
            ->filter(fn ($s) => $s !== null && ! ($s['passed'] ?? false))
            ->keys()
            ->all();

        if (! empty($failedPoses)) {
            $first = $failedPoses[0];
            $failMsg = $this->poseQualityStatus[$first]['message'] ?? 'Failed quality check';
            $this->statusMessage = "Cannot submit: Pose {$first} failed quality checks ({$failMsg}). Please retake this angle.";
            $this->statusLevel = 'danger';

            Notification::make()
                ->title("Retake Required: {$first}")
                ->danger()
                ->body($failMsg)
                ->send();

            return;
        }

        $this->duplicateWarning = null;
        $this->twinDisambiguationFlagged = false;

        $extractedEmbeddings = [];
        $duplicateDetected = false;
        $twinCollision = false;
        $duplicateDetails = null;

        if (class_exists(FaceAuthGatewayService::class)) {
            try {
                $gateway = app(FaceAuthGatewayService::class);
                if (method_exists($gateway, 'enrollValidateAndExtract')) {
                    foreach ($this->capturedPoses as $poseType => $b64) {
                        $resp = $gateway->enrollValidateAndExtract(
                            $student->id,
                            $poseType,
                            $b64,
                            $poseType === 'FRONTAL'
                        );

                        if (! ($resp['passed'] ?? false)) {
                            $this->statusMessage = "Quality gate failed for {$poseType}: " . ($resp['reason'] ?? $resp['message'] ?? 'Retry capture');
                            $this->statusLevel = 'danger';

                            return;
                        }

                        if (! empty($resp['duplicate_candidates'])) {
                            foreach ($resp['duplicate_candidates'] as $cand) {
                                $sim = (float) ($cand['similarity'] ?? 0);
                                if ($sim >= 0.58) {
                                    $duplicateDetected = true;
                                    $duplicateDetails = $cand;
                                } elseif ($sim >= 0.42) {
                                    $twinCollision = true;
                                }
                            }
                        }

                        $extractedEmbeddings[$poseType] = $resp;
                    }
                }
            } catch (\Throwable $e) {
                $this->statusMessage = 'AI Enrollment Gateway unreachable: ' . $e->getMessage() . '. Cannot extract 128-D SFace templates offline.';
                $this->statusLevel = 'danger';

                return;
            }
        }

        $upsertPoints = [];
        $nextVersion = ((int) FaceProfile::where('student_id', $student->id)->max('version')) + 1;

        DB::transaction(function () use ($student, $duplicateDetected, $twinCollision, $extractedEmbeddings, &$upsertPoints, $nextVersion): void {
            $consentedByUserId = $this->isStudentMinor ? (int) $this->guardianUserId : (int) ($student->user_id ?? auth()->id());
            $consentVersion = config('smart_attendance.consent_version', 'v1.2-2026');

            $photoPath = null;
            foreach ($this->capturedPoses as $poseKey => $rawPose) {
                if (! empty($rawPose)) {
                    try {
                        $raw = $rawPose;
                        if (str_contains($raw, ',')) {
                            $raw = explode(',', $raw)[1];
                        }
                        $bin = base64_decode($raw);
                        if ($bin) {
                            $pKeyLower = strtolower($poseKey);
                            $savedPath = "biometrics/student_{$student->id}_v{$nextVersion}_{$pKeyLower}.jpg";
                            \Illuminate\Support\Facades\Storage::disk('public')->put($savedPath, $bin);
                            if ($poseKey === 'FRONTAL') {
                                $photoPath = $savedPath;
                            }
                        }
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::warning("Saving biometric photo for {$poseKey} failed: " . $e->getMessage());
                    }
                }
            }

            $status = $duplicateDetected ? 'flagged_duplicate' : 'pending_approval';

            $profile = FaceProfile::create([
                'student_id' => $student->id,
                'version' => $nextVersion,
                'model_name' => 'opencv_sface_2021dec',
                'status' => $status,
                'enrollment_reason' => $this->enrollmentReason,
                'twin_disambiguation_required' => $twinCollision,
                'reference_photo_encrypted_path' => $photoPath,
                'consent_version' => $consentVersion,
                'consented_at' => now(),
                'consented_by_user_id' => $consentedByUserId,
                'approved_by_warden_id' => $duplicateDetected ? null : auth()->id(),
                'approved_at' => $duplicateDetected ? null : now(),
            ]);

            if (! empty($extractedEmbeddings) && class_exists(BiometricCryptoService::class)) {
                $crypto = app(BiometricCryptoService::class);
                foreach ($extractedEmbeddings as $poseType => $resp) {
                    if (! empty($resp['embedding_b64'])) {
                        $rawBytes = base64_decode($resp['embedding_b64']);
                        $vector = array_values(unpack('f*', $rawBytes));
                        $pointId = (string) Str::uuid();

                        $upsertPoints[] = [
                            'point_id' => $pointId,
                            'pose_type' => $poseType,
                            'vector' => $vector,
                        ];

                        $encrypted = $crypto->encrypt(
                            $rawBytes,
                            $student->id,
                            $nextVersion
                        );
                        FaceEmbedding::create([
                            'face_profile_id' => $profile->id,
                            'student_id' => $student->id,
                            'qdrant_point_id' => $pointId,
                            'pose_type' => $poseType,
                            'is_centroid' => false,
                            'embedding_encrypted' => $encrypted['ciphertext'] ?? $encrypted,
                            'kms_key_id' => $encrypted['kms_key_id'] ?? 'openbao-kek-2026-q3',
                            'quality_score' => $resp['quality']['score'] ?? 0.9000,
                            'blur_laplacian' => $resp['quality']['laplacian'] ?? 150.0,
                            'yaw_deg' => $resp['quality']['yaw'] ?? 0.0,
                            'pitch_deg' => $resp['quality']['pitch'] ?? 0.0,
                        ]);
                    }
                }
            }

            if (! $duplicateDetected) {
                FaceProfile::where('student_id', $student->id)
                    ->where('id', '!=', $profile->id)
                    ->where('status', 'active')
                    ->update(['status' => 'archived']);

                $profile->update(['status' => 'active']);

                WardenApproval::create([
                    'approver_user_id' => auth()->id(),
                    'approval_type' => 'FACE_REENROLLMENT',
                    'auth_method' => 'FILAMENT_MFA',
                    'decision' => 'APPROVED',
                    'reason_code' => $this->enrollmentReason,
                    'remarks' => "In-person 5-angle enrollment v{$nextVersion} completed.",
                    'approved_at' => now(),
                ]);
            }

            $student->update([
                'biometric_consent_status' => 'GRANTED',
            ]);

            if (class_exists(AuditChainService::class)) {
                app(AuditChainService::class)->record(
                    action: $duplicateDetected ? 'FACE_ENROLLMENT_FLAGGED_DUPLICATE' : 'FACE_ENROLLMENT_ACTIVATED',
                    entityType: 'face_profiles',
                    entityId: $profile->id,
                    oldValues: null,
                    newValues: ['student_id' => $student->id, 'version' => $nextVersion, 'status' => $profile->status],
                    actorUserId: auth()->id(),
                    actorRole: auth()->user()?->roles?->first()?->name ?? 'hostel_warden',
                    ipAddress: request()?->ip(),
                );
            }
        });

        if (! $duplicateDetected && ! empty($upsertPoints) && class_exists(FaceAuthGatewayService::class)) {
            try {
                $buildingId = $student->activeAllocation?->bed?->room?->floor?->building_id;
                app(FaceAuthGatewayService::class)->upsertVectors(
                    (int) $student->id,
                    $buildingId !== null ? (int) $buildingId : null,
                    $upsertPoints
                );
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('FAISS vector sync failed: ' . $e->getMessage());
            }
        }

        if ($duplicateDetected) {
            $this->duplicateWarning = $duplicateDetails ?? ['message' => 'Similarity >= 0.58 against an existing active student'];
            $this->statusMessage = '1:N DUPLICATE IDENTITY WARNING: Profile locked in flagged_duplicate state for Chief Warden investigation.';
            $this->statusLevel = 'danger';

            Notification::make()
                ->title('1:N Duplicate Warning')
                ->danger()
                ->icon('heroicon-o-shield-exclamation')
                ->body($this->statusMessage)
                ->send();
        } elseif ($twinCollision) {
            $this->twinDisambiguationFlagged = true;
            $this->statusMessage = 'Enrollment activated with Twin/Sibling Disambiguation Guard (4-digit PIN required alongside face scan).';
            $this->statusLevel = 'warning';

            Notification::make()
                ->title('Twin Guard Enabled')
                ->warning()
                ->icon('heroicon-o-exclamation-triangle')
                ->body($this->statusMessage)
                ->send();
        } else {
            $this->isUpdatingProfile = false;
            $this->capturedPoses = [
                'FRONTAL' => null,
                'LEFT_15' => null,
                'RIGHT_15' => null,
                'PITCH_10' => null,
                'VARIANT_GLASSES' => null,
            ];
            $this->poseQualityStatus = [
                'FRONTAL' => null,
                'LEFT_15' => null,
                'RIGHT_15' => null,
                'PITCH_10' => null,
                'VARIANT_GLASSES' => null,
            ];

            $actionWord = $isUpdate ? "updated to v{$nextVersion}" : 'completed and activated';
            $this->statusMessage = "5-angle face enrollment {$actionWord} for {$student->roll_no}.";
            $this->statusLevel = 'success';

            Notification::make()
                ->title($isUpdate ? 'Face Profile Updated' : 'Face Enrollment Activated')
                ->success()
                ->icon('heroicon-o-check-badge')
                ->duration(12000)
                ->body("5-angle face enrollment {$actionWord} for {$student->roll_no}.")
                ->actions([
                    Action::make('view_profile')
                        ->button()
                        ->label('View Face Profiles')
                        ->url(route('filament.admin.resources.face-profiles.index')),
                ])
                ->send();
        }
    }
}
