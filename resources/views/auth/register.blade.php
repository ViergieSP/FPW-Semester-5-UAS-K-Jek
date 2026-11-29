<x-guest-layout>
    <div class="mb-6">
        <h1 class="text-xl font-bold text-slate-900">Daftar Akun K-JEK</h1>
        <p class="mt-1 text-sm text-slate-600">
            Lengkapi data mahasiswa dan unggah berkas verifikasi. Akun akan ditinjau oleh admin sebelum dapat digunakan.
        </p>
    </div>

    <form method="POST" action="{{ route('register') }}" enctype="multipart/form-data" class="flex flex-col gap-4"
        x-data="{ role: @js(old('role', 'customer')) }">
        @csrf

        <!-- Nama Lengkap -->
        <div>
            <x-input-label for="name" value="Nama Lengkap" />
            <x-text-input id="name" class="mt-1 block w-full" type="text" name="name" :value="old('name')"
                placeholder="Contoh: Siti Rahmawati" required autofocus autocomplete="name" />
            <x-input-error :messages="$errors->get('name')" class="mt-2" />
        </div>

        <!-- NPM -->
        <div>
            <x-input-label for="npm" value="NPM (Nomor Pokok Mahasiswa)" />
            <x-text-input id="npm" class="mt-1 block w-full" type="text" inputmode="numeric" name="npm"
                :value="old('npm')" placeholder="Contoh: 2410631170001" required />
            <x-input-error :messages="$errors->get('npm')" class="mt-2" />
        </div>

        <!-- Nomor WhatsApp -->
        <div>
            <x-input-label for="phone_number" value="Nomor WhatsApp Aktif" />
            <x-text-input id="phone_number" class="mt-1 block w-full" type="tel" inputmode="tel" name="phone_number"
                :value="old('phone_number')" placeholder="Contoh: 081234567890" required autocomplete="tel" />
            <x-input-error :messages="$errors->get('phone_number')" class="mt-2" />
        </div>

        <!-- Email -->
        <div>
            <x-input-label for="email" value="Email" />
            <x-text-input id="email" class="mt-1 block w-full" type="email" name="email" :value="old('email')"
                placeholder="nama@student.unsika.ac.id" required autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <!-- Daftar Sebagai -->
        <div>
            <x-input-label for="role" value="Daftar Sebagai" />
            <select id="role" name="role" x-model="role"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
                required>
                <option value="customer" @selected(old('role', 'customer') === 'customer')>
                    Customer (Penumpang / Pemesan)
                </option>
                <option value="driver" @selected(old('role') === 'driver')>
                    Driver (Pengemudi Ojek Mahasiswa)
                </option>
            </select>
            <x-input-error :messages="$errors->get('role')" class="mt-2" />
        </div>

        <!-- Data Kendaraan Khusus Driver -->
        <div x-show="role === 'driver'" style="{{ old('role') === 'driver' ? '' : 'display: none;' }}"
            class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div>
                <x-input-label for="vehicle_name" value="Nama Kendaraan" />
                <x-text-input id="vehicle_name" class="mt-1 block w-full" type="text" name="vehicle_name"
                    :value="old('vehicle_name')" placeholder="Contoh: Honda Vario 125 / Yamaha NMAX"
                    x-bind:required="role === 'driver'" x-bind:disabled="role !== 'driver'" />
                <x-input-error :messages="$errors->get('vehicle_name')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="license_plate" value="Plat Nomor Kendaraan" />
                <x-text-input id="license_plate" class="mt-1 block w-full uppercase" type="text" name="license_plate"
                    :value="old('license_plate')" placeholder="Contoh: T 1234 AB" x-bind:required="role === 'driver'"
                    x-bind:disabled="role !== 'driver'" />
                <x-input-error :messages="$errors->get('license_plate')" class="mt-2" />
            </div>
        </div>

        <!-- Upload Berkas Verifikasi -->
        <div x-data="{
                previewUrl: null,
                fileName: '',
                fileSize: '',
                sizeError: '',
                isImage: false,
                isPdf: false,
                handleFileChange(event) {
                    const file = event.target.files[0];

                    if (this.previewUrl) {
                        URL.revokeObjectURL(this.previewUrl);
                        this.previewUrl = null;
                    }

                    this.sizeError = '';

                    if (! file) {
                        this.fileName = '';
                        this.fileSize = '';
                        this.isImage = false;
                        this.isPdf = false;
                        return;
                    }

                    if (file.size > 2 * 1024 * 1024) {
                        this.sizeError = 'Ukuran berkas melebihi batas maksimal 2 MB.';
                        event.target.value = '';
                        this.fileName = '';
                        this.fileSize = '';
                        this.isImage = false;
                        this.isPdf = false;
                        return;
                    }

                    this.fileName = file.name;
                    this.fileSize = file.size >= 1048576
                        ? (file.size / 1048576).toFixed(2) + ' MB'
                        : Math.ceil(file.size / 1024) + ' KB';
                    this.isImage = file.type.startsWith('image/') || /\.(jpe?g|png)$/i.test(file.name);
                    this.isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);

                    if (this.isImage) {
                        this.previewUrl = URL.createObjectURL(file);
                    }
                },
                clearFile() {
                    if (this.previewUrl) {
                        URL.revokeObjectURL(this.previewUrl);
                        this.previewUrl = null;
                    }
                    this.$refs.photoInput.value = '';
                    this.fileName = '';
                    this.fileSize = '';
                    this.sizeError = '';
                    this.isImage = false;
                    this.isPdf = false;
                }
            }">
            <x-input-label for="profile_photo" value="Upload Berkas Verifikasi / Foto KTM (JPG/PNG/PDF, Maks. 2MB)" />
            <input id="profile_photo" x-ref="photoInput" type="file" name="profile_photo" accept=".jpg,.jpeg,.png,.pdf"
                x-on:change="handleFileChange($event)"
                class="mt-1 block w-full cursor-pointer rounded-lg border border-gray-300 bg-gray-50 p-2 text-sm text-gray-900"
                required />

            <p x-show="sizeError" style="display: none;" x-text="sizeError" class="mt-2 text-sm text-red-600"></p>

            @if ($errors->any() && !$errors->has('profile_photo'))
                <p class="mt-1 text-xs text-amber-700">
                    Mohon pilih ulang berkas verifikasi Anda sebelum mengirim formulir kembali.
                </p>
            @endif

            <!-- Preview Gambar -->
            <div x-show="isImage && previewUrl" style="display: none;"
                class="mt-3 flex flex-col gap-2 rounded-lg border border-gray-200 bg-gray-50 p-3">
                <div class="flex items-center justify-between gap-2 text-xs text-gray-600">
                    <span class="truncate font-medium" x-text="fileName"></span>
                    <div class="flex shrink-0 items-center gap-2">
                        <span x-text="fileSize"></span>
                        <button type="button" x-on:click="clearFile()"
                            class="font-semibold text-red-600 hover:text-red-700">
                            Hapus
                        </button>
                    </div>
                </div>
                <img x-bind:src="previewUrl" alt="Preview berkas verifikasi"
                    class="max-h-56 w-full rounded-md border border-gray-200 bg-white object-contain" />
            </div>

            <!-- Info File PDF -->
            <div x-show="isPdf" style="display: none;"
                class="mt-3 flex items-center justify-between gap-3 rounded-lg border border-gray-200 bg-gray-50 p-3 text-xs text-gray-700">
                <div class="flex min-w-0 items-center gap-2">
                    <span class="rounded bg-red-100 px-2 py-0.5 font-bold text-red-700">PDF</span>
                    <span class="truncate font-medium" x-text="fileName"></span>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <span class="text-gray-500" x-text="fileSize"></span>
                    <button type="button" x-on:click="clearFile()"
                        class="font-semibold text-red-600 hover:text-red-700">
                        Hapus
                    </button>
                </div>
            </div>

            <x-input-error :messages="$errors->get('profile_photo')" class="mt-2" />
        </div>

        <!-- Password -->
        <div x-data="{ showPassword: false }">
            <x-input-label for="password" value="Password" />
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

        <!-- Konfirmasi Password -->
        <div x-data="{ showPassword: false }">
            <x-input-label for="password_confirmation" value="Konfirmasi Password" />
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

        <div class="mt-2 flex flex-col gap-3">
            <x-primary-button class="w-full justify-center py-2.5">
                Daftar K-JEK
            </x-primary-button>

            <p class="text-center text-sm text-slate-600">
                Sudah punya akun?
                <a class="font-semibold text-indigo-600 hover:text-indigo-800" href="{{ route('login') }}">
                    Masuk
                </a>
            </p>
        </div>
    </form>
</x-guest-layout>