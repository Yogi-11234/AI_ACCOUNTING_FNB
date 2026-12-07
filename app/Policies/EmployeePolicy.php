<?php

namespace App\Policies;

use App\Models\Employee;
use App\Models\User;

class EmployeePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('employees.view');
    }

    public function view(User $user, Employee $employee): bool
    {
        if (! $user->hasPermission('employees.view')) {
            return false;
        }

        return $user->canAccessOrganizationalUnit($employee->organizational_unit_id);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('employees.create');
    }

    public function update(User $user, Employee $employee): bool
    {
        if (! $user->hasPermission('employees.update')) {
            return false;
        }

        return $user->canAccessOrganizationalUnit($employee->organizational_unit_id);
    }

    public function transfer(User $user, Employee $employee): bool
    {
        if (! $user->hasPermission('employees.transfer')) {
            return false;
        }

        return $user->canAccessOrganizationalUnit($employee->organizational_unit_id);
    }

    public function deactivate(User $user, Employee $employee): bool
    {
        if (! $user->hasPermission('employees.deactivate')) {
            return false;
        }

        return $user->canAccessOrganizationalUnit($employee->organizational_unit_id);
    }
}
