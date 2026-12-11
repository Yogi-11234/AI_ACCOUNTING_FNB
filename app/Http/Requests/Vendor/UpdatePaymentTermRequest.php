<?php

namespace App\Http\Requests\Vendor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePaymentTermRequest extends FormRequest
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
        $term = $this->route('payment_term');

        return [
            'code' => ['sometimes', 'required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('payment_terms', 'code')->ignore($term)],
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'due_days' => ['sometimes', 'required', 'integer', 'min:0', 'max:365'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
