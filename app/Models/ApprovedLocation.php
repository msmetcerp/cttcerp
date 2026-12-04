<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ApprovedLocation extends Model
{
    use HasFactory;

    protected $fillable = [
        'hostel_building_id',
        'name',
        'location_type',
        'center_latitude',
        'center_longitude',
        'radius_meters',
        'polygon_geojson',
        'wifi_bssid_hashes',
        'is_active',
    ];

    protected $casts = [
        'center_latitude' => 'decimal:7',
        'center_longitude' => 'decimal:7',
        'radius_meters' => 'integer',
        'polygon_geojson' => 'array',
        'wifi_bssid_hashes' => 'array',
        'is_active' => 'boolean',
    ];

    public function hostelBuilding(): BelongsTo
    {
        return $this->belongsTo(HostelBuilding::class, 'hostel_building_id');
    }

    public function geofenceSetting(): HasOne
    {
        return $this->hasOne(GeofenceSetting::class, 'approved_location_id');
    }

    public function attendanceTransactions(): HasMany
    {
        return $this->hasMany(AttendanceTransaction::class, 'approved_location_id');
    }
}
