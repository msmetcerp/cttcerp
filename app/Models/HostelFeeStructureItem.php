<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostelFeeStructureItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'fee_structure_id',
        'fee_category_id',
        'amount',
        'is_optional',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_optional' => 'boolean',
    ];

    public function structure(): BelongsTo
    {
        return $this->belongsTo(HostelFeeStructure::class, 'fee_structure_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(HostelFeeCategory::class, 'fee_category_id');
    }
}
