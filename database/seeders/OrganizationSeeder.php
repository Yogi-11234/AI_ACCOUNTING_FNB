<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\OrganizationalUnit;
use App\Models\Outlet;
use App\Models\Position;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    /**
     * Seed synthetic Head Office, Central Kitchen, Outlets, Departments, and Positions.
     */
    public function run(): void
    {
        $headOffice = OrganizationalUnit::updateOrCreate(
            ['code' => 'HO-01'],
            [
                'parent_id' => null,
                'outlet_id' => null,
                'name' => 'Head Office',
                'unit_type' => OrganizationalUnit::TYPE_HEAD_OFFICE,
                'is_active' => true,
                'notes' => 'Corporate headquarters for Finance, Accounting, HR, Procurement, and Management.',
            ]
        );

        $ckOutlet = Outlet::updateOrCreate(
            ['code' => 'CK-01'],
            [
                'name' => 'Central Kitchen Jakarta',
                'type' => Outlet::TYPE_CENTRAL_KITCHEN,
                'address' => 'Jl. Industri Raya No. 10',
                'city' => 'Jakarta',
                'phone' => '021-5550100',
                'timezone' => 'Asia/Jakarta',
                'opened_at' => '2018-05-01',
                'is_active' => true,
            ]
        );

        OrganizationalUnit::updateOrCreate(
            ['code' => 'CK-01'],
            [
                'parent_id' => $headOffice->id,
                'outlet_id' => $ckOutlet->id,
                'name' => 'Central Kitchen Jakarta',
                'unit_type' => OrganizationalUnit::TYPE_CENTRAL_KITCHEN,
                'is_active' => true,
            ]
        );

        $bdgOutlet = Outlet::updateOrCreate(
            ['code' => 'OUT-BDG-01'],
            [
                'name' => 'Outlet Bandung 01',
                'type' => Outlet::TYPE_OUTLET,
                'address' => 'Jl. Ir. H. Juanda No. 45',
                'city' => 'Bandung',
                'phone' => '022-5550103',
                'timezone' => 'Asia/Jakarta',
                'opened_at' => '2019-03-15',
                'is_active' => true,
            ]
        );

        OrganizationalUnit::updateOrCreate(
            ['code' => 'OUT-BDG-01'],
            [
                'parent_id' => $headOffice->id,
                'outlet_id' => $bdgOutlet->id,
                'name' => 'Outlet Bandung 01',
                'unit_type' => OrganizationalUnit::TYPE_OUTLET,
                'is_active' => true,
            ]
        );

        $jktOutlet = Outlet::updateOrCreate(
            ['code' => 'OUT-JKT-01'],
            [
                'name' => 'Outlet Jakarta 01',
                'type' => Outlet::TYPE_OUTLET,
                'address' => 'Jl. Kemang Raya No. 25',
                'city' => 'Jakarta',
                'phone' => '021-5550101',
                'timezone' => 'Asia/Jakarta',
                'opened_at' => '2018-08-01',
                'is_active' => true,
            ]
        );

        OrganizationalUnit::updateOrCreate(
            ['code' => 'OUT-JKT-01'],
            [
                'parent_id' => $headOffice->id,
                'outlet_id' => $jktOutlet->id,
                'name' => 'Outlet Jakarta 01',
                'unit_type' => OrganizationalUnit::TYPE_OUTLET,
                'is_active' => true,
            ]
        );

        $departments = [
            ['code' => 'EXEC', 'name' => 'Executive & Management'],
            ['code' => 'FIN', 'name' => 'Finance'],
            ['code' => 'ACC', 'name' => 'Accounting'],
            ['code' => 'HR', 'name' => 'Human Resources'],
            ['code' => 'PROC', 'name' => 'Procurement'],
            ['code' => 'KIT', 'name' => 'Central Kitchen Production'],
            ['code' => 'OPS', 'name' => 'Outlet Operations'],
        ];

        $departmentIds = [];
        foreach ($departments as $department) {
            $record = Department::updateOrCreate(
                ['code' => $department['code']],
                $department
            );
            $departmentIds[$record->code] = $record->id;
        }

        $positions = [
            ['code' => 'SYS-ADM', 'name' => 'System Administrator', 'department_code' => 'EXEC'],
            ['code' => 'EXEC-DIR', 'name' => 'Executive Director', 'department_code' => 'EXEC'],
            ['code' => 'FIN-MGR', 'name' => 'Finance Manager', 'department_code' => 'FIN'],
            ['code' => 'ACC-STF', 'name' => 'Accountant', 'department_code' => 'ACC'],
            ['code' => 'HR-ADM', 'name' => 'HR Administrator', 'department_code' => 'HR'],
            ['code' => 'PROC-STF', 'name' => 'Procurement Staff', 'department_code' => 'PROC'],
            ['code' => 'KIT-MGR', 'name' => 'Kitchen Manager', 'department_code' => 'KIT'],
            ['code' => 'KIT-STF', 'name' => 'Kitchen Staff', 'department_code' => 'KIT'],
            ['code' => 'OUT-MGR', 'name' => 'Outlet Manager', 'department_code' => 'OPS'],
            ['code' => 'CASHIER', 'name' => 'Cashier', 'department_code' => 'OPS'],
        ];

        foreach ($positions as $position) {
            Position::updateOrCreate(
                ['code' => $position['code']],
                [
                    'department_id' => $departmentIds[$position['department_code']] ?? null,
                    'name' => $position['name'],
                    'is_active' => true,
                ]
            );
        }
    }
}
