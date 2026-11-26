<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AssessmentCriteria extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function specificSkill()
    {
        return $this->belongsTo(SpecificSkill::class);
    }

    public function jobRoles()
    {
        return $this->belongsToMany(JobRole::class, 'assessment_criteria_job_role')
                    ->withPivot('max_marks', 'min_marks', 'pass_marks', 'domain_min_marks', 'domain_max_marks', 'domain_pass_marks', 'sort_order')
                    ->withTimestamps();
    }
}
