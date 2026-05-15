<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Form extends Model
{
    protected $fillable = ['title', 'description', 'fields', 'slug', 'is_active', 'requires_auth'];

    protected $casts = [
        'fields' => 'array',
        'requires_auth' => 'boolean',
    ];

    protected static function boot()
    {
        parent::boot();
        static::creating(function ($form) {
            $form->slug = $form->slug ?? Str::slug($form->title);
        });
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(FormSubmission::class);
    }
}
