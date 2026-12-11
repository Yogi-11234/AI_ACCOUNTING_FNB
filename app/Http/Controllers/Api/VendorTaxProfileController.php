<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\UpsertVendorTaxProfileRequest;
use App\Http\Resources\VendorTaxProfileResource;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\Vendor;
use App\Models\VendorTaxProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class VendorTaxProfileController extends Controller
{
    public function show(Vendor $vendor): JsonResponse|VendorTaxProfileResource
    {
        Gate::authorize('viewTaxProfile', $vendor);

        $profile = $vendor->taxProfile;

        if ($profile === null) {
            return response()->json(['data' => null]);
        }

        return new VendorTaxProfileResource($profile);
    }

    public function upsert(UpsertVendorTaxProfileRequest $request, Vendor $vendor): VendorTaxProfileResource
    {
        Gate::authorize('manageTaxProfile', $vendor);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $profile = DB::transaction(function () use ($vendor, $data, $actor, $request): VendorTaxProfile {
            $before = $vendor->taxProfile?->only(['npwp', 'is_pkp', 'tax_identification_number', 'tax_registered_name']);

            $data['updated_by'] = $actor->id;
            $profile = $vendor->taxProfile()->updateOrCreate(
                ['vendor_id' => $vendor->id],
                $data
            );

            $after = $profile->only(['npwp', 'is_pkp', 'tax_identification_number', 'tax_registered_name']);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor',
                subjectId: $vendor->id,
                action: 'vendor.tax_profile_updated',
                description: "Updated tax information for vendor {$vendor->code}.",
                metadata: ['before' => $before, 'after' => $after],
                request: $request
            );

            return $profile;
        });

        return new VendorTaxProfileResource($profile);
    }
}
