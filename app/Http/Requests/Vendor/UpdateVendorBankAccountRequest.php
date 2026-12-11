<?php

namespace App\Http\Requests\Vendor;

use App\Models\Vendor;
use App\Models\VendorBankAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVendorBankAccountRequest extends FormRequest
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
        /** @var VendorBankAccount $bankAccount */
        $bankAccount = $this->route('bank_account');

        return [
            'bank_name' => ['sometimes', 'required', 'string', 'max:100'],
            'bank_code' => ['nullable', 'string', 'max:20'],
            'account_number' => [
                'sometimes',
                'required',
                'string',
                'max:50',
                'regex:/^[0-9-]+$/',
                Rule::unique('vendor_bank_accounts', 'account_number')
                    ->where('vendor_id', $vendor->id)
                    ->where('bank_name', (string) ($this->input('bank_name') ?? $bankAccount->bank_name))
                    ->whereNull('deleted_at')
                    ->ignore($bankAccount->id),
            ],
            'account_holder_name' => ['sometimes', 'required', 'string', 'max:150'],
            'branch_name' => ['nullable', 'string', 'max:120'],
            'currency' => ['sometimes', 'required', 'string', 'size:3'],
            'is_primary' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
