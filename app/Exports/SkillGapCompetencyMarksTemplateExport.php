<?php

namespace App\Exports;

use App\Models\SkillGapAssessment;
use App\Models\VendorEmployee;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class SkillGapCompetencyMarksTemplateExport implements FromArray, WithHeadings, WithStyles
{
    public function headings(): array
    {
        return [
            'employee_id',
            'marks',
        ];
    }

    public function array(): array
    {
        $employees = VendorEmployee::query()
            ->whereNotNull('employee_ref_no')
            ->where('employee_ref_no', '!=', '')
            ->whereHas('assessments')
            ->orderBy('name')
            ->get();

        if ($employees->isEmpty()) {
            return [
                ['EMP0001', '75'],
            ];
        }

        return $employees->map(function (VendorEmployee $employee): array {
            $assessment = SkillGapAssessment::query()
                ->where('vendor_employee_id', $employee->id)
                ->orderByRaw("CASE WHEN status = ? THEN 0 ELSE 1 END", [SkillGapAssessment::STATUS_DRAFT])
                ->orderByDesc('updated_at')
                ->first();

            $marks = $assessment?->competency_marks;

            return [
                $employee->employee_ref_no,
                $marks !== null ? rtrim(rtrim((string) $marks, '0'), '.') : '',
            ];
        })->all();
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
