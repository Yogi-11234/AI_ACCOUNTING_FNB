<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\Employee;
use App\Models\OrganizationalUnit;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessManagementSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessManagementSeeder::class);
    }

    public function test_super_admin_can_provision_user_with_temporary_password_and_prevent_duplicate_employee_account(): void
    {
        $superAdmin = User::where('email', 'superadmin@fnb-accounting.test')->firstOrFail();
        Sanctum::actingAs($superAdmin);

        $employeeWithoutUser = Employee::where('employee_number', 'EMP-0007')->firstOrFail();
        $kitchenStaffRole = Role::where('code', 'kitchen_staff')->firstOrFail();
        $ckUnit = OrganizationalUnit::where('code', 'CK-01')->firstOrFail();

        $createResponse = $this->postJson('/api/v1/users', [
            'employee_id' => $employeeWithoutUser->id,
            'name' => $employeeWithoutUser->full_name,
            'username' => 'siti.ck',
            'email' => 'siti.ck@fnb-accounting.test',
            'role_ids' => [$kitchenStaffRole->id],
            'organizational_unit_ids' => [$ckUnit->id],
        ])->assertCreated();

        $this->assertNotEmpty($createResponse->json('temporary_password'));
        $this->assertTrue($createResponse->json('user.must_change_password'));

        // Duplicate account for the same employee must fail validation (BR-002)
        $this->postJson('/api/v1/users', [
            'employee_id' => $employeeWithoutUser->id,
            'name' => 'Duplicate Siti',
            'email' => 'siti.dup@fnb-accounting.test',
            'role_ids' => [$kitchenStaffRole->id],
            'organizational_unit_ids' => [$ckUnit->id],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['employee_id']);
    }

    public function test_super_admin_can_reset_password_deactivate_and_reactivate_user(): void
    {
        $superAdmin = User::where('email', 'superadmin@fnb-accounting.test')->firstOrFail();
        Sanctum::actingAs($superAdmin);

        $budi = User::where('email', 'budi@fnb-accounting.test')->firstOrFail();

        $resetResponse = $this->postJson("/api/v1/users/{$budi->id}/reset-password")
            ->assertOk()
            ->assertJsonPath('must_change_password', true);

        $tempPassword = $resetResponse->json('temporary_password');
        $this->assertNotEmpty($tempPassword);

        // Audit log must not record the temporary password
        $auditLog = \App\Models\UserActivityLog::where('action', 'user.password_reset_admin')
            ->where('subject_id', $budi->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertStringNotContainsString($tempPassword, json_encode($auditLog->metadata));

        // Deactivate and reactivate
        $this->postJson("/api/v1/users/{$budi->id}/deactivate", ['reason' => 'Leave'])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        // Employee record remains active/preserved
        $this->assertTrue($budi->employee->fresh()->is_active);

        $this->postJson("/api/v1/users/{$budi->id}/reactivate")
            ->assertOk()
            ->assertJsonPath('data.is_active', true);
    }
}
