<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Room extends Model
{
    protected $fillable = [
        'centre_id',
        'name',
        'code',
        'capacity',
        'type',
        'pc_count',
        'pc_config',
        'assets',
        'has_ac',
        'has_projector',
    ];

    protected $casts = [
        'pc_config' => 'array',
        'assets' => 'array',
        'has_ac' => 'boolean',
        'has_projector' => 'boolean',
    ];

    public function centre(): BelongsTo
    {
        return $this->belongsTo(Centre::class);
    }

    public function roomAssets(): HasMany
    {
        return $this->hasMany(RoomAsset::class);
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }

    public function labIncharges(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'room_staff', 'room_id', 'employee_id')
            ->wherePivot('role', 'lab_incharge')
            ->withTimestamps();
    }

    public function mainFaculties(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'room_staff', 'room_id', 'employee_id')
            ->wherePivot('role', 'main_faculty')
            ->withTimestamps();
    }

    public function assistantFaculties(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'room_staff', 'room_id', 'employee_id')
            ->wherePivot('role', 'assistant_faculty')
            ->withTimestamps();
    }

    public function allStaff(): BelongsToMany
    {
        return $this->belongsToMany(Employee::class, 'room_staff', 'room_id', 'employee_id')
            ->withPivot('role')
            ->withTimestamps();
    }
}
