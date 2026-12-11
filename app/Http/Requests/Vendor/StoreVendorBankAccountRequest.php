<?php

namespace App\Http\Requests\Vendor;

use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVendorBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('account_number'))) {
            $this->merge(['account_number' => preg_replace('/\s+/', '', trim($this->input('account_number')))]);
        }
        if (is_string($this->input('currency'))) {
            $this->merge(['currency' => strtoupper(trim($this->input('currency')))]);
        }
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        /** @var Vendor $vendor */
        $vendor = $this->route('vendor');

        return [
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_code' => ['nullable', 'string', 'max:20'],
            'account_number' => [
                'required',
                'string',
                'max:50',
                'regex:/^[0-9-]+$/',
                Rule::unique('vendor_bank_accounts', 'account_number')
                    ->where('vendor_id', $vendor->id)
                    ->where('bank_name', (string) $this->input('bank_name'))
                    ->whereNull('deleted_at'),
            ],
            'account_holder_name' => ['required', 'string', 'max:150'],
            'branch_name' => ['nullable', 'string', 'max:120'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'is_primary' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
