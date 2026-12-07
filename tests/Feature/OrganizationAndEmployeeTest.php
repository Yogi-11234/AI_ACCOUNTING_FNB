<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\OrganizationalUnit;
use App\Models\Outlet;
use App\Models\Position;
use App\Models\User;
use Database\Seeders\AccessManagementSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class OrganizationAndEmployeeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessManagementSeeder::class);
    }

    public function test_super_admin_can_create_organizational_unit_linked_to_outlet(): void
    {
        $superAdmin = User::where('email', 'superadmin@fnb-accounting.test')->firstOrFail();
        Sanctum::actingAs($superAdmin);

        $headOffice = OrganizationalUnit::where('code', 'HO-01')->firstOrFail();
        $outlet = Outlet::factory()->create(['code' => 'OUT-SBY-01', 'name' => 'Outlet Surabaya 01']);

        $this->postJson('/api/v1/organizational-units', [
            'parent_id' => $headOffice->id,
            'outlet_id' => $outlet->id,
            'code' => 'OUT-SBY-01',
            'name' => 'Outlet Surabaya 01',
            'unit_type' => OrganizationalUnit::TYPE_OUTLET,
        ])
            ->assertCreated()
            ->assertJsonPath('data.outlet_id', $outlet->id)
            ->assertJsonPath('data.parent_id', $headOffice->id);
    }

    public function test_hr_admin_can_create_transfer_and_deactivate_employee_preserving_history(): void
    {
        $hrAdmin = User::where('email', 'hr@fnb-accounting.test')->firstOrFail();
        Sanctum::actingAs($hrAdmin);

        $bdgUnit = OrganizationalUnit::where('code', 'OUT-BDG-01')->firstOrFail();
        $jktUnit = OrganizationalUnit::where('code', 'OUT-JKT-01')->firstOrFail();
        $dept = Department::where('code', 'OPS')->firstOrFail();
        $pos = Position::where('code', 'CASHIER')->firstOrFail();

        $createResponse = $this->postJson('/api/v1/employees', [
            'employee_number' => 'EMP-9001',
            'full_name' => 'Tari Cashiersari',
            'department_id' => $dept->id,
            'position_id' => $pos->id,
            'organizational_unit_id' => $bdgUnit->id,
            'join_date' => '2025-01-10',
        ])->assertCreated();

        $employeeId = $createResponse->json('data.id');

        // Transfer employee from Bandung to Jakarta
        $this->postJson("/api/v1/employees/{$employeeId}/transfer", [
            'to_organizational_unit_id' => $jktUnit->id,
            'effective_date' => '2026-12-01',
            'reason' => 'Outlet staffing rotation',
        ])
            ->assertOk()
            ->assertJsonPath('transfer.from_organizational_unit_id', $bdgUnit->id)
            ->assertJsonPath('transfer.to_organizational_unit_id', $jktUnit->id)
            ->assertJsonPath('employee.organizational_unit_id', $jktUnit->id);

        $this->assertDatabaseHas('employee_transfers', [
            'employee_id' => $employeeId,
            'from_organizational_unit_id' => $bdgUnit->id,
            'to_organizational_unit_id' => $jktUnit->id,
        ]);

        // Deactivate employee - transfer history and employee row must remain intact
        $this->postJson("/api/v1/employees/{$employeeId}/deactivate", [
            'employment_status' => Employee::STATUS_RESIGNED,
            'reason' => 'Contract completed',
        ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->assertDatabaseCount('employee_transfers', 1);
        $this->assertDatabaseHas('employees', ['id' => $employeeId, 'deleted_at' => null]);
    }
}
