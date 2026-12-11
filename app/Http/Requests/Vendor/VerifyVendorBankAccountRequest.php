<?php

namespace App\Http\Requests\Vendor;

use App\Models\VendorBankAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyVendorBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'verification_status' => [
                'required',
                'string',
                Rule::in([VendorBankAccount::VERIFICATION_VERIFIED, VendorBankAccount::VERIFICATION_REJECTED]),
            ],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}
