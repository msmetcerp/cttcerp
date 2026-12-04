<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentPermission extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'gate_pass_id',
        'permission_type',
        'valid_from',
        'valid_until',
        'curfew_exempt',
        'parent_notified_at',
        'status',
        'approved_by_user_id',
    ];

    protected $casts = [
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'curfew_exempt' => 'boolean',
        'parent_notified_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function gatePass(): BelongsTo
    {
        return $this->belongsTo(HostelGatePass::class, 'gate_pass_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function attendanceTransactions(): HasMany
    {
        return $this->hasMany(AttendanceTransaction::class, 'student_permission_id');
    }
}
