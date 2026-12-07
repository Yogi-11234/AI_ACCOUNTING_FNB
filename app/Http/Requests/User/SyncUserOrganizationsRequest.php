<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SyncUserOrganizationsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'organizational_unit_ids' => ['required', 'array'],
            'organizational_unit_ids.*' => ['integer', Rule::exists('organizational_units', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'primary_organizational_unit_id' => ['nullable', 'integer'],
        ];
    }
}
