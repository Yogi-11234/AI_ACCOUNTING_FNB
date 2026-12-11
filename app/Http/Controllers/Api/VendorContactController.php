<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StoreVendorContactRequest;
use App\Http\Requests\Vendor\UpdateVendorContactRequest;
use App\Http\Resources\VendorContactResource;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Vendor;
use App\Models\VendorContact;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class VendorContactController extends Controller
{
    public function index(Vendor $vendor): AnonymousResourceCollection
    {
        Gate::authorize('view', $vendor);

        return VendorContactResource::collection($vendor->contacts()->get());
    }

    public function store(StoreVendorContactRequest $request, Vendor $vendor): JsonResponse
    {
        Gate::authorize('update', $vendor);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $contact = DB::transaction(function () use ($vendor, $data, $actor, $request): VendorContact {
            if (($data['is_primary'] ?? false) === true) {
                $vendor->contacts()->update(['is_primary' => false]);
            }

            $contact = $vendor->contacts()->create($data);
            $contact->refresh();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.contact_added',
                description: "Added contact {$contact->name} to vendor {$vendor->code}.",
                metadata: ['contact_id' => $contact->id, 'name' => $contact->name, 'is_primary' => $contact->is_primary],
                request: $request
            );

            return $contact;
        });

        return (new VendorContactResource($contact))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateVendorContactRequest $request, Vendor $vendor, VendorContact $contact): VendorContactResource
    {
        Gate::authorize('update', $vendor);
        abort_if($contact->vendor_id !== $vendor->id, 404);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($vendor, $contact, $data, $actor, $request): void {
            if (($data['is_primary'] ?? false) === true) {
                $vendor->contacts()->where('id', '!=', $contact->id)->update(['is_primary' => false]);
            }

            $contact->update($data);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.contact_updated',
                description: "Updated contact {$contact->name} on vendor {$vendor->code}.",
                metadata: ['contact_id' => $contact->id, 'is_primary' => $contact->is_primary],
                request: $request
            );
        });

        return new VendorContactResource($contact->fresh());
    }

    public function destroy(Request $request, Vendor $vendor, VendorContact $contact): JsonResponse
    {
        Gate::authorize('update', $vendor);
        abort_if($contact->vendor_id !== $vendor->id, 404);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($vendor, $contact, $actor, $request): void {
            $contact->delete();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.contact_removed',
                description: "Removed contact {$contact->name} from vendor {$vendor->code}.",
                metadata: ['contact_id' => $contact->id],
                request: $request
            );
        });

        return response()->json(['message' => 'Vendor contact removed successfully.']);
    }
}
