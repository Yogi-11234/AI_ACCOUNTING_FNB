<?php

namespace Tests\Feature;

use App\Models\OrganizationalUnit;
use App\Models\PaymentTerm;
use App\Models\Role;
use App\Models\User;
use App\Models\UserOrganizationalAssignment;
use App\Models\Vendor;
use Database\Seeders\AccessManagementSeeder;
use Database\Seeders\VendorMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VendorSecurityTest extends TestCase
{
    use RefreshDatabase;

    private Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessManagementSeeder::class);
        $this->seed(VendorMasterSeeder::class);
        $this->vendor = Vendor::where('code', 'VND-0001')->firstOrFail();
    }

    public function test_unauthenticated_requests_are_rejected(): void
    {
        $this->getJson('/api/v1/vendors')->assertUnauthorized();
        $this->getJson("/api/v1/vendors/{$this->vendor->id}/bank-accounts")->assertUnauthorized();
        $this->getJson('/api/v1/payment-terms')->assertUnauthorized();
    }

    public function test_procurement_staff_cannot_access_bank_accounts_or_change_payment_terms(): void
    {
        $ho = OrganizationalUnit::where('code', 'HO-01')->firstOrFail();
        $procRole = Role::where('code', 'procurement_staff')->firstOrFail();
        $procUser = User::factory()->create();
        $procUser->roles()->attach($procRole->id, ['assigned_at' => now()]);
        UserOrganizationalAssignment::create([
            'user_id' => $procUser->id,
            'organizational_unit_id' => $ho->id,
            'is_primary' => true,
            'is_active' => true,
        ]);

        Sanctum::actingAs($procUser);

        $this->getJson("/api/v1/vendors/{$this->vendor->id}/bank-accounts")->assertForbidden();
        $this->postJson("/api/v1/vendors/{$this->vendor->id}/bank-accounts", [
            'bank_name' => 'BCA',
            'account_number' => '1122334455',
            'account_holder_name' => 'Test',
        ])->assertForbidden();

        $net30 = PaymentTerm::where('code', 'NET_30')->firstOrFail();
        $this->patchJson("/api/v1/vendors/{$this->vendor->id}/payment-term", [
            'payment_term_id' => $net30->id,
        ])->assertForbidden();

        $this->postJson('/api/v1/payment-terms', [
            'code' => 'NET_60',
            'name' => 'Net 60',
            'due_days' => 60,
        ])->assertForbidden();
    }

    public function test_vendor_show_endpoint_does_not_expose_bank_accounts(): void
    {
        $accountant = User::where('email', 'citra@fnb-accounting.test')->firstOrFail();
        Sanctum::actingAs($accountant);

        $response = $this->getJson("/api/v1/vendors/{$this->vendor->id}")->assertOk();
        $this->assertArrayNotHasKey('bank_accounts', $response->json('data'));
        $this->getJson("/api/v1/vendors/{$this->vendor->id}/bank-accounts")->assertForbidden();
    }

    public function test_executive_viewer_has_read_only_access_without_bank_details(): void
    {
        $ho = OrganizationalUnit::where('code', 'HO-01')->firstOrFail();
        $execRole = Role::where('code', 'executive_viewer')->firstOrFail();
        $execUser = User::factory()->create();
        $execUser->roles()->attach($execRole->id, ['assigned_at' => now()]);
        UserOrganizationalAssignment::create([
            'user_id' => $execUser->id,
            'organizational_unit_id' => $ho->id,
            'is_primary' => true,
            'is_active' => true,
        ]);

        Sanctum::actingAs($execUser);

        $this->getJson('/api/v1/vendors')->assertOk();
        $this->getJson("/api/v1/vendors/{$this->vendor->id}/audit-logs")->assertOk();
        $this->getJson("/api/v1/vendors/{$this->vendor->id}/bank-accounts")->assertForbidden();
        $this->postJson('/api/v1/vendors', ['name' => 'Unauthorized Vendor'])->assertForbidden();
    }
}
