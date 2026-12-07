<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Employee;
use App\Models\OrganizationalUnit;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Models\UserOrganizationalAssignment;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AccessManagementSeeder extends Seeder
{
    /**
     * Seed baseline synthetic employees, users, roles, and organizational assignments.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            OrganizationSeeder::class,
        ]);

        $ho = OrganizationalUnit::where('code', 'HO-01')->firstOrFail();
        $ck = OrganizationalUnit::where('code', 'CK-01')->firstOrFail();
        $bdg = OrganizationalUnit::where('code', 'OUT-BDG-01')->firstOrFail();

        $departments = Department::pluck('id', 'code');
        $positions = Position::pluck('id', 'code');
        $roles = Role::pluck('id', 'code');

        // 1. Super Admin account (Head Office)
        $superAdmin = User::updateOrCreate(
            ['email' => 'superadmin@fnb-accounting.test'],
            [
                'name' => 'Super Admin',
                'username' => 'superadmin',
                'password' => Hash::make('ChangeMe123!'),
                'is_active' => true,
                'must_change_password' => false,
                'password_changed_at' => now(),
            ]
        );
        $superAdmin->roles()->syncWithoutDetaching([
            $roles['super_admin'] => ['assigned_at' => now()],
        ]);
        UserOrganizationalAssignment::updateOrCreate(
            ['user_id' => $superAdmin->id, 'organizational_unit_id' => $ho->id],
            ['is_primary' => true, 'is_active' => true, 'assigned_at' => now()]
        );

        // 2. Blueprint/Prompt Example Employees & Accounts
        $accounts = [
            [
                'employee_number' => 'EMP-0001',
                'full_name' => 'Andi Pratama',
                'email' => 'andi@fnb-accounting.test',
                'username' => 'andi.bdg01',
                'department' => 'OPS',
                'position' => 'OUT-MGR',
                'unit' => $bdg->id,
                'role' => 'outlet_manager',
            ],
            [
                'employee_number' => 'EMP-0002',
                'full_name' => 'Budi Santoso',
                'email' => 'budi@fnb-accounting.test',
                'username' => 'budi.bdg01',
                'department' => 'OPS',
                'position' => 'CASHIER',
                'unit' => $bdg->id,
                'role' => 'cashier',
            ],
            [
                'employee_number' => 'EMP-0003',
                'full_name' => 'Citra Lestari',
                'email' => 'citra@fnb-accounting.test',
                'username' => 'citra.ho',
                'department' => 'ACC',
                'position' => 'ACC-STF',
                'unit' => $ho->id,
                'role' => 'accountant',
            ],
            [
                'employee_number' => 'EMP-0004',
                'full_name' => 'Deni Wijaya',
                'email' => 'deni@fnb-accounting.test',
                'username' => 'deni.ck',
                'department' => 'KIT',
                'position' => 'KIT-MGR',
                'unit' => $ck->id,
                'role' => 'kitchen_manager',
            ],
            [
                'employee_number' => 'EMP-0005',
                'full_name' => 'Eko Nugroho',
                'email' => 'eko@fnb-accounting.test',
                'username' => 'eko.ho',
                'department' => 'FIN',
                'position' => 'FIN-MGR',
                'unit' => $ho->id,
                'role' => 'finance_manager',
            ],
            [
                'employee_number' => 'EMP-0006',
                'full_name' => 'Rina Kusuma',
                'email' => 'hr@fnb-accounting.test',
                'username' => 'rina.hr',
                'department' => 'HR',
                'position' => 'HR-ADM',
                'unit' => $ho->id,
                'role' => 'hr_admin',
            ],
        ];

        foreach ($accounts as $item) {
            $employee = Employee::updateOrCreate(
                ['employee_number' => $item['employee_number']],
                [
                    'full_name' => $item['full_name'],
                    'email' => $item['email'],
                    'department_id' => $departments[$item['department']],
                    'position_id' => $positions[$item['position']],
                    'organizational_unit_id' => $item['unit'],
                    'employment_status' => Employee::STATUS_ACTIVE,
                    'join_date' => '2022-01-10',
                    'is_active' => true,
                ]
            );

            $user = User::updateOrCreate(
                ['email' => $item['email']],
                [
                    'employee_id' => $employee->id,
                    'name' => $item['full_name'],
                    'username' => $item['username'],
                    'password' => Hash::make('Password123!'),
                    'is_active' => true,
                    'must_change_password' => false,
                    'password_changed_at' => now(),
                ]
            );

            $user->roles()->sync([
                $roles[$item['role']] => [
                    'assigned_by' => $superAdmin->id,
                    'assigned_at' => now(),
                ],
            ]);

            UserOrganizationalAssignment::updateOrCreate(
                ['user_id' => $user->id, 'organizational_unit_id' => $item['unit']],
                [
                    'is_primary' => true,
                    'is_active' => true,
                    'assigned_by' => $superAdmin->id,
                    'assigned_at' => now(),
                ]
            );
        }

        // 3. Synthetic employee WITHOUT a login account (demonstrates HR/User separation)
        Employee::updateOrCreate(
            ['employee_number' => 'EMP-0007'],
            [
                'full_name' => 'Siti Kitchen Helper',
                'email' => null,
                'department_id' => $departments['KIT'],
                'position_id' => $positions['KIT-STF'],
                'organizational_unit_id' => $ck->id,
                'employment_status' => Employee::STATUS_ACTIVE,
                'join_date' => '2024-06-01',
                'is_active' => true,
            ]
        );
    }
}
