<?php

namespace App\Support;

use App\Models\SkillGapAssessment;
use App\Models\User;
use App\Models\VendorSkillGapAssignment;

class SkillGapAuthorization
{
    public const SETUP_RESOURCES = [
        'Vendor',
        'VendorEmployee',
        'JobRole',
        'AssessmentCriteria',
        'SkillCategory',
        'SpecificSkill',
        'SkillKnowledgeBank',
    ];

    public static function isSuperAdmin(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return $user->hasRole(['super_admin', 'Super Admin', 'Admin']);
    }

    public static function isNominatedAssessor(?User $user): bool
    {
        if (!$user || self::isSuperAdmin($user)) {
            return false;
        }

        return (bool) $user->employee?->is_skill_gap_assessor;
    }

    public static function isNominatedFaculty(?User $user): bool
    {
        if (!$user || self::isSuperAdmin($user)) {
            return false;
        }

        return (bool) $user->employee?->is_skill_gap_faculty;
    }

    public static function canManageSetup(?User $user): bool
    {
        return self::isSuperAdmin($user);
    }

    public static function hasShieldPermission(?User $user, string $permission): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        return $user->can($permission);
    }

    public static function hasAnySetupPermission(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        foreach (self::SETUP_RESOURCES as $resource) {
            if ($user->can("ViewAny:{$resource}")) {
                return true;
            }
        }

        return false;
    }

    public static function canAccessSetupResource(?User $user, string $resource, string $action = 'viewAny'): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        $permission = match ($action) {
            'view' => "View:{$resource}",
            'create' => "Create:{$resource}",
            'update' => "Update:{$resource}",
            'delete' => "Delete:{$resource}",
            'deleteAny' => "DeleteAny:{$resource}",
            'restore' => "Restore:{$resource}",
            'forceDelete' => "ForceDelete:{$resource}",
            'forceDeleteAny' => "ForceDeleteAny:{$resource}",
            'restoreAny' => "RestoreAny:{$resource}",
            'replicate' => "Replicate:{$resource}",
            'reorder' => "Reorder:{$resource}",
            default => "ViewAny:{$resource}",
        };

        return $user->can($permission);
    }

    public static function hasAssignedAssessments(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return VendorSkillGapAssignment::query()
            ->where('assessor_id', $user->id)
            ->exists();
    }

    public static function hasReleasedAssessments(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return VendorSkillGapAssignment::query()
            ->where('assessor_id', $user->id)
            ->whereNotNull('signed_at')
            ->whereIn('status', ['released', 'completed'])
            ->exists();
    }

    public static function canAssess(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        if (self::hasAssignedAssessments($user)) {
            return true;
        }

        if (self::isNominatedAssessor($user) || self::isNominatedFaculty($user)) {
            return true;
        }

        return $user->can('ViewAny:SkillGapAssessment')
            || $user->can('Create:SkillGapAssessment');
    }

    public static function canCreateAssessment(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        return $user->can('Create:SkillGapAssessment')
            || self::hasAssignedAssessments($user)
            || self::isNominatedAssessor($user)
            || self::isNominatedFaculty($user);
    }

    public static function canAccessSkillGapPanel(?User $user): bool
    {
        return self::canAssess($user)
            || self::hasAnySetupPermission($user)
            || self::hasAssignedAssessments($user);
    }

    public static function ensureAssessorPanelAccess(User $user): void
    {
        $roleName = 'panel_user';

        if (!\Spatie\Permission\Models\Role::query()->where('name', $roleName)->exists()) {
            \Spatie\Permission\Models\Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => config('auth.defaults.guard', 'web'),
            ]);
        }

        if (!$user->hasRole($roleName)) {
            $user->assignRole($roleName);
        }
    }

    public static function canViewAssessment(?User $user, SkillGapAssessment $assessment): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        if ((int) $assessment->assessor_id === (int) $user->id) {
            return true;
        }

        // Own assignment already linked to this assessment.
        if (
            VendorSkillGapAssignment::query()
                ->where('assessor_id', $user->id)
                ->where('skill_gap_assessment_id', $assessment->id)
                ->exists()
        ) {
            return true;
        }

        // Released assignee for the same employee may view another assessor's assessment (read-only).
        return VendorSkillGapAssignment::query()
            ->where('assessor_id', $user->id)
            ->where('vendor_employee_id', $assessment->vendor_employee_id)
            ->whereIn('status', ['released', 'completed'])
            ->whereNotNull('signed_at')
            ->exists();
    }

    public static function canViewAssessmentPdf(?User $user, ?SkillGapAssessment $assessment = null): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        if (self::hasShieldPermission($user, 'ViewPdf:SkillGapAssessment')) {
            return true;
        }

        if ($assessment && self::canViewAssessment($user, $assessment)) {
            return true;
        }

        return false;
    }

    public static function canSaveDraftAssessment(?User $user, ?SkillGapAssessment $assessment = null): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        if ($assessment) {
            return self::canModifyAssessment($user, $assessment);
        }

        if (self::hasShieldPermission($user, 'SaveDraft:SkillGapAssessment')) {
            return true;
        }

        return self::canAssess($user);
    }

    public static function canFinalSubmitAssessment(?User $user, ?SkillGapAssessment $assessment = null): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        if ($assessment) {
            return self::canModifyAssessment($user, $assessment);
        }

        if (self::hasShieldPermission($user, 'FinalSubmit:SkillGapAssessment')) {
            return true;
        }

        return self::canAssess($user);
    }

    public static function canDeleteAssessment(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        return self::hasShieldPermission($user, 'Delete:SkillGapAssessment');
    }

    public static function canEditVendorEmployeeDetails(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        return $user->can('Update:VendorEmployee');
    }

    public static function canEditVendorEmployeePhoto(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        if ($user->can('Update:VendorEmployee')) {
            return true;
        }

        if (self::canAssess($user)) {
            return true;
        }

        return $user->hasRole(['Skill Gap Assessor', 'Skill Gap Faculty']);
    }

    public static function canEditTrainingNeeds(?User $user, ?SkillGapAssessment $assessment = null): bool
    {
        if (!$user) {
            return false;
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        return self::hasShieldPermission($user, 'EditTrainingNeeds:SkillGapAssessment');
    }

    public static function assessorUserOptions(): array
    {
        return User::query()
            ->where(function ($query) {
                $query
                    ->whereHas('employee', fn ($employeeQuery) => $employeeQuery->where('is_skill_gap_assessor', true))
                    ->orWhereHas('employee', fn ($employeeQuery) => $employeeQuery->where('is_skill_gap_faculty', true))
                    ->orWhereHas('roles', fn ($roleQuery) => $roleQuery->whereIn('name', [
                        'Skill Gap Assessor',
                        'Skill Gap Faculty',
                        'super_admin',
                        'Super Admin',
                        'Admin',
                    ]));
            })
            ->orderBy('name')
            ->pluck('name', 'id')
            ->all();
    }

    public static function canManageAssignments(?User $user): bool
    {
        if (!$user) {
            return false;
        }

        return self::isSuperAdmin($user)
            || $user->can('Update:Vendor')
            || $user->can('Create:Vendor');
    }

    public static function canModifyAssessment(?User $user, SkillGapAssessment $assessment): bool
    {
        if (!$user) {
            return false;
        }

        if ($assessment->isSubmitted()) {
            return self::isSuperAdmin($user);
        }

        if (self::isSuperAdmin($user)) {
            return true;
        }

        if ($assessment->assessor_id === null) {
            return VendorSkillGapAssignment::query()
                ->where('assessor_id', $user->id)
                ->where(function ($query) use ($assessment) {
                    $query->where('skill_gap_assessment_id', $assessment->id)
                        ->orWhere('vendor_employee_id', $assessment->vendor_employee_id);
                })
                ->exists();
        }

        if (
            VendorSkillGapAssignment::query()
                ->where('assessor_id', $user->id)
                ->where('skill_gap_assessment_id', $assessment->id)
                ->exists()
        ) {
            return true;
        }

        return (int) $assessment->assessor_id === (int) $user->id;
    }

    public static function isAssessmentOwner(?User $user, SkillGapAssessment $assessment): bool
    {
        if (!$user) {
            return false;
        }

        if ($assessment->assessor_id === null) {
            return false;
        }

        return (int) $assessment->assessor_id === (int) $user->id;
    }
}
