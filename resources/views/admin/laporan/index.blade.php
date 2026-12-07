<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-col gap-1">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Rekapitulasi Transaksi
                </h2>
                <p class="text-sm text-gray-500">
                    Filter dan ekspor data pesanan per periode tanggal.
                </p>
            </div>
            <a href="{{ route('admin.laporan.export', request()->only(['start_date', 'end_date'])) }}"
                class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                </svg>
                Export Excel
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <x-flash-messages />

            <!-- Filter Form -->
            <section class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <form method="GET" action="{{ route('admin.laporan.index') }}"
                    class="grid grid-cols-1 gap-4 sm:grid-cols-4 lg:grid-cols-6">
                    <div class="sm:col-span-2 lg:col-span-3">
                        <label for="start_date" class="block text-sm font-medium text-gray-700">
                            Tanggal Awal
                        </label>
                        <input id="start_date" name="start_date" type="date"
                            value="{{ old('start_date', $startDate?->format('Y-m-d')) }}"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <x-input-error :messages="$errors->get('start_date')" />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-3">
                        <label for="end_date" class="block text-sm font-medium text-gray-700">
                            Tanggal Akhir
                        </label>
                        <input id="end_date" name="end_date" type="date"
                            value="{{ old('end_date', $endDate?->format('Y-m-d')) }}"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <x-input-error :messages="$errors->get('end_date')" />
                    </div>

                    <div class="flex items-end gap-3 sm:col-span-1 lg:col-span-1">
                        <button type="submit"
                            class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                            Terapkan Filter
                        </button>
                        <a href="{{ route('admin.laporan.index') }}"
                            class="text-sm font-medium text-gray-600 hover:text-gray-900">
                            Reset
                        </a>
                    </div>
                </form>

                @if ($startDate || $endDate)
                    <div class="mt-4 flex items-center gap-4 text-sm text-gray-600">
                        <span><strong>Rentang:</strong>
                            {{ $startDate ? $startDate->format('d M Y') : 'Awal' }}
                            sampai
                            {{ $endDate ? $endDate->format('d M Y') : 'Akhir' }}
                        </span>
                    </div>
                @endif
            </section>

            <!-- Summary Stats -->
            <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-sm font-medium text-gray-500">Total Pesanan</p>
                    <p class="mt-2 text-3xl font-bold text-gray-900">
                        {{ number_format($stats['total_orders'], 0, ',', '.') }}
                    </p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-sm font-medium text-gray-500">Selesai</p>
                    <p class="mt-2 text-3xl font-bold text-emerald-700">
                        {{ number_format($stats['completed'], 0, ',', '.') }}
                    </p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-sm font-medium text-gray-500">Dibatalkan</p>
                    <p class="mt-2 text-3xl font-bold text-red-600">
                        {{ number_format($stats['cancelled'], 0, ',', '.') }}
                    </p>
                </div>
                <div class="rounded-xl bg-white p-5 shadow-sm ring-1 ring-gray-200">
                    <p class="text-sm font-medium text-gray-500">Total Pendapatan</p>
                    <p class="mt-2 text-3xl font-bold text-indigo-700">
                        Rp{{ number_format((float) $stats['total_revenue'], 0, ',', '.') }}
                    </p>
                    <p class="mt-1 text-xs text-gray-500">Hanya pesanan selesai</p>
                </div>
            </section>

            <!-- Orders Table -->
            <section class="rounded-xl bg-white shadow-sm ring-1 ring-gray-200 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Kode</th>
                                <th scope="col" class="px-4 py-3">Pelanggan</th>
                                <th scope="col" class="px-4 py-3">Driver</th>
                                <th scope="col" class="px-4 py-3">Rute</th>
                                <th scope="col" class="px-4 py-3 text-right">Jarak</th>
                                <th scope="col" class="px-4 py-3 text-right">Tarif</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3">Dibuat pada</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($orders as $order)
                                <tr>
                                    <td class="px-4 py-3 font-medium text-gray-900">
                                        {{ $order->order_code }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">
                                        {{ $order->customer?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">
                                        {{ $order->driver?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">
                                        {{ $order->pickup_address }} &rarr; {{ $order->destination_address }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-medium text-gray-900">
                                        {{ number_format((float) $order->distance_km, 2, ',', '.') }} km
                                    </td>
                                    <td class="px-4 py-3 text-right font-medium text-gray-900">
                                        Rp{{ number_format((float) $order->total_fare, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        @php
                                            $badgeColor = match ($order->status) {
                                                'completed' => 'green',
                                                'cancelled' => 'red',
                                                'on_the_way', 'taken' => 'indigo',
                                                'open' => 'yellow',
                                                default => 'gray',
                                            };
                                            $badgeLabel = match ($order->status) {
                                                'completed' => 'Selesai',
                                                'cancelled' => 'Dibatalkan',
                                                'on_the_way' => 'Dalam Perjalanan',
                                                'taken' => 'Diambil Driver',
                                                'open' => 'Menunggu Driver',
                                                default => ucfirst($order->status),
                                            };
                                        @endphp
                                        <x-status-badge :color="$badgeColor">{{ $badgeLabel }}</x-status-badge>
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ $order->created_at->format('d M Y, H:i') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-12 text-center text-gray-500">
                                        Tidak ada data pesanan pada periode yang dipilih.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            @if ($orders->hasPages())
                <div>{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
</x-app-layout>