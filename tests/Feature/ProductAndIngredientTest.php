<?php

namespace Tests\Feature;

use App\Models\OrganizationalUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\UnitOfMeasurement;
use App\Models\User;
use App\Models\UserOrganizationalAssignment;
use App\Models\Vendor;
use Database\Seeders\AccessManagementSeeder;
use Database\Seeders\ProductMasterSeeder;
use Database\Seeders\VendorMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductAndIngredientTest extends TestCase
{
    use RefreshDatabase;

    private User $procurementUser;
    private User $kitchenManager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessManagementSeeder::class);
        $this->seed(VendorMasterSeeder::class);
        $this->seed(ProductMasterSeeder::class);

        $ho = OrganizationalUnit::where('code', 'HO-01')->firstOrFail();
        $procRole = Role::where('code', 'procurement_staff')->firstOrFail();

        $this->procurementUser = User::factory()->create(['email' => 'proc.bp4@fnb-accounting.test']);
        $this->procurementUser->roles()->attach($procRole->id, ['assigned_at' => now()]);
        UserOrganizationalAssignment::create([
            'user_id' => $this->procurementUser->id,
            'organizational_unit_id' => $ho->id,
            'is_primary' => true,
            'is_active' => true,
        ]);

        $this->kitchenManager = User::where('email', 'deni@fnb-accounting.test')->firstOrFail();
    }

    public function test_procurement_can_create_sellable_product_without_vendor_and_reject_duplicate_code(): void
    {
        Sanctum::actingAs($this->procurementUser);

        $foodCat = ProductCategory::where('code', 'FOOD_PRD')->firstOrFail();
        $pcs = UnitOfMeasurement::where('code', 'PCS')->firstOrFail();

        $create = $this->postJson('/api/v1/products', [
            'name' => 'Double Cheese Burger',
            'product_category_id' => $foodCat->id,
            'product_type' => Product::TYPE_SELLABLE_PRODUCT,
            'base_unit_id' => $pcs->id,
        ])->assertCreated();

        $code = $create->json('data.code');
        $this->assertTrue($create->json('data.is_sellable'));
        $this->assertNull($create->json('data.preferred_vendor_id'));

        $this->postJson('/api/v1/products', [
            'code' => strtolower($code),
            'name' => 'Another Burger',
            'product_category_id' => $foodCat->id,
            'product_type' => Product::TYPE_SELLABLE_PRODUCT,
            'base_unit_id' => $pcs->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_kitchen_manager_can_create_and_update_ingredients_and_sync_vendors(): void
    {
        Sanctum::actingAs($this->kitchenManager);

        $seasoningCat = ProductCategory::where('code', 'SEASONING')->firstOrFail();
        $gram = UnitOfMeasurement::where('code', 'G')->firstOrFail();
        $kg = UnitOfMeasurement::where('code', 'KG')->firstOrFail();
        $vendor = Vendor::where('code', 'VND-0002')->firstOrFail();

        $ingResponse = $this->postJson('/api/v1/ingredients', [
            'name' => 'Smoked Paprika Powder',
            'product_category_id' => $seasoningCat->id,
            'product_type' => Product::TYPE_RAW_INGREDIENT,
            'base_unit_id' => $gram->id,
            'purchase_unit_id' => $kg->id,
            'preferred_vendor_id' => $vendor->id,
        ])->assertCreated();

        $ingId = $ingResponse->json('data.id');
        $this->assertTrue($ingResponse->json('data.is_ingredient'));

        $this->patchJson("/api/v1/ingredients/{$ingId}", [
            'name' => 'Smoked Paprika Grade A',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Smoked Paprika Grade A');

        // Inactive items cannot be referenced when creating new products
        $inactiveCat = ProductCategory::factory()->inactive()->create();
        $this->postJson('/api/v1/ingredients', [
            'name' => 'Blocked Ingredient',
            'product_category_id' => $inactiveCat->id,
            'product_type' => Product::TYPE_RAW_INGREDIENT,
            'base_unit_id' => $gram->id,
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['product_category_id']);
    }

    public function test_search_filtering_and_inactive_exclusion(): void
    {
        Sanctum::actingAs($this->procurementUser);

        $patty = Product::where('code', 'ING-0003')->firstOrFail();

        $this->patchJson("/api/v1/products/{$patty->id}/status", [
            'is_active' => false,
            'reason' => 'Recipe discontinued',
        ])
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->getJson('/api/v1/ingredients?active_only=true')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/v1/products?search=paprika')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'ING-0002');
    }
}
