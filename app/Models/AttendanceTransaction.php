<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceTransaction extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'idempotency_key',
        'student_id',
        'bed_allocation_id',
        'hostel_building_id',
        'direction',
        'source_channel',
        'verification_status',
        'attendance_device_id',
        'approved_location_id',
        'liveness_verification_id',
        'student_permission_id',
        'paired_transaction_id',
        'face_match_score',
        'latitude',
        'longitude',
        'gps_accuracy_meters',
        'location_method',
        'duration_outside_minutes',
        'is_late',
        'late_by_minutes',
        'is_retroactive',
        'supersedes_transaction_id',
        'audit_photo_encrypted_path',
        'client_captured_at',
        'occurred_at',
        'created_at',
    ];

    protected $casts = [
        'face_match_score' => 'decimal:4',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'gps_accuracy_meters' => 'decimal:2',
        'duration_outside_minutes' => 'integer',
        'is_late' => 'boolean',
        'late_by_minutes' => 'integer',
        'is_retroactive' => 'boolean',
        'client_captured_at' => 'datetime',
        'occurred_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function bedAllocation(): BelongsTo
    {
        return $this->belongsTo(BedAllocation::class, 'bed_allocation_id');
    }

    public function hostelBuilding(): BelongsTo
    {
        return $this->belongsTo(HostelBuilding::class, 'hostel_building_id');
    }

    public function attendanceDevice(): BelongsTo
    {
        return $this->belongsTo(AttendanceDevice::class, 'attendance_device_id');
    }

    public function approvedLocation(): BelongsTo
    {
        return $this->belongsTo(ApprovedLocation::class, 'approved_location_id');
    }

    public function livenessVerification(): BelongsTo
    {
        return $this->belongsTo(LivenessVerification::class, 'liveness_verification_id');
    }

    public function studentPermission(): BelongsTo
    {
        return $this->belongsTo(StudentPermission::class, 'student_permission_id');
    }

    public function pairedTransaction(): BelongsTo
    {
        return $this->belongsTo(self::class, 'paired_transaction_id');
    }

    public function supersedesTransaction(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_transaction_id');
    }

    public function movementExceptions(): HasMany
    {
        return $this->hasMany(MovementException::class, 'source_transaction_id');
    }
}
