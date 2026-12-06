<?php

namespace Tests\Feature\Customer;

use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderReviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_customer_can_access_review_form_for_completed_order(): void
    {
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create(['name' => 'Sandi Driver']);
        $order = Order::factory()->for($customer, 'customer')->create([
            'order_code' => 'KJ-REVIEW-101',
            'driver_id' => $driver->id,
            'status' => 'completed',
            'taken_at' => now()->subMinutes(15),
            'completed_at' => now(),
        ]);

        $this->actingAs($customer)
            ->get(route('customer.orders.review.create', $order))
            ->assertOk()
            ->assertSee('Beri Rating & Ulasan Driver')
            ->assertSee('Sandi Driver');
    }

    public function test_customer_cannot_access_review_form_for_non_completed_order(): void
    {
        $customer = User::factory()->customer()->approved()->create();
        $order = Order::factory()->for($customer, 'customer')->create(['status' => 'open']);

        $this->actingAs($customer)
            ->get(route('customer.orders.review.create', $order))
            ->assertForbidden();
    }

    public function test_customer_cannot_review_another_customers_order(): void
    {
        $owner = User::factory()->customer()->approved()->create();
        $otherCustomer = User::factory()->customer()->approved()->create();
        $order = Order::factory()->for($owner, 'customer')->create(['status' => 'completed']);

        $this->actingAs($otherCustomer)
            ->get(route('customer.orders.review.create', $order))
            ->assertForbidden();
    }

    public function test_customer_can_submit_review_for_completed_order(): void
    {
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create(['name' => 'Sandi Driver']);
        $order = Order::factory()->for($customer, 'customer')->create([
            'order_code' => 'KJ-REVIEW-102',
            'driver_id' => $driver->id,
            'status' => 'completed',
            'taken_at' => now()->subMinutes(15),
            'completed_at' => now(),
        ]);

        $this->actingAs($customer)
            ->post(route('customer.orders.review.store', $order), [
                'rating' => 5,
                'comment' => 'Driver sangat ramah dan tepat waktu.',
            ])
            ->assertRedirect(route('customer.orders.show', $order))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('reviews', [
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'driver_id' => $driver->id,
            'rating' => 5,
            'comment' => 'Driver sangat ramah dan tepat waktu.',
        ]);
    }

    public function test_review_requires_valid_rating(): void
    {
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();
        $order = Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'taken_at' => now()->subMinutes(15),
            'completed_at' => now(),
        ]);

        $this->actingAs($customer)
            ->post(route('customer.orders.review.store', $order), [
                'rating' => 0,
                'comment' => 'Ulasan uji coba.',
            ])
            ->assertSessionHas('errors');
    }

    public function test_review_rating_must_be_between_1_and_5(): void
    {
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();
        $order = Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'taken_at' => now()->subMinutes(15),
            'completed_at' => now(),
        ]);

        $this->actingAs($customer)
            ->post(route('customer.orders.review.store', $order), [
                'rating' => 6,
                'comment' => 'Ulasan uji coba.',
            ])
            ->assertSessionHas('errors');
    }

    public function test_customer_cannot_submit_duplicate_review(): void
    {
        $customer = User::factory()->customer()->approved()->create();
        $driver = User::factory()->driver()->approved()->create();
        $order = Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
            'taken_at' => now()->subMinutes(15),
            'completed_at' => now(),
        ]);

        Review::factory()->create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'driver_id' => $driver->id,
            'rating' => 4,
            'comment' => 'Ulasan sebelumnya.',
        ]);

        $this->actingAs($customer)
            ->get(route('customer.orders.review.create', $order))
            ->assertForbidden();
    }

    public function test_driver_sees_average_rating_on_dashboard(): void
    {
        $driver = User::factory()->driver()->approved()->create();
        $customer = User::factory()->customer()->approved()->create();
        $order1 = Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
        ]);
        $order2 = Order::factory()->for($customer, 'customer')->create([
            'driver_id' => $driver->id,
            'status' => 'completed',
        ]);

        Review::factory()->create([
            'order_id' => $order1->id,
            'customer_id' => $customer->id,
            'driver_id' => $driver->id,
            'rating' => 5,
            'comment' => 'Bagus.',
        ]);
        Review::factory()->create([
            'order_id' => $order2->id,
            'customer_id' => $customer->id,
            'driver_id' => $driver->id,
            'rating' => 3,
            'comment' => 'Cukup.',
        ]);

        $response = $this->actingAs($driver)
            ->get(route('driver.dashboard'));

        $response->assertOk()
            ->assertSee('4')
            ->assertSee('Berdasarkan 2 ulasan');
    }
}
