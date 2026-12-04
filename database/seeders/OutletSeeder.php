<?php

namespace Database\Seeders;

use App\Models\Outlet;
use Illuminate\Database\Seeder;

class OutletSeeder extends Seeder
{
    /**
     * Seed deterministic synthetic outlets for development and verification.
     */
    public function run(): void
    {
        $outlets = [
            [
                'code' => 'CK-01',
                'name' => 'Central Kitchen Jakarta',
                'type' => Outlet::TYPE_CENTRAL_KITCHEN,
                'address' => 'Jl. Industri Raya No. 10',
                'city' => 'Jakarta',
                'phone' => '021-5550100',
                'timezone' => 'Asia/Jakarta',
                'opened_at' => '2024-01-15',
                'is_active' => true,
                'notes' => 'Primary central kitchen & production division',
            ],
            [
                'code' => 'OUT-JKT-01',
                'name' => 'Outlet Kemang',
                'type' => Outlet::TYPE_OUTLET,
                'address' => 'Jl. Kemang Raya No. 25',
                'city' => 'Jakarta',
                'phone' => '021-5550101',
                'timezone' => 'Asia/Jakarta',
                'opened_at' => '2024-02-01',
                'is_active' => true,
                'notes' => null,
            ],
            [
                'code' => 'OUT-JKT-02',
                'name' => 'Outlet Senopati',
                'type' => Outlet::TYPE_OUTLET,
                'address' => 'Jl. Senopati No. 88',
                'city' => 'Jakarta',
                'phone' => '021-5550102',
                'timezone' => 'Asia/Jakarta',
                'opened_at' => '2024-03-10',
                'is_active' => true,
                'notes' => null,
            ],
            [
                'code' => 'OUT-BDG-01',
                'name' => 'Outlet Dago',
                'type' => Outlet::TYPE_OUTLET,
                'address' => 'Jl. Ir. H. Juanda No. 45',
                'city' => 'Bandung',
                'phone' => '022-5550103',
                'timezone' => 'Asia/Jakarta',
                'opened_at' => '2024-05-20',
                'is_active' => true,
                'notes' => null,
            ],
            [
                'code' => 'OUT-JKT-03',
                'name' => 'Outlet Pluit (Closed)',
                'type' => Outlet::TYPE_OUTLET,
                'address' => 'Jl. Pluit Karang No. 12',
                'city' => 'Jakarta',
                'phone' => '021-5550104',
                'timezone' => 'Asia/Jakarta',
                'opened_at' => '2023-06-01',
                'is_active' => false,
                'notes' => 'Retained inactive for historical reporting',
            ],
        ];

        foreach ($outlets as $outlet) {
            Outlet::updateOrCreate(
                ['code' => $outlet['code']],
                $outlet
            );
        }
    }
}
