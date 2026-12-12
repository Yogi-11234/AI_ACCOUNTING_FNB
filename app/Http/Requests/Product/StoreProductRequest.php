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

class StoreProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $trimmed = strtoupper(trim($this->input('code')));
            $this->merge(['code' => $trimmed === '' ? null : $trimmed]);
        }
        if (is_string($this->input('name'))) {
            $this->merge(['name' => trim($this->input('name'))]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:40', 'regex:/^[A-Z0-9-]+$/', Rule::unique('products', 'code')],
            'name' => [
                'required',
                'string',
                'max:150',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }
                    $exists = Product::query()
                        ->whereRaw('LOWER(name) = ?', [strtolower(trim($value))])
                        ->exists();
                    if ($exists) {
                        $fail('A product or ingredient with this name already exists.');
                    }
                },
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'product_category_id' => ['required', 'integer', Rule::exists('product_categories', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'product_type' => ['required', 'string', Rule::in(Product::TYPES)],
            'base_unit_id' => ['required', 'integer', Rule::exists('units_of_measurement', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'purchase_unit_id' => ['nullable', 'integer', Rule::exists('units_of_measurement', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'preferred_vendor_id' => ['nullable', 'integer', Rule::exists('vendors', 'id')->where('status', Vendor::STATUS_ACTIVE)->whereNull('deleted_at')],
            'is_sellable' => ['sometimes', 'boolean'],
            'is_ingredient' => ['sometimes', 'boolean'],
            'is_purchasable' => ['sometimes', 'boolean'],
            'is_producible' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'vendor_assignments' => ['sometimes', 'array'],
            'vendor_assignments.*.vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')->where('status', Vendor::STATUS_ACTIVE)->whereNull('deleted_at')],
            'vendor_assignments.*.vendor_sku' => ['nullable', 'string', 'max:60'],
            'vendor_assignments.*.order_unit_id' => ['nullable', 'integer', Rule::exists('units_of_measurement', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'vendor_assignments.*.is_preferred' => ['sometimes', 'boolean'],
            'vendor_assignments.*.notes' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty() || ! $this->filled('purchase_unit_id')) {
                    return;
                }

                $baseUnit = UnitOfMeasurement::find((int) $this->input('base_unit_id'));
                $purchaseUnit = UnitOfMeasurement::find((int) $this->input('purchase_unit_id'));

                if ($baseUnit !== null && $purchaseUnit !== null && $baseUnit->id !== $purchaseUnit->id) {
                    if (! UnitConversion::areUnitsCompatible($purchaseUnit, $baseUnit, 1)) {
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
