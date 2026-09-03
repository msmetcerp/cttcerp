<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CmsNotice extends Model
{
    public const TYPES = [
        'advertisement' => 'Advertisement',
        'tender' => 'Tender / Notice',
        'news' => 'News',
    ];

    protected $fillable = [
        'type', 'title', 'slug', 'body', 'published_on', 'expires_on',
        'file_path', 'external_url', 'is_featured', 'is_published', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'published_on' => 'date',
            'expires_on' => 'date',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $notice) {
            if (blank($notice->slug) && filled($notice->title)) {
                $notice->slug = Str::slug($notice->title).'-'.Str::random(4);
            }
        });
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where(function (Builder $q) {
                $q->whereNull('expires_on')->orWhereDate('expires_on', '>=', now()->toDateString());
            });
    }

    public function fileUrl(): ?string
    {
        if (blank($this->file_path)) {
            return $this->external_url;
        }

        return Storage::disk('public')->url($this->file_path);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
