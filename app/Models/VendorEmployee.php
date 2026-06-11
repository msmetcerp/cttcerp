<?php

namespace App\Models;

use App\Support\PublicMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class VendorEmployee extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function jobRole()
    {
        return $this->belongsTo(JobRole::class);
    }

    public function assessments()
    {
        return $this->hasMany(SkillGapAssessment::class);
    }

    public function skillGapAssignments()
    {
        return $this->hasMany(VendorSkillGapAssignment::class);
    }

    public function assignmentForAssessor(int $assessorId): ?VendorSkillGapAssignment
    {
        return $this->skillGapAssignments()
            ->where('assessor_id', $assessorId)
            ->first();
    }

    public function isAssessedByAssessor(int $assessorId): bool
    {
        return $this->skillGapAssignments()
            ->where('assessor_id', $assessorId)
            ->whereNotNull('skill_gap_assessment_id')
            ->exists();
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return PublicMedia::url($this->photo_path);
    }
}
