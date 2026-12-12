<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    public const TYPE_SELLABLE_PRODUCT = 'sellable_product';
    public const TYPE_RAW_INGREDIENT = 'raw_ingredient';
    public const TYPE_PROCESSED_INGREDIENT = 'processed_ingredient';
    public const TYPE_PACKAGING = 'packaging';
    public const TYPE_OPERATIONAL_SUPPLY = 'operational_supply';

    /** @var list<string> */
    public const TYPES = [
        self::TYPE_SELLABLE_PRODUCT,
        self::TYPE_RAW_INGREDIENT,
        self::TYPE_PROCESSED_INGREDIENT,
        self::TYPE_PACKAGING,
        self::TYPE_OPERATIONAL_SUPPLY,
    ];

    /** @var list<string> */
    public const INGREDIENT_TYPES = [
        self::TYPE_RAW_INGREDIENT,
        self::TYPE_PROCESSED_INGREDIENT,
    ];

    protected $attributes = [
        'is_sellable' => false,
        'is_ingredient' => false,
        'is_purchasable' => false,
        'is_producible' => false,
        'is_active' => true,
    ];

    protected $fillable = [
        'code',
        'name',
        'description',
        'product_category_id',
        'product_type',
        'base_unit_id',
        'purchase_unit_id',
        'preferred_vendor_id',
        'is_sellable',
        'is_ingredient',
        'is_purchasable',
        'is_producible',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_sellable' => 'boolean',
            'is_ingredient' => 'boolean',
            'is_purchasable' => 'boolean',
            'is_producible' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected function code(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => strtoupper(trim($value)),
        );
    }

    /**
     * Generate the next unique code using PRD- or ING- prefix.
     */
    public static function generateNextCode(string $prefix = 'PRD'): string
    {
        $prefix = strtoupper(trim($prefix));
        $nextNumber = ((int) self::withTrashed()->max('id')) + 1;

        do {
            $candidate = $prefix . '-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = self::withTrashed()->where('code', $candidate)->exists();
            $nextNumber++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Derive default capability flags for a given product_type.
     *
     * @return array<string, bool>
     */
    public static function defaultCapabilitiesForType(string $productType): array
    {
        return match ($productType) {
            self::TYPE_SELLABLE_PRODUCT => [
                'is_sellable' => true,
                'is_ingredient' => false,
                'is_purchasable' => false,
                'is_producible' => true,
            ],
            self::TYPE_RAW_INGREDIENT => [
                'is_sellable' => false,
                'is_ingredient' => true,
                'is_purchasable' => true,
                'is_producible' => false,
            ],
            self::TYPE_PROCESSED_INGREDIENT => [
                'is_sellable' => false,
                'is_ingredient' => true,
                'is_purchasable' => false,
                'is_producible' => true,
            ],
            self::TYPE_PACKAGING, self::TYPE_OPERATIONAL_SUPPLY => [
                'is_sellable' => false,
                'is_ingredient' => false,
                'is_purchasable' => true,
                'is_producible' => false,
            ],
            default => [
                'is_sellable' => false,
                'is_ingredient' => false,
                'is_purchasable' => false,
                'is_producible' => false,
            ],
        };
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function baseUnit(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasurement::class, 'base_unit_id');
    }

    public function purchaseUnit(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasurement::class, 'purchase_unit_id');
    }

    public function preferredVendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class, 'preferred_vendor_id');
    }

    public function vendorAssignments(): HasMany
    {
        return $this->hasMany(ProductVendorAssignment::class)->orderByDesc('is_preferred')->orderBy('id');
    }

    public function vendors(): BelongsToMany
    {
        return $this->belongsToMany(Vendor::class, 'product_vendor_assignments')
            ->withPivot(['vendor_sku', 'order_unit_id', 'is_preferred', 'is_active', 'notes'])
            ->withTimestamps();
    }

    public function unitConversions(): HasMany
    {
        return $this->hasMany(UnitConversion::class);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeIngredients(Builder $query): Builder
    {
        return $query->where('is_ingredient', true);
    }
}
