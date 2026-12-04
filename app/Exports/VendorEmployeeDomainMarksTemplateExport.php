<?php

namespace App\Exports;

use App\Models\JobRole;
use App\Models\Vendor;
use App\Models\VendorEmployee;
use App\Support\JobRoleBulkMarksHelper;
use App\Support\VendorDomainMarksHelper;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class VendorEmployeeDomainMarksTemplateExport implements WithMultipleSheets
{
    public function __construct(
        protected Vendor $vendor,
    ) {}

    /**
     * @return list<VendorEmployeeDomainMarksSheetExport>
     */
    public function sheets(): array
    {
        $employees = VendorEmployee::query()
            ->with([
                'jobRole',
                'assessments' => fn ($query) => $query
                    ->with(['jobRole', 'criteria'])
                    ->orderByDesc('updated_at')
                    ->orderByDesc('id'),
            ])
            ->where('vendor_id', $this->vendor->id)
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        /** @var array<int, Collection<int, VendorEmployee>> $employeesByRoleId */
        $employeesByRoleId = [];
        $unassignedEmployees = collect();

        /** @var array<int, JobRole> $rolesById */
        $rolesById = [];

        foreach (JobRoleBulkMarksHelper::resolveJobRolesForVendor($this->vendor->id) as $role) {
            $rolesById[(int) $role->id] = $role;
        }

        foreach ($employees as $employee) {
            $assignedRole = $employee->jobRole;

            if (! $assignedRole) {
                foreach ($employee->assessments as $assessmentItem) {
                    $resolvedRole = $assessmentItem->jobRole
                        ?? VendorDomainMarksHelper::inferJobRoleFromCriteria($assessmentItem);
                    if ($resolvedRole) {
                        $assignedRole = $resolvedRole;
                        break;
                    }
                }
            }

            if ($assignedRole) {
                $roleId = (int) $assignedRole->id;
                $rolesById[$roleId] ??= $assignedRole;
                $employeesByRoleId[$roleId] ??= collect();
                $employeesByRoleId[$roleId]->push($employee);
            } else {
                $unassignedEmployees->push($employee);
            }
        }

        $roles = collect($rolesById)
            ->filter(fn (JobRole $role): bool => VendorDomainMarksHelper::orderedCriteriaForJobRole($role)->isNotEmpty())
            ->sortBy([
                fn (JobRole $a, JobRole $b): int => strcasecmp((string) $a->name, (string) $b->name),
                fn (JobRole $a, JobRole $b): int => $a->id <=> $b->id,
            ])
            ->values();

        $usedTitles = [];
        $sheets = [];

        foreach ($roles as $role) {
            $title = JobRoleBulkMarksHelper::uniqueSheetTitle(
                (string) $role->name,
                (int) $role->id,
                $usedTitles
            );

            $sheets[] = new VendorEmployeeDomainMarksSheetExport(
                jobRole: $role,
                employees: $employeesByRoleId[(int) $role->id] ?? collect(),
                sheetTitle: $title,
                isUnassignedSheet: false,
            );
        }

        if ($unassignedEmployees->isNotEmpty()) {
            $fallbackRole = $roles->first()
                ?? JobRole::query()->has('assessmentCriterias')->orderBy('id')->first();

            if ($fallbackRole) {
                $title = JobRoleBulkMarksHelper::uniqueSheetTitle('Unassigned', 0, $usedTitles);

                $sheets[] = new VendorEmployeeDomainMarksSheetExport(
                    jobRole: $fallbackRole,
                    employees: $unassignedEmployees,
                    sheetTitle: $title,
                    isUnassignedSheet: true,
                );
            }
        }

        return $sheets;
    }
}
