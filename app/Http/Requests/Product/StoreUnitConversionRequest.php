<?php

namespace App\Http\Requests\Product;

use App\Models\UnitConversion;
use App\Models\UnitOfMeasurement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreUnitConversionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'from_unit_id' => ['required', 'integer', Rule::exists('units_of_measurement', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'to_unit_id' => [
                'required',
                'integer',
                'different:from_unit_id',
                Rule::exists('units_of_measurement', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'conversion_factor' => ['required', 'numeric', 'gt:0', 'decimal:0,6'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $productId = $this->filled('product_id') ? (int) $this->input('product_id') : null;
                $fromUnit = UnitOfMeasurement::find((int) $this->input('from_unit_id'));
                $toUnit = UnitOfMeasurement::find((int) $this->input('to_unit_id'));

                if ($fromUnit === null || $toUnit === null) {
                    return;
                }

                if (! UnitConversion::areUnitsCompatible($fromUnit, $toUnit, $productId)) {
                    $validator->errors()->add(
                        'to_unit_id',
                        $productId === null
                            ? "Cannot configure global conversion between incompatible or packaging unit types ({$fromUnit->unit_type} -> {$toUnit->unit_type})."
                            : "Units {$fromUnit->code} ({$fromUnit->unit_type}) and {$toUnit->code} ({$toUnit->unit_type}) are incompatible."
                    );

                    return;
                }

                $duplicateQuery = UnitConversion::query()
                    ->where('from_unit_id', $fromUnit->id)
                    ->where('to_unit_id', $toUnit->id);
                $productId === null
                    ? $duplicateQuery->whereNull('product_id')
                    : $duplicateQuery->where('product_id', $productId);

                if ($duplicateQuery->exists()) {
                    $validator->errors()->add('from_unit_id', 'A conversion rule for this unit pair already exists.');

                    return;
                }

                // Verify mathematical consistency if reverse rule exists.
                $reverseQuery = UnitConversion::query()
                    ->where('from_unit_id', $toUnit->id)
                    ->where('to_unit_id', $fromUnit->id);
                $productId === null
                    ? $reverseQuery->whereNull('product_id')
                    : $reverseQuery->where('product_id', $productId);

                $reverse = $reverseQuery->first();
                if ($reverse !== null) {
                    $product = bcmul((string) $this->input('conversion_factor'), (string) $reverse->conversion_factor, 6);
                    $diff = abs((float) $product - 1.0);
                    if ($diff > 0.0001) {
                        $validator->errors()->add(
                            'conversion_factor',
                            'Conversion factor conflicts mathematically with the existing reverse conversion rule.'
                        );
                    }
                }
            },
        ];
    }
}
