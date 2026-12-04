<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HostelAttendance;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class HostelAttendancePolicy
{
    use HandlesAuthorization;

    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole(['super_admin', 'Director', 'Super Admin'])) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:HostelAttendance');
    }

    public function view(User $user, HostelAttendance $attendance): bool
    {
        if (! $user->can('View:HostelAttendance')) {
            return false;
        }

        // Warden sees attendance for students in their assigned building/floor
        if ($user->hasRole('hostel_warden')) {
            $buildingWarden = $attendance->allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $attendance->allocation?->bed?->room?->floor?->warden_id;
            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        // Student sees own attendance
        if ($user->hasRole('student')) {
            return $attendance->student?->user_id === $user->id;
        }

        // Parent sees verified ward's attendance
        if ($user->hasRole('parent')) {
            return $user->isParentOf($attendance->student_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HostelAttendance');
    }

    public function update(User $user, HostelAttendance $attendance): bool
    {
        if (! $user->can('Update:HostelAttendance')) {
            return false;
        }

        if ($user->hasRole('hostel_warden')) {
            $buildingWarden = $attendance->allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $attendance->allocation?->bed?->room?->floor?->warden_id;
            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        return true;
    }

    public function delete(User $user, HostelAttendance $attendance): bool
    {
        return $user->can('Delete:HostelAttendance');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:HostelAttendance');
    }
}
