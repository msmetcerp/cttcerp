<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SkillGapAssessment extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'assessment_date' => 'date',
        'training_recommended' => 'boolean',
    ];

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
