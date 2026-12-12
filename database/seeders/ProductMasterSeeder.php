<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\UnitConversion;
use App\Models\UnitOfMeasurement;
use App\Models\Vendor;
use Illuminate\Database\Seeder;

class ProductMasterSeeder extends Seeder
{
    /**
     * Seed standard units, compatible conversions, F&B product categories, and sample items.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $units = [
            ['code' => 'KG', 'name' => 'Kilogram', 'symbol' => 'kg', 'unit_type' => UnitOfMeasurement::TYPE_WEIGHT, 'decimal_places' => 3],
            ['code' => 'G', 'name' => 'Gram', 'symbol' => 'g', 'unit_type' => UnitOfMeasurement::TYPE_WEIGHT, 'decimal_places' => 2],
            ['code' => 'L', 'name' => 'Liter', 'symbol' => 'L', 'unit_type' => UnitOfMeasurement::TYPE_VOLUME, 'decimal_places' => 3],
            ['code' => 'ML', 'name' => 'Milliliter', 'symbol' => 'ml', 'unit_type' => UnitOfMeasurement::TYPE_VOLUME, 'decimal_places' => 2],
            ['code' => 'PCS', 'name' => 'Pieces', 'symbol' => 'pcs', 'unit_type' => UnitOfMeasurement::TYPE_COUNT, 'decimal_places' => 0],
            ['code' => 'PACK', 'name' => 'Pack', 'symbol' => 'pack', 'unit_type' => UnitOfMeasurement::TYPE_PACKAGING, 'decimal_places' => 0],
            ['code' => 'BOX', 'name' => 'Box', 'symbol' => 'box', 'unit_type' => UnitOfMeasurement::TYPE_PACKAGING, 'decimal_places' => 0],
            ['code' => 'BOTTLE', 'name' => 'Bottle', 'symbol' => 'btl', 'unit_type' => UnitOfMeasurement::TYPE_PACKAGING, 'decimal_places' => 0],
        ];

        $unitMap = [];
        foreach ($units as $unit) {
            $record = UnitOfMeasurement::updateOrCreate(['code' => $unit['code']], $unit);
            $unitMap[$record->code] = $record->id;
        }

        // Global physical conversions (product_id = null)
        UnitConversion::updateOrCreate(
            ['product_id' => null, 'from_unit_id' => $unitMap['KG'], 'to_unit_id' => $unitMap['G']],
            ['conversion_factor' => '1000.000000', 'is_active' => true, 'notes' => 'Standard metric mass conversion']
        );
        UnitConversion::updateOrCreate(
            ['product_id' => null, 'from_unit_id' => $unitMap['L'], 'to_unit_id' => $unitMap['ML']],
            ['conversion_factor' => '1000.000000', 'is_active' => true, 'notes' => 'Standard metric volume conversion']
        );

        $categories = [
            ['code' => 'FOOD_PRD', 'name' => 'Food Products'],
            ['code' => 'PROC_ING', 'name' => 'Processed Ingredients'],
            ['code' => 'RAW_MAT', 'name' => 'Raw Materials'],
            ['code' => 'VEGETABLE', 'name' => 'Vegetables'],
            ['code' => 'SEASONING', 'name' => 'Seasonings'],
            ['code' => 'PACKAGING', 'name' => 'Packaging'],
            ['code' => 'BEVERAGE', 'name' => 'Beverages'],
            ['code' => 'OP_SUPPLY', 'name' => 'Operational Supplies'],
        ];

        $categoryMap = [];
        foreach ($categories as $category) {
            $record = ProductCategory::updateOrCreate(['code' => $category['code']], $category);
            $categoryMap[$record->code] = $record->id;
        }

        $beefVendorId = Vendor::where('code', 'VND-0001')->value('id');
        $vegVendorId = Vendor::where('code', 'VND-0002')->value('id');
        $packVendorId = Vendor::where('code', 'VND-0003')->value('id');

        $products = [
            [
                'code' => 'PRD-0001',
                'name' => 'Signature Beef Burger',
                'description' => 'Flagship grilled beef patty burger sold at outlets and delivery apps.',
                'product_category_id' => $categoryMap['FOOD_PRD'],
                'product_type' => Product::TYPE_SELLABLE_PRODUCT,
                'base_unit_id' => $unitMap['PCS'],
                'purchase_unit_id' => null,
                'preferred_vendor_id' => null,
                'is_sellable' => true,
                'is_ingredient' => false,
                'is_purchasable' => false,
                'is_producible' => true,
            ],
            [
                'code' => 'ING-0001',
                'name' => 'Fresh Beef Trim',
                'description' => 'Raw beef trim purchased for Central Kitchen patty production.',
                'product_category_id' => $categoryMap['RAW_MAT'],
                'product_type' => Product::TYPE_RAW_INGREDIENT,
                'base_unit_id' => $unitMap['G'],
                'purchase_unit_id' => $unitMap['KG'],
                'preferred_vendor_id' => $beefVendorId,
                'is_sellable' => false,
                'is_ingredient' => true,
                'is_purchasable' => true,
                'is_producible' => false,
            ],
            [
                'code' => 'ING-0002',
                'name' => 'Fresh Red Paprika',
                'description' => 'Fresh paprika supplied for burgers and sauces.',
                'product_category_id' => $categoryMap['VEGETABLE'],
                'product_type' => Product::TYPE_RAW_INGREDIENT,
                'base_unit_id' => $unitMap['G'],
                'purchase_unit_id' => $unitMap['KG'],
                'preferred_vendor_id' => $vegVendorId,
                'is_sellable' => false,
                'is_ingredient' => true,
                'is_purchasable' => true,
                'is_producible' => false,
            ],
            [
                'code' => 'ING-0003',
                'name' => 'Processed Beef Patty 100g',
                'description' => 'Seasoned beef patty produced internally by Central Kitchen.',
                'product_category_id' => $categoryMap['PROC_ING'],
                'product_type' => Product::TYPE_PROCESSED_INGREDIENT,
                'base_unit_id' => $unitMap['PCS'],
                'purchase_unit_id' => null,
                'preferred_vendor_id' => null,
                'is_sellable' => false,
                'is_ingredient' => true,
                'is_purchasable' => false,
                'is_producible' => true,
            ],
            [
                'code' => 'ING-0004',
                'name' => 'House Burger Sauce',
                'description' => 'Signature burger sauce produced by Central Kitchen.',
                'product_category_id' => $categoryMap['PROC_ING'],
                'product_type' => Product::TYPE_PROCESSED_INGREDIENT,
                'base_unit_id' => $unitMap['ML'],
                'purchase_unit_id' => null,
                'preferred_vendor_id' => null,
                'is_sellable' => false,
                'is_ingredient' => true,
                'is_purchasable' => false,
                'is_producible' => true,
            ],
            [
                'code' => 'PRD-0002',
                'name' => 'Burger Kraft Box',
                'description' => 'Takeaway and delivery burger packaging box.',
                'product_category_id' => $categoryMap['PACKAGING'],
                'product_type' => Product::TYPE_PACKAGING,
                'base_unit_id' => $unitMap['PCS'],
                'purchase_unit_id' => $unitMap['BOX'],
                'preferred_vendor_id' => $packVendorId,
                'is_sellable' => false,
                'is_ingredient' => false,
                'is_purchasable' => true,
                'is_producible' => false,
            ],
        ];

        foreach ($products as $item) {
            $product = Product::updateOrCreate(['code' => $item['code']], $item);

            if ($item['preferred_vendor_id'] !== null) {
                $product->vendorAssignments()->updateOrCreate(
                    ['vendor_id' => $item['preferred_vendor_id']],
                    [
                        'order_unit_id' => $item['purchase_unit_id'],
                        'is_preferred' => true,
                        'is_active' => true,
                    ]
                );
            }
        }

        // Explicit product-specific packaging conversion: 1 Box of Burger Kraft Box = 50 PCS
        $burgerBox = Product::where('code', 'PRD-0002')->firstOrFail();
        UnitConversion::updateOrCreate(
            ['product_id' => $burgerBox->id, 'from_unit_id' => $unitMap['BOX'], 'to_unit_id' => $unitMap['PCS']],
            ['conversion_factor' => '50.000000', 'is_active' => true, 'notes' => '1 box contains 50 burger boxes']
        );
    }
}
