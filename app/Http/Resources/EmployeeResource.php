<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Employee
 */
class EmployeeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_number' => $this->employee_number,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'department_id' => $this->department_id,
            'position_id' => $this->position_id,
            'organizational_unit_id' => $this->organizational_unit_id,
            'employment_status' => $this->employment_status,
            'join_date' => $this->join_date?->toDateString(),
            'end_date' => $this->end_date?->toDateString(),
            'is_active' => $this->is_active,
            'notes' => $this->notes,
            'department' => new DepartmentResource($this->whenLoaded('department')),
            'position' => new PositionResource($this->whenLoaded('position')),
            'organizational_unit' => new OrganizationalUnitResource($this->whenLoaded('organizationalUnit')),
            'transfers' => EmployeeTransferResource::collection($this->whenLoaded('transfers')),
            'has_user_account' => $this->whenLoaded('user', fn (): bool => $this->user !== null),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
