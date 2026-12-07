<?php

namespace Database\Factories;

use App\Models\Department;
use App\Models\Employee;
use App\Models\OrganizationalUnit;
use App\Models\Position;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Employee>
 */
class EmployeeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'employee_number' => 'EMP-' . fake()->unique()->numerify('#####'),
            'full_name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->numerify('0812########'),
            'address' => fake()->address(),
            'department_id' => Department::factory(),
            'position_id' => Position::factory(),
            'organizational_unit_id' => OrganizationalUnit::factory(),
            'employment_status' => Employee::STATUS_ACTIVE,
            'join_date' => fake()->dateTimeBetween('-5 years', '-1 month')->format('Y-m-d'),
            'end_date' => null,
            'is_active' => true,
            'notes' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'employment_status' => Employee::STATUS_RESIGNED,
            'is_active' => false,
            'end_date' => now()->toDateString(),
        ]);
    }
}
