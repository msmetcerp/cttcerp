<?php

namespace App\Exports;

use App\Models\AssessmentCriteria;
use App\Models\JobRole;
use App\Models\VendorEmployee;
use App\Support\VendorDomainMarksHelper;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class VendorEmployeeDomainMarksSheetExport implements FromArray, WithColumnWidths, WithEvents, WithStrictNullComparison, WithStyles, WithTitle
{
    /** @var Collection<int, AssessmentCriteria> */
    protected Collection $orderedCriteria;

    /** @var list<array{name: string, norm: string, count: int}> */
    protected array $categoryRuns = [];

    /**
     * @param  Collection<int, VendorEmployee>  $employees
     */
    public function __construct(
        protected JobRole $jobRole,
        protected Collection $employees,
        protected string $sheetTitle,
        protected bool $isUnassignedSheet = false,
    ) {
        $slotIndex = VendorDomainMarksHelper::buildRoleSlotIndex($this->jobRole);
        $this->orderedCriteria = $slotIndex['ordered'];
        $this->categoryRuns = $this->buildCategoryRuns();
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function array(): array
    {
        $row1 = ['ID', 'Employee Name', 'Job Role'];
        $row2 = ['', '', ''];
        $row3 = ['', '', ''];

        foreach ($this->categoryRuns as $run) {
            $spanCols = $run['count'] * 3;
            $row1[] = $run['name'];
            for ($k = 1; $k < $spanCols; $k++) {
                $row1[] = '';
            }
        }

        foreach ($this->orderedCriteria as $criteria) {
            $row2[] = $criteria->description;
            $row2[] = '';
            $row2[] = '';

            $row3[] = 'Full Mark';
            $row3[] = 'Pass Mark';
            $row3[] = 'Secured Mark';
        }

        $rows = [$row1, $row2, $row3];

        $categoryStats = $this->computeCategoryRoleStats();

        foreach ($this->employees as $employee) {
            $latestAssessment = $employee->assessments->first();
            $savedCriteriaById = $latestAssessment
                ? $latestAssessment->criteria->keyBy('assessment_criteria_id')
                : null;

            $normLegacyCategoryMap = [];
            if ($latestAssessment && is_array($latestAssessment->domain_marks_by_category)) {
                foreach ($latestAssessment->domain_marks_by_category as $catName => $entry) {
                    if (is_array($entry)) {
                        $normLegacyCategoryMap[VendorDomainMarksHelper::normalizeText((string) $catName)] = $entry;
                    }
                }
            }

            // Detect per-category whether marks exist only at category level (legacy assessments).
            $catState = [];
            foreach ($this->orderedCriteria as $criteria) {
                $catName = trim((string) ($criteria->specificSkill?->skillCategory?->name ?? 'Uncategorized'));
                $normCat = VendorDomainMarksHelper::normalizeText($catName);
                if (! isset($catState[$normCat])) {
                    $catState[$normCat] = [
                        'has_criterion_secured' => false,
                        'slot_counter' => 0,
                        'legacy_entry' => $normLegacyCategoryMap[$normCat] ?? null,
                    ];
                }

                $savedDomain = $savedCriteriaById?->get($criteria->id)?->domain_marks_secured;
                if ($savedDomain !== null && $savedDomain !== '') {
                    $catState[$normCat]['has_criterion_secured'] = true;
                }
            }

            $line = [
                $employee->employee_ref_no ?: '',
                $employee->name ?: '',
                $this->isUnassignedSheet ? '' : (string) $this->jobRole->name,
            ];

            foreach ($this->orderedCriteria as $criteria) {
                $catName = trim((string) ($criteria->specificSkill?->skillCategory?->name ?? 'Uncategorized'));
                $normCat = VendorDomainMarksHelper::normalizeText($catName);
                $slotInCategory = $catState[$normCat]['slot_counter']++;

                $legacyEntry = $catState[$normCat]['legacy_entry'];
                $useLegacyFallback = ! $catState[$normCat]['has_criterion_secured']
                    && is_array($legacyEntry)
                    && isset($legacyEntry['secured'])
                    && is_numeric($legacyEntry['secured']);

                if ($useLegacyFallback) {
                    if ($slotInCategory === 0) {
                        $roleTotals = $categoryStats[$normCat] ?? ['full' => 0, 'pass' => 0];
                        $full = isset($legacyEntry['full_marks']) && is_numeric($legacyEntry['full_marks'])
                            ? max(0, (int) $legacyEntry['full_marks'])
                            : $roleTotals['full'];
                        $pass = isset($legacyEntry['pass_marks']) && is_numeric($legacyEntry['pass_marks'])
                            ? max(0, min($full, (int) $legacyEntry['pass_marks']))
                            : $roleTotals['pass'];
                        $secured = $this->formatCellNumber((float) $legacyEntry['secured']);

                        $line[] = $full;
                        $line[] = $pass;
                        $line[] = $secured;
                    } else {
                        $line[] = 0;
                        $line[] = 0;
                        $line[] = '';
                    }

                    continue;
                }

                $marks = VendorDomainMarksHelper::domainMarksForCriterion($criteria);
                $savedRow = $savedCriteriaById?->get($criteria->id);
                $savedDomain = $savedRow?->domain_marks_secured;

                $securedCell = '';
                if ($savedDomain !== null && $savedDomain !== '') {
                    $securedCell = $this->formatCellNumber((float) $savedDomain);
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
            'C' => 28,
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
            1 => ['font' => ['bold' => true, 'size' => 11]],
            2 => ['font' => ['bold' => true, 'size' => 10]],
            3 => ['font' => ['bold' => true, 'size' => 9]],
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
                $highestRow = max(3, $sheet->getHighestRow());

                // Merge ID, Employee Name, and Job Role headers vertically across header rows 1-3.
                $sheet->mergeCells('A1:A3');
                $sheet->mergeCells('B1:B3');
                $sheet->mergeCells('C1:C3');

                // Row 1: Merge each Skill Category across all of its criteria (typically 4 criteria = 12 cols).
                $colCursor = 4;
                foreach ($this->categoryRuns as $run) {
                    $span = $run['count'] * 3;
                    if ($span > 1) {
                        $startCol = Coordinate::stringFromColumnIndex($colCursor);
                        $endCol = Coordinate::stringFromColumnIndex($colCursor + $span - 1);
                        $sheet->mergeCells("{$startCol}1:{$endCol}1");
                    }
                    $colCursor += $span;
                }

                // Row 2: Merge each Assessment Criteria across its 3 columns (Full, Pass, Secured).
                for ($i = 0; $i < $criteriaCount; $i++) {
                    $startCol = Coordinate::stringFromColumnIndex(4 + ($i * 3));
                    $endCol = Coordinate::stringFromColumnIndex(6 + ($i * 3));
                    $sheet->mergeCells("{$startCol}2:{$endCol}2");
                }

                $sheet->getStyle("A1:{$lastColLetter}1")->applyFromArray([
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'C7D2FE'],
                    ],
                ]);

                if ($criteriaCount > 0) {
                    $sheet->getStyle("D2:{$lastColLetter}2")->applyFromArray([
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

                    $sheet->getStyle("D3:{$lastColLetter}3")->applyFromArray([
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
                        $sheet->getStyle("{$securedCol}3")->getFill()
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

                if ($highestRow >= 4 && $criteriaCount > 0) {
                    $sheet->getStyle("D4:{$lastColLetter}{$highestRow}")
                        ->getAlignment()
                        ->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $sheet->getRowDimension(1)->setRowHeight(28);
                $sheet->getRowDimension(2)->setRowHeight(52);
                $sheet->getRowDimension(3)->setRowHeight(22);
                $sheet->freezePane('D4');
            },
        ];
    }

    /**
     * @return list<array{name: string, norm: string, count: int}>
     */
    protected function buildCategoryRuns(): array
    {
        $runs = [];

        foreach ($this->orderedCriteria as $criteria) {
            $catName = trim((string) ($criteria->specificSkill?->skillCategory?->name ?? 'Uncategorized'));
            $norm = VendorDomainMarksHelper::normalizeText($catName);
            $lastIdx = count($runs) - 1;

            if ($lastIdx >= 0 && $runs[$lastIdx]['norm'] === $norm) {
                $runs[$lastIdx]['count']++;
            } else {
                $runs[] = [
                    'name' => $catName,
                    'norm' => $norm,
                    'count' => 1,
                ];
            }
        }

        return $runs;
    }

    /**
     * @return array<string, array{full: int, pass: int}>
     */
    protected function computeCategoryRoleStats(): array
    {
        $stats = [];

        foreach ($this->orderedCriteria as $criteria) {
            $catName = trim((string) ($criteria->specificSkill?->skillCategory?->name ?? 'Uncategorized'));
            $norm = VendorDomainMarksHelper::normalizeText($catName);
            $marks = VendorDomainMarksHelper::domainMarksForCriterion($criteria);

            $stats[$norm] ??= ['full' => 0, 'pass' => 0];
            $stats[$norm]['full'] += $marks['full_marks'];
            $stats[$norm]['pass'] += $marks['pass_marks'];
        }

        foreach ($stats as $norm => $item) {
            $stats[$norm]['pass'] = min($item['pass'], $item['full']);
        }

        return $stats;
    }

    protected function formatCellNumber(float $value): int|float
    {
        return $value == (int) $value ? (int) $value : round($value, 2);
    }
}
