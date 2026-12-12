<?php

namespace Tests\Feature;

use App\Models\UnitOfMeasurement;
use App\Models\User;
use Database\Seeders\AccessManagementSeeder;
use Database\Seeders\ProductMasterSeeder;
use Database\Seeders\VendorMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductCategoryAndUnitTest extends TestCase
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

    public function test_super_admin_can_create_and_update_category_and_reject_duplicate_code(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $create = $this->postJson('/api/v1/product-categories', [
            'code' => 'dairy_cat',
            'name' => 'Dairy & Cheese',
        ]);

        $create->assertCreated()
            ->assertJsonPath('data.code', 'DAIRY_CAT')
            ->assertJsonPath('data.is_active', true);

        $this->postJson('/api/v1/product-categories', [
            'code' => 'DAIRY_CAT',
            'name' => 'Duplicate Category',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);

        $catId = $create->json('data.id');
        $this->patchJson("/api/v1/product-categories/{$catId}", [
            'is_active' => false,
        ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    public function test_super_admin_can_create_unit_of_measurement(): void
    {
        Sanctum::actingAs($this->superAdmin);

        $this->postJson('/api/v1/units-of-measurement', [
            'code' => 'dozen',
            'name' => 'Dozen',
            'symbol' => 'doz',
            'unit_type' => UnitOfMeasurement::TYPE_COUNT,
            'decimal_places' => 0,
        ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'DOZEN');
    }
}
