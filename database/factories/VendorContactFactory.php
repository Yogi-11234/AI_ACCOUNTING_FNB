<?php

namespace Database\Factories;

use App\Models\Vendor;
use App\Models\VendorContact;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorContact>
 */
class VendorContactFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'name' => fake()->name(),
            'position' => fake()->randomElement(['Sales Account Manager', 'Billing Officer', 'Operations Lead']),
            'phone' => fake()->numerify('0812########'),
            'email' => fake()->unique()->safeEmail(),
            'is_primary' => false,
            'is_active' => true,
            'notes' => null,
        ];
    }
}
