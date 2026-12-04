<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MovementException extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'student_id',
        'hostel_building_id',
        'exception_type',
        'severity',
        'status',
        'source_transaction_id',
        'compensating_transaction_id',
        'warden_approval_id',
        'evidence_json',
        'detected_at',
        'resolved_at',
    ];

    protected $casts = [
        'evidence_json' => 'array',
        'detected_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function hostelBuilding(): BelongsTo
    {
        return $this->belongsTo(HostelBuilding::class, 'hostel_building_id');
    }

    public function sourceTransaction(): BelongsTo
    {
        return $this->belongsTo(AttendanceTransaction::class, 'source_transaction_id');
    }

    public function compensatingTransaction(): BelongsTo
    {
        return $this->belongsTo(AttendanceTransaction::class, 'compensating_transaction_id');
    }

    public function wardenApproval(): BelongsTo
    {
        return $this->belongsTo(WardenApproval::class, 'warden_approval_id');
    }
}
