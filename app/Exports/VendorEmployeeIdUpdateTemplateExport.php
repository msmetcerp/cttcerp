<?php

namespace App\Exports;

use App\Models\VendorEmployee;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class VendorEmployeeIdUpdateTemplateExport implements FromArray, WithHeadings, WithStyles
{
    public function headings(): array
    {
        return [
            'name',
            'employee_id',
            'vendor',
        ];
    }

    public function array(): array
    {
        $employees = VendorEmployee::query()
            ->with('vendor')
            ->orderBy('name')
            ->get();

        if ($employees->isEmpty()) {
            return [
                ['John Doe', 'EMP0001', 'Lizmontagens India Private Limited'],
            ];
        }

        return $employees->map(fn (VendorEmployee $employee) => [
            $employee->name,
            $employee->employee_ref_no,
            $employee->vendor?->name,
        ])->all();
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
