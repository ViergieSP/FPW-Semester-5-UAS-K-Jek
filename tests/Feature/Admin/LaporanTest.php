<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_admin_can_view_laporan_page(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->get(route('admin.laporan.index'))
            ->assertOk()
            ->assertSee('Rekapitulasi Transaksi')
            ->assertSee('Filter dan ekspor data pesanan per periode tanggal.');
    }

    public function test_non_admin_cannot_access_laporan(): void
    {
        $customer = User::factory()->customer()->approved()->create();

        $this->actingAs($customer)
            ->get(route('admin.laporan.index'))
            ->assertForbidden();
    }

    public function test_laporan_shows_summary_statistics(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();

        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'total_fare' => 25000,
            'distance_km' => 5.0,
            'created_at' => '2026-11-25 10:00:00',
            'completed_at' => '2026-11-25 10:30:00',
        ]);
        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'total_fare' => 15000,
            'distance_km' => 3.0,
            'created_at' => '2026-11-25 14:00:00',
            'completed_at' => '2026-11-25 14:20:00',
        ]);
        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'cancelled',
            'total_fare' => 0,
            'distance_km' => 0,
            'created_at' => '2026-11-26 09:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.index'));

        $response->assertOk()
            ->assertSee('3')
            ->assertSee('2')
            ->assertSee('1')
            ->assertSee('Rp40.000');
    }

    public function test_laporan_filters_by_date_range(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();

        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'order_code' => 'KJ-LAP-001',
            'created_at' => '2026-11-25 10:00:00',
        ]);
        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'order_code' => 'KJ-LAP-002',
            'created_at' => '2026-11-26 10:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.index', [
                'start_date' => '2026-11-26',
                'end_date' => '2026-11-26',
            ]));

        $response->assertOk()
            ->assertSee('KJ-LAP-002')
            ->assertDontSee('KJ-LAP-001');
    }

    public function test_laporan_export_returns_excel_file(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();

        Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'order_code' => 'KJ-EXPORT-01',
            'total_fare' => 20000,
            'created_at' => '2026-11-25 10:00:00',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.laporan.export'));

        $response->assertStatus(200)
            ->assertHeader('Content-Disposition');
    }

    public function test_laporan_export_requires_admin(): void
    {
        $customer = User::factory()->customer()->approved()->create();

        $this->actingAs($customer)
            ->get(route('admin.laporan.export'))
            ->assertForbidden();
    }
}
