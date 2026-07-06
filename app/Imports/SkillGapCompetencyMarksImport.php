<?php

namespace App\Imports;

use App\Livewire\SkillGapAssessmentForm;
use App\Models\SkillGapAssessment;
use App\Models\VendorEmployee;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class SkillGapCompetencyMarksImport implements ToCollection, WithHeadingRow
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

    public function collection(Collection $rows): void
    {
        $employeesByRef = VendorEmployee::query()
            ->whereNotNull('employee_ref_no')
            ->where('employee_ref_no', '!=', '')
            ->get()
            ->groupBy(fn (VendorEmployee $employee): string => $this->normalizeRef((string) $employee->employee_ref_no));

        DB::transaction(function () use ($rows, $employeesByRef): void {
            foreach ($rows as $index => $row) {
                $line = $index + 2;

                if ($this->isEmptyRow($row)) {
                    continue;
                }

                $employeeId = $this->stringValue($row, 'employee_id');

                if ($employeeId === '') {
                    $employeeId = $this->stringValue($row, 'employee_ref_no');
                }

                $marksRaw = $this->stringValue($row, 'marks');

                if ($marksRaw === '') {
                    $marksRaw = $this->stringValue($row, 'mark');
                }

                $this->inputByLine[$line] = [
                    'employee_id' => $employeeId,
                    'marks' => $marksRaw,
                ];

                if ($employeeId === '') {
                    $reason = 'employee_id is required.';
                    $this->errors[] = "Row {$line}: {$reason}";
                    $this->skip($line, $reason);

                    continue;
                }

                if ($marksRaw === '') {
                    $reason = 'marks is required.';
                    $this->errors[] = "Row {$line}: {$reason}";
                    $this->skip($line, $reason);

                    continue;
                }

                if (!is_numeric($marksRaw)) {
                    $reason = 'marks must be a number.';
                    $this->errors[] = "Row {$line}: {$reason}";
                    $this->skip($line, $reason);

                    continue;
                }

                $marks = (float) $marksRaw;

                if ($marks < 0 || $marks > 100) {
                    $reason = 'marks must be between 0 and 100.';
                    $this->errors[] = "Row {$line}: {$reason}";
                    $this->skip($line, $reason);

                    continue;
                }

                $matches = $employeesByRef->get($this->normalizeRef($employeeId), collect());

                if ($matches->isEmpty()) {
                    $reason = "no employee found with ID \"{$employeeId}\".";
                    $this->notFound[] = "Row {$line}: {$reason}";
                    $this->skip($line, $reason);

                    continue;
                }

                if ($matches->count() > 1) {
                    $reason = "employee ID \"{$employeeId}\" matches multiple employees.";
                    $this->errors[] = "Row {$line}: {$reason}";
                    $this->skip($line, $reason);

                    continue;
                }

                /** @var VendorEmployee $employee */
                $employee = $matches->first();

                $assessment = SkillGapAssessment::query()
                    ->where('vendor_employee_id', $employee->id)
                    ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [SkillGapAssessment::STATUS_DRAFT])
                    ->orderByDesc('updated_at')
                    ->first();

                if (!$assessment) {
                    $reason = "no skill gap assessment found for employee \"{$employeeId}\" ({$employee->name}).";
                    $this->notFound[] = "Row {$line}: {$reason}";
                    $this->skip($line, $reason, $employee);

                    continue;
                }

                $evaluation = SkillGapAssessmentForm::competencyEvaluationForMarks($marks);

                if ($evaluation === null) {
                    $reason = 'could not derive competency evaluation from marks.';
                    $this->errors[] = "Row {$line}: {$reason}";
                    $this->skip($line, $reason, $employee, $assessment);

                    continue;
                }

                $storedMarks = round($marks, 2);
                $previousMarks = $assessment->competency_marks !== null
                    ? rtrim(rtrim((string) $assessment->competency_marks, '0'), '.')
                    : '';
                $currentMarks = $assessment->competency_marks !== null
                    ? round((float) $assessment->competency_marks, 2)
                    : null;

                if ($currentMarks === $storedMarks && (string) $assessment->competency_evaluation === $evaluation) {
                    $this->unchanged++;
                    $this->setOutcome(
                        $line,
                        'Unchanged',
                        'No',
                        'Marks and evaluation are already up to date.',
                        $employee,
                        $assessment,
                        $previousMarks,
                        $evaluation,
                    );

                    continue;
                }

                $assessment->update([
                    'competency_marks' => $storedMarks,
                    'competency_evaluation' => $evaluation,
                ]);

                $this->updated++;
                $this->setOutcome(
                    $line,
                    'Updated',
                    'Yes',
                    'Competency marks and evaluation updated.',
                    $employee,
                    $assessment,
                    $previousMarks,
                    $evaluation,
                );
            }
        });

        $this->buildResults();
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
                'employee_name' => '',
                'assessment_id' => '',
                'previous_marks' => '',
                'competency_evaluation' => '',
            ];

            $this->results[] = [
                'row' => (string) $line,
                'employee_id' => $input['employee_id'],
                'marks' => $input['marks'],
                'uploaded' => $outcome['uploaded'],
                'status' => $outcome['status'],
                'reason' => $outcome['reason'],
                'employee_name' => $outcome['employee_name'],
                'assessment_id' => $outcome['assessment_id'],
                'previous_marks' => $outcome['previous_marks'],
                'competency_evaluation' => $outcome['competency_evaluation'],
            ];
        }
    }

    protected function skip(
        int $line,
        string $reason,
        ?VendorEmployee $employee = null,
        ?SkillGapAssessment $assessment = null,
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
        ?SkillGapAssessment $assessment = null,
        ?string $previousMarks = null,
        ?string $competencyEvaluation = null,
    ): void {
        $this->outcomeByLine[$line] = [
            'uploaded' => $uploaded,
            'status' => $status,
            'reason' => $reason,
            'employee_name' => $employee?->name ?? '',
            'assessment_id' => $assessment ? (string) $assessment->id : '',
            'previous_marks' => $previousMarks ?? ($assessment?->competency_marks !== null
                ? rtrim(rtrim((string) $assessment->competency_marks, '0'), '.')
                : ''),
            'competency_evaluation' => $competencyEvaluation ?? (string) ($assessment?->competency_evaluation ?? ''),
        ];
    }

    protected function isEmptyRow(Collection $row): bool
    {
        return $row->filter(fn ($value) => trim((string) $value) !== '')->isEmpty();
    }

    protected function stringValue(Collection $row, string $key): string
    {
        return trim((string) ($row[$key] ?? ''));
    }

    protected function normalizeRef(string $value): string
    {
        $value = str_replace(["\xc2\xa0", "\xe2\x80\xaf"], ' ', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return mb_strtolower(trim($value));
    }
}
