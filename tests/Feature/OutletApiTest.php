<?php

namespace Tests\Feature;

use App\Models\Outlet;
use Database\Seeders\OutletSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutletApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_outlet_and_normalizes_code(): void
    {
        $payload = [
            'code' => ' out-jkt-01 ',
            'name' => 'Outlet Kemang',
            'type' => Outlet::TYPE_OUTLET,
            'address' => 'Jl. Kemang Raya No. 25',
            'city' => 'Jakarta',
            'phone' => '021-5550101',
            'timezone' => 'Asia/Jakarta',
            'opened_at' => '2024-02-01',
            'is_active' => true,
            'notes' => 'Flagship store',
        ];

        $response = $this->postJson('/api/v1/outlets', $payload);

        $response->assertCreated()
            ->assertJsonPath('data.code', 'OUT-JKT-01')
            ->assertJsonPath('data.name', 'Outlet Kemang')
            ->assertJsonPath('data.type', 'outlet')
            ->assertJsonPath('data.opened_at', '2024-02-01')
            ->assertJsonPath('data.is_active', true);

        $this->assertDatabaseHas('outlets', [
            'code' => 'OUT-JKT-01',
            'name' => 'Outlet Kemang',
        ]);
    }

    public function test_can_create_outlet_with_only_required_fields_and_applies_defaults(): void
    {
        $response = $this->postJson('/api/v1/outlets', [
            'code' => 'OUT-MIN-01',
            'name' => 'Minimal Outlet',
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.type', 'outlet')
            ->assertJsonPath('data.timezone', 'Asia/Jakarta')
            ->assertJsonPath('data.is_active', true);
    }

    public function test_can_list_and_filter_outlets(): void
    {
        Outlet::factory()->create([
            'code' => 'OUT-JKT-01',
            'name' => 'Outlet Kemang',
            'city' => 'Jakarta',
            'type' => Outlet::TYPE_OUTLET,
            'is_active' => true,
        ]);

        Outlet::factory()->inactive()->create([
            'code' => 'OUT-BDG-01',
            'name' => 'Outlet Dago',
            'city' => 'Bandung',
            'type' => Outlet::TYPE_OUTLET,
        ]);

        Outlet::factory()->centralKitchen()->create([
            'code' => 'CK-01',
            'name' => 'Central Kitchen Jakarta',
            'city' => 'Jakarta',
            'is_active' => true,
        ]);

        $this->getJson('/api/v1/outlets')
            ->assertOk()
            ->assertJsonCount(3, 'data');

        $this->getJson('/api/v1/outlets?is_active=false')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'OUT-BDG-01');

        $this->getJson('/api/v1/outlets?type=central_kitchen')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'CK-01');

        $this->getJson('/api/v1/outlets?search=kemang')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.code', 'OUT-JKT-01');
    }

    public function test_can_show_single_outlet(): void
    {
        $outlet = Outlet::factory()->create([
            'code' => 'OUT-SHOW-01',
            'name' => 'Show Outlet',
        ]);

        $this->getJson("/api/v1/outlets/{$outlet->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $outlet->id)
            ->assertJsonPath('data.code', 'OUT-SHOW-01');
    }

    public function test_can_update_outlet_and_keep_same_code(): void
    {
        $outlet = Outlet::factory()->create([
            'code' => 'OUT-UPD-01',
            'name' => 'Old Name',
            'is_active' => true,
        ]);

        $response = $this->patchJson("/api/v1/outlets/{$outlet->id}", [
            'code' => 'out-upd-01',
            'name' => 'New Name',
            'is_active' => false,
        ]);

        $response->assertOk()
            ->assertJsonPath('data.code', 'OUT-UPD-01')
            ->assertJsonPath('data.name', 'New Name')
            ->assertJsonPath('data.is_active', false);
    }

    public function test_can_soft_delete_outlet(): void
    {
        $outlet = Outlet::factory()->create([
            'code' => 'OUT-DEL-01',
        ]);

        $this->deleteJson("/api/v1/outlets/{$outlet->id}")
            ->assertOk()
            ->assertJsonPath('message', 'Outlet archived successfully.');

        $this->assertSoftDeleted('outlets', ['id' => $outlet->id]);

        $this->getJson("/api/v1/outlets/{$outlet->id}")
            ->assertNotFound();
    }

    public function test_validation_rejects_missing_required_fields(): void
    {
        $this->postJson('/api/v1/outlets', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'name']);
    }

    public function test_validation_rejects_duplicate_code_case_insensitively(): void
    {
        Outlet::factory()->create(['code' => 'OUT-DUP-01']);

        $this->postJson('/api/v1/outlets', [
            'code' => 'out-dup-01',
            'name' => 'Duplicate Outlet',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_validation_rejects_invalid_type_timezone_opened_at_and_code_format(): void
    {
        $this->postJson('/api/v1/outlets', [
            'code' => 'INVALID CODE!',
            'name' => 'Bad Outlet',
            'type' => 'warehouse',
            'timezone' => 'Mars/Phobos',
            'opened_at' => '01-02-2024',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code', 'type', 'timezone', 'opened_at']);
    }

    public function test_boundary_code_length_enforced_at_20_chars(): void
    {
        $this->postJson('/api/v1/outlets', [
            'code' => str_repeat('A', 20),
            'name' => 'Valid 20 Char Code',
        ])->assertCreated();

        $this->postJson('/api/v1/outlets', [
            'code' => str_repeat('A', 21),
            'name' => 'Invalid 21 Char Code',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_returns_404_for_missing_outlet(): void
    {
        $this->getJson('/api/v1/outlets/999999')
            ->assertNotFound();
    }

    public function test_outlet_seeder_is_idempotent(): void
    {
        $this->seed(OutletSeeder::class);
        $this->seed(OutletSeeder::class);

        $this->assertDatabaseCount('outlets', 5);
        $this->assertDatabaseHas('outlets', ['code' => 'CK-01']);
    }
}
