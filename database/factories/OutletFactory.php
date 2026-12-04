<?php

namespace Database\Factories;

use App\Models\Outlet;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Outlet>
 */
class OutletFactory extends Factory
{
    /**
     * Define the model's default state using synthetic F&B outlet data.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $city = fake()->city();

        return [
            'code' => 'OUT-' . fake()->unique()->numerify('###'),
            'name' => 'Outlet ' . $city,
            'type' => Outlet::TYPE_OUTLET,
            'address' => fake()->streetAddress(),
            'city' => $city,
            'phone' => fake()->numerify('021-########'),
            'timezone' => 'Asia/Jakarta',
            'opened_at' => fake()->dateTimeBetween('-3 years', '-1 month')->format('Y-m-d'),
            'is_active' => true,
            'notes' => null,
        ];
    }

    /**
     * Mark the synthetic outlet as inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * Configure the synthetic record as a central kitchen unit.
     */
    public function centralKitchen(): static
    {
        return $this->state(fn (array $attributes): array => [
            'code' => 'CK-' . fake()->unique()->numerify('##'),
            'name' => 'Central Kitchen ' . fake()->city(),
            'type' => Outlet::TYPE_CENTRAL_KITCHEN,
        ]);
    }
}
