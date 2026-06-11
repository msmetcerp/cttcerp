<?php

namespace App\Policies\Concerns;

use App\Support\SkillGapAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

trait SkillGapSetupPolicy
{
    protected static function shieldResourceName(): string
    {
        return str_replace('Policy', '', class_basename(static::class));
    }

    public function viewAny(AuthUser $authUser): bool
    {
        return SkillGapAuthorization::canAccessSetupResource($authUser, static::shieldResourceName(), 'viewAny');
    }

    public function view(AuthUser $authUser, mixed $model): bool
    {
        return SkillGapAuthorization::canAccessSetupResource($authUser, static::shieldResourceName(), 'view');
    }

    public function create(AuthUser $authUser): bool
    {
        return SkillGapAuthorization::canAccessSetupResource($authUser, static::shieldResourceName(), 'create');
    }

    public function update(AuthUser $authUser, mixed $model): bool
    {
        return SkillGapAuthorization::canAccessSetupResource($authUser, static::shieldResourceName(), 'update');
    }

    public function delete(AuthUser $authUser, mixed $model): bool
    {
        return SkillGapAuthorization::canAccessSetupResource($authUser, static::shieldResourceName(), 'delete');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return SkillGapAuthorization::canAccessSetupResource($authUser, static::shieldResourceName(), 'deleteAny');
    }

    public function restore(AuthUser $authUser, mixed $model): bool
    {
        return SkillGapAuthorization::canAccessSetupResource($authUser, static::shieldResourceName(), 'restore');
    }

    public function forceDelete(AuthUser $authUser, mixed $model): bool
    {
        return SkillGapAuthorization::canAccessSetupResource($authUser, static::shieldResourceName(), 'forceDelete');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return SkillGapAuthorization::canAccessSetupResource($authUser, static::shieldResourceName(), 'forceDeleteAny');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return SkillGapAuthorization::canAccessSetupResource($authUser, static::shieldResourceName(), 'restoreAny');
    }

    public function replicate(AuthUser $authUser, mixed $model): bool
    {
        return SkillGapAuthorization::canAccessSetupResource($authUser, static::shieldResourceName(), 'replicate');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return SkillGapAuthorization::canAccessSetupResource($authUser, static::shieldResourceName(), 'reorder');
    }
}
