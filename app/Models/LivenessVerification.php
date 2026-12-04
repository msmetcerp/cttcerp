<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LivenessVerification extends Model
{
    use HasFactory;

    public const UPDATED_AT = null;

    protected $fillable = [
        'challenge_nonce',
        'challenge_type',
        'liveness_passed',
        'liveness_score',
        'suspected_attack_type',
        'frames_analyzed',
        'model_version',
        'inference_ms',
        'created_at',
    ];

    protected $casts = [
        'liveness_passed' => 'boolean',
        'liveness_score' => 'decimal:4',
        'frames_analyzed' => 'integer',
        'inference_ms' => 'integer',
        'created_at' => 'datetime',
    ];

    public function attendanceTransactions(): HasMany
    {
        return $this->hasMany(AttendanceTransaction::class, 'liveness_verification_id');
    }

    public function authenticationLogs(): HasMany
    {
        return $this->hasMany(AuthenticationLog::class, 'liveness_verification_id');
    }
}
