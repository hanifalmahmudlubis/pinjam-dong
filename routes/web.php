<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AssetController;
use App\Http\Controllers\BoardController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/masuk', [SessionController::class, 'create'])->name('login');
    Route::post('/masuk', [SessionController::class, 'store']);
});

Route::middleware(['auth', 'auth.session', 'active'])->group(function () {
    Route::post('/keluar', [SessionController::class, 'destroy'])->name('logout');

    Route::get('/', BoardController::class)->name('board');

    Route::get('/kalender', [CalendarController::class, 'index'])->name('calendar');
    Route::get('/kalender/data', [CalendarController::class, 'events'])->name('calendar.events');
    Route::get('/ketersediaan', [CalendarController::class, 'availability'])->name('availability');

    Route::controller(BookingController::class)->prefix('pinjaman')->name('bookings.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/baru', 'create')->name('create');
        Route::post('/', 'store')->name('store');
        Route::get('/{booking}', 'show')->name('show');
        Route::post('/{booking}/setujui', 'approve')->name('approve');
        Route::post('/{booking}/tolak', 'reject')->name('reject');
        Route::post('/{booking}/batalkan', 'cancel')->name('cancel');
        Route::post('/{booking}/serahkan', 'checkOut')->name('checkout');
        Route::post('/{booking}/terima', 'receive')->name('receive');
    });

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/terbaca', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'open'])->name('notifications.open');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile');
    Route::put('/profil/sandi', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/persetujuan', ApprovalController::class)->middleware('can:staff')->name('approvals');

    Route::get('/aset', [AssetController::class, 'index'])->name('assets.index');

    Route::middleware('can:admin')->group(function () {
        Route::get('/aset/baru', [AssetController::class, 'create'])->name('assets.create');
        Route::post('/aset', [AssetController::class, 'store'])->name('assets.store');
        Route::get('/aset/{asset}/ubah', [AssetController::class, 'edit'])->name('assets.edit');
        Route::put('/aset/{asset}', [AssetController::class, 'update'])->name('assets.update');

        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::get('/pengguna/baru', [UserController::class, 'create'])->name('users.create');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::get('/pengguna/{user}/ubah', [UserController::class, 'edit'])->name('users.edit');
        Route::put('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');

        Route::get('/laporan', [ReportController::class, 'index'])->name('reports');
        Route::get('/laporan/csv', [ReportController::class, 'csv'])->name('reports.csv');
    });
});
