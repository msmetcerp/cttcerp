<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class HostelBed extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'hostel_room_id',
        'bed_number',
        'status',
        'monthly_rent',
        'notes',
    ];

    protected $casts = [
        'monthly_rent' => 'decimal:2',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(HostelRoom::class, 'hostel_room_id');
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(BedAllocation::class, 'bed_id');
    }

    public function activeAllocation(): HasOne
    {
        return $this->hasOne(BedAllocation::class, 'bed_id')->where('status', 'active');
    }

    public function currentStudent(): HasOneThrough
    {
        return $this->hasOneThrough(
            Student::class,
            BedAllocation::class,
            'bed_id',
            'id',
            'id',
            'student_id'
        )->where('bed_allocations.status', 'active');
    }
}
