<?php

namespace App\Models;

use Database\Factories\VendorContactFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class VendorContact extends Model
{
    /** @use HasFactory<VendorContactFactory> */
    use HasFactory, SoftDeletes;

    protected $attributes = [
        'is_primary' => false,
        'is_active' => true,
    ];

    protected $fillable = [
        'vendor_id',
        'name',
        'position',
        'phone',
        'email',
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

    protected function email(): Attribute
    {
        return Attribute::make(
            set: fn (?string $value): ?string => $value !== null ? strtolower(trim($value)) : null,
        );
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }
}
