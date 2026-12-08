<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-col gap-1">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Board Pesanan Terbuka
                </h2>
                <p class="text-sm text-gray-500">Temukan pesanan dan ambil perjalanan yang tersedia.</p>
            </div>
            @if (auth()->user()->hasVehicleDetails())
                <div class="inline-flex items-center gap-2 rounded-lg bg-slate-100 px-3 py-1.5 text-sm text-slate-700">
                    <span class="font-medium">{{ auth()->user()->vehicle_name }}</span>
                    <span class="rounded bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">
                        {{ auth()->user()->license_plate }}
                    </span>
                </div>
            @endif
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div role="status" class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    {{ session('error') }}
                </div>
            @endif

            @if (!auth()->user()->hasVehicleDetails())
                <div role="alert"
                    class="flex flex-col justify-between gap-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 sm:flex-row sm:items-center">
                    <span>Lengkapi nama kendaraan dan plat nomor pada profil Anda sebelum mengambil pesanan.</span>
                    <a href="{{ route('profile.edit') }}"
                        class="inline-flex shrink-0 items-center rounded-md bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">
                        Lengkapi Profil
                    </a>
                </div>
            @endif

            <section class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                <form method="GET" action="{{ route('driver.orders.index') }}"
                    class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div class="md:col-span-2">
                        <label for="search" class="block text-sm font-medium text-gray-700">Pencarian kata kunci</label>
                        <input id="search" name="search" type="search" value="{{ $filters['search'] ?? '' }}"
                            placeholder="Kode pesanan, alamat, atau catatan"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="pickup" class="block text-sm font-medium text-gray-700">Titik jemput</label>
                        <input id="pickup" name="pickup" type="text" value="{{ $filters['pickup'] ?? '' }}"
                            placeholder="Cari titik jemput"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="destination" class="block text-sm font-medium text-gray-700">Tujuan</label>
                        <input id="destination" name="destination" type="text"
                            value="{{ $filters['destination'] ?? '' }}" placeholder="Cari tujuan"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div class="flex flex-wrap items-center gap-3 md:col-span-4">
                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                            Cari pesanan
                        </button>
                        <a href="{{ route('driver.orders.index') }}"
                            class="text-sm font-medium text-gray-600 hover:text-gray-900">
                            Reset filter
                        </a>
                    </div>
                </form>
            </section>

            <section class="flex flex-col gap-4" aria-label="Daftar pesanan terbuka">
                @forelse ($orders as $order)
                    <article class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200 sm:p-6">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="flex flex-col gap-3">
                                <div class="flex flex-wrap items-center gap-3">
                                    <h3 class="text-lg font-semibold text-gray-900">{{ $order->order_code }}</h3>
                                    <span
                                        class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-semibold uppercase tracking-wide text-emerald-800">
                                        Open
                                    </span>
                                    <span class="text-sm text-gray-500">
                                        {{ $order->created_at->format('d M Y, H:i') }}
                                    </span>
                                </div>

                                <div class="grid gap-3 text-sm sm:grid-cols-2">
                                    <div>
                                        <p class="font-medium text-gray-500">Titik jemput</p>
                                        <p class="text-gray-900">{{ $order->pickup_address }}</p>
                                    </div>
                                    <div>
                                        <p class="font-medium text-gray-500">Tujuan</p>
                                        <p class="text-gray-900">{{ $order->destination_address }}</p>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-3 pt-1">
                                    <a href="https://www.google.com/maps/dir/?api=1&origin={{ $order->pickup_latitude }},{{ $order->pickup_longitude }}&destination={{ $order->destination_latitude }},{{ $order->destination_longitude }}"
                                        target="_blank" rel="noopener noreferrer"
                                        class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-800">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        Lihat Rute di Google Maps &rarr;
                                    </a>
                                </div>

                                @if ($order->notes)
                                    <p class="text-sm text-gray-600">
                                        <span class="font-medium">Catatan:</span> {{ $order->notes }}
                                    </p>
                                @endif

                                @if ($order->pickup_time)
                                    <p class="text-sm text-gray-600">
                                        <span class="font-medium">Waktu jemput:</span>
                                        {{ $order->pickup_time->format('d M Y, H:i') }}
                                    </p>
                                @endif

                            </div>

                            <form method="POST" action="{{ route('driver.orders.take', $order) }}" class="shrink-0">
                                @csrf
                                <button type="submit" @disabled(!auth()->user()->hasVehicleDetails())
                                    class="inline-flex w-full items-center justify-center rounded-md bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto">
                                    Ambil Pesanan
                                </button>
                            </form>
                        </div>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center">
                        <h3 class="text-base font-semibold text-gray-900">Tidak ada pesanan yang cocok</h3>
                        <p class="mt-2 text-sm text-gray-600">Coba ubah kata kunci atau filter rute.</p>
                    </div>
                @endforelse
            </section>

            @if ($orders->hasPages())
                <div>{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>