<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostelAttendance extends Model
{
    use HasFactory;

    protected $fillable = [
        'bed_allocation_id',
        'student_id',
        'date',
        'status',
        'verified_by_warden_id',
        'remarks',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(BedAllocation::class, 'bed_allocation_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_warden_id');
    }
}
