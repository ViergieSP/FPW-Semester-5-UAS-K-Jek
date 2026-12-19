@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush

<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard Driver K-JEK
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 sm:px-6 lg:px-8">
            <x-flash-messages />

            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-gray-900">
                Selamat datang, {{ auth()->user()->name }}! Anda login sebagai
                <strong>{{ strtoupper(auth()->user()->role) }}</strong>.
            </div>

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="rounded-lg bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Pesanan Selesai Hari Ini</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">{{ $completedToday }}</p>
                </div>
                <div class="rounded-lg bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Estimasi Pendapatan Hari Ini</p>
                    <p class="mt-2 text-3xl font-bold text-emerald-700">
                        Rp{{ number_format((float) $earningsToday, 0, ',', '.') }}
                    </p>
                </div>
                <div class="rounded-lg bg-white p-6 shadow-sm">
                    <p class="text-sm font-medium text-gray-500">Rating Rata-Rata Driver</p>
                    <div class="mt-2 flex items-baseline gap-1">
                        @php
                            $roundedRating = (int) round((float) ($averageRating ?? 0));
                        @endphp
                        <span class="text-xl font-bold text-amber-500">
                            {{ str_repeat('★', $roundedRating) . str_repeat('☆', 5 - $roundedRating) }}
                        </span>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">
                        Berdasarkan {{ $totalReviews }} ulasan
                    </p>
                </div>
            </div>

            @if ($activeOrder)
                <!-- Kartu Informasi Pesanan Aktif -->
                <section class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="flex-1">
                            <div class="flex flex-wrap items-center gap-3">
                                <h3 class="text-lg font-semibold text-gray-900">{{ $activeOrder->order_code }}</h3>
                                <span
                                    class="rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wide
                                            {{ $activeOrder->status === 'taken' ? 'bg-amber-100 text-amber-800' : 'bg-blue-100 text-blue-800' }}">
                                    {{ $activeOrder->status === 'taken' ? 'Diambil (Menuju Jemput)' : 'Dalam Perjalanan (OTW)' }}
                                </span>
                            </div>

                            <div class="mt-4 grid gap-4 text-sm sm:grid-cols-2">
                                <div>
                                    <p class="font-medium text-gray-500">Pemesan</p>
                                    <p class="font-semibold text-gray-900">{{ $activeOrder->customer->name }}</p>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-500">Tarif &amp; Jarak</p>
                                    <p class="font-semibold text-gray-900">
                                        Rp{{ number_format((float) $activeOrder->total_fare, 0, ',', '.') }}
                                        &bull; {{ number_format((float) $activeOrder->distance_km, 2, ',', '.') }} km
                                    </p>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-500">Titik Jemput</p>
                                    <p class="text-gray-900">{{ $activeOrder->pickup_address }}</p>
                                </div>
                                <div>
                                    <p class="font-medium text-gray-500">Tujuan</p>
                                    <p class="text-gray-900">{{ $activeOrder->destination_address }}</p>
                                </div>
                                @if ($activeOrder->pickup_time)
                                    <div>
                                        <p class="font-medium text-gray-500">Waktu Jemput</p>
                                        <p class="text-gray-900">{{ $activeOrder->pickup_time->format('d M Y, H:i') }}</p>
                                    </div>
                                @endif
                                @if ($activeOrder->notes)
                                    <div>
                                        <p class="font-medium text-gray-500">Catatan Pemesan</p>
                                        <p class="text-gray-900">{{ $activeOrder->notes }}</p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <div class="flex shrink-0 flex-col gap-3 sm:w-48">
                            <a href="{{ $activeOrder->customer_wa_link }}" target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center justify-center rounded-md bg-green-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-700">
                                Hubungi via WhatsApp
                            </a>

                            @if ($activeOrder->status === 'taken')
                                <form method="POST" action="{{ route('driver.orders.on-the-way', $activeOrder) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="inline-flex w-full items-center justify-center rounded-md bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700">
                                        Mulai Perjalanan
                                    </button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('driver.orders.complete', $activeOrder) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="inline-flex w-full items-center justify-center rounded-md bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700">
                                        Selesaikan Pesanan
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </section>

                <!-- Peta Rute & Tombol Navigasi Google Maps untuk Driver -->
                <section aria-label="Peta rute dan navigasi driver"
                    class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200" x-data="{
                            pickup: [@js((float) $activeOrder->pickup_latitude), @js((float) $activeOrder->pickup_longitude)],
                            destination: [@js((float) $activeOrder->destination_latitude), @js((float) $activeOrder->destination_longitude)],
                            pickupLabel: @js($activeOrder->pickup_address),
                            destinationLabel: @js($activeOrder->destination_address),
                            osrmBaseUrl: @js(rtrim((string) config('services.osrm.base_url', 'https://router.project-osrm.org'), '/')),
                            buildPopup(title, label) {
                                const div = document.createElement('div');
                                const strong = document.createElement('strong');
                                strong.textContent = title;
                                div.appendChild(strong);
                                div.appendChild(document.createElement('br'));
                                const span = document.createElement('span');
                                span.textContent = label;
                                div.appendChild(span);
                                return div;
                            },
                            async initRouteMap() {
                                if (typeof window.L === 'undefined') {
                                    window.addEventListener('load', () => this.initRouteMap(), { once: true });
                                    return;
                                }
                                const L = window.L;
                                const map = L.map(this.$refs.routeMap).setView(this.pickup, 14);
                                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                    maxZoom: 19,
                                    attribution: '&copy; OpenStreetMap contributors'
                                }).addTo(map);

                                L.marker(this.pickup).addTo(map).bindPopup(this.buildPopup('Titik Jemput:', this.pickupLabel));
                                L.marker(this.destination).addTo(map).bindPopup(this.buildPopup('Titik Tujuan:', this.destinationLabel));

                                try {
                                    const url = `${this.osrmBaseUrl}/route/v1/driving/${this.pickup[1]},${this.pickup[0]};${this.destination[1]},${this.destination[0]}?overview=full&geometries=geojson`;
                                    const response = await fetch(url);
                                    const data = response.ok ? await response.json() : null;
                                    const coords = data?.routes?.[0]?.geometry?.coordinates;

                                    if (Array.isArray(coords) && coords.length > 1) {
                                        const latLngs = coords.map(([lng, lat]) => [lat, lng]);
                                        const roadLine = L.polyline(latLngs, { color: '#2563eb', weight: 5 }).addTo(map);
                                        map.fitBounds(roadLine.getBounds(), { padding: [40, 40], maxZoom: 16 });
                                        return;
                                    }
                                } catch (_) {
                                    // Fallback garis lurus bila OSRM offline/timeout
                                }

                                L.polyline([this.pickup, this.destination], { color: '#6366f1', weight: 3, dashArray: '6, 6' }).addTo(map);
                                map.fitBounds([this.pickup, this.destination], { padding: [40, 40], maxZoom: 16 });
                            }
                        }" x-init="initRouteMap()">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900">Peta Rute &amp; Navigasi</h3>
                            <p class="text-xs text-gray-500">Rute OpenStreetMap dan tautan navigasi instan ke Google Maps.
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <a href="https://www.google.com/maps/dir/?api=1&destination={{ $activeOrder->pickup_latitude }},{{ $activeOrder->pickup_longitude }}"
                                target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 rounded-md border border-blue-200 bg-blue-50 px-3 py-1.5 text-xs font-semibold text-blue-700 hover:bg-blue-100 transition">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                Navigasi ke Titik Jemput
                            </a>
                            <a href="https://www.google.com/maps/dir/?api=1&origin={{ $activeOrder->pickup_latitude }},{{ $activeOrder->pickup_longitude }}&destination={{ $activeOrder->destination_latitude }},{{ $activeOrder->destination_longitude }}"
                                target="_blank" rel="noopener noreferrer"
                                class="inline-flex items-center gap-1.5 rounded-md border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100 transition">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7" />
                                </svg>
                                Navigasi Rute Pengantaran
                            </a>
                        </div>
                    </div>
                    <div x-ref="routeMap" class="mt-4 h-72 w-full rounded-lg border border-gray-200 z-0"></div>
                </section>
            @else
                <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-10 text-center">
                    <h3 class="text-base font-semibold text-gray-900">Tidak ada pesanan aktif</h3>
                    <p class="mt-2 text-sm text-gray-600">Ambil pesanan terbuka untuk memulai perjalanan.</p>
                    <a href="{{ route('driver.orders.index') }}"
                        class="mt-4 inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                        Buka Board Pesanan
                    </a>
                </div>
            @endif

            @if (auth()->user()->hasVehicleDetails())
                <div
                    class="flex flex-col justify-between gap-4 overflow-hidden bg-white p-6 shadow-sm sm:flex-row sm:items-center sm:rounded-lg">
                    <div class="flex flex-col gap-1">
                        <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-500">
                            Kendaraan Terdaftar
                        </h3>
                        <p class="text-lg font-semibold text-gray-900">
                            {{ auth()->user()->vehicle_name }}
                            <span
                                class="ms-2 inline-flex items-center rounded-md bg-amber-100 px-2.5 py-0.5 text-sm font-bold text-amber-800">
                                {{ auth()->user()->license_plate }}
                            </span>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('profile.edit') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                            Ubah Data Kendaraan
                        </a>
                        <a href="{{ route('driver.orders.index') }}"
                            class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                            Buka Board Pesanan
                        </a>
                    </div>
                </div>
            @else
                <div role="alert"
                    class="flex flex-col justify-between gap-4 rounded-lg border border-amber-200 bg-amber-50 p-6 text-amber-900 sm:flex-row sm:items-center">
                    <div>
                        <h3 class="font-semibold">Data Kendaraan Belum Lengkap</h3>
                        <p class="mt-1 text-sm text-amber-800">
                            Lengkapi nama kendaraan dan plat nomor pada profil Anda agar dapat mengambil pesanan.
                        </p>
                    </div>
                    <a href="{{ route('profile.edit') }}"
                        class="inline-flex shrink-0 items-center rounded-md bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">
                        Lengkapi Profil
                    </a>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>