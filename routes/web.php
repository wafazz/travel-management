<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Auth\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'));

// Auth
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register']);
});
Route::post('logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Agent referral landing — /a/{code} pre-fills the sponsor on the register form.
Route::get('a/{code}', [AuthController::class, 'showRegister'])->name('referral');

// Admin panel
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:super_admin|admin|agent'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
});
