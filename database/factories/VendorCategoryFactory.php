<?php

namespace Database\Factories;

use App\Models\VendorCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorCategory>
 */
class VendorCategoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'CAT-' . fake()->unique()->numerify('###'),
            'name' => fake()->words(2, true) . ' Supplier',
            'description' => null,
            'is_active' => true,
        ];
    }
}
