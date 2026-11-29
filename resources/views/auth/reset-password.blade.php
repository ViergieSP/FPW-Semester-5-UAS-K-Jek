<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-900">Atur Ulang Password</h1>
        <p class="mt-1 text-sm text-slate-600">
            Masukkan password baru untuk akun K-JEK Anda.
        </p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="flex flex-col gap-4">
        @csrf

        <!-- Token Reset Password -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <x-input-error :messages="$errors->get('token')" class="mt-1" />

        <!-- Alamat Email -->
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Password Baru -->
        <div x-data="{ showPassword: false }">
            <x-input-label for="password" value="Password Baru" />
            <div class="relative mt-1">
                <x-text-input id="password" class="block w-full pe-16" type="password" name="password"
                    x-bind:type="showPassword ? 'text' : 'password'" required autocomplete="new-password" />
                <button type="button" x-on:click="showPassword = ! showPassword"
                    class="absolute inset-y-0 end-0 flex items-center px-3 text-xs font-medium text-slate-500 hover:text-slate-700"
                    x-text="showPassword ? 'Tutup' : 'Lihat'">
                    Lihat
                </button>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <!-- Konfirmasi Password Baru -->
        <div x-data="{ showPassword: false }">
            <x-input-label for="password_confirmation" value="Konfirmasi Password Baru" />
            <div class="relative mt-1">
                <x-text-input id="password_confirmation" class="block w-full pe-16" type="password"
                    name="password_confirmation" x-bind:type="showPassword ? 'text' : 'password'" required
                    autocomplete="new-password" />
                <button type="button" x-on:click="showPassword = ! showPassword"
                    class="absolute inset-y-0 end-0 flex items-center px-3 text-xs font-medium text-slate-500 hover:text-slate-700"
                    x-text="showPassword ? 'Tutup' : 'Lihat'">
                    Lihat
                </button>
            </div>
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="mt-2 w-full justify-center py-2.5">
            Simpan Password Baru
        </x-primary-button>
    </form>
</x-guest-layout>