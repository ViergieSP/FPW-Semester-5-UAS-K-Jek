<x-guest-layout>
    <div class="mb-4">
        <h1 class="text-xl font-bold text-slate-900">Lupa Password</h1>
        <p class="mt-1 text-sm text-slate-600">
            Masukkan alamat email yang terdaftar. Kami akan mengirimkan tautan untuk mengatur ulang password Anda.
        </p>
    </div>

    <!-- Status Sesi -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-4">
        @csrf

        <!-- Alamat Email -->
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')"
                placeholder="nama@student.unsika.ac.id" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex flex-col gap-3">
            <x-primary-button class="w-full justify-center py-2.5">
                Kirim Tautan Reset Password
            </x-primary-button>

            <p class="text-center text-sm text-slate-600">
                <a href="{{ route('login') }}" class="font-semibold text-indigo-600 hover:text-indigo-800">
                    &larr; Kembali ke halaman masuk
                </a>
            </p>
        </div>
    </form>
</x-guest-layout>