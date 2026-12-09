<?php

use App\Http\Controllers\{AdminSessionController, AuthController, BookingController, CatalogController, DashboardController};
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');
Route::get('/sessions', [CatalogController::class, 'index'])->name('sessions.index');
Route::get('/sessions/{gameSession}', [CatalogController::class, 'show'])->name('sessions.show');
Route::get('/sessions/{gameSession}/image', [CatalogController::class, 'image'])->name('sessions.image');
Route::view('/squad-calculator', 'tools.squad-calculator')->name('tools.squad');
Route::view('/arma-friend', 'tools.arma-friend')->name('tools.arma');

Route::middleware('guest')->group(function () {
    Route::view('/login', 'auth.login')->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1');
    Route::view('/register', 'auth.register')->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:8,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::post('/sessions/{gameSession}/bookings', [BookingController::class, 'store'])->name('bookings.store');
    Route::delete('/sessions/{gameSession}/bookings', [BookingController::class, 'destroy'])->name('bookings.destroy');

    Route::prefix('admin')->name('admin.')->middleware('can:admin')->group(function () {
        Route::resource('sessions', AdminSessionController::class)->except('show')->parameters(['sessions' => 'gameSession']);
        Route::patch('sessions/{gameSession}/publish', [AdminSessionController::class, 'publish'])->name('sessions.publish');
        Route::patch('sessions/{gameSession}/archive', [AdminSessionController::class, 'archive'])->name('sessions.archive');
        Route::get('sessions/{gameSession}/bookings', [AdminSessionController::class, 'bookings'])->name('sessions.bookings');
    });
});
