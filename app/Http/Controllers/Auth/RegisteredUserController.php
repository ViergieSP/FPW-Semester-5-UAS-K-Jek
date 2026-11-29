<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Throwable;

class RegisteredUserController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'name' => Str::squish((string) $request->input('name')),
            'email' => Str::lower(trim((string) $request->input('email'))),
            'npm' => (string) preg_replace('/\s+/', '', trim((string) $request->input('npm'))),
            'phone_number' => User::normalizePhoneNumber((string) $request->input('phone_number')),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'npm' => ['required', 'string', 'regex:/^\d{8,20}$/', 'unique:'.User::class],
            'phone_number' => ['required', 'string', 'regex:/^08\d{8,13}$/'],
            'role' => ['required', 'in:customer,driver'],
            'vehicle_name' => ['exclude_unless:role,driver', 'required', 'string', 'min:3', 'max:100'],
            'license_plate' => [
                'exclude_unless:role,driver',
                'required',
                'string',
                'min:3',
                'max:20',
                'regex:/^[A-Za-z]{1,2}\s*\d{1,4}\s*[A-Za-z]{1,3}$/',
            ],
            'profile_photo' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'npm.required' => 'NPM wajib diisi.',
            'npm.regex' => 'NPM harus berupa 8 sampai 20 digit angka.',
            'npm.unique' => 'NPM ini sudah terdaftar.',
            'phone_number.required' => 'Nomor WhatsApp wajib diisi.',
            'phone_number.regex' => 'Nomor WhatsApp harus diawali 08 atau +628 dengan panjang 10–15 digit.',
            'role.required' => 'Peran pendaftaran wajib dipilih.',
            'role.in' => 'Peran yang dipilih tidak valid.',
            'vehicle_name.required' => 'Nama kendaraan wajib diisi untuk pendaftaran driver.',
            'vehicle_name.min' => 'Nama kendaraan minimal :min karakter.',
            'license_plate.required' => 'Plat nomor kendaraan wajib diisi untuk pendaftaran driver.',
            'license_plate.regex' => 'Format plat nomor tidak valid (contoh: T 1234 AB).',
            'profile_photo.required' => 'Berkas verifikasi mahasiswa wajib diunggah.',
            'profile_photo.mimes' => 'Berkas harus berformat JPG, JPEG, PNG, atau PDF.',
            'profile_photo.max' => 'Ukuran berkas maksimal 2 MB.',
            'password.required' => 'Password wajib diisi.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        try {
            $profilePath = $request->file('profile_photo')->store('profile_photos', 's3');
        } catch (Throwable $exception) {
            Log::error('Upload berkas verifikasi ke disk s3 gagal.', [
                'message' => $exception->getMessage(),
            ]);

            $profilePath = false;
        }

        // store() mengembalikan false jika storage S3 gagal atau tidak terkonfigurasi dengan throw = false.
        if ($profilePath === false) {
            Log::error('Upload berkas verifikasi ke disk s3 gagal. Periksa AWS_* di .env.');

            return back()
                ->withInput($request->except('password', 'password_confirmation', 'profile_photo'))
                ->withErrors(['profile_photo' => 'Berkas gagal diunggah. Silakan coba lagi atau hubungi admin K-JEK.']);
        }

        $isDriver = $validated['role'] === 'driver';

        try {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'npm' => $validated['npm'],
                'phone_number' => $validated['phone_number'],
                'role' => $validated['role'],
                'vehicle_name' => $isDriver ? Str::squish($validated['vehicle_name']) : null,
                'license_plate' => $isDriver ? User::normalizeLicensePlate($validated['license_plate']) : null,
                'profile_photo' => $profilePath,
                'verification_status' => 'pending',
                'password' => Hash::make($validated['password']),
            ]);
        } catch (Throwable $exception) {
            Storage::disk('s3')->delete($profilePath);

            throw $exception;
        }

        event(new Registered($user));

        Auth::login($user);

        return redirect(route('dashboard', absolute: false));
    }
}
