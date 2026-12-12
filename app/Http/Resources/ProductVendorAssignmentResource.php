<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\ProductVendorAssignment
 */
class ProductVendorAssignmentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vendor_id' => $this->vendor_id,
            'vendor_sku' => $this->vendor_sku,
            'order_unit_id' => $this->order_unit_id,
            'is_preferred' => $this->is_preferred,
            'is_active' => $this->is_active,
            'notes' => $this->notes,
            'vendor' => $this->whenLoaded('vendor', fn (): ?array => $this->vendor ? [
                'id' => $this->vendor->id,
                'code' => $this->vendor->code,
                'name' => $this->vendor->name,
                'status' => $this->vendor->status,
            ] : null),
            'order_unit' => new UnitOfMeasurementResource($this->whenLoaded('orderUnit')),
        ];
    }
}
