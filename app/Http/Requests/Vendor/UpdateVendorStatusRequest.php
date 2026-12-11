<?php

namespace App\Http\Requests\Vendor;

use App\Models\Vendor;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateVendorStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::in(Vendor::STATUSES)],
            'reason' => [
                Rule::requiredIf(fn (): bool => in_array($this->input('status'), [Vendor::STATUS_INACTIVE, Vendor::STATUS_SUSPENDED], true)),
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }
}
