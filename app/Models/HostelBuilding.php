<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class HostelBuilding extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'code',
        'gender_type',
        'total_floors',
        'warden_id',
        'status',
        'address',
        'contact_number',
        'curfew_start_time',
        'curfew_end_time',
        'curfew_grace_minutes',
    ];

    protected $casts = [
        'total_floors' => 'integer',
        'curfew_grace_minutes' => 'integer',
    ];

    public function warden(): BelongsTo
    {
        return $this->belongsTo(User::class, 'warden_id');
    }

    public function floors(): HasMany
    {
        return $this->hasMany(HostelFloor::class, 'building_id');
    }

    public function rooms(): HasManyThrough
    {
        return $this->hasManyThrough(HostelRoom::class, HostelFloor::class, 'building_id', 'floor_id');
    }

    public function approvedLocations(): HasMany
    {
        return $this->hasMany(ApprovedLocation::class, 'hostel_building_id');
    }

    public function attendanceDevices(): HasMany
    {
        return $this->hasMany(AttendanceDevice::class, 'hostel_building_id');
    }

    public function attendanceTransactions(): HasMany
    {
        return $this->hasMany(AttendanceTransaction::class, 'hostel_building_id');
    }

    public function movementExceptions(): HasMany
    {
        return $this->hasMany(MovementException::class, 'hostel_building_id');
    }
}
