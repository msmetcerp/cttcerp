<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class BedAllocation extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'bed_id',
        'student_id',
        'academic_year',
        'allocation_date',
        'vacating_date',
        'deposit_amount',
        'status',
        'allocated_by',
        'vacated_reason',
        'notes',
    ];

    protected $casts = [
        'allocation_date' => 'date',
        'vacating_date' => 'date',
        'deposit_amount' => 'decimal:2',
    ];

    public function bed(): BelongsTo
    {
        return $this->belongsTo(HostelBed::class, 'bed_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function allocator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'allocated_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(HostelAttendance::class, 'bed_allocation_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(HostelInvoice::class, 'bed_allocation_id');
    }

    public function noDuesCertificate(): HasOne
    {
        return $this->hasOne(HostelNoDuesCertificate::class, 'bed_allocation_id');
    }
}
