<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HostelGatePass;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class HostelGatePassPolicy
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
        return $user->can('ViewAny:HostelGatePass');
    }

    public function view(User $user, HostelGatePass $pass): bool
    {
        if (! $user->can('View:HostelGatePass')) {
            return false;
        }

        if ($user->hasRole('security_guard')) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $allocation = $pass->student?->activeAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;
            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        if ($user->hasRole('student')) {
            return $pass->student?->user_id === $user->id;
        }

        if ($user->hasRole('parent')) {
            return $user->isParentOf($pass->student_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HostelGatePass');
    }

    public function update(User $user, HostelGatePass $pass): bool
    {
        if (! $user->can('Update:HostelGatePass')) {
            return false;
        }

        // Student can update/edit their pass only while pending
        if ($user->hasRole('student')) {
            return $pass->student?->user_id === $user->id && $pass->approval_status === 'pending';
        }

        if ($user->hasRole('hostel_warden')) {
            $allocation = $pass->student?->activeAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;
            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        return true;
    }

    public function approve(User $user, HostelGatePass $pass): bool
    {
        if (! $user->can('Approve:HostelGatePass')) {
            return false;
        }

        if ($user->hasRole('hostel_warden')) {
            $allocation = $pass->student?->activeAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;
            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        return true;
    }

    public function reject(User $user, HostelGatePass $pass): bool
    {
        if (! $user->can('Reject:HostelGatePass')) {
            return false;
        }

        if ($user->hasRole('hostel_warden')) {
            $allocation = $pass->student?->activeAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;
            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        return true;
    }

    public function recordExit(User $user, HostelGatePass $pass): bool
    {
        return ($user->hasRole('security_guard') || $user->can('RecordExit:HostelGatePass'))
            && $pass->approval_status === 'approved'
            && $pass->status === 'inside';
    }

    public function recordEntry(User $user, HostelGatePass $pass): bool
    {
        return ($user->hasRole('security_guard') || $user->can('RecordEntry:HostelGatePass'))
            && $pass->approval_status === 'approved'
            && $pass->status === 'outside';
    }

    public function delete(User $user, HostelGatePass $pass): bool
    {
        return $user->can('Delete:HostelGatePass');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:HostelGatePass');
    }
}
