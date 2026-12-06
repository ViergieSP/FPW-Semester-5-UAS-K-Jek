@php
    $statusMeta = [
        'open' => ['yellow', 'Menunggu Driver (OPEN)'],
        'taken' => ['indigo', 'Diambil Driver'],
        'on_the_way' => ['indigo', 'Dalam Perjalanan'],
        'completed' => ['green', 'Selesai'],
        'cancelled' => ['red', 'Dibatalkan'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-col gap-1">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Dashboard Customer K-JEK
                </h2>
                <p class="text-sm text-gray-500">
                    Selamat datang, {{ auth()->user()->name }}. Pantau pesanan aktif atau pesan tebengan baru.
                </p>
            </div>
            <a href="{{ route('customer.orders.create') }}"
                class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                + Pesan Tebengan
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <x-flash-messages />

            <section aria-label="Ringkasan perjalanan" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-sm font-medium text-gray-500">Pesanan Aktif</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-600">
                        {{ number_format($activeOrdersCount, 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-gray-500">Berstatus open, diambil, atau dalam perjalanan</p>
                </div>

                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-sm font-medium text-gray-500">Perjalanan Selesai</p>
                    <p class="mt-2 text-3xl font-bold text-emerald-700">
                        {{ number_format($completedCount, 0, ',', '.') }}</p>
                    <p class="mt-1 text-xs text-gray-500">Total pengantaran yang berhasil diselesaikan</p>
                </div>

                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-sm font-medium text-gray-500">Total Pesanan</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">{{ number_format($totalOrdersCount, 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">Semua pesanan yang pernah dibuat</p>
                </div>
            </section>

            <section aria-label="Pesanan aktif saat ini" class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900">Pesanan Aktif Saat Ini</h3>
                        @if ($activeOrdersCount > 1)
                            <p class="text-xs text-gray-500">
                                Anda memiliki {{ $activeOrdersCount }} pesanan aktif.
                                <a href="{{ route('customer.orders.index', ['status' => 'active']) }}"
                                    class="font-medium text-indigo-600 hover:text-indigo-800">Lihat semua</a>
                            </p>
                        @endif
                    </div>

                    @if ($activeOrder)
                        @php
                            [$activeBadgeColor, $activeBadgeLabel] = $statusMeta[$activeOrder->status];
                        @endphp
                        <x-status-badge :color="$activeBadgeColor">{{ $activeBadgeLabel }}</x-status-badge>
                    @endif
                </div>

                @if ($activeOrder)
                    <div class="mt-5 flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                        <div class="flex-1 space-y-4">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="text-lg font-bold text-gray-900">{{ $activeOrder->order_code }}</span>
                                <span class="text-xs text-gray-500">
                                    Dibuka pada {{ $activeOrder->created_at->format('d M Y, H:i') }}
                                </span>
                            </div>

                            <div class="grid gap-4 text-sm sm:grid-cols-2">
                                <div>
                                    <p class="font-medium text-gray-500">Titik Jemput</p>
                                    <p class="text-gray-900">{{ $activeOrder->pickup_address }}</p>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-500">Titik Tujuan</p>
                                    <p class="text-gray-900">{{ $activeOrder->destination_address }}</p>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-500">Waktu Penjemputan</p>
                                    <p class="text-gray-900">
                                        {{ $activeOrder->pickup_time?->format('d M Y, H:i') ?? 'Segera' }}</p>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-500">Jarak &amp; Estimasi Tarif</p>
                                    <p class="font-semibold text-gray-900">
                                        {{ number_format((float) $activeOrder->distance_km, 2, ',', '.') }} km &bull;
                                        Rp{{ number_format((float) $activeOrder->total_fare, 0, ',', '.') }}
                                    </p>
                                </div>
                            </div>

                            @if ($activeOrder->driver)
                                @php
                                    $vehicleName = $activeOrder->driver_vehicle_name ?? $activeOrder->driver->vehicle_name;
                                    $licensePlate = $activeOrder->driver_license_plate ?? $activeOrder->driver->license_plate;
                                @endphp
                                <div class="rounded-lg border border-indigo-100 bg-indigo-50/70 p-4 text-sm">
                                    <p class="font-semibold text-indigo-950">
                                        Diambil oleh: {{ $activeOrder->driver->name }}
                                    </p>
                                    @if (filled($vehicleName) && filled($licensePlate))
                                        <p class="mt-1 text-indigo-900">
                                            Kendaraan: {{ $vehicleName }} ({{ $licensePlate }})
                                        </p>
                                    @endif
                                    @if ($activeOrder->taken_at)
                                        <p class="mt-1 text-xs text-indigo-700">
                                            Diambil pada {{ $activeOrder->taken_at->format('d M Y, H:i') }}
                                        </p>
                                    @endif
                                </div>
                            @else
                                <div class="rounded-lg border border-yellow-200 bg-yellow-50 p-4 text-sm text-yellow-900">
                                    Pesanan berstatus <strong>OPEN</strong> dan sedang menunggu driver di Board Pesanan.
                                </div>
                            @endif
                        </div>

                        <div class="flex shrink-0 flex-col gap-3 sm:w-52">
                            <a href="{{ route('customer.orders.show', $activeOrder) }}"
                                class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                                Lihat Detail Status
                            </a>

                            @if ($activeOrder->driver_wa_link)
                                <a href="{{ $activeOrder->driver_wa_link }}" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex items-center justify-center rounded-md bg-green-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-700">
                                    Hubungi Driver via WA
                                </a>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="py-8 text-center">
                        <h4 class="text-base font-semibold text-gray-900">Belum ada pesanan aktif saat ini</h4>
                        <p class="mt-1 text-sm text-gray-600">Butuh tebengan di sekitar kampus UNSIKA? Buat pesanan
                            sekarang.</p>
                        <a href="{{ route('customer.orders.create') }}"
                            class="mt-4 inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Pesan Tebengan Sekarang
                        </a>
                    </div>
                @endif
            </section>

            <section aria-label="Riwayat pesanan singkat" class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-6 py-4">
                    <h3 class="text-base font-semibold text-gray-900">Riwayat Pesanan Singkat</h3>
                    <a href="{{ route('customer.orders.index') }}"
                        class="text-sm font-medium text-indigo-600 hover:text-indigo-800">
                        Lihat semua &rarr;
                    </a>
                </div>

                <ul class="divide-y divide-gray-100">
                    @forelse ($recentOrders as $order)
                        @php
                            [$orderBadgeColor, $orderBadgeLabel] = $statusMeta[$order->status];
                        @endphp
                        <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 text-sm">
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-gray-900">{{ $order->order_code }}</span>
                                    <x-status-badge :color="$orderBadgeColor">{{ $orderBadgeLabel }}</x-status-badge>
                                </div>
                                <p class="mt-1 text-gray-700">
                                    {{ $order->pickup_address }} &rarr; {{ $order->destination_address }}
                                </p>
                                <p class="mt-0.5 text-xs text-gray-500">
                                    @if ($order->status === 'completed' && $order->completed_at)
                                        Selesai {{ $order->completed_at->format('d M Y, H:i') }}
                                    @else
                                        {{ $order->created_at->format('d M Y, H:i') }}
                                    @endif
                                    @if ($order->driver)
                                        &middot; Driver: {{ $order->driver->name }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex items-center gap-4">
                                <span class="font-semibold text-gray-900">
                                    Rp{{ number_format((float) $order->total_fare, 0, ',', '.') }}
                                </span>
                                <a href="{{ route('customer.orders.show', $order) }}"
                                    class="font-medium text-indigo-600 hover:text-indigo-800">
                                    Detail
                                </a>
                            </div>
                        </li>
                    @empty
                        <li class="px-6 py-8 text-center text-sm text-gray-500">
                            Belum ada riwayat pesanan yang selesai atau dibatalkan.
                        </li>
                    @endforelse
                </ul>
            </section>
        </div>
    </div>
</x-app-layout>