<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\AssetMaster;
use Illuminate\Auth\Access\HandlesAuthorization;

class AssetMasterPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:AssetMaster');
    }

    public function view(AuthUser $authUser, AssetMaster $assetMaster): bool
    {
        return $authUser->can('View:AssetMaster');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:AssetMaster');
    }

    public function update(AuthUser $authUser, AssetMaster $assetMaster): bool
    {
        return $authUser->can('Update:AssetMaster');
    }

    public function delete(AuthUser $authUser, AssetMaster $assetMaster): bool
    {
        return $authUser->can('Delete:AssetMaster');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:AssetMaster');
    }

    public function restore(AuthUser $authUser, AssetMaster $assetMaster): bool
    {
        return $authUser->can('Restore:AssetMaster');
    }

    public function forceDelete(AuthUser $authUser, AssetMaster $assetMaster): bool
    {
        return $authUser->can('ForceDelete:AssetMaster');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:AssetMaster');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:AssetMaster');
    }

    public function replicate(AuthUser $authUser, AssetMaster $assetMaster): bool
    {
        return $authUser->can('Replicate:AssetMaster');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:AssetMaster');
    }

}