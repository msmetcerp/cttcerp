<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TimeSlot extends Model
{
    protected $fillable = ['name', 'start_time', 'end_time', 'is_active'];

    public function schedules(): HasMany
    {
        return $this->hasMany(Schedule::class);
    }
}
