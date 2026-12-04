<?php

namespace Tests\Unit;

use App\Models\Outlet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OutletTest extends TestCase
{
    use RefreshDatabase;

    public function test_outlet_code_is_trimmed_and_uppercased(): void
    {
        $outlet = Outlet::factory()->create([
            'code' => '  out-jkt-09  ',
        ]);

        $this->assertSame('OUT-JKT-09', $outlet->code);
    }

    public function test_outlet_has_expected_default_attributes(): void
    {
        $outlet = Outlet::create([
            'code' => 'OUT-DEF-01',
            'name' => 'Default Outlet',
        ]);

        $this->assertSame(Outlet::TYPE_OUTLET, $outlet->type);
        $this->assertSame('Asia/Jakarta', $outlet->timezone);
        $this->assertTrue($outlet->is_active);
    }

    public function test_active_and_of_type_scopes_filter_correctly(): void
    {
        Outlet::factory()->create([
            'code' => 'OUT-ACT-01',
            'type' => Outlet::TYPE_OUTLET,
            'is_active' => true,
        ]);

        Outlet::factory()->inactive()->create([
            'code' => 'OUT-INA-01',
            'type' => Outlet::TYPE_OUTLET,
        ]);

        Outlet::factory()->centralKitchen()->create([
            'code' => 'CK-01',
            'is_active' => true,
        ]);

        $this->assertSame(2, Outlet::active()->count());
        $this->assertSame(1, Outlet::ofType(Outlet::TYPE_CENTRAL_KITCHEN)->count());
        $this->assertSame(1, Outlet::active()->ofType(Outlet::TYPE_OUTLET)->count());
    }
}
