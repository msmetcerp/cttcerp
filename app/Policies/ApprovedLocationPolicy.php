<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ApprovedLocation;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ApprovedLocationPolicy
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
        return $user->can('ViewAny:ApprovedLocation');
    }

    public function view(User $user, ApprovedLocation $location): bool
    {
        if (! $user->can('View:ApprovedLocation')) {
            return false;
        }

        if ($user->hasRole(['attendance_admin', 'management_principal', 'hostel_warden', 'assistant_warden'])) {
            return true;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:ApprovedLocation');
    }

    public function update(User $user, ApprovedLocation $location): bool
    {
        return $user->can('Update:ApprovedLocation');
    }

    public function delete(User $user, ApprovedLocation $location): bool
    {
        return $user->can('Delete:ApprovedLocation');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:ApprovedLocation');
    }
}
