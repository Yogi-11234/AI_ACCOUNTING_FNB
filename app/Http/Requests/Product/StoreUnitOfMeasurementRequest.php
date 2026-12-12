<?php

namespace App\Http\Requests\Product;

use App\Models\UnitOfMeasurement;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreUnitOfMeasurementRequest extends FormRequest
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
        return [
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('units_of_measurement', 'code')],
            'name' => ['required', 'string', 'max:80'],
            'symbol' => ['nullable', 'string', 'max:20'],
            'unit_type' => ['required', 'string', Rule::in(UnitOfMeasurement::UNIT_TYPES)],
            'decimal_places' => ['sometimes', 'integer', 'min:0', 'max:6'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
