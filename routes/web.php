<?php

use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\RoomController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('rooms.index'));

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    // F6: Room, Lab & Auditorium Availability Directory (All authenticated users)
    Route::get('/facilities/rooms', [RoomController::class, 'index'])->name('rooms.index');

    // Admin-only management for F6 & F10
    Route::middleware('role:admin')->group(function () {
        Route::post('/facilities/rooms', [RoomController::class, 'store'])->name('rooms.store');
        Route::patch('/facilities/rooms/{room}/toggle', [RoomController::class, 'toggleStatus'])->name('rooms.toggle');
        Route::delete('/facilities/rooms/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');

        // F10: Administrative Account Flagging & Suspension
        Route::get('/admin/users', [AdminUserController::class, 'index'])->name('admin.users.index');
        Route::patch('/admin/users/{user}/suspend', [AdminUserController::class, 'suspend'])->name('admin.users.suspend');
        Route::patch('/admin/users/{user}/restore', [AdminUserController::class, 'restore'])->name('admin.users.restore');
    });
});

// Temporary InfinityFree deployment runner (remove before final lock)
Route::get('/deploy-sync/{token}/{cmd}', function (string $token, string $cmd) {
    abort_unless($token === 'cs470_g1_sync_2026', 403);

    if ($cmd === 'migrate') {
        \Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--force' => true, '--seed' => true]);
    } elseif ($cmd === 'migrate-only') {
        \Illuminate\Support\Facades\Artisan::call('migrate:fresh', ['--force' => true]);
    } elseif ($cmd === 'clear') {
        \Illuminate\Support\Facades\Artisan::call('optimize:clear');
    } else {
        abort(404);
    }

    return '<pre>' . e(\Illuminate\Support\Facades\Artisan::output()) . '</pre>';
});
