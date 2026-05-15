<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\Centre;
use Illuminate\Auth\Access\HandlesAuthorization;

class CentrePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Centre');
    }

    public function view(AuthUser $authUser, Centre $centre): bool
    {
        return $authUser->can('View:Centre');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Centre');
    }

    public function update(AuthUser $authUser, Centre $centre): bool
    {
        return $authUser->can('Update:Centre');
    }

    public function delete(AuthUser $authUser, Centre $centre): bool
    {
        return $authUser->can('Delete:Centre');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:Centre');
    }

    public function restore(AuthUser $authUser, Centre $centre): bool
    {
        return $authUser->can('Restore:Centre');
    }

    public function forceDelete(AuthUser $authUser, Centre $centre): bool
    {
        return $authUser->can('ForceDelete:Centre');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Centre');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Centre');
    }

    public function replicate(AuthUser $authUser, Centre $centre): bool
    {
        return $authUser->can('Replicate:Centre');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Centre');
    }

}