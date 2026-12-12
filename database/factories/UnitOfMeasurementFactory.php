<?php

namespace Database\Factories;

use App\Models\UnitOfMeasurement;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitOfMeasurement>
 */
class UnitOfMeasurementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'UOM-' . fake()->unique()->numerify('###'),
            'name' => 'Unit ' . fake()->word(),
            'symbol' => 'u',
            'unit_type' => UnitOfMeasurement::TYPE_COUNT,
            'decimal_places' => 2,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'is_active' => false,
        ]);
    }
}
