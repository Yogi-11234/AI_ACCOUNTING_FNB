<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StoreVendorDocumentRequest;
use App\Http\Resources\VendorDocumentResource;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Vendor;
use App\Models\VendorDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class VendorDocumentController extends Controller
{
    public function index(Vendor $vendor): AnonymousResourceCollection
    {
        Gate::authorize('viewDocuments', $vendor);

        return VendorDocumentResource::collection($vendor->documents()->get());
    }

    public function store(StoreVendorDocumentRequest $request, Vendor $vendor): JsonResponse
    {
        Gate::authorize('manageDocuments', $vendor);

        /** @var User $actor */
        $actor = $request->user();
        $file = $request->file('file');
        $data = $request->validated();
        unset($data['file']);

        $disk = 'local';
        $storagePath = Storage::disk($disk)->putFile("vendors/{$vendor->id}/documents", $file);

        $document = DB::transaction(function () use ($vendor, $data, $file, $disk, $storagePath, $actor, $request): VendorDocument {
            $document = $vendor->documents()->create([
                'document_type' => $data['document_type'],
                'title' => $data['title'],
                'document_number' => $data['document_number'] ?? null,
                'storage_disk' => $disk,
                'storage_path' => $storagePath,
                'original_filename' => $file->getClientOriginalName(),
                'mime_type' => $file->getClientMimeType() ?? 'application/octet-stream',
                'file_size_bytes' => $file->getSize(),
                'issued_at' => $data['issued_at'] ?? null,
                'expires_at' => $data['expires_at'] ?? null,
                'notes' => $data['notes'] ?? null,
                'uploaded_by' => $actor->id,
            ]);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.document_uploaded',
                description: "Uploaded document {$document->title} for vendor {$vendor->code}.",
                metadata: [
                    'document_id' => $document->id,
                    'document_type' => $document->document_type,
                    'title' => $document->title,
                ],
                request: $request
            );

            return $document;
        });

        return (new VendorDocumentResource($document))
            ->response()
            ->setStatusCode(201);
    }

    public function download(Vendor $vendor, VendorDocument $document): StreamedResponse
    {
        Gate::authorize('viewDocuments', $vendor);
        abort_if($document->vendor_id !== $vendor->id, 404);
        abort_unless(Storage::disk($document->storage_disk)->exists($document->storage_path), 404);

        return Storage::disk($document->storage_disk)->download(
            $document->storage_path,
            $document->original_filename
        );
    }

    public function destroy(Request $request, Vendor $vendor, VendorDocument $document): JsonResponse
    {
        Gate::authorize('manageDocuments', $vendor);
        abort_if($document->vendor_id !== $vendor->id, 404);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($vendor, $document, $actor, $request): void {
            $document->delete();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.document_removed',
                description: "Removed document {$document->title} from vendor {$vendor->code}.",
                metadata: ['document_id' => $document->id, 'title' => $document->title],
                request: $request
            );
        });

        return response()->json(['message' => 'Vendor document removed successfully.']);
    }
}
