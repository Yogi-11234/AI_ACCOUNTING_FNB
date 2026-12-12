<?php

namespace App\Http\Requests\Product;

use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncProductVendorsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'vendor_assignments' => ['required', 'array'],
            'vendor_assignments.*.vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')->where('status', Vendor::STATUS_ACTIVE)->whereNull('deleted_at')],
            'vendor_assignments.*.vendor_sku' => ['nullable', 'string', 'max:60'],
            'vendor_assignments.*.order_unit_id' => ['nullable', 'integer', Rule::exists('units_of_measurement', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'vendor_assignments.*.is_preferred' => ['sometimes', 'boolean'],
            'vendor_assignments.*.is_active' => ['sometimes', 'boolean'],
            'vendor_assignments.*.notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
