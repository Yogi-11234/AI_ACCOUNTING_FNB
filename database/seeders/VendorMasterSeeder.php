<?php

namespace Database\Seeders;

use App\Models\PaymentTerm;
use App\Models\Vendor;
use App\Models\VendorAddress;
use App\Models\VendorCategory;
use App\Models\VendorContact;
use Illuminate\Database\Seeder;

class VendorMasterSeeder extends Seeder
{
    /**
     * Seed baseline payment terms, F&B vendor categories, and synthetic sample vendors.
     */
    public function run(): void
    {
        $this->call(RolePermissionSeeder::class);

        $terms = [
            ['code' => 'COD', 'name' => 'Cash on Delivery', 'due_days' => 0, 'description' => 'Payment settled upon goods delivery'],
            ['code' => 'NET_7', 'name' => 'Net 7 Days', 'due_days' => 7, 'description' => 'Payment due 7 calendar days after invoice date'],
            ['code' => 'NET_14', 'name' => 'Net 14 Days', 'due_days' => 14, 'description' => 'Payment due 14 calendar days after invoice date'],
            ['code' => 'NET_30', 'name' => 'Net 30 Days', 'due_days' => 30, 'description' => 'Payment due 30 calendar days after invoice date'],
        ];

        $termMap = [];
        foreach ($terms as $term) {
            $record = PaymentTerm::updateOrCreate(['code' => $term['code']], $term);
            $termMap[$record->code] = $record->id;
        }

        $categories = [
            ['code' => 'MEAT', 'name' => 'Meat Supplier'],
            ['code' => 'POULTRY', 'name' => 'Poultry Supplier'],
            ['code' => 'BAKERY', 'name' => 'Bakery & Flour Supplier'],
            ['code' => 'VEGETABLE', 'name' => 'Fresh Vegetable Supplier'],
            ['code' => 'SPICE', 'name' => 'Spice & Seasoning Supplier'],
            ['code' => 'OIL', 'name' => 'Cooking Oil Supplier'],
            ['code' => 'DAIRY', 'name' => 'Dairy & Cheese Supplier'],
            ['code' => 'INGREDIENT', 'name' => 'Food Ingredient Supplier'],
            ['code' => 'PACKAGING', 'name' => 'Packaging Supplier'],
            ['code' => 'EQUIPMENT', 'name' => 'Operational Equipment Supplier'],
            ['code' => 'CLEANING', 'name' => 'Cleaning Supply Vendor'],
            ['code' => 'SERVICE', 'name' => 'Operational Service Provider'],
        ];

        $categoryMap = [];
        foreach ($categories as $category) {
            $record = VendorCategory::updateOrCreate(['code' => $category['code']], $category);
            $categoryMap[$record->code] = $record->id;
        }

        $sampleVendors = [
            [
                'code' => 'VND-0001',
                'name' => 'PT Nusantara Beef Prima',
                'legal_name' => 'PT Nusantara Beef Prima',
                'vendor_type' => Vendor::TYPE_SUPPLIER,
                'business_id_number' => 'NIB-0123456789001',
                'email' => 'sales@nusantarabeef.test',
                'phone' => '021-5551001',
                'payment_term_id' => $termMap['NET_14'],
                'registration_date' => '2024-01-10',
                'status' => Vendor::STATUS_ACTIVE,
                'categories' => ['MEAT'],
                'contact' => ['name' => 'Hendra Wijaya', 'position' => 'Key Account Manager', 'phone' => '081210001001', 'email' => 'hendra@nusantarabeef.test'],
                'address' => ['address_type' => VendorAddress::TYPE_WAREHOUSE, 'address_line' => 'Jl. Kawasan Industri Pulogadung Blok K-4', 'province' => 'DKI Jakarta', 'city' => 'Jakarta Timur', 'postal_code' => '13920'],
                'tax' => ['npwp' => '01.234.567.8-001.000', 'is_pkp' => true, 'tax_registered_name' => 'PT Nusantara Beef Prima'],
            ],
            [
                'code' => 'VND-0002',
                'name' => 'CV Segar Sayur Lestari',
                'legal_name' => 'CV Segar Sayur Lestari',
                'vendor_type' => Vendor::TYPE_SUPPLIER,
                'business_id_number' => 'NIB-0123456789002',
                'email' => 'order@segarsayur.test',
                'phone' => '022-5552002',
                'payment_term_id' => $termMap['NET_7'],
                'registration_date' => '2024-02-05',
                'status' => Vendor::STATUS_ACTIVE,
                'categories' => ['VEGETABLE', 'SPICE'],
                'contact' => ['name' => 'Dewi Anggraini', 'position' => 'Sales Coordinator', 'phone' => '081210002002', 'email' => 'dewi@segarsayur.test'],
                'address' => ['address_type' => VendorAddress::TYPE_DELIVERY, 'address_line' => 'Jl. Lembang Asri No. 18', 'province' => 'Jawa Barat', 'city' => 'Bandung Barat', 'postal_code' => '40391'],
                'tax' => ['npwp' => '02.345.678.9-002.000', 'is_pkp' => false, 'tax_registered_name' => 'CV Segar Sayur Lestari'],
            ],
            [
                'code' => 'VND-0003',
                'name' => 'PT Kemasan FoodPack Indonesia',
                'legal_name' => 'PT Kemasan FoodPack Indonesia',
                'vendor_type' => Vendor::TYPE_MANUFACTURER,
                'business_id_number' => 'NIB-0123456789003',
                'email' => 'billing@foodpack.test',
                'phone' => '031-5553003',
                'payment_term_id' => $termMap['NET_30'],
                'registration_date' => '2024-03-12',
                'status' => Vendor::STATUS_ACTIVE,
                'categories' => ['PACKAGING'],
                'contact' => ['name' => 'Bambang Hartono', 'position' => 'Corporate Sales', 'phone' => '081210003003', 'email' => 'bambang@foodpack.test'],
                'address' => ['address_type' => VendorAddress::TYPE_REGISTERED, 'address_line' => 'Jl. Rungkut Industri III No. 22', 'province' => 'Jawa Timur', 'city' => 'Surabaya', 'postal_code' => '60293'],
                'tax' => ['npwp' => '03.456.789.0-003.000', 'is_pkp' => true, 'tax_registered_name' => 'PT Kemasan FoodPack Indonesia'],
            ],
        ];

        foreach ($sampleVendors as $item) {
            $categoriesToSync = $item['categories'];
            $contactData = $item['contact'];
            $addressData = $item['address'];
            $taxData = $item['tax'];
            unset($item['categories'], $item['contact'], $item['address'], $item['tax']);

            $vendor = Vendor::updateOrCreate(['code' => $item['code']], $item);

            $syncPayload = [];
            foreach ($categoriesToSync as $index => $catCode) {
                $syncPayload[$categoryMap[$catCode]] = ['is_primary' => $index === 0];
            }
            $vendor->categories()->sync($syncPayload);

            VendorContact::updateOrCreate(
                ['vendor_id' => $vendor->id, 'email' => $contactData['email']],
                array_merge($contactData, ['is_primary' => true, 'is_active' => true])
            );

            VendorAddress::updateOrCreate(
                ['vendor_id' => $vendor->id, 'address_type' => $addressData['address_type']],
                array_merge($addressData, ['country' => 'Indonesia', 'is_primary' => true, 'is_active' => true])
            );

            $vendor->taxProfile()->updateOrCreate(
                ['vendor_id' => $vendor->id],
                $taxData
            );
        }
    }
}
