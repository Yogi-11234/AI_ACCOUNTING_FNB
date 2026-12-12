<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

class UnitConversion extends Model
{
    use SoftDeletes;

    protected $attributes = [
        'is_active' => true,
    ];

    protected $fillable = [
        'product_id',
        'from_unit_id',
        'to_unit_id',
        'conversion_factor',
        'is_active',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'conversion_factor' => 'decimal:6',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function fromUnit(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasurement::class, 'from_unit_id');
    }

    public function toUnit(): BelongsTo
    {
        return $this->belongsTo(UnitOfMeasurement::class, 'to_unit_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Determine whether two units can have a conversion rule configured.
     */
    public static function areUnitsCompatible(
        UnitOfMeasurement $fromUnit,
        UnitOfMeasurement $toUnit,
        ?int $productId = null
    ): bool {
        if ($fromUnit->id === $toUnit->id) {
            return false;
        }

        // Global conversions require identical physical non-packaging unit types.
        if ($productId === null) {
            return $fromUnit->unit_type === $toUnit->unit_type
                && $fromUnit->unit_type !== UnitOfMeasurement::TYPE_PACKAGING;
        }

        // Product-specific conversions support identical physical types or explicit packaging links.
        if ($fromUnit->unit_type === $toUnit->unit_type) {
            return true;
        }

        return $fromUnit->unit_type === UnitOfMeasurement::TYPE_PACKAGING
            || $toUnit->unit_type === UnitOfMeasurement::TYPE_PACKAGING;
    }

    /**
     * Convert a decimal quantity deterministically using bcmath and unit rounding rules.
     *
     * @return array{
     *     input_quantity: string,
     *     converted_quantity: string,
     *     effective_factor: string,
     *     direction: string,
     *     conversion_id: int|null,
     *     from_unit: UnitOfMeasurement,
     *     to_unit: UnitOfMeasurement
     * }
     */
    public static function convertQuantity(
        string $quantity,
        int $fromUnitId,
        int $toUnitId,
        ?int $productId = null
    ): array {
        $fromUnit = UnitOfMeasurement::query()->where('is_active', true)->find($fromUnitId);
        $toUnit = UnitOfMeasurement::query()->where('is_active', true)->find($toUnitId);

        if ($fromUnit === null || $toUnit === null) {
            throw ValidationException::withMessages([
                'unit' => ['Both source and target units must exist and be active.'],
            ]);
        }

        if ($productId !== null) {
            $productActive = Product::query()->where('id', $productId)->where('is_active', true)->exists();
            if (! $productActive) {
                throw ValidationException::withMessages([
                    'product_id' => ['Referenced product must exist and be active.'],
                ]);
            }
        }

        if ($fromUnitId === $toUnitId) {
            return [
                'input_quantity' => $quantity,
                'converted_quantity' => self::roundHalfUp($quantity, $toUnit->decimal_places),
                'effective_factor' => '1.000000',
                'direction' => 'identity',
                'conversion_id' => null,
                'from_unit' => $fromUnit,
                'to_unit' => $toUnit,
            ];
        }

        $direct = self::findActiveRule($fromUnitId, $toUnitId, $productId);
        if ($direct !== null) {
            $factor = (string) $direct->conversion_factor;
            $raw = bcmul($quantity, $factor, 12);

            return [
                'input_quantity' => $quantity,
                'converted_quantity' => self::roundHalfUp($raw, $toUnit->decimal_places),
                'effective_factor' => $factor,
                'direction' => 'direct',
                'conversion_id' => $direct->id,
                'from_unit' => $fromUnit,
                'to_unit' => $toUnit,
            ];
        }

        $reverse = self::findActiveRule($toUnitId, $fromUnitId, $productId);
        if ($reverse !== null && bccomp((string) $reverse->conversion_factor, '0', 6) > 0) {
            $reverseFactor = (string) $reverse->conversion_factor;
            $raw = bcdiv($quantity, $reverseFactor, 12);
            $effectiveFactor = bcdiv('1', $reverseFactor, 6);

            return [
                'input_quantity' => $quantity,
                'converted_quantity' => self::roundHalfUp($raw, $toUnit->decimal_places),
                'effective_factor' => $effectiveFactor,
                'direction' => 'inverse',
                'conversion_id' => $reverse->id,
                'from_unit' => $fromUnit,
                'to_unit' => $toUnit,
            ];
        }

        throw ValidationException::withMessages([
            'conversion' => ["No active compatible conversion exists from {$fromUnit->code} to {$toUnit->code}."],
        ]);
    }

    /**
     * Find an active product-specific conversion first, then fall back to global conversion.
     */
    private static function findActiveRule(int $fromUnitId, int $toUnitId, ?int $productId): ?self
    {
        if ($productId !== null) {
            $specific = self::query()
                ->active()
                ->where('product_id', $productId)
                ->where('from_unit_id', $fromUnitId)
                ->where('to_unit_id', $toUnitId)
                ->first();

            if ($specific !== null) {
                return $specific;
            }
        }

        return self::query()
            ->active()
            ->whereNull('product_id')
            ->where('from_unit_id', $fromUnitId)
            ->where('to_unit_id', $toUnitId)
            ->first();
    }

    /**
     * Perform deterministic half-up decimal rounding using bcmath string arithmetic.
     */
    public static function roundHalfUp(string $number, int $precision): string
    {
        $precision = max(0, min($precision, 6));
        if (str_starts_with($number, '-')) {
            return '-' . self::roundHalfUp(substr($number, 1), $precision);
        }

        $increment = $precision === 0 ? '0.5' : '0.' . str_repeat('0', $precision) . '5';
        $adjusted = bcadd($number, $increment, $precision + 2);

        return bcadd($adjusted, '0', $precision);
    }
}
