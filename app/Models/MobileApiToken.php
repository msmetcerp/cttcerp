<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MobileApiToken extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'attendance_device_id',
        'token_hash',
        'refresh_token_hash',
        'device_fingerprint_hash',
        'expires_at',
        'refresh_expires_at',
        'revoked_at',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'refresh_expires_at' => 'datetime',
            'revoked_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(AttendanceDevice::class, 'attendance_device_id');
    }

    public function isActive(): bool
    {
        return $this->revoked_at === null
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    public function isRefreshValid(): bool
    {
        return $this->revoked_at === null
            && $this->refresh_token_hash !== null
            && $this->refresh_expires_at !== null
            && $this->refresh_expires_at->isFuture();
    }

    public function revoke(): void
    {
        $this->forceFill([
            'revoked_at' => now(),
        ])->save();
    }

    /**
     * Issue a new cryptographically secure SHA-256 Bearer access + refresh token pair.
     *
     * @return array{token: self, access_token: string, refresh_token: string, expires_in: int}
     */
    public static function issuePair(
        User $user,
        ?AttendanceDevice $device = null,
        ?string $deviceFingerprintHash = null,
        int $accessTtlMinutes = 15,
        int $refreshTtlDays = 14,
    ): array {
        $plainAccess = 'cttc_at_' . bin2hex(random_bytes(28));
        $plainRefresh = 'cttc_rt_' . bin2hex(random_bytes(32));

        $token = self::create([
            'user_id' => $user->id,
            'attendance_device_id' => $device?->id,
            'token_hash' => hash('sha256', $plainAccess),
            'refresh_token_hash' => hash('sha256', $plainRefresh),
            'device_fingerprint_hash' => $deviceFingerprintHash ?? $device?->device_fingerprint_hash,
            'expires_at' => now()->addMinutes($accessTtlMinutes),
            'refresh_expires_at' => now()->addDays($refreshTtlDays),
        ]);

        return [
            'token' => $token,
            'access_token' => $plainAccess,
            'refresh_token' => $plainRefresh,
            'expires_in' => $accessTtlMinutes * 60,
        ];
    }
}
