<?php

namespace App\Console\Commands;

use App\Models\SkillGapAssessment;
use App\Models\VendorEmployee;
use App\Models\VendorSkillGapAssignment;
use App\Support\VendorEmployeeMerger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DedupeVendorEmployees extends Command
{
    protected $signature = 'employees:dedupe
        {--apply : Actually merge and delete duplicates. Without this flag the command only reports (dry-run).}
        {--scope=vendor : How duplicates are matched: "vendor" (same vendor + Employee ID) or "global" (same Employee ID anywhere).}';

    protected $description = 'Detect and safely merge duplicate vendor employees (same Employee ID) without losing linked data.';

    public function handle(): int
    {
        $scope = $this->option('scope') === 'global' ? 'global' : 'vendor';
        $apply = (bool) $this->option('apply');

        $this->info(sprintf(
            'Mode: %s  |  Scope: %s',
            $apply ? 'APPLY (changes will be written)' : 'DRY-RUN (no changes)',
            $scope
        ));
        $this->newLine();

        $groups = $this->findDuplicateGroups($scope);

        if ($groups->isEmpty()) {
            $this->info('No duplicate employees found. Nothing to do.');

            return self::SUCCESS;
        }

        $this->warn($groups->count() . ' duplicate group(s) found.');
        $this->newLine();

        $mergedCount = 0;
        $deletedCount = 0;

        foreach ($groups as $group) {
            $employees = $this->employeesForGroup($scope, $group);

            if ($employees->count() < 2) {
                continue;
            }

            $keeper = $this->pickKeeper($employees);
            $losers = $employees->reject(fn ($e) => $e->id === $keeper->id)->values();

            $this->line("<fg=cyan>Employee ID:</> {$keeper->employee_ref_no}  <fg=gray>(vendor #{$keeper->vendor_id})</>");
            $this->line("  Keeper: #{$keeper->id} \"{$keeper->name}\" "
                . "[assessments: {$this->assessmentCount($keeper->id)}, assignments: {$this->assignmentCount($keeper->id)}]");

            foreach ($losers as $loser) {
                $this->line("  Merge & remove: #{$loser->id} \"{$loser->name}\" "
                    . "[assessments: {$this->assessmentCount($loser->id)}, assignments: {$this->assignmentCount($loser->id)}]");
            }

            if ($apply) {
                $this->mergeGroup($keeper, $losers);
                $mergedCount++;
                $deletedCount += $losers->count();
            }

            $this->newLine();
        }

        if (! $apply) {
            $this->newLine();
            $this->info('Dry-run complete. No data was changed.');
            $this->comment('Review the report above, then run with --apply to perform the merge.');

            return self::SUCCESS;
        }

        $this->info("Done. Merged {$mergedCount} group(s), removed {$deletedCount} duplicate record(s).");

        $remaining = $this->findDuplicateGroups($scope);
        if ($remaining->isEmpty()) {
            $this->info('Verification: no duplicate groups remain.');
        } else {
            $this->warn('Verification: ' . $remaining->count() . ' group(s) still remain — please re-run.');
        }

        return self::SUCCESS;
    }

    protected function findDuplicateGroups(string $scope)
    {
        $query = DB::table('vendor_employees')
            ->whereNotNull('employee_ref_no')
            ->where('employee_ref_no', '!=', '')
            ->havingRaw('COUNT(*) > 1');

        if ($scope === 'global') {
            return $query
                ->selectRaw('LOWER(TRIM(employee_ref_no)) as ref, COUNT(*) as c')
                ->groupBy('ref')
                ->get();
        }

        return $query
            ->selectRaw('vendor_id, LOWER(TRIM(employee_ref_no)) as ref, COUNT(*) as c')
            ->groupBy('vendor_id', 'ref')
            ->get();
    }

    protected function employeesForGroup(string $scope, object $group)
    {
        $query = VendorEmployee::query()
            ->whereRaw('LOWER(TRIM(employee_ref_no)) = ?', [$group->ref]);

        if ($scope === 'vendor') {
            $query->where('vendor_id', $group->vendor_id);
        }

        return $query->orderBy('id')->get();
    }

    protected function pickKeeper($employees)
    {
        return $employees
            ->sortBy([
                fn ($e) => -($this->assessmentCount($e->id) + $this->assignmentCount($e->id)),
                fn ($e) => $e->id,
            ])
            ->first();
    }

    protected function mergeGroup(VendorEmployee $keeper, $losers): void
    {
        VendorEmployeeMerger::merge($keeper, $losers);
    }

    protected function assessmentCount(int $employeeId): int
    {
        return SkillGapAssessment::where('vendor_employee_id', $employeeId)->count();
    }

    protected function assignmentCount(int $employeeId): int
    {
        return VendorSkillGapAssignment::where('vendor_employee_id', $employeeId)->count();
    }

    protected function isBlank($value): bool
    {
        return $value === null || trim((string) $value) === '';
    }
}
