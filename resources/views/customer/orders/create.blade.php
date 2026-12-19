@php
    $locationOptions = $locations->map(fn(\App\Models\Location $location): array => [
        'id' => (string) $location->id,
        'name' => $location->name,
        'category' => $location->category,
        'latitude' => (float) $location->latitude,
        'longitude' => (float) $location->longitude,
        'address_detail' => $location->address_detail,
    ])->values();

    $groupedLocations = $locations->groupBy('category');

    $farePayload = $activeFare ? [
        'setting_name' => $activeFare->setting_name,
        'base_fare' => (float) $activeFare->base_fare,
        'fare_per_km' => (float) $activeFare->fare_per_km,
        'min_distance_km' => (float) $activeFare->min_distance_km,
    ] : null;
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
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Pesan Tebengan
                </h2>
                <p class="text-sm text-gray-500">
                    Pilih zona atau tandai langsung titik jemput dan tujuan di peta OpenStreetMap.
                </p>
            </div>
            <a href="{{ route('customer.dashboard') }}" class="text-sm font-medium text-gray-600 hover:text-gray-900">
                &larr; Kembali ke Dashboard
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto flex max-w-5xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <x-flash-messages />

            @if (!$activeFare)
                <div role="alert"
                    class="rounded-lg border border-yellow-200 bg-yellow-50 px-4 py-3 text-sm text-yellow-900">
                    Tarif perjalanan belum tersedia karena belum ada skema tarif aktif dari Admin K-JEK.
                </div>
            @endif

            <div class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200" x-data="{
                    locations: @js($locationOptions),
                    fare: @js($farePayload),
                    osrmBaseUrl: @js(rtrim((string) config('services.osrm.base_url', 'https://router.project-osrm.org'), '/')),
                    pickupLocationId: @js((string) old('pickup_location_id', '')),
                    destinationLocationId: @js((string) old('destination_location_id', '')),
                    pickupAddress: @js((string) old('pickup_address', '')),
                    destinationAddress: @js((string) old('destination_address', '')),
                    pickupLat: @js((string) old('pickup_latitude', '')),
                    pickupLng: @js((string) old('pickup_longitude', '')),
                    destinationLat: @js((string) old('destination_latitude', '')),
                    destinationLng: @js((string) old('destination_longitude', '')),
                    distanceKm: @js((string) old('distance_km', '')),
                    pinMode: 'pickup',
                    isCalculatingRoute: false,
                    routeSource: '',
                    routeAbortController: null,
                    map: null,
                    pickupMarker: null,
                    destinationMarker: null,
                    routeLine: null,
                    findLocation(id) {
                        return this.locations.find((item) => item.id === String(id)) || null;
                    },
                    get hasPickupCoords() {
                        return this.pickupLat !== '' && this.pickupLng !== '';
                    },
                    get hasDestinationCoords() {
                        return this.destinationLat !== '' && this.destinationLng !== '';
                    },
                    get hasCoordinatePair() {
                        return this.hasPickupCoords && this.hasDestinationCoords;
                    },
                    get sameZoneError() {
                        return this.pickupLocationId !== ''
                            && this.destinationLocationId !== ''
                            && this.pickupLocationId === this.destinationLocationId;
                    },
                    onPickupZoneChange() {
                        const loc = this.findLocation(this.pickupLocationId);
                        if (loc) {
                            this.pickupAddress = loc.name;
                            this.pickupLat = String(loc.latitude);
                            this.pickupLng = String(loc.longitude);
                            this.setMarker('pickup', loc.latitude, loc.longitude, loc.name, true);
                        } else {
                            this.pickupAddress = '';
                            this.pickupLat = '';
                            this.pickupLng = '';
                            this.removeMarker('pickup');
                            this.distanceKm = '';
                        }
                        this.syncCoordinateDistance();
                    },
                    onDestinationZoneChange() {
                        const loc = this.findLocation(this.destinationLocationId);
                        if (loc) {
                            this.destinationAddress = loc.name;
                            this.destinationLat = String(loc.latitude);
                            this.destinationLng = String(loc.longitude);
                            this.setMarker('destination', loc.latitude, loc.longitude, loc.name, true);
                        } else {
                            this.destinationAddress = '';
                            this.destinationLat = '';
                            this.destinationLng = '';
                            this.removeMarker('destination');
                            this.distanceKm = '';
                        }
                        this.syncCoordinateDistance();
                    },
                    removeMarker(type) {
                        const marker = type === 'pickup' ? this.pickupMarker : this.destinationMarker;
                        if (marker) {
                            marker.remove();
                        }
                        if (type === 'pickup') {
                            this.pickupMarker = null;
                        } else {
                            this.destinationMarker = null;
                        }
                    },
                    calculateHaversineKm(lat1, lon1, lat2, lon2) {
                        const toRad = (deg) => (deg * Math.PI) / 180;
                        const earthRadiusKm = 6371.0;
                        const dLat = toRad(lat2 - lat1);
                        const dLon = toRad(lon2 - lon1);
                        const a = Math.sin(dLat / 2) ** 2
                            + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
                        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
                        return Math.max(0.1, Math.round(earthRadiusKm * c * 100) / 100);
                    },
                    async syncCoordinateDistance() {
                        if (! this.hasCoordinatePair) {
                            if (this.routeAbortController) {
                                this.routeAbortController.abort();
                                this.routeAbortController = null;
                            }
                            this.isCalculatingRoute = false;
                            this.routeSource = '';
                            if (this.routeLine) {
                                this.routeLine.remove();
                                this.routeLine = null;
                            }
                            return;
                        }

                        const pLat = parseFloat(this.pickupLat);
                        const pLng = parseFloat(this.pickupLng);
                        const dLat = parseFloat(this.destinationLat);
                        const dLng = parseFloat(this.destinationLng);

                        // Nilai sementara sebelum rute jalan dari OSRM selesai dimuat.
                        this.distanceKm = String(this.calculateHaversineKm(pLat, pLng, dLat, dLng));
                        this.drawFallbackLine([pLat, pLng], [dLat, dLng]);

                        if (this.routeAbortController) {
                            this.routeAbortController.abort();
                        }
                        const routeController = new AbortController();
                        this.routeAbortController = routeController;
                        this.isCalculatingRoute = true;

                        try {
                            const url = `${this.osrmBaseUrl}/route/v1/driving/${pLng},${pLat};${dLng},${dLat}?overview=full&geometries=geojson`;
                            const response = await fetch(url, { signal: routeController.signal });

                            if (this.routeAbortController !== routeController) {
                                return;
                            }

                            if (! response.ok) {
                                throw new Error('OSRM error');
                            }

                            const data = await response.json();

                            if (this.routeAbortController !== routeController) {
                                return;
                            }

                            const route = data?.routes?.[0];

                            if (route && typeof route.distance === 'number' && route.distance > 0) {
                                this.distanceKm = String(Math.max(0.1, Math.round((route.distance / 1000) * 100) / 100));
                                this.routeSource = 'osrm';

                                const coords = route.geometry?.coordinates;
                                if (Array.isArray(coords) && coords.length > 1) {
                                    const latLngs = coords.map(([lng, lat]) => [lat, lng]);
                                    this.drawRoadPolyline(latLngs);
                                }
                            } else {
                                this.routeSource = 'haversine';
                            }
                        } catch (error) {
                            if (error.name !== 'AbortError' && this.routeAbortController === routeController) {
                                this.routeSource = 'haversine';
                            }
                        } finally {
                            if (this.routeAbortController === routeController) {
                                this.isCalculatingRoute = false;
                                this.routeAbortController = null;
                            }
                        }
                    },
                    get effectiveDistance() {
                        const parsed = parseFloat(this.distanceKm);
                        return Number.isFinite(parsed) && parsed > 0 ? Math.round(parsed * 100) / 100 : 0;
                    },
                    get estimatedFare() {
                        if (! this.fare || this.effectiveDistance <= 0) {
                            return null;
                        }
                        const billable = Math.max(this.effectiveDistance, this.fare.min_distance_km);
                        return Math.round(this.fare.base_fare + (billable * this.fare.fare_per_km));
                    },
                    formatRupiah(value) {
                        if (value === null) {
                            return '-';
                        }
                        return 'Rp' + new Intl.NumberFormat('id-ID').format(value);
                    },
                    async resolveAddressLabel(type, lat, lng) {
                        const fallback = `Titik Peta (${lat.toFixed(5)}, ${lng.toFixed(5)})`;
                        if (type === 'pickup' && this.pickupAddress.trim() === '') {
                            this.pickupAddress = fallback;
                        }
                        if (type === 'destination' && this.destinationAddress.trim() === '') {
                            this.destinationAddress = fallback;
                        }
                        try {
                            const res = await fetch(
                                `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${lat}&lon=${lng}`,
                                { headers: { 'Accept-Language': 'id' } }
                            );
                            if (! res.ok) {
                                return;
                            }
                            const data = await res.json();
                            if (data && data.display_name) {
                                const shortLabel = data.display_name.split(',').slice(0, 3).join(',').trim();
                                if (type === 'pickup') {
                                    this.pickupAddress = shortLabel;
                                } else {
                                    this.destinationAddress = shortLabel;
                                }
                            }
                        } catch (_) {
                            // Tetap gunakan label fallback jika offline.
                        }
                    },
                    handleMapPoint(type, lat, lng, isFromMapInteraction = true) {
                        const roundedLat = Number(lat.toFixed(8));
                        const roundedLng = Number(lng.toFixed(8));
                        if (type === 'pickup') {
                            this.pickupLat = String(roundedLat);
                            this.pickupLng = String(roundedLng);
                            if (isFromMapInteraction) {
                                this.pickupLocationId = '';
                                this.resolveAddressLabel('pickup', roundedLat, roundedLng);
                            }
                            this.setMarker('pickup', roundedLat, roundedLng, 'Titik Jemput', false);
                        } else {
                            this.destinationLat = String(roundedLat);
                            this.destinationLng = String(roundedLng);
                            if (isFromMapInteraction) {
                                this.destinationLocationId = '';
                                this.resolveAddressLabel('destination', roundedLat, roundedLng);
                            }
                            this.setMarker('destination', roundedLat, roundedLng, 'Titik Tujuan', false);
                        }
                        this.syncCoordinateDistance();
                    },
                    setMarker(type, lat, lng, label, centerMap) {
                        if (! this.map || typeof window.L === 'undefined') {
                            return;
                        }
                        const L = window.L;
                        const latLng = [lat, lng];
                        const existing = type === 'pickup' ? this.pickupMarker : this.destinationMarker;

                        if (existing) {
                            existing.setLatLng(latLng);
                            existing.bindPopup(label);
                        } else {
                            const marker = L.marker(latLng, { draggable: true }).addTo(this.map).bindPopup(label);
                            marker.on('dragend', (event) => {
                                const pos = event.target.getLatLng();
                                this.handleMapPoint(type, pos.lat, pos.lng, true);
                            });
                            if (type === 'pickup') {
                                this.pickupMarker = marker;
                            } else {
                                this.destinationMarker = marker;
                            }
                        }

                        if (centerMap && ! this.hasCoordinatePair) {
                            this.map.setView(latLng, 15);
                        }
                    },
                    drawFallbackLine(p1, p2) {
                        if (! this.map || typeof window.L === 'undefined') {
                            return;
                        }
                        const L = window.L;
                        if (this.routeLine) {
                            this.routeLine.remove();
                        }
                        this.routeLine = L.polyline([p1, p2], { color: '#6366f1', weight: 3, dashArray: '6, 6' }).addTo(this.map);
                        this.map.fitBounds([p1, p2], { padding: [40, 40], maxZoom: 16 });
                    },
                    drawRoadPolyline(latLngs) {
                        if (! this.map || typeof window.L === 'undefined') {
                            return;
                        }
                        const L = window.L;
                        if (this.routeLine) {
                            this.routeLine.remove();
                        }
                        this.routeLine = L.polyline(latLngs, { color: '#4f46e5', weight: 5 }).addTo(this.map);
                        this.map.fitBounds(this.routeLine.getBounds(), { padding: [40, 40], maxZoom: 16 });
                    },
                    initMap() {
                        if (typeof window.L === 'undefined') {
                            window.addEventListener('load', () => this.initMap(), { once: true });
                            return;
                        }
                        if (this.map) {
                            return;
                        }
                        const L = window.L;
                        this.map = L.map(this.$refs.orderMap).setView([-6.3235, 107.3062], 14);
                        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 19,
                            attribution: '&copy; OpenStreetMap contributors'
                        }).addTo(this.map);

                        this.map.on('click', (event) => {
                            this.handleMapPoint(this.pinMode, event.latlng.lat, event.latlng.lng, true);
                            if (this.pinMode === 'pickup' && ! this.hasDestinationCoords) {
                                this.pinMode = 'destination';
                            }
                        });

                        if (this.pickupLocationId !== '') {
                            const loc = this.findLocation(this.pickupLocationId);
                            if (loc) {
                                this.pickupLat = String(loc.latitude);
                                this.pickupLng = String(loc.longitude);
                            }
                        }
                        if (this.destinationLocationId !== '') {
                            const loc = this.findLocation(this.destinationLocationId);
                            if (loc) {
                                this.destinationLat = String(loc.latitude);
                                this.destinationLng = String(loc.longitude);
                            }
                        }
                        if (this.hasPickupCoords) {
                            this.setMarker('pickup', parseFloat(this.pickupLat), parseFloat(this.pickupLng), 'Titik Jemput', false);
                        }
                        if (this.hasDestinationCoords) {
                            this.setMarker('destination', parseFloat(this.destinationLat), parseFloat(this.destinationLng), 'Titik Tujuan', false);
                        }
                        this.syncCoordinateDistance();
                    }
                }" x-init="initMap()">

                <form method="POST" action="{{ route('customer.orders.store') }}" class="flex flex-col gap-6">
                    @csrf

                    <input type="hidden" name="pickup_latitude" x-model="pickupLat">
                    <input type="hidden" name="pickup_longitude" x-model="pickupLng">
                    <input type="hidden" name="destination_latitude" x-model="destinationLat">
                    <input type="hidden" name="destination_longitude" x-model="destinationLng">

                    <!-- Peta OpenStreetMap + Leaflet.js -->
                    <div class="flex flex-col gap-3 rounded-xl border border-gray-200 bg-gray-50 p-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-sm font-semibold text-gray-900">Peta Titik Jemput &amp; Tujuan
                                    (OpenStreetMap)</h3>
                                <p class="text-xs text-gray-500">Klik tombol mode di kanan lalu klik peta (atau geser
                                    pin) untuk menentukan koordinat.</p>
                            </div>
                            <div class="flex flex-wrap gap-2">
                                <button type="button" x-on:click="pinMode = 'pickup'"
                                    x-bind:class="pinMode === 'pickup' ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-300'"
                                    class="rounded-md px-3 py-1.5 text-xs font-semibold transition">
                                    Tandai Titik Jemput
                                </button>
                                <button type="button" x-on:click="pinMode = 'destination'"
                                    x-bind:class="pinMode === 'destination' ? 'bg-amber-500 text-white' : 'bg-white text-gray-700 ring-1 ring-gray-300'"
                                    class="rounded-md px-3 py-1.5 text-xs font-semibold transition">
                                    Tandai Titik Tujuan
                                </button>
                            </div>
                        </div>

                        <div x-ref="orderMap" class="h-72 w-full rounded-lg border border-gray-300 z-0"></div>

                        <div class="flex flex-wrap gap-4 text-xs text-gray-600">
                            <span>
                                Jemput:
                                <strong
                                    x-text="hasPickupCoords ? `${parseFloat(pickupLat).toFixed(5)}, ${parseFloat(pickupLng).toFixed(5)}` : 'Belum ditandai'"></strong>
                            </span>
                            <span>
                                Tujuan:
                                <strong
                                    x-text="hasDestinationCoords ? `${parseFloat(destinationLat).toFixed(5)}, ${parseFloat(destinationLng).toFixed(5)}` : 'Belum ditandai'"></strong>
                            </span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                        <!-- Titik Jemput -->
                        <div class="flex flex-col gap-4 rounded-lg border border-gray-200 bg-gray-50/50 p-4">
                            <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-700">Titik Jemput</h3>

                            <div>
                                <x-input-label for="pickup_location_id" value="Pilih Zona Jemput (Master Lokasi)" />
                                <select id="pickup_location_id" name="pickup_location_id" x-model="pickupLocationId"
                                    x-on:change="onPickupZoneChange()"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Lokasi Lainnya / Pin Peta</option>
                                    @foreach ($groupedLocations as $category => $items)
                                        <optgroup label="{{ $category }}">
                                            @foreach ($items as $location)
                                                <option value="{{ $location->id }}" @selected((string) old('pickup_location_id') === (string) $location->id)>
                                                    {{ $location->name }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <x-input-error :messages="$errors->get('pickup_location_id')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="pickup_address" value="Detail Alamat / Titik Jemput" />
                                <x-text-input id="pickup_address" name="pickup_address" type="text"
                                    class="mt-1 block w-full" x-model="pickupAddress"
                                    placeholder="Contoh: Gerbang Utama UNSIKA (Depan Pos)" required />
                                <x-input-error :messages="$errors->get('pickup_address')" class="mt-2" />
                            </div>
                        </div>

                        <!-- Titik Tujuan -->
                        <div class="flex flex-col gap-4 rounded-lg border border-gray-200 bg-gray-50/50 p-4">
                            <h3 class="text-sm font-semibold uppercase tracking-wide text-gray-700">Titik Tujuan</h3>

                            <div>
                                <x-input-label for="destination_location_id"
                                    value="Pilih Zona Tujuan (Master Lokasi)" />
                                <select id="destination_location_id" name="destination_location_id"
                                    x-model="destinationLocationId" x-on:change="onDestinationZoneChange()"
                                    class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                    <option value="">Lokasi Lainnya / Pin Peta</option>
                                    @foreach ($groupedLocations as $category => $items)
                                        <optgroup label="{{ $category }}">
                                            @foreach ($items as $location)
                                                <option value="{{ $location->id }}" @selected((string) old('destination_location_id') === (string) $location->id)>
                                                    {{ $location->name }}
                                                </option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                                <p x-show="sameZoneError" style="display: none;" class="mt-2 text-sm text-red-600">
                                    Zona tujuan harus berbeda dengan zona jemput.
                                </p>
                                <x-input-error :messages="$errors->get('destination_location_id')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="destination_address" value="Detail Alamat / Titik Tujuan" />
                                <x-text-input id="destination_address" name="destination_address" type="text"
                                    class="mt-1 block w-full" x-model="destinationAddress"
                                    placeholder="Contoh: Perumnas Telukjambe Blok C" required />
                                <x-input-error :messages="$errors->get('destination_address')" class="mt-2" />
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        <!-- Jarak Tempuh -->
                        <div>
                            <x-input-label for="distance_km" value="Jarak Tempuh (km)" />
                            <input id="distance_km" name="distance_km" type="number" step="0.01" min="0.1" max="100"
                                x-model="distanceKm" x-bind:readonly="hasCoordinatePair"
                                x-bind:required="! hasCoordinatePair" placeholder="Contoh: 2.5"
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 read-only:bg-gray-100 read-only:text-gray-600" />

                            <p class="mt-1 text-xs text-gray-500" x-show="hasCoordinatePair && isCalculatingRoute"
                                style="display: none;">
                                Menghitung jarak rute jalan raya (OpenStreetMap)...
                            </p>
                            <p class="mt-1 text-xs text-indigo-700 font-medium"
                                x-show="hasCoordinatePair && ! isCalculatingRoute && routeSource === 'osrm'"
                                style="display: none;">
                                Jarak mengikuti rute jalan raya (OSRM OpenStreetMap).
                            </p>
                            <p class="mt-1 text-xs text-amber-700 font-medium"
                                x-show="hasCoordinatePair && ! isCalculatingRoute && routeSource === 'haversine'"
                                style="display: none;">
                                Rute jalan tidak tersedia saat ini, menggunakan estimasi jarak garis lurus.
                            </p>
                            <p class="mt-1 text-xs text-gray-500" x-show="! hasCoordinatePair">
                                Tandai kedua titik di peta atau masukkan perkiraan jarak (km) secara manual.
                            </p>

                            <x-input-error :messages="$errors->get('distance_km')" class="mt-2" />
                            <p class="mt-1 text-xs text-red-600 font-medium"
                                x-show="effectiveDistance > 100"
                                style="display: none;">
                                Peringatan: Jarak peta melebihi batas maksimum 100 km. Silakan pilih titik yang lebih dekat.
                            </p>
                        </div>

                        <!-- Waktu Penjemputan -->
                        <div>
                            <x-input-label for="pickup_time" value="Waktu Penjemputan" />
                            <x-text-input id="pickup_time" name="pickup_time" type="datetime-local"
                                class="mt-1 block w-full" :value="old('pickup_time', now()->format('Y-m-d\TH:i'))"
                                required />
                            <p class="mt-1 text-xs text-gray-500">
                                Pilih waktu sekarang untuk penjemputan segera, atau jadwalkan waktu keberangkatan.
                            </p>
                            <x-input-error :messages="$errors->get('pickup_time')" class="mt-2" />
                        </div>
                    </div>

                    <!-- Catatan Khusus -->
                    <div>
                        <x-input-label for="notes" value="Catatan Khusus untuk Driver (Opsional)" />
                        <textarea id="notes" name="notes" rows="3" maxlength="500"
                            placeholder="Contoh: Pakai jaket biru, bawa helm 2, tunggu di dekat pos satpam."
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes') }}</textarea>
                        <x-input-error :messages="$errors->get('notes')" class="mt-2" />
                    </div>

                    @if ($activeFare)
                        <div class="rounded-xl border border-indigo-200 bg-indigo-50 p-5">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-indigo-700">
                                        Estimasi Tarif Otomatis ({{ $activeFare->setting_name }})
                                    </p>
                                    <p class="mt-1 text-xs text-indigo-800">
                                        Tarif dasar Rp{{ number_format((float) $activeFare->base_fare, 0, ',', '.') }} +
                                        Rp{{ number_format((float) $activeFare->fare_per_km, 0, ',', '.') }}/km
                                        (jarak minimum
                                        {{ number_format((float) $activeFare->min_distance_km, 2, ',', '.') }} km)
                                    </p>
                                </div>
                                <div class="text-left sm:text-right">
                                    <p class="text-xs text-indigo-700">Total Tarif</p>
                                    <p class="text-2xl font-extrabold text-indigo-950" x-text="formatRupiah(estimatedFare)">
                                        -</p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center gap-3">
                        <x-primary-button :disabled="!$activeFare">
                            Buat Pesanan Tebengan
                        </x-primary-button>
                        <a href="{{ route('customer.dashboard') }}"
                            class="text-sm font-medium text-gray-600 hover:text-gray-900">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
