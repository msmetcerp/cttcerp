<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HostelBuilding;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class HostelBuildingPolicy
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
        return $user->can('ViewAny:HostelBuilding');
    }

    public function view(User $user, HostelBuilding $building): bool
    {
        if (! $user->can('View:HostelBuilding')) {
            return false;
        }

        if ($user->hasRole('hostel_warden')) {
            return $building->warden_id === $user->id
                || $building->floors()->where('warden_id', $user->id)->exists();
        }

        if ($user->hasRole('security_guard')) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HostelBuilding');
    }

    public function update(User $user, HostelBuilding $building): bool
    {
        if (! $user->can('Update:HostelBuilding')) {
            return false;
        }

        if ($user->hasRole('hostel_warden')) {
            return $building->warden_id === $user->id;
        }

        return true;
    }

    public function delete(User $user, HostelBuilding $building): bool
    {
        return $user->can('Delete:HostelBuilding');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:HostelBuilding');
    }
}
