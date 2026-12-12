<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\UnitConversion
 */
class UnitConversionResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_id' => $this->product_id,
            'from_unit_id' => $this->from_unit_id,
            'to_unit_id' => $this->to_unit_id,
            'conversion_factor' => (string) $this->conversion_factor,
            'is_active' => $this->is_active,
            'notes' => $this->notes,
            'product' => $this->whenLoaded('product', fn (): ?array => $this->product ? [
                'id' => $this->product->id,
                'code' => $this->product->code,
                'name' => $this->product->name,
            ] : null),
            'from_unit' => new UnitOfMeasurementResource($this->whenLoaded('fromUnit')),
            'to_unit' => new UnitOfMeasurementResource($this->whenLoaded('toUnit')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
