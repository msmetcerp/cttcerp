<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuthenticationLog extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'student_id',
        'attendance_device_id',
        'liveness_verification_id',
        'channel',
        'auth_outcome',
        'similarity_score',
        'ip_address',
        'failure_details',
        'created_at',
    ];

    protected $casts = [
        'similarity_score' => 'decimal:4',
        'failure_details' => 'array',
        'created_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function attendanceDevice(): BelongsTo
    {
        return $this->belongsTo(AttendanceDevice::class, 'attendance_device_id');
    }

    public function livenessVerification(): BelongsTo
    {
        return $this->belongsTo(LivenessVerification::class, 'liveness_verification_id');
    }
}
