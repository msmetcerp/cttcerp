<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HostelBed;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class HostelBedPolicy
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
        return $user->can('ViewAny:HostelBed');
    }

    public function view(User $user, HostelBed $bed): bool
    {
        if (! $user->can('View:HostelBed')) {
            return false;
        }

        if ($user->hasRole('hostel_warden')) {
            $floorWarden = $bed->room?->floor?->warden_id;
            $buildingWarden = $bed->room?->floor?->building?->warden_id;
            return $floorWarden === $user->id || $buildingWarden === $user->id;
        }

        if ($user->hasRole('security_guard')) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HostelBed');
    }

    public function update(User $user, HostelBed $bed): bool
    {
        if (! $user->can('Update:HostelBed')) {
            return false;
        }

        if ($user->hasRole('hostel_warden')) {
            $floorWarden = $bed->room?->floor?->warden_id;
            $buildingWarden = $bed->room?->floor?->building?->warden_id;
            return $floorWarden === $user->id || $buildingWarden === $user->id;
        }

        return true;
    }

    public function delete(User $user, HostelBed $bed): bool
    {
        return $user->can('Delete:HostelBed');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:HostelBed');
    }
}
