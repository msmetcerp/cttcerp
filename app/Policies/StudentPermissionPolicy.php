<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StudentPermission;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class StudentPermissionPolicy
{
    use HandlesAuthorization;

    public function before(User $user, string $ability): ?bool
    {
        if ($user->hasRole(['super_admin', 'Director', 'director', 'Super Admin'])) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:StudentPermission');
    }

    public function view(User $user, StudentPermission $permission): bool
    {
        if (! $user->can('View:StudentPermission')) {
            return false;
        }

        if ($user->hasRole(['attendance_admin', 'management_principal', 'security_guard'])) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $allocation = $permission->student?->activeAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;

            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        if ($user->hasRole('assistant_warden')) {
            return $permission->student?->activeAllocation?->bed?->room?->floor?->warden_id === $user->id;
        }

        if ($user->hasRole('student')) {
            return $permission->student?->user_id === $user->id;
        }

        if ($user->hasRole('parent')) {
            return $user->isParentOf($permission->student_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:StudentPermission');
    }

    public function update(User $user, StudentPermission $permission): bool
    {
        if (! $user->can('Update:StudentPermission')) {
            return false;
        }

        if ($user->hasRole('attendance_admin')) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $allocation = $permission->student?->activeAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;

            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        return false;
    }

    public function approve(User $user, StudentPermission $permission): bool
    {
        if (! $user->can('Approve:StudentPermission')) {
            return false;
        }

        if ($user->hasRole('attendance_admin')) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $allocation = $permission->student?->activeAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;

            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        if ($user->hasRole('assistant_warden')) {
            return $permission->permission_type === 'DAY_OUTING'
                && $permission->student?->activeAllocation?->bed?->room?->floor?->warden_id === $user->id;
        }

        return false;
    }

    public function reject(User $user, StudentPermission $permission): bool
    {
        return $this->approve($user, $permission) && $user->can('Reject:StudentPermission');
    }

    public function delete(User $user, StudentPermission $permission): bool
    {
        return $user->can('Delete:StudentPermission');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:StudentPermission');
    }
}
