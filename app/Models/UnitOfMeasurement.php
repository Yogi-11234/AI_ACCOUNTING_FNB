<?php

namespace App\Models;

use Database\Factories\UnitOfMeasurementFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class UnitOfMeasurement extends Model
{
    /** @use HasFactory<UnitOfMeasurementFactory> */
    use HasFactory, SoftDeletes;

    protected $table = 'units_of_measurement';

    public const TYPE_WEIGHT = 'weight';
    public const TYPE_VOLUME = 'volume';
    public const TYPE_COUNT = 'count';
    public const TYPE_PACKAGING = 'packaging';

    /** @var list<string> */
    public const UNIT_TYPES = [
        self::TYPE_WEIGHT,
        self::TYPE_VOLUME,
        self::TYPE_COUNT,
        self::TYPE_PACKAGING,
    ];

    protected $attributes = [
        'decimal_places' => 3,
        'is_active' => true,
    ];

    protected $fillable = [
        'code',
        'name',
        'symbol',
        'unit_type',
        'decimal_places',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'decimal_places' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected function code(): Attribute
    {
        return Attribute::make(
            set: fn (string $value): string => strtoupper(trim($value)),
        );
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class, 'base_unit_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
