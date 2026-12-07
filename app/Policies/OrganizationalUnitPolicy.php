<?php

namespace App\Policies;

use App\Models\OrganizationalUnit;
use App\Models\User;

class OrganizationalUnitPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('organization.view');
    }

    public function view(User $user, OrganizationalUnit $unit): bool
    {
        if (! $user->hasPermission('organization.view')) {
            return false;
        }

        return $user->canAccessOrganizationalUnit($unit->id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('organization.manage');
    }

    public function update(User $user, OrganizationalUnit $unit): bool
    {
        return $user->hasPermission('organization.manage')
            && $user->canAccessOrganizationalUnit($unit->id);
    }
}
