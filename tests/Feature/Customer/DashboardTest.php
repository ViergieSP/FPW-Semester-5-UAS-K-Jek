<?php

namespace Tests\Feature\Customer;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_dashboard_shows_active_order_quick_cta_and_short_history(): void
    {
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create([
            'name' => 'Rudi Driver',
            'vehicle_name' => 'Yamaha NMAX',
            'license_plate' => 'T 4321 XY',
        ]);

        $activeOrder = Order::factory()->for($customer, 'customer')->taken($driver)->create([
            'order_code' => 'KJ-DASH-ACTIVE',
        ]);
        $completedOrder = Order::factory()->for($customer, 'customer')->completed()->create([
            'order_code' => 'KJ-DASH-DONE',
            'completed_at' => now()->subHour(),
        ]);

        // Pesanan milik customer lain tidak boleh ikut tampil.
        Order::factory()->create(['order_code' => 'KJ-OTHER-USER']);

        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertViewHas('activeOrder', fn (Order $order): bool => $order->is($activeOrder))
            ->assertViewHas('recentOrders', fn ($orders): bool => $orders->contains($completedOrder))
            ->assertSee(route('customer.orders.create'))
            ->assertSee('KJ-DASH-ACTIVE')
            ->assertSee('Rudi Driver')
            ->assertSee('KJ-DASH-DONE')
            ->assertDontSee('KJ-OTHER-USER');
    }

    public function test_dashboard_shows_empty_state_when_no_active_order_exists(): void
    {
        $customer = User::factory()->customer()->approved()->create();

        $this->actingAs($customer)
            ->get(route('customer.dashboard'))
            ->assertOk()
            ->assertViewHas('activeOrder', null)
            ->assertSee('Belum ada pesanan aktif saat ini')
            ->assertSee(route('customer.orders.create'));
    }

    public function test_generic_dashboard_route_redirects_customers_to_customer_dashboard(): void
    {
        $customer = User::factory()->customer()->approved()->create();

        $this->actingAs($customer)
            ->get(route('dashboard'))
            ->assertRedirect(route('customer.dashboard'));
    }
}
