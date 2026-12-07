<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\SyncUserOrganizationsRequest;
use App\Http\Requests\User\SyncUserRolesRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\Role;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\UserOrganizationalAssignment;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', User::class);

        $query = User::query()
            ->with(['employee', 'roles', 'organizationalUnits'])
            ->orderBy('id');

        if ($request->has('is_active')) {
            $isActive = filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            if ($isActive !== null) {
                $query->where('is_active', $isActive);
            }
        }

        if ($request->filled('role_code')) {
            $roleCode = strtolower(trim((string) $request->query('role_code')));
            $query->whereHas('roles', fn (Builder $q) => $q->where('roles.code', $roleCode));
        }

        if ($request->filled('organizational_unit_id')) {
            $unitId = (int) $request->query('organizational_unit_id');
            $query->whereHas('organizationalAssignments', function (Builder $q) use ($unitId): void {
                $q->where('organizational_unit_id', $unitId)->where('is_active', true);
            });
        }

        if ($request->filled('search')) {
            $likeTerm = '%' . strtolower(trim((string) $request->query('search'))) . '%';
            $query->where(function (Builder $builder) use ($likeTerm): void {
                $builder->whereRaw('LOWER(name) LIKE ?', [$likeTerm])
                    ->orWhereRaw('LOWER(email) LIKE ?', [$likeTerm])
                    ->orWhereRaw('LOWER(COALESCE(username, \'\')) LIKE ?', [$likeTerm]);
            });
        }

        $perPage = max(1, min((int) $request->integer('per_page', 15), 100));

        return UserResource::collection($query->paginate($perPage));
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        Gate::authorize('create', User::class);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();

        $roles = Role::query()->with('permissions')->whereIn('id', $data['role_ids'])->get();
        $this->assertActorCanAssignRoles($actor, $roles);

        $unitIds = array_values(array_unique(array_map('intval', $data['organizational_unit_ids'] ?? [])));
        $this->assertOrganizationalAssignmentsSatisfied($roles, $unitIds);

        $generatedTemporaryPassword = null;
        if (empty($data['password'])) {
            $generatedTemporaryPassword = Str::password(16);
            $plainPassword = $generatedTemporaryPassword;
            $mustChangePassword = true;
        } else {
            $plainPassword = $data['password'];
            $mustChangePassword = false;
        }

        $user = DB::transaction(function () use ($data, $roles, $unitIds, $plainPassword, $mustChangePassword, $actor, $request): User {
            $user = User::create([
                'employee_id' => $data['employee_id'] ?? null,
                'name' => $data['name'],
                'username' => $data['username'] ?? null,
                'email' => $data['email'],
                'password' => $plainPassword,
                'is_active' => $data['is_active'] ?? true,
                'must_change_password' => $mustChangePassword,
                'password_changed_at' => $mustChangePassword ? null : now(),
            ]);

            $roleSyncPayload = [];
            foreach ($roles as $role) {
                $roleSyncPayload[$role->id] = [
                    'assigned_by' => $actor->id,
                    'assigned_at' => now(),
                ];
            }
            $user->roles()->sync($roleSyncPayload);

            $primaryUnitId = isset($data['primary_organizational_unit_id'])
                ? (int) $data['primary_organizational_unit_id']
                : ($unitIds[0] ?? null);

            foreach ($unitIds as $unitId) {
                UserOrganizationalAssignment::create([
                    'user_id' => $user->id,
                    'organizational_unit_id' => $unitId,
                    'is_primary' => $unitId === $primaryUnitId,
                    'is_active' => true,
                    'assigned_by' => $actor->id,
                    'assigned_at' => now(),
                ]);
            }

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'user',
                subjectId: $user->id,
                action: 'user.created',
                description: "Created user account {$user->email}.",
                metadata: [
                    'employee_id' => $user->employee_id,
                    'role_codes' => $roles->pluck('code')->values()->all(),
                    'organizational_unit_ids' => $unitIds,
                    'must_change_password' => $mustChangePassword,
                ],
                request: $request
            );

            return $user;
        });

        $user->load(['employee', 'roles', 'organizationalUnits']);

        $payload = [
            'user' => new UserResource($user),
        ];

        if ($generatedTemporaryPassword !== null) {
            $payload['temporary_password'] = $generatedTemporaryPassword;
            $payload['notice'] = 'Store this temporary password securely; it cannot be retrieved again.';
        }

        return response()->json($payload, 201);
    }

    public function show(User $user): UserResource
    {
        Gate::authorize('view', $user);

        $user->load(['employee', 'roles.permissions', 'organizationalUnits']);

        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        Gate::authorize('update', $user);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($request, $user, $actor): void {
            $before = $user->only(['employee_id', 'name', 'username', 'email']);
            $user->update($request->validated());
            $after = $user->fresh()->only(['employee_id', 'name', 'username', 'email']);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'user',
                subjectId: $user->id,
                action: 'user.updated',
                description: "Updated user account {$user->email}.",
                metadata: ['before' => $before, 'after' => $after],
                request: $request
            );
        });

        return new UserResource($user->fresh(['employee', 'roles', 'organizationalUnits']));
    }

    public function syncRoles(SyncUserRolesRequest $request, User $user): UserResource
    {
        Gate::authorize('assignRoles', $user);

        /** @var User $actor */
        $actor = $request->user();
        $newRoles = Role::query()->with('permissions')->whereIn('id', $request->validated('role_ids'))->get();

        $this->assertActorCanAssignRoles($actor, $newRoles);

        $activeUnitIds = $user->organizationalAssignments()
            ->where('is_active', true)
            ->pluck('organizational_unit_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        $this->assertOrganizationalAssignmentsSatisfied($newRoles, $activeUnitIds);

        DB::transaction(function () use ($user, $newRoles, $actor, $request): void {
            $wasSuperAdmin = $user->isSuperAdmin();
            $willRemainSuperAdmin = $newRoles->contains(fn (Role $role): bool => (bool) $role->grants_all_permissions);

            if ($wasSuperAdmin && ! $willRemainSuperAdmin) {
                $this->assertOtherActiveSuperAdminExists($user->id, 'Cannot remove Super Admin role from the last active Super Admin account.');
            }

            $beforeRoleCodes = $user->roles()->pluck('roles.code')->values()->all();

            $syncPayload = [];
            foreach ($newRoles as $role) {
                $syncPayload[$role->id] = [
                    'assigned_by' => $actor->id,
                    'assigned_at' => now(),
                ];
            }
            $user->roles()->sync($syncPayload);

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'user',
                subjectId: $user->id,
                action: 'user.roles_synced',
                description: "Updated role assignments for {$user->email}.",
                metadata: [
                    'before_roles' => $beforeRoleCodes,
                    'after_roles' => $newRoles->pluck('code')->values()->all(),
                ],
                request: $request
            );
        });

        return new UserResource($user->fresh(['employee', 'roles.permissions', 'organizationalUnits']));
    }

    public function syncOrganizations(SyncUserOrganizationsRequest $request, User $user): UserResource
    {
        Gate::authorize('assignOrganizations', $user);

        /** @var User $actor */
        $actor = $request->user();
        $data = $request->validated();
        $unitIds = array_values(array_unique(array_map('intval', $data['organizational_unit_ids'])));

        $userRoles = $user->roles()->where('roles.is_active', true)->get();
        $this->assertOrganizationalAssignmentsSatisfied($userRoles, $unitIds);

        $primaryUnitId = isset($data['primary_organizational_unit_id'])
            ? (int) $data['primary_organizational_unit_id']
            : ($unitIds[0] ?? null);

        DB::transaction(function () use ($user, $unitIds, $primaryUnitId, $actor, $request): void {
            $beforeUnits = $user->organizationalAssignments()
                ->where('is_active', true)
                ->pluck('organizational_unit_id')
                ->all();

            UserOrganizationalAssignment::query()
                ->where('user_id', $user->id)
                ->whereNotIn('organizational_unit_id', $unitIds)
                ->update(['is_active' => false, 'is_primary' => false]);

            foreach ($unitIds as $unitId) {
                UserOrganizationalAssignment::updateOrCreate(
                    ['user_id' => $user->id, 'organizational_unit_id' => $unitId],
                    [
                        'is_primary' => $unitId === $primaryUnitId,
                        'is_active' => true,
                        'assigned_by' => $actor->id,
                        'assigned_at' => now(),
                    ]
                );
            }

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'user',
                subjectId: $user->id,
                action: 'user.organizations_synced',
                description: "Updated organizational assignments for {$user->email}.",
                metadata: [
                    'before_unit_ids' => $beforeUnits,
                    'after_unit_ids' => $unitIds,
                    'primary_unit_id' => $primaryUnitId,
                ],
                request: $request
            );
        });

        return new UserResource($user->fresh(['employee', 'roles', 'organizationalUnits']));
    }

    /**
     * Administratively reset a user's password to a secure one-time temporary password.
     */
    public function resetPassword(Request $request, User $user): JsonResponse
    {
        Gate::authorize('resetPassword', $user);

        /** @var User $actor */
        $actor = $request->user();
        $temporaryPassword = Str::password(16);

        DB::transaction(function () use ($user, $temporaryPassword, $actor, $request): void {
            $user->forceFill([
                'password' => $temporaryPassword,
                'must_change_password' => true,
                'password_changed_at' => null,
                'remember_token' => Str::random(60),
            ])->save();

            // Immediately revoke active tokens so compromised credentials cannot persist.
            $user->tokens()->delete();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'user',
                subjectId: $user->id,
                action: 'user.password_reset_admin',
                description: "Administrator issued temporary password reset for {$user->email}.",
                metadata: ['must_change_password' => true],
                request: $request
            );
        });

        return response()->json([
            'message' => 'Temporary password generated. User must change password upon next login.',
            'temporary_password' => $temporaryPassword,
            'must_change_password' => true,
        ]);
    }

    public function deactivate(Request $request, User $user): UserResource
    {
        if ($request->user()->id === $user->id) {
            abort(403, 'Cannot deactivate your own account.');
        }

        Gate::authorize('deactivate', $user);

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($user, $validated, $actor, $request): void {
            if ($user->isSuperAdmin()) {
                $this->assertOtherActiveSuperAdminExists($user->id, 'Cannot deactivate the last active Super Admin account.');
            }

            $user->forceFill([
                'is_active' => false,
                'deactivated_at' => now(),
                'deactivated_by' => $actor->id,
                'deactivation_reason' => $validated['reason'] ?? null,
            ])->save();

            $user->tokens()->delete();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'user',
                subjectId: $user->id,
                action: 'user.deactivated',
                description: "Deactivated user account {$user->email}.",
                metadata: ['reason' => $validated['reason'] ?? null],
                request: $request
            );
        });

        return new UserResource($user->fresh(['employee', 'roles', 'organizationalUnits']));
    }

    public function reactivate(Request $request, User $user): UserResource
    {
        Gate::authorize('deactivate', $user);

        /** @var User $actor */
        $actor = $request->user();

        DB::transaction(function () use ($user, $actor, $request): void {
            $user->forceFill([
                'is_active' => true,
                'deactivated_at' => null,
                'deactivated_by' => null,
                'deactivation_reason' => null,
            ])->save();

            UserActivityLog::record(
                actorId: $actor->id,
                subjectType: 'user',
                subjectId: $user->id,
                action: 'user.reactivated',
                description: "Reactivated user account {$user->email}.",
                request: $request
            );
        });

        return new UserResource($user->fresh(['employee', 'roles', 'organizationalUnits']));
    }

    /**
     * Prevent privilege escalation by blocking non-Super-Admins from assigning privileged roles.
     *
     * @param  Collection<int, Role>  $roles
     */
    private function assertActorCanAssignRoles(User $actor, Collection $roles): void
    {
        if ($actor->isSuperAdmin()) {
            return;
        }

        $hasPrivilegedRole = $roles->contains(fn (Role $role): bool => $role->isPrivileged());
        if ($hasPrivilegedRole) {
            abort(403, 'Only a Super Admin can assign privileged or critical roles.');
        }
    }

    /**
     * Enforce organizational assignment requirement for roles requiring unit assignment.
     *
     * @param  Collection<int, Role>  $roles
     * @param  list<int>  $unitIds
     */
    private function assertOrganizationalAssignmentsSatisfied(Collection $roles, array $unitIds): void
    {
        $requiresOrg = $roles->contains(fn (Role $role): bool => (bool) $role->requires_org_assignment);
        if ($requiresOrg && count($unitIds) === 0) {
            throw ValidationException::withMessages([
                'organizational_unit_ids' => ['At least one active organizational unit assignment is required for the selected role(s).'],
            ]);
        }
    }

    /**
     * Protect the last active Super Admin using row-level locking.
     */
    private function assertOtherActiveSuperAdminExists(int $excludedUserId, string $message): void
    {
        $otherActiveSuperAdmins = User::query()
            ->where('id', '!=', $excludedUserId)
            ->where('is_active', true)
            ->whereHas('roles', function (Builder $query): void {
                $query->where('roles.is_active', true)
                    ->where('roles.grants_all_permissions', true);
            })
            ->lockForUpdate()
            ->count();

        if ($otherActiveSuperAdmins === 0) {
            throw ValidationException::withMessages([
                'user' => [$message],
            ]);
        }
    }
}
