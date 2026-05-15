<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\StudentFee;
use Illuminate\Auth\Access\HandlesAuthorization;

class StudentFeePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:StudentFee');
    }

    public function view(AuthUser $authUser, StudentFee $studentFee): bool
    {
        return $authUser->can('View:StudentFee');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:StudentFee');
    }

    public function update(AuthUser $authUser, StudentFee $studentFee): bool
    {
        return $authUser->can('Update:StudentFee');
    }

    public function delete(AuthUser $authUser, StudentFee $studentFee): bool
    {
        return $authUser->can('Delete:StudentFee');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:StudentFee');
    }

    public function restore(AuthUser $authUser, StudentFee $studentFee): bool
    {
        return $authUser->can('Restore:StudentFee');
    }

    public function forceDelete(AuthUser $authUser, StudentFee $studentFee): bool
    {
        return $authUser->can('ForceDelete:StudentFee');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:StudentFee');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:StudentFee');
    }

    public function replicate(AuthUser $authUser, StudentFee $studentFee): bool
    {
        return $authUser->can('Replicate:StudentFee');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:StudentFee');
    }

}