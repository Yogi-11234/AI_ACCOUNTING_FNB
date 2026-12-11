<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VendorTaxProfile extends Model
{
    protected $attributes = [
        'is_pkp' => false,
    ];

    protected $fillable = [
        'vendor_id',
        'npwp',
        'is_pkp',
        'tax_identification_number',
        'tax_registered_name',
        'tax_registered_address',
        'notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_pkp' => 'boolean',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
