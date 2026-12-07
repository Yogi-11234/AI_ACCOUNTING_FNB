<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\StoreOrganizationalUnitRequest;
use App\Http\Requests\Organization\UpdateOrganizationalUnitRequest;
use App\Http\Resources\DepartmentResource;
use App\Http\Resources\OrganizationalUnitResource;
use App\Http\Resources\PositionResource;
use App\Models\Department;
use App\Models\OrganizationalUnit;
use App\Models\Position;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class OrganizationalUnitController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', OrganizationalUnit::class);

        /** @var User $actor */
        $actor = $request->user();

        $query = OrganizationalUnit::query()
            ->with(['parent', 'outlet'])
            ->orderBy('code');

        if (! $actor->hasGlobalOrganizationalScope()) {
            $query->whereIn('id', $actor->authorizedOrganizationalUnitIds());
        }

        if ($request->filled('unit_type')) {
            $unitType = (string) $request->query('unit_type');
            if (in_array($unitType, OrganizationalUnit::UNIT_TYPES, true)) {
                $query->where('unit_type', $unitType);
            }
        }

        if ($request->has('is_active')) {
            $isActive = filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        if ($request->filled('parent_id')) {
            $query->where('parent_id', (int) $request->query('parent_id'));
        }

        if ($request->filled('search')) {
            $likeTerm = '%' . strtolower(trim((string) $request->query('search'))) . '%';
            $query->where(function (Builder $builder) use ($likeTerm): void {
                $builder->whereRaw('LOWER(code) LIKE ?', [$likeTerm])
                    ->orWhereRaw('LOWER(name) LIKE ?', [$likeTerm]);
            });
        }

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        return OrganizationalUnitResource::collection($query->paginate($perPage));
    }

    public function store(StoreOrganizationalUnitRequest $request): JsonResponse
    {
        Gate::authorize('create', OrganizationalUnit::class);

        /** @var User $actor */
        $actor = $request->user();

        $unit = DB::transaction(function () use ($request, $actor): OrganizationalUnit {
            $unit = OrganizationalUnit::create($request->validated());
            $unit->refresh();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'organizational_unit',
                subjectId: $unit->id,
                action: 'organizational_unit.created',
                description: "Created organizational unit {$unit->code}.",
                metadata: $request->validated(),
                request: $request
            );

            return $unit;
        });

        $unit->load(['parent', 'outlet']);

        return (new OrganizationalUnitResource($unit))
            ->response()
            ->setStatusCode(201);
    }

    public function show(OrganizationalUnit $organizationalUnit): OrganizationalUnitResource
    {
        Gate::authorize('view', $organizationalUnit);

        $organizationalUnit->load(['parent', 'outlet']);

        return new OrganizationalUnitResource($organizationalUnit);
    }

    public function update(UpdateOrganizationalUnitRequest $request, OrganizationalUnit $organizationalUnit): OrganizationalUnitResource
    {
        Gate::authorize('update', $organizationalUnit);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($request, $organizationalUnit, $actor): void {
            $before = $organizationalUnit->only(['parent_id', 'outlet_id', 'code', 'name', 'unit_type', 'is_active']);
            $organizationalUnit->update($request->validated());
            $after = $organizationalUnit->fresh()->only(['parent_id', 'outlet_id', 'code', 'name', 'unit_type', 'is_active']);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'organizational_unit',
                subjectId: $organizationalUnit->id,
                action: 'organizational_unit.updated',
                description: "Updated organizational unit {$organizationalUnit->code}.",
                metadata: ['before' => $before, 'after' => $after],
                request: $request
            );
        });

        return new OrganizationalUnitResource($organizationalUnit->fresh(['parent', 'outlet']));
    }

    public function departments(): AnonymousResourceCollection
    {
        Gate::authorize('organization.view');

        return DepartmentResource::collection(
            Department::query()->orderBy('code')->get()
        );
    }

    public function positions(): AnonymousResourceCollection
    {
        Gate::authorize('organization.view');

        return PositionResource::collection(
            Position::query()->with('department')->orderBy('code')->get()
        );
    }
}