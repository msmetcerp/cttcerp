<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\AttendanceTransaction;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class AttendanceTransactionPolicy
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
        return $user->can('ViewAny:AttendanceTransaction');
    }

    public function view(User $user, AttendanceTransaction $transaction): bool
    {
        if (! $user->can('View:AttendanceTransaction')) {
            return false;
        }

        if ($user->hasRole(['attendance_admin', 'management_principal', 'security_guard'])) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $building = $transaction->hostelBuilding;

            return $building !== null && (
                $building->warden_id === $user->id
                || $building->floors()->where('warden_id', $user->id)->exists()
            );
        }

        if ($user->hasRole('assistant_warden')) {
            return $transaction->student?->activeAllocation?->bed?->room?->floor?->warden_id === $user->id;
        }

        if ($user->hasRole('student')) {
            return $transaction->student?->user_id === $user->id;
        }

        if ($user->hasRole('parent')) {
            return $user->isParentOf($transaction->student_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:AttendanceTransaction');
    }

    public function override(User $user, AttendanceTransaction $transaction): bool
    {
        if (! $user->can('Override:AttendanceTransaction')) {
            return false;
        }

        if ($user->hasRole('attendance_admin')) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $building = $transaction->hostelBuilding;

            return $building !== null && (
                $building->warden_id === $user->id
                || $building->floors()->where('warden_id', $user->id)->exists()
            );
        }

        return false;
    }

    public function update(User $user, AttendanceTransaction $transaction): bool
    {
        return false;
    }

    public function delete(User $user, AttendanceTransaction $transaction): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
