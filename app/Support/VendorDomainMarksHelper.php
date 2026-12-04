<?php

namespace App\Support;

use App\Livewire\SkillGapAssessmentForm;
use App\Models\AssessmentCriteria;
use App\Models\JobRole;
use App\Models\SkillGapAssessment;
use App\Models\SkillGapAssessmentCriteria;
use App\Models\User;
use App\Models\VendorEmployee;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class VendorDomainMarksHelper
{
    /**
     * Auto-detect the primary JobRole for a vendor from its assessments or employees.
     */
    public static function resolveJobRoleForVendor(int $vendorId): ?JobRole
    {
        $assessmentRoleId = SkillGapAssessment::query()
            ->selectRaw('skill_gap_assessments.job_role_id, COUNT(*) as total, MAX(skill_gap_assessments.updated_at) as latest_at')
            ->join('vendor_employees', 'vendor_employees.id', '=', 'skill_gap_assessments.vendor_employee_id')
            ->where('vendor_employees.vendor_id', $vendorId)
            ->whereNotNull('skill_gap_assessments.job_role_id')
            ->groupBy('skill_gap_assessments.job_role_id')
            ->orderByDesc('total')
            ->orderByDesc('latest_at')
            ->value('skill_gap_assessments.job_role_id');

        if ($assessmentRoleId) {
            $role = JobRole::query()->find((int) $assessmentRoleId);
            if ($role) {
                return $role;
            }
        }

        $employeeRoleId = VendorEmployee::query()
            ->selectRaw('job_role_id, COUNT(*) as total')
            ->where('vendor_id', $vendorId)
            ->whereNotNull('job_role_id')
            ->groupBy('job_role_id')
            ->orderByDesc('total')
            ->value('job_role_id');

        if ($employeeRoleId) {
            $role = JobRole::query()->find((int) $employeeRoleId);
            if ($role) {
                return $role;
            }
        }

        // Legacy assessments may have job_role_id = null; infer from attached criteria.
        $sampleAssessment = SkillGapAssessment::query()
            ->with('criteria')
            ->whereHas('vendorEmployee', fn ($q) => $q->where('vendor_id', $vendorId))
            ->has('criteria')
            ->latest('updated_at')
            ->latest('id')
            ->first();

        if ($sampleAssessment) {
            return self::inferJobRoleFromCriteria($sampleAssessment);
        }

        return null;
    }

    /**
     * Resolve the JobRole for a specific assessment, falling back to employee or vendor role.
     */
    public static function resolveJobRoleForAssessment(SkillGapAssessment $assessment, ?JobRole $fallbackRole = null): ?JobRole
    {
        if ($assessment->job_role_id) {
            $role = JobRole::query()->find($assessment->job_role_id);
            if ($role) {
                return $role;
            }
        }

        $assessment->loadMissing('vendorEmployee');

        if ($assessment->vendorEmployee?->job_role_id) {
            $role = JobRole::query()->find($assessment->vendorEmployee->job_role_id);
            if ($role) {
                return $role;
            }
        }

        $inferred = self::inferJobRoleFromCriteria($assessment);
        if ($inferred) {
            return $inferred;
        }

        if ($fallbackRole) {
            return $fallbackRole;
        }

        if ($assessment->vendorEmployee?->vendor_id) {
            return self::resolveJobRoleForVendor((int) $assessment->vendorEmployee->vendor_id);
        }

        return null;
    }

    public static function inferJobRoleFromCriteria(SkillGapAssessment $assessment): ?JobRole
    {
        $assessment->loadMissing('criteria');
        $criteriaIds = $assessment->criteria->pluck('assessment_criteria_id')->map(fn ($id) => (int) $id)->unique()->values()->all();

        if ($criteriaIds === []) {
            return null;
        }

        $bestRole = null;
        $bestScore = 0;

        foreach (JobRole::with('assessmentCriterias:id')->get() as $jobRole) {
            $roleIds = $jobRole->assessmentCriterias->pluck('id')->map(fn ($id) => (int) $id)->all();
            $overlap = count(array_intersect($criteriaIds, $roleIds));

            if ($overlap === count($criteriaIds) && count($roleIds) === count($criteriaIds)) {
                return $jobRole;
            }

            if ($overlap > $bestScore) {
                $bestScore = $overlap;
                $bestRole = $jobRole;
            }
        }

        return $bestScore > 0 ? $bestRole : null;
    }

    /**
     * @return Collection<int, AssessmentCriteria>
     */
    public static function orderedCriteriaForJobRole(JobRole $jobRole): Collection
    {
        return JobRoleCriteriaOrdering::orderedCriteria($jobRole);
    }

    /**
     * @return array{full_marks: int, pass_marks: int}
     */
    public static function domainMarksForCriterion(AssessmentCriteria $criteria, ?Collection $overridePivotMap = null): array
    {
        $source = $overridePivotMap?->get($criteria->id) ?? $criteria;
        $full = max(0, (int) ($source->pivot->domain_max_marks ?? 0));
        $pass = max(0, (int) ($source->pivot->domain_pass_marks ?? 0));
        $pass = min($pass, $full);

        return [
            'full_marks' => $full,
            'pass_marks' => $pass,
        ];
    }

    public static function latestAssessmentForEmployee(int $vendorEmployeeId): ?SkillGapAssessment
    {
        return SkillGapAssessment::query()
            ->where('vendor_employee_id', $vendorEmployeeId)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Return the Job Role only if the employee has a completed (submitted) assessment.
     */
    public static function completedJobRoleForEmployee(VendorEmployee $employee): ?JobRole
    {
        $completedAssessment = SkillGapAssessment::query()
            ->where('vendor_employee_id', $employee->id)
            ->where('status', SkillGapAssessment::STATUS_SUBMITTED)
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->first();

        if (! $completedAssessment) {
            return null;
        }

        return self::resolveJobRoleForAssessment($completedAssessment);
    }

    /**
     * Persist per-criterion domain marks and recompute category/overall totals.
     *
     * @param  array<int, float|null>  $enteredByCriteriaId  Map of assessment_criteria_id => float|null (null = blank cell in upload)
     * @return array{previous_marks: string, new_marks: string, evaluation: string, changed: bool}
     */
    public static function recomputeAndPersistDomainMarks(
        SkillGapAssessment $assessment,
        JobRole $jobRole,
        array $enteredByCriteriaId,
        ?User $actor = null,
    ): array {
        $assessment->loadMissing(['criteria', 'assessor', 'vendorEmployee']);
        $orderedCriteria = self::orderedCriteriaForJobRole($jobRole);

        $previousMarks = $assessment->competency_marks !== null
            ? self::formatNumeric((float) $assessment->competency_marks)
            : '';

        $before = $assessment->only(SkillGapAssessmentChangeLogger::TRACKED_FIELDS);

        $existingCriteriaById = $assessment->criteria->keyBy('assessment_criteria_id');
        $existingCategoryMap = is_array($assessment->domain_marks_by_category)
            ? $assessment->domain_marks_by_category
            : [];

        $newSecuredByCriteriaId = [];
        $changedCriteria = false;

        foreach ($orderedCriteria as $criteria) {
            $criteriaId = (int) $criteria->id;
            $existingRow = $existingCriteriaById->get($criteriaId);
            $existingDomain = $existingRow?->domain_marks_secured !== null
                ? round((float) $existingRow->domain_marks_secured, 2)
                : null;

            $entered = $enteredByCriteriaId[$criteriaId] ?? null;

            if ($entered !== null) {
                $marks = self::domainMarksForCriterion($criteria);
                $clamped = $marks['full_marks'] > 0
                    ? max(0.0, min((float) $marks['full_marks'], round((float) $entered, 2)))
                    : max(0.0, round((float) $entered, 2));

                $newSecuredByCriteriaId[$criteriaId] = $clamped;

                if ($existingDomain === null || abs($existingDomain - $clamped) > 0.001) {
                    $changedCriteria = true;
                }
            } else {
                $newSecuredByCriteriaId[$criteriaId] = $existingDomain;
            }
        }

        // Group ordered criteria by category name to build domain_marks_by_category.
        $groupedByCategory = [];
        foreach ($orderedCriteria as $criteria) {
            $categoryName = $criteria->specificSkill?->skillCategory?->name ?? 'Uncategorized';
            $groupedByCategory[$categoryName][] = $criteria;
        }

        $domainByCategory = [];
        $totalDomainFull = 0;
        $totalDomainObtained = 0.0;
        $hasAnyCategorySecured = false;

        foreach ($groupedByCategory as $categoryName => $criteriaList) {
            $catFull = 0;
            $catPass = 0;
            $catSecuredSum = 0.0;
            $catHasSecured = false;

            foreach ($criteriaList as $criteria) {
                $marks = self::domainMarksForCriterion($criteria);
                $catFull += $marks['full_marks'];
                $catPass += $marks['pass_marks'];

                $val = $newSecuredByCriteriaId[(int) $criteria->id] ?? null;
                if ($val !== null) {
                    $catSecuredSum += $val;
                    $catHasSecured = true;
                }
            }

            $catPass = min($catPass, $catFull);

            $secured = null;
            if ($catHasSecured) {
                $secured = round(max(0.0, min((float) $catFull, $catSecuredSum)), 2);
                $hasAnyCategorySecured = true;
            } else {
                $legacyEntry = $existingCategoryMap[$categoryName] ?? null;
                if (is_array($legacyEntry) && isset($legacyEntry['secured']) && is_numeric($legacyEntry['secured']) && $catFull > 0) {
                    $secured = round(max(0.0, min((float) $catFull, (float) $legacyEntry['secured'])), 2);
                    $hasAnyCategorySecured = true;
                }
            }

            $domainByCategory[$categoryName] = [
                'full_marks' => $catFull,
                'pass_marks' => $catPass,
                'secured' => $secured,
            ];

            $totalDomainFull += $catFull;
            if ($secured !== null) {
                $totalDomainObtained += $secured;
            }
        }

        $newCompetencyMarks = $hasAnyCategorySecured
            ? round($totalDomainObtained, 2)
            : $assessment->competency_marks;

        // Calculate Operational Competency totals from saved/role criteria.
        $opFull = 0;
        $opObtained = 0;
        foreach ($orderedCriteria as $criteria) {
            $maxMarks = (int) ($criteria->pivot->max_marks ?? $criteria->max_marks ?? 5);
            $opFull += $maxMarks;
            $savedRow = $existingCriteriaById->get($criteria->id);
            $opObtained += (int) ($savedRow?->marks_secured ?? 0);
        }

        $overallFull = $opFull + ($totalDomainFull > 0 ? $totalDomainFull : 100);
        $overallObtained = $opObtained + ($hasAnyCategorySecured ? $totalDomainObtained : (float) ($assessment->competency_marks ?? 0));

        $evaluation = ($overallFull > 0 && $overallObtained > 0)
            ? SkillGapAssessmentForm::competencyRatingForScoreOutOf200(($overallObtained / $overallFull) * 200)
            : 'NA';

        $newMarksStr = $newCompetencyMarks !== null ? self::formatNumeric((float) $newCompetencyMarks) : '';

        $existingCategoryEncoded = json_encode($existingCategoryMap);
        $newCategoryEncoded = json_encode($domainByCategory);

        if (
            ! $changedCriteria
            && $existingCategoryEncoded === $newCategoryEncoded
            && $previousMarks === $newMarksStr
            && (string) $assessment->competency_evaluation === $evaluation
        ) {
            return [
                'previous_marks' => $previousMarks,
                'new_marks' => $newMarksStr,
                'evaluation' => $evaluation,
                'changed' => false,
            ];
        }

        DB::transaction(function () use (
            $assessment,
            $jobRole,
            $orderedCriteria,
            $existingCriteriaById,
            $newSecuredByCriteriaId,
            $domainByCategory,
            $newCompetencyMarks,
            $evaluation,
            $before,
            $actor,
        ): void {
            foreach ($orderedCriteria as $criteria) {
                $criteriaId = (int) $criteria->id;
                $secured = $newSecuredByCriteriaId[$criteriaId] ?? null;
                $existingRow = $existingCriteriaById->get($criteriaId);

                if ($existingRow) {
                    if ($secured !== null) {
                        $existingRow->update([
                            'domain_marks_secured' => $secured,
                        ]);
                    }
                } elseif ($secured !== null) {
                    SkillGapAssessmentCriteria::create([
                        'skill_gap_assessment_id' => $assessment->id,
                        'assessment_criteria_id' => $criteriaId,
                        'marks_secured' => 0,
                        'domain_marks_secured' => $secured,
                    ]);
                }
            }

            $updatePayload = [
                'domain_marks_by_category' => $domainByCategory ?: null,
                'competency_marks' => $newCompetencyMarks,
                'competency_evaluation' => $evaluation,
            ];

            if (! $assessment->job_role_id) {
                $updatePayload['job_role_id'] = $jobRole->id;
            }

            $currentOverall = trim((string) ($assessment->overall_competency ?? ''));
            if ($currentOverall === '' || in_array($currentOverall, SkillGapAssessmentForm::performanceLevelHierarchy(), true)) {
                $updatePayload['overall_competency'] = $evaluation;
            }

            $assessment->update($updatePayload);
            $assessment->refresh();

            $after = $assessment->only(SkillGapAssessmentChangeLogger::TRACKED_FIELDS);
            SkillGapAssessmentChangeLogger::logSave(
                $assessment,
                $actor,
                $before,
                $after,
                $assessment->isSubmitted()
            );
        });

        return [
            'previous_marks' => $previousMarks,
            'new_marks' => $newMarksStr,
            'evaluation' => $evaluation,
            'changed' => true,
        ];
    }

    public static function normalizeText(string $value): string
    {
        $value = str_replace(["\xc2\xa0", "\xe2\x80\xaf"], ' ', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return mb_strtolower(trim($value));
    }

    public static function formatNumeric(float $value): string
    {
        $formatted = rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');

        return $formatted === '' || $formatted === '-0' ? '0' : $formatted;
    }
}
