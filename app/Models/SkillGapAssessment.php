<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkillGapAssessment extends Model
{
    use HasFactory;

    protected $guarded = [];

    public const STATUS_DRAFT = 'draft';

    public const STATUS_SUBMITTED = 'submitted';

    protected $casts = [
        'assessment_date' => 'date',
        'training_recommended' => 'boolean',
        'submitted_at' => 'datetime',
        'changes_log' => 'array',
    ];

    public function isDraft(): bool
    {
        return $this->status === self::STATUS_DRAFT;
    }

    public function isSubmitted(): bool
    {
        return $this->status === self::STATUS_SUBMITTED;
    }

    public function trainingRecommendedLabel(): string
    {
        $status = $this->training_recommended_status
            ?? ($this->training_recommended ? 'yes' : 'no');

        return match ($status) {
            'yes' => 'Yes',
            'no_already_competent' => 'No - Already Competent',
            default => 'No',
        };
    }

    public function vendorSkillGapAssignment(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(VendorSkillGapAssignment::class, 'skill_gap_assessment_id');
    }

    public function vendorEmployee()
    {
        return $this->belongsTo(VendorEmployee::class);
    }

    public function jobRole()
    {
        return $this->belongsTo(JobRole::class);
    }

    public function assessor()
    {
        return $this->belongsTo(User::class, 'assessor_id');
    }

    public function criteria()
    {
        return $this->hasMany(SkillGapAssessmentCriteria::class);
    }
}
