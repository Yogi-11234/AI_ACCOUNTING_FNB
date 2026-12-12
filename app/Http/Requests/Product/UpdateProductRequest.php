<?php

namespace App\Http\Requests\Product;

use App\Models\Product;
use App\Models\UnitConversion;
use App\Models\UnitOfMeasurement;
use App\Models\Vendor;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => strtoupper(trim($this->input('code')))]);
        }
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Product $product */
        $product = $this->route('product') ?? $this->route('ingredient');

        return [
            'code' => ['sometimes', 'required', 'string', 'max:40', 'regex:/^[A-Z0-9-]+$/', Rule::unique('products', 'code')->ignore($product)],
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:150',
                function (string $attribute, mixed $value, Closure $fail) use ($product): void {
                    if (! is_string($value)) {
                        return;
                    }
                    $exists = Product::query()
                        ->where('id', '!=', $product->id)
                        ->whereRaw('LOWER(name) = ?', [strtolower(trim($value))])
                        ->exists();
                    if ($exists) {
                        $fail('A product or ingredient with this name already exists.');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'product_category_id' => ['sometimes', 'required', 'integer', Rule::exists('product_categories', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'product_type' => ['sometimes', 'required', 'string', Rule::in(Product::TYPES)],
            'base_unit_id' => ['sometimes', 'required', 'integer', Rule::exists('units_of_measurement', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'purchase_unit_id' => ['nullable', 'integer', Rule::exists('units_of_measurement', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'preferred_vendor_id' => ['nullable', 'integer', Rule::exists('vendors', 'id')->where('status', Vendor::STATUS_ACTIVE)->whereNull('deleted_at')],
            'is_sellable' => ['sometimes', 'boolean'],
            'is_ingredient' => ['sometimes', 'boolean'],
            'is_purchasable' => ['sometimes', 'boolean'],
            'is_producible' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Product $product */
                $product = $this->route('product') ?? $this->route('ingredient');
                $baseUnitId = (int) ($this->input('base_unit_id') ?? $product->base_unit_id);
                $purchaseUnitId = $this->exists('purchase_unit_id')
                    ? ($this->input('purchase_unit_id') !== null ? (int) $this->input('purchase_unit_id') : null)
                    : $product->purchase_unit_id;

                if ($purchaseUnitId !== null && $purchaseUnitId !== $baseUnitId) {
                    $baseUnit = UnitOfMeasurement::find($baseUnitId);
                    $purchaseUnit = UnitOfMeasurement::find($purchaseUnitId);

                    if ($baseUnit !== null && $purchaseUnit !== null && ! UnitConversion::areUnitsCompatible($purchaseUnit, $baseUnit, $product->id)) {
                        $validator->errors()->add(
                            'purchase_unit_id',
                            "Purchase unit {$purchaseUnit->code} ({$purchaseUnit->unit_type}) is incompatible with base unit {$baseUnit->code} ({$baseUnit->unit_type})."
                        );
                    }
                }
            },
        ];
    }
}
