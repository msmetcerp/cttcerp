<?php

namespace App\Observers;

use App\Models\Employee;
use Spatie\Permission\Models\Role;

class EmployeeObserver
{
    public function saved(Employee $employee): void
    {
        $user = $employee->user;

        if (!$user) {
            return;
        }

        $assessorRole = 'Skill Gap Assessor';
        $panelUserRole = 'panel_user';

        if ($employee->is_skill_gap_assessor) {
            $this->ensureRoleExists($assessorRole);

            if (!$user->hasRole($assessorRole)) {
                $user->assignRole($assessorRole);
            }
        } elseif ($user->hasRole($assessorRole)) {
            $user->removeRole($assessorRole);
        }

        if ($employee->is_skill_gap_assessor || $employee->is_skill_gap_faculty) {
            $this->ensureRoleExists($panelUserRole);

            if (!$user->hasRole($panelUserRole)) {
                $user->assignRole($panelUserRole);
            }
        }
    }

    protected function ensureRoleExists(string $name): void
    {
        Role::firstOrCreate([
            'name' => $name,
            'guard_name' => config('auth.defaults.guard', 'web'),
        ]);
    }
}
