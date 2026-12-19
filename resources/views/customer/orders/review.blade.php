@php
    $statusMeta = [
        'open' => ['yellow', 'Menunggu Driver (OPEN)'],
        'taken' => ['indigo', 'Diambil Driver'],
        'on_the_way' => ['indigo', 'Dalam Perjalanan'],
        'completed' => ['green', 'Selesai'],
        'cancelled' => ['red', 'Dibatalkan'],
    ];
    [$badgeColor, $badgeLabel] = $statusMeta[$order->status];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-col gap-1">
                <h2 class="text-xl font-semibold leading-tight text-gray-800">
                    Beri Rating &amp; Ulasan Driver
                </h2>
                <p class="text-sm text-gray-500">
                    Beri bintang dan komentar untuk kinerja driver pada pesanan {{ $order->order_code }}.
                </p>
            </div>
            <a href="{{ route('customer.orders.show', $order) }}"
                class="inline-flex items-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50">
                &larr; Kembali ke Detail Pesanan
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="mx-auto flex max-w-3xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
            <x-flash-messages />

            <section aria-label="Informasi pesanan" class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 pb-4">
                    <div class="flex flex-col gap-1">
                        <h3 class="text-base font-semibold text-gray-900">Detail Pesanan</h3>
                        <p class="text-sm text-gray-500">{{ $order->pickup_address }} &rarr; {{ $order->destination_address }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <x-status-badge :color="$badgeColor">{{ $badgeLabel }}</x-status-badge>
                        <span class="text-sm font-semibold text-gray-900">
                            {{ $order->order_code }}
                        </span>
                    </div>
                </div>

                @if ($order->driver)
                    <dl class="mt-4 grid grid-cols-1 gap-3 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="font-medium text-gray-500">Driver</dt>
                            <dd class="text-gray-900">{{ $order->driver->name }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium text-gray-500">NPM</dt>
                            <dd class="text-gray-900">{{ $order->driver->npm }}</dd>
                        </div>
                        @if (filled($order->driver_vehicle_name) && filled($order->driver_license_plate))
                            <div>
                                <dt class="font-medium text-gray-500">Kendaraan</dt>
                                <dd class="text-gray-900">{{ $order->driver_vehicle_name }} ({{ $order->driver_license_plate }})</dd>
                            </div>
                        @endif
                    </dl>
                @endif
            </section>

            <section aria-label="Form rating dan ulasan" class="rounded-xl bg-white p-6 shadow-sm ring-1 ring-gray-200">
                <form method="POST" action="{{ route('customer.orders.review.store', $order) }}" class="space-y-6">
                    @csrf

                    <div>
                        <x-input-label for="rating" value="Rating Driver (Bintang)" />
                        <div class="mt-1 flex flex-row-reverse justify-end items-center gap-1" id="rating">
                            @for ($i = 5; $i >= 1; $i--)
                                <input id="rating_{{ $i }}"
                                    name="rating"
                                    type="radio"
                                    value="{{ $i }}"
                                    class="sr-only peer"
                                    @checked(old('rating', $order->review?->rating) == $i)
                                    required />
                                <label for="rating_{{ $i }}"
                                    class="cursor-pointer text-3xl text-gray-300 hover:text-amber-500 peer-checked:text-amber-500 transition-colors">
                                    &#9733;
                                </label>
                            @endfor
                        </div>
                        <p class="mt-1 text-xs text-gray-500">Pilih 1 hingga 5 bintang untuk menilai kinerja driver.</p>
                        <x-input-error :messages="$errors->get('rating')" class="mt-1" />
                    </div>

                    <div>
                        <x-input-label for="comment" value="Komentar Ulasan (Opsional)" />
                        <textarea id="comment" name="comment" rows="4"
                            placeholder="Contoh: Ramah, tepat waktu, dan kendaraan nyaman."
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('comment', $order->review?->comment) }}</textarea>
                        <p class="mt-1 text-xs text-gray-500">Maksimal 500 karakter.</p>
                        <x-input-error :messages="$errors->get('comment')" class="mt-1" />
                    </div>

                    <div class="flex items-center gap-3">
                        <x-primary-button type="submit">
                            Kirim Ulasan
                        </x-primary-button>
                        <a href="{{ route('customer.orders.show', $order) }}"
                            class="text-sm font-medium text-gray-600 hover:text-gray-900">
                            Batal
                        </a>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-app-layout>
