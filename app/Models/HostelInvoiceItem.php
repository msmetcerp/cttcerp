<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HostelInvoiceItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'fee_category_id',
        'description',
        'unit_amount',
        'discount_amount',
        'net_amount',
    ];

    protected $casts = [
        'unit_amount' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'net_amount' => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(HostelInvoice::class, 'invoice_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(HostelFeeCategory::class, 'fee_category_id');
    }
}
