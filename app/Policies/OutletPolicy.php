<?php

namespace App\Policies;

use App\Models\Outlet;
use App\Models\User;

class OutletPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('outlets.view');
    }

    public function view(User $user, Outlet $outlet): bool
    {
        return $user->hasPermission('outlets.view')
            && $user->canAccessOutlet($outlet);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('outlets.manage');
    }

    public function update(User $user, Outlet $outlet): bool
    {
        return $user->hasPermission('outlets.manage')
            && $user->canAccessOutlet($outlet);
    }

    public function delete(User $user, Outlet $outlet): bool
    {
        return $user->hasPermission('outlets.manage')
            && $user->canAccessOutlet($outlet);
    }
}
