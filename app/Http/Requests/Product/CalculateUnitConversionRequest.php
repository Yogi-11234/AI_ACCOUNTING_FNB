<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CalculateUnitConversionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'quantity' => ['required', 'numeric', 'gte:0', 'decimal:0,6'],
            'from_unit_id' => ['required', 'integer', Rule::exists('units_of_measurement', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'to_unit_id' => ['required', 'integer', Rule::exists('units_of_measurement', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'product_id' => ['nullable', 'integer', Rule::exists('products', 'id')->where('is_active', true)->whereNull('deleted_at')],
        ];
    }
}
