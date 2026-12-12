<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\UnitOfMeasurement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'PRD-' . fake()->unique()->numerify('####'),
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->sentence(),
            'product_category_id' => ProductCategory::factory(),
            'product_type' => Product::TYPE_SELLABLE_PRODUCT,
            'base_unit_id' => UnitOfMeasurement::factory(),
            'purchase_unit_id' => null,
            'preferred_vendor_id' => null,
            'is_sellable' => true,
            'is_ingredient' => false,
            'is_purchasable' => false,
            'is_producible' => true,
            'is_active' => true,
            'notes' => null,
        ];
    }

    public function rawIngredient(): static
    {
        return $this->state(fn (): array => [
            'code' => 'ING-' . fake()->unique()->numerify('####'),
            'product_type' => Product::TYPE_RAW_INGREDIENT,
            'is_sellable' => false,
            'is_ingredient' => true,
            'is_purchasable' => true,
            'is_producible' => false,
        ]);
    }

    public function processedIngredient(): static
    {
        return $this->state(fn (): array => [
            'code' => 'ING-' . fake()->unique()->numerify('####'),
            'product_type' => Product::TYPE_PROCESSED_INGREDIENT,
            'is_sellable' => false,
            'is_ingredient' => true,
            'is_purchasable' => false,
            'is_producible' => true,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
