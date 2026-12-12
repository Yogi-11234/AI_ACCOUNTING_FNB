<?php

namespace App\Policies;

use App\Models\UnitOfMeasurement;
use App\Models\User;

class UnitOfMeasurementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('units.view');
    }

    public function view(User $user, UnitOfMeasurement $unit): bool
    {
        return $user->hasPermission('units.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('units.manage');
    }

    public function update(User $user, UnitOfMeasurement $unit): bool
    {
        return $user->hasPermission('units.manage');
    }
}
