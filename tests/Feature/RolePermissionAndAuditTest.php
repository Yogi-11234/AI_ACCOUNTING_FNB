<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AccessManagementSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RolePermissionAndAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessManagementSeeder::class);
    }

    public function test_super_admin_can_create_custom_role_sync_permissions_and_view_audit_logs(): void
    {
        $superAdmin = User::where('email', 'superadmin@fnb-accounting.test')->firstOrFail();
        Sanctum::actingAs($superAdmin);

        $orgView = Permission::where('code', 'organization.view')->firstOrFail();
        $outletsView = Permission::where('code', 'outlets.view')->firstOrFail();

        $roleResponse = $this->postJson('/api/v1/roles', [
            'code' => 'regional_auditor',
            'name' => 'Regional Auditor',
            'scope_level' => Role::SCOPE_UNIT,
            'requires_org_assignment' => true,
            'permission_ids' => [$orgView->id],
        ])->assertCreated();

        $roleId = $roleResponse->json('data.id');

        $this->putJson("/api/v1/roles/{$roleId}/permissions", [
            'permission_ids' => [$orgView->id, $outletsView->id],
        ])
            ->assertOk()
            ->assertJsonCount(2, 'data.permissions');

        $this->getJson('/api/v1/audit-logs?action=role.permissions_synced')
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }
}
