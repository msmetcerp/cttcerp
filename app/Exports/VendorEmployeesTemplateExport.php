<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class VendorEmployeesTemplateExport implements FromArray, WithHeadings, WithStyles
{
    public function headings(): array
    {
        return [
            'vendor',
            'job_role',
            'employee_ref_no',
            'name',
            'gate_pass_no',
            'gender',
            'basic_qualification',
            'grade',
            'plant_area_location',
            'department',
            'designation',
            'trade',
            'id_type',
            'id_proof_no',
            'phone_number',
            'address',
        ];
    }

    public function array(): array
    {
        return [
            [
                'Lizmontagens India Private Limited',
                'Welder',
                'EMP0001',
                'John Doe',
                'GP-001',
                'Male',
                'ITI',
                'A',
                'Plant A',
                'Production',
                'Technician',
                'Fitter',
                'Aadhaar',
                '1234-5678-9012',
                '9876543210',
                'Sample address line',
            ],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
