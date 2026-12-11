<?php

namespace Database\Factories;

use App\Models\PaymentTerm;
use App\Models\Vendor;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vendor>
 */
class VendorFactory extends Factory
{
    public function definition(): array
    {
        $company = fake()->unique()->company();

        return [
            'code' => 'VND-' . fake()->unique()->numerify('####'),
            'name' => $company,
            'legal_name' => 'PT ' . $company,
            'vendor_type' => Vendor::TYPE_SUPPLIER,
            'business_id_number' => fake()->numerify('NIB-#############'),
            'description' => fake()->sentence(),
            'email' => fake()->unique()->companyEmail(),
            'phone' => fake()->numerify('021-########'),
            'website' => 'https://example.test',
            'payment_term_id' => PaymentTerm::factory(),
            'registration_date' => fake()->dateTimeBetween('-3 years', 'now')->format('Y-m-d'),
            'status' => Vendor::STATUS_ACTIVE,
            'status_reason' => null,
            'notes' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => [
            'status' => Vendor::STATUS_INACTIVE,
            'status_reason' => 'Discontinued vendor in synthetic dataset',
            'status_changed_at' => now(),
        ]);
    }

    public function suspended(): static
    {
        return $this->state(fn (): array => [
            'status' => Vendor::STATUS_SUSPENDED,
            'status_reason' => 'Compliance review in progress',
            'status_changed_at' => now(),
        ]);
    }
}
