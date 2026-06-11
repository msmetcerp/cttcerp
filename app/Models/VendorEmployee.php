<?php

namespace App\Models;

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
}
