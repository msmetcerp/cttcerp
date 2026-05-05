<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomAsset extends Model
{
    protected $fillable = ['room_id', 'asset_master_id', 'quantity', 'condition', 'notes'];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function assetMaster(): BelongsTo
    {
        return $this->belongsTo(AssetMaster::class);
    }
}
