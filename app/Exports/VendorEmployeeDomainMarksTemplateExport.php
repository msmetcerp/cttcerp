<?php

namespace App\Exports;

use App\Models\JobRole;
use App\Models\Vendor;
use App\Models\VendorEmployee;
use App\Support\VendorDomainMarksHelper;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class VendorEmployeeDomainMarksTemplateExport implements FromArray, WithColumnWidths, WithEvents, WithStrictNullComparison, WithStyles
{
    /** @var Collection<int, \App\Models\AssessmentCriteria> */
    protected Collection $orderedCriteria;

    /** @var array<string, mixed> */
    protected array $templateSlotIndex;

    public function __construct(
        protected Vendor $vendor,
        protected JobRole $jobRole,
        protected bool $filterByJobRole = false,
    ) {
        $this->templateSlotIndex = VendorDomainMarksHelper::buildRoleSlotIndex($this->jobRole);
        $this->orderedCriteria = $this->templateSlotIndex['ordered'];
    }

    public function array(): array
    {
        $row1 = ['ID', 'Employee Name', 'Job Role'];
        $row2 = ['', '', ''];

        foreach ($this->orderedCriteria as $criteria) {
            $row1[] = $criteria->description;
            $row1[] = '';
            $row1[] = '';

            $row2[] = 'Full Mark';
            $row2[] = 'Pass Mark';
            $row2[] = 'Secured Mark';
        }

        $rows = [$row1, $row2];

        $employees = VendorEmployee::query()
            ->with([
                'jobRole',
                'assessments' => fn ($query) => $query
                    ->with(['jobRole', 'criteria'])
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id'),
            ])
            ->where('vendor_id', $this->vendor->id)
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $roleSlotCache = [];

        foreach ($employees as $employee) {
            $latestAssessment = $employee->assessments->first();

            $assignedAssessmentRole = null;
            if (! $employee->jobRole) {
                foreach ($employee->assessments as $assessmentItem) {
                    $resolvedRole = $assessmentItem->jobRole
                        ?? VendorDomainMarksHelper::inferJobRoleFromCriteria($assessmentItem);
                    if ($resolvedRole) {
                        $assignedAssessmentRole = $resolvedRole;
                        break;
                    }
                }
            }

            // Show whichever Job Role is currently assigned on the employee or their latest assessment (submitted or draft).
            $displayJobRole = $employee->jobRole ?? $assignedAssessmentRole;
            $effectiveRole = $displayJobRole
                ?? ($latestAssessment ? ($latestAssessment->jobRole ?? VendorDomainMarksHelper::resolveJobRoleForAssessment($latestAssessment, $this->jobRole)) : null);

            if ($this->filterByJobRole && (int) ($effectiveRole?->id ?? 0) !== (int) $this->jobRole->id) {
                continue;
            }

            $targetSlotIndex = null;
            if ($effectiveRole) {
                $roleSlotCache[$effectiveRole->id] ??= VendorDomainMarksHelper::buildRoleSlotIndex($effectiveRole);
                $targetSlotIndex = $roleSlotCache[$effectiveRole->id];
            }

            $savedCriteriaById = $latestAssessment
                ? $latestAssessment->criteria->keyBy('assessment_criteria_id')
                : null;

            $line = [
                $employee->employee_ref_no ?: '',
                $employee->name ?: '',
                $displayJobRole?->name ?? '',
            ];

            foreach ($this->orderedCriteria as $criteria) {
                $meta = $this->templateSlotIndex['meta_by_id'][(int) $criteria->id] ?? [
                    'position' => 0,
                    'norm_category' => '',
                    'category_index' => 0,
                    'slot_in_category' => 0,
                ];

                $targetCriterion = $targetSlotIndex !== null
                    ? (VendorDomainMarksHelper::matchTargetCriterion(
                        $targetSlotIndex,
                        (int) $criteria->id,
                        VendorDomainMarksHelper::normalizeText((string) $criteria->description),
                        $meta['norm_category'],
                        $meta['category_index'],
                        $meta['slot_in_category'],
                        $meta['position'],
                    ) ?? $criteria)
                    : $criteria;

                $marks = VendorDomainMarksHelper::domainMarksForCriterion($targetCriterion);
                $savedRow = $savedCriteriaById?->get($targetCriterion->id);
                $savedDomain = $savedRow?->domain_marks_secured;

                $securedCell = '';
                if ($savedDomain !== null && $savedDomain !== '') {
                    $numeric = (float) $savedDomain;
                    $securedCell = $numeric == (int) $numeric ? (int) $numeric : round($numeric, 2);
                }

                $line[] = $marks['full_marks'];
                $line[] = $marks['pass_marks'];
                $line[] = $securedCell;
            }

            $rows[] = $line;
        }

        return $rows;
    }

    /**
     * @return array<string, int|float>
     */
    public function columnWidths(): array
    {
        $widths = [
            'A' => 16,
            'B' => 28,
            'C' => 26,
        ];

        $criteriaCount = $this->orderedCriteria->count();

        for ($i = 0; $i < $criteriaCount; $i++) {
            $start = 4 + ($i * 3);
            $widths[Coordinate::stringFromColumnIndex($start)] = 10;
            $widths[Coordinate::stringFromColumnIndex($start + 1)] = 10;
            $widths[Coordinate::stringFromColumnIndex($start + 2)] = 13;
        }

        return $widths;
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 10]],
            2 => ['font' => ['bold' => true, 'size' => 9]],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $criteriaCount = $this->orderedCriteria->count();
                $lastColIndex = 3 + ($criteriaCount * 3);
                $lastColLetter = Coordinate::stringFromColumnIndex($lastColIndex);
                $highestRow = max(2, $sheet->getHighestRow());

                // Merge ID, Employee Name, and Job Role headers vertically across rows 1-2.
                $sheet->mergeCells('A1:A2');
                $sheet->mergeCells('B1:B2');
                $sheet->mergeCells('C1:C2');

                // Merge each criterion description across its 3 columns in row 1.
                for ($i = 0; $i < $criteriaCount; $i++) {
                    $startCol = Coordinate::stringFromColumnIndex(4 + ($i * 3));
                    $endCol = Coordinate::stringFromColumnIndex(6 + ($i * 3));
                    $sheet->mergeCells("{$startCol}1:{$endCol}1");
                }

                $sheet->getStyle("A1:{$lastColLetter}1")->applyFromArray([
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'DBEAFE'],
                    ],
                ]);

                if ($criteriaCount > 0) {
                    $sheet->getStyle("D2:{$lastColLetter}2")->applyFromArray([
                        'alignment' => [
                            'horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical' => Alignment::VERTICAL_CENTER,
                        ],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => 'EFF6FF'],
                        ],
                    ]);

                    // Highlight Secured Mark sub-header cell so assessors spot input columns easily.
                    for ($i = 0; $i < $criteriaCount; $i++) {
                        $securedCol = Coordinate::stringFromColumnIndex(6 + ($i * 3));
                        $sheet->getStyle("{$securedCol}2")->getFill()
                            ->setFillType(Fill::FILL_SOLID)
                            ->getStartColor()
                            ->setRGB('FEF3C7');
                    }
                }

                $sheet->getStyle("A1:{$lastColLetter}{$highestRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'CBD5E1'],
                        ],
                    ],
                ]);

                if ($highestRow >= 3 && $criteriaCount > 0) {
                    $sheet->getStyle("D3:{$lastColLetter}{$highestRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $sheet->getRowDimension(1)->setRowHeight(48);
                $sheet->getRowDimension(2)->setRowHeight(22);
                $sheet->freezePane('D3');
            },
        ];
    }
}
