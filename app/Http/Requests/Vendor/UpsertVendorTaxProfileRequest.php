<?php

namespace App\Http\Requests\Vendor;

use Illuminate\Foundation\Http\FormRequest;

class UpsertVendorTaxProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('npwp'))) {
            $trimmed = trim($this->input('npwp'));
            $this->merge(['npwp' => $trimmed === '' ? null : $trimmed]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'npwp' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^(\d{15}|\d{16}|\d{2}\.\d{3}\.\d{3}\.\d-\d{3}\.\d{3})$/',
            ],
            'is_pkp' => ['required', 'boolean'],
            'tax_identification_number' => ['nullable', 'string', 'max:50'],
            'tax_registered_name' => ['nullable', 'string', 'max:150'],
            'tax_registered_address' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
