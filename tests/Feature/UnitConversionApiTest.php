<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\UnitOfMeasurement;
use App\Models\User;
use Database\Seeders\AccessManagementSeeder;
use Database\Seeders\ProductMasterSeeder;
use Database\Seeders\VendorMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UnitConversionApiTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessManagementSeeder::class);
        $this->seed(VendorMasterSeeder::class);
        $this->seed(ProductMasterSeeder::class);
        $this->superAdmin = User::where('email', 'superadmin@fnb-accounting.test')->firstOrFail();
    }

    public function test_can_create_and_calculate_valid_conversion_and_reject_incompatible_conversion(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $kg = UnitOfMeasurement::where('code', 'KG')->firstOrFail();
        $g = UnitOfMeasurement::where('code', 'G')->firstOrFail();
        $liter = UnitOfMeasurement::where('code', 'L')->firstOrFail();
        $box = UnitOfMeasurement::where('code', 'BOX')->firstOrFail();
        $pcs = UnitOfMeasurement::where('code', 'PCS')->firstOrFail();
        $burger = Product::where('code', 'PRD-0001')->firstOrFail();

        // Incompatible physical types (weight -> volume) rejected
        $this->postJson('/api/v1/unit-conversions', [
            'from_unit_id' => $kg->id,
            'to_unit_id' => $liter->id,
            'conversion_factor' => '1.000000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to_unit_id']);

        // Global packaging conversion without product_id rejected
        $this->postJson('/api/v1/unit-conversions', [
            'from_unit_id' => $box->id,
            'to_unit_id' => $pcs->id,
            'conversion_factor' => '12.000000',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['to_unit_id']);

        // Product-specific packaging conversion succeeds
        $this->postJson('/api/v1/unit-conversions', [
            'product_id' => $burger->id,
            'from_unit_id' => $box->id,
            'to_unit_id' => $pcs->id,
            'conversion_factor' => '12.000000',
        ])->assertCreated();

        // Calculate valid conversion
        $this->postJson('/api/v1/unit-conversions/calculate', [
            'quantity' => '2.5',
            'from_unit_id' => $kg->id,
            'to_unit_id' => $g->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.converted_quantity', '2500.00');
    }
}
