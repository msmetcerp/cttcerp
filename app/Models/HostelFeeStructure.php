<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostelFeeStructure extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'academic_year',
        'building_id',
        'room_type',
        'ac_type',
        'billing_cycle',
        'effective_from',
        'effective_to',
        'is_active',
    ];

    protected $casts = [
        'effective_from' => 'date',
        'effective_to' => 'date',
        'is_active' => 'boolean',
    ];

    public function building(): BelongsTo
    {
        return $this->belongsTo(HostelBuilding::class, 'building_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(HostelFeeStructureItem::class, 'fee_structure_id');
    }
}
