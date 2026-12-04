<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AuthenticationLog;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AuthenticationLogPolicy
{
    use HandlesAuthorization;

    public function before(User $user, string $ability): ?bool
    {
        if (in_array($ability, ['create', 'update', 'delete', 'deleteAny'], true)) {
            return false;
        }

        if ($user->hasRole(['super_admin', 'Director', 'director', 'Super Admin'])) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:AuthenticationLog');
    }

    public function view(User $user, AuthenticationLog $log): bool
    {
        if (! $user->can('View:AuthenticationLog')) {
            return false;
        }

        if ($user->hasRole(['attendance_admin', 'management_principal', 'security_guard'])) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $allocation = $log->student?->activeAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;
            $deviceBuildingWarden = $log->attendanceDevice?->hostelBuilding?->warden_id;

            return $buildingWarden === $user->id
                || $floorWarden === $user->id
                || $deviceBuildingWarden === $user->id;
        }

        if ($user->hasRole('assistant_warden')) {
            return $log->student?->activeAllocation?->bed?->room?->floor?->warden_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuthenticationLog $log): bool
    {
        return false;
    }

    public function delete(User $user, AuthenticationLog $log): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
