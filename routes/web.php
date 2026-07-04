<?php

use App\Http\Controllers\Admin\CommissionLevelController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\PackageBrowseController;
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

// Public catalog
Route::get('packages', [PackageBrowseController::class, 'index'])->name('packages.index');
Route::get('packages/{package}', [PackageBrowseController::class, 'show'])->name('packages.show');

// Admin panel
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:super_admin|admin|agent'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Package catalog (packages.manage gated).
    Route::middleware('permission:packages.manage')->group(function () {
        Route::resource('packages', PackageController::class)->except(['show']);
    });

    // Dynamic layer configuration (settings.manage gated).
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('commission-levels', [CommissionLevelController::class, 'index'])->name('commission-levels.index');
        Route::post('commission-levels', [CommissionLevelController::class, 'store'])->name('commission-levels.store');
        Route::put('commission-levels/{commissionLevel}', [CommissionLevelController::class, 'update'])->name('commission-levels.update');
        Route::delete('commission-levels/{commissionLevel}', [CommissionLevelController::class, 'destroy'])->name('commission-levels.destroy');

        Route::get('settings/layers', [SettingsController::class, 'layers'])->name('settings.layers');
        Route::put('settings/layers', [SettingsController::class, 'updateLayers'])->name('settings.layers.update');
    });
});

// Agent referral landing — /a/{code} pre-fills the sponsor on the register form.
Route::get('a/{code}', [AuthController::class, 'showRegister'])->name('referral');

// Per-agent package landing — /{code}/p/{slug}. Kept last so it never shadows named routes.
Route::get('{code}/p/{package}', [PackageBrowseController::class, 'agentShow'])->name('agent.package');
