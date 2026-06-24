<?php

namespace App\Imports;

use App\Models\Vendor;
use App\Models\VendorEmployee;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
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
     * Per-row outcome for the downloadable report.
     *
     * @var list<array<string, string>>
     */
    public array $results = [];

    /** @var array<int, array<string, string>> */
    protected array $inputByLine = [];

    /** @var array<int, array<string, string>> */
    protected array $outcomeByLine = [];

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

        // Load everything once and match in PHP so case / extra spaces /
        // non-breaking spaces never block a legitimate match.
        $allEmployees = VendorEmployee::query()->get();

        $byNameGlobal = [];   // normalizedName => [employees]
        $byNameVendor = [];   // vendorId => normalizedName => [employees]
        $refOwners = [];      // normalizedRef => [employeeId]

        foreach ($allEmployees as $employee) {
            $nName = $this->normalizeName((string) $employee->name);
            $byNameGlobal[$nName][] = $employee;
            $byNameVendor[$employee->vendor_id][$nName][] = $employee;

            $nRef = $this->normalizeRef((string) $employee->employee_ref_no);
            if ($nRef !== '') {
                $refOwners[$nRef][] = (int) $employee->id;
            }
        }

        $vendorCache = [];

        // ---- Pass 1: resolve each row to a single employee + desired ID ----
        $plans = [];                 // list of plan rows
        $planByEmployeeId = [];      // employeeId => plan
        $targetRefCounts = [];       // normalizedRef => count across the file

        foreach ($rows as $index => $row) {
            $line = $index + 2;

            if ($this->isEmptyRow($row)) {
                continue;
            }

            $name = $this->stringValue($row, 'name');
            $employeeId = $this->stringValue($row, 'employee_id');
            $sheetVendor = $this->stringValue($row, 'vendor');

            $this->inputByLine[$line] = [
                'name' => $name,
                'employee_id' => $employeeId,
                'vendor' => $chosenVendor ? (string) $chosenVendor->name : $sheetVendor,
            ];

            if ($name === '') {
                $this->errors[] = "Row {$line}: name is required.";
                $this->skip($line, 'Name is required.');

                continue;
            }

            if ($employeeId === '') {
                $this->errors[] = "Row {$line}: employee_id is required.";
                $this->skip($line, 'Employee ID is required.');

                continue;
            }

            $nName = $this->normalizeName($name);
            $employee = null;
            $reassignVendor = false;

            if ($chosenVendor) {
                $inVendor = $byNameVendor[$chosenVendor->id][$nName] ?? [];

                if (count($inVendor) === 1) {
                    $employee = $inVendor[0];
                } elseif (count($inVendor) > 1) {
                    $reason = '"' . $name . '" matches ' . count($inVendor) . ' employees under vendor "' . $chosenVendor->name . '".';
                    $this->ambiguous[] = "Row {$line}: {$reason}";
                    $this->skip($line, $reason);

                    continue;
                } else {
                    $global = $byNameGlobal[$nName] ?? [];

                    if (count($global) === 0) {
                        $reason = 'No employee named "' . $name . '" found.';
                        $this->notFound[] = "Row {$line}: {$reason}";
                        $this->skip($line, $reason);

                        continue;
                    }

                    if (count($global) > 1) {
                        $reason = '"' . $name . '" matches ' . count($global) . ' employees across vendors — cannot safely reassign.';
                        $this->ambiguous[] = "Row {$line}: {$reason}";
                        $this->skip($line, $reason);

                        continue;
                    }

                    $employee = $global[0];
                    $reassignVendor = (int) $employee->vendor_id !== (int) $chosenVendor->id;
                }
            } else {
                $list = $byNameGlobal[$nName] ?? [];

                if ($sheetVendor !== '') {
                    $vendor = $this->resolveVendor($sheetVendor, $vendorCache);

                    if (! $vendor) {
                        $reason = 'Vendor "' . $sheetVendor . '" not found.';
                        $this->errors[] = "Row {$line}: {$reason}";
                        $this->skip($line, $reason);

                        continue;
                    }

                    $list = $byNameVendor[$vendor->id][$nName] ?? [];
                }

                if (count($list) === 0) {
                    $reason = 'No employee named "' . $name . '"'
                        . ($sheetVendor !== '' ? ' for vendor "' . $sheetVendor . '"' : '') . '.';
                    $this->notFound[] = "Row {$line}: {$reason}";
                    $this->skip($line, $reason);

                    continue;
                }

                if (count($list) > 1) {
                    $reason = '"' . $name . '" matches ' . count($list) . ' employees'
                        . ($sheetVendor === '' ? ' — choose a vendor above or add a vendor column.' : ' for this vendor.');
                    $this->ambiguous[] = "Row {$line}: {$reason}";
                    $this->skip($line, $reason);

                    continue;
                }

                $employee = $list[0];
            }

            $employeeKey = (int) $employee->id;

            // Same employee targeted by two different rows → can't decide.
            if (isset($planByEmployeeId[$employeeKey])) {
                $reason = '"' . $name . '" was already matched on an earlier row.';
                $this->conflicts[] = "Row {$line}: {$reason}";
                $this->skip($line, $reason);

                continue;
            }

            $nRef = $this->normalizeRef($employeeId);

            $plan = [
                'employee' => $employee,
                'line' => $line,
                'newRef' => $employeeId,
                'newRefNorm' => $nRef,
                'reassign' => $reassignVendor,
            ];

            $plans[] = $plan;
            $planByEmployeeId[$employeeKey] = $plan;
            $targetRefCounts[$nRef] = ($targetRefCounts[$nRef] ?? 0) + 1;
        }

        // ---- Pass 2: validate ID conflicts, then apply ----
        DB::transaction(function () use ($plans, $planByEmployeeId, $targetRefCounts, $refOwners, $chosenVendor) {
            foreach ($plans as $plan) {
                $employee = $plan['employee'];
                $newRefNorm = $plan['newRefNorm'];
                $previousId = (string) $employee->employee_ref_no;
                $currentRefNorm = $this->normalizeRef($previousId);

                // The same Employee ID assigned to two different people in the file.
                if (($targetRefCounts[$newRefNorm] ?? 0) > 1) {
                    $reason = 'Employee ID "' . $plan['newRef'] . '" is assigned to multiple people in the file.';
                    $this->conflicts[] = "Row {$plan['line']}: {$reason}";
                    $this->skip($plan['line'], $reason, $employee, $previousId);

                    continue;
                }

                // Is anyone else currently holding this ID and NOT giving it up here?
                $blockingOwnerId = null;

                foreach ($refOwners[$newRefNorm] ?? [] as $ownerId) {
                    if ($ownerId === (int) $employee->id) {
                        continue;
                    }

                    $ownerPlan = $planByEmployeeId[$ownerId] ?? null;

                    // Owner is being changed to a different ID in this same file → it frees up.
                    if ($ownerPlan && $ownerPlan['newRefNorm'] !== $newRefNorm) {
                        continue;
                    }

                    $blockingOwnerId = $ownerId;
                    break;
                }

                if ($blockingOwnerId !== null) {
                    $holder = VendorEmployee::find($blockingOwnerId);
                    $reason = 'Employee ID "' . $plan['newRef'] . '" is already used by "'
                        . ($holder?->name ?? 'unknown') . '" (#' . $blockingOwnerId . ').';
                    $this->conflicts[] = "Row {$plan['line']}: {$reason}";
                    $this->skip($plan['line'], $reason, $employee, $previousId);

                    continue;
                }

                if (! $plan['reassign'] && $currentRefNorm === $newRefNorm) {
                    $this->unchanged++;
                    $this->setOutcome($plan['line'], 'Unchanged', 'No', 'Already up to date.', $employee, $previousId);

                    continue;
                }

                $attributes = ['employee_ref_no' => $plan['newRef']];
                $reason = 'Employee ID updated.';

                if ($plan['reassign'] && $chosenVendor) {
                    $attributes['vendor_id'] = $chosenVendor->id;
                    $this->vendorReassigned++;
                    $reason = 'Employee ID updated and reassigned to vendor "' . $chosenVendor->name . '".';
                }

                $employee->update($attributes);
                $this->updated++;
                $this->setOutcome($plan['line'], 'Updated', 'Yes', $reason, $employee, $previousId);
            }
        });

        $this->buildResults();
    }

    protected function buildResults(): void
    {
        $lines = array_keys($this->inputByLine);
        sort($lines);

        foreach ($lines as $line) {
            $input = $this->inputByLine[$line];
            $outcome = $this->outcomeByLine[$line] ?? [
                'status' => 'Skipped',
                'uploaded' => 'No',
                'reason' => 'Not processed.',
                'matched_name' => '',
                'previous_id' => '',
            ];

            $this->results[] = [
                'row' => (string) $line,
                'name' => $input['name'],
                'employee_id' => $input['employee_id'],
                'vendor' => $input['vendor'],
                'uploaded' => $outcome['uploaded'],
                'status' => $outcome['status'],
                'reason' => $outcome['reason'],
                'previous_employee_id' => $outcome['previous_id'],
                'matched_employee' => $outcome['matched_name'],
            ];
        }
    }

    protected function skip(int $line, string $reason, ?VendorEmployee $employee = null, ?string $previousId = null): void
    {
        $this->skipped++;
        $this->setOutcome($line, 'Skipped', 'No', $reason, $employee, $previousId);
    }

    protected function setOutcome(
        int $line,
        string $status,
        string $uploaded,
        string $reason,
        ?VendorEmployee $employee = null,
        ?string $previousId = null
    ): void {
        $this->outcomeByLine[$line] = [
            'status' => $status,
            'uploaded' => $uploaded,
            'reason' => $reason,
            'matched_name' => $employee?->name ?? '',
            'previous_id' => $previousId ?? '',
        ];
    }

    protected function resolveVendor(string $vendorName, array &$cache): ?Vendor
    {
        $key = $this->normalizeName($vendorName);

        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }

        $vendor = Vendor::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [$key])
            ->first();

        return $cache[$key] = $vendor;
    }

    protected function isEmptyRow(Collection $row): bool
    {
        return $row->filter(fn ($value) => trim((string) $value) !== '')->isEmpty();
    }

    protected function stringValue(Collection $row, string $key): string
    {
        return trim((string) ($row[$key] ?? ''));
    }

    /**
     * Lower-case, strip non-breaking spaces and collapse all whitespace so that
     * casing and stray spaces never prevent a match.
     */
    protected function normalizeName(string $value): string
    {
        $value = str_replace(["\xc2\xa0", "\xe2\x80\xaf"], ' ', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return mb_strtolower(trim($value));
    }

    protected function normalizeRef(string $value): string
    {
        $value = str_replace(["\xc2\xa0", "\xe2\x80\xaf"], ' ', $value);
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return mb_strtolower(trim($value));
    }
}
