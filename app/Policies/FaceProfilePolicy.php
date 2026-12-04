<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\FaceProfile;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class FaceProfilePolicy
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
        return $user->can('ViewAny:FaceProfile');
    }

    public function view(User $user, FaceProfile $faceProfile): bool
    {
        if (! $user->can('View:FaceProfile')) {
            return false;
        }

        if ($user->hasRole(['attendance_admin', 'management_principal'])) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $allocation = $faceProfile->student?->activeAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;

            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        if ($user->hasRole('assistant_warden')) {
            return $faceProfile->student?->activeAllocation?->bed?->room?->floor?->warden_id === $user->id;
        }

        if ($user->hasRole('student')) {
            return $faceProfile->student?->user_id === $user->id;
        }

        if ($user->hasRole('parent')) {
            return $user->isParentOf($faceProfile->student_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:FaceProfile') || $user->can('Enroll:FaceProfile');
    }

    public function update(User $user, FaceProfile $faceProfile): bool
    {
        if (! $user->can('Update:FaceProfile')) {
            return false;
        }

        if ($user->hasRole('attendance_admin')) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $allocation = $faceProfile->student?->activeAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;

            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        return false;
    }

    public function approve(User $user, FaceProfile $faceProfile): bool
    {
        if (! $user->can('Approve:FaceProfile')) {
            return false;
        }

        if ($user->hasRole('attendance_admin')) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $allocation = $faceProfile->student?->activeAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;

            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        return false;
    }

    public function revoke(User $user, FaceProfile $faceProfile): bool
    {
        if ($user->hasRole('student') && $faceProfile->student?->user_id === $user->id) {
            return true;
        }

        return $user->can('Revoke:FaceProfile') || $user->can('ExecuteErasure:Dpdp');
    }

    public function delete(User $user, FaceProfile $faceProfile): bool
    {
        return $user->can('Delete:FaceProfile');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:FaceProfile');
    }
}
