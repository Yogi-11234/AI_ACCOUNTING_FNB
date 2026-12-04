<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOutletRequest;
use App\Http\Requests\UpdateOutletRequest;
use App\Http\Resources\OutletResource;
use App\Models\Outlet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class OutletController extends Controller
{
    /**
     * Display a paginated list of outlets with optional filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Outlet::query()->orderBy('code');

        if ($request->has('is_active')) {
            $isActive = filter_var(
                $request->query('is_active'),
                FILTER_VALIDATE_BOOLEAN,
                FILTER_NULL_ON_FAILURE
            );

            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        if ($request->filled('type')) {
            $type = (string) $request->query('type');
            if (in_array($type, Outlet::TYPES, true)) {
                $query->ofType($type);
            }
        }

        if ($request->filled('search')) {
            $term = strtolower(trim((string) $request->query('search')));
            $likeTerm = '%' . $term . '%';

            // LOWER() + LIKE keeps case-insensitive search portable across PostgreSQL and SQLite.
            $query->where(function (Builder $builder) use ($likeTerm): void {
                $builder->whereRaw('LOWER(code) LIKE ?', [$likeTerm])
                    ->orWhereRaw('LOWER(name) LIKE ?', [$likeTerm])
                    ->orWhereRaw('LOWER(COALESCE(city, \'\')) LIKE ?', [$likeTerm]);
            });
        }

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        return OutletResource::collection($query->paginate($perPage));
    }

    /**
     * Store a newly created outlet.
     */
    public function store(StoreOutletRequest $request): JsonResponse
    {
        $outlet = Outlet::create($request->validated());
        $outlet->refresh();

        return (new OutletResource($outlet))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified outlet.
     */
    public function show(Outlet $outlet): OutletResource
    {
        return new OutletResource($outlet);
    }

    /**
     * Update the specified outlet.
     */
    public function update(UpdateOutletRequest $request, Outlet $outlet): OutletResource
    {
        $outlet->update($request->validated());

        return new OutletResource($outlet->fresh());
    }

    /**
     * Soft-delete (archive) the specified outlet to preserve audit history.
     */
    public function destroy(Outlet $outlet): JsonResponse
    {
        $outlet->delete();

        return response()->json([
            'message' => 'Outlet archived successfully.',
        ]);
    }
}
