<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HostelPayment;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class HostelPaymentPolicy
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
        return $user->can('ViewAny:HostelPayment');
    }

    public function view(User $user, HostelPayment $payment): bool
    {
        if (! $user->can('View:HostelPayment')) {
            return false;
        }

        // Warden views payments of students in assigned building/floor
        if ($user->hasRole('hostel_warden')) {
            $allocation = $payment->invoice?->bedAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;
            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        // Student views own payment receipts
        if ($user->hasRole('student')) {
            return $payment->student?->user_id === $user->id;
        }

        // Parent views verified ward's payment receipts
        if ($user->hasRole('parent')) {
            return $user->isParentOf($payment->student_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HostelPayment');
    }

    public function update(User $user, HostelPayment $payment): bool
    {
        return $user->can('Update:HostelPayment');
    }

    public function delete(User $user, HostelPayment $payment): bool
    {
        return $user->can('Delete:HostelPayment');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:HostelPayment');
    }
}
