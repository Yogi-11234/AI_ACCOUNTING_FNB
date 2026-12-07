<?php

namespace Database\Factories;

use App\Models\OrganizationalUnit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationalUnit>
 */
class OrganizationalUnitFactory extends Factory
{
    public function definition(): array
    {
        return [
            'parent_id' => null,
            'outlet_id' => null,
            'code' => 'UNIT-' . fake()->unique()->numerify('###'),
            'name' => 'Unit ' . fake()->city(),
            'unit_type' => OrganizationalUnit::TYPE_OUTLET,
            'is_active' => true,
            'notes' => null,
        ];
    }

    public function headOffice(): static
    {
        return $this->state(fn (): array => [
            'code' => 'HO-' . fake()->unique()->numerify('##'),
            'name' => 'Head Office',
            'unit_type' => OrganizationalUnit::TYPE_HEAD_OFFICE,
        ]);
    }

    public function centralKitchen(): static
    {
        return $this->state(fn (): array => [
            'code' => 'CK-' . fake()->unique()->numerify('##'),
            'name' => 'Central Kitchen',
            'unit_type' => OrganizationalUnit::TYPE_CENTRAL_KITCHEN,
        ]);
    }
}
