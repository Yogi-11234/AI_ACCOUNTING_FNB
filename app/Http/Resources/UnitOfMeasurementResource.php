<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\UnitOfMeasurement
 */
class UnitOfMeasurementResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'symbol' => $this->symbol,
            'unit_type' => $this->unit_type,
            'decimal_places' => $this->decimal_places,
            'is_active' => $this->is_active,
        ];
    }
}
