<?php

namespace App\Exports;

use App\Models\JobRole;
use App\Support\JobRoleBulkMarksHelper;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class JobRoleMarksTemplateExport implements WithMultipleSheets
{
    /**
     * @param  Collection<int, JobRole>  $jobRoles
     */
    public function __construct(
        protected Collection $jobRoles,
    ) {}

    /**
     * @return list<JobRoleMarksSheetExport>
     */
    public function sheets(): array
    {
        $usedTitles = [];
        $sheets = [];

        foreach ($this->jobRoles as $jobRole) {
            $title = JobRoleBulkMarksHelper::uniqueSheetTitle(
                (string) $jobRole->name,
                (int) $jobRole->id,
                $usedTitles
            );

            $sheets[] = new JobRoleMarksSheetExport($jobRole, $title);
        }

        return $sheets;
    }
}
