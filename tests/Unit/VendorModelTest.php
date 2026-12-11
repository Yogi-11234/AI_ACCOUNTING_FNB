<?php

namespace Tests\Unit;

use App\Models\UserActivityLog;
use App\Models\Vendor;
use App\Models\VendorBankAccount;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_code_is_normalized_and_auto_generated_sequentially(): void
    {
        $firstCode = Vendor::generateNextCode();
        $this->assertSame('VND-0001', $firstCode);

        $vendor = Vendor::factory()->create(['code' => '  vnd-0001  ']);
        $this->assertSame('VND-0001', $vendor->code);

        $secondCode = Vendor::generateNextCode();
        $this->assertSame('VND-0002', $secondCode);
    }

    public function test_vendor_active_for_procurement_respects_status(): void
    {
        $active = Vendor::factory()->create(['status' => Vendor::STATUS_ACTIVE]);
        $inactive = Vendor::factory()->inactive()->create();
        $suspended = Vendor::factory()->suspended()->create();

        $this->assertTrue($active->isActiveForProcurement());
        $this->assertFalse($inactive->isActiveForProcurement());
        $this->assertFalse($suspended->isActiveForProcurement());
        $this->assertSame(1, Vendor::active()->count());
    }

    public function test_bank_account_masking_and_audit_log_redaction(): void
    {
        $account = new VendorBankAccount([
            'account_number' => '1234567890',
        ]);

        $this->assertSame('******7890', $account->maskedAccountNumber());

        $sanitized = UserActivityLog::sanitizeMetadata([
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'bank_account_number' => '9999888877',
            'masked_account_number' => '******7890',
        ]);

        $this->assertSame('[REDACTED]', $sanitized['account_number']);
        $this->assertSame('[REDACTED]', $sanitized['bank_account_number']);
        $this->assertSame('******7890', $sanitized['masked_account_number']);
    }
}
