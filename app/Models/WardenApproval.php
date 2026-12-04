<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WardenApproval extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'approver_user_id',
        'secondary_approver_user_id',
        'approval_type',
        'auth_method',
        'decision',
        'reason_code',
        'remarks',
        'approved_at',
        'secondary_approved_at',
    ];

    protected $casts = [
        'approved_at' => 'datetime',
        'secondary_approved_at' => 'datetime',
    ];

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approver_user_id');
    }

    public function secondaryApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'secondary_approver_user_id');
    }

    public function movementExceptions(): HasMany
    {
        return $this->hasMany(MovementException::class, 'warden_approval_id');
    }
}
