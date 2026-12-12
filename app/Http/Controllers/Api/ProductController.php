<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\SyncProductVendorsRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Requests\Product\UpdateProductStatusRequest;
use App\Http\Resources\ProductResource;
use App\Http\Resources\UserActivityLogResource;
use App\Models\Product;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Product::class);

        $query = Product::query()
            ->with(['category', 'baseUnit', 'purchaseUnit', 'preferredVendor'])
            ->orderBy('code');

        if ($request->boolean('active_only')) {
            $query->active();
        } elseif ($request->has('is_active')) {
            $isActive = filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        if ($request->filled('product_type')) {
            $type = (string) $request->query('product_type');
            if (in_array($type, Product::TYPES, true)) {
                $query->where('product_type', $type);
            }
        }

        if ($request->filled('product_category_id')) {
            $query->where('product_category_id', (int) $request->query('product_category_id'));
        }

        if ($request->filled('preferred_vendor_id')) {
            $query->where('preferred_vendor_id', (int) $request->query('preferred_vendor_id'));
        }

        foreach (['is_sellable', 'is_ingredient', 'is_purchasable', 'is_producible'] as $flag) {
            if ($request->has($flag)) {
                $val = filter_var($request->query($flag), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                if ($val !== null) {
                    $query->where($flag, $val);
                }
            }
        }

        if ($request->filled('search')) {
            $likeTerm = '%' . strtolower(trim((string) $request->query('search'))) . '%';
            $query->where(function (Builder $builder) use ($likeTerm): void {
                $builder->whereRaw('LOWER(code) LIKE ?', [$likeTerm])
                    ->orWhereRaw('LOWER(name) LIKE ?', [$likeTerm]);
            });
        }

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        return ProductResource::collection($query->paginate($perPage));
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        Gate::authorize('create', Product::class);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $assignments = $data['vendor_assignments'] ?? [];
        unset($data['vendor_assignments']);

        $defaults = Product::defaultCapabilitiesForType($data['product_type']);
        foreach ($defaults as $flag => $defaultValue) {
            $data[$flag] = $data[$flag] ?? $defaultValue;
        }

        $prefix = in_array($data['product_type'], Product::INGREDIENT_TYPES, true) ? 'ING' : 'PRD';

        $product = DB::transaction(function () use ($data, $assignments, $prefix, $actor, $request): Product {
            $data['code'] = $data['code'] ?? Product::generateNextCode($prefix);
            $data['is_active'] = true;
            $data['created_by'] = $actor->id;
            $data['updated_by'] = $actor->id;

            $product = Product::create($data);
            $product->refresh();

            $this->applyVendorAssignments($product, $assignments);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'product',
                subjectId: $product->id,
                action: 'product.created',
                description: "Created product {$product->code} ({$product->name}).",
                metadata: [
                    'code' => $product->code,
                    'name' => $product->name,
                    'product_type' => $product->product_type,
                    'base_unit_id' => $product->base_unit_id,
                    'preferred_vendor_id' => $product->preferred_vendor_id,
                ],
                request: $request
            );

            return $product;
        });

        $product->load(['category', 'baseUnit', 'purchaseUnit', 'preferredVendor', 'vendorAssignments.vendor']);

        return (new ProductResource($product))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Product $product): ProductResource
    {
        Gate::authorize('view', $product);

        $product->load([
            'category',
            'baseUnit',
            'purchaseUnit',
            'preferredVendor',
            'vendorAssignments.vendor',
            'vendorAssignments.orderUnit',
            'unitConversions.fromUnit',
            'unitConversions.toUnit',
        ]);

        return new ProductResource($product);
    }

    public function update(UpdateProductRequest $request, Product $product): ProductResource
    {
        Gate::authorize('update', $product);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($product, $data, $actor, $request): void {
            $before = $product->only(['code', 'name', 'product_category_id', 'product_type', 'base_unit_id', 'purchase_unit_id', 'preferred_vendor_id']);
            $data['updated_by'] = $actor->id;
            $product->update($data);
            $after = $product->fresh()->only(['code', 'name', 'product_category_id', 'product_type', 'base_unit_id', 'purchase_unit_id', 'preferred_vendor_id']);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'product',
                subjectId: $product->id,
                action: 'product.updated',
                description: "Updated product {$product->code}.",
                metadata: ['before' => $before, 'after' => $after],
                request: $request
            );
        });

        return new ProductResource($product->fresh(['category', 'baseUnit', 'purchaseUnit', 'preferredVendor']));
    }

    public function updateStatus(UpdateProductStatusRequest $request, Product $product): ProductResource
    {
        Gate::authorize('manageStatus', $product);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($product, $data, $actor, $request): void {
            $before = $product->is_active;
            $product->update([
                'is_active' => (bool) $data['is_active'],
                'updated_by' => $actor->id,
            ]);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'product',
                subjectId: $product->id,
                action: 'product.status_changed',
                description: "Changed product {$product->code} active status.",
                metadata: [
                    'before_is_active' => $before,
                    'after_is_active' => (bool) $data['is_active'],
                    'reason' => $data['reason'] ?? null,
                ],
                request: $request
            );
        });

        return new ProductResource($product->fresh(['category', 'baseUnit', 'purchaseUnit', 'preferredVendor']));
    }

    public function syncVendors(SyncProductVendorsRequest $request, Product $product): ProductResource
    {
        Gate::authorize('update', $product);

        /** @var User $actor */
        $actor = $request->user();
        $assignments = $request->validated('vendor_assignments');

        DB::transaction(function () use ($product, $assignments, $actor, $request): void {
            $product->vendorAssignments()->delete();
            $preferredVendorId = $this->applyVendorAssignments($product, $assignments);

            $product->update([
                'preferred_vendor_id' => $preferredVendorId ?? $product->preferred_vendor_id,
                'updated_by' => $actor->id,
            ]);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'product',
                subjectId: $product->id,
                action: 'product.vendors_synced',
                description: "Synced vendor assignments for product {$product->code}.",
                metadata: ['vendor_ids' => collect($assignments)->pluck('vendor_id')->values()->all()],
                request: $request
            );
        });

        return new ProductResource($product->fresh(['preferredVendor', 'vendorAssignments.vendor', 'vendorAssignments.orderUnit']));
    }

    public function destroy(Request $request, Product $product): JsonResponse
    {
        Gate::authorize('delete', $product);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($product, $actor, $request): void {
            $product->update(['is_active' => false, 'updated_by' => $actor->id]);
            $product->delete();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'product',
                subjectId: $product->id,
                action: 'product.archived',
                description: "Archived product {$product->code}.",
                request: $request
            );
        });

        return response()->json(['message' => 'Product archived successfully.']);
    }

    public function auditLogs(Request $request, Product $product): AnonymousResourceCollection
    {
        Gate::authorize('viewAuditLogs', $product);

        $perPage = max(1, min((int) $request->integer('per_page', 20), 100));

        $logs = UserActivityLog::query()
            ->with('actor')
            ->where('subject_type', 'product')
            ->where('subject_id', $product->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($perPage);

        return UserActivityLogResource::collection($logs);
    }

    /**
     * @param  array<int, array<string, mixed>>  $assignments
     */
    private function applyVendorAssignments(Product $product, array $assignments): ?int
    {
        $preferredVendorId = null;
        $seenPreferred = false;

        foreach ($assignments as $item) {
            $isPreferred = (bool) ($item['is_preferred'] ?? false) && ! $seenPreferred;
            if ($isPreferred) {
                $seenPreferred = true;
                $preferredVendorId = (int) $item['vendor_id'];
            }

            $product->vendorAssignments()->updateOrCreate(
                ['vendor_id' => (int) $item['vendor_id']],
                [
                    'vendor_sku' => $item['vendor_sku'] ?? null,
                    'order_unit_id' => $item['order_unit_id'] ?? null,
                    'is_preferred' => $isPreferred,
                    'is_active' => $item['is_active'] ?? true,
                    'notes' => $item['notes'] ?? null,
                ]
            );
        }

        return $preferredVendorId;
    }
}
