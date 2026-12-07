<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\User
 */
class UserResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'employee_id' => $this->employee_id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'is_active' => $this->is_active,
            'must_change_password' => $this->must_change_password,
            'password_changed_at' => $this->password_changed_at?->toIso8601String(),
            'last_login_at' => $this->last_login_at?->toIso8601String(),
            'deactivated_at' => $this->deactivated_at?->toIso8601String(),
            'deactivation_reason' => $this->deactivation_reason,
            'employee' => new EmployeeResource($this->whenLoaded('employee')),
            'roles' => RoleResource::collection($this->whenLoaded('roles')),
            'organizational_units' => $this->whenLoaded('organizationalUnits', function (): array {
                return $this->organizationalUnits->map(fn ($unit): array => [
                    'id' => $unit->id,
                    'code' => $unit->code,
                    'name' => $unit->name,
                    'unit_type' => $unit->unit_type,
                    'is_primary' => (bool) ($unit->pivot->is_primary ?? false),
                    'is_active' => (bool) ($unit->pivot->is_active ?? true),
                ])->values()->all();
            }),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
