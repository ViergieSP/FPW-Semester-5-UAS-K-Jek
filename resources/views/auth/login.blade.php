<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-900">Masuk ke K-JEK</h1>
        <p class="mt-1 text-sm text-slate-600">
            Gunakan email dan password akun mahasiswa yang terdaftar.
        </p>
    </div>

    <!-- Status Sesi -->
    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="flex flex-col gap-4">
        @csrf

        <!-- Alamat Email -->
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')"
                placeholder="nama@student.unsika.ac.id" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password -->
        <div x-data="{ showPassword: false }">
            <div class="flex items-center justify-between gap-2">
                <x-input-label for="password" value="Password" />
                @if (Route::has('password.request'))
                    <a class="text-xs font-medium text-indigo-600 hover:text-indigo-800 focus:outline-none focus:underline"
                        href="{{ route('password.request') }}">
                        Lupa password?
                    </a>
                @endif
            </div>

            <div class="relative mt-1">
                <x-text-input id="password" class="block w-full pe-16" type="password" name="password"
                    x-bind:type="showPassword ? 'text' : 'password'" required autocomplete="current-password" />
                <button type="button" x-on:click="showPassword = ! showPassword"
                    class="absolute inset-y-0 end-0 flex items-center px-3 text-xs font-medium text-slate-500 hover:text-slate-700"
                    x-text="showPassword ? 'Tutup' : 'Lihat'">
                    Lihat
                </button>
            </div>

            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Ingat Saya -->
        <div>
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" name="remember" @checked(old('remember'))
                    class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500">
                <span class="ms-2 text-sm text-slate-600">Ingat saya</span>
            </label>
        </div>

        <div class="mt-2 flex flex-col gap-3">
            <x-primary-button class="w-full justify-center py-2.5">
                Masuk
            </x-primary-button>

            @if (Route::has('register'))
                <p class="text-center text-sm text-slate-600">
                    Belum punya akun?
                    <a href="{{ route('register') }}" class="font-semibold text-indigo-600 hover:text-indigo-800">
                        Daftar Mahasiswa
                    </a>
                </p>
            @endif
        </div>
    </form>
</x-guest-layout>