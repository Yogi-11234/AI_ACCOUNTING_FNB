<?php

namespace App\Http\Requests\Employee;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferEmployeeRequest extends FormRequest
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
            'to_organizational_unit_id' => [
                'required',
                'integer',
                Rule::exists('organizational_units', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'to_department_id' => [
                'sometimes',
                'integer',
                Rule::exists('departments', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'to_position_id' => [
                'sometimes',
                'integer',
                Rule::exists('positions', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'effective_date' => ['required', 'date_format:Y-m-d'],
            'reason' => ['nullable', 'string', 'max:1000'],
            'sync_user_organizational_assignment' => ['sometimes', 'boolean'],
        ];
    }
}
