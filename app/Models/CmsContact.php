<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CmsContact extends Model
{
    public const TYPES = [
        'centre' => 'Centre / Campus',
        'department' => 'Department Number',
    ];

    protected $fillable = [
        'type', 'name', 'address', 'phone', 'email', 'extra', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
