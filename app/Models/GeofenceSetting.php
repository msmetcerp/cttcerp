<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GeofenceSetting extends Model
{
    use HasFactory;

    public const CREATED_AT = null;

    protected $fillable = [
        'approved_location_id',
        'max_gps_accuracy_meters',
        'block_mock_location',
        'max_plausible_speed_kmh',
        'allow_wifi_bssid_fallback',
        'allow_dynamic_qr_fallback',
        'min_liveness_score',
        'min_face_match_1to1',
        'min_face_match_1ton',
        'updated_by_user_id',
    ];

    protected $casts = [
        'max_gps_accuracy_meters' => 'integer',
        'block_mock_location' => 'boolean',
        'max_plausible_speed_kmh' => 'integer',
        'allow_wifi_bssid_fallback' => 'boolean',
        'allow_dynamic_qr_fallback' => 'boolean',
        'min_liveness_score' => 'decimal:3',
        'min_face_match_1to1' => 'decimal:3',
        'min_face_match_1ton' => 'decimal:3',
        'updated_at' => 'datetime',
    ];

    public function approvedLocation(): BelongsTo
    {
        return $this->belongsTo(ApprovedLocation::class, 'approved_location_id');
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }
}
