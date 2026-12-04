<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\BedAllocation;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class BedAllocationPolicy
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
        return $user->can('ViewAny:BedAllocation');
    }

    public function view(User $user, BedAllocation $allocation): bool
    {
        if (! $user->can('View:BedAllocation')) {
            return false;
        }

        // Warden sees allocations in assigned building/floor
        if ($user->hasRole('hostel_warden')) {
            $buildingWarden = $allocation->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation->bed?->room?->floor?->warden_id;
            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        // Student sees own allocation
        if ($user->hasRole('student')) {
            return $allocation->student?->user_id === $user->id;
        }

        // Parent sees verified ward's allocation
        if ($user->hasRole('parent')) {
            return $user->isParentOf($allocation->student_id);
        }

        // Security Guard read-only verification
        if ($user->hasRole('security_guard')) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:BedAllocation');
    }

    public function update(User $user, BedAllocation $allocation): bool
    {
        if (! $user->can('Update:BedAllocation')) {
            return false;
        }

        if ($user->hasRole('hostel_warden')) {
            $buildingWarden = $allocation->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation->bed?->room?->floor?->warden_id;
            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        return true;
    }

    public function delete(User $user, BedAllocation $allocation): bool
    {
        return $user->can('Delete:BedAllocation');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:BedAllocation');
    }
}
