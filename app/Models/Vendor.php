<?php

namespace App\Models;

use App\Support\PublicMedia;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Vendor extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'partner_names',
        'address',
        'email',
        'phone',
        'logo_path',
        'is_active',
    ];

    protected $casts = [
        'partner_names' => 'array',
    ];

    public function employees()
    {
        return $this->hasMany(VendorEmployee::class);
    }

    public function skillGapAssignments()
    {
        return $this->hasMany(VendorSkillGapAssignment::class);
    }

    public function getLogoUrlAttribute(): ?string
    {
        return PublicMedia::url($this->logo_path);
    }
}
