<?php

namespace App\Console\Commands;

use App\Models\SkillGapAssessment;
use App\Models\VendorEmployee;
use App\Models\VendorSkillGapAssignment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class DedupeVendorEmployees extends Command
{
    protected $signature = 'employees:dedupe
        {--apply : Actually merge and delete duplicates. Without this flag the command only reports (dry-run).}
        {--scope=vendor : How duplicates are matched: "vendor" (same vendor + Employee ID) or "global" (same Employee ID anywhere).}';

    protected $description = 'Detect and safely merge duplicate vendor employees (same Employee ID) without losing linked data.';

    /**
     * Employee fields that should be back-filled onto the keeper from losers
     * when the keeper's value is empty. Never overwrites an existing value.
     *
     * @var list<string>
     */
    protected array $fillableFields = [
        'job_role_id', 'name', 'gate_pass_no', 'gender', 'basic_qualification',
        'grade', 'plant_area_location', 'department', 'designation', 'trade',
        'id_type', 'id_proof_no', 'phone_number', 'address', 'photo_path',
    ];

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
        DB::transaction(function () use ($keeper, $losers) {
            foreach ($losers as $loser) {
                // 1. Back-fill empty keeper fields from this loser (no overwrite).
                foreach ($this->fillableFields as $field) {
                    $keeperValue = $keeper->{$field};
                    $loserValue = $loser->{$field};

                    if ($this->isBlank($keeperValue) && ! $this->isBlank($loserValue)) {
                        $keeper->{$field} = $loserValue;
                    }
                }

                // 2. Move assessments to the keeper.
                SkillGapAssessment::where('vendor_employee_id', $loser->id)
                    ->update(['vendor_employee_id' => $keeper->id]);

                // 3. Move assignments, respecting the (vendor_employee_id, assessor_id) unique key.
                $loserAssignments = VendorSkillGapAssignment::where('vendor_employee_id', $loser->id)->get();

                foreach ($loserAssignments as $incoming) {
                    $existing = VendorSkillGapAssignment::where('vendor_employee_id', $keeper->id)
                        ->where('assessor_id', $incoming->assessor_id)
                        ->first();

                    if (! $existing) {
                        $incoming->update([
                            'vendor_employee_id' => $keeper->id,
                            'vendor_id' => $keeper->vendor_id,
                        ]);

                        continue;
                    }

                    // Collision: keep the stronger assignment, delete the weaker.
                    if ($this->assignmentScore($incoming) > $this->assignmentScore($existing)) {
                        $existing->delete();
                        $incoming->update([
                            'vendor_employee_id' => $keeper->id,
                            'vendor_id' => $keeper->vendor_id,
                        ]);
                    } else {
                        $incoming->delete();
                    }
                }

                // 4. Remove the now-empty duplicate employee.
                $loser->delete();
            }

            $keeper->save();
        });
    }

    protected function assignmentScore(VendorSkillGapAssignment $assignment): int
    {
        $statusRank = match ($assignment->status) {
            'completed' => 3,
            'released' => 2,
            'draft' => 1,
            default => 0,
        };

        return ($assignment->skill_gap_assessment_id ? 100 : 0) + $statusRank;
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
