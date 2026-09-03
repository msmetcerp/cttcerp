<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CmsLink extends Model
{
    public const GROUPS = [
        'important' => 'Important Links',
        'extra' => 'Extra Links',
        'gst' => 'GST Related',
        'footer' => 'Footer',
    ];

    protected $fillable = ['group', 'title', 'url', 'is_active', 'sort'];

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
