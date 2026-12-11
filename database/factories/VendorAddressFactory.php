<?php

namespace Database\Factories;

use App\Models\Vendor;
use App\Models\VendorAddress;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorAddress>
 */
class VendorAddressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'address_type' => VendorAddress::TYPE_REGISTERED,
            'address_line' => fake()->streetAddress(),
            'province' => fake()->randomElement(['DKI Jakarta', 'Jawa Barat', 'Jawa Timur', 'Bali']),
            'city' => fake()->city(),
            'district' => 'Kecamatan ' . fake()->word(),
            'postal_code' => fake()->numerify('#####'),
            'country' => 'Indonesia',
            'is_primary' => false,
            'is_active' => true,
            'notes' => null,
        ];
    }
}
