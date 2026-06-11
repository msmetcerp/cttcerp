<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SpecificSkill extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function skillCategory()
    {
        return $this->belongsTo(SkillCategory::class);
    }

    public function assessmentCriterias()
    {
        return $this->hasMany(AssessmentCriteria::class);
    }
}
