<?php

namespace App\Imports;

use App\Models\AssessmentCriteria;
use App\Models\JobRole;
use App\Models\SkillGapAssessment;
use App\Models\User;
use App\Models\VendorEmployee;
use App\Support\JobRoleBulkMarksHelper;
use App\Support\SkillGapAssessmentChangeLogger;
use App\Support\VendorDomainMarksHelper;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class VendorEmployeeDomainMarksImport
{
    public int $updated = 0;

    public int $rolesUpdated = 0;

    public int $unchanged = 0;

    public int $skipped = 0;

    /** @var list<string> */
    public array $notFound = [];

    /** @var list<string> */
    public array $errors = [];

    /** @var array<int, string> */
    protected array $seenEnteredEmployees = [];

    public function __construct(
        protected int $vendorId,
        protected ?User $actor = null,
    ) {}

    public function import(string $filePath): void
    {
        $spreadsheet = IOFactory::load($filePath);

        $allRoles = JobRole::query()->with('assessmentCriterias')->get();
        $rolesByExactName = [];
        $rolesByNormName = [];
        $rolesBySheetTitle = [];
        $usedTitles = [];

        foreach ($allRoles as $role) {
            $rolesByExactName[(string) $role->name][] = $role;
            $rolesByNormName[VendorDomainMarksHelper::normalizeText((string) $role->name)][] = $role;
            $sheetKey = JobRoleBulkMarksHelper::uniqueSheetTitle((string) $role->name, (int) $role->id, $usedTitles);
            $rolesBySheetTitle[mb_strtolower($sheetKey)] = $role;
        }

        $vendorRoleIdMap = array_fill_keys(
            JobRoleBulkMarksHelper::resolveJobRolesForVendor($this->vendorId)->pluck('id')->map(fn ($id): int => (int) $id)->all(),
            true
        );

        $vendorEmployees = VendorEmployee::query()
            ->with(['jobRole', 'vendor'])
            ->where('vendor_id', $this->vendorId)
            ->get();

        $byRef = [];
        $byName = [];

        foreach ($vendorEmployees as $employee) {
            $normRef = VendorDomainMarksHelper::normalizeText((string) $employee->employee_ref_no);
            if ($normRef !== '') {
                $byRef[$normRef][] = $employee;
            }

            $normName = VendorDomainMarksHelper::normalizeText((string) $employee->name);
            if ($normName !== '') {
                $byName[$normName][] = $employee;
            }
        }

        $globalCriteriaByNormDesc = [];
        foreach (AssessmentCriteria::query()->with('specificSkill.skillCategory')->get(['id', 'specific_skill_id', 'description']) as $criteria) {
            $norm = VendorDomainMarksHelper::normalizeText((string) $criteria->description);
            if ($norm !== '' && ! isset($globalCriteriaByNormDesc[$norm])) {
                $globalCriteriaByNormDesc[$norm] = $criteria;
            }
        }

        $roleSlotCache = [];
        $vendorFallbackRole = VendorDomainMarksHelper::resolveJobRoleForVendor($this->vendorId);
        $processedSheets = 0;

        foreach ($spreadsheet->getWorksheetIterator() as $worksheet) {
            $sheetTitle = $worksheet->getTitle();
            $rows = $worksheet->toArray(null, true, true, false);

            if ($this->isSheetEmpty($rows)) {
                continue;
            }

            $processedSheets++;

            $this->processSheet(
                sheetTitle: $sheetTitle,
                rows: $rows,
                rolesByExactName: $rolesByExactName,
                rolesByNormName: $rolesByNormName,
                rolesBySheetTitle: $rolesBySheetTitle,
                vendorRoleIdMap: $vendorRoleIdMap,
                byRef: $byRef,
                byName: $byName,
                globalCriteriaByNormDesc: $globalCriteriaByNormDesc,
                roleSlotCache: $roleSlotCache,
                vendorFallbackRole: $vendorFallbackRole,
            );
        }

        if ($processedSheets === 0) {
            $this->errors[] = 'The uploaded workbook contains no data rows.';
        }
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<string, list<JobRole>>  $rolesByExactName
     * @param  array<string, list<JobRole>>  $rolesByNormName
     * @param  array<string, JobRole>  $rolesBySheetTitle
     * @param  array<int, true>  $vendorRoleIdMap
     * @param  array<string, list<VendorEmployee>>  $byRef
     * @param  array<string, list<VendorEmployee>>  $byName
     * @param  array<string, AssessmentCriteria>  $globalCriteriaByNormDesc
     * @param  array<int, array<string, mixed>>  $roleSlotCache
     */
    protected function processSheet(
        string $sheetTitle,
        array $rows,
        array $rolesByExactName,
        array $rolesByNormName,
        array $rolesBySheetTitle,
        array $vendorRoleIdMap,
        array $byRef,
        array $byName,
        array $globalCriteriaByNormDesc,
        array &$roleSlotCache,
        ?JobRole $vendorFallbackRole,
    ): void {
        $subHeaderRowIdx = $this->detectSubHeaderRowIndex($rows);

        if ($subHeaderRowIdx === null) {
            $this->errors[] = "Sheet \"{$sheetTitle}\": could not find Full Mark / Pass Mark / Secured Mark header row.";

            return;
        }

        $categoryRow = $subHeaderRowIdx >= 2 ? ($rows[$subHeaderRowIdx - 2] ?? []) : [];
        $criteriaRow = $rows[$subHeaderRowIdx - 1] ?? [];
        $subHeaderRow = $rows[$subHeaderRowIdx] ?? [];
        $dataStartIdx = $subHeaderRowIdx + 1;

        $hasJobRoleColumn = $this->hasJobRoleHeaderColumn($rows, $subHeaderRowIdx);
        $criteriaStartCol = $hasJobRoleColumn ? 3 : 2;

        $sheetTitleKey = mb_strtolower(trim($sheetTitle));
        $sheetRoleFromTitle = null;
        if ($sheetTitleKey !== '' && $sheetTitleKey !== 'unassigned') {
            $sheetNormDescs = [];
            $maxC = count($criteriaRow);
            for ($c = $criteriaStartCol; $c < $maxC; $c += 3) {
                $normD = VendorDomainMarksHelper::normalizeText((string) ($criteriaRow[$c] ?? ''));
                if ($normD !== '') {
                    $sheetNormDescs[] = $normD;
                }
            }

            // Check exact raw role names seen in Col C of data rows first (distinguishes leading-space duplicates).
            if ($hasJobRoleColumn) {
                foreach (array_slice($rows, $dataStartIdx) as $r) {
                    $rawCellRole = (string) ($r[2] ?? '');
                    if ($rawCellRole !== '' && isset($rolesByExactName[$rawCellRole])) {
                        $sheetRoleFromTitle = VendorDomainMarksHelper::pickBestMatchingJobRole(
                            $rolesByExactName[$rawCellRole],
                            $sheetNormDescs,
                            $vendorRoleIdMap,
                        );
                        break;
                    }
                }
            }

            if (! $sheetRoleFromTitle) {
                $normTitle = VendorDomainMarksHelper::normalizeText($sheetTitle);
                if (isset($rolesByNormName[$normTitle])) {
                    $sheetRoleFromTitle = VendorDomainMarksHelper::pickBestMatchingJobRole(
                        $rolesByNormName[$normTitle],
                        $sheetNormDescs,
                        $vendorRoleIdMap,
                    );
                } elseif (isset($rolesBySheetTitle[$sheetTitleKey])) {
                    $sheetRoleFromTitle = $rolesBySheetTitle[$sheetTitleKey];
                }
            }
        }

        $columnMappings = $this->parseColumnMappings(
            categoryRow: $categoryRow,
            criteriaRow: $criteriaRow,
            subHeaderRow: $subHeaderRow,
            criteriaStartCol: $criteriaStartCol,
            defaultRole: $sheetRoleFromTitle,
            globalCriteriaByNormDesc: $globalCriteriaByNormDesc,
            roleSlotCache: $roleSlotCache,
        );

        if ($columnMappings === []) {
            $this->errors[] = "Sheet \"{$sheetTitle}\": could not find any \"Secured Mark\" columns.";

            return;
        }

        $inferredSheetRole = $sheetRoleFromTitle;
        if (! $inferredSheetRole) {
            $sheetFullMarks = $this->extractSheetFullMarksByCriteriaId($rows, $dataStartIdx, $columnMappings);
            $inferredSheetRole = VendorDomainMarksHelper::inferJobRoleFromSheetCriteria(
                array_values(array_filter(array_column($columnMappings, 'criteria_id'))),
                $sheetFullMarks,
            );

            if ($inferredSheetRole && in_array(null, array_column($columnMappings, 'criteria_id'), true)) {
                $columnMappings = $this->parseColumnMappings(
                    categoryRow: $categoryRow,
                    criteriaRow: $criteriaRow,
                    subHeaderRow: $subHeaderRow,
                    criteriaStartCol: $criteriaStartCol,
                    defaultRole: $inferredSheetRole,
                    globalCriteriaByNormDesc: $globalCriteriaByNormDesc,
                    roleSlotCache: $roleSlotCache,
                );
            }
        }

        $fallbackSheetRole = $sheetRoleFromTitle ?? $inferredSheetRole ?? $vendorFallbackRole;

        $roleForConfigSync = $sheetRoleFromTitle ?? ($sheetTitleKey !== 'unassigned' ? $inferredSheetRole : null);
        if ($roleForConfigSync) {
            $this->syncRoleFullPassMarksFromSheet(
                sheetTitle: $sheetTitle,
                jobRole: $roleForConfigSync,
                rows: $rows,
                dataStartIdx: $dataStartIdx,
                columnMappings: $columnMappings,
                roleSlotCache: $roleSlotCache,
            );
        }

        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex < $dataStartIdx || $this->isEmptyRow($row)) {
                continue;
            }

            $line = $rowIndex + 1;
            $employeeIdInput = trim((string) ($row[0] ?? ''));
            $employeeNameInput = trim((string) ($row[1] ?? ''));
            $jobRoleInput = $hasJobRoleColumn ? trim((string) ($row[2] ?? '')) : '';

            if ($employeeIdInput === '' && $employeeNameInput === '') {
                $this->errors[] = "[{$sheetTitle}] Row {$line}: Employee ID or Employee Name is required.";
                $this->skipped++;

                continue;
            }

            $employee = $this->resolveVendorEmployee($sheetTitle, $employeeIdInput, $employeeNameInput, $byRef, $byName, $line);

            if (! $employee) {
                continue;
            }

            $hasAnyEntered = false;
            foreach ($columnMappings as $mapping) {
                if (trim((string) ($row[$mapping['secured_col']] ?? '')) !== '') {
                    $hasAnyEntered = true;
                    break;
                }
            }

            if (! $hasAnyEntered) {
                $this->unchanged++;

                continue;
            }

            if (isset($this->seenEnteredEmployees[$employee->id])) {
                $this->errors[] = "[{$sheetTitle}] Row {$line}: Duplicate marks entered for \"{$employee->name}\" (already processed at {$this->seenEnteredEmployees[$employee->id]}).";
                $this->skipped++;

                continue;
            }

            $this->seenEnteredEmployees[$employee->id] = "{$sheetTitle} row {$line}";

            $assessment = VendorDomainMarksHelper::latestAssessmentForEmployee($employee->id);

            $rawJobRoleCell = $hasJobRoleColumn ? (string) ($row[2] ?? '') : '';
            $rowCellRole = null;
            if (trim($rawJobRoleCell) !== '') {
                if (isset($rolesByExactName[$rawJobRoleCell])) {
                    $rowCellRole = VendorDomainMarksHelper::pickBestMatchingJobRole(
                        $rolesByExactName[$rawJobRoleCell],
                        [],
                        $vendorRoleIdMap,
                    );
                } elseif (isset($rolesByNormName[VendorDomainMarksHelper::normalizeText($rawJobRoleCell)])) {
                    $rowCellRole = VendorDomainMarksHelper::pickBestMatchingJobRole(
                        $rolesByNormName[VendorDomainMarksHelper::normalizeText($rawJobRoleCell)],
                        [],
                        $vendorRoleIdMap,
                    );
                }
            }

            $fallbackRole = $rowCellRole ?? $employee->jobRole ?? $fallbackSheetRole;

            $jobRole = $assessment
                ? VendorDomainMarksHelper::resolveJobRoleForAssessment($assessment, $fallbackRole)
                : $fallbackRole;

            if (! $jobRole) {
                $this->errors[] = "[{$sheetTitle}] Row {$line}: Could not determine Job Role for \"{$employee->name}\".";
                $this->skipped++;

                continue;
            }

            $roleSlotCache[$jobRole->id] ??= VendorDomainMarksHelper::buildRoleSlotIndex($jobRole);
            $roleSlotIndex = $roleSlotCache[$jobRole->id];

            $enteredByCriteriaId = [];
            $rowError = null;
            $sawUnchangedLegacyCategory = false;

            foreach ($columnMappings as $mapping) {
                $rawValue = trim((string) ($row[$mapping['secured_col']] ?? ''));

                if ($rawValue === '') {
                    continue;
                }

                if (! is_numeric($rawValue)) {
                    $rowError = "Secured mark \"{$rawValue}\" for \"{$mapping['label']}\" must be numeric.";
                    break;
                }

                $numeric = round((float) $rawValue, 2);

                if ($numeric < 0) {
                    $rowError = "Secured mark ({$rawValue}) for \"{$mapping['label']}\" cannot be negative.";
                    break;
                }

                $matchedCriteria = VendorDomainMarksHelper::matchTargetCriterion(
                    $roleSlotIndex,
                    $mapping['criteria_id'],
                    $mapping['norm_label'],
                    $mapping['norm_category'],
                    $mapping['category_index'],
                    $mapping['slot_in_category'],
                    $mapping['position'],
                );

                if (! $matchedCriteria) {
                    $rowError = "Assessment criteria \"{$mapping['label']}\" does not match Job Role \"{$jobRole->name}\".";
                    break;
                }

                $criterionMax = $roleSlotIndex['by_id']->has($matchedCriteria->id)
                    ? VendorDomainMarksHelper::domainMarksForCriterion($roleSlotIndex['by_id']->get($matchedCriteria->id))['full_marks']
                    : (is_numeric($row[$mapping['full_col']] ?? null) ? max(0, (int) $row[$mapping['full_col']]) : 0);

                if ($numeric <= $criterionMax) {
                    $enteredByCriteriaId[(int) $matchedCriteria->id] = $numeric;

                    continue;
                }

                // Legacy category-fallback rows place the category's Full/Pass/Secured in slot 0 when slots 1..N are blank.
                $sheetFullVal = ($mapping['full_col'] !== null && is_numeric($row[$mapping['full_col']] ?? null))
                    ? max(0, (int) $row[$mapping['full_col']])
                    : $criterionMax;

                if ($mapping['slot_in_category'] === 0 && $sheetFullVal > $criterionMax) {
                    $categoryCriteriaList = $this->categoryCriteriaListForMapping($roleSlotIndex, $mapping);
                    $categoryFullMarks = 0;

                    foreach ($categoryCriteriaList as $catCrit) {
                        $categoryFullMarks += VendorDomainMarksHelper::domainMarksForCriterion($catCrit)['full_marks'];
                    }

                    $otherSlotsBlank = $this->areSiblingCategorySlotsBlank($row, $columnMappings, $mapping);

                    if ($otherSlotsBlank && $categoryFullMarks > 0 && $sheetFullVal <= $categoryFullMarks && $numeric <= $categoryFullMarks) {
                        if ($this->matchesUnchangedLegacyCategory($assessment, $matchedCriteria, $categoryCriteriaList, $numeric)) {
                            $sawUnchangedLegacyCategory = true;

                            continue;
                        }

                        $remaining = $numeric;
                        foreach ($categoryCriteriaList as $catCrit) {
                            $cFull = VendorDomainMarksHelper::domainMarksForCriterion($catCrit)['full_marks'];
                            $portion = min($remaining, (float) $cFull);
                            $enteredByCriteriaId[(int) $catCrit->id] = round($portion, 2);
                            $remaining = max(0.0, round($remaining - $portion, 2));
                        }

                        continue;
                    }
                }

                // If an existing assessment already has this exact saved per-criterion mark from before
                // a role's Full Mark was lowered, preserve it unchanged rather than failing unrelated updates.
                if ($assessment) {
                    $assessment->loadMissing('criteria');
                    $existingCritVal = $assessment->criteria->firstWhere('assessment_criteria_id', $matchedCriteria->id)?->domain_marks_secured;
                    if ($existingCritVal !== null && $existingCritVal !== '' && abs((float) $existingCritVal - $numeric) <= 0.001) {
                        continue;
                    }
                }

                $rowError = "Secured mark ({$rawValue}) exceeds Full Mark ({$criterionMax}) for \"{$matchedCriteria->description}\".";
                break;
            }

            if ($rowError !== null) {
                $this->errors[] = "[{$sheetTitle}] Row {$line}: {$rowError}";
                $this->skipped++;

                continue;
            }

            if ($enteredByCriteriaId === [] && $sawUnchangedLegacyCategory) {
                $this->unchanged++;

                continue;
            }

            $createdDraft = false;
            if (! $assessment) {
                $assessment = SkillGapAssessment::create([
                    'vendor_employee_id' => $employee->id,
                    'job_role_id' => $jobRole->id,
                    'company_bp_name' => (string) ($employee->vendor?->name ?? ''),
                    'assessment_date' => now()->toDateString(),
                    'assessor_id' => $this->actor?->id,
                    'status' => SkillGapAssessment::STATUS_DRAFT,
                ]);
                SkillGapAssessmentChangeLogger::logCreated($assessment, $this->actor);
                $createdDraft = true;
            }

            $outcome = VendorDomainMarksHelper::recomputeAndPersistDomainMarks(
                $assessment,
                $jobRole,
                $enteredByCriteriaId,
                $this->actor,
            );

            if (! $outcome['changed'] && ! $createdDraft) {
                $this->unchanged++;

                continue;
            }

            $this->updated++;
        }
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    protected function detectSubHeaderRowIndex(array $rows): ?int
    {
        foreach ([2, 1] as $candidateIdx) {
            if (! isset($rows[$candidateIdx]) || ! is_array($rows[$candidateIdx])) {
                continue;
            }

            foreach ($rows[$candidateIdx] as $cell) {
                $norm = VendorDomainMarksHelper::normalizeText((string) $cell);
                if (in_array($norm, ['secured mark', 'secured marks', 'sec', 'sec.', 'secured'], true)) {
                    return $candidateIdx;
                }
            }
        }

        return null;
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    protected function hasJobRoleHeaderColumn(array $rows, int $subHeaderRowIdx): bool
    {
        for ($r = 0; $r <= $subHeaderRowIdx; $r++) {
            if (VendorDomainMarksHelper::normalizeText((string) ($rows[$r][2] ?? '')) === 'job role') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, mixed>  $categoryRow
     * @param  array<int, mixed>  $criteriaRow
     * @param  array<int, mixed>  $subHeaderRow
     * @param  array<string, AssessmentCriteria>  $globalCriteriaByNormDesc
     * @param  array<int, array<string, mixed>>  $roleSlotCache
     * @return list<array<string, mixed>>
     */
    protected function parseColumnMappings(
        array $categoryRow,
        array $criteriaRow,
        array $subHeaderRow,
        int $criteriaStartCol,
        ?JobRole $defaultRole,
        array $globalCriteriaByNormDesc,
        array &$roleSlotCache,
    ): array {
        $defaultSlotIndex = null;
        if ($defaultRole) {
            $roleSlotCache[$defaultRole->id] ??= VendorDomainMarksHelper::buildRoleSlotIndex($defaultRole);
            $defaultSlotIndex = $roleSlotCache[$defaultRole->id];
        }

        $roleCriteria = $defaultSlotIndex ? $defaultSlotIndex['ordered'] : collect();
        $roleCriteriaByNormDesc = $defaultSlotIndex ? $defaultSlotIndex['by_norm_desc'] : [];

        $maxCols = max(count($categoryRow), count($criteriaRow), count($subHeaderRow));
        $mappings = [];
        $questionIndex = 0;
        $lastHeaderCategory = '';
        $catIndexMap = [];
        $slotCountsByCat = [];

        for ($col = $criteriaStartCol; $col < $maxCols; $col++) {
            $rawHeaderCat = trim((string) ($categoryRow[$col] ?? ''));
            if ($rawHeaderCat !== '') {
                $lastHeaderCategory = $rawHeaderCat;
            }

            $subLabel = VendorDomainMarksHelper::normalizeText((string) ($subHeaderRow[$col] ?? ''));
            if (! in_array($subLabel, ['secured mark', 'secured marks', 'sec', 'sec.', 'secured'], true)) {
                continue;
            }

            // Merged cells place the label in the first column of the 3-column block.
            $criteriaLabel = '';
            $headerCatForBlock = $lastHeaderCategory;
            for ($lookback = 0; $lookback <= 2; $lookback++) {
                if ($col - $lookback < $criteriaStartCol) {
                    continue;
                }
                if ($headerCatForBlock === '') {
                    $catCandidate = trim((string) ($categoryRow[$col - $lookback] ?? ''));
                    if ($catCandidate !== '') {
                        $headerCatForBlock = $catCandidate;
                    }
                }
                $candidate = trim((string) ($criteriaRow[$col - $lookback] ?? ''));
                if ($candidate !== '' && $criteriaLabel === '') {
                    $criteriaLabel = $candidate;
                }
            }

            $fullCol = null;
            $passCol = null;
            for ($lookback = 1; $lookback <= 2; $lookback++) {
                if ($col - $lookback < $criteriaStartCol) {
                    continue;
                }
                $siblingLabel = VendorDomainMarksHelper::normalizeText((string) ($subHeaderRow[$col - $lookback] ?? ''));
                if ($fullCol === null && in_array($siblingLabel, ['full mark', 'full marks', 'marks', 'max marks'], true)) {
                    $fullCol = $col - $lookback;
                } elseif ($passCol === null && str_contains($siblingLabel, 'pass')) {
                    $passCol = $col - $lookback;
                }
            }

            $normLabel = VendorDomainMarksHelper::normalizeText($criteriaLabel);
            $criteriaId = null;
            $normCategory = VendorDomainMarksHelper::normalizeText($headerCatForBlock);

            if ($normLabel !== '' && isset($roleCriteriaByNormDesc[$normLabel])) {
                $matched = $roleCriteriaByNormDesc[$normLabel];
                $criteriaId = (int) $matched->id;
                $normCategory = $normCategory !== ''
                    ? $normCategory
                    : VendorDomainMarksHelper::normalizeText((string) ($matched->specificSkill?->skillCategory?->name ?? ''));
            } elseif ($normLabel !== '' && isset($globalCriteriaByNormDesc[$normLabel])) {
                $matched = $globalCriteriaByNormDesc[$normLabel];
                $criteriaId = (int) $matched->id;
                $normCategory = $normCategory !== ''
                    ? $normCategory
                    : VendorDomainMarksHelper::normalizeText((string) ($matched->specificSkill?->skillCategory?->name ?? ''));
            } elseif ($roleCriteria->has($questionIndex)) {
                $matched = $roleCriteria->get($questionIndex);
                $criteriaId = (int) $matched->id;
                $normCategory = $normCategory !== ''
                    ? $normCategory
                    : VendorDomainMarksHelper::normalizeText((string) ($matched->specificSkill?->skillCategory?->name ?? ''));
                if ($criteriaLabel === '') {
                    $criteriaLabel = (string) $matched->description;
                    $normLabel = VendorDomainMarksHelper::normalizeText($criteriaLabel);
                }
            }

            if ($defaultSlotIndex && $criteriaId !== null && isset($defaultSlotIndex['meta_by_id'][$criteriaId])) {
                $meta = $defaultSlotIndex['meta_by_id'][$criteriaId];
            } else {
                $catKey = $normCategory !== '' ? $normCategory : ('cat_' . intdiv($questionIndex, 4));
                if (! array_key_exists($catKey, $catIndexMap)) {
                    $catIndexMap[$catKey] = count($catIndexMap);
                }
                $slotInCat = $slotCountsByCat[$catKey] ?? 0;
                $slotCountsByCat[$catKey] = $slotInCat + 1;

                $meta = [
                    'position' => $questionIndex,
                    'norm_category' => $normCategory,
                    'category_index' => $catIndexMap[$catKey],
                    'slot_in_category' => $slotInCat,
                ];
            }

            $mappings[] = [
                'secured_col' => $col,
                'full_col' => $fullCol,
                'pass_col' => $passCol,
                'criteria_id' => $criteriaId,
                'label' => $criteriaLabel !== '' ? $criteriaLabel : 'Criteria #' . ($questionIndex + 1),
                'norm_label' => $normLabel,
                'norm_category' => $meta['norm_category'],
                'category_index' => $meta['category_index'],
                'slot_in_category' => $meta['slot_in_category'],
                'position' => $questionIndex,
            ];

            $questionIndex++;
        }

        return $mappings;
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     * @param  list<array<string, mixed>>  $columnMappings
     * @return array<int, int>
     */
    protected function extractSheetFullMarksByCriteriaId(array $rows, int $dataStartIdx, array $columnMappings): array
    {
        $counts = [];

        foreach (array_slice($rows, $dataStartIdx) as $row) {
            foreach ($columnMappings as $mapping) {
                $cid = $mapping['criteria_id'] ?? null;
                $fullCol = $mapping['full_col'] ?? null;

                if ($cid === null || $fullCol === null) {
                    continue;
                }

                $raw = trim((string) ($row[$fullCol] ?? ''));
                if ($raw === '' || ! is_numeric($raw)) {
                    continue;
                }

                $val = max(0, (int) $raw);
                $counts[$cid][$val] = ($counts[$cid][$val] ?? 0) + 1;
            }
        }

        $result = [];
        foreach ($counts as $cid => $freq) {
            arsort($freq);
            $result[(int) $cid] = (int) array_key_first($freq);
        }

        return $result;
    }

    /**
     * Detect edited Full Mark / Pass Mark columns on a Job Role sheet and sync them
     * to the Job Role pivot and existing assessments before validating Secured Marks.
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @param  list<array<string, mixed>>  $columnMappings
     * @param  array<int, array<string, mixed>>  $roleSlotCache
     */
    protected function syncRoleFullPassMarksFromSheet(
        string $sheetTitle,
        JobRole $jobRole,
        array $rows,
        int $dataStartIdx,
        array $columnMappings,
        array &$roleSlotCache,
    ): void {
        $roleSlotCache[$jobRole->id] ??= VendorDomainMarksHelper::buildRoleSlotIndex($jobRole);
        $roleSlotIndex = $roleSlotCache[$jobRole->id];

        // Map each column mapping to its matched DB criterion & category slot info.
        $resolvedByPos = [];
        $catGroups = [];

        foreach ($columnMappings as $pos => $mapping) {
            $crit = VendorDomainMarksHelper::matchTargetCriterion(
                $roleSlotIndex,
                $mapping['criteria_id'],
                $mapping['norm_label'],
                $mapping['norm_category'],
                $mapping['category_index'],
                $mapping['slot_in_category'],
                $mapping['position'],
            );

            if (! $crit || $mapping['full_col'] === null) {
                continue;
            }

            $catKey = ($mapping['norm_category'] ?? '') !== ''
                ? $mapping['norm_category']
                : ('idx_' . ($mapping['category_index'] ?? 0));

            $marks = VendorDomainMarksHelper::domainMarksForCriterion($crit);
            $item = [
                'pos' => $pos,
                'mapping' => $mapping,
                'criteria' => $crit,
                'db_min' => max(0, (int) ($crit->pivot->domain_min_marks ?? 0)),
                'db_full' => $marks['full_marks'],
                'db_pass' => $marks['pass_marks'],
                'cat_key' => $catKey,
                'slot' => (int) ($mapping['slot_in_category'] ?? 0),
            ];

            $resolvedByPos[$pos] = $item;
            $catGroups[$catKey][] = $item;
        }

        if ($resolvedByPos === []) {
            return;
        }

        // Identify (rowIndex, catKey) cells belonging to legacy collapsed category-total rows so they don't overwrite role config.
        $legacyCollapsedRows = [];
        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex < $dataStartIdx || $this->isEmptyRow($row)) {
                continue;
            }

            foreach ($catGroups as $catKey => $items) {
                if (count($items) < 2) {
                    continue;
                }

                $slotZero = null;
                $siblings = [];
                $siblingsHaveDbMarks = false;
                $catDbFull = 0;

                foreach ($items as $item) {
                    $catDbFull += $item['db_full'];
                    if ($item['slot'] === 0) {
                        $slotZero = $item;
                    } else {
                        $siblings[] = $item;
                        if ($item['db_full'] > 0) {
                            $siblingsHaveDbMarks = true;
                        }
                    }
                }

                if (! $slotZero || ! $siblingsHaveDbMarks) {
                    continue;
                }

                $zeroFull = trim((string) ($row[$slotZero['mapping']['full_col']] ?? ''));
                $zeroSecured = trim((string) ($row[$slotZero['mapping']['secured_col']] ?? ''));

                if (! is_numeric($zeroFull) || $zeroSecured === '' || (int) $zeroFull <= $slotZero['db_full'] || (int) $zeroFull > $catDbFull) {
                    continue;
                }

                $allSiblingsCollapsed = true;
                foreach ($siblings as $sib) {
                    $sFull = trim((string) ($row[$sib['mapping']['full_col']] ?? ''));
                    $sPass = $sib['mapping']['pass_col'] !== null ? trim((string) ($row[$sib['mapping']['pass_col']] ?? '')) : '0';
                    $sSecured = trim((string) ($row[$sib['mapping']['secured_col']] ?? ''));

                    if ($sFull !== '0' || ($sPass !== '0' && $sPass !== '') || $sSecured !== '') {
                        $allSiblingsCollapsed = false;
                        break;
                    }
                }

                if ($allSiblingsCollapsed) {
                    $legacyCollapsedRows[$rowIndex][$catKey] = true;
                }
            }
        }

        $pivotUpdates = [];
        $hasError = false;

        foreach ($resolvedByPos as $item) {
            $crit = $item['criteria'];
            $mapping = $item['mapping'];
            $catKey = $item['cat_key'];
            $dbMin = $item['db_min'];
            $dbFull = $item['db_full'];
            $dbPass = $item['db_pass'];

            $changedPairs = [];

            foreach ($rows as $rowIndex => $row) {
                if ($rowIndex < $dataStartIdx || $this->isEmptyRow($row) || isset($legacyCollapsedRows[$rowIndex][$catKey])) {
                    continue;
                }

                $line = $rowIndex + 1;
                $rawFull = trim((string) ($row[$mapping['full_col']] ?? ''));
                $rawPass = $mapping['pass_col'] !== null ? trim((string) ($row[$mapping['pass_col']] ?? '')) : '';

                if ($rawFull === '' && $rawPass === '') {
                    continue;
                }

                $nextFull = $dbFull;
                if ($rawFull !== '') {
                    if (! is_numeric($rawFull) || (float) $rawFull < 0 || (float) $rawFull != (int) $rawFull) {
                        $this->errors[] = "[{$sheetTitle}] Row {$line}: Full Mark \"{$rawFull}\" for \"{$crit->description}\" must be a non-negative whole number.";
                        $hasError = true;
                        break 2;
                    }
                    $nextFull = (int) $rawFull;
                }

                $nextPass = $dbPass;
                if ($rawPass !== '') {
                    if (! is_numeric($rawPass) || (float) $rawPass < 0 || (float) $rawPass != (int) $rawPass) {
                        $this->errors[] = "[{$sheetTitle}] Row {$line}: Pass Mark \"{$rawPass}\" for \"{$crit->description}\" must be a non-negative whole number.";
                        $hasError = true;
                        break 2;
                    }
                    $nextPass = (int) $rawPass;
                }

                if ($nextFull === 0 && $rawFull !== '' && $rawPass === '') {
                    $nextPass = 0;
                }

                if ($nextPass > $nextFull) {
                    $this->errors[] = "[{$sheetTitle}] Row {$line}: Pass Mark ({$nextPass}) cannot exceed Full Mark ({$nextFull}) for \"{$crit->description}\".";
                    $hasError = true;
                    break 2;
                }

                if ($nextFull !== $dbFull || $nextPass !== $dbPass) {
                    $changedPairs["{$nextFull}|{$nextPass}"] = [$nextFull, $nextPass];
                }
            }

            if (count($changedPairs) > 1) {
                $this->errors[] = "[{$sheetTitle}] Conflicting Full/Pass marks entered for \"{$crit->description}\" across rows.";
                $hasError = true;
                break;
            }

            if (count($changedPairs) === 1) {
                [$newFull, $newPass] = reset($changedPairs);
                $pivotUpdates[(int) $crit->id] = [
                    'domain_min_marks' => min($dbMin, $newFull),
                    'domain_max_marks' => $newFull,
                    'domain_pass_marks' => $newFull === 0 ? 0 : $newPass,
                ];
            }
        }

        if ($hasError || $pivotUpdates === []) {
            return;
        }

        DB::transaction(function () use ($jobRole, $pivotUpdates): void {
            foreach ($pivotUpdates as $criteriaId => $payload) {
                $jobRole->assessmentCriterias()->updateExistingPivot($criteriaId, $payload);
            }

            VendorDomainMarksHelper::syncJobRoleDomainTotalsAndAssessments($jobRole, $this->vendorId);
        });

        unset($roleSlotCache[$jobRole->id]);
        $this->rolesUpdated++;
    }

    /**
     * @param  array<string, mixed>  $roleSlotIndex
     * @param  array<string, mixed>  $mapping
     * @return list<AssessmentCriteria>
     */
    protected function categoryCriteriaListForMapping(array $roleSlotIndex, array $mapping): array
    {
        $normCat = $mapping['norm_category'] ?? '';
        if ($normCat !== '' && ! empty($roleSlotIndex['by_category_slot'][$normCat])) {
            return $roleSlotIndex['by_category_slot'][$normCat];
        }

        return $roleSlotIndex['by_category_index_slot'][$mapping['category_index']] ?? [];
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  list<array<string, mixed>>  $columnMappings
     * @param  array<string, mixed>  $slotZeroMapping
     */
    protected function areSiblingCategorySlotsBlank(array $row, array $columnMappings, array $slotZeroMapping): bool
    {
        foreach ($columnMappings as $candidate) {
            if ($candidate['secured_col'] === $slotZeroMapping['secured_col']) {
                continue;
            }

            $sameCat = ($slotZeroMapping['norm_category'] !== '' && $candidate['norm_category'] === $slotZeroMapping['norm_category'])
                || $candidate['category_index'] === $slotZeroMapping['category_index'];

            if ($sameCat && trim((string) ($row[$candidate['secured_col']] ?? '')) !== '') {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  list<AssessmentCriteria>  $categoryCriteriaList
     */
    protected function matchesUnchangedLegacyCategory(
        ?SkillGapAssessment $assessment,
        AssessmentCriteria $matchedCriteria,
        array $categoryCriteriaList,
        float $numeric,
    ): bool {
        if (! $assessment) {
            return false;
        }

        $assessment->loadMissing('criteria');
        $byId = $assessment->criteria->keyBy('assessment_criteria_id');

        foreach ($categoryCriteriaList as $catCrit) {
            $saved = $byId->get($catCrit->id)?->domain_marks_secured;
            if ($saved !== null && $saved !== '') {
                return false;
            }
        }

        $categoryName = trim((string) ($matchedCriteria->specificSkill?->skillCategory?->name ?? 'Uncategorized'));
        $normCat = VendorDomainMarksHelper::normalizeText($categoryName);

        foreach ((array) ($assessment->domain_marks_by_category ?? []) as $key => $entry) {
            if (! is_array($entry)) {
                continue;
            }
            if (VendorDomainMarksHelper::normalizeText((string) $key) === $normCat
                && isset($entry['secured'])
                && is_numeric($entry['secured'])
            ) {
                return abs((float) $entry['secured'] - $numeric) <= 0.001;
            }
        }

        return false;
    }

    /**
     * @param  array<string, list<VendorEmployee>>  $byRef
     * @param  array<string, list<VendorEmployee>>  $byName
     */
    protected function resolveVendorEmployee(
        string $sheetTitle,
        string $employeeIdInput,
        string $employeeNameInput,
        array $byRef,
        array $byName,
        int $line,
    ): ?VendorEmployee {
        if ($employeeIdInput !== '') {
            $normRef = VendorDomainMarksHelper::normalizeText($employeeIdInput);
            $matches = $byRef[$normRef] ?? [];

            if (count($matches) === 1) {
                return $matches[0];
            }

            if (count($matches) > 1) {
                if ($employeeNameInput !== '') {
                    $normName = VendorDomainMarksHelper::normalizeText($employeeNameInput);
                    $narrowed = array_values(array_filter(
                        $matches,
                        fn (VendorEmployee $emp): bool => VendorDomainMarksHelper::normalizeText((string) $emp->name) === $normName
                    ));

                    if (count($narrowed) === 1) {
                        return $narrowed[0];
                    }
                }

                $this->errors[] = "[{$sheetTitle}] Row {$line}: Employee ID \"{$employeeIdInput}\" matches multiple employees in this vendor.";
                $this->skipped++;

                return null;
            }

            $this->notFound[] = "[{$sheetTitle}] Row {$line}: No employee with ID \"{$employeeIdInput}\" found in this vendor.";
            $this->skipped++;

            return null;
        }

        $normName = VendorDomainMarksHelper::normalizeText($employeeNameInput);
        $nameMatches = $byName[$normName] ?? [];

        if (count($nameMatches) === 1) {
            return $nameMatches[0];
        }

        if (count($nameMatches) > 1) {
            $this->errors[] = "[{$sheetTitle}] Row {$line}: Employee name \"{$employeeNameInput}\" matches multiple employees in this vendor (provide ID).";
            $this->skipped++;

            return null;
        }

        $this->notFound[] = "[{$sheetTitle}] Row {$line}: No employee named \"{$employeeNameInput}\" found in this vendor.";
        $this->skipped++;

        return null;
    }

    /**
     * @param  array<int, array<int, mixed>>  $rows
     */
    protected function isSheetEmpty(array $rows): bool
    {
        foreach ($rows as $row) {
            if (! $this->isEmptyRow($row)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param  array<int, mixed>  $row
     */
    protected function isEmptyRow(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }
}
