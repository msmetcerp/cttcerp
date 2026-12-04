<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MovementException;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class MovementExceptionPolicy
{
    use HandlesAuthorization;

    public function before(User $user, string $ability): ?bool
    {
        if (in_array($ability, ['delete', 'deleteAny'], true)) {
            return false;
        }

        if ($user->hasRole(['super_admin', 'Director', 'director', 'Super Admin'])) {
            return true;
        }

        return null;
    }

    public function viewAny(User $user): bool
    {
        return $user->can('ViewAny:MovementException');
    }

    public function view(User $user, MovementException $exception): bool
    {
        if (! $user->can('View:MovementException')) {
            return false;
        }

        if ($user->hasRole(['attendance_admin', 'management_principal'])) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $building = $exception->hostelBuilding;

            return $building !== null && (
                $building->warden_id === $user->id
                || $building->floors()->where('warden_id', $user->id)->exists()
            );
        }

        if ($user->hasRole('assistant_warden')) {
            return $exception->student?->activeAllocation?->bed?->room?->floor?->warden_id === $user->id;
        }

        if ($user->hasRole('student')) {
            return $exception->student?->user_id === $user->id;
        }

        if ($user->hasRole('parent')) {
            return $user->isParentOf($exception->student_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:MovementException');
    }

    public function update(User $user, MovementException $exception): bool
    {
        if (! $user->can('Update:MovementException')) {
            return false;
        }

        if ($user->hasRole('attendance_admin')) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $building = $exception->hostelBuilding;

            return $building !== null && (
                $building->warden_id === $user->id
                || $building->floors()->where('warden_id', $user->id)->exists()
            );
        }

        return false;
    }

    public function resolve(User $user, MovementException $exception): bool
    {
        if (! $user->can('Resolve:MovementException')) {
            return false;
        }

        if ($user->hasRole('attendance_admin')) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $building = $exception->hostelBuilding;

            return $building !== null && (
                $building->warden_id === $user->id
                || $building->floors()->where('warden_id', $user->id)->exists()
            );
        }

        return false;
    }

    public function delete(User $user, MovementException $exception): bool
    {
        return false;
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
