<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Course extends Model
{
    protected $fillable = ['name', 'course_type', 'code', 'short_code', 'description', 'duration_days', 'is_active'];

    public function modules(): HasMany
    {
        return $this->hasMany(Module::class);
    }

    public function coordinators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'course_coordinator');
    }
}
