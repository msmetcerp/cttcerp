<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class VendorEmployeeIdUpdateResultExport implements FromArray, WithHeadings, WithStyles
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
            'name',
            'employee_id',
            'vendor',
            'uploaded',
            'status',
            'reason',
            'previous_employee_id',
            'matched_employee',
        ];
    }

    public function array(): array
    {
        if ($this->results === []) {
            return [[
                '', '', '', '', 'No', 'Skipped', 'The uploaded file had no data rows.', '', '',
            ]];
        }

        return array_map(fn (array $r) => [
            $r['row'] ?? '',
            $r['name'] ?? '',
            $r['employee_id'] ?? '',
            $r['vendor'] ?? '',
            $r['uploaded'] ?? '',
            $r['status'] ?? '',
            $r['reason'] ?? '',
            $r['previous_employee_id'] ?? '',
            $r['matched_employee'] ?? '',
        ], $this->results);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
