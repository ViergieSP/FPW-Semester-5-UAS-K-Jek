<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_driver_cannot_delete_account_while_having_active_orders(): void
    {
        $driver = User::factory()->driver()->approved()->create([
            'vehicle_name' => 'Honda Vario 125',
            'license_plate' => 'T 1234 AB',
            'password' => 'password',
        ]);

        $customer = User::factory()->customer()->approved()->create();

        // Satu order aktif (taken) cukup untuk mencegah penghapusan akun driver.
        Order::factory()->for($customer, 'customer')->create([
            'order_code' => 'KJ-ACTIVE-TAKEN',
            'driver_id' => $driver->id,
            'status' => 'taken',
            'taken_at' => now(),
        ]);

        $response = $this
            ->actingAs($driver)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response->assertSessionHasErrorsIn('userDeletion');
        $response->assertRedirect('/profile');
        $this->assertNotNull($driver->fresh());
    }

    public function test_customer_cannot_delete_account_while_having_active_orders(): void
    {
        $customer = User::factory()->customer()->approved()->create([
            'password' => 'password',
        ]);

        $driver = User::factory()->driver()->approved()->create([
            'vehicle_name' => 'Honda Vario 125',
            'license_plate' => 'T 1234 AB',
        ]);

        // Satu order aktif (on_the_way) milik customer mencegah penghapusan akun customer.
        Order::factory()->for($customer, 'customer')->create([
            'order_code' => 'KJ-CUST-ACTIVE-OTW',
            'driver_id' => $driver->id,
            'status' => 'on_the_way',
            'taken_at' => now(),
        ]);

        $response = $this
            ->actingAs($customer)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response->assertSessionHasErrorsIn('userDeletion');
        $response->assertRedirect('/profile');
        $this->assertNotNull($customer->fresh());
    }

    public function test_customer_can_delete_account_when_no_active_orders(): void
    {
        $customer = User::factory()->customer()->approved()->create([
            'password' => 'password',
        ]);

        // Only completed and cancelled orders - these should not block deletion.
        $driver = User::factory()->driver()->approved()->create([
            'vehicle_name' => 'Honda Vario 125',
            'license_plate' => 'T 1234 AB',
        ]);

        Order::factory()->for($customer, 'customer')->create([
            'order_code' => 'KJ-COMPLETED',
            'driver_id' => $driver->id,
            'status' => 'completed',
            'taken_at' => now(),
            'completed_at' => now(),
        ]);

        Order::factory()->for($customer, 'customer')->create([
            'order_code' => 'KJ-CANCELLED',
            'driver_id' => null,
            'status' => 'cancelled',
        ]);

        $response = $this
            ->actingAs($customer)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect('/');
        $this->assertGuest();
        $this->assertNull($customer->fresh());
    }

    public function test_customer_cannot_access_review_form_when_driver_account_deleted(): void
    {
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();

        $order = Order::factory()->for($customer, 'customer')->create([
            'order_code' => 'KJ-DRIVER-DELETED',
            'driver_id' => $driver->id,
            'status' => 'completed',
            'taken_at' => now()->subMinutes(15),
            'completed_at' => now(),
        ]);

        // Hapus akun driver sehingga driver_id menjadi null via onDelete('set null').
        $driver->delete();

        $order->refresh();

        $this->assertNull($order->driver_id);

        $this->actingAs($customer)
            ->get(route('customer.orders.review.create', $order))
            ->assertForbidden();
    }

    public function test_customer_cannot_submit_review_when_driver_account_deleted(): void
    {
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();

        $order = Order::factory()->for($customer, 'customer')->create([
            'order_code' => 'KJ-DRIVER-DELETED-2',
            'driver_id' => $driver->id,
            'status' => 'completed',
            'taken_at' => now()->subMinutes(15),
            'completed_at' => now(),
        ]);

        $driver->delete();

        $order->refresh();

        $this->assertNull($order->driver_id);

        $response = $this
            ->actingAs($customer)
            ->post(route('customer.orders.review.store', $order), [
                'rating' => 5,
                'comment' => 'Ulasan uji coba.',
            ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('reviews', [
            'order_id' => $order->id,
        ]);
    }
}
