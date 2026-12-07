<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('users.view');
    }

    public function view(User $user, User $target): bool
    {
        return $user->id === $target->id || $user->hasPermission('users.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('users.create');
    }

    public function update(User $user, User $target): bool
    {
        if (! $user->hasPermission('users.update')) {
            return false;
        }

        // Prevent non-Super-Admins from modifying a Super Admin account.
        if ($target->isSuperAdmin() && ! $user->isSuperAdmin()) {
            return false;
        }

        return true;
    }

    public function assignRoles(User $user, User $target): bool
    {
        if (! $user->hasPermission('users.assign-role')) {
            return false;
        }

        if ($target->isSuperAdmin() && ! $user->isSuperAdmin()) {
            return false;
        }

        return true;
    }

    public function assignOrganizations(User $user, User $target): bool
    {
        if (! $user->hasPermission('users.assign-org')) {
            return false;
        }

        if ($target->isSuperAdmin() && ! $user->isSuperAdmin()) {
            return false;
        }

        return true;
    }

    public function resetPassword(User $user, User $target): bool
    {
        if (! $user->hasPermission('users.reset-password')) {
            return false;
        }

        if ($target->isSuperAdmin() && ! $user->isSuperAdmin()) {
            return false;
        }

        return true;
    }

    public function deactivate(User $user, User $target): bool
    {
        if (! $user->hasPermission('users.deactivate')) {
            return false;
        }

        // Prevent self-deactivation to avoid accidental lockout.
        if ($user->id === $target->id) {
            return false;
        }

        if ($target->isSuperAdmin() && ! $user->isSuperAdmin()) {
            return false;
        }

        return true;
    }
}
