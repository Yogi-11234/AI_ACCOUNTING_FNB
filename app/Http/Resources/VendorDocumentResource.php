<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\VendorDocument
 */
class VendorDocumentResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'vendor_id' => $this->vendor_id,
            'document_type' => $this->document_type,
            'title' => $this->title,
            'document_number' => $this->document_number,
            'original_filename' => $this->original_filename,
            'mime_type' => $this->mime_type,
            'file_size_bytes' => $this->file_size_bytes,
            'issued_at' => $this->issued_at?->toDateString(),
            'expires_at' => $this->expires_at?->toDateString(),
            'notes' => $this->notes,
            'uploaded_by' => $this->uploaded_by,
            'download_endpoint' => "/api/v1/vendors/{$this->vendor_id}/documents/{$this->id}/download",
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
