<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    /**
     * Seed baseline permissions and the 10 core F&B system roles (BP-002 + BP-003 + BP-004).
     */
    public function run(): void
    {
        $permissions = [
            // Organization & Outlets (BP-002)
            ['code' => 'organization.view', 'name' => 'View Organizational Structure', 'module' => 'organization', 'is_critical' => false],
            ['code' => 'organization.manage', 'name' => 'Manage Organizational Structure', 'module' => 'organization', 'is_critical' => true],
            ['code' => 'outlets.view', 'name' => 'View Outlets', 'module' => 'outlets', 'is_critical' => false],
            ['code' => 'outlets.manage', 'name' => 'Manage Outlets', 'module' => 'outlets', 'is_critical' => false],

            // Employees (BP-002)
            ['code' => 'employees.view', 'name' => 'View Employees', 'module' => 'employees', 'is_critical' => false],
            ['code' => 'employees.create', 'name' => 'Create Employees', 'module' => 'employees', 'is_critical' => false],
            ['code' => 'employees.update', 'name' => 'Update Employees', 'module' => 'employees', 'is_critical' => false],
            ['code' => 'employees.transfer', 'name' => 'Transfer Employees', 'module' => 'employees', 'is_critical' => false],
            ['code' => 'employees.deactivate', 'name' => 'Deactivate or Reactivate Employees', 'module' => 'employees', 'is_critical' => false],

            // User Account Management (BP-002)
            ['code' => 'users.view', 'name' => 'View User Accounts', 'module' => 'users', 'is_critical' => false],
            ['code' => 'users.create', 'name' => 'Create User Accounts', 'module' => 'users', 'is_critical' => false],
            ['code' => 'users.update', 'name' => 'Update User Accounts', 'module' => 'users', 'is_critical' => false],
            ['code' => 'users.reset-password', 'name' => 'Reset User Passwords', 'module' => 'users', 'is_critical' => true],
            ['code' => 'users.deactivate', 'name' => 'Deactivate or Reactivate Users', 'module' => 'users', 'is_critical' => true],
            ['code' => 'users.assign-role', 'name' => 'Assign User Roles', 'module' => 'users', 'is_critical' => true],
            ['code' => 'users.assign-org', 'name' => 'Assign User Organizational Units', 'module' => 'users', 'is_critical' => true],

            // Roles, Permissions & Audit (BP-002)
            ['code' => 'roles.view', 'name' => 'View Roles', 'module' => 'roles', 'is_critical' => false],
            ['code' => 'roles.manage', 'name' => 'Create and Update Roles', 'module' => 'roles', 'is_critical' => true],
            ['code' => 'permissions.view', 'name' => 'View Permissions', 'module' => 'permissions', 'is_critical' => false],
            ['code' => 'permissions.manage', 'name' => 'Manage Role Permissions', 'module' => 'permissions', 'is_critical' => true],
            ['code' => 'audit-logs.view', 'name' => 'View User Activity Audit Logs', 'module' => 'audit', 'is_critical' => true],

            // Vendor Master Data Management (BP-003)
            ['code' => 'vendor-categories.view', 'name' => 'View Vendor Categories', 'module' => 'vendors', 'is_critical' => false],
            ['code' => 'vendor-categories.manage', 'name' => 'Manage Vendor Categories', 'module' => 'vendors', 'is_critical' => false],
            ['code' => 'payment-terms.view', 'name' => 'View Payment Terms', 'module' => 'vendors', 'is_critical' => false],
            ['code' => 'payment-terms.manage', 'name' => 'Manage Payment Terms', 'module' => 'vendors', 'is_critical' => true],
            ['code' => 'vendors.view', 'name' => 'View Vendors, Contacts, and Addresses', 'module' => 'vendors', 'is_critical' => false],
            ['code' => 'vendors.create', 'name' => 'Create Vendors', 'module' => 'vendors', 'is_critical' => false],
            ['code' => 'vendors.update', 'name' => 'Update Vendor Profiles, Contacts, and Addresses', 'module' => 'vendors', 'is_critical' => false],
            ['code' => 'vendors.status.manage', 'name' => 'Change Vendor Status', 'module' => 'vendors', 'is_critical' => false],
            ['code' => 'vendors.delete', 'name' => 'Archive Vendors', 'module' => 'vendors', 'is_critical' => true],
            ['code' => 'vendors.payment-terms.assign', 'name' => 'Assign Vendor Payment Terms', 'module' => 'vendors', 'is_critical' => true],
            ['code' => 'vendors.bank.view', 'name' => 'View Vendor Bank Accounts', 'module' => 'vendors', 'is_critical' => true],
            ['code' => 'vendors.bank.manage', 'name' => 'Manage Vendor Bank Accounts', 'module' => 'vendors', 'is_critical' => true],
            ['code' => 'vendors.bank.verify', 'name' => 'Verify Vendor Bank Accounts', 'module' => 'vendors', 'is_critical' => true],
            ['code' => 'vendors.tax.view', 'name' => 'View Vendor Tax Information', 'module' => 'vendors', 'is_critical' => false],
            ['code' => 'vendors.tax.manage', 'name' => 'Manage Vendor Tax Information', 'module' => 'vendors', 'is_critical' => false],
            ['code' => 'vendors.documents.view', 'name' => 'View and Download Vendor Documents', 'module' => 'vendors', 'is_critical' => false],
            ['code' => 'vendors.documents.manage', 'name' => 'Upload and Remove Vendor Documents', 'module' => 'vendors', 'is_critical' => false],
            ['code' => 'vendors.audit.view', 'name' => 'View Vendor Audit History', 'module' => 'vendors', 'is_critical' => false],

            // Product & Ingredient Master Data (BP-004)
            ['code' => 'product-categories.view', 'name' => 'View Product Categories', 'module' => 'products', 'is_critical' => false],
            ['code' => 'product-categories.manage', 'name' => 'Manage Product Categories', 'module' => 'products', 'is_critical' => false],
            ['code' => 'units.view', 'name' => 'View Units of Measurement', 'module' => 'products', 'is_critical' => false],
            ['code' => 'units.manage', 'name' => 'Manage Units of Measurement', 'module' => 'products', 'is_critical' => true],
            ['code' => 'unit-conversions.view', 'name' => 'View and Calculate Unit Conversions', 'module' => 'products', 'is_critical' => false],
            ['code' => 'unit-conversions.manage', 'name' => 'Manage Unit Conversions', 'module' => 'products', 'is_critical' => true],
            ['code' => 'products.view', 'name' => 'View Products', 'module' => 'products', 'is_critical' => false],
            ['code' => 'products.create', 'name' => 'Create Products', 'module' => 'products', 'is_critical' => false],
            ['code' => 'products.update', 'name' => 'Update Products and Vendor Assignments', 'module' => 'products', 'is_critical' => false],
            ['code' => 'products.status.manage', 'name' => 'Activate or Deactivate Products', 'module' => 'products', 'is_critical' => false],
            ['code' => 'products.delete', 'name' => 'Archive Products', 'module' => 'products', 'is_critical' => true],
            ['code' => 'ingredients.view', 'name' => 'View Ingredients', 'module' => 'products', 'is_critical' => false],
            ['code' => 'ingredients.manage', 'name' => 'Create and Update Ingredients', 'module' => 'products', 'is_critical' => false],
            ['code' => 'products.audit.view', 'name' => 'View Product and Ingredient Audit History', 'module' => 'products', 'is_critical' => false],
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
                'description' => 'Oversees multi-outlet financial operations, payment terms, and vendor banking.',
                'scope_level' => Role::SCOPE_GLOBAL,
                'is_system' => true,
                'grants_all_permissions' => false,
                'requires_org_assignment' => true,
                'permissions' => [
                    'organization.view',
                    'outlets.view',
                    'employees.view',
                    'vendor-categories.view',
                    'payment-terms.view',
                    'payment-terms.manage',
                    'vendors.view',
                    'vendors.status.manage',
                    'vendors.payment-terms.assign',
                    'vendors.bank.view',
                    'vendors.bank.manage',
                    'vendors.bank.verify',
                    'vendors.tax.view',
                    'vendors.documents.view',
                    'vendors.audit.view',
                    'product-categories.view',
                    'units.view',
                    'unit-conversions.view',
                    'products.view',
                    'ingredients.view',
                    'products.audit.view',
                ],
            ],
            [
                'code' => 'accountant',
                'name' => 'Accountant',
                'description' => 'Performs multi-outlet accounting reviews and manages vendor tax compliance data.',
                'scope_level' => Role::SCOPE_GLOBAL,
                'is_system' => true,
                'grants_all_permissions' => false,
                'requires_org_assignment' => true,
                'permissions' => [
                    'organization.view',
                    'outlets.view',
                    'vendor-categories.view',
                    'payment-terms.view',
                    'vendors.view',
                    'vendors.tax.view',
                    'vendors.tax.manage',
                    'vendors.documents.view',
                    'product-categories.view',
                    'units.view',
                    'unit-conversions.view',
                    'products.view',
                    'ingredients.view',
                ],
            ],
            [
                'code' => 'procurement_staff',
                'name' => 'Procurement Staff',
                'description' => 'Registers and maintains vendors, product categories, products, and ingredients.',
                'scope_level' => Role::SCOPE_GLOBAL,
                'is_system' => true,
                'grants_all_permissions' => false,
                'requires_org_assignment' => true,
                'permissions' => [
                    'organization.view',
                    'outlets.view',
                    'vendor-categories.view',
                    'vendor-categories.manage',
                    'payment-terms.view',
                    'vendors.view',
                    'vendors.create',
                    'vendors.update',
                    'vendors.tax.view',
                    'vendors.documents.view',
                    'vendors.documents.manage',
                    'product-categories.view',
                    'product-categories.manage',
                    'units.view',
                    'unit-conversions.view',
                    'products.view',
                    'products.create',
                    'products.update',
                    'products.status.manage',
                    'ingredients.view',
                    'ingredients.manage',
                ],
            ],
            [
                'code' => 'kitchen_manager',
                'name' => 'Kitchen Manager',
                'description' => 'Manages assigned Central Kitchen unit, kitchen employees, and ingredient master data.',
                'scope_level' => Role::SCOPE_UNIT,
                'is_system' => true,
                'grants_all_permissions' => false,
                'requires_org_assignment' => true,
                'permissions' => [
                    'organization.view',
                    'outlets.view',
                    'employees.view',
                    'employees.update',
                    'product-categories.view',
                    'units.view',
                    'unit-conversions.view',
                    'products.view',
                    'ingredients.view',
                    'ingredients.manage',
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
                    'units.view',
                    'ingredients.view',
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
                    'products.view',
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
                'description' => 'Read-only visibility into organizational, user, vendor, product, and audit reports.',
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
                    'vendor-categories.view',
                    'payment-terms.view',
                    'vendors.view',
                    'vendors.tax.view',
                    'vendors.documents.view',
                    'vendors.audit.view',
                    'product-categories.view',
                    'units.view',
                    'unit-conversions.view',
                    'products.view',
                    'ingredients.view',
                    'products.audit.view',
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
