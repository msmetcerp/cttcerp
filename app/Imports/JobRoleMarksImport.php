<?php

namespace App\Imports;

use App\Models\AssessmentCriteria;
use App\Models\JobRole;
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

        $allRoles = JobRole::query()->with('assessmentCriterias')->get();
        $rolesByExactName = [];
        $rolesByNormName = [];

        foreach ($allRoles as $role) {
            $rolesByExactName[(string) $role->name][] = $role;
            $rolesByNormName[VendorDomainMarksHelper::normalizeText((string) $role->name)][] = $role;
        }

        $vendorRoleIdMap = $this->vendorId !== null
            ? array_fill_keys(
                JobRoleBulkMarksHelper::resolveJobRolesForVendor($this->vendorId)->pluck('id')->map(fn ($id): int => (int) $id)->all(),
                true
            )
            : [];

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

            $rawJobRoleHeader = (string) ($rows[0][0] ?? '');
            $jobRoleHeader = trim($rawJobRoleHeader);
            $sheetNormDescs = [];
            foreach (array_slice($rows, 2) as $dataRow) {
                $norm = VendorDomainMarksHelper::normalizeText((string) ($dataRow[0] ?? ''));
                if ($norm !== '') {
                    $sheetNormDescs[] = $norm;
                }
            }

            $jobRole = $this->resolveJobRole(
                $rawJobRoleHeader,
                $sheetTitle,
                $allRoles,
                $rolesByExactName,
                $rolesByNormName,
                $sheetNormDescs,
                $vendorRoleIdMap,
            );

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
                $synced = $this->syncExistingAssessments
                    ? VendorDomainMarksHelper::syncJobRoleDomainTotalsAndAssessments($jobRole, $this->vendorId)
                    : 0;

                $this->assessmentsSynced += $synced;
                if ($synced > 0) {
                    $this->updated++;
                    $this->updatedRoleNames[] = (string) $jobRole->name;
                } else {
                    $this->unchanged++;
                }

                continue;
            }

            DB::transaction(function () use ($jobRole, $criteriaUpdates): void {
                foreach ($criteriaUpdates as $criteriaId => $payload) {
                    $jobRole->assessmentCriterias()->updateExistingPivot($criteriaId, $payload);
                }

                $this->assessmentsSynced += $this->syncExistingAssessments
                    ? VendorDomainMarksHelper::syncJobRoleDomainTotalsAndAssessments($jobRole, $this->vendorId)
                    : $this->syncJobRoleCategoryTotalsOnly($jobRole);
            });

            $this->updated++;
            $this->criteriaUpdated += count($criteriaUpdates);
            $this->updatedRoleNames[] = (string) $jobRole->name;
        }
    }

    protected function syncJobRoleCategoryTotalsOnly(JobRole $jobRole): int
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

        return 0;
    }

    /**
     * @param  Collection<int, JobRole>  $allRoles
     * @param  array<string, list<JobRole>>  $rolesByExactName
     * @param  array<string, list<JobRole>>  $rolesByNormName
     * @param  list<string>  $sheetNormDescs
     * @param  array<int, true>  $vendorRoleIdMap
     */
    protected function resolveJobRole(
        string $rawJobRoleHeader,
        string $sheetTitle,
        Collection $allRoles,
        array $rolesByExactName,
        array $rolesByNormName,
        array $sheetNormDescs = [],
        array $vendorRoleIdMap = [],
    ): ?JobRole {
        if (preg_match('/\((\d+)\)\s*$/', $sheetTitle, $matches) === 1) {
            $found = $allRoles->firstWhere('id', (int) $matches[1]);
            if ($found) {
                return $found;
            }
        }

        if ($rawJobRoleHeader !== '' && isset($rolesByExactName[$rawJobRoleHeader])) {
            return VendorDomainMarksHelper::pickBestMatchingJobRole(
                $rolesByExactName[$rawJobRoleHeader],
                $sheetNormDescs,
                $vendorRoleIdMap,
            );
        }

        $jobRoleHeader = trim($rawJobRoleHeader);
        if ($jobRoleHeader !== '') {
            $norm = VendorDomainMarksHelper::normalizeText($jobRoleHeader);
            if (isset($rolesByNormName[$norm])) {
                return VendorDomainMarksHelper::pickBestMatchingJobRole(
                    $rolesByNormName[$norm],
                    $sheetNormDescs,
                    $vendorRoleIdMap,
                );
            }
        }

        $normTitle = VendorDomainMarksHelper::normalizeText($sheetTitle);
        if ($normTitle !== '' && isset($rolesByNormName[$normTitle])) {
            return VendorDomainMarksHelper::pickBestMatchingJobRole(
                $rolesByNormName[$normTitle],
                $sheetNormDescs,
                $vendorRoleIdMap,
            );
        }

        if ($normTitle !== '') {
            $prefixMatches = $allRoles->filter(function (JobRole $role) use ($normTitle): bool {
                return str_starts_with(VendorDomainMarksHelper::normalizeText((string) $role->name), $normTitle);
            })->values()->all();

            if ($prefixMatches !== []) {
                return VendorDomainMarksHelper::pickBestMatchingJobRole(
                    $prefixMatches,
                    $sheetNormDescs,
                    $vendorRoleIdMap,
                );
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
