<?php

namespace App\Http\Requests\Organization;

use App\Models\OrganizationalUnit;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrganizationalUnitRequest extends FormRequest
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

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'parent_id' => ['nullable', 'integer', Rule::exists('organizational_units', 'id')->whereNull('deleted_at')],
            'outlet_id' => [
                'nullable',
                'integer',
                Rule::exists('outlets', 'id')->whereNull('deleted_at'),
                Rule::unique('organizational_units', 'outlet_id'),
            ],
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9-]+$/', Rule::unique('organizational_units', 'code')],
            'name' => ['required', 'string', 'max:120'],
            'unit_type' => ['required', 'string', Rule::in(OrganizationalUnit::UNIT_TYPES)],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
