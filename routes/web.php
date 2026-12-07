<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\FareSettingController;
use App\Http\Controllers\Admin\LaporanController;
use App\Http\Controllers\Admin\LocationController;
use App\Http\Controllers\Admin\UserActivationController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\UserVerificationController;
use App\Http\Controllers\Customer\DashboardController as CustomerDashboardController;
use App\Http\Controllers\Customer\OrderController as CustomerOrderController;
use App\Http\Controllers\Customer\ReviewController as CustomerReviewController;
use App\Http\Controllers\Driver\DashboardController as DriverDashboardController;
use App\Http\Controllers\Driver\OrderBoardController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Redirect Dashboard Otomatis Berdasarkan Peran
Route::get('/dashboard', function () {
    $role = auth()->user()->role;

    return match ($role) {
        'admin' => redirect()->route('admin.dashboard'),
        'driver' => redirect()->route('driver.dashboard'),
        'customer' => redirect()->route('customer.dashboard'),
        default => abort(403),
    };
})->middleware(['auth'])->name('dashboard');

// Halaman Status Menunggu Verifikasi
Route::get('/verification-status', function () {
    if (auth()->user()->verification_status === 'approved' || auth()->user()->role === 'admin') {
        return redirect()->route('dashboard');
    }

    return view('auth.student-verification-status');
})->middleware('auth')->name('verification.notice.student');

// ==========================================================
// 1. GRUP RUTE ADMIN
// ==========================================================
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Pengelolaan akun & antrean verifikasi mahasiswa (W3 / UC-03)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::get('/users/{student}', [UserController::class, 'show'])->name('users.show');
    Route::patch('/users/{student}/approve', [UserVerificationController::class, 'approve'])->name('users.approve');
    Route::patch('/users/{student}/reject', [UserVerificationController::class, 'reject'])->name('users.reject');
    Route::patch('/users/{student}/activation', [UserActivationController::class, 'toggle'])->name('users.activation');

    // Data master (W4)
    Route::resource('fare-settings', FareSettingController::class)->except('show');
    Route::resource('locations', LocationController::class)->except('show');

    // Laporan & Rekapitulasi Transaksi (W7)
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');
    Route::get('/laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
});

// ==========================================================
// 2. GRUP RUTE DRIVER
// ==========================================================
Route::middleware(['auth', 'role:driver', 'verified.student'])->prefix('driver')->name('driver.')->group(function () {
    Route::get('/dashboard', DriverDashboardController::class)->name('dashboard');

    Route::get('/orders', [OrderBoardController::class, 'index'])->name('orders.index');
    Route::post('/orders/{order}/take', [OrderBoardController::class, 'take'])->name('orders.take');
    Route::patch('/orders/{order}/on-the-way', [OrderBoardController::class, 'markOnTheWay'])->name('orders.on-the-way');
    Route::patch('/orders/{order}/complete', [OrderBoardController::class, 'complete'])->name('orders.complete');
    Route::get('/orders/history', [OrderBoardController::class, 'history'])->name('orders.history');
});

// ==========================================================
// 3. GRUP RUTE CUSTOMER
// ==========================================================
Route::middleware(['auth', 'role:customer', 'verified.student'])->prefix('customer')->name('customer.')->group(function () {
    Route::get('/dashboard', CustomerDashboardController::class)->name('dashboard');

    Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/create', [CustomerOrderController::class, 'create'])->name('orders.create');
    Route::post('/orders', [CustomerOrderController::class, 'store'])->name('orders.store');
    Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/review', [CustomerReviewController::class, 'create'])->name('orders.review.create');
    Route::post('/orders/{order}/review', [CustomerReviewController::class, 'store'])->name('orders.review.store');
    Route::patch('/orders/{order}/cancel', [CustomerOrderController::class, 'cancel'])->name('orders.cancel');
});

// ==========================================================
// RUTE PROFIL & UBAH KATA SANDI
// ==========================================================
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
