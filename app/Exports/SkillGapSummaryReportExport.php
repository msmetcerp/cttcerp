<?php

namespace App\Exports;

use App\Models\SkillGapAssessment;
use App\Support\SkillGapAssessmentReportBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SkillGapSummaryReportExport implements WithMultipleSheets
{
    use Exportable;

    /**
     * @param  Collection<int, SkillGapAssessment>  $assessments
     */
    public function __construct(
        protected Collection $assessments
    ) {
    }

    public function sheets(): array
    {
        $grouped = $this->assessments
            ->groupBy(function (SkillGapAssessment $assessment) {
                $vendor = $assessment->vendorEmployee?->vendor;

                return $vendor?->id ?? 0;
            })
            ->sortKeys();

        if ($grouped->isEmpty()) {
            return [
                new SkillGapSummaryReportVendorSheet(
                    collect(),
                    'No data',
                    'No data'
                ),
            ];
        }

        $sheets = [];

        foreach ($grouped as $vendorId => $vendorAssessments) {
            /** @var Collection<int, SkillGapAssessment> $vendorAssessments */
            $first = $vendorAssessments->first();
            $vendor = $first?->vendorEmployee?->vendor;
            $vendorName = $vendor?->name
                ?? (string) ($first?->company_bp_name ?: 'Unknown vendor');

            $sorted = $vendorAssessments
                ->sortBy([
                    fn (SkillGapAssessment $a) => strtolower((string) ($a->vendorEmployee?->department ?? '')),
                    fn (SkillGapAssessment $a) => strtolower((string) ($a->vendorEmployee?->employee_ref_no ?? '')),
                    fn (SkillGapAssessment $a) => strtolower((string) ($a->vendorEmployee?->name ?? '')),
                ])
                ->values();

            $sheets[] = new SkillGapSummaryReportVendorSheet(
                $sorted,
                $vendorName,
                $vendorId ? (string) $vendorId : ''
            );
        }

        return $sheets;
    }
}

class SkillGapSummaryReportVendorSheet implements FromArray, WithHeadings, ShouldAutoSize, WithStyles, WithTitle
{
    /**
     * @param  Collection<int, SkillGapAssessment>  $assessments
     */
    public function __construct(
        protected Collection $assessments,
        protected string $vendorName,
        protected string $vendorId = '',
    ) {
    }

    public function title(): string
    {
        // Excel sheet title max 31 chars; keep unique prefix with vendor id when present.
        $base = $this->vendorId !== ''
            ? $this->vendorId.'-'.$this->vendorName
            : $this->vendorName;

        $clean = preg_replace('/[\\\\\\/?*\\[\\]]+/', '-', $base) ?: 'Vendor';

        return Str::limit(trim($clean), 31, '');
    }

    public function headings(): array
    {
        return [
            'Vendor ID',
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
        $domainObtained = (float) ($report['domainObtained'] ?? (
            is_numeric($assessment->competency_marks) ? (float) $assessment->competency_marks : 0
        ));
        $domainFull = (float) ($report['domainFull'] ?? 100);
        $overallFull = $operationalFull + $domainFull;
        $overallObtained = $operationalObtained + $domainObtained;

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

        $company = $assessment->company_bp_name
            ?: ($vendor?->name ?? $this->vendorName);

        return [
            $vendor?->id ?? $this->vendorId,
            $company,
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
