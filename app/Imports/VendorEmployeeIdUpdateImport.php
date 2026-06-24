<?php

namespace App\Imports;

use App\Models\Vendor;
use App\Models\VendorEmployee;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class VendorEmployeeIdUpdateImport implements ToCollection, WithHeadingRow
{
    public int $updated = 0;

    public int $unchanged = 0;

    public int $skipped = 0;

    /** @var list<string> */
    public array $notFound = [];

    /** @var list<string> */
    public array $ambiguous = [];

    /** @var list<string> */
    public array $conflicts = [];

    /** @var list<string> */
    public array $errors = [];

    public function collection(Collection $rows): void
    {
        foreach ($rows as $index => $row) {
            $line = $index + 2;

            if ($this->isEmptyRow($row)) {
                continue;
            }

            $name = $this->stringValue($row, 'name');
            $employeeId = $this->stringValue($row, 'employee_id');
            $vendorName = $this->stringValue($row, 'vendor');

            if ($name === '') {
                $this->errors[] = "Row {$line}: name is required.";
                $this->skipped++;

                continue;
            }

            if ($employeeId === '') {
                $this->errors[] = "Row {$line}: employee_id is required.";
                $this->skipped++;

                continue;
            }

            $query = VendorEmployee::query()
                ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($name)]);

            if ($vendorName !== '') {
                $vendor = Vendor::query()
                    ->whereRaw('LOWER(name) = ?', [strtolower($vendorName)])
                    ->first();

                if (! $vendor) {
                    $this->errors[] = "Row {$line}: vendor \"{$vendorName}\" not found.";
                    $this->skipped++;

                    continue;
                }

                $query->where('vendor_id', $vendor->id);
            }

            $matches = $query->get();

            if ($matches->isEmpty()) {
                $this->notFound[] = "Row {$line}: no employee named \"{$name}\""
                    . ($vendorName !== '' ? " for vendor \"{$vendorName}\"" : '') . '.';
                $this->skipped++;

                continue;
            }

            if ($matches->count() > 1) {
                $this->ambiguous[] = "Row {$line}: \"{$name}\" matches {$matches->count()} employees"
                    . ($vendorName === '' ? ' — add a vendor column to identify the right one.' : ' for this vendor.');
                $this->skipped++;

                continue;
            }

            $employee = $matches->first();

            // Already correct — nothing to do.
            if (strcasecmp(trim((string) $employee->employee_ref_no), $employeeId) === 0) {
                $this->unchanged++;

                continue;
            }

            // Ensure the new Employee ID is not already taken by someone else.
            $conflict = VendorEmployee::query()
                ->whereRaw('LOWER(TRIM(employee_ref_no)) = ?', [strtolower($employeeId)])
                ->where('id', '!=', $employee->id)
                ->first();

            if ($conflict) {
                $this->conflicts[] = "Row {$line}: Employee ID \"{$employeeId}\" is already used by \"{$conflict->name}\" (#{$conflict->id}).";
                $this->skipped++;

                continue;
            }

            $employee->update(['employee_ref_no' => $employeeId]);
            $this->updated++;
        }
    }

    protected function isEmptyRow(Collection $row): bool
    {
        return $row->filter(fn ($value) => trim((string) $value) !== '')->isEmpty();
    }

    protected function stringValue(Collection $row, string $key): string
    {
        return trim((string) ($row[$key] ?? ''));
    }
}
