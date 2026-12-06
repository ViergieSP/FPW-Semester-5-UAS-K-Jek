<?php

namespace Tests\Unit\Services;

use App\Services\OrderFareCalculator;
use PHPUnit\Framework\TestCase;

class OrderFareCalculatorTest extends TestCase
{
    public function test_calculates_fare_using_distance_above_minimum(): void
    {
        $calculator = new OrderFareCalculator;

        $fare = $calculator->calculateFareAmount(
            distanceKm: 2.5,
            baseFare: 5000,
            farePerKm: 3500,
            minDistanceKm: 1.0,
        );

        $this->assertSame(13750.0, $fare);
    }

    public function test_applies_minimum_distance_when_trip_is_shorter(): void
    {
        $calculator = new OrderFareCalculator;

        $fare = $calculator->calculateFareAmount(
            distanceKm: 0.4,
            baseFare: 5000,
            farePerKm: 3500,
            minDistanceKm: 1.0,
        );

        $this->assertSame(8500.0, $fare);
    }

    public function test_calculates_haversine_distance_between_two_coordinates(): void
    {
        $calculator = new OrderFareCalculator;

        // Jarak antar titik (-6.30, 107.30) dan (-6.31, 107.31) di Karawang sekitar 1.57 km.
        $distance = $calculator->calculateDistanceKm(-6.3, 107.3, -6.31, 107.31);

        $this->assertSame(1.57, $distance);
    }

    public function test_haversine_distance_has_minimum_floor_when_coordinates_match(): void
    {
        $calculator = new OrderFareCalculator;

        $distance = $calculator->calculateDistanceKm(-6.3, 107.3, -6.3, 107.3);

        $this->assertSame(0.1, $distance);
    }
}
