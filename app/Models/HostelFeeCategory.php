<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HostelFeeCategory extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'is_refundable',
        'is_recurring',
        'default_tax_percentage',
        'gl_account_code',
        'is_active',
    ];

    protected $casts = [
        'is_refundable' => 'boolean',
        'is_recurring' => 'boolean',
        'default_tax_percentage' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function structureItems(): HasMany
    {
        return $this->hasMany(HostelFeeStructureItem::class, 'fee_category_id');
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(HostelInvoiceItem::class, 'fee_category_id');
    }
}
