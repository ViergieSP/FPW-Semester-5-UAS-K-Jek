<?php

namespace App\Services;

use App\Models\FareSetting;
use Illuminate\Support\Facades\Http;
use Throwable;

class OrderFareCalculator
{
    public function activeFareSetting(): ?FareSetting
    {
        $fareSetting = FareSetting::query()
            ->where('is_active', true)
            ->first();

        return $fareSetting instanceof FareSetting ? $fareSetting : null;
    }

    /**
     * Hitung jarak mengikuti jaringan jalan OpenStreetMap (OSRM),
     * dengan fallback otomatis ke Haversine bila layanan routing gagal.
     *
     * @return array{distance_km: float, source: 'osrm'|'haversine'}
     */
    public function calculateRoadDistanceKm(
        float $pickupLat,
        float $pickupLng,
        float $destinationLat,
        float $destinationLng,
    ): array {
        $fallbackDistance = $this->calculateDistanceKm(
            $pickupLat,
            $pickupLng,
            $destinationLat,
            $destinationLng,
        );

        try {
            $baseUrl = rtrim((string) config('services.osrm.base_url', 'https://router.project-osrm.org'), '/');
            $url = sprintf(
                '%s/route/v1/driving/%s,%s;%s,%s',
                $baseUrl,
                $pickupLng,
                $pickupLat,
                $destinationLng,
                $destinationLat,
            );

            $response = Http::connectTimeout(3)
                ->timeout(5)
                ->get($url, [
                    'overview' => 'false',
                ]);

            if ($response->successful()) {
                $meters = $response->json('routes.0.distance');

                if (is_numeric($meters) && (float) $meters > 0) {
                    return [
                        'distance_km' => max(0.1, round(((float) $meters) / 1000, 2)),
                        'source' => 'osrm',
                    ];
                }
            }
        } catch (Throwable) {
            // Fallback ke jarak Haversine jika OSRM timeout atau tidak dapat diakses.
        }

        return [
            'distance_km' => $fallbackDistance,
            'source' => 'haversine',
        ];
    }

    public function calculateDistanceKm(
        float $pickupLat,
        float $pickupLng,
        float $destinationLat,
        float $destinationLng,
    ): float {
        $earthRadiusKm = 6371.0;

        $deltaLat = deg2rad($destinationLat - $pickupLat);
        $deltaLng = deg2rad($destinationLng - $pickupLng);

        $a = sin($deltaLat / 2) ** 2
            + cos(deg2rad($pickupLat)) * cos(deg2rad($destinationLat)) * sin($deltaLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return max(0.1, round($earthRadiusKm * $c, 2));
    }

    public function calculateFare(float $distanceKm, FareSetting $fareSetting): float
    {
        return $this->calculateFareAmount(
            distanceKm: $distanceKm,
            baseFare: (float) $fareSetting->base_fare,
            farePerKm: (float) $fareSetting->fare_per_km,
            minDistanceKm: (float) $fareSetting->min_distance_km,
        );
    }

    public function calculateFareAmount(
        float $distanceKm,
        float $baseFare,
        float $farePerKm,
        float $minDistanceKm,
    ): float {
        $normalizedDistance = max(0.0, round($distanceKm, 2));
        $billableDistance = max($normalizedDistance, max(0.0, $minDistanceKm));

        return (float) round($baseFare + ($billableDistance * $farePerKm));
    }
}