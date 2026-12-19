<?php

namespace Database\Seeders;

use App\Models\FareSetting;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Admin
        $admin = User::create([
            'name' => 'Admin K-JEK',
            'email' => 'admin@kjek.id',
            'npm' => '2410631170001',
            'phone_number' => '081234567890',
            'role' => 'admin',
            'verification_status' => 'approved',
            'password' => Hash::make('password123'),
        ]);

        // 2. Akun Driver
        $drivers = collect([
            User::create([
                'name' => 'Budi Driver Mahasiswa',
                'email' => 'driver@kjek.id',
                'npm' => '2410631170099',
                'phone_number' => '089876543210',
                'role' => 'driver',
                'vehicle_name' => 'Honda Vario 125',
                'license_plate' => 'B 1234 CD',
                'verification_status' => 'approved',
                'password' => Hash::make('password123'),
            ]),
            User::create([
                'name' => 'Andi Sopir Sepedamotor',
                'email' => 'andi@kjek.id',
                'npm' => '2410631170098',
                'phone_number' => '081234567891',
                'role' => 'driver',
                'vehicle_name' => 'Yamaha Mio Sporty',
                'license_plate' => 'D 5678 EF',
                'verification_status' => 'approved',
                'password' => Hash::make('password123'),
            ]),
            User::create([
                'name' => 'Coco Pengemuda',
                'email' => 'coco@kjek.id',
                'npm' => '2410631170097',
                'phone_number' => '081234567892',
                'role' => 'driver',
                'vehicle_name' => 'Scoopy Beat',
                'license_plate' => 'F 9012 GH',
                'verification_status' => 'approved',
                'password' => Hash::make('password123'),
            ]),
        ]);

        // 3. Akun Customer
        $customers = collect([
            User::create([
                'name' => 'Siti Customer Mahasiswi',
                'email' => 'customer@kjek.id',
                'npm' => '2410631170088',
                'phone_number' => '085678901234',
                'role' => 'customer',
                'verification_status' => 'approved',
                'password' => Hash::make('password123'),
            ]),
            User::create([
                'name' => 'Raka Mahasiswa',
                'email' => 'raka@kjek.id',
                'npm' => '2410631170087',
                'phone_number' => '085678901235',
                'role' => 'customer',
                'verification_status' => 'approved',
                'password' => Hash::make('password123'),
            ]),
            User::create([
                'name' => 'Dewi Mahasiswi',
                'email' => 'dewi@kjek.id',
                'npm' => '2410631170086',
                'phone_number' => '085678901236',
                'role' => 'customer',
                'verification_status' => 'approved',
                'password' => Hash::make('password123'),
            ]),
            User::create([
                'name' => 'Eka Mahasiswa',
                'email' => 'eka@kjek.id',
                'npm' => '2410631170085',
                'phone_number' => '085678901237',
                'role' => 'customer',
                'verification_status' => 'approved',
                'password' => Hash::make('password123'),
            ]),
        ]);

        // 4. Default Setting Tarif Master
        FareSetting::create([
            'setting_name' => 'Tarif Dasar Kampus Unsika',
            'base_fare' => 5000,
            'fare_per_km' => 3500,
            'min_distance_km' => 1.0,
            'is_active' => true,
        ]);

        // 5. Dummy Orders (minimal 30 transaksi)
        $this->createDummyOrders($drivers, $customers);
    }

    private function createDummyOrders($drivers, $customers): void
    {
        $statuses = ['open', 'taken', 'on_the_way', 'completed', 'completed', 'completed', 'cancelled'];
        $routes = [
            ['Kampus UNSIKA 1', 'Galuh Mas', 2.5, 13750],
            ['Gerbang Kampus', 'Perumnas Telukjambe', 3.2, 16200],
            ['Halte Unswagati', 'Kos Cikijing', 1.8, 11300],
            ['Fakultas Teknik', 'Kampus UNSIKA 2', 4.1, 19350],
            ['Kampus UNSIKA 1', 'Indihome Kost', 2.9, 15150],
            ['Gerbang Kampus', 'Perumda Cijeruk', 5.5, 24250],
            ['Halte Unswagati', 'Kos Cicadas', 2.1, 12350],
            ['Fakultas Teknik', 'Galuh Mas', 3.8, 18300],
            ['Kampus UNSIKA 2', 'Kos Cikijing', 1.5, 10250],
            ['Gerbang Kampus', 'Perumnas Telukjambe', 4.7, 21450],
        ];

        $baseDate = Carbon::parse('2026-11-20');
        $activeDriverIds = [];

        for ($i = 1; $i <= 36; $i++) {
            $customer = $customers->random();
            $status = $statuses[array_rand($statuses)];
            $route = $routes[array_rand($routes)];
            [$pickup, $destination, $distance, $baseFare] = $route;

            $createdAt = $baseDate->copy()->addDays(rand(0, 10))->addHours(rand(8, 20))->addMinutes(rand(0, 59));
            $orderCode = 'KJ-'.Str::upper(Str::random(6));

            $isActiveStatus = in_array($status, ['taken', 'on_the_way'], true);

            // Pastikan satu driver hanya memiliki satu order aktif (taken/on_the_way)
            // untuk tidak melanggar partial unique index orders_driver_id_active_unique.
            if ($isActiveStatus) {
                $availableDrivers = $drivers->whereNotIn('id', $activeDriverIds);
                if ($availableDrivers->isEmpty()) {
                    $status = 'completed';
                    $isActiveStatus = false;
                } else {
                    $driver = $availableDrivers->random();
                    $activeDriverIds[] = $driver->id;
                }
            } else {
                $driver = $drivers->random();
            }

            $orderData = [
                'order_code' => $orderCode,
                'customer_id' => $customer->id,
                'driver_id' => $status === 'open' ? null : $driver->id,
                'driver_vehicle_name' => $status === 'open' ? null : $driver->vehicle_name,
                'driver_license_plate' => $status === 'open' ? null : $driver->license_plate,
                'pickup_address' => $pickup,
                'pickup_latitude' => -6.3 + rand(-50, 50) / 10000,
                'pickup_longitude' => 107.3 + rand(-50, 50) / 10000,
                'destination_address' => $destination,
                'destination_latitude' => -6.31 + rand(-50, 50) / 10000,
                'destination_longitude' => 107.31 + rand(-50, 50) / 10000,
                'distance_km' => $distance,
                'total_fare' => $baseFare + rand(-1000, 2000),
                'pickup_time' => $createdAt->copy()->addHours(rand(1, 24)),
                'notes' => rand(0, 1) ? 'Tolong tepat waktu.' : null,
                'status' => $status,
                'created_at' => $createdAt,
                'updated_at' => $createdAt->copy()->addMinutes(rand(30, 180)),
            ];

            if ($isActiveStatus || $status === 'completed') {
                $orderData['taken_at'] = $createdAt->copy()->addMinutes(rand(5, 60));
            }

            if ($status === 'completed') {
                $orderData['completed_at'] = $orderData['taken_at']->copy()->addMinutes(rand(15, 90));
            }

            if ($status === 'cancelled') {
                $orderData['cancellation_reason'] = 'Jadwal kuliah bentrok.';
                $orderData['updated_at'] = $createdAt->copy()->addMinutes(rand(10, 120));
            }

            $order = Order::create($orderData);

            if ($status === 'completed' && rand(0, 1)) {
                Review::create([
                    'order_id' => $order->id,
                    'customer_id' => $customer->id,
                    'driver_id' => $driver->id,
                    'rating' => rand(3, 5),
                    'comment' => rand(0, 1) ? 'Driver ramah dan tepat waktu.' : 'Kendaraan nyaman, perjalanan aman.',
                    'created_at' => $orderData['completed_at']->copy()->addMinutes(rand(5, 30)),
                    'updated_at' => $orderData['completed_at']->copy()->addMinutes(rand(5, 30)),
                ]);
            }
        }
    }
}
