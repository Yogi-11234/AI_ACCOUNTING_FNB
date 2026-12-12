<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Product
 */
class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'product_category_id' => $this->product_category_id,
            'product_type' => $this->product_type,
            'base_unit_id' => $this->base_unit_id,
            'purchase_unit_id' => $this->purchase_unit_id,
            'preferred_vendor_id' => $this->preferred_vendor_id,
            'is_sellable' => $this->is_sellable,
            'is_ingredient' => $this->is_ingredient,
            'is_purchasable' => $this->is_purchasable,
            'is_producible' => $this->is_producible,
            'is_active' => $this->is_active,
            'notes' => $this->notes,
            'category' => new ProductCategoryResource($this->whenLoaded('category')),
            'base_unit' => new UnitOfMeasurementResource($this->whenLoaded('baseUnit')),
            'purchase_unit' => new UnitOfMeasurementResource($this->whenLoaded('purchaseUnit')),
            'preferred_vendor' => $this->whenLoaded('preferredVendor', fn (): ?array => $this->preferredVendor ? [
                'id' => $this->preferredVendor->id,
                'code' => $this->preferredVendor->code,
                'name' => $this->preferredVendor->name,
                'status' => $this->preferredVendor->status,
            ] : null),
            'vendor_assignments' => ProductVendorAssignmentResource::collection($this->whenLoaded('vendorAssignments')),
            'unit_conversions' => UnitConversionResource::collection($this->whenLoaded('unitConversions')),
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
