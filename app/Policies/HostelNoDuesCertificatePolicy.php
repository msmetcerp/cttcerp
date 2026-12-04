<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HostelNoDuesCertificate;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class HostelNoDuesCertificatePolicy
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
        return $user->can('ViewAny:HostelNoDuesCertificate');
    }

    public function view(User $user, HostelNoDuesCertificate $certificate): bool
    {
        if (! $user->can('View:HostelNoDuesCertificate')) {
            return false;
        }

        if ($user->hasRole('security_guard')) {
            return true;
        }

        if ($user->hasRole('hostel_warden')) {
            $allocation = $certificate->bedAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;
            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        if ($user->hasRole('student')) {
            return $certificate->student?->user_id === $user->id;
        }

        if ($user->hasRole('parent')) {
            return $user->isParentOf($certificate->student_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HostelNoDuesCertificate');
    }

    public function update(User $user, HostelNoDuesCertificate $certificate): bool
    {
        if (! $user->can('Update:HostelNoDuesCertificate')) {
            return false;
        }

        if ($user->hasRole('hostel_warden')) {
            $allocation = $certificate->bedAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;
            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        return true;
    }

    public function delete(User $user, HostelNoDuesCertificate $certificate): bool
    {
        return $user->can('Delete:HostelNoDuesCertificate');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:HostelNoDuesCertificate');
    }
}
