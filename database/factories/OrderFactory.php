<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_code' => 'KJ-'.Str::upper(Str::random(8)),
            'customer_id' => User::factory(),
            'driver_id' => null,
            'pickup_address' => 'Kampus UNSIKA 1',
            'pickup_latitude' => -6.3,
            'pickup_longitude' => 107.3,
            'destination_address' => 'Galuh Mas',
            'destination_latitude' => -6.31,
            'destination_longitude' => 107.31,
            'distance_km' => 2.5,
            'total_fare' => 13750,
            'pickup_time' => now()->addMinutes(15),
            'status' => 'open',
        ];
    }

    public function taken(?User $driver = null): static
    {
        return $this->state(function (array $attributes) use ($driver): array {
            $assignedDriver = $driver ?? User::factory()->driver()->create([
                'vehicle_name' => 'Honda Vario 125',
                'license_plate' => 'T 1234 AB',
            ]);

            return [
                'driver_id' => $assignedDriver->id,
                'driver_vehicle_name' => $assignedDriver->vehicle_name ?? 'Honda Vario 125',
                'driver_license_plate' => $assignedDriver->license_plate ?? 'T 1234 AB',
                'status' => 'taken',
                'taken_at' => now(),
            ];
        });
    }

    public function onTheWay(?User $driver = null): static
    {
        return $this->taken($driver)->state(fn (array $attributes): array => [
            'status' => 'on_the_way',
        ]);
    }

    public function completed(): static
    {
        return $this->state(fn (array $attributes): array => [
            'driver_id' => User::factory()->driver(),
            'status' => 'completed',
            'taken_at' => now(),
            'completed_at' => now(),
        ]);
    }

    public function cancelled(string $reason = 'Dibatalkan oleh pemesan.'): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => 'cancelled',
            'cancellation_reason' => $reason,
        ]);
    }
}
