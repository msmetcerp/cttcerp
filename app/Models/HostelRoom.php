<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOneThrough;
use Illuminate\Database\Eloquent\SoftDeletes;

class HostelRoom extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'floor_id',
        'room_number',
        'room_type',
        'ac_type',
        'capacity',
        'base_rent',
        'status',
        'remarks',
    ];

    protected $casts = [
        'base_rent' => 'decimal:2',
        'capacity' => 'integer',
    ];

    public function floor(): BelongsTo
    {
        return $this->belongsTo(HostelFloor::class, 'floor_id');
    }

    public function building(): HasOneThrough
    {
        return $this->hasOneThrough(HostelBuilding::class, HostelFloor::class, 'id', 'id', 'floor_id', 'building_id');
    }

    public function beds(): HasMany
    {
        return $this->hasMany(HostelBed::class, 'hostel_room_id');
    }
}
