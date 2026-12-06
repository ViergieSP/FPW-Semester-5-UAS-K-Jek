<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Review>
 */
class ReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $order = Order::factory()->completed()->create();
        $driver = User::factory()->driver()->create();

        $order->update(['driver_id' => $driver->id]);

        return [
            'order_id' => $order->id,
            'customer_id' => $order->customer_id,
            'driver_id' => $driver->id,
            'rating' => fake()->numberBetween(1, 5),
            'comment' => fake()->sentence(),
        ];
    }
}
