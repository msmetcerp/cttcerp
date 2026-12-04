<?php

namespace App\Imports;

use App\Models\AssessmentCriteria;
use App\Models\JobRole;
use App\Models\SkillGapAssessment;
use App\Models\User;
use App\Models\VendorEmployee;
use App\Support\SkillGapAssessmentChangeLogger;
use App\Support\VendorDomainMarksHelper;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToArray;

class VendorEmployeeDomainMarksImport implements ToArray
{
    public int $updated = 0;

    public int $unchanged = 0;

    public int $skipped = 0;

    /** @var list<string> */
    public array $notFound = [];

    /** @var list<string> */
    public array $errors = [];

    /**
     * Per-row outcome for the downloadable report.
     *
     * @var list<array<string, string>>
     */
    public array $results = [];

    /** @var array<int, array<string, string>> */
    protected array $inputByLine = [];

    /** @var array<int, array<string, string>> */
    protected array $outcomeByLine = [];

    protected ?JobRole $explicitDefaultJobRole = null;

    public function __construct(
        protected int $vendorId,
        protected ?JobRole $defaultJobRole = null,
        protected ?User $actor = null,
    ) {
        $this->explicitDefaultJobRole = $defaultJobRole;
    }

    public function array(array $rows): void
    {
        if (count($rows) < 2) {
            $this->errors[] = 'Invalid template: expected 2 header rows and employee data rows.';

            return;
        }

        $headerRow1 = $rows[0] ?? [];
        $headerRow2 = $rows[1] ?? [];

        $hasJobRoleColumn = VendorDomainMarksHelper::normalizeText((string) ($headerRow1[2] ?? '')) === 'job role';
        $criteriaStartCol = $hasJobRoleColumn ? 3 : 2;

        $columnMappings = $this->parseColumnMappings($headerRow1, $headerRow2, $criteriaStartCol);

        if ($columnMappings === []) {
            $this->errors[] = 'Could not find any "Secured Mark" assessment criteria columns in the uploaded file. Please use the downloaded template.';

            return;
        }

        if (! $this->explicitDefaultJobRole) {
            $sheetFullMarks = $this->extractSheetFullMarksByCriteriaId($rows, $columnMappings);
            $inferredSheetRole = VendorDomainMarksHelper::inferJobRoleFromSheetCriteria(
                array_values(array_filter(array_column($columnMappings, 'criteria_id'))),
                $sheetFullMarks,
            );

            $this->defaultJobRole = $inferredSheetRole
                ?? VendorDomainMarksHelper::resolveJobRoleForVendor($this->vendorId);

            // Re-parse once with the resolved template role in case any header cell had a typo or blank title.
            if ($this->defaultJobRole && in_array(null, array_column($columnMappings, 'criteria_id'), true)) {
                $columnMappings = $this->parseColumnMappings($headerRow1, $headerRow2, $criteriaStartCol);
            }
        }

        $jobRolesByNormName = [];
        foreach (JobRole::query()->get() as $role) {
            $jobRolesByNormName[VendorDomainMarksHelper::normalizeText((string) $role->name)] = $role;
        }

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

        $roleSlotCache = [];
        $seenEmployeeIds = [];

        foreach ($rows as $rowIndex => $row) {
            if ($rowIndex < 2) {
                continue;
            }

            $line = $rowIndex + 1;

            if ($this->isEmptyRow($row)) {
                continue;
            }

            $employeeIdInput = trim((string) ($row[0] ?? ''));
            $employeeNameInput = trim((string) ($row[1] ?? ''));
            $jobRoleInput = $hasJobRoleColumn ? trim((string) ($row[2] ?? '')) : '';

            $this->inputByLine[$line] = [
                'employee_id' => $employeeIdInput,
                'employee_name' => $employeeNameInput,
                'job_role' => $jobRoleInput,
            ];

            if ($employeeIdInput === '' && $employeeNameInput === '') {
                $reason = 'Employee ID or Employee Name is required.';
                $this->errors[] = "Row {$line}: {$reason}";
                $this->skip($line, $reason);

                continue;
            }

            $employee = $this->resolveVendorEmployee($employeeIdInput, $employeeNameInput, $byRef, $byName, $line);

            if (! $employee) {
                continue;
            }

            if (isset($seenEmployeeIds[$employee->id])) {
                $reason = "Duplicate row for employee \"{$employee->name}\" (already processed at row {$seenEmployeeIds[$employee->id]}).";
                $this->errors[] = "Row {$line}: {$reason}";
                $this->skip($line, $reason, $employee);

                continue;
            }

            $seenEmployeeIds[$employee->id] = $line;

            // Check whether the assessor entered any Secured Mark on this row before requiring an assessment,
            // so untouched rows in a large vendor sheet do not produce false "0 reports" warnings.
            $hasAnyEntered = false;
            foreach ($columnMappings as $mapping) {
                if (trim((string) ($row[$mapping['secured_col']] ?? '')) !== '') {
                    $hasAnyEntered = true;
                    break;
                }
            }

            $assessment = VendorDomainMarksHelper::latestAssessmentForEmployee($employee->id);

            if (! $hasAnyEntered) {
                $this->unchanged++;
                $this->setOutcome(
                    $line,
                    'Unchanged',
                    'No',
                    'No secured marks entered on this row.',
                    $employee,
                    $assessment,
                    $assessment?->competency_marks !== null
                        ? VendorDomainMarksHelper::formatNumeric((float) $assessment->competency_marks)
                        : '',
                    $assessment?->competency_marks !== null
                        ? VendorDomainMarksHelper::formatNumeric((float) $assessment->competency_marks)
                        : '',
                    (string) ($assessment?->competency_evaluation ?? ''),
                );

                continue;
            }

            $sheetJobRole = $jobRoleInput !== ''
                ? ($jobRolesByNormName[VendorDomainMarksHelper::normalizeText($jobRoleInput)] ?? null)
                : null;

            $fallbackRole = $sheetJobRole ?? $employee->jobRole ?? $this->defaultJobRole;

            $jobRole = $assessment
                ? VendorDomainMarksHelper::resolveJobRoleForAssessment($assessment, $fallbackRole)
                : ($fallbackRole ?? VendorDomainMarksHelper::resolveJobRoleForVendor($this->vendorId));

            if ($jobRole && $jobRoleInput === '') {
                $this->inputByLine[$line]['job_role'] = (string) $jobRole->name;
            }

            if (! $jobRole) {
                $reason = $assessment
                    ? "Could not determine Job Role for \"{$employee->name}\" (assessment #{$assessment->id})."
                    : "Could not determine Job Role for \"{$employee->name}\".";
                $this->errors[] = "Row {$line}: {$reason}";
                $this->skip($line, $reason, $employee, $assessment);

                continue;
            }

            $roleSlotCache[$jobRole->id] ??= VendorDomainMarksHelper::buildRoleSlotIndex($jobRole);
            $roleSlotIndex = $roleSlotCache[$jobRole->id];

            $enteredByCriteriaId = [];
            $rowError = null;

            foreach ($columnMappings as $mapping) {
                $rawValue = trim((string) ($row[$mapping['secured_col']] ?? ''));

                if ($rawValue === '') {
                    continue;
                }

                if (! is_numeric($rawValue)) {
                    $rowError = "Secured mark \"{$rawValue}\" for \"{$mapping['label']}\" must be numeric.";
                    break;
                }

                $numeric = (float) $rawValue;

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

                $maxMarks = $roleSlotIndex['by_id']->has($matchedCriteria->id)
                    ? VendorDomainMarksHelper::domainMarksForCriterion($roleSlotIndex['by_id']->get($matchedCriteria->id))['full_marks']
                    : (is_numeric($row[$mapping['full_col']] ?? null) ? max(0, (int) $row[$mapping['full_col']]) : 0);

                if ($numeric > $maxMarks) {
                    $rowError = "Secured mark ({$rawValue}) exceeds Full Mark ({$maxMarks}) for \"{$matchedCriteria->description}\".";
                    break;
                }

                $enteredByCriteriaId[(int) $matchedCriteria->id] = round($numeric, 2);
            }

            if ($rowError !== null) {
                $this->errors[] = "Row {$line}: {$rowError}";
                $this->skip($line, $rowError, $employee, $assessment);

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
                $this->setOutcome(
                    $line,
                    'Unchanged',
                    'No',
                    'Domain marks are already up to date.',
                    $employee,
                    $assessment,
                    $outcome['previous_marks'],
                    $outcome['new_marks'],
                    $outcome['evaluation'],
                );

                continue;
            }

            $this->updated++;
            $this->setOutcome(
                $line,
                'Updated',
                'Yes',
                $createdDraft ? 'Domain marks saved (draft assessment created).' : 'Domain marks updated.',
                $employee,
                $assessment,
                $outcome['previous_marks'],
                $outcome['new_marks'],
                $outcome['evaluation'],
            );
        }

        $this->buildResults();
    }

    /**
     * @param  array<int, mixed>  $headerRow1
     * @param  array<int, mixed>  $headerRow2
     * @return list<array{
     *   secured_col: int,
     *   full_col: int|null,
     *   criteria_id: int|null,
     *   label: string,
     *   norm_label: string,
     *   norm_category: string,
     *   category_index: int,
     *   slot_in_category: int,
     *   position: int
     * }>
     */
    protected function parseColumnMappings(array $headerRow1, array $headerRow2, int $criteriaStartCol = 3): array
    {
        $defaultSlotIndex = $this->defaultJobRole
            ? VendorDomainMarksHelper::buildRoleSlotIndex($this->defaultJobRole)
            : null;

        $roleCriteria = $defaultSlotIndex ? $defaultSlotIndex['ordered'] : collect();
        $allCriteriaByNormDesc = $defaultSlotIndex ? $defaultSlotIndex['by_norm_desc'] : [];

        // Also index global AssessmentCriteria with their category in case the header came from another role.
        $globalCriteriaByNormDesc = [];
        foreach (AssessmentCriteria::query()->with('specificSkill.skillCategory')->get(['id', 'specific_skill_id', 'description']) as $criteria) {
            $norm = VendorDomainMarksHelper::normalizeText((string) $criteria->description);
            if ($norm !== '' && ! isset($globalCriteriaByNormDesc[$norm])) {
                $globalCriteriaByNormDesc[$norm] = $criteria;
            }
        }

        $maxCols = max(count($headerRow1), count($headerRow2));
        $mappings = [];
        $questionIndex = 0;

        for ($col = $criteriaStartCol; $col < $maxCols; $col++) {
            $subLabel = VendorDomainMarksHelper::normalizeText((string) ($headerRow2[$col] ?? ''));

            if (! in_array($subLabel, ['secured mark', 'secured marks', 'sec', 'sec.', 'secured'], true)) {
                continue;
            }

            // Merged cells in Row 1 place the text in the leftmost column of the 3-column block.
            $criteriaLabel = '';
            for ($lookback = 0; $lookback <= 2; $lookback++) {
                if ($col - $lookback < $criteriaStartCol) {
                    continue;
                }
                $candidate = trim((string) ($headerRow1[$col - $lookback] ?? ''));
                if ($candidate !== '') {
                    $criteriaLabel = $candidate;
                    break;
                }
            }

            $fullCol = null;
            for ($lookback = 1; $lookback <= 2; $lookback++) {
                if ($col - $lookback < $criteriaStartCol) {
                    continue;
                }
                $siblingLabel = VendorDomainMarksHelper::normalizeText((string) ($headerRow2[$col - $lookback] ?? ''));
                if (in_array($siblingLabel, ['full mark', 'full marks', 'marks', 'max marks'], true)) {
                    $fullCol = $col - $lookback;
                    break;
                }
            }

            $normLabel = VendorDomainMarksHelper::normalizeText($criteriaLabel);
            $criteriaId = null;
            $normCategory = '';

            if ($normLabel !== '' && isset($allCriteriaByNormDesc[$normLabel])) {
                $matched = $allCriteriaByNormDesc[$normLabel];
                $criteriaId = (int) $matched->id;
                $normCategory = VendorDomainMarksHelper::normalizeText((string) ($matched->specificSkill?->skillCategory?->name ?? ''));
            } elseif ($normLabel !== '' && isset($globalCriteriaByNormDesc[$normLabel])) {
                $matched = $globalCriteriaByNormDesc[$normLabel];
                $criteriaId = (int) $matched->id;
                $normCategory = VendorDomainMarksHelper::normalizeText((string) ($matched->specificSkill?->skillCategory?->name ?? ''));
            } elseif ($roleCriteria->has($questionIndex)) {
                $matched = $roleCriteria->get($questionIndex);
                $criteriaId = (int) $matched->id;
                $normCategory = VendorDomainMarksHelper::normalizeText((string) ($matched->specificSkill?->skillCategory?->name ?? ''));
                if ($criteriaLabel === '') {
                    $criteriaLabel = (string) $matched->description;
                    $normLabel = VendorDomainMarksHelper::normalizeText($criteriaLabel);
                }
            }

            $meta = ($criteriaId !== null && isset($defaultSlotIndex['meta_by_id'][$criteriaId]))
                ? $defaultSlotIndex['meta_by_id'][$criteriaId]
                : [
                    'position' => $questionIndex,
                    'norm_category' => $normCategory,
                    'category_index' => intdiv($questionIndex, 4),
                    'slot_in_category' => $questionIndex % 4,
                ];

            $mappings[] = [
                'secured_col' => $col,
                'full_col' => $fullCol,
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
     * Find the most frequent numeric Full Mark per mapped criterion ID across data rows.
     *
     * @param  array<int, array<int, mixed>>  $rows
     * @param  list<array<string, mixed>>  $columnMappings
     * @return array<int, int>
     */
    protected function extractSheetFullMarksByCriteriaId(array $rows, array $columnMappings): array
    {
        $counts = [];

        foreach (array_slice($rows, 2) as $row) {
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
     * @param  array<string, list<VendorEmployee>>  $byRef
     * @param  array<string, list<VendorEmployee>>  $byName
     */
    protected function resolveVendorEmployee(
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

                $reason = "Employee ID \"{$employeeIdInput}\" matches multiple employees in this vendor.";
                $this->errors[] = "Row {$line}: {$reason}";
                $this->skip($line, $reason);

                return null;
            }

            $reason = "No employee with ID \"{$employeeIdInput}\" found in this vendor.";
            $this->notFound[] = "Row {$line}: {$reason}";
            $this->skip($line, $reason);

            return null;
        }

        $normName = VendorDomainMarksHelper::normalizeText($employeeNameInput);
        $nameMatches = $byName[$normName] ?? [];

        if (count($nameMatches) === 1) {
            return $nameMatches[0];
        }

        if (count($nameMatches) > 1) {
            $reason = "Employee name \"{$employeeNameInput}\" matches multiple employees in this vendor (provide ID).";
            $this->errors[] = "Row {$line}: {$reason}";
            $this->skip($line, $reason);

            return null;
        }

        $reason = "No employee named \"{$employeeNameInput}\" found in this vendor.";
        $this->notFound[] = "Row {$line}: {$reason}";
        $this->skip($line, $reason);

        return null;
    }

    protected function buildResults(): void
    {
        $lines = array_keys($this->inputByLine);
        sort($lines);

        foreach ($lines as $line) {
            $input = $this->inputByLine[$line];
            $outcome = $this->outcomeByLine[$line] ?? [
                'uploaded' => 'No',
                'status' => 'Skipped',
                'reason' => 'Not processed.',
                'employee_name' => $input['employee_name'],
                'assessment_id' => '',
                'previous_domain_marks' => '',
                'new_domain_marks' => '',
                'competency_evaluation' => '',
            ];

            $this->results[] = [
                'row' => (string) $line,
                'employee_id' => $input['employee_id'],
                'employee_name' => $outcome['employee_name'] ?: $input['employee_name'],
                'job_role' => $input['job_role'] ?? '',
                'uploaded' => $outcome['uploaded'],
                'status' => $outcome['status'],
                'reason' => $outcome['reason'],
                'assessment_id' => $outcome['assessment_id'],
                'previous_domain_marks' => $outcome['previous_domain_marks'],
                'new_domain_marks' => $outcome['new_domain_marks'],
                'competency_evaluation' => $outcome['competency_evaluation'],
            ];
        }
    }

    protected function skip(
        int $line,
        string $reason,
        ?VendorEmployee $employee = null,
        ?\App\Models\SkillGapAssessment $assessment = null,
    ): void {
        $this->skipped++;
        $this->setOutcome($line, 'Skipped', 'No', $reason, $employee, $assessment);
    }

    protected function setOutcome(
        int $line,
        string $status,
        string $uploaded,
        string $reason,
        ?VendorEmployee $employee = null,
        ?\App\Models\SkillGapAssessment $assessment = null,
        ?string $previousDomainMarks = null,
        ?string $newDomainMarks = null,
        ?string $competencyEvaluation = null,
    ): void {
        $existingMarks = $assessment?->competency_marks !== null
            ? VendorDomainMarksHelper::formatNumeric((float) $assessment->competency_marks)
            : '';

        $this->outcomeByLine[$line] = [
            'uploaded' => $uploaded,
            'status' => $status,
            'reason' => $reason,
            'employee_name' => $employee?->name ?? '',
            'assessment_id' => $assessment ? (string) $assessment->id : '',
            'previous_domain_marks' => $previousDomainMarks ?? $existingMarks,
            'new_domain_marks' => $newDomainMarks ?? $existingMarks,
            'competency_evaluation' => $competencyEvaluation ?? (string) ($assessment?->competency_evaluation ?? ''),
        ];
    }

    /**
     * @param  array<int, mixed>  $row
     */
    protected function isEmptyRow(array $row): bool
    {
        return Collection::make($row)
            ->filter(fn ($value): bool => trim((string) $value) !== '')
            ->isEmpty();
    }
}
