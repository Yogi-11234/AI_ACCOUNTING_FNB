<?php

namespace Tests\Feature;

use App\Models\OrganizationalUnit;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\UnitOfMeasurement;
use App\Models\User;
use App\Models\UserOrganizationalAssignment;
use Database\Seeders\AccessManagementSeeder;
use Database\Seeders\ProductMasterSeeder;
use Database\Seeders\VendorMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessManagementSeeder::class);
        $this->seed(VendorMasterSeeder::class);
        $this->seed(ProductMasterSeeder::class);
    }

    public function test_unauthenticated_requests_return_401(): void
    {
        $this->getJson('/api/v1/products')->assertUnauthorized();
        $this->getJson('/api/v1/ingredients')->assertUnauthorized();
        $this->getJson('/api/v1/units-of-measurement')->assertUnauthorized();
    }

    public function test_kitchen_manager_cannot_create_sellable_product_and_accountant_is_read_only(): void
    {
        $kitchenManager = User::where('email', 'deni@fnb-accounting.test')->firstOrFail();
        Sanctum::actingAs($kitchenManager);

        $cat = ProductCategory::where('code', 'FOOD_PRD')->firstOrFail();
        $pcs = UnitOfMeasurement::where('code', 'PCS')->firstOrFail();

        // Kitchen Manager cannot create sellable products via /products or /ingredients
        $this->postJson('/api/v1/products', [
            'name' => 'Unauthorized Burger',
            'product_category_id' => $cat->id,
            'product_type' => Product::TYPE_SELLABLE_PRODUCT,
            'base_unit_id' => $pcs->id,
        ])->assertForbidden();

        $this->postJson('/api/v1/ingredients', [
            'name' => 'Sneaky Sellable',
            'product_category_id' => $cat->id,
            'product_type' => Product::TYPE_SELLABLE_PRODUCT,
            'base_unit_id' => $pcs->id,
        ])->assertUnprocessable();

        // Accountant has read-only access
        $accountant = User::where('email', 'citra@fnb-accounting.test')->firstOrFail();
        Sanctum::actingAs($accountant);

        $this->getJson('/api/v1/products')->assertOk();
        $this->getJson('/api/v1/ingredients')->assertOk();
        $this->postJson('/api/v1/product-categories', [
            'code' => 'TEST_CAT',
            'name' => 'Test Cat',
        ])->assertForbidden();

        // Cashier has no product/ingredient permissions
        $cashier = User::where('email', 'budi@fnb-accounting.test')->firstOrFail();
        Sanctum::actingAs($cashier);
        $this->getJson('/api/v1/products')->assertForbidden();
        $this->getJson('/api/v1/ingredients')->assertForbidden();
    }

    public function test_executive_viewer_can_read_audit_logs_but_cannot_mutate(): void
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

        $product = Product::where('code', 'PRD-0001')->firstOrFail();
        $this->getJson("/api/v1/products/{$product->id}/audit-logs")->assertOk();
        $this->deleteJson("/api/v1/products/{$product->id}")->assertForbidden();
    }
}
