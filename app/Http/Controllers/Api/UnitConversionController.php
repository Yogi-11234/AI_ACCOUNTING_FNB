<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Product\CalculateUnitConversionRequest;
use App\Http\Requests\Product\StoreUnitConversionRequest;
use App\Http\Requests\Product\UpdateUnitConversionRequest;
use App\Http\Resources\UnitConversionResource;
use App\Http\Resources\UnitOfMeasurementResource;
use App\Models\UnitConversion;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class UnitConversionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', UnitConversion::class);

        $query = UnitConversion::query()
            ->with(['product', 'fromUnit', 'toUnit'])
            ->orderBy('id');

        if ($request->filled('product_id')) {
            $query->where('product_id', (int) $request->query('product_id'));
        } elseif ($request->boolean('global_only')) {
            $query->whereNull('product_id');
        }

        if ($request->has('is_active')) {
            $isActive = filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        $perPage = max(1, min((int) $request->integer('per_page', 30), 100));

        return UnitConversionResource::collection($query->paginate($perPage));
    }

    public function store(StoreUnitConversionRequest $request): JsonResponse
    {
        Gate::authorize('create', UnitConversion::class);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $conversion = DB::transaction(function () use ($data, $actor, $request): UnitConversion {
            $data['created_by'] = $actor->id;
            $data['updated_by'] = $actor->id;

            $conversion = UnitConversion::create($data);
            $conversion->refresh();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'unit_conversion',
                subjectId: $conversion->id,
                action: 'unit_conversion.created',
                description: "Created unit conversion rule #{$conversion->id}.",
                metadata: $data,
                request: $request
            );

            return $conversion;
        });

        return (new UnitConversionResource($conversion->load(['product', 'fromUnit', 'toUnit'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(UnitConversion $unitConversion): UnitConversionResource
    {
        Gate::authorize('view', $unitConversion);

        return new UnitConversionResource($unitConversion->load(['product', 'fromUnit', 'toUnit']));
    }

    public function update(UpdateUnitConversionRequest $request, UnitConversion $unitConversion): UnitConversionResource
    {
        Gate::authorize('update', $unitConversion);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        DB::transaction(function () use ($unitConversion, $data, $actor, $request): void {
            $before = $unitConversion->only(['conversion_factor', 'is_active']);
            $data['updated_by'] = $actor->id;
            $unitConversion->update($data);
            $after = $unitConversion->fresh()->only(['conversion_factor', 'is_active']);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'unit_conversion',
                subjectId: $unitConversion->id,
                action: 'unit_conversion.updated',
                description: "Updated unit conversion rule #{$unitConversion->id}.",
                metadata: ['before' => $before, 'after' => $after],
                request: $request
            );
        });

        return new UnitConversionResource($unitConversion->fresh(['product', 'fromUnit', 'toUnit']));
    }

    public function destroy(Request $request, UnitConversion $unitConversion): JsonResponse
    {
        Gate::authorize('delete', $unitConversion);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($unitConversion, $actor, $request): void {
            $unitConversion->update(['is_active' => false, 'updated_by' => $actor->id]);
            $unitConversion->delete();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'unit_conversion',
                subjectId: $unitConversion->id,
                action: 'unit_conversion.archived',
                description: "Archived unit conversion rule #{$unitConversion->id}.",
                request: $request
            );
        });

        return response()->json(['message' => 'Unit conversion archived successfully.']);
    }

    public function calculate(CalculateUnitConversionRequest $request): JsonResponse
    {
        Gate::authorize('calculate', UnitConversion::class);

        $data = $request->validated();
        $result = UnitConversion::convertQuantity(
            quantity: (string) $data['quantity'],
            fromUnitId: (int) $data['from_unit_id'],
            toUnitId: (int) $data['to_unit_id'],
            productId: isset($data['product_id']) ? (int) $data['product_id'] : null,
        );

        return response()->json([
            'data' => [
                'input_quantity' => $result['input_quantity'],
                'converted_quantity' => $result['converted_quantity'],
                'effective_factor' => $result['effective_factor'],
                'direction' => $result['direction'],
                'conversion_id' => $result['conversion_id'],
                'from_unit' => new UnitOfMeasurementResource($result['from_unit']),
                'to_unit' => new UnitOfMeasurementResource($result['to_unit']),
            ],
        ]);
    }
}
