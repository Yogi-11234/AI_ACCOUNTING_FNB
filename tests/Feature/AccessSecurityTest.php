<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\OrganizationalUnit;
use App\Models\Outlet;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessManagementSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AccessSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessManagementSeeder::class);
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/users')->assertUnauthorized();
        $this->getJson('/api/v1/employees')->assertUnauthorized();
        $this->getJson('/api/v1/outlets')->assertUnauthorized();
        $this->getJson('/api/v1/audit-logs')->assertUnauthorized();
    }

    public function test_must_change_password_blocks_operational_endpoints_until_rotated(): void
    {
        $citra = User::where('email', 'citra@fnb-accounting.test')->firstOrFail();
        $citra->update(['must_change_password' => true]);

        Sanctum::actingAs($citra);

        $this->getJson('/api/v1/outlets')
            ->assertForbidden()
            ->assertJsonPath('code', 'PASSWORD_CHANGE_REQUIRED');

        $this->getJson('/api/v1/auth/me')->assertOk();

        $this->postJson('/api/v1/auth/change-password', [
            'current_password' => 'Password123!',
            'password' => 'RotatedPass999',
            'password_confirmation' => 'RotatedPass999',
        ])->assertOk();

        $this->getJson('/api/v1/outlets')->assertOk();
    }

    public function test_outlet_manager_cannot_access_other_outlets_or_employees_outside_assigned_unit(): void
    {
        $andi = User::where('email', 'andi@fnb-accounting.test')->firstOrFail(); // Assigned to OUT-BDG-01
        Sanctum::actingAs($andi);

        $jakartaOutlet = Outlet::where('code', 'OUT-JKT-01')->firstOrFail();
        $bandungOutlet = Outlet::where('code', 'OUT-BDG-01')->firstOrFail();

        $this->getJson("/api/v1/outlets/{$bandungOutlet->id}")->assertOk();
        $this->getJson("/api/v1/outlets/{$jakartaOutlet->id}")->assertForbidden();

        // Central Kitchen employee (Deni) must not be visible or editable by Bandung Outlet Manager
        $deniEmployee = Employee::where('employee_number', 'EMP-0004')->firstOrFail();
        $this->getJson("/api/v1/employees/{$deniEmployee->id}")->assertForbidden();

        $listResponse = $this->getJson('/api/v1/employees')->assertOk();
        $returnedUnitIds = collect($listResponse->json('data'))->pluck('organizational_unit_id')->unique()->all();
        $this->assertSame([$bandungOutlet->organizationalUnit->id], $returnedUnitIds);
    }

    public function test_non_super_admin_cannot_escalate_privileges_or_read_audit_logs(): void
    {
        $hrAdmin = User::where('email', 'hr@fnb-accounting.test')->firstOrFail();
        Sanctum::actingAs($hrAdmin);

        $budi = User::where('email', 'budi@fnb-accounting.test')->firstOrFail();
        $superAdminRole = Role::where('code', 'super_admin')->firstOrFail();

        $this->putJson("/api/v1/users/{$budi->id}/roles", [
            'role_ids' => [$superAdminRole->id],
        ])->assertForbidden();

        $this->getJson('/api/v1/audit-logs')->assertForbidden();
        $this->postJson("/api/v1/users/{$budi->id}/reset-password")->assertForbidden();

        // Even if a custom role has users.assign-role, it still cannot assign Super Admin
        $customAssignerRole = Role::create([
            'code' => 'delegated_user_admin',
            'name' => 'Delegated User Admin',
            'scope_level' => Role::SCOPE_GLOBAL,
            'requires_org_assignment' => false,
        ]);
        $assignRolePerm = Permission::where('code', 'users.assign-role')->firstOrFail();
        $customAssignerRole->permissions()->attach($assignRolePerm->id);

        $delegatedUser = User::factory()->create();
        $delegatedUser->roles()->attach($customAssignerRole->id, ['assigned_at' => now()]);
        Sanctum::actingAs($delegatedUser);

        $this->putJson("/api/v1/users/{$budi->id}/roles", [
            'role_ids' => [$superAdminRole->id],
        ])->assertForbidden();
    }

    public function test_last_active_super_admin_cannot_be_deactivated_or_demoted(): void
    {
        $superAdmin = User::where('email', 'superadmin@fnb-accounting.test')->firstOrFail();
        Sanctum::actingAs($superAdmin);

        // Cannot self-deactivate
        $this->postJson("/api/v1/users/{$superAdmin->id}/deactivate")
            ->assertForbidden();

        // Even another Super Admin cannot deactivate or demote the last active Super Admin
        $secondSuperAdmin = User::factory()->create();
        $superAdminRole = Role::where('code', 'super_admin')->firstOrFail();
        $secondSuperAdmin->roles()->attach($superAdminRole->id, ['assigned_at' => now()]);

        // Remove role from first super admin works while second exists...
        Sanctum::actingAs($secondSuperAdmin);
        $accountantRole = Role::where('code', 'accountant')->firstOrFail();
        $ho = OrganizationalUnit::where('code', 'HO-01')->firstOrFail();
        $superAdmin->organizationalAssignments()->updateOrCreate(
            ['organizational_unit_id' => $ho->id],
            ['is_primary' => true, 'is_active' => true]
        );

        $this->putJson("/api/v1/users/{$superAdmin->id}/roles", [
            'role_ids' => [$accountantRole->id],
        ])->assertOk();

        // Now $secondSuperAdmin is the ONLY active Super Admin; another Super Admin cannot demote them,
        // and let's verify via direct deactivation guard using a temporary non-super-admin check or third admin:
        $thirdAdmin = User::factory()->create();
        $thirdAdmin->roles()->attach($superAdminRole->id, ['assigned_at' => now()]);
        $secondSuperAdmin->roles()->sync([$accountantRole->id]);
        $secondSuperAdmin->organizationalAssignments()->updateOrCreate(
            ['organizational_unit_id' => $ho->id],
            ['is_primary' => true, 'is_active' => true]
        );

        // Simulate $thirdAdmin trying to demote themselves as the last active Super Admin
        Sanctum::actingAs($thirdAdmin);
        $thirdAdmin->organizationalAssignments()->updateOrCreate(
            ['organizational_unit_id' => $ho->id],
            ['is_primary' => true, 'is_active' => true]
        );
        $this->putJson("/api/v1/users/{$thirdAdmin->id}/roles", [
            'role_ids' => [$accountantRole->id],
        ])->assertUnprocessable();
    }
}
