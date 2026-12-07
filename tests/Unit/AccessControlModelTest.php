<?php

namespace Tests\Unit;

use App\Models\Department;
use App\Models\Employee;
use App\Models\OrganizationalUnit;
use App\Models\Position;
use App\Models\Role;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\UserOrganizationalAssignment;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessControlModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_can_exist_without_user_account(): void
    {
        $unit = OrganizationalUnit::factory()->centralKitchen()->create();
        $dept = Department::factory()->create();
        $pos = Position::factory()->create(['department_id' => $dept->id]);

        $employee = Employee::factory()->create([
            'organizational_unit_id' => $unit->id,
            'department_id' => $dept->id,
            'position_id' => $pos->id,
        ]);

        $this->assertNull($employee->user);
        $this->assertDatabaseHas('employees', ['id' => $employee->id]);
    }

    public function test_user_permission_and_organizational_scope_helpers(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $bandung = OrganizationalUnit::factory()->create(['code' => 'OUT-BDG-01']);
        $jakarta = OrganizationalUnit::factory()->create(['code' => 'OUT-JKT-01']);

        $outletManagerRole = Role::where('code', 'outlet_manager')->firstOrFail();

        $user = User::factory()->create();
        $user->roles()->attach($outletManagerRole->id, ['assigned_at' => now()]);
        UserOrganizationalAssignment::create([
            'user_id' => $user->id,
            'organizational_unit_id' => $bandung->id,
            'is_primary' => true,
            'is_active' => true,
        ]);

        $this->assertFalse($user->isSuperAdmin());
        $this->assertFalse($user->hasGlobalOrganizationalScope());
        $this->assertTrue($user->hasPermission('employees.view'));
        $this->assertFalse($user->hasPermission('users.reset-password'));
        $this->assertTrue($user->canAccessOrganizationalUnit($bandung->id));
        $this->assertFalse($user->canAccessOrganizationalUnit($jakarta->id));
    }

    public function test_audit_log_redacts_sensitive_keys_recursively(): void
    {
        $sanitized = UserActivityLog::sanitizeMetadata([
            'email' => 'citra@fnb-accounting.test',
            'password' => 'Secret123!',
            'nested' => [
                'reset_token' => 'abc-xyz',
                'temporary_password' => 'TempPass!',
                'note' => 'safe value',
            ],
        ]);

        $this->assertSame('citra@fnb-accounting.test', $sanitized['email']);
        $this->assertSame('[REDACTED]', $sanitized['password']);
        $this->assertSame('[REDACTED]', $sanitized['nested']['reset_token']);
        $this->assertSame('[REDACTED]', $sanitized['nested']['temporary_password']);
        $this->assertSame('safe value', $sanitized['nested']['note']);
    }
}
