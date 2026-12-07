<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DriverOrderHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_sees_only_completed_and_cancelled_orders(): void
    {
        $driver = $this->createDriver();
        $customer = $this->createUser('customer');

        $completed = $this->createOrder($customer, 'KJ-DONE-1', status: 'completed', driver: $driver);
        $completed->update(['completed_at' => now()]);
        $cancelled = $this->createOrder($customer, 'KJ-CANCELLED-1', status: 'cancelled', driver: $driver);
        $this->createOrder($customer, 'KJ-OPEN-1', status: 'open');
        $this->createOrder($customer, 'KJ-TAKEN-1', status: 'taken', driver: $driver);
        $otherDriver = $this->createDriver();
        $this->createOrder($customer, 'KJ-OTHER-DRIVER', status: 'completed', driver: $otherDriver);

        $response = $this->actingAs($driver)->get(route('driver.orders.history'));

        $response->assertOk()
            ->assertSee('KJ-DONE-1')
            ->assertSee('KJ-CANCELLED-1')
            ->assertDontSee('KJ-OPEN-1')
            ->assertDontSee('KJ-TAKEN-1')
            ->assertDontSee('KJ-OTHER-DRIVER');
    }

    public function test_driver_filters_history_by_status(): void
    {
        $driver = $this->createDriver();
        $customer = $this->createUser('customer');

        $completed = $this->createOrder($customer, 'KJ-DONE-2', status: 'completed', driver: $driver);
        $completed->update(['completed_at' => now()]);
        $this->createOrder($customer, 'KJ-CANCELLED-2', status: 'cancelled', driver: $driver);

        $response = $this->actingAs($driver)->get(route('driver.orders.history', ['status' => 'completed']));

        $response->assertOk()
            ->assertSee('KJ-DONE-2')
            ->assertDontSee('KJ-CANCELLED-2');
    }

    public function test_driver_history_requires_authentication(): void
    {
        $this->get(route('driver.orders.history'))
            ->assertRedirect(route('login'));
    }

    public function test_only_verified_drivers_can_open_history(): void
    {
        $customer = $this->createUser('customer');
        $pendingDriver = $this->createUser('driver', 'pending');

        $this->actingAs($customer)
            ->get(route('driver.orders.history'))
            ->assertForbidden();

        $this->actingAs($pendingDriver)
            ->get(route('driver.orders.history'))
            ->assertRedirect(route('verification.notice.student'));
    }

    public function test_driver_cannot_see_other_driver_order_history(): void
    {
        $owner = $this->createDriver();
        $otherDriver = $this->createDriver();
        $customer = $this->createUser('customer');
        $order = $this->createOrder($customer, 'KJ-MILIK-ORANG-DRIVER', status: 'completed', driver: $owner);
        $order->update(['completed_at' => now()]);

        $this->actingAs($otherDriver)
            ->get(route('driver.orders.history'))
            ->assertDontSee('KJ-MILIK-ORANG-DRIVER');
    }

    public function test_driver_history_shows_pagination(): void
    {
        $driver = $this->createDriver();
        $customer = $this->createUser('customer');

        foreach (range(1, 11) as $number) {
            $order = $this->createOrder($customer, sprintf('KJ-HISTORY-%02d', $number), status: 'completed', driver: $driver);
            $order->update(['completed_at' => now()]);
        }

        $response = $this->actingAs($driver)->get(route('driver.orders.history'));

        $response->assertOk()
            ->assertViewHas('orders', function ($orders): bool {
                return $orders->perPage() === 10 && $orders->count() === 10;
            })
            ->assertSee('KJ-HISTORY-11');
    }

    private function createDriver(
        string $verificationStatus = 'approved',
        ?string $vehicleName = 'Honda Vario 125',
        ?string $licensePlate = 'T 1234 AB',
    ): User {
        return $this->createUser('driver', $verificationStatus, $vehicleName, $licensePlate);
    }

    private function createUser(
        string $role,
        string $verificationStatus = 'approved',
        ?string $vehicleName = null,
        ?string $licensePlate = null,
    ): User {
        $id = str()->uuid()->toString();

        return User::create([
            'name' => ucfirst($role).' Test',
            'email' => "{$role}-{$id}@example.test",
            'npm' => $id,
            'phone_number' => '081234567890',
            'role' => $role,
            'vehicle_name' => $role === 'driver' ? $vehicleName : null,
            'license_plate' => $role === 'driver' ? $licensePlate : null,
            'verification_status' => $verificationStatus,
            'password' => 'password',
        ]);
    }

    private function createOrder(
        User $customer,
        string $orderCode,
        string $pickupAddress = 'Kampus UNSIKA 1',
        string $destinationAddress = 'Galuh Mas',
        string $status = 'open',
        ?User $driver = null,
        ?string $notes = null,
    ): Order {
        return Order::create([
            'order_code' => $orderCode,
            'customer_id' => $customer->id,
            'driver_id' => $driver?->id,
            'pickup_address' => $pickupAddress,
            'pickup_latitude' => -6.3,
            'pickup_longitude' => 107.3,
            'destination_address' => $destinationAddress,
            'destination_latitude' => -6.31,
            'destination_longitude' => 107.31,
            'distance_km' => 2.5,
            'total_fare' => 10000,
            'notes' => $notes,
            'status' => $status,
            'taken_at' => $driver ? now() : null,
        ]);
    }
}
