<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Models\UnitConversion;
use App\Models\UnitOfMeasurement;
use Database\Seeders\AccessManagementSeeder;
use Database\Seeders\ProductMasterSeeder;
use Database\Seeders\VendorMasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class ProductAndUnitConversionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(AccessManagementSeeder::class);
        $this->seed(VendorMasterSeeder::class);
        $this->seed(ProductMasterSeeder::class);
    }

    public function test_global_and_product_unit_conversions_use_exact_decimal_math(): void
    {
        $kg = UnitOfMeasurement::where('code', 'KG')->firstOrFail();
        $g = UnitOfMeasurement::where('code', 'G')->firstOrFail();
        $box = UnitOfMeasurement::where('code', 'BOX')->firstOrFail();
        $pcs = UnitOfMeasurement::where('code', 'PCS')->firstOrFail();
        $burgerBox = Product::where('code', 'PRD-0002')->firstOrFail();

        // Direct global: 2.345 kg -> 2345.00 g
        $direct = UnitConversion::convertQuantity('2.345', $kg->id, $g->id);
        $this->assertSame('2345.00', $direct['converted_quantity']);
        $this->assertSame('direct', $direct['direction']);

        // Inverse global: 250 g -> 0.250 kg
        $inverse = UnitConversion::convertQuantity('250', $g->id, $kg->id);
        $this->assertSame('0.250', $inverse['converted_quantity']);
        $this->assertSame('inverse', $inverse['direction']);

        // Product-specific packaging conversion: 3 boxes -> 150 pcs
        $packaging = UnitConversion::convertQuantity('3', $box->id, $pcs->id, $burgerBox->id);
        $this->assertSame('150', $packaging['converted_quantity']);
    }

    public function test_incompatible_units_cannot_be_converted(): void
    {
        $kg = UnitOfMeasurement::where('code', 'KG')->firstOrFail();
        $liter = UnitOfMeasurement::where('code', 'L')->firstOrFail();

        $this->assertFalse(UnitConversion::areUnitsCompatible($kg, $liter, null));

        $this->expectException(ValidationException::class);
        UnitConversion::convertQuantity('1', $kg->id, $liter->id);
    }

    public function test_round_half_up_precision(): void
    {
        $this->assertSame('1.235', UnitConversion::roundHalfUp('1.2345', 3));
        $this->assertSame('1.234', UnitConversion::roundHalfUp('1.2344', 3));
    }
}
