<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceDevice extends Model
{
    use HasFactory;

    protected $fillable = [
        'device_uuid',
        'device_type',
        'user_id',
        'hostel_building_id',
        'device_name',
        'device_fingerprint_hash',
        'public_key_pem',
        'last_synced_seq',
        'status',
        'last_heartbeat_at',
    ];

    protected $casts = [
        'last_synced_seq' => 'integer',
        'last_heartbeat_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function hostelBuilding(): BelongsTo
    {
        return $this->belongsTo(HostelBuilding::class, 'hostel_building_id');
    }

    public function attendanceTransactions(): HasMany
    {
        return $this->hasMany(AttendanceTransaction::class, 'attendance_device_id');
    }

    public function authenticationLogs(): HasMany
    {
        return $this->hasMany(AuthenticationLog::class, 'attendance_device_id');
    }
}
