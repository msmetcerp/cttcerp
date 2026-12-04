<?php

namespace App\Exports;

use App\Models\JobRole;
use App\Support\JobRoleCriteriaOrdering;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class JobRoleMarksSheetExport implements FromArray, WithColumnWidths, WithEvents, WithStrictNullComparison, WithStyles, WithTitle
{
    /** @var Collection<int, \App\Models\AssessmentCriteria> */
    protected Collection $orderedCriteria;

    public function __construct(
        protected JobRole $jobRole,
        protected string $sheetTitle,
    ) {
        $this->orderedCriteria = JobRoleCriteriaOrdering::orderedCriteria($this->jobRole);
    }

    public function title(): string
    {
        return $this->sheetTitle;
    }

    public function array(): array
    {
        $rows = [
            [$this->jobRole->name, 'Operational Competency', '', 'Domain Knowledge', ''],
            ['', 'Full Mark', 'Pass Mark', 'Full Mark', 'Pass Mark'],
        ];

        foreach ($this->orderedCriteria as $criteria) {
            $rows[] = [
                trim((string) $criteria->description) !== '' ? (string) $criteria->description : ('Criteria #' . $criteria->id),
                (int) ($criteria->pivot->max_marks ?? $criteria->max_marks ?? 0),
                (int) ($criteria->pivot->pass_marks ?? $criteria->pass_marks ?? 0),
                (int) ($criteria->pivot->domain_max_marks ?? 0),
                (int) ($criteria->pivot->domain_pass_marks ?? 0),
            ];
        }

        return $rows;
    }

    /**
     * @return array<string, int|float>
     */
    public function columnWidths(): array
    {
        return [
            'A' => 65,
            'B' => 15,
            'C' => 15,
            'D' => 15,
            'E' => 15,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true, 'size' => 11]],
            2 => ['font' => ['bold' => true, 'size' => 10]],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $highestRow = max(2, $sheet->getHighestRow());

                $sheet->mergeCells('A1:A2');
                $sheet->mergeCells('B1:C1');
                $sheet->mergeCells('D1:E1');

                $sheet->getStyle('A1:A2')->applyFromArray([
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'wrapText' => true,
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'FEF3C7'],
                    ],
                ]);

                $sheet->getStyle('B1:C2')->applyFromArray([
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'DBEAFE'],
                    ],
                ]);

                $sheet->getStyle('D1:E2')->applyFromArray([
                    'alignment' => [
                        'horizontal' => Alignment::HORIZONTAL_CENTER,
                        'vertical' => Alignment::VERTICAL_CENTER,
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => 'DCFCE7'],
                    ],
                ]);

                $sheet->getStyle("A1:E{$highestRow}")->applyFromArray([
                    'borders' => [
                        'allBorders' => [
                            'borderStyle' => Border::BORDER_THIN,
                            'color' => ['rgb' => 'CBD5E1'],
                        ],
                    ],
                ]);

                if ($highestRow >= 3) {
                    $sheet->getStyle("A3:A{$highestRow}")->getAlignment()->setWrapText(true);
                    $sheet->getStyle("B3:E{$highestRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                }

                $sheet->getRowDimension(1)->setRowHeight(26);
                $sheet->getRowDimension(2)->setRowHeight(22);
                $sheet->freezePane('B3');
            },
        ];
    }
}
