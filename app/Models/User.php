<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Support\SkillGapAuthorization;
use BezhanSalleh\FilamentShield\Support\Utils;
use BezhanSalleh\FilamentShield\Traits\HasPanelShield;
use Filament\Panel;

#[Fillable(['name', 'email', 'username', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles, HasPanelShield;

    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'course_coordinator');
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function parentStudents(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ParentStudent::class, 'parent_user_id');
    }

    public function wards(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'parent_students', 'parent_user_id', 'student_id')
            ->withPivot(['relationship', 'is_primary_contact', 'emergency_phone', 'is_verified'])
            ->withTimestamps();
    }

    public function isParentOf(int|Student $student): bool
    {
        $studentId = $student instanceof Student ? $student->id : $student;

        return $this->parentStudents()
            ->where('student_id', $studentId)
            ->where('is_verified', true)
            ->exists();
    }

    public function getVerifiedWardIds(): array
    {
        return $this->parentStudents()
            ->where('is_verified', true)
            ->pluck('student_id')
            ->toArray();
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function skillGapAssignmentsAsAssessor(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(VendorSkillGapAssignment::class, 'assessor_id');
    }

    public function mobileApiTokens(): HasMany
    {
        return $this->hasMany(MobileApiToken::class);
    }

    public function attendanceDevices(): HasMany
    {
        return $this->hasMany(AttendanceDevice::class);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (isset($this->is_active) && ! $this->is_active) {
            return false;
        }

        $panelId = $panel->getId();

        if ($panelId === 'student') {
            return $this->hasRole('student') && $this->student()->exists();
        }

        if ($panelId === 'parent') {
            return $this->hasRole('parent')
                && $this->parentStudents()->where('is_verified', true)->exists();
        }

        if ($panelId === 'admin') {
            if ($this->hasRole([
                Utils::getSuperAdminName(),
                'Super Admin',
                'Admin',
                'super_admin',
                'director',
                'Director',
                'hostel_warden',
                'assistant_warden',
                'security_guard',
                'attendance_admin',
                'management_principal',
            ])) {
                return true;
            }

            // Skill-gap assessors / setup users may access without an HR employee row.
            if (SkillGapAuthorization::canAccessSkillGapPanel($this)) {
                return true;
            }

            // Block orphan accounts or student/parent-only accounts from admin panel.
            if (! $this->employee()->exists()) {
                return false;
            }

            return $this->hasRole(Utils::getPanelUserRoleName()) || $this->roles()->exists();
        }

        return false;
    }

    /**
     * Do not auto-assign panel_user before an employee profile exists.
     * Access roles are synced from the Employee create/edit form (and observers).
     */
    public static function bootHasPanelShield(): void
    {
        if (! app()->runningInConsole() && Utils::isPanelUserRoleEnabled()) {
            Utils::createPanelUserRole();
        }
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
