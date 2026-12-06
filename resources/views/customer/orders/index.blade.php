@php
    $tabs = [
        'all' => 'Semua',
        'active' => 'Aktif',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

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
                    Riwayat Perjalanan
                </h2>
                <p class="text-sm text-gray-500">Daftar seluruh pesanan tebengan K-JEK Anda.</p>
            </div>
            <a href="{{ route('customer.orders.create') }}"
                class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">
                + Pesan Tebengan
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto flex max-w-7xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <x-flash-messages />

            <nav class="flex flex-wrap gap-2" aria-label="Filter status pesanan">
                @foreach ($tabs as $tabKey => $tabLabel)
                    <a href="{{ route('customer.orders.index', ['status' => $tabKey]) }}"
                        @class([
                            'inline-flex items-center rounded-md px-4 py-2 text-sm font-medium',
                            'bg-indigo-600 text-white' => $statusFilter === $tabKey,
                            'bg-white text-gray-700 ring-1 ring-gray-200 hover:bg-gray-50' => $statusFilter !== $tabKey,
                        ])
                        @if ($statusFilter === $tabKey) aria-current="page" @endif>
                        {{ $tabLabel }}
                    </a>
                @endforeach
            </nav>

            <section class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-gray-200">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">
                            <tr>
                                <th scope="col" class="px-4 py-3">Kode</th>
                                <th scope="col" class="px-4 py-3">Rute</th>
                                <th scope="col" class="px-4 py-3">Waktu Jemput</th>
                                <th scope="col" class="px-4 py-3">Driver</th>
                                <th scope="col" class="px-4 py-3">Tarif</th>
                                <th scope="col" class="px-4 py-3">Status</th>
                                <th scope="col" class="px-4 py-3">Ulasan</th>
                                <th scope="col" class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($orders as $order)
                                @php([$badgeColor, $badgeLabel] = $statusMeta[$order->status])
                                <tr>
                                    <td class="px-4 py-3 font-medium text-gray-900">{{ $order->order_code }}</td>
                                    <td class="px-4 py-3 text-gray-700">
                                        {{ $order->pickup_address }} &rarr; {{ $order->destination_address }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-600">
                                        {{ $order->pickup_time?->format('d M Y, H:i') ?? $order->created_at->format('d M Y, H:i') }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-700">{{ $order->driver?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 font-medium text-gray-900">
                                        Rp{{ number_format((float) $order->total_fare, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-status-badge :color="$badgeColor">{{ $badgeLabel }}</x-status-badge>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($order->status === 'completed')
                                            @if ($order->review)
                                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-amber-700 bg-amber-50 px-2 py-1 rounded">
                                                    <span class="text-amber-500">&#9733;</span>
                                                    {{ $order->review->rating }}
                                                </span>
                                            @else
                                                <span class="text-xs text-gray-500">Belum direview</span>
                                            @endif
                                        @else
                                            <span class="text-xs text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <a href="{{ route('customer.orders.show', $order) }}"
                                            class="font-medium text-indigo-600 hover:text-indigo-800">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-12 text-center text-gray-500">
                                        Belum ada pesanan pada filter ini.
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