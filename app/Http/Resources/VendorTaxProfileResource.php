<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\VendorTaxProfile
 */
class VendorTaxProfileResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vendor_id' => $this->vendor_id,
            'npwp' => $this->npwp,
            'is_pkp' => $this->is_pkp,
            'tax_identification_number' => $this->tax_identification_number,
            'tax_registered_name' => $this->tax_registered_name,
            'tax_registered_address' => $this->tax_registered_address,
            'notes' => $this->notes,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
