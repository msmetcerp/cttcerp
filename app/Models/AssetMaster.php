<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AssetMaster extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'type',
        'unit',
        'brand',
        'description',
        'specifications',
    ];

    protected $casts = [
        'specifications' => 'array',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function roomAssets(): HasMany
    {
        return $this->hasMany(RoomAsset::class);
    }
}
