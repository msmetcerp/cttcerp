<?php

namespace App\Imports;

use App\Livewire\SkillGapAssessmentForm;
use App\Models\AssessmentCriteria;
use App\Models\JobRole;
use App\Models\SkillGapAssessment;
use App\Support\JobRoleBulkMarksHelper;
use App\Support\JobRoleCriteriaOrdering;
use App\Support\VendorDomainMarksHelper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class JobRoleMarksImport
{
    public int $updated = 0;

    public int $unchanged = 0;

    public int $skipped = 0;

    public int $criteriaUpdated = 0;

    public int $assessmentsSynced = 0;

    /** @var list<string> */
    public array $errors = [];

    /** @var list<string> */
    public array $updatedRoleNames = [];

    public function __construct(
        protected ?int $vendorId = null,
        protected bool $syncExistingAssessments = true,
    ) {}

    public function import(string $filePath): void
    {
        $spreadsheet = IOFactory::load($filePath);

        $allRoles = JobRole::query()->get();
        $rolesByNormName = [];

        foreach ($allRoles as $role) {
            $rolesByNormName[VendorDomainMarksHelper::normalizeText((string) $role->name)] = $role;
        }

        foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
            $sheetTitle = $worksheet->getTitle();
            $rows = $worksheet->toArray(null, true, true, false);

            if ($this->isSheetEmpty($rows)) {
                continue;
            }

            if (count($rows) < 3) {
                $this->errors[] = "Sheet \"{$sheetTitle}\": expected 2 header rows and at least 1 skill row.";
                $this->skipped++;

                continue;
            }

            $jobRoleHeader = trim((string) ($rows[0][0] ?? ''));
            $jobRole = $this->resolveJobRole($jobRoleHeader, $sheetTitle, $allRoles, $rolesByNormName);

            if (! $jobRole) {
                $label = $jobRoleHeader !== '' ? $jobRoleHeader : $sheetTitle;
                $this->errors[] = "Sheet \"{$sheetTitle}\": Job Role \"{$label}\" not found.";
                $this->skipped++;

                continue;
            }

            $orderedCriteria = JobRoleCriteriaOrdering::orderedCriteria($jobRole)->values();

            if ($orderedCriteria->isEmpty()) {
                $this->errors[] = "Sheet \"{$sheetTitle}\": Job Role \"{$jobRole->name}\" has no assessment criteria attached.";
                $this->skipped++;

                continue;
            }

            $fieldColumns = $this->resolveFieldColumns($rows[0] ?? [], $rows[1] ?? []);

            if ($fieldColumns === []) {
                $this->errors[] = "Sheet \"{$sheetTitle}\": could not find Operational Competency or Domain Knowledge Full/Pass mark columns.";
                $this->skipped++;

                continue;
            }

            $lookup = $this->buildCriteriaLookup($orderedCriteria);
            $criteriaUpdates = [];
            $seenCriteriaIds = [];
            $sheetError = null;

            foreach ($rows as $rowIndex => $row) {
                if ($rowIndex < 2) {
                    continue;
                }

                $line = $rowIndex + 1;

                if ($this->isRowEmpty($row)) {
                    continue;
                }

                $skillLabel = trim((string) ($row[0] ?? ''));
                $normLabel = VendorDomainMarksHelper::normalizeText($skillLabel);
                $dataPosition = $rowIndex - 2;

                /** @var AssessmentCriteria|null $criteria */
                $criteria = $lookup['description'][$normLabel]
                    ?? $lookup['combined'][$normLabel]
                    ?? $lookup['skill'][$normLabel]
                    ?? ($skillLabel === '' ? null : $orderedCriteria->get($dataPosition));

                if (! $criteria) {
                    $sheetError = "Sheet \"{$sheetTitle}\" row {$line}: could not match \"{$skillLabel}\" to any criteria in \"{$jobRole->name}\".";
                    break;
                }

                if (isset($seenCriteriaIds[$criteria->id])) {
                    $sheetError = "Sheet \"{$sheetTitle}\" row {$line}: duplicate row for \"{$skillLabel}\".";
                    break;
                }
                $seenCriteriaIds[$criteria->id] = true;

                $current = [
                    'min_marks' => (int) ($criteria->pivot->min_marks ?? $criteria->min_marks ?? 0),
                    'max_marks' => (int) ($criteria->pivot->max_marks ?? $criteria->max_marks ?? 0),
                    'pass_marks' => (int) ($criteria->pivot->pass_marks ?? $criteria->pass_marks ?? 0),
                    'domain_min_marks' => (int) ($criteria->pivot->domain_min_marks ?? 0),
                    'domain_max_marks' => (int) ($criteria->pivot->domain_max_marks ?? 0),
                    'domain_pass_marks' => (int) ($criteria->pivot->domain_pass_marks ?? 0),
                ];

                $next = $current;

                foreach ($fieldColumns as $field => $colIndex) {
                    $raw = trim((string) ($row[$colIndex] ?? ''));

                    if ($raw === '') {
                        continue;
                    }

                    if (! is_numeric($raw) || (float) $raw < 0 || (float) $raw != (int) $raw) {
                        $sheetError = "Sheet \"{$sheetTitle}\" row {$line}: invalid value \"{$raw}\" for \"{$skillLabel}\" ({$this->fieldLabel($field)}). Use a non-negative whole number.";
                        break 2;
                    }

                    $next[$field] = (int) $raw;
                }

                if ($next['max_marks'] > 0 && $next['pass_marks'] > $next['max_marks']) {
                    $sheetError = "Sheet \"{$sheetTitle}\" row {$line}: Operational Pass Mark ({$next['pass_marks']}) cannot exceed Full Mark ({$next['max_marks']}) for \"{$skillLabel}\".";
                    break;
                }

                if ($next['domain_max_marks'] > 0 && $next['domain_pass_marks'] > $next['domain_max_marks']) {
                    $sheetError = "Sheet \"{$sheetTitle}\" row {$line}: Domain Pass Mark ({$next['domain_pass_marks']}) cannot exceed Full Mark ({$next['domain_max_marks']}) for \"{$skillLabel}\".";
                    break;
                }

                if ($next['max_marks'] > 0 && $next['min_marks'] > $next['max_marks']) {
                    $next['min_marks'] = $next['max_marks'];
                }

                if ($next['domain_max_marks'] > 0 && $next['domain_min_marks'] > $next['domain_max_marks']) {
                    $next['domain_min_marks'] = $next['domain_max_marks'];
                }

                if ($next !== $current) {
                    $criteriaUpdates[$criteria->id] = $next;
                }
            }

            if ($sheetError !== null) {
                $this->errors[] = $sheetError;
                $this->skipped++;

                continue;
            }

            if ($criteriaUpdates === []) {
                $this->unchanged++;

                continue;
            }

            DB::transaction(function () use ($jobRole, $criteriaUpdates): void {
                foreach ($criteriaUpdates as $criteriaId => $payload) {
                    $jobRole->assessmentCriterias()->updateExistingPivot($criteriaId, $payload);
                }

                $this->syncJobRoleCategoryTotals($jobRole);

                if ($this->syncExistingAssessments) {
                    $this->assessmentsSynced += $this->syncAssessmentsForJobRole($jobRole);
                }
            });

            $this->updated++;
            $this->criteriaUpdated += count($criteriaUpdates);
            $this->updatedRoleNames[] = (string) $jobRole->name;
        }
    }

    protected function syncJobRoleCategoryTotals(JobRole $jobRole): void
    {
        $orderedCriteria = JobRoleCriteriaOrdering::orderedCriteria($jobRole->fresh());
        $byCategoryId = [];

        foreach ($orderedCriteria as $criteria) {
            $categoryId = (int) ($criteria->specificSkill?->skill_category_id ?? 0);
            if ($categoryId === 0) {
                continue;
            }

            $byCategoryId[$categoryId] ??= ['min_marks' => 0, 'max_marks' => 0, 'pass_marks' => 0];
            $byCategoryId[$categoryId]['min_marks'] += max(0, (int) ($criteria->pivot->domain_min_marks ?? 0));
            $byCategoryId[$categoryId]['max_marks'] += max(0, (int) ($criteria->pivot->domain_max_marks ?? 0));
            $byCategoryId[$categoryId]['pass_marks'] += max(0, (int) ($criteria->pivot->domain_pass_marks ?? 0));
        }

        foreach ($byCategoryId as $catId => $totals) {
            $byCategoryId[$catId]['pass_marks'] = min($totals['pass_marks'], $totals['max_marks']);
        }

        $jobRole->update([
            'domain_marks_by_category' => $byCategoryId ?: null,
        ]);
    }

    protected function syncAssessmentsForJobRole(JobRole $jobRole): int
    {
        $orderedCriteria = JobRoleCriteriaOrdering::orderedCriteria($jobRole->fresh());

        $categories = [];
        $totalDomainFull = 0;
        $totalOpFull = 0;

        foreach ($orderedCriteria as $criteria) {
            $categoryName = $criteria->specificSkill?->skillCategory?->name ?? 'Uncategorized';
            $categories[$categoryName] ??= ['full_marks' => 0, 'pass_marks' => 0, 'criteria_ids' => []];
            $categories[$categoryName]['full_marks'] += max(0, (int) ($criteria->pivot->domain_max_marks ?? 0));
            $categories[$categoryName]['pass_marks'] += max(0, (int) ($criteria->pivot->domain_pass_marks ?? 0));
            $categories[$categoryName]['criteria_ids'][] = (int) $criteria->id;
            $totalOpFull += max(0, (int) ($criteria->pivot->max_marks ?? $criteria->max_marks ?? 5));
        }

        foreach ($categories as $name => $cfg) {
            $categories[$name]['pass_marks'] = min($cfg['pass_marks'], $cfg['full_marks']);
            $totalDomainFull += $cfg['full_marks'];
        }

        $assessments = SkillGapAssessment::query()
            ->with(['criteria', 'vendorEmployee'])
            ->where(function ($query) use ($jobRole): void {
                $query->where('job_role_id', $jobRole->id)
                    ->orWhere(function ($inner) use ($jobRole): void {
                        $inner->whereNull('job_role_id')
                            ->whereHas('vendorEmployee', fn ($eq) => $eq->where('job_role_id', $jobRole->id));
                    });
            })
            ->when(
                $this->vendorId !== null,
                fn ($query) => $query->whereHas('vendorEmployee', fn ($eq) => $eq->where('vendor_id', $this->vendorId))
            )
            ->get();

        $synced = 0;

        foreach ($assessments as $assessment) {
            $existingMap = is_array($assessment->domain_marks_by_category) ? $assessment->domain_marks_by_category : [];
            $savedCriteriaById = $assessment->criteria->keyBy('assessment_criteria_id');

            $newMap = [];
            $domainObtained = 0.0;
            $hasAnyDomainSecured = false;

            foreach ($categories as $categoryName => $cfg) {
                $criteriaSecuredVals = collect($cfg['criteria_ids'])
                    ->map(fn (int $id) => $savedCriteriaById->get($id)?->domain_marks_secured)
                    ->filter(fn ($v): bool => $v !== null && $v !== '' && is_numeric($v));

                $secured = null;
                if ($criteriaSecuredVals->isNotEmpty()) {
                    $secured = round(max(0.0, min((float) $cfg['full_marks'], (float) $criteriaSecuredVals->sum(fn ($v) => (float) $v))), 2);
                    $hasAnyDomainSecured = true;
                } else {
                    $entry = $existingMap[$categoryName] ?? null;
                    $raw = is_array($entry) ? ($entry['secured'] ?? $entry['marks'] ?? null) : (is_numeric($entry) ? $entry : null);
                    if ($raw !== null && $raw !== '' && is_numeric($raw)) {
                        $secured = round(max(0.0, min((float) $cfg['full_marks'], (float) $raw)), 2);
                        $hasAnyDomainSecured = true;
                    }
                }

                $newMap[$categoryName] = [
                    'full_marks' => $cfg['full_marks'],
                    'pass_marks' => $cfg['pass_marks'],
                    'secured' => $secured,
                ];

                if ($secured !== null) {
                    $domainObtained += $secured;
                }
            }

            $opObtained = (int) $assessment->criteria->sum(fn ($c) => (int) ($c->marks_secured ?? 0));
            $overallFull = $totalOpFull + ($totalDomainFull > 0 ? $totalDomainFull : 100);
            $effectiveDomainObtained = $hasAnyDomainSecured ? $domainObtained : (float) ($assessment->competency_marks ?? 0);
            $overallObtained = $opObtained + $effectiveDomainObtained;

            $evaluation = ($overallFull > 0 && $overallObtained > 0)
                ? SkillGapAssessmentForm::competencyRatingForScoreOutOf200(($overallObtained / $overallFull) * 200)
                : ($assessment->competency_evaluation ?: 'NA');

            $payload = [
                'domain_marks_by_category' => $newMap ?: null,
                'competency_evaluation' => $evaluation,
            ];

            if ($hasAnyDomainSecured) {
                $payload['competency_marks'] = round($domainObtained, 2);
            }

            $currentOverall = trim((string) ($assessment->overall_competency ?? ''));
            if ($currentOverall === '' || in_array($currentOverall, SkillGapAssessmentForm::performanceLevelHierarchy(), true)) {
                $payload['overall_competency'] = $evaluation;
            }

            $assessment->update($payload);
            $synced++;
        }

        return $synced;
    }

    /**
     * @param  Collection<int, JobRole>  $allRoles
     * @param  array<string, JobRole>  $rolesByNormName
     */
    protected function resolveJobRole(
        string $jobRoleHeader,
        string $sheetTitle,
        Collection $allRoles,
        array $rolesByNormName,
    ): ?JobRole {
        if ($jobRoleHeader !== '') {
            $norm = VendorDomainMarksHelper::normalizeText($jobRoleHeader);
            if (isset($rolesByNormName[$norm])) {
                return $rolesByNormName[$norm];
            }
        }

        $normTitle = VendorDomainMarksHelper::normalizeText($sheetTitle);
        if ($normTitle !== '' && isset($rolesByNormName[$normTitle])) {
            return $rolesByNormName[$normTitle];
        }

        if (preg_match('/\((\d+)\)\s*$/', $sheetTitle, $matches) === 1) {
            $found = $allRoles->firstWhere('id', (int) $matches[1]);
            if ($found) {
                return $found;
            }
        }

        if ($normTitle !== '') {
            $prefixMatches = $allRoles->filter(function (JobRole $role) use ($normTitle): bool {
                return str_starts_with(VendorDomainMarksHelper::normalizeText((string) $role->name), $normTitle);
            })->values();

            if ($prefixMatches->count() === 1) {
                return $prefixMatches->first();
            }
        }

        return null;
    }

    /**
     * @param  array<int, mixed>  $headerRow1
     * @param  array<int, mixed>  $headerRow2
     * @return array<string, int>
     */
    protected function resolveFieldColumns(array $headerRow1, array $headerRow2): array
    {
        $maxCols = max(count($headerRow1), count($headerRow2));
        $columns = [];
        $currentGroup = '';

        for ($col = 1; $col < $maxCols; $col++) {
            $groupRaw = VendorDomainMarksHelper::normalizeText((string) ($headerRow1[$col] ?? ''));
            if ($groupRaw !== '') {
                $currentGroup = $groupRaw;
            }

            $subRaw = VendorDomainMarksHelper::normalizeText((string) ($headerRow2[$col] ?? ''));
            if ($subRaw === '') {
                continue;
            }

            $isDomain = str_contains($currentGroup, 'domain') || str_contains($subRaw, 'domain');
            $isOperational = str_contains($currentGroup, 'operational') || str_contains($currentGroup, 'competency') || str_contains($subRaw, 'op');

            $isFull = str_contains($subRaw, 'full') || str_contains($subRaw, 'max') || $subRaw === 'marks';
            $isPass = str_contains($subRaw, 'pass');

            if ($isDomain && $isFull && ! isset($columns['domain_max_marks'])) {
                $columns['domain_max_marks'] = $col;
            } elseif ($isDomain && $isPass && ! isset($columns['domain_pass_marks'])) {
                $columns['domain_pass_marks'] = $col;
            } elseif (($isOperational || ! $isDomain) && $isFull && ! isset($columns['max_marks'])) {
                $columns['max_marks'] = $col;
            } elseif (($isOperational || ! $isDomain) && $isPass && ! isset($columns['pass_marks'])) {
                $columns['pass_marks'] = $col;
            }
        }

        return $columns;
    }

    /**
     * @param  Collection<int, AssessmentCriteria>  $orderedCriteria
     * @return array{combined: array<string, AssessmentCriteria>, skill: array<string, AssessmentCriteria>, description: array<string, AssessmentCriteria>}
     */
    protected function buildCriteriaLookup(Collection $orderedCriteria): array
    {
        $skillCounts = JobRoleBulkMarksHelper::skillFrequencyMap($orderedCriteria);
        $combined = [];
        $skill = [];
        $description = [];

        foreach ($orderedCriteria as $criteria) {
            $rowLabel = JobRoleBulkMarksHelper::rowLabelForCriterion($criteria, $skillCounts);
            $combined[VendorDomainMarksHelper::normalizeText($rowLabel)] = $criteria;

            $skillId = (int) ($criteria->specific_skill_id ?? 0);
            $skillName = VendorDomainMarksHelper::normalizeText((string) ($criteria->specificSkill?->name ?? ''));
            if ($skillName !== '' && ($skillCounts[$skillId] ?? 0) === 1) {
                $skill[$skillName] = $criteria;
            }

            $desc = VendorDomainMarksHelper::normalizeText((string) ($criteria->description ?? ''));
            if ($desc !== '' && ! isset($description[$desc])) {
                $description[$desc] = $criteria;
            }
        }

        return compact('combined', 'skill', 'description');
    }

    protected function fieldLabel(string $field): string
    {
        return match ($field) {
            'max_marks' => 'Operational Full Mark',
            'pass_marks' => 'Operational Pass Mark',
            'domain_max_marks' => 'Domain Full Mark',
            'domain_pass_marks' => 'Domain Pass Mark',
            default => $field,
        };
    }

    /**
     * @param  array<int, mixed>  $row
     */
    protected function isRowEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    protected function isSheetEmpty(array $rows): bool
    {
        foreach ($rows as $row) {
            if (! $this->isRowEmpty($row)) {
                return false;
            }
        }

        return true;
    }
}
