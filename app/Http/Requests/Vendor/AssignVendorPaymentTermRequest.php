<?php

namespace App\Http\Requests\Vendor;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignVendorPaymentTermRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'payment_term_id' => [
                'nullable',
                'integer',
                Rule::exists('payment_terms', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
        ];
    }
}
