@php
    $statusMeta = [
        'open' => ['yellow', 'Menunggu Driver (OPEN)'],
        'taken' => ['indigo', 'Diambil Driver'],
        'on_the_way' => ['indigo', 'Dalam Perjalanan'],
        'completed' => ['green', 'Selesai'],
        'cancelled' => ['red', 'Dibatalkan'],
    ];
    [$badgeColor, $badgeLabel] = $statusMeta[$order->status];
    $vehicleName = $order->driver_vehicle_name ?? $order->driver?->vehicle_name;
    $licensePlate = $order->driver_license_plate ?? $order->driver?->license_plate;
    $completedAt = $order->completed_at ?? $order->updated_at;
@endphp

@push('styles')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
@endpush

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-col gap-1">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-xl font-semibold leading-tight text-gray-800">
                        Pesanan {{ $order->order_code }}
                    </h2>
                    <x-status-badge :color="$badgeColor">{{ $badgeLabel }}</x-status-badge>
                </div>
                <p class="text-sm text-gray-500">
                    Pantau status pesanan, informasi driver, serta waktu proses penjemputan hingga selesai.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('customer.orders.show', $order) }}"
                    class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                    Perbarui Status
                </a>
                <a href="{{ route('customer.dashboard') }}"
                    class="text-sm font-medium text-gray-600 hover:text-gray-900">
                    &larr; Dashboard
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto flex max-w-5xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <x-flash-messages />

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                <!-- Timeline Status Pesanan -->
                <section aria-label="Status perjalanan"
                    class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 lg:col-span-2">
                    <h3 class="text-base font-semibold text-gray-900">Progres Status Pesanan</h3>

                    <ol class="mt-5 space-y-5 border-s-2 border-gray-200 ps-5">
                        <!-- Step 1: OPEN -->
                        <li class="relative">
                            <span
                                class="absolute -start-[1.65rem] top-1 h-3.5 w-3.5 rounded-full bg-emerald-500 ring-4 ring-white"></span>
                            <p class="text-sm font-semibold text-gray-900">1. Pesanan Dibuka (OPEN)</p>
                            <p class="mt-0.5 text-xs text-gray-500">
                                Dibuka pada {{ $order->created_at->format('d M Y, H:i') }}
                            </p>
                            @if ($order->status === 'open')
                                <p class="mt-1 text-sm text-yellow-800">
                                    Pesanan Anda sedang tampil di Board Pesanan dan menunggu driver mengambilnya.
                                </p>
                            @endif
                        </li>

                        <!-- Step 2: TAKEN -->
                        <li class="relative">
                            @php($isTakenDone = in_array($order->status, ['taken', 'on_the_way', 'completed'], true))
                            <span @class([
                                'absolute -start-[1.65rem] top-1 h-3.5 w-3.5 rounded-full ring-4 ring-white',
                                'bg-emerald-500' => $isTakenDone,
                                'bg-gray-300' => !$isTakenDone,
                            ])></span>
                            <p class="text-sm font-semibold text-gray-900">2. Diambil oleh Driver (TAKEN)</p>
                            @if ($order->driver || $order->taken_at)
                                <p class="mt-0.5 text-xs text-gray-500">
                                    @if ($order->taken_at)
                                        Diambil pada {{ $order->taken_at->format('d M Y, H:i') }}
                                    @endif
                                </p>
                                @if ($order->driver)
                                    <p class="mt-1 text-sm text-gray-800">
                                        Driver: <strong>{{ $order->driver->name }}</strong>
                                        @if (filled($vehicleName) && filled($licensePlate))
                                            &mdash; {{ $vehicleName }} ({{ $licensePlate }})
                                        @endif
                                    </p>
                                @endif
                            @elseif ($order->status === 'cancelled')
                                <p class="mt-0.5 text-xs text-gray-500">Tidak diambil karena pesanan dibatalkan.</p>
                            @else
                                <p class="mt-0.5 text-xs text-gray-500">Menunggu driver mengambil pesanan.</p>
                            @endif
                        </li>

                        <!-- Step 3: ON THE WAY -->
                        <li class="relative">
                            @php($isOtwDone = in_array($order->status, ['on_the_way', 'completed'], true))
                            <span @class([
                                'absolute -start-[1.65rem] top-1 h-3.5 w-3.5 rounded-full ring-4 ring-white',
                                'bg-emerald-500' => $order->status === 'completed',
                                'bg-indigo-600' => $order->status === 'on_the_way',
                                'bg-gray-300' => !$isOtwDone,
                            ])></span>
                            <p class="text-sm font-semibold text-gray-900">3. Dalam Perjalanan (ON THE WAY)</p>
                            @if ($order->status === 'on_the_way')
                                <p class="mt-1 text-sm text-indigo-800">
                                    Driver sedang menjemput / mengantar Anda menuju titik tujuan.
                                </p>
                            @elseif ($order->status === 'completed')
                                <p class="mt-0.5 text-xs text-gray-500">Perjalanan telah berlangsung dan tiba di tujuan.</p>
                            @else
                                <p class="mt-0.5 text-xs text-gray-500">Menunggu driver memulai perjalanan.</p>
                            @endif
                        </li>

                        <!-- Step 4: COMPLETED / CANCELLED -->
                        <li class="relative">
                            <span @class([
                                'absolute -start-[1.65rem] top-1 h-3.5 w-3.5 rounded-full ring-4 ring-white',
                                'bg-emerald-500' => $order->status === 'completed',
                                'bg-red-500' => $order->status === 'cancelled',
                                'bg-gray-300' => !in_array($order->status, ['completed', 'cancelled'], true),
                            ])></span>
                            @if ($order->status === 'cancelled')
                                <p class="text-sm font-semibold text-red-700">Pesanan Dibatalkan</p>
                                <p class="mt-0.5 text-xs text-gray-500">
                                    Dibatalkan pada {{ $order->updated_at->format('d M Y, H:i') }}
                                </p>
                                @if ($order->cancellation_reason)
                                    <p class="mt-1 text-sm text-red-700">Alasan: {{ $order->cancellation_reason }}</p>
                                @endif
                            @elseif ($order->status === 'completed')
                                <p class="text-sm font-semibold text-emerald-700">4. Pesanan Selesai (COMPLETED)</p>
                                <p class="mt-0.5 text-xs text-gray-500">
                                    Selesai pada {{ $completedAt->format('d M Y, H:i') }}
                                </p>
                            @else
                                <p class="text-sm font-semibold text-gray-900">4. Pesanan Selesai (COMPLETED)</p>
                                <p class="mt-0.5 text-xs text-gray-500">Belum selesai.</p>
                            @endif
                        </li>
                    </ol>
                </section>

                <!-- Info Driver & Aksi -->
                <section aria-label="Informasi driver dan kontak"
                    class="flex flex-col gap-4 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                    <h3 class="text-base font-semibold text-gray-900">Informasi Driver</h3>

                    @if ($order->driver)
                        <dl class="space-y-3 text-sm">
                            <div>
                                <dt class="text-gray-500">Nama Driver</dt>
                                <dd class="font-semibold text-gray-900">{{ $order->driver->name }}</dd>
                            </div>
                            <div>
                                <dt class="text-gray-500">NPM</dt>
                                <dd class="text-gray-900">{{ $order->driver->npm }}</dd>
                            </div>
                            @if (filled($vehicleName))
                                <div>
                                    <dt class="text-gray-500">Kendaraan</dt>
                                    <dd class="text-gray-900">{{ $vehicleName }}</dd>
                                </div>
                            @endif
                            @if (filled($licensePlate))
                                <div>
                                    <dt class="text-gray-500">Plat Nomor</dt>
                                    <dd>
                                        <span
                                            class="inline-flex rounded bg-amber-100 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                                            {{ $licensePlate }}
                                        </span>
                                    </dd>
                                </div>
                            @endif
                        </dl>

                        @if ($order->driver_wa_link && $order->status !== 'cancelled')
                            <a href="{{ $order->driver_wa_link }}" target="_blank" rel="noopener noreferrer"
                                class="mt-2 inline-flex items-center justify-center rounded-md bg-green-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-green-700">
                                Hubungi Driver via WhatsApp
                            </a>
                        @endif
                    @else
                        <p class="text-sm text-gray-500">
                            Belum ada driver yang mengambil pesanan ini. Informasi nama dan kendaraan driver akan tampil
                            otomatis begitu pesanan diambil.
                        </p>
                    @endif

                    @if ($order->status === 'open')
                        <div class="mt-4 border-t border-gray-100 pt-4">
                            <h4 class="text-sm font-semibold text-gray-900">Batalkan Pesanan</h4>
                            <form method="POST" action="{{ route('customer.orders.cancel', $order) }}"
                                onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?')"
                                class="mt-3 flex flex-col gap-3">
                                @csrf
                                @method('PATCH')
                                <div>
                                    <x-input-label for="cancellation_reason" value="Alasan pembatalan (opsional)" />
                                    <x-text-input id="cancellation_reason" name="cancellation_reason" type="text"
                                        class="mt-1 block w-full text-sm" placeholder="Contoh: Jadwal kuliah berubah" />
                                    <x-input-error :messages="$errors->get('cancellation_reason')" class="mt-1" />
                                </div>
                                <x-danger-button class="justify-center">Batalkan Pesanan</x-danger-button>
                            </form>
                        </div>
                    @endif
                </section>

                <!-- Rating & Ulasan Driver -->
                @if ($order->status === 'completed')
                    <section aria-label="Rating dan ulasan driver"
                        class="flex flex-col gap-4 rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200 lg:col-span-3">
                        <h3 class="text-base font-semibold text-gray-900">Rating &amp; Ulasan Driver</h3>

                        @if ($order->review)
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:gap-6">
                                <div class="flex shrink-0 flex-col gap-1">
                                    <span class="whitespace-nowrap text-2xl font-bold tracking-wide text-amber-500">
                                        {{ str_repeat('★', $order->review->rating) . str_repeat('☆', 5 - $order->review->rating) }}
                                    </span>
                                    <p class="text-sm text-gray-500">{{ $order->review->rating }} dari 5 bintang</p>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm text-gray-700">
                                        {{ $order->review->comment ?? 'Tidak ada komentar.' }}
                                    </p>
                                    <p class="mt-1 text-xs text-gray-500">
                                        Direview pada {{ $order->review->created_at->format('d M Y, H:i') }}
                                    </p>
                                </div>
                            </div>
                        @else
                            <div>
                                @if ($order->driver_id === null)
                                    <p class="text-sm text-gray-500">
                                        Tidak dapat memberikan ulasan karena akun driver pada pesanan ini telah dihapus.
                                    </p>
                                @else
                                    <a href="{{ route('customer.orders.review.create', $order) }}"
                                        class="inline-flex items-center justify-center rounded-md bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">
                                        Beri Rating &amp; Ulasan Driver
                                    </a>
                                @endif
                            </div>
                        @endif
                    </section>
                @endif
            </div>

            <!-- Rincian Pesanan -->
            <section aria-label="Rincian pesanan" class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <h3 class="text-base font-semibold text-gray-900">Rincian Perjalanan</h3>

                <dl class="mt-4 grid grid-cols-1 gap-4 text-sm sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <dt class="font-medium text-gray-500">Titik Jemput</dt>
                        <dd class="mt-1 text-gray-900">{{ $order->pickup_address }}</dd>
                        @if ($order->pickupLocation)
                            <dd class="text-xs text-gray-500">Zona: {{ $order->pickupLocation->name }}
                                ({{ $order->pickupLocation->category }})</dd>
                        @endif
                    </div>

                    <div>
                        <dt class="font-medium text-gray-500">Titik Tujuan</dt>
                        <dd class="mt-1 text-gray-900">{{ $order->destination_address }}</dd>
                        @if ($order->destinationLocation)
                            <dd class="text-xs text-gray-500">Zona: {{ $order->destinationLocation->name }}
                                ({{ $order->destinationLocation->category }})</dd>
                        @endif
                    </div>

                    <div>
                        <dt class="font-medium text-gray-500">Waktu Penjemputan</dt>
                        <dd class="mt-1 text-gray-900">{{ $order->pickup_time?->format('d M Y, H:i') ?? 'Segera' }}</dd>
                    </div>

                    <div>
                        <dt class="font-medium text-gray-500">Jarak Tempuh</dt>
                        <dd class="mt-1 text-gray-900">{{ number_format((float) $order->distance_km, 2, ',', '.') }} km
                        </dd>
                    </div>

                    <div>
                        <dt class="font-medium text-gray-500">Total Tarif</dt>
                        <dd class="mt-1 text-base font-bold text-gray-900">
                            Rp{{ number_format((float) $order->total_fare, 0, ',', '.') }}
                        </dd>
                    </div>

                    <div>
                        <dt class="font-medium text-gray-500">Catatan Khusus</dt>
                        <dd class="mt-1 text-gray-900">{{ $order->notes ?? '-' }}</dd>
                    </div>
                </dl>
            </section>

            <!-- Peta Rute Perjalanan -->
            <section aria-label="Peta rute perjalanan" class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200"
                x-data="{
                    pickup: [@js((float) $order->pickup_latitude), @js((float) $order->pickup_longitude)],
                    destination: [@js((float) $order->destination_latitude), @js((float) $order->destination_longitude)],
                    pickupLabel: @js($order->pickup_address),
                    destinationLabel: @js($order->destination_address),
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

                        L.marker(this.pickup).addTo(map).bindPopup(this.buildPopup('Jemput:', this.pickupLabel));
                        L.marker(this.destination).addTo(map).bindPopup(this.buildPopup('Tujuan:', this.destinationLabel));

                        try {
                            const url = `${this.osrmBaseUrl}/route/v1/driving/${this.pickup[1]},${this.pickup[0]};${this.destination[1]},${this.destination[0]}?overview=full&geometries=geojson`;
                            const response = await fetch(url);
                            const data = response.ok ? await response.json() : null;
                            const coords = data?.routes?.[0]?.geometry?.coordinates;

                            if (Array.isArray(coords) && coords.length > 1) {
                                const latLngs = coords.map(([lng, lat]) => [lat, lng]);
                                const roadLine = L.polyline(latLngs, { color: '#4f46e5', weight: 5 }).addTo(map);
                                map.fitBounds(roadLine.getBounds(), { padding: [40, 40], maxZoom: 16 });
                                return;
                            }
                        } catch (_) {
                            // Fallback ke garis lurus bila OSRM tidak terjangkau.
                        }

                        L.polyline([this.pickup, this.destination], { color: '#6366f1', weight: 3, dashArray: '6, 6' }).addTo(map);
                        map.fitBounds([this.pickup, this.destination], { padding: [40, 40], maxZoom: 16 });
                    }
                }" x-init="initRouteMap()">
                <h3 class="text-base font-semibold text-gray-900">Peta Rute Perjalanan</h3>
                <div x-ref="routeMap" class="mt-4 h-64 w-full rounded-lg border border-gray-200 z-0"></div>
            </section>

        </div>
    </div>
</x-app-layout>