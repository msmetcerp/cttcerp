<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeType extends Model
{
    protected $fillable = ['name', 'code', 'default_amount', 'description'];

    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }
}
