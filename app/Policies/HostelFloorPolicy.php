<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HostelFloor;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class HostelFloorPolicy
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
        return $user->can('ViewAny:HostelFloor');
    }

    public function view(User $user, HostelFloor $floor): bool
    {
        if (! $user->can('View:HostelFloor')) {
            return false;
        }

        if ($user->hasRole('hostel_warden')) {
            return $floor->warden_id === $user->id
                || $floor->building?->warden_id === $user->id;
        }

        if ($user->hasRole('security_guard')) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HostelFloor');
    }

    public function update(User $user, HostelFloor $floor): bool
    {
        if (! $user->can('Update:HostelFloor')) {
            return false;
        }

        if ($user->hasRole('hostel_warden')) {
            return $floor->warden_id === $user->id || $floor->building?->warden_id === $user->id;
        }

        return true;
    }

    public function delete(User $user, HostelFloor $floor): bool
    {
        return $user->can('Delete:HostelFloor');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:HostelFloor');
    }
}
