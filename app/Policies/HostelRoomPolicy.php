<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HostelRoom;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class HostelRoomPolicy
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
        return $user->can('ViewAny:HostelRoom');
    }

    public function view(User $user, HostelRoom $room): bool
    {
        if (! $user->can('View:HostelRoom')) {
            return false;
        }

        if ($user->hasRole('hostel_warden')) {
            $floorWarden = $room->floor?->warden_id;
            $buildingWarden = $room->floor?->building?->warden_id;
            return $floorWarden === $user->id || $buildingWarden === $user->id;
        }

        if ($user->hasRole('security_guard')) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HostelRoom');
    }

    public function update(User $user, HostelRoom $room): bool
    {
        if (! $user->can('Update:HostelRoom')) {
            return false;
        }

        if ($user->hasRole('hostel_warden')) {
            $floorWarden = $room->floor?->warden_id;
            $buildingWarden = $room->floor?->building?->warden_id;
            return $floorWarden === $user->id || $buildingWarden === $user->id;
        }

        return true;
    }

    public function delete(User $user, HostelRoom $room): bool
    {
        return $user->can('Delete:HostelRoom');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:HostelRoom');
    }
}
