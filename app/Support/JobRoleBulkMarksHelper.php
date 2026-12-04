<?php

namespace App\Support;

use App\Models\AssessmentCriteria;
use App\Models\JobRole;
use App\Models\SkillGapAssessment;
use App\Models\VendorEmployee;
use Illuminate\Support\Collection;

class JobRoleBulkMarksHelper
{
    /**
     * Resolve all JobRoles (with at least 1 criterion) linked to a vendor, or all JobRoles when vendorId is null.
     *
     * @return Collection<int, JobRole>
     */
    public static function resolveJobRolesForVendor(?int $vendorId = null): Collection
    {
        if ($vendorId === null) {
            return JobRole::query()
                ->has('assessmentCriterias')
                ->orderBy('name')
                ->orderBy('id')
                ->get();
        }

        $employeeRoleIds = VendorEmployee::query()
            ->where('vendor_id', $vendorId)
            ->whereNotNull('job_role_id')
            ->distinct()
            ->pluck('job_role_id')
            ->map(fn ($id) => (int) $id);

        $assessmentRoleIds = SkillGapAssessment::query()
            ->join('vendor_employees', 'vendor_employees.id', '=', 'skill_gap_assessments.vendor_employee_id')
            ->where('vendor_employees.vendor_id', $vendorId)
            ->whereNotNull('skill_gap_assessments.job_role_id')
            ->distinct()
            ->pluck('skill_gap_assessments.job_role_id')
            ->map(fn ($id) => (int) $id);

        $roleIds = $employeeRoleIds->merge($assessmentRoleIds)->unique()->values()->all();

        if ($roleIds === []) {
            return collect();
        }

        return JobRole::query()
            ->whereIn('id', $roleIds)
            ->has('assessmentCriterias')
            ->orderBy('name')
            ->orderBy('id')
            ->get();
    }

    /**
     * Build a valid, unique <=31-character Excel worksheet title for a JobRole.
     *
     * @param  array<string, true>  $usedTitles
     */
    public static function uniqueSheetTitle(string $name, int $jobRoleId, array &$usedTitles): string
    {
        $clean = str_replace(['\\', '/', '?', '*', '[', ']', ':'], ' ', $name);
        $clean = preg_replace('/\s+/u', ' ', $clean) ?? $clean;
        $clean = trim($clean, " \t\n\r\0\x0B'");

        if ($clean === '') {
            $clean = 'Job Role ' . $jobRoleId;
        }

        $candidate = mb_substr($clean, 0, 31);
        $candidateKey = mb_strtolower($candidate);

        if (! isset($usedTitles[$candidateKey])) {
            $usedTitles[$candidateKey] = true;

            return $candidate;
        }

        $suffix = ' (' . $jobRoleId . ')';
        $maxBase = max(1, 31 - mb_strlen($suffix));
        $candidate = rtrim(mb_substr($clean, 0, $maxBase)) . $suffix;
        $candidateKey = mb_strtolower($candidate);

        $counter = 2;
        while (isset($usedTitles[$candidateKey])) {
            $extra = ' ' . $counter;
            $maxBase = max(1, 31 - mb_strlen($extra));
            $candidate = rtrim(mb_substr($clean, 0, $maxBase)) . $extra;
            $candidateKey = mb_strtolower($candidate);
            $counter++;
        }

        $usedTitles[$candidateKey] = true;

        return $candidate;
    }

    /**
     * @param  Collection<int, AssessmentCriteria>  $orderedCriteria
     * @return array<int, int>
     */
    public static function skillFrequencyMap(Collection $orderedCriteria): array
    {
        $counts = [];

        foreach ($orderedCriteria as $criteria) {
            $skillId = (int) ($criteria->specific_skill_id ?? 0);
            $counts[$skillId] = ($counts[$skillId] ?? 0) + 1;
        }

        return $counts;
    }

    /**
     * @param  array<int, int>  $skillCounts
     */
    public static function rowLabelForCriterion(AssessmentCriteria $criteria, array $skillCounts): string
    {
        $skillId = (int) ($criteria->specific_skill_id ?? 0);
        $skillName = trim((string) ($criteria->specificSkill?->name ?? ''));
        $description = trim((string) ($criteria->description ?? ''));

        if ($skillName === '') {
            return $description !== '' ? $description : ('Criteria #' . $criteria->id);
        }

        if (($skillCounts[$skillId] ?? 0) > 1 && $description !== '') {
            return "{$skillName} — {$description}";
        }

        return $skillName;
    }
}
