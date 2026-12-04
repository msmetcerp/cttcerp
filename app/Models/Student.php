<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    protected $fillable = [
        'user_id',
        'roll_no',
        'batch',
        'date_of_birth',
        'phone',
        'current_movement_status',
        'last_transaction_id',
        'biometric_consent_status',
        'is_minor',
        'non_biometric_pin_hash',
    ];

    protected $hidden = [
        'non_biometric_pin_hash',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'is_minor' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bedAllocations(): HasMany
    {
        return $this->hasMany(BedAllocation::class);
    }

    public function activeAllocation(): HasOne
    {
        return $this->hasOne(BedAllocation::class)->where('status', 'active');
    }

    public function gatePasses(): HasMany
    {
        return $this->hasMany(HostelGatePass::class);
    }

    public function hostelAttendances(): HasMany
    {
        return $this->hasMany(HostelAttendance::class);
    }

    public function parentStudents(): HasMany
    {
        return $this->hasMany(ParentStudent::class);
    }

    public function parents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'parent_students', 'student_id', 'parent_user_id')
            ->withPivot(['relationship', 'is_primary_contact', 'emergency_phone', 'is_verified'])
            ->withTimestamps();
    }

    public function hostelInvoices(): HasMany
    {
        return $this->hasMany(HostelInvoice::class);
    }

    public function noDuesCertificates(): HasMany
    {
        return $this->hasMany(HostelNoDuesCertificate::class);
    }

    public function faceProfiles(): HasMany
    {
        return $this->hasMany(FaceProfile::class);
    }

    public function activeFaceProfile(): HasOne
    {
        return $this->hasOne(FaceProfile::class)->where('status', 'active')->latestOfMany('version');
    }

    public function faceEmbeddings(): HasMany
    {
        return $this->hasMany(FaceEmbedding::class);
    }

    public function attendanceTransactions(): HasMany
    {
        return $this->hasMany(AttendanceTransaction::class);
    }

    public function lastTransaction(): BelongsTo
    {
        return $this->belongsTo(AttendanceTransaction::class, 'last_transaction_id');
    }

    public function movementExceptions(): HasMany
    {
        return $this->hasMany(MovementException::class);
    }

    public function studentPermissions(): HasMany
    {
        return $this->hasMany(StudentPermission::class);
    }

    public function authenticationLogs(): HasMany
    {
        return $this->hasMany(AuthenticationLog::class);
    }
}
