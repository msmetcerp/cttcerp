<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\HostelInvoice;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class HostelInvoicePolicy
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
        return $user->can('ViewAny:HostelInvoice');
    }

    public function view(User $user, HostelInvoice $invoice): bool
    {
        if (! $user->can('View:HostelInvoice')) {
            return false;
        }

        // Hostel Warden views invoices of students in assigned building/floor
        if ($user->hasRole('hostel_warden')) {
            $allocation = $invoice->bedAllocation;
            $buildingWarden = $allocation?->bed?->room?->floor?->building?->warden_id;
            $floorWarden = $allocation?->bed?->room?->floor?->warden_id;
            return $buildingWarden === $user->id || $floorWarden === $user->id;
        }

        // Student views own invoices
        if ($user->hasRole('student')) {
            return $invoice->student?->user_id === $user->id;
        }

        // Parent views verified ward's invoices
        if ($user->hasRole('parent')) {
            return $user->isParentOf($invoice->student_id);
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->can('Create:HostelInvoice');
    }

    public function update(User $user, HostelInvoice $invoice): bool
    {
        return $user->can('Update:HostelInvoice');
    }

    public function delete(User $user, HostelInvoice $invoice): bool
    {
        return $user->can('Delete:HostelInvoice');
    }

    public function deleteAny(User $user): bool
    {
        return $user->can('DeleteAny:HostelInvoice');
    }
}
