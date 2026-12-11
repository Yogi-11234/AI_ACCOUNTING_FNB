<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Vendor
 */
class VendorResource extends JsonResource
{
    /**
     * Transform vendor data without exposing restricted bank account details.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'legal_name' => $this->legal_name,
            'vendor_type' => $this->vendor_type,
            'business_id_number' => $this->business_id_number,
            'description' => $this->description,
            'email' => $this->email,
            'phone' => $this->phone,
            'website' => $this->website,
            'payment_term_id' => $this->payment_term_id,
            'payment_term' => new PaymentTermResource($this->whenLoaded('paymentTerm')),
            'registration_date' => $this->registration_date?->toDateString(),
            'status' => $this->status,
            'status_reason' => $this->status_reason,
            'status_changed_at' => $this->status_changed_at?->toIso8601String(),
            'notes' => $this->notes,
            'categories' => VendorCategoryResource::collection($this->whenLoaded('categories')),
            'contacts' => VendorContactResource::collection($this->whenLoaded('contacts')),
            'addresses' => VendorAddressResource::collection($this->whenLoaded('addresses')),
            'tax_profile' => new VendorTaxProfileResource($this->whenLoaded('taxProfile')),
            'documents' => VendorDocumentResource::collection($this->whenLoaded('documents')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
