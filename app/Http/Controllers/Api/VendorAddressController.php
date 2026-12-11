<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StoreVendorAddressRequest;
use App\Http\Requests\Vendor\UpdateVendorAddressRequest;
use App\Http\Resources\VendorAddressResource;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Vendor;
use App\Models\VendorAddress;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class VendorAddressController extends Controller
{
    public function index(Vendor $vendor): AnonymousResourceCollection
    {
        Gate::authorize('view', $vendor);

        return VendorAddressResource::collection($vendor->addresses()->get());
    }

    public function store(StoreVendorAddressRequest $request, Vendor $vendor): JsonResponse
    {
        Gate::authorize('update', $vendor);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $address = DB::transaction(function () use ($vendor, $data, $actor, $request): VendorAddress {
            if (($data['is_primary'] ?? false) === true) {
                $vendor->addresses()->update(['is_primary' => false]);
            }

            $address = $vendor->addresses()->create($data);
            $address->refresh();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.address_added',
                description: "Added {$address->address_type} address to vendor {$vendor->code}.",
                metadata: [
                    'address_id' => $address->id,
                    'address_type' => $address->address_type,
                    'city' => $address->city,
                    'province' => $address->province,
                    'is_primary' => $address->is_primary,
                ],
                request: $request
            );

            return $address;
        });

        return (new VendorAddressResource($address))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateVendorAddressRequest $request, Vendor $vendor, VendorAddress $address): VendorAddressResource
    {
        Gate::authorize('update', $vendor);
        abort_if($address->vendor_id !== $vendor->id, 404);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($vendor, $address, $data, $actor, $request): void {
            if (($data['is_primary'] ?? false) === true) {
                $vendor->addresses()->where('id', '!=', $address->id)->update(['is_primary' => false]);
            }

            $address->update($data);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.address_updated',
                description: "Updated address on vendor {$vendor->code}.",
                metadata: ['address_id' => $address->id, 'is_primary' => $address->is_primary],
                request: $request
            );
        });

        return new VendorAddressResource($address->fresh());
    }

    public function destroy(Request $request, Vendor $vendor, VendorAddress $address): JsonResponse
    {
        Gate::authorize('update', $vendor);
        abort_if($address->vendor_id !== $vendor->id, 404);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($vendor, $address, $actor, $request): void {
            $address->delete();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.address_removed',
                description: "Removed address from vendor {$vendor->code}.",
                metadata: ['address_id' => $address->id],
                request: $request
            );
        });

        return response()->json(['message' => 'Vendor address removed successfully.']);
    }
}
