<?php

namespace App\Http\Requests\Product;

use App\Models\UnitConversion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateUnitConversionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'conversion_factor' => ['sometimes', 'required', 'numeric', 'gt:0', 'decimal:0,6'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->has('conversion_factor')) {
                    return;
                }

                /** @var UnitConversion $conversion */
                $conversion = $this->route('unit_conversion');

                $reverseQuery = UnitConversion::query()
                    ->where('from_unit_id', $conversion->to_unit_id)
                    ->where('to_unit_id', $conversion->from_unit_id);

                $conversion->product_id === null
                    ? $reverseQuery->whereNull('product_id')
                    : $reverseQuery->where('product_id', $conversion->product_id);

                $reverse = $reverseQuery->first();
                if ($reverse !== null) {
                    $product = bcmul((string) $this->input('conversion_factor'), (string) $reverse->conversion_factor, 6);
                    if (abs((float) $product - 1.0) > 0.0001) {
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
