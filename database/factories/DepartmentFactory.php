<?php

namespace Database\Factories;

use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => 'DEPT-' . fake()->unique()->numerify('###'),
            'name' => fake()->words(2, true) . ' Department',
            'description' => null,
            'is_active' => true,
        ];
    }
}
