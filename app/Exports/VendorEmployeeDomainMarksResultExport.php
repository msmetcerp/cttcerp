<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class VendorEmployeeDomainMarksResultExport implements FromArray, WithHeadings, WithStyles
{
    /**
     * @param  list<array<string, string>>  $results
     */
    public function __construct(protected array $results)
    {
    }

    public function headings(): array
    {
        return [
            'row',
            'employee_id',
            'employee_name',
            'job_role',
            'uploaded',
            'status',
            'reason',
            'assessment_id',
            'previous_domain_marks',
            'new_domain_marks',
            'competency_evaluation',
        ];
    }

    public function array(): array
    {
        if ($this->results === []) {
            return [[
                '', '', '', '', 'No', 'Skipped', 'The uploaded file had no data rows.', '', '', '', '',
            ]];
        }

        return array_map(fn (array $row) => [
            $row['row'] ?? '',
            $row['employee_id'] ?? '',
            $row['employee_name'] ?? '',
            $row['job_role'] ?? '',
            $row['uploaded'] ?? '',
            $row['status'] ?? '',
            $row['reason'] ?? '',
            $row['assessment_id'] ?? '',
            $row['previous_domain_marks'] ?? '',
            $row['new_domain_marks'] ?? '',
            $row['competency_evaluation'] ?? '',
        ], $this->results);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
