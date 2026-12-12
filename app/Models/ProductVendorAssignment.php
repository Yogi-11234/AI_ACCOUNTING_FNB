<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductVendorAssignment extends Model
{
    protected $attributes = [
        'is_preferred' => false,
        'is_active' => true,
    ];

    protected $fillable = [
        'product_id',
        'vendor_id',
        'vendor_sku',
        'order_unit_id',
        'is_preferred',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_preferred' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function orderUnit(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasurement::class, 'order_unit_id');
    }
}
