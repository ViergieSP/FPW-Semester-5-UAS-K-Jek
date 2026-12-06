<?php

namespace Tests\Feature\Customer;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderStatusTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_customer_sees_open_status_and_opened_timestamp(): void
    {
        $this->travelTo('2026-11-24 09:15:00');

        $customer = User::factory()->customer()->approved()->create();
        $order = Order::factory()->for($customer, 'customer')->create([
            'order_code' => 'KJ-OPEN-101',
            'status' => 'open',
        ]);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('KJ-OPEN-101')
            ->assertSee('Menunggu Driver (OPEN)')
            ->assertSee('Dibuka pada 24 Nov 2026, 09:15');
    }

    public function test_customer_sees_driver_details_when_order_is_taken(): void
    {
        $this->travelTo('2026-11-24 09:20:00');

        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create([
            'name' => 'Budi Driver',
            'npm' => '2410631170099',
            'vehicle_name' => 'Honda Vario 125',
            'license_plate' => 'T 1234 AB',
        ]);
        $order = Order::factory()->for($customer, 'customer')->taken($driver)->create([
            'order_code' => 'KJ-TAKEN-102',
        ]);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('Diambil Driver')
            ->assertSee('Budi Driver')
            ->assertSee('Honda Vario 125')
            ->assertSee('T 1234 AB')
            ->assertSee('Diambil pada 24 Nov 2026, 09:20');
    }

    public function test_customer_sees_completed_timestamp_when_order_is_finished(): void
    {
        $this->travelTo('2026-11-24 10:05:00');

        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create(['name' => 'Sandi Driver']);
        $order = Order::factory()->for($customer, 'customer')->create([
            'order_code' => 'KJ-DONE-103',
            'driver_id' => $driver->id,
            'status' => 'completed',
            'taken_at' => now()->subMinutes(15),
            'completed_at' => now(),
        ]);

        $this->actingAs($customer)
            ->get(route('customer.orders.show', $order))
            ->assertOk()
            ->assertSee('Selesai')
            ->assertSee('Sandi Driver')
            ->assertSeeInOrder(['Selesai pada', '24 Nov 2026, 10:05']);
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = User::factory()->customer()->approved()->create();
        $otherCustomer = User::factory()->customer()->approved()->create();
        $order = Order::factory()->for($owner, 'customer')->create();

        $this->actingAs($otherCustomer)
            ->get(route('customer.orders.show', $order))
            ->assertForbidden();
    }

    public function test_customer_can_cancel_their_open_order(): void
    {
        $customer = User::factory()->customer()->approved()->create();
        $order = Order::factory()->for($customer, 'customer')->create(['status' => 'open']);

        $this->actingAs($customer)
            ->patch(route('customer.orders.cancel', $order), [
                'cancellation_reason' => 'Jadwal kuliah dibatalkan.',
            ])
            ->assertRedirect(route('customer.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'status' => 'cancelled',
            'cancellation_reason' => 'Jadwal kuliah dibatalkan.',
        ]);
    }

    public function test_customer_cannot_cancel_an_order_already_taken_by_driver(): void
    {
        $customer = User::factory()->customer()->approved()->create();
        $order = Order::factory()->for($customer, 'customer')->taken()->create();

        $this->actingAs($customer)
            ->patch(route('customer.orders.cancel', $order))
            ->assertForbidden();

        $this->assertSame('taken', $order->refresh()->status);
    }

    public function test_customer_can_filter_order_history_on_index(): void
    {
        $customer = User::factory()->customer()->approved()->create();
        Order::factory()->for($customer, 'customer')->create(['order_code' => 'KJ-HIST-OPEN', 'status' => 'open']);
        Order::factory()->for($customer, 'customer')->completed()->create(['order_code' => 'KJ-HIST-DONE']);

        $this->actingAs($customer)
            ->get(route('customer.orders.index', ['status' => 'completed']))
            ->assertOk()
            ->assertSee('KJ-HIST-DONE')
            ->assertDontSee('KJ-HIST-OPEN');
    }
}
