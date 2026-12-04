<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\WardenApproval;
use Illuminate\Auth\Access\HandlesAuthorization;

class WardenApprovalPolicy
{
    use HandlesAuthorization;

    public function before(User $user, string $ability): ?bool
    {
        if (in_array($ability, ['update', 'delete', 'deleteAny'], true)) {
            return false;
        }

        if ($user->hasRole(['super_admin', 'Director', 'director', 'Super Admin'])) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:WardenApproval');
    }

    public function view(User $user, WardenApproval $approval): bool
    {
        if (! $user->can('View:WardenApproval')) {
            return false;
        }

        if ($user->hasRole(['attendance_admin', 'management_principal', 'assistant_warden'])) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            return $approval->approver_user_id === $user->id
                || $approval->secondary_approver_user_id === $user->id;
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:WardenApproval');
    }

    public function update(User $user, WardenApproval $approval): bool
    {
        return false;
    }

    public function delete(User $user, WardenApproval $approval): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
