<?php

use App\Http\Controllers\AdminBookingController;
use App\Http\Controllers\AdminCheckinController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminMatchController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\GateCheckinController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TicketingController;
use Illuminate\Support\Facades\Route;

Route::get('/', [TicketingController::class, 'index'])->name('ticketing.index');
Route::get('/stadion', [TicketingController::class, 'stadium'])->name('ticketing.stadium');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'role:supporter'])->group(function (): void {
    Route::get('/tiket', [BookingController::class, 'index'])->name('bookings.index');
    Route::post('/pemesanan', [BookingController::class, 'store'])->name('bookings.store');
    Route::get('/tiket/{bookingCode}', [BookingController::class, 'show'])->name('bookings.show');

    Route::get('/pembayaran/{bookingCode}', [PaymentController::class, 'show'])->name('payments.show');
    Route::post('/pembayaran/{bookingCode}/konfirmasi', [PaymentController::class, 'confirm'])->name('payments.confirm');
    Route::post('/pembayaran/{bookingCode}/batal', [PaymentController::class, 'cancel'])->name('payments.cancel');
});

Route::middleware(['auth', 'role:gate_officer'])
    ->prefix('gate')
    ->name('gate.')
    ->group(function (): void {
        Route::get('/checkin', [GateCheckinController::class, 'index'])->name('index');
        Route::post('/checkin', [GateCheckinController::class, 'verify'])->name('verify');
    });

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::resource('pertandingan', AdminMatchController::class)
            ->except(['show'])
            ->names('matches')
            ->parameters(['pertandingan' => 'pertandingan']);
        Route::get('/pemesanan', [AdminBookingController::class, 'index'])->name('bookings.index');
        Route::get('/check-in', [AdminCheckinController::class, 'index'])->name('checkins.index');
    });
