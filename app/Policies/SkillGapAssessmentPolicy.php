<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\SkillGapAssessment;
use App\Support\SkillGapAuthorization;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class SkillGapAssessmentPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return SkillGapAuthorization::canAssess($authUser)
            || SkillGapAuthorization::hasAssignedAssessments($authUser);
    }

    public function view(AuthUser $authUser, SkillGapAssessment $skillGapAssessment): bool
    {
        return SkillGapAuthorization::canViewAssessment($authUser, $skillGapAssessment);
    }

    public function viewPdf(AuthUser $authUser, SkillGapAssessment $skillGapAssessment): bool
    {
        return SkillGapAuthorization::canViewAssessmentPdf($authUser, $skillGapAssessment);
    }

    public function create(AuthUser $authUser): bool
    {
        return SkillGapAuthorization::canCreateAssessment($authUser);
    }

    public function update(AuthUser $authUser, SkillGapAssessment $skillGapAssessment): bool
    {
        return SkillGapAuthorization::canModifyAssessment($authUser, $skillGapAssessment);
    }

    public function delete(AuthUser $authUser, SkillGapAssessment $skillGapAssessment): bool
    {
        return SkillGapAuthorization::canDeleteAssessment($authUser);
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return SkillGapAuthorization::canDeleteAssessment($authUser);
    }

    public function restore(AuthUser $authUser, SkillGapAssessment $skillGapAssessment): bool
    {
        return SkillGapAuthorization::isSuperAdmin($authUser);
    }

    public function forceDelete(AuthUser $authUser, SkillGapAssessment $skillGapAssessment): bool
    {
        return SkillGapAuthorization::isSuperAdmin($authUser);
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return SkillGapAuthorization::isSuperAdmin($authUser);
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return SkillGapAuthorization::isSuperAdmin($authUser);
    }

    public function replicate(AuthUser $authUser, SkillGapAssessment $skillGapAssessment): bool
    {
        return SkillGapAuthorization::canAssess($authUser);
    }

    public function reorder(AuthUser $authUser): bool
    {
        return SkillGapAuthorization::isSuperAdmin($authUser);
    }
}
