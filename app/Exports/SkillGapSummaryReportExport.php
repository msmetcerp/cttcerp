<?php

namespace App\Exports;

use App\Models\SkillGapAssessment;
use App\Support\SkillGapAssessmentReportBuilder;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SkillGapSummaryReportExport implements FromArray, WithHeadings, ShouldAutoSize, WithStyles
{
    /**
     * @param  Collection<int, SkillGapAssessment>  $assessments
     */
    public function __construct(
        protected Collection $assessments
    ) {
    }

    public function headings(): array
    {
        return [
            'Company',
            'Emp ID',
            'Name',
            'Department',
            'Marks Scored',
            'Competency Level',
            'Skill GAP (YES/NO)',
            'TNI',
            'Assessor ID',
        ];
    }

    public function array(): array
    {
        return $this->assessments
            ->map(fn (SkillGapAssessment $assessment): array => $this->row($assessment))
            ->values()
            ->all();
    }

    protected function row(SkillGapAssessment $assessment): array
    {
        $report = SkillGapAssessmentReportBuilder::build($assessment);
        $employee = $report['employee'] ?? $assessment->vendorEmployee;
        $vendor = $report['vendor'] ?? $employee?->vendor;

        $operationalObtained = (float) ($report['totalObtained'] ?? 0);
        $operationalFull = (float) ($report['totalFull'] ?? 0);
        $domainObtained = is_numeric($assessment->competency_marks)
            ? (float) $assessment->competency_marks
            : 0.0;
        $overallFull = $operationalFull + 100;
        $overallObtained = $operationalObtained + $domainObtained;

        // Show normalized score out of 200 (same scale as overall performance level).
        if ($overallFull > 0 && $overallObtained > 0) {
            $scoreOutOf200 = ($overallObtained / $overallFull) * 200;
            $marksDisplay = rtrim(rtrim(number_format($scoreOutOf200, 2, '.', ''), '0'), '.') . '/200';
        } else {
            $marksDisplay = '0/200';
        }

        $competencyLevel = $report['performanceLevel'] ?? 'NA';

        $skillGap = match ($assessment->training_recommended_status
            ?? ($assessment->training_recommended ? 'yes' : 'no')) {
            'yes' => 'YES',
            default => 'NO',
        };

        $tniParts = array_values(array_filter([
            trim((string) ($assessment->training_needs ?? '')),
            trim((string) ($assessment->second_training_need ?? '')),
        ], fn (string $value): bool => $value !== ''));

        return [
            $assessment->company_bp_name
                ?: ($vendor?->name ?? ''),
            $employee?->employee_ref_no ?? '',
            $employee?->name ?? '',
            $employee?->department ?? '',
            $marksDisplay,
            $competencyLevel,
            $skillGap,
            implode(' | ', $tniParts),
            $assessment->assessor?->username
                ?? ($report['assessorPunchCode'] ?? ''),
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
