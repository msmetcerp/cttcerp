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

    public function employee(): HasOne
    {
        return $this->hasOne(Employee::class);
    }

    public function skillGapAssignmentsAsAssessor(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(VendorSkillGapAssignment::class, 'assessor_id');
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->hasRole(Utils::getSuperAdminName())) {
            return true;
        }

        if ($this->hasRole(Utils::getPanelUserRoleName())) {
            return true;
        }

        return SkillGapAuthorization::canAccessSkillGapPanel($this);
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
