<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HostelGatePass extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'pass_number',
        'student_id',
        'departure_time',
        'expected_return_time',
        'actual_return_time',
        'purpose',
        'destination',
        'approval_status',
        'approved_by',
        'approval_remarks',
        'approved_at',
        'security_guard_out_time',
        'security_guard_out_id',
        'security_guard_in_time',
        'security_guard_in_id',
        'status',
        'parent_consent',
        'parent_consent_notes',
    ];

    protected $casts = [
        'departure_time' => 'datetime',
        'expected_return_time' => 'datetime',
        'actual_return_time' => 'datetime',
        'approved_at' => 'datetime',
        'security_guard_out_time' => 'datetime',
        'security_guard_in_time' => 'datetime',
        'parent_consent' => 'boolean',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function guardOut(): BelongsTo
    {
        return $this->belongsTo(User::class, 'security_guard_out_id');
    }

    public function guardIn(): BelongsTo
    {
        return $this->belongsTo(User::class, 'security_guard_in_id');
    }
}
