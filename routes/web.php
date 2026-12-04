<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\ParkingAreaController;
use App\Http\Controllers\ParkingTransactionController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleTypeController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. RUTE PUBLIK (tanpa login)
|--------------------------------------------------------------------------
*/
Route::controller(LandingController::class)->group(function () {
    Route::get('/', 'index')->name('landing');
    Route::get('/slots', 'slots')->name('landing.slots');
    Route::post('/cek-tiket', 'checkTicket')
        ->middleware('throttle:ticket-check')
        ->name('landing.check-ticket');
});

/*
|--------------------------------------------------------------------------
| 2. AUTENTIKASI (laravel/ui) - registrasi publik dimatikan
|--------------------------------------------------------------------------
*/
Auth::routes(['register' => false, 'reset' => false, 'verify' => false]);

/*
|--------------------------------------------------------------------------
| 3. SEMUA ROLE: Super Admin, Admin, Petugas
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:super_admin,admin,petugas'])->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Profil sendiri
    Route::get('profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // Transaksi parkir
    Route::prefix('transactions')
        ->name('transactions.')
        ->controller(ParkingTransactionController::class)
        ->where(['ticket' => '[0-9]+'])
        ->group(function () {
            Route::get('/', 'index')->name('index');

            Route::get('entry', 'createEntry')->name('entry.create');
            Route::post('entry', 'storeEntry')->name('entry.store');

            Route::get('exit', 'createExit')->name('exit.create');
            Route::get('{ticket}/calculate', 'calculate')->name('calculate');
            Route::post('{ticket}/exit', 'storeExit')->name('exit.store');

            Route::get('{ticket}/receipt/entry', 'entryReceipt')->name('receipt.entry');
            Route::get('{ticket}/receipt/exit', 'exitReceipt')->name('receipt.exit');

            // Khusus Super Admin (dicek lagi oleh ParkingTicketPolicy::cancel)
            Route::post('{ticket}/cancel', 'cancel')
                ->middleware('role:super_admin')
                ->name('cancel');
        });
});

/*
|--------------------------------------------------------------------------
| 4. SUPER ADMIN & ADMIN: master data, pengguna, laporan
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:super_admin,admin'])->group(function () {

    Route::resource('vehicle-types', VehicleTypeController::class)->except('show');

    Route::resource('parking-areas', ParkingAreaController::class)->except('show');
    Route::post('parking-areas/{parking_area}/recalculate', [ParkingAreaController::class, 'recalculate'])
        ->name('parking-areas.recalculate');

    // Pembatasan siapa boleh mengelola siapa ada di UserPolicy
    Route::resource('users', UserController::class)->except('show');
    Route::patch('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle');

    Route::prefix('reports')->name('reports.')->controller(ReportController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('pdf', 'pdf')->name('pdf');
        Route::get('excel', 'excel')->name('excel');
    });
});

/*
|--------------------------------------------------------------------------
| 5. KHUSUS SUPER ADMIN: pengaturan & log aktivitas
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');

    Route::get('activity-logs', [ActivityLogController::class, 'index'])->name('activity-logs.index');
});
