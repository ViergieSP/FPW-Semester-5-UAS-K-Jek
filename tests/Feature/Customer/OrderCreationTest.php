<?php

namespace Tests\Feature\Customer;

use App\Models\FareSetting;
use App\Models\Location;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrderCreationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_guest_cannot_access_order_creation_page(): void
    {
        $this->get(route('customer.orders.create'))
            ->assertRedirect(route('login'));
    }

    public function test_only_verified_customers_can_create_orders(): void
    {
        $driver = User::factory()->driver()->approved()->create();
        $pendingCustomer = User::factory()->customer()->pending()->create();

        $this->actingAs($driver)
            ->get(route('customer.orders.create'))
            ->assertForbidden();

        $this->actingAs($pendingCustomer)
            ->get(route('customer.orders.create'))
            ->assertRedirect(route('verification.notice.student'));
    }

    public function test_create_order_screen_shows_zones_and_active_fare(): void
    {
        $customer = User::factory()->customer()->approved()->create();
        Location::factory()->create(['name' => 'Gerbang Utama UNSIKA', 'category' => 'Gerbang']);
        FareSetting::factory()->active()->create(['setting_name' => 'Tarif Standar UNSIKA']);

        $this->actingAs($customer)
            ->get(route('customer.orders.create'))
            ->assertOk()
            ->assertSee('Gerbang Utama UNSIKA')
            ->assertSee('Tarif Standar UNSIKA');
    }

    public function test_customer_can_create_order_from_selected_zones_using_road_distance(): void
    {
        $this->travelTo('2026-11-24 09:00:00');
        Http::fake([
            'router.project-osrm.org/*' => Http::response([
                'code' => 'Ok',
                'routes' => [
                    ['distance' => 2450], // 2.45 km jalan raya
                ],
            ]),
        ]);

        $customer = User::factory()->customer()->approved()->create();
        $pickup = Location::factory()->create([
            'name' => 'Kampus 1 UNSIKA',
            'latitude' => -6.30000000,
            'longitude' => 107.30000000,
        ]);
        $destination = Location::factory()->create([
            'name' => 'Galuh Mas',
            'latitude' => -6.31000000,
            'longitude' => 107.31000000,
        ]);
        FareSetting::factory()->active()->create([
            'base_fare' => 5000,
            'fare_per_km' => 3500,
            'min_distance_km' => 1.0,
        ]);

        // 5000 + (2.45 * 3500) = 13575
        $response = $this->actingAs($customer)->post(route('customer.orders.store'), [
            'pickup_location_id' => $pickup->id,
            'destination_location_id' => $destination->id,
            'pickup_address' => 'Kampus 1 UNSIKA (Depan Rektorat)',
            'destination_address' => 'Galuh Mas Mall',
            'pickup_time' => '2026-11-24T09:30',
            'notes' => 'Bawa helm cadangan ya.',
            'distance_km' => 0.1,
        ]);

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('customer.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertSame(2.45, (float) $order->distance_km);
        $this->assertSame(13575.0, (float) $order->total_fare);
    }

    public function test_customer_can_create_order_from_map_coordinates_without_manual_distance(): void
    {
        $this->travelTo('2026-11-24 10:00:00');
        Http::fake([
            'router.project-osrm.org/*' => Http::response([
                'code' => 'Ok',
                'routes' => [
                    ['distance' => 1980], // 1.98 km rute jalan dari pin peta
                ],
            ]),
        ]);

        $customer = User::factory()->customer()->approved()->create();
        FareSetting::factory()->active()->create([
            'base_fare' => 5000,
            'fare_per_km' => 3500,
            'min_distance_km' => 1.0,
        ]);

        // 5000 + (1.98 * 3500) = 11930
        $response = $this->actingAs($customer)->post(route('customer.orders.store'), [
            'pickup_address' => 'Titik Peta Gerbang Kampus',
            'pickup_latitude' => -6.30000000,
            'pickup_longitude' => 107.30000000,
            'destination_address' => 'Titik Peta Galuh Mas',
            'destination_latitude' => -6.31000000,
            'destination_longitude' => 107.31000000,
            'pickup_time' => '2026-11-24T10:15',
        ]);

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('customer.orders.show', $order));
        $this->assertSame(1.98, (float) $order->distance_km);
        $this->assertSame(11930.0, (float) $order->total_fare);
    }

    public function test_order_creation_falls_back_to_haversine_when_osrm_is_unavailable(): void
    {
        $this->travelTo('2026-11-24 10:00:00');
        Http::fake([
            'router.project-osrm.org/*' => Http::failedConnection(),
        ]);

        $customer = User::factory()->customer()->approved()->create();
        FareSetting::factory()->active()->create([
            'base_fare' => 5000,
            'fare_per_km' => 3500,
            'min_distance_km' => 1.0,
        ]);

        $response = $this->actingAs($customer)->post(route('customer.orders.store'), [
            'pickup_address' => 'Titik Peta Gerbang Kampus',
            'pickup_latitude' => -6.30000000,
            'pickup_longitude' => 107.30000000,
            'destination_address' => 'Titik Peta Galuh Mas',
            'destination_latitude' => -6.31000000,
            'destination_longitude' => 107.31000000,
            'pickup_time' => '2026-11-24T10:15',
        ]);

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('customer.orders.show', $order));
        $this->assertSame(1.57, (float) $order->distance_km);
        $this->assertSame(10495.0, (float) $order->total_fare);
    }

    public function test_customer_can_create_order_with_manual_address_and_distance(): void
    {
        $this->travelTo('2026-11-24 10:00:00');

        $customer = User::factory()->customer()->approved()->create();
        FareSetting::factory()->active()->create([
            'base_fare' => 5000,
            'fare_per_km' => 3500,
            'min_distance_km' => 1.0,
        ]);

        $response = $this->actingAs($customer)->post(route('customer.orders.store'), [
            'pickup_address' => 'Kos Melati Telukjambe',
            'destination_address' => 'Stasiun Karawang',
            'distance_km' => 2.5,
            'pickup_time' => '2026-11-24T10:15',
            'notes' => 'Tunggu di depan gang.',
        ]);

        $order = Order::query()->firstOrFail();

        $response->assertRedirect(route('customer.orders.show', $order));
        $this->assertSame(13750.0, (float) $order->total_fare);
        $this->assertNull($order->pickup_location_id);
        $this->assertNull($order->destination_location_id);
    }

    public function test_order_creation_fails_when_no_active_fare_setting_exists(): void
    {
        $this->travelTo('2026-11-24 10:00:00');

        $customer = User::factory()->customer()->approved()->create();
        FareSetting::factory()->create(['is_active' => false]);

        $this->actingAs($customer)
            ->from(route('customer.orders.create'))
            ->post(route('customer.orders.store'), [
                'pickup_address' => 'Kampus 1 UNSIKA',
                'destination_address' => 'Galuh Mas',
                'distance_km' => 2.0,
                'pickup_time' => '2026-11-24T10:15',
            ])
            ->assertRedirect(route('customer.orders.create'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_creation_validates_same_zones_and_past_pickup_time(): void
    {
        $this->travelTo('2026-11-24 10:00:00');

        $customer = User::factory()->customer()->approved()->create();
        $zone = Location::factory()->create();
        FareSetting::factory()->active()->create();

        $this->actingAs($customer)
            ->post(route('customer.orders.store'), [
                'pickup_location_id' => $zone->id,
                'destination_location_id' => $zone->id,
                'pickup_time' => '2026-11-24T08:00',
            ])
            ->assertSessionHasErrors([
                'destination_location_id' => 'Zona tujuan harus berbeda dengan zona jemput.',
                'pickup_time' => 'Waktu penjemputan tidak boleh di masa lalu.',
            ]);

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_creation_rejects_distance_over_100km(): void
    {
        $this->travelTo('2026-11-24 10:00:00');
        Http::fake([
            'router.project-osrm.org/*' => Http::response([
                'code' => 'Ok',
                'routes' => [
                    ['distance' => 150000], // 150 km > 100 km batas maksimal
                ],
            ]),
        ]);

        $customer = User::factory()->customer()->approved()->create();
        FareSetting::factory()->active()->create([
            'base_fare' => 5000,
            'fare_per_km' => 3500,
            'min_distance_km' => 1.0,
        ]);

        $response = $this->actingAs($customer)
            ->from(route('customer.orders.create'))
            ->post(route('customer.orders.store'), [
                'pickup_address' => 'Titik Peta A',
                'pickup_latitude' => -6.30000000,
                'pickup_longitude' => 107.30000000,
                'destination_address' => 'Titik Peta B',
                'destination_latitude' => -6.31000000,
                'destination_longitude' => 107.31000000,
                'pickup_time' => '2026-11-24T10:15',
            ]);

        $response->assertRedirect(route('customer.orders.create'))
            ->assertSessionHasErrors('distance_km');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_order_creation_requires_addresses_distance_and_pickup_time(): void
    {
        $customer = User::factory()->customer()->approved()->create();

        $this->actingAs($customer)
            ->post(route('customer.orders.store'), [])
            ->assertSessionHasErrors([
                'pickup_address',
                'destination_address',
                'distance_km',
                'pickup_time',
            ]);
    }
}
