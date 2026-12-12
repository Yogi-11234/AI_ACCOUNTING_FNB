<?php

namespace App\Policies;

use App\Models\UnitConversion;
use App\Models\User;

class UnitConversionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('unit-conversions.view');
    }

    public function view(User $user, UnitConversion $conversion): bool
    {
        return $user->hasPermission('unit-conversions.view');
    }

    public function calculate(User $user): bool
    {
        return $user->hasPermission('unit-conversions.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('unit-conversions.manage');
    }

    public function update(User $user, UnitConversion $conversion): bool
    {
        return $user->hasPermission('unit-conversions.manage');
    }

    public function delete(User $user, UnitConversion $conversion): bool
    {
        return $user->hasPermission('unit-conversions.manage');
    }
}
