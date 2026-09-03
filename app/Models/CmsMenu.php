<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CmsMenu extends Model
{
    protected $fillable = [
        'location', 'label', 'url', 'page_id', 'parent_id',
        'is_external', 'open_in_new_tab', 'is_active', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'is_external' => 'boolean',
            'open_in_new_tab' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(CmsPage::class, 'page_id');
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function href(): string
    {
        if (filled($this->url)) {
            return $this->url;
        }

        if ($this->page) {
            return route('site.page', $this->page->slug);
        }

        return '#';
    }
}
