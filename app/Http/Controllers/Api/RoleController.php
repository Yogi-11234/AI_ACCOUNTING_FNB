<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Role\StoreRoleRequest;
use App\Http\Requests\Role\SyncRolePermissionsRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Http\Resources\PermissionResource;
use App\Http\Resources\RoleResource;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\UserActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RoleController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Role::class);

        return RoleResource::collection(
            Role::query()->with('permissions')->orderBy('id')->get()
        );
    }

    public function store(StoreRoleRequest $request): JsonResponse
    {
        Gate::authorize('create', Role::class);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $permissionIds = $data['permission_ids'] ?? [];

        if (! empty($permissionIds)) {
            $this->assertActorCanManagePermissions($actor, $permissionIds);
        }

        $role = DB::transaction(function () use ($data, $permissionIds, $actor, $request): Role {
            $role = Role::create([
                'code' => $data['code'],
                'name' => $data['name'],
                'description' => $data['description'] ?? null,
                'scope_level' => $data['scope_level'],
                'is_system' => false,
                'grants_all_permissions' => false,
                'requires_org_assignment' => $data['requires_org_assignment'] ?? true,
                'is_active' => $data['is_active'] ?? true,
            ]);

            if (! empty($permissionIds)) {
                $syncData = [];
                foreach ($permissionIds as $permissionId) {
                    $syncData[(int) $permissionId] = ['assigned_by' => $actor->id];
                }
                $role->permissions()->sync($syncData);
            }

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'role',
                subjectId: $role->id,
                action: 'role.created',
                description: "Created role {$role->code}.",
                metadata: [
                    'code' => $role->code,
                    'scope_level' => $role->scope_level,
                    'permission_ids' => $permissionIds,
                ],
                request: $request
            );

            return $role;
        });

        return (new RoleResource($role->load('permissions')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Role $role): RoleResource
    {
        Gate::authorize('view', $role);

        return new RoleResource($role->load('permissions'));
    }

    public function update(UpdateRoleRequest $request, Role $role): RoleResource
    {
        Gate::authorize('update', $role);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        if ($role->grants_all_permissions && isset($data['is_active']) && $data['is_active'] === false) {
            throw ValidationException::withMessages([
                'is_active' => ['Super Admin role cannot be deactivated.'],
            ]);
        }

        DB::transaction(function () use ($role, $data, $actor, $request): void {
            $before = $role->only(['name', 'description', 'scope_level', 'requires_org_assignment', 'is_active']);
            $role->update($data);
            $after = $role->fresh()->only(['name', 'description', 'scope_level', 'requires_org_assignment', 'is_active']);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'role',
                subjectId: $role->id,
                action: 'role.updated',
                description: "Updated role {$role->code}.",
                metadata: ['before' => $before, 'after' => $after],
                request: $request
            );
        });

        return new RoleResource($role->fresh('permissions'));
    }

    public function syncPermissions(SyncRolePermissionsRequest $request, Role $role): RoleResource
    {
        Gate::authorize('syncPermissions', $role);

        /** @var User $actor */
        $actor = $request->user();
        $permissionIds = array_values(array_unique(array_map('intval', $request->validated('permission_ids'))));

        $this->assertActorCanManagePermissions($actor, $permissionIds);

        if ($role->grants_all_permissions) {
            $criticalIds = Permission::query()->where('is_critical', true)->pluck('id')->all();
            $missingCritical = array_diff($criticalIds, $permissionIds);

            if (! empty($missingCritical)) {
                throw ValidationException::withMessages([
                    'permission_ids' => ['Critical system permissions cannot be removed from a full-privilege role.'],
                ]);
            }
        }

        DB::transaction(function () use ($role, $permissionIds, $actor, $request): void {
            $beforeCodes = $role->permissions()->pluck('permissions.code')->values()->all();

            $syncData = [];
            foreach ($permissionIds as $permissionId) {
                $syncData[$permissionId] = ['assigned_by' => $actor->id];
            }
            $role->permissions()->sync($syncData);

            $afterCodes = $role->permissions()->pluck('permissions.code')->values()->all();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'role',
                subjectId: $role->id,
                action: 'role.permissions_synced',
                description: "Updated permissions for role {$role->code}.",
                metadata: [
                    'before_permissions' => $beforeCodes,
                    'after_permissions' => $afterCodes,
                ],
                request: $request
            );
        });

        return new RoleResource($role->fresh('permissions'));
    }

    public function permissions(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('permissions.view');

        $query = Permission::query()->orderBy('module')->orderBy('code');

        if ($request->filled('module')) {
            $query->where('module', strtolower(trim((string) $request->query('module'))));
        }

        return PermissionResource::collection($query->get());
    }

    /**
     * Only Super Admin may grant critical permissions to a role.
     *
     * @param  array<int, int|string>  $permissionIds
     */
    private function assertActorCanManagePermissions(User $actor, array $permissionIds): void
    {
        if ($actor->isSuperAdmin()) {
            return;
        }

        $containsCritical = Permission::query()
            ->whereIn('id', $permissionIds)
            ->where('is_critical', true)
            ->exists();

        if ($containsCritical) {
            abort(403, 'Only a Super Admin can assign critical system permissions.');
        }
    }
}
