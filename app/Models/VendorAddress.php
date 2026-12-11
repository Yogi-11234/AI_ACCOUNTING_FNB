<?php

namespace App\Models;

use Database\Factories\VendorAddressFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorAddress extends Model
{
    /** @use HasFactory<VendorAddressFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_REGISTERED = 'registered';
    public const TYPE_WAREHOUSE = 'warehouse';
    public const TYPE_DELIVERY = 'delivery';
    public const TYPE_BILLING = 'billing';

    /** @var list<string> */
    public const TYPES = [
        self::TYPE_REGISTERED,
        self::TYPE_WAREHOUSE,
        self::TYPE_DELIVERY,
        self::TYPE_BILLING,
    ];

    protected $attributes = [
        'address_type' => self::TYPE_REGISTERED,
        'country' => 'Indonesia',
        'is_primary' => false,
        'is_active' => true,
    ];

    protected $fillable = [
        'vendor_id',
        'address_type',
        'address_line',
        'province',
        'city',
        'district',
        'postal_code',
        'country',
        'is_primary',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
