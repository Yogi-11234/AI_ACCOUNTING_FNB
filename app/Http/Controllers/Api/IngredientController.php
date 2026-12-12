<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductRequest;
use App\Http\Requests\Product\UpdateProductRequest;
use App\Http\Requests\Product\UpdateProductStatusRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class IngredientController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('ingredients.view');

        $query = Product::query()
            ->ingredients()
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
            if (in_array($type, Product::INGREDIENT_TYPES, true)) {
                $query->where('product_type', $type);
            }
        }

        if ($request->filled('product_category_id')) {
            $query->where('product_category_id', (int) $request->query('product_category_id'));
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
        Gate::authorize('ingredients.manage');

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        unset($data['vendor_assignments']);

        if (! in_array($data['product_type'], Product::INGREDIENT_TYPES, true)) {
            throw ValidationException::withMessages([
                'product_type' => ['Ingredients endpoint only accepts raw_ingredient or processed_ingredient types.'],
            ]);
        }

        $defaults = Product::defaultCapabilitiesForType($data['product_type']);
        foreach ($defaults as $flag => $defaultValue) {
            $data[$flag] = $data[$flag] ?? $defaultValue;
        }
        $data['is_ingredient'] = true;
        $data['is_sellable'] = false;

        $ingredient = DB::transaction(function () use ($data, $actor, $request): Product {
            $data['code'] = $data['code'] ?? Product::generateNextCode('ING');
            $data['is_active'] = true;
            $data['created_by'] = $actor->id;
            $data['updated_by'] = $actor->id;

            $ingredient = Product::create($data);
            $ingredient->refresh();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'product',
                subjectId: $ingredient->id,
                action: 'ingredient.created',
                description: "Created ingredient {$ingredient->code} ({$ingredient->name}).",
                metadata: [
                    'code' => $ingredient->code,
                    'name' => $ingredient->name,
                    'product_type' => $ingredient->product_type,
                    'base_unit_id' => $ingredient->base_unit_id,
                    'preferred_vendor_id' => $ingredient->preferred_vendor_id,
                ],
                request: $request
            );

            return $ingredient;
        });

        return (new ProductResource($ingredient->load(['category', 'baseUnit', 'purchaseUnit', 'preferredVendor'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Product $ingredient): ProductResource
    {
        Gate::authorize('ingredients.view');
        abort_unless($ingredient->is_ingredient, 404);

        return new ProductResource($ingredient->load(['category', 'baseUnit', 'purchaseUnit', 'preferredVendor', 'vendorAssignments.vendor']));
    }

    public function update(UpdateProductRequest $request, Product $ingredient): ProductResource
    {
        Gate::authorize('ingredients.manage');
        abort_unless($ingredient->is_ingredient, 404);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        if (isset($data['product_type']) && ! in_array($data['product_type'], Product::INGREDIENT_TYPES, true)) {
            throw ValidationException::withMessages([
                'product_type' => ['Ingredients endpoint only accepts raw_ingredient or processed_ingredient types.'],
            ]);
        }

        DB::transaction(function () use ($ingredient, $data, $actor, $request): void {
            $before = $ingredient->only(['code', 'name', 'product_category_id', 'product_type', 'base_unit_id', 'purchase_unit_id', 'preferred_vendor_id']);
            $data['updated_by'] = $actor->id;
            $ingredient->update($data);
            $after = $ingredient->fresh()->only(['code', 'name', 'product_category_id', 'product_type', 'base_unit_id', 'purchase_unit_id', 'preferred_vendor_id']);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'product',
                subjectId: $ingredient->id,
                action: 'ingredient.updated',
                description: "Updated ingredient {$ingredient->code}.",
                metadata: ['before' => $before, 'after' => $after],
                request: $request
            );
        });

        return new ProductResource($ingredient->fresh(['category', 'baseUnit', 'purchaseUnit', 'preferredVendor']));
    }

    public function updateStatus(UpdateProductStatusRequest $request, Product $ingredient): ProductResource
    {
        Gate::authorize('ingredients.manage');
        abort_unless($ingredient->is_ingredient, 404);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($ingredient, $data, $actor, $request): void {
            $before = $ingredient->is_active;
            $ingredient->update([
                'is_active' => (bool) $data['is_active'],
                'updated_by' => $actor->id,
            ]);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'product',
                subjectId: $ingredient->id,
                action: 'ingredient.status_changed',
                description: "Changed ingredient {$ingredient->code} active status.",
                metadata: [
                    'before_is_active' => $before,
                    'after_is_active' => (bool) $data['is_active'],
                    'reason' => $data['reason'] ?? null,
                ],
                request: $request
            );
        });

        return new ProductResource($ingredient->fresh(['category', 'baseUnit', 'purchaseUnit', 'preferredVendor']));
    }
}
