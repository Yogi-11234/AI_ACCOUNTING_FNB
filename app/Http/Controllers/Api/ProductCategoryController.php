<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreProductCategoryRequest;
use App\Http\Requests\Product\UpdateProductCategoryRequest;
use App\Http\Resources\ProductCategoryResource;
use App\Models\ProductCategory;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProductCategoryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', ProductCategory::class);

        $query = ProductCategory::query()->orderBy('code');

        if ($request->has('is_active')) {
            $isActive = filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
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

        return ProductCategoryResource::collection($query->paginate($perPage));
    }

    public function store(StoreProductCategoryRequest $request): JsonResponse
    {
        Gate::authorize('create', ProductCategory::class);

        /** @var User $actor */
        $actor = $request->user();

        $category = DB::transaction(function () use ($request, $actor): ProductCategory {
            $category = ProductCategory::create($request->validated());
            $category->refresh();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'product_category',
                subjectId: $category->id,
                action: 'product_category.created',
                description: "Created product category {$category->code}.",
                metadata: $request->validated(),
                request: $request
            );

            return $category;
        });

        return (new ProductCategoryResource($category))
            ->response()
            ->setStatusCode(201);
    }

    public function show(ProductCategory $productCategory): ProductCategoryResource
    {
        Gate::authorize('view', $productCategory);

        return new ProductCategoryResource($productCategory);
    }

    public function update(UpdateProductCategoryRequest $request, ProductCategory $productCategory): ProductCategoryResource
    {
        Gate::authorize('update', $productCategory);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($request, $productCategory, $actor): void {
            $before = $productCategory->only(['code', 'name', 'is_active']);
            $productCategory->update($request->validated());
            $after = $productCategory->fresh()->only(['code', 'name', 'is_active']);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'product_category',
                subjectId: $productCategory->id,
                action: 'product_category.updated',
                description: "Updated product category {$productCategory->code}.",
                metadata: ['before' => $before, 'after' => $after],
                request: $request
            );
        });

        return new ProductCategoryResource($productCategory->fresh());
    }
}
