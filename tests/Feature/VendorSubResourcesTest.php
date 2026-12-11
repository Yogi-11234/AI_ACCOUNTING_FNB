<?php

namespace Tests\Feature;

use App\Models\OrganizationalUnit;
use App\Models\Role;
use App\Models\User;
use App\Models\UserActivityLog;
use App\Models\UserOrganizationalAssignment;
use App\Models\Vendor;
use App\Models\VendorAddress;
use App\Models\VendorBankAccount;
use Database\Seeders\AccessManagementSeeder;
use Database\Seeders\VendorMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class VendorSubResourcesTest extends TestCase
{
    use RefreshDatabase;

    private User $procurementUser;
    private User $financeManager;
    private User $accountant;
    private Vendor $vendor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessManagementSeeder::class);
        $this->seed(VendorMasterSeeder::class);

        $this->financeManager = User::where('email', 'eko@fnb-accounting.test')->firstOrFail();
        $this->accountant = User::where('email', 'citra@fnb-accounting.test')->firstOrFail();
        $this->vendor = Vendor::where('code', 'VND-0001')->firstOrFail();

        $ho = OrganizationalUnit::where('code', 'HO-01')->firstOrFail();
        $procRole = Role::where('code', 'procurement_staff')->firstOrFail();

        $this->procurementUser = User::factory()->create(['email' => 'proc.sub@fnb-accounting.test']);
        $this->procurementUser->roles()->attach($procRole->id, ['assigned_at' => now()]);
        UserOrganizationalAssignment::create([
            'user_id' => $this->procurementUser->id,
            'organizational_unit_id' => $ho->id,
            'is_primary' => true,
            'is_active' => true,
        ]);
    }

    public function test_primary_contact_and_address_consistency_and_soft_delete_do_not_delete_vendor(): void
    {
        Sanctum::actingAs($this->procurementUser);

        $existingPrimary = $this->vendor->contacts()->where('is_primary', true)->firstOrFail();

        $newContactResp = $this->postJson("/api/v1/vendors/{$this->vendor->id}/contacts", [
            'name' => 'Rudi Billing',
            'position' => 'Finance Lead',
            'phone' => '08123456789',
            'email' => 'rudi@nusantarabeef.test',
            'is_primary' => true,
        ])->assertCreated();

        $newContactId = $newContactResp->json('data.id');
        $this->assertFalse($existingPrimary->fresh()->is_primary);

        $this->deleteJson("/api/v1/vendors/{$this->vendor->id}/contacts/{$newContactId}")
            ->assertOk();

        $this->assertSoftDeleted('vendor_contacts', ['id' => $newContactId]);
        $this->assertDatabaseHas('vendors', ['id' => $this->vendor->id, 'deleted_at' => null]);

        $newAddrResp = $this->postJson("/api/v1/vendors/{$this->vendor->id}/addresses", [
            'address_type' => VendorAddress::TYPE_BILLING,
            'address_line' => 'Jl. Sudirman Kav. 50',
            'province' => 'DKI Jakarta',
            'city' => 'Jakarta Selatan',
            'postal_code' => '12930',
            'is_primary' => true,
        ])->assertCreated();

        $this->assertSame(1, $this->vendor->addresses()->where('is_primary', true)->count());
        $this->assertTrue((bool) $newAddrResp->json('data.is_primary'));
    }

    public function test_finance_manager_can_manage_and_verify_bank_account_with_masked_audit_log(): void
    {
        Sanctum::actingAs($this->financeManager);

        $createResp = $this->postJson("/api/v1/vendors/{$this->vendor->id}/bank-accounts", [
            'bank_name' => 'BCA',
            'bank_code' => '014',
            'account_number' => '8877665544',
            'account_holder_name' => 'PT Nusantara Beef Prima',
            'branch_name' => 'KCU Pulogadung',
            'is_primary' => true,
        ])->assertCreated();

        $accountId = $createResp->json('data.id');
        $this->assertSame('pending', $createResp->json('data.verification_status'));

        $this->postJson("/api/v1/vendors/{$this->vendor->id}/bank-accounts/{$accountId}/verify", [
            'verification_status' => VendorBankAccount::VERIFICATION_VERIFIED,
            'notes' => 'Verified against signed bank reference letter',
        ])
            ->assertOk()
            ->assertJsonPath('data.verification_status', 'verified');

        $log = UserActivityLog::where('subject_type', 'vendor')
            ->where('subject_id', $this->vendor->id)
            ->where('action', 'vendor.bank_account_added')
            ->latest('id')
            ->firstOrFail();

        $this->assertStringNotContainsString('8877665544', json_encode($log->metadata));
        $this->assertSame('******5544', $log->metadata['masked_account_number']);
    }

    public function test_accountant_can_manage_tax_profile_and_procurement_can_upload_private_document(): void
    {
        Sanctum::actingAs($this->accountant);

        $this->putJson("/api/v1/vendors/{$this->vendor->id}/tax-profile", [
            'npwp' => '01.234.567.8-001.000',
            'is_pkp' => true,
            'tax_registered_name' => 'PT Nusantara Beef Prima',
            'tax_registered_address' => 'Jakarta Timur',
        ])
            ->assertOk()
            ->assertJsonPath('data.is_pkp', true);

        Sanctum::actingAs($this->procurementUser);
        Storage::fake('local');

        $uploadResp = $this->postJson("/api/v1/vendors/{$this->vendor->id}/documents", [
            'document_type' => 'npwp',
            'title' => 'NPWP Certificate 2026',
            'document_number' => 'DOC-NPWP-001',
            'file' => UploadedFile::fake()->create('npwp.pdf', 150, 'application/pdf'),
        ])->assertCreated();

        $docId = $uploadResp->json('data.id');
        $doc = $this->vendor->documents()->findOrFail($docId);

        Storage::disk('local')->assertExists($doc->storage_path);
        $this->assertArrayNotHasKey('storage_path', $uploadResp->json('data'));

        $this->get("/api/v1/vendors/{$this->vendor->id}/documents/{$docId}/download", [
            'Accept' => 'application/json',
        ])->assertOk();
    }
}
