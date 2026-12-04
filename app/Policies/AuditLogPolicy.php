<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AuditLog;
use App\Models\HostelBuilding;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AuditLogPolicy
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
        return $user->can('ViewAny:AuditLog');
    }

    public function view(User $user, AuditLog $auditLog): bool
    {
        if (! $user->can('View:AuditLog')) {
            return false;
        }

        if ($user->hasRole(['attendance_admin', 'management_principal'])) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            return $auditLog->actor_user_id === $user->id
                || HostelBuilding::query()->where('warden_id', $user->id)->exists();
        }

        return false;
    }

    public function verifyChain(User $user): bool
    {
        return $user->can('VerifyChain:AuditLog');
    }

    public function export(User $user): bool
    {
        return $user->can('Export:AuditLog');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function delete(User $user, AuditLog $auditLog): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
