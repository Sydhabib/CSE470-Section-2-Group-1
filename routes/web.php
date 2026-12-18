<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\RoomBookingController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

Route::get('/', [LandingController::class, 'index'])->name('landing');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/facilities/rooms', [RoomController::class, 'index'])->name('rooms.index');
    Route::get('/facilities/bookings', [RoomBookingController::class, 'index'])->name('bookings.index');
    Route::post('/facilities/bookings', [RoomBookingController::class, 'store'])->name('bookings.store');
    Route::patch('/facilities/bookings/{booking}/cancel', [RoomBookingController::class, 'cancel'])->name('bookings.cancel');

    Route::middleware('role:admin')->group(function () {
        Route::post('/facilities/rooms', [RoomController::class, 'store'])->name('rooms.store');
        Route::patch('/facilities/rooms/{room}/toggle', [RoomController::class, 'toggleStatus'])->name('rooms.toggle');
        Route::delete('/facilities/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');
        Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
        Route::patch('/admin/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('admin.users.suspend');
        Route::patch('/admin/users/{user}/restore', [AdminUserController::class, 'restore'])->name('admin.users.restore');
    });
});