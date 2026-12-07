<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed baseline permissions and the 10 core F&B system roles.
     */
    public function run(): void
    {
        $permissions = [
            // Organization & Outlets
            ['code' => 'organization.view', 'name' => 'View Organizational Structure', 'module' => 'organization', 'is_critical' => false],
            ['code' => 'organization.manage', 'name' => 'Manage Organizational Structure', 'module' => 'organization', 'is_critical' => true],
            ['code' => 'outlets.view', 'name' => 'View Outlets', 'module' => 'outlets', 'is_critical' => false],
            ['code' => 'outlets.manage', 'name' => 'Manage Outlets', 'module' => 'outlets', 'is_critical' => false],

            // Employees
            ['code' => 'employees.view', 'name' => 'View Employees', 'module' => 'employees', 'is_critical' => false],
            ['code' => 'employees.create', 'name' => 'Create Employees', 'module' => 'employees', 'is_critical' => false],
            ['code' => 'employees.update', 'name' => 'Update Employees', 'module' => 'employees', 'is_critical' => false],
            ['code' => 'employees.transfer', 'name' => 'Transfer Employees', 'module' => 'employees', 'is_critical' => false],
            ['code' => 'employees.deactivate', 'name' => 'Deactivate or Reactivate Employees', 'module' => 'employees', 'is_critical' => false],

            // User Account Management
            ['code' => 'users.view', 'name' => 'View User Accounts', 'module' => 'users', 'is_critical' => false],
            ['code' => 'users.create', 'name' => 'Create User Accounts', 'module' => 'users', 'is_critical' => false],
            ['code' => 'users.update', 'name' => 'Update User Accounts', 'module' => 'users', 'is_critical' => false],
            ['code' => 'users.reset-password', 'name' => 'Reset User Passwords', 'module' => 'users', 'is_critical' => true],
            ['code' => 'users.deactivate', 'name' => 'Deactivate or Reactivate Users', 'module' => 'users', 'is_critical' => true],
            ['code' => 'users.assign-role', 'name' => 'Assign User Roles', 'module' => 'users', 'is_critical' => true],
            ['code' => 'users.assign-org', 'name' => 'Assign User Organizational Units', 'module' => 'users', 'is_critical' => true],

            // Roles, Permissions & Audit
            ['code' => 'roles.view', 'name' => 'View Roles', 'module' => 'roles', 'is_critical' => false],
            ['code' => 'roles.manage', 'name' => 'Create and Update Roles', 'module' => 'roles', 'is_critical' => true],
            ['code' => 'permissions.view', 'name' => 'View Permissions', 'module' => 'permissions', 'is_critical' => false],
            ['code' => 'permissions.manage', 'name' => 'Manage Role Permissions', 'module' => 'permissions', 'is_critical' => true],
            ['code' => 'audit-logs.view', 'name' => 'View User Activity Audit Logs', 'module' => 'audit', 'is_critical' => true],
        ];

        $permissionMap = [];
        foreach ($permissions as $item) {
            $permission = Permission::updateOrCreate(
                ['code' => $item['code']],
                $item
            );
            $permissionMap[$permission->code] = $permission->id;
        }

        $roles = [
            [
                'code' => 'super_admin',
                'name' => 'Super Admin',
                'description' => 'Full system user, role, permission, and organizational access administrator.',
                'scope_level' => Role::SCOPE_GLOBAL,
                'is_system' => true,
                'grants_all_permissions' => true,
                'requires_org_assignment' => false,
                'permissions' => array_keys($permissionMap),
            ],
            [
                'code' => 'hr_admin',
                'name' => 'HR Admin',
                'description' => 'Manages employee master data, employment status, and organizational transfers.',
                'scope_level' => Role::SCOPE_GLOBAL,
                'is_system' => true,
                'grants_all_permissions' => false,
                'requires_org_assignment' => true,
                'permissions' => [
                    'organization.view',
                    'outlets.view',
                    'employees.view',
                    'employees.create',
                    'employees.update',
                    'employees.transfer',
                    'employees.deactivate',
                    'users.view',
                    'roles.view',
                ],
            ],
            [
                'code' => 'finance_manager',
                'name' => 'Finance Manager',
                'description' => 'Oversees multi-outlet financial operations without system admin rights.',
                'scope_level' => Role::SCOPE_GLOBAL,
                'is_system' => true,
                'grants_all_permissions' => false,
                'requires_org_assignment' => true,
                'permissions' => [
                    'organization.view',
                    'outlets.view',
                    'employees.view',
                ],
            ],
            [
                'code' => 'accountant',
                'name' => 'Accountant',
                'description' => 'Performs multi-outlet accounting reviews without user management rights.',
                'scope_level' => Role::SCOPE_GLOBAL,
                'is_system' => true,
                'grants_all_permissions' => false,
                'requires_org_assignment' => true,
                'permissions' => [
                    'organization.view',
                    'outlets.view',
                ],
            ],
            [
                'code' => 'procurement_staff',
                'name' => 'Procurement Staff',
                'description' => 'Accesses authorized procurement context across organizational units.',
                'scope_level' => Role::SCOPE_GLOBAL,
                'is_system' => true,
                'grants_all_permissions' => false,
                'requires_org_assignment' => true,
                'permissions' => [
                    'organization.view',
                    'outlets.view',
                ],
            ],
            [
                'code' => 'kitchen_manager',
                'name' => 'Kitchen Manager',
                'description' => 'Manages assigned Central Kitchen unit and kitchen employee information.',
                'scope_level' => Role::SCOPE_UNIT,
                'is_system' => true,
                'grants_all_permissions' => false,
                'requires_org_assignment' => true,
                'permissions' => [
                    'organization.view',
                    'outlets.view',
                    'employees.view',
                    'employees.update',
                ],
            ],
            [
                'code' => 'kitchen_staff',
                'name' => 'Kitchen Staff',
                'description' => 'Operational access scoped strictly to assigned Central Kitchen.',
                'scope_level' => Role::SCOPE_UNIT,
                'is_system' => true,
                'grants_all_permissions' => false,
                'requires_org_assignment' => true,
                'permissions' => [
                    'organization.view',
                    'outlets.view',
                ],
            ],
            [
                'code' => 'outlet_manager',
                'name' => 'Outlet Manager',
                'description' => 'Manages assigned outlet unit and authorized outlet employee information.',
                'scope_level' => Role::SCOPE_UNIT,
                'is_system' => true,
                'grants_all_permissions' => false,
                'requires_org_assignment' => true,
                'permissions' => [
                    'organization.view',
                    'outlets.view',
                    'employees.view',
                    'employees.update',
                ],
            ],
            [
                'code' => 'cashier',
                'name' => 'Cashier',
                'description' => 'Operational outlet access scoped strictly to assigned outlet.',
                'scope_level' => Role::SCOPE_UNIT,
                'is_system' => true,
                'grants_all_permissions' => false,
                'requires_org_assignment' => true,
                'permissions' => [
                    'organization.view',
                    'outlets.view',
                ],
            ],
            [
                'code' => 'executive_viewer',
                'name' => 'Management / Executive Viewer',
                'description' => 'Read-only visibility into organizational, user, and audit reports.',
                'scope_level' => Role::SCOPE_GLOBAL,
                'is_system' => true,
                'grants_all_permissions' => false,
                'requires_org_assignment' => true,
                'permissions' => [
                    'organization.view',
                    'outlets.view',
                    'employees.view',
                    'users.view',
                    'roles.view',
                    'permissions.view',
                    'audit-logs.view',
                ],
            ],
        ];

        foreach ($roles as $roleData) {
            $rolePermissionCodes = $roleData['permissions'];
            unset($roleData['permissions']);

            $role = Role::updateOrCreate(
                ['code' => $roleData['code']],
                $roleData
            );

            $syncIds = [];
            foreach ($rolePermissionCodes as $code) {
                if (isset($permissionMap[$code])) {
                    $syncIds[] = $permissionMap[$code];
                }
            }

            $role->permissions()->sync($syncIds);
        }
    }
}
