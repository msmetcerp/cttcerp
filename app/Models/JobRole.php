<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JobRole extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'wiring_category_order' => 'array',
        'wiring_skill_orders' => 'array',
        'domain_marks_by_category' => 'array',
    ];

    public function assessmentCriterias()
    {
        return $this->belongsToMany(AssessmentCriteria::class, 'assessment_criteria_job_role')
                    ->withPivot('id', 'max_marks', 'min_marks', 'pass_marks', 'domain_min_marks', 'domain_max_marks', 'domain_pass_marks', 'sort_order')
                    ->withTimestamps();
    }

    public function employees()
    {
        return $this->hasMany(VendorEmployee::class);
    }

    public function skillKnowledgeBanks()
    {
        return $this->hasMany(SkillKnowledgeBank::class)->orderBy('sort_order');
    }
}
