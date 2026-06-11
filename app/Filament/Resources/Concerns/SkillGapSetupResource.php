<?php

namespace App\Filament\Resources\Concerns;

use App\Support\SkillGapAuthorization;

trait SkillGapSetupResource
{
    public static function getNavigationGroup(): ?string
    {
        return 'Skill Gap Analysis';
    }

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        $resource = class_basename(static::getModel());

        return SkillGapAuthorization::isSuperAdmin($user)
            || $user->can("ViewAny:{$resource}");
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        if (!$user) {
            return false;
        }

        $resource = class_basename(static::getModel());

        return SkillGapAuthorization::isSuperAdmin($user)
            || $user->can("ViewAny:{$resource}");
    }
}
