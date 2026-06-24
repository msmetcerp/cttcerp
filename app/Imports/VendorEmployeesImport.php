<?php

namespace App\Imports;

use App\Models\JobRole;
use App\Models\Vendor;
use App\Models\VendorEmployee;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class VendorEmployeesImport implements ToCollection, WithHeadingRow
{
    public int $created = 0;

    public int $updated = 0;

    public int $skipped = 0;

    /** @var list<string> */
    public array $errors = [];

    /** @var list<string> */
    public array $duplicates = [];

    /** @var array<string, int> map of lower-cased employee id => first row seen */
    protected array $seenRefNos = [];

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $line = $index + 2;

            if ($this->isEmptyRow($row)) {
                continue;
            }

            $vendorName = $this->stringValue($row, 'vendor');

            if ($vendorName === '') {
                $this->errors[] = "Row {$line}: vendor is required.";
                $this->skipped++;

                continue;
            }

            $vendor = Vendor::query()
                ->whereRaw('LOWER(name) = ?', [strtolower($vendorName)])
                ->first();

            if (!$vendor) {
                $this->errors[] = "Row {$line}: vendor \"{$vendorName}\" not found.";
                $this->skipped++;

                continue;
            }

            $name = $this->stringValue($row, 'name');

            if ($name === '') {
                $this->errors[] = "Row {$line}: name is required.";
                $this->skipped++;

                continue;
            }

            $refNo = $this->stringValue($row, 'employee_ref_no');

            if ($refNo === '') {
                $this->errors[] = "Row {$line}: Employee ID is required.";
                $this->skipped++;

                continue;
            }

            $refKey = strtolower($refNo);

            // Duplicate within the uploaded file.
            if (isset($this->seenRefNos[$refKey])) {
                $this->duplicates[] = "Row {$line}: Employee ID \"{$refNo}\" ({$name}) is repeated in the file (first seen at row {$this->seenRefNos[$refKey]}).";
                $this->skipped++;

                continue;
            }

            $this->seenRefNos[$refKey] = $line;

            // Duplicate against an employee already in the system.
            if (VendorEmployee::query()->whereRaw('LOWER(employee_ref_no) = ?', [$refKey])->exists()) {
                $this->duplicates[] = "Row {$line}: Employee ID \"{$refNo}\" ({$name}) already exists in the system.";
                $this->skipped++;

                continue;
            }

            $jobRoleId = $this->resolveJobRoleId($this->stringValue($row, 'job_role'));

            VendorEmployee::create([
                'vendor_id' => $vendor->id,
                'job_role_id' => $jobRoleId,
                'employee_ref_no' => $refNo,
                'name' => $name,
                'gate_pass_no' => $this->nullableString($row, 'gate_pass_no'),
                'gender' => $this->nullableString($row, 'gender'),
                'basic_qualification' => $this->nullableString($row, 'basic_qualification'),
                'grade' => $this->nullableString($row, 'grade'),
                'plant_area_location' => $this->nullableString($row, 'plant_area_location'),
                'department' => $this->nullableString($row, 'department'),
                'designation' => $this->nullableString($row, 'designation'),
                'trade' => $this->nullableString($row, 'trade'),
                'id_type' => $this->nullableString($row, 'id_type'),
                'id_proof_no' => $this->nullableString($row, 'id_proof_no'),
                'phone_number' => $this->nullableString($row, 'phone_number'),
                'address' => $this->nullableString($row, 'address'),
            ]);

            $this->created++;
        }
    }

    protected function resolveJobRoleId(string $jobRoleName): ?int
    {
        if ($jobRoleName === '') {
            return null;
        }

        return JobRole::query()
            ->whereRaw('LOWER(name) = ?', [strtolower($jobRoleName)])
            ->value('id');
    }

    protected function isEmptyRow(Collection $row): bool
    {
        return $row->filter(fn ($value) => trim((string) $value) !== '')->isEmpty();
    }

    protected function stringValue(Collection $row, string $key): string
    {
        return trim((string) ($row[$key] ?? ''));
    }

    protected function nullableString(Collection $row, string $key): ?string
    {
        $value = $this->stringValue($row, $key);

        return $value === '' ? null : $value;
    }
}
