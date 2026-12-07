<?php

namespace App\Policies;

use App\Models\Role;
use App\Models\User;

class RolePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('roles.view');
    }

    public function view(User $user, Role $role): bool
    {
        return $user->hasPermission('roles.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('roles.manage');
    }

    public function update(User $user, Role $role): bool
    {
        if (! $user->hasPermission('roles.manage')) {
            return false;
        }

        if ($role->grants_all_permissions && ! $user->isSuperAdmin()) {
            return false;
        }

        return true;
    }

    public function syncPermissions(User $user, Role $role): bool
    {
        if (! $user->hasPermission('permissions.manage')) {
            return false;
        }

        // Only a Super Admin can modify permissions on privileged or system roles.
        if (($role->grants_all_permissions || $role->is_system) && ! $user->isSuperAdmin()) {
            return false;
        }

        return true;
    }
}
