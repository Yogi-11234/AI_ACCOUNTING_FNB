<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\EmployeeTransfer
 */
class EmployeeTransferResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'from_organizational_unit_id' => $this->from_organizational_unit_id,
            'to_organizational_unit_id' => $this->to_organizational_unit_id,
            'from_department_id' => $this->from_department_id,
            'to_department_id' => $this->to_department_id,
            'from_position_id' => $this->from_position_id,
            'to_position_id' => $this->to_position_id,
            'effective_date' => $this->effective_date?->toDateString(),
            'reason' => $this->reason,
            'transferred_by' => $this->transferred_by,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
