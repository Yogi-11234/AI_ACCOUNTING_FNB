<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Vendor\StoreVendorCategoryRequest;
use App\Http\Requests\Vendor\UpdateVendorCategoryRequest;
use App\Http\Resources\VendorCategoryResource;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\VendorCategory;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class VendorCategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', VendorCategory::class);

        $query = VendorCategory::query()->orderBy('code');

        if ($request->has('is_active')) {
            $isActive = filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        return VendorCategoryResource::collection($query->get());
    }

    public function store(StoreVendorCategoryRequest $request): JsonResponse
    {
        Gate::authorize('create', VendorCategory::class);

        /** @var User $actor */
        $actor = $request->user();

        $category = DB::transaction(function () use ($request, $actor): VendorCategory {
            $category = VendorCategory::create($request->validated());
            $category->refresh();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor_category',
                subjectId: $category->id,
                action: 'vendor_category.created',
                description: "Created vendor category {$category->code}.",
                metadata: $request->validated(),
                request: $request
            );

            return $category;
        });

        return (new VendorCategoryResource($category))
            ->response()
            ->setStatusCode(201);
    }

    public function show(VendorCategory $vendorCategory): VendorCategoryResource
    {
        Gate::authorize('view', $vendorCategory);

        return new VendorCategoryResource($vendorCategory);
    }

    public function update(UpdateVendorCategoryRequest $request, VendorCategory $vendorCategory): VendorCategoryResource
    {
        Gate::authorize('update', $vendorCategory);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($request, $vendorCategory, $actor): void {
            $before = $vendorCategory->only(['code', 'name', 'is_active']);
            $vendorCategory->update($request->validated());
            $after = $vendorCategory->fresh()->only(['code', 'name', 'is_active']);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'vendor_category',
                subjectId: $vendorCategory->id,
                action: 'vendor_category.updated',
                description: "Updated vendor category {$vendorCategory->code}.",
                metadata: ['before' => $before, 'after' => $after],
                request: $request
            );
        });

        return new VendorCategoryResource($vendorCategory->fresh());
    }
}
