<?php

namespace App\Http\Requests\Vendor;

use App\Models\Vendor;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVendorRequest extends FormRequest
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
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtolower(trim($this->input('email')))]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string', 'max:30', 'regex:/^[A-Z0-9-]+$/', Rule::unique('vendors', 'code')],
            'name' => [
                'required',
                'string',
                'max:150',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value)) {
                        return;
                    }

                    $exists = Vendor::query()
                        ->whereRaw('LOWER(name) = ?', [strtolower(trim($value))])
                        ->exists();

                    if ($exists) {
                        $fail('A vendor with this name already exists.');
                    }
                },
            ],
            'legal_name' => ['nullable', 'string', 'max:180'],
            'vendor_type' => ['sometimes', 'string', Rule::in(Vendor::TYPES)],
            'business_id_number' => ['nullable', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:1000'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'website' => ['nullable', 'url', 'max:255'],
            'payment_term_id' => ['nullable', 'integer', Rule::exists('payment_terms', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'registration_date' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => ['integer', Rule::exists('vendor_categories', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'primary_category_id' => ['nullable', 'integer'],
        ];
    }
}
