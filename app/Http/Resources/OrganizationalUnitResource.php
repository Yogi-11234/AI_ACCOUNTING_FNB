<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\OrganizationalUnit
 */
class OrganizationalUnitResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'outlet_id' => $this->outlet_id,
            'code' => $this->code,
            'name' => $this->name,
            'unit_type' => $this->unit_type,
            'is_active' => $this->is_active,
            'notes' => $this->notes,
            'parent' => new OrganizationalUnitResource($this->whenLoaded('parent')),
            'outlet' => new OutletResource($this->whenLoaded('outlet')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
