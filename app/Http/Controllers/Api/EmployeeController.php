<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Employee\StoreEmployeeRequest;
use App\Http\Requests\Employee\TransferEmployeeRequest;
use App\Http\Requests\Employee\UpdateEmployeeRequest;
use App\Http\Resources\EmployeeResource;
use App\Http\Resources\EmployeeTransferResource;
use App\Models\Employee;
use App\Models\EmployeeTransfer;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\UserOrganizationalAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EmployeeController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Employee::class);

        /** @var User $actor */
        $actor = $request->user();

        $query = Employee::query()
            ->with(['department', 'position', 'organizationalUnit', 'user'])
            ->orderBy('employee_number');

        if (! $actor->hasGlobalOrganizationalScope()) {
            $query->whereIn('organizational_unit_id', $actor->authorizedOrganizationalUnitIds());
        }

        if ($request->filled('organizational_unit_id')) {
            $unitId = (int) $request->query('organizational_unit_id');
            if ($actor->canAccessOrganizationalUnit($unitId)) {
                $query->where('organizational_unit_id', $unitId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('department_id')) {
            $query->where('department_id', (int) $request->query('department_id'));
        }

        if ($request->filled('employment_status')) {
            $status = (string) $request->query('employment_status');
            if (in_array($status, Employee::STATUSES, true)) {
                $query->where('employment_status', $status);
            }
        }

        if ($request->has('is_active')) {
            $isActive = filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        if ($request->filled('search')) {
            $likeTerm = '%' . strtolower(trim((string) $request->query('search'))) . '%';
            $query->where(function (Builder $builder) use ($likeTerm): void {
                $builder->whereRaw('LOWER(employee_number) LIKE ?', [$likeTerm])
                    ->orWhereRaw('LOWER(full_name) LIKE ?', [$likeTerm])
                    ->orWhereRaw('LOWER(COALESCE(email, \'\')) LIKE ?', [$likeTerm]);
            });
        }

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        return EmployeeResource::collection($query->paginate($perPage));
    }

    public function store(StoreEmployeeRequest $request): JsonResponse
    {
        Gate::authorize('create', Employee::class);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        if (! $actor->canAccessOrganizationalUnit((int) $data['organizational_unit_id'])) {
            abort(403, 'You are not authorized to create employees in this organizational unit.');
        }

        $employee = DB::transaction(function () use ($data, $actor, $request): Employee {
            $employee = Employee::create($data);
            $employee->refresh();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'employee',
                subjectId: $employee->id,
                action: 'employee.created',
                description: "Created employee {$employee->employee_number}.",
                metadata: $data,
                request: $request
            );

            return $employee;
        });

        $employee->load(['department', 'position', 'organizationalUnit', 'user']);

        return (new EmployeeResource($employee))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Employee $employee): EmployeeResource
    {
        Gate::authorize('view', $employee);

        $employee->load(['department', 'position', 'organizationalUnit', 'transfers', 'user']);

        return new EmployeeResource($employee);
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): EmployeeResource
    {
        Gate::authorize('update', $employee);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($request, $employee, $actor): void {
            $before = $employee->only(['employee_number', 'full_name', 'email', 'phone', 'department_id', 'position_id', 'employment_status']);
            $employee->update($request->validated());
            $after = $employee->fresh()->only(['employee_number', 'full_name', 'email', 'phone', 'department_id', 'position_id', 'employment_status']);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'employee',
                subjectId: $employee->id,
                action: 'employee.updated',
                description: "Updated employee {$employee->employee_number}.",
                metadata: ['before' => $before, 'after' => $after],
                request: $request
            );
        });

        return new EmployeeResource($employee->fresh(['department', 'position', 'organizationalUnit', 'user']));
    }

    /**
     * Transfer an employee to another organizational unit while preserving full transfer history.
     */
    public function transfer(TransferEmployeeRequest $request, Employee $employee): JsonResponse
    {
        Gate::authorize('transfer', $employee);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $toUnitId = (int) $data['to_organizational_unit_id'];
        $toDepartmentId = (int) ($data['to_department_id'] ?? $employee->department_id);
        $toPositionId = (int) ($data['to_position_id'] ?? $employee->position_id);

        if (! $actor->canAccessOrganizationalUnit($toUnitId)) {
            abort(403, 'You are not authorized to transfer employees to the target organizational unit.');
        }

        $transfer = DB::transaction(function () use ($employee, $toUnitId, $toDepartmentId, $toPositionId, $data, $actor, $request): EmployeeTransfer {
            $transfer = EmployeeTransfer::create([
                'employee_id' => $employee->id,
                'from_organizational_unit_id' => $employee->organizational_unit_id,
                'to_organizational_unit_id' => $toUnitId,
                'from_department_id' => $employee->department_id,
                'to_department_id' => $toDepartmentId,
                'from_position_id' => $employee->position_id,
                'to_position_id' => $toPositionId,
                'effective_date' => $data['effective_date'],
                'reason' => $data['reason'] ?? null,
                'transferred_by' => $actor->id,
            ]);

            $employee->update([
                'organizational_unit_id' => $toUnitId,
                'department_id' => $toDepartmentId,
                'position_id' => $toPositionId,
            ]);

            // Optionally keep linked user's organizational assignment aligned when requested.
            if (($data['sync_user_organizational_assignment'] ?? false) && $employee->user !== null) {
                $linkedUser = $employee->user;
                UserOrganizationalAssignment::query()
                    ->where('user_id', $linkedUser->id)
                    ->update(['is_primary' => false, 'is_active' => false]);

                UserOrganizationalAssignment::updateOrCreate(
                    ['user_id' => $linkedUser->id, 'organizational_unit_id' => $toUnitId],
                    [
                        'is_primary' => true,
                        'is_active' => true,
                        'assigned_by' => $actor->id,
                        'assigned_at' => now(),
                    ]
                );
            }

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'employee',
                subjectId: $employee->id,
                action: 'employee.transferred',
                description: "Transferred employee {$employee->employee_number}.",
                metadata: [
                    'from_organizational_unit_id' => $transfer->from_organizational_unit_id,
                    'to_organizational_unit_id' => $transfer->to_organizational_unit_id,
                    'effective_date' => $data['effective_date'],
                    'reason' => $data['reason'] ?? null,
                ],
                request: $request
            );

            return $transfer;
        });

        return response()->json([
            'message' => 'Employee transferred successfully.',
            'transfer' => new EmployeeTransferResource($transfer),
            'employee' => new EmployeeResource($employee->fresh(['department', 'position', 'organizationalUnit', 'transfers'])),
        ]);
    }

    public function deactivate(Request $request, Employee $employee): EmployeeResource
    {
        Gate::authorize('deactivate', $employee);

        $validated = $request->validate([
            'employment_status' => ['sometimes', 'string', 'in:resigned,terminated,suspended,on_leave'],
            'end_date' => ['nullable', 'date_format:Y-m-d'],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($employee, $validated, $actor, $request): void {
            $employee->update([
                'is_active' => false,
                'employment_status' => $validated['employment_status'] ?? Employee::STATUS_RESIGNED,
                'end_date' => $validated['end_date'] ?? now()->toDateString(),
            ]);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'employee',
                subjectId: $employee->id,
                action: 'employee.deactivated',
                description: "Deactivated employee {$employee->employee_number}.",
                metadata: $validated,
                request: $request
            );
        });

        return new EmployeeResource($employee->fresh(['department', 'position', 'organizationalUnit']));
    }

    public function reactivate(Request $request, Employee $employee): EmployeeResource
    {
        Gate::authorize('deactivate', $employee);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($employee, $actor, $request): void {
            $employee->update([
                'is_active' => true,
                'employment_status' => Employee::STATUS_ACTIVE,
                'end_date' => null,
            ]);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'employee',
                subjectId: $employee->id,
                action: 'employee.reactivated',
                description: "Reactivated employee {$employee->employee_number}.",
                request: $request
            );
        });

        return new EmployeeResource($employee->fresh(['department', 'position', 'organizationalUnit']));
    }
}
