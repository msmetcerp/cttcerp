<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorEmployeePdfExport extends Model
{
    protected $fillable = [
        'user_id',
        'vendor_id',
        'batch_id',
        'status',
        'total_employees',
        'processed_employees',
        'file_path',
        'file_name',
        'error_message',
    ];

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
