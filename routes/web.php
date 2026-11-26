<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\HotelController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HotelController::class, 'home'])->name('home');
Route::get('/hotel/{hotel}', [HotelController::class, 'showHotel'])->name('hotel.show');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware('auth')->group(function () {
    Route::post('/booking/{kamar}', [HotelController::class, 'storeBooking'])->name('booking.store');
    Route::patch('/booking/{booking}/batal', [HotelController::class, 'cancelBooking'])->name('booking.cancel');
    Route::patch('/booking/{booking}/checkout', [HotelController::class, 'checkoutBooking'])->name('booking.checkout');
    Route::get('/booking/{booking}/bukti', [HotelController::class, 'bookingReceipt'])->name('booking.receipt');
});

Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/dashboard', [HotelController::class, 'adminDashboard'])->name('admin.dashboard');
    Route::get('/booking', [HotelController::class, 'adminBooking'])->name('admin.booking.index');
    Route::get('/hotel', [HotelController::class, 'adminHotel'])->name('admin.hotel.index');
    Route::get('/kamar', [HotelController::class, 'adminKamar'])->name('admin.kamar.index');
    Route::post('/hotel', [HotelController::class, 'storeHotel'])->name('admin.hotel.store');
    Route::get('/hotel/{hotel}/edit', [HotelController::class, 'editHotel'])->name('admin.hotel.edit');
    Route::patch('/hotel/{hotel}', [HotelController::class, 'updateHotel'])->name('admin.hotel.update');
    Route::post('/kamar', [HotelController::class, 'storeKamar'])->name('admin.kamar.store');
    Route::get('/kamar/{kamar}/edit', [HotelController::class, 'editKamar'])->name('admin.kamar.edit');
    Route::patch('/kamar/{kamar}', [HotelController::class, 'updateKamar'])->name('admin.kamar.update');
    Route::delete('/kamar/{kamar}', [HotelController::class, 'destroyKamar'])->name('admin.kamar.destroy');
    Route::patch('/booking/{booking}', [HotelController::class, 'updateBookingStatus'])->name('admin.booking.update');
});
