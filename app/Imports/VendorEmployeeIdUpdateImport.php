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

    public int $vendorReassigned = 0;

    /** @var list<string> */
    public array $notFound = [];

    /** @var list<string> */
    public array $ambiguous = [];

    /** @var list<string> */
    public array $conflicts = [];

    /** @var list<string> */
    public array $errors = [];

    /**
     * When set, updates are scoped to this vendor and matched employees that
     * belong to another vendor (or none) are reassigned to it.
     */
    public function __construct(protected ?int $vendorId = null)
    {
    }

    public function collection(Collection $rows): void
    {
        $chosenVendor = $this->vendorId
            ? Vendor::query()->find($this->vendorId)
            : null;

        foreach ($rows as $index => $row) {
            $line = $index + 2;

            if ($this->isEmptyRow($row)) {
                continue;
            }

            $name = $this->stringValue($row, 'name');
            $employeeId = $this->stringValue($row, 'employee_id');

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

            $employee = $chosenVendor
                ? $this->resolveWithChosenVendor($line, $name, $chosenVendor)
                : $this->resolveWithSheetVendor($line, $name, $this->stringValue($row, 'vendor'));

            if (! $employee) {
                continue;
            }

            $reassignVendor = $chosenVendor && (int) $employee->vendor_id !== (int) $chosenVendor->id;

            // Already correct (and no vendor change needed) — nothing to do.
            if (! $reassignVendor
                && strcasecmp(trim((string) $employee->employee_ref_no), $employeeId) === 0) {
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

            $attributes = ['employee_ref_no' => $employeeId];

            if ($reassignVendor) {
                $attributes['vendor_id'] = $chosenVendor->id;
                $this->vendorReassigned++;
            }

            $employee->update($attributes);
            $this->updated++;
        }
    }

    /**
     * Vendor chosen in the dropdown: match within that vendor first; otherwise
     * fall back to a unique name match and reassign that employee to the vendor.
     */
    protected function resolveWithChosenVendor(int $line, string $name, Vendor $vendor): ?VendorEmployee
    {
        $inVendor = VendorEmployee::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($name)])
            ->where('vendor_id', $vendor->id)
            ->get();

        if ($inVendor->count() === 1) {
            return $inVendor->first();
        }

        if ($inVendor->count() > 1) {
            $this->ambiguous[] = "Row {$line}: \"{$name}\" matches {$inVendor->count()} employees under vendor \"{$vendor->name}\".";
            $this->skipped++;

            return null;
        }

        // Not under the chosen vendor — try to find them elsewhere by name.
        $global = VendorEmployee::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($name)])
            ->get();

        if ($global->isEmpty()) {
            $this->notFound[] = "Row {$line}: no employee named \"{$name}\" found.";
            $this->skipped++;

            return null;
        }

        if ($global->count() > 1) {
            $this->ambiguous[] = "Row {$line}: \"{$name}\" matches {$global->count()} employees across vendors — cannot safely reassign.";
            $this->skipped++;

            return null;
        }

        // Unique match elsewhere — will be moved to the chosen vendor.
        return $global->first();
    }

    /**
     * No dropdown vendor: optionally narrow by the sheet's vendor column.
     */
    protected function resolveWithSheetVendor(int $line, string $name, string $vendorName): ?VendorEmployee
    {
        $query = VendorEmployee::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower($name)]);

        if ($vendorName !== '') {
            $vendor = Vendor::query()
                ->whereRaw('LOWER(name) = ?', [strtolower($vendorName)])
                ->first();

            if (! $vendor) {
                $this->errors[] = "Row {$line}: vendor \"{$vendorName}\" not found.";
                $this->skipped++;

                return null;
            }

            $query->where('vendor_id', $vendor->id);
        }

        $matches = $query->get();

        if ($matches->isEmpty()) {
            $this->notFound[] = "Row {$line}: no employee named \"{$name}\""
                . ($vendorName !== '' ? " for vendor \"{$vendorName}\"" : '') . '.';
            $this->skipped++;

            return null;
        }

        if ($matches->count() > 1) {
            $this->ambiguous[] = "Row {$line}: \"{$name}\" matches {$matches->count()} employees"
                . ($vendorName === '' ? ' — choose a vendor above or add a vendor column.' : ' for this vendor.');
            $this->skipped++;

            return null;
        }

        return $matches->first();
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
