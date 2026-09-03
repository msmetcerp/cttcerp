<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CmsDownload extends Model
{
    protected $fillable = [
        'title', 'category', 'description', 'file_path', 'external_url',
        'published_on', 'is_published', 'sort',
    ];

    protected function casts(): array
    {
        return [
            'published_on' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function fileUrl(): ?string
    {
        if (filled($this->file_path)) {
            return Storage::disk('public')->url($this->file_path);
        }

        return $this->external_url;
    }
}
