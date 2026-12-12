<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\StoreUnitOfMeasurementRequest;
use App\Http\Requests\Product\UpdateUnitOfMeasurementRequest;
use App\Http\Resources\UnitOfMeasurementResource;
use App\Models\UnitOfMeasurement;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UnitOfMeasurementController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', UnitOfMeasurement::class);

        $query = UnitOfMeasurement::query()->orderBy('unit_type')->orderBy('code');

        if ($request->filled('unit_type')) {
            $unitType = (string) $request->query('unit_type');
            if (in_array($unitType, UnitOfMeasurement::UNIT_TYPES, true)) {
                $query->where('unit_type', $unitType);
            }
        }

        if ($request->has('is_active')) {
            $isActive = filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        $perPage = max(1, min((int) $request->integer('per_page', 30), 100));

        return UnitOfMeasurementResource::collection($query->paginate($perPage));
    }

    public function store(StoreUnitOfMeasurementRequest $request): JsonResponse
    {
        Gate::authorize('create', UnitOfMeasurement::class);

        /** @var User $actor */
        $actor = $request->user();

        $unit = DB::transaction(function () use ($request, $actor): UnitOfMeasurement {
            $unit = UnitOfMeasurement::create($request->validated());
            $unit->refresh();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'unit_of_measurement',
                subjectId: $unit->id,
                action: 'unit.created',
                description: "Created unit of measurement {$unit->code}.",
                metadata: $request->validated(),
                request: $request
            );

            return $unit;
        });

        return (new UnitOfMeasurementResource($unit))
            ->response()
            ->setStatusCode(201);
    }

    public function show(UnitOfMeasurement $unitOfMeasurement): UnitOfMeasurementResource
    {
        Gate::authorize('view', $unitOfMeasurement);

        return new UnitOfMeasurementResource($unitOfMeasurement);
    }

    public function update(UpdateUnitOfMeasurementRequest $request, UnitOfMeasurement $unitOfMeasurement): UnitOfMeasurementResource
    {
        Gate::authorize('update', $unitOfMeasurement);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($request, $unitOfMeasurement, $actor): void {
            $before = $unitOfMeasurement->only(['code', 'name', 'unit_type', 'decimal_places', 'is_active']);
            $unitOfMeasurement->update($request->validated());
            $after = $unitOfMeasurement->fresh()->only(['code', 'name', 'unit_type', 'decimal_places', 'is_active']);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'unit_of_measurement',
                subjectId: $unitOfMeasurement->id,
                action: 'unit.updated',
                description: "Updated unit of measurement {$unitOfMeasurement->code}.",
                metadata: ['before' => $before, 'after' => $after],
                request: $request
            );
        });

        return new UnitOfMeasurementResource($unitOfMeasurement->fresh());
    }
}
