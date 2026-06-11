<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorSkillGapAssignment extends Model
{
    protected $fillable = [
        'vendor_id',
        'vendor_employee_id',
        'assessor_id',
        'assigned_by',
        'signed_by',
        'signed_at',
        'status',
        'skill_gap_assessment_id',
        'admin_notes',
    ];

    protected $casts = [
        'signed_at' => 'datetime',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function vendorEmployee(): BelongsTo
    {
        return $this->belongsTo(VendorEmployee::class);
    }

    public function assessor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessor_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function signedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by');
    }

    public function skillGapAssessment(): BelongsTo
    {
        return $this->belongsTo(SkillGapAssessment::class);
    }

    public function isReleased(): bool
    {
        return in_array($this->status, ['released', 'completed'], true) && $this->signed_at !== null;
    }

    public function isPendingForAssessor(): bool
    {
        return $this->status === 'released' && $this->skill_gap_assessment_id === null;
    }

    public function isAssessedByThisAssessor(): bool
    {
        return $this->skill_gap_assessment_id !== null;
    }

    public static function activeForEmployeeAndAssessor(int $vendorEmployeeId, int $assessorId): ?self
    {
        return self::query()
            ->where('vendor_employee_id', $vendorEmployeeId)
            ->where('assessor_id', $assessorId)
            ->whereIn('status', ['draft', 'released'])
            ->first();
    }

    public static function hasActiveAssignment(int $vendorEmployeeId, int $assessorId): bool
    {
        return self::activeForEmployeeAndAssessor($vendorEmployeeId, $assessorId) !== null;
    }
}
