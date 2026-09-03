<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class CmsBanner extends Model
{
    protected $fillable = [
        'title',
        'subtitle',
        'badge',
        'note',
        'media_type',
        'image_path',
        'video_path',
        'video_url',
        'duration',
        'link_url',
        'button_text',
        'button2_text',
        'button2_url',
        'is_active',
        'sort',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'duration' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function isVideo(): bool
    {
        return ($this->media_type ?? 'image') === 'video'
            || filled($this->video_path)
            || filled($this->video_url);
    }

    public function isImage(): bool
    {
        return ! $this->isVideo();
    }

    public function mediaUrl(): ?string
    {
        if ($this->isVideo()) {
            if ($this->video_path && Storage::disk('public')->exists($this->video_path)) {
                return Storage::disk('public')->url($this->video_path);
            }

            if (filled($this->video_url)) {
                return $this->video_url;
            }
        }

        if ($this->image_path) {
            if (Storage::disk('public')->exists($this->image_path)) {
                return Storage::disk('public')->url($this->image_path);
            }

            if (file_exists(public_path($this->image_path))) {
                return asset($this->image_path);
            }

            return Storage::disk('public')->url($this->image_path);
        }

        return null;
    }

    public function imageUrl(): ?string
    {
        return $this->mediaUrl();
    }
}
