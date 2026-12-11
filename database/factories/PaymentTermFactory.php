<?php

namespace Database\Factories;

use App\Models\PaymentTerm;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PaymentTerm>
 */
class PaymentTermFactory extends Factory
{
    public function definition(): array
    {
        $days = fake()->randomElement([0, 7, 14, 30]);

        return [
            'code' => 'TERM-' . fake()->unique()->numerify('###'),
            'name' => $days === 0 ? 'Cash on Delivery' : "Net {$days}",
            'due_days' => $days,
            'description' => null,
            'is_active' => true,
        ];
    }
}
