<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AttendanceDevice;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AttendanceDevicePolicy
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
        return $user->can('ViewAny:AttendanceDevice');
    }

    public function view(User $user, AttendanceDevice $device): bool
    {
        if (! $user->can('View:AttendanceDevice')) {
            return false;
        }

        if ($user->hasRole(['attendance_admin', 'management_principal', 'assistant_warden'])) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            if ($device->hostel_building_id !== null) {
                $building = $device->hostelBuilding;

                return $building !== null && (
                    $building->warden_id === $user->id
                    || $building->floors()->where('warden_id', $user->id)->exists()
                );
            }

            return $device->user?->student?->activeAllocation?->bed?->room?->floor?->building?->warden_id === $user->id;
        }

        if ($user->hasRole('student')) {
            return $device->user_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:AttendanceDevice');
    }

    public function update(User $user, AttendanceDevice $device): bool
    {
        return $user->can('Update:AttendanceDevice');
    }

    public function approve(User $user, AttendanceDevice $device): bool
    {
        return $user->can('Approve:AttendanceDevice');
    }

    public function revoke(User $user, AttendanceDevice $device): bool
    {
        return $user->can('Revoke:AttendanceDevice');
    }

    public function delete(User $user, AttendanceDevice $device): bool
    {
        return $user->can('Delete:AttendanceDevice');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:AttendanceDevice');
    }
}
