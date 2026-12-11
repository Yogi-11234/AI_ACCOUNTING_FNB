<?php

namespace Database\Factories;

use App\Models\Vendor;
use App\Models\VendorBankAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VendorBankAccount>
 */
class VendorBankAccountFactory extends Factory
{
    public function definition(): array
    {
        return [
            'vendor_id' => Vendor::factory(),
            'bank_name' => fake()->randomElement(['BCA', 'Mandiri', 'BNI', 'BRI']),
            'bank_code' => fake()->randomElement(['014', '008', '009', '002']),
            'account_number' => fake()->unique()->numerify('##########'),
            'account_holder_name' => fake()->company(),
            'branch_name' => 'KCU Jakarta',
            'currency' => 'IDR',
            'is_primary' => false,
            'verification_status' => VendorBankAccount::VERIFICATION_PENDING,
            'is_active' => true,
            'notes' => null,
        ];
    }
}
