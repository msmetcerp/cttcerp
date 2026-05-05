<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = [
        'name', 'code', 'capacity', 'type', 
        'pc_count', 'pc_config', 'assets', 
        'has_ac', 'has_projector'
    ];

    protected $casts = [
        'pc_config' => 'array',
        'assets' => 'array',
    ];

    public function roomAssets(): HasMany
    {
        return $this->hasMany(RoomAsset::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }
}
