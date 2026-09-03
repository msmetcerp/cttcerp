<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CmsGalleryAlbum extends Model
{
    protected $fillable = ['title', 'slug', 'cover_path', 'description', 'is_published', 'sort'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $album) {
            if (blank($album->slug) && filled($album->title)) {
                $album->slug = Str::slug($album->title);
            }
        });
    }

    public function photos(): HasMany
    {
        return $this->hasMany(CmsGalleryPhoto::class, 'album_id')->orderBy('sort');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function coverUrl(): ?string
    {
        if ($this->cover_path) {
            return Storage::disk('public')->url($this->cover_path);
        }

        $first = $this->photos->first();

        return $first?->imageUrl();
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
