<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class HostelNoDuesCertificate extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'certificate_number',
        'student_id',
        'bed_allocation_id',
        'academic_year',
        'issue_date',
        'status',
        'unpaid_dues_amount',
        'caution_deposit_refunded',
        'warden_clearance',
        'warden_cleared_by_id',
        'accountant_clearance',
        'accountant_cleared_by_id',
        'remarks',
    ];

    protected $casts = [
        'issue_date' => 'date',
        'unpaid_dues_amount' => 'decimal:2',
        'caution_deposit_refunded' => 'decimal:2',
        'warden_clearance' => 'boolean',
        'accountant_clearance' => 'boolean',
    ];

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function bedAllocation(): BelongsTo
    {
        return $this->belongsTo(BedAllocation::class, 'bed_allocation_id');
    }

    public function wardenClearedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'warden_cleared_by_id');
    }

    public function accountantClearedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'accountant_cleared_by_id');
    }
}
