<?php

use App\Http\Controllers\Admin\AgentController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\CommissionController;
use App\Http\Controllers\Admin\CommissionLevelController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KycController;
use App\Http\Controllers\Admin\MarketingController;
use App\Http\Controllers\Admin\NotificationController;
use App\Http\Controllers\Admin\PackageController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\WalletController;
use App\Http\Controllers\Admin\WithdrawalController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\PackageBrowseController;
use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome', [
        'packages' => \App\Models\Package::active()->latest()->take(8)->get(),
        'stats' => [
            'packages' => \App\Models\Package::active()->count(),
            'agents' => \App\Models\Agent::where('status', 'active')->count(),
            'bookings' => \App\Models\Booking::count(),
            'destinations' => \App\Models\Package::active()->distinct('type')->count('type'),
        ],
    ]);
});

// Auth
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:6,1');
    Route::get('register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('register', [AuthController::class, 'register']);
});
Route::post('logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Two-factor challenge (after login, before the 2fa gate — no '2fa' middleware here).
Route::middleware('auth')->group(function () {
    Route::get('2fa/challenge', [TwoFactorController::class, 'challenge'])->name('2fa.challenge');
    Route::post('2fa/challenge', [TwoFactorController::class, 'verify'])->middleware('throttle:6,1')->name('2fa.verify');
});

// Public catalog
Route::get('packages', [PackageBrowseController::class, 'index'])->name('packages.index');
Route::get('packages/{package}', [PackageBrowseController::class, 'show'])->name('packages.show');

// Checkout
Route::get('checkout/{package}', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('checkout/{package}', [CheckoutController::class, 'store'])->name('checkout.store');
Route::get('confirmation/{ref}', [CheckoutController::class, 'confirmation'])->name('checkout.confirmation');

// Payment
Route::get('pay/{ref}', [PaymentController::class, 'pay'])->name('pay.show');
Route::post('pay/{ref}/manual', [PaymentController::class, 'manual'])->name('pay.manual');
Route::post('pay/{ref}/online', [PaymentController::class, 'online'])->name('pay.online');
Route::get('pay/stub/{attempt}', [PaymentController::class, 'stub'])->name('pay.stub');
Route::match(['get', 'post'], 'pay/callback/{attempt}', [PaymentController::class, 'callback'])->name('pay.callback');

// Admin panel
Route::prefix('admin')->name('admin.')->middleware(['auth', '2fa', 'role:super_admin|admin|agent'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Account security / two-factor.
    Route::get('security', [TwoFactorController::class, 'settings'])->name('security');
    Route::get('security/2fa/setup', [TwoFactorController::class, 'setup'])->name('security.2fa.setup');
    Route::post('security/2fa/enable', [TwoFactorController::class, 'enable'])->name('security.2fa.enable');
    Route::post('security/2fa/disable', [TwoFactorController::class, 'disable'])->name('security.2fa.disable');

    // Agents — tree is viewable by any agent (own subtree); list/KYC gated by agents.manage.
    Route::get('agents/tree', [AgentController::class, 'tree'])->name('agents.tree');
    Route::middleware('permission:agents.manage')->group(function () {
        Route::get('agents', [AgentController::class, 'index'])->name('agents.index');
        Route::post('agents/{agent}/kyc', [AgentController::class, 'approveKyc'])->name('agents.kyc');
    });

    // Notifications (own).
    Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');
    Route::get('notifications/{id}/read', [NotificationController::class, 'read'])->name('notifications.read');

    // Agent marketing tools + KYC submission.
    Route::get('marketing', [MarketingController::class, 'index'])->name('marketing.index');
    Route::get('kyc', [KycController::class, 'show'])->name('kyc.show');
    Route::post('kyc', [KycController::class, 'submit'])->name('kyc.submit');

    // KYC review queue (agents.manage gated).
    Route::middleware('permission:agents.manage')->group(function () {
        Route::get('kyc/review', [KycController::class, 'review'])->name('kyc.review');
        Route::post('kyc/{agent}/approve', [KycController::class, 'approve'])->name('kyc.approve');
        Route::post('kyc/{agent}/reject', [KycController::class, 'reject'])->name('kyc.reject');
    });

    // Package catalog (packages.manage gated).
    Route::middleware('permission:packages.manage')->group(function () {
        Route::resource('packages', PackageController::class)->except(['show']);
    });

    // Bookings (bookings.manage gated).
    Route::middleware('permission:bookings.manage')->group(function () {
        Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::post('bookings/{booking}/transition', [BookingController::class, 'transition'])->name('bookings.transition');
        Route::post('bookings/{booking}/payments', [BookingController::class, 'recordPayment'])->name('bookings.payments');
        Route::post('attempts/{attempt}/verify', [BookingController::class, 'verifyAttempt'])->name('attempts.verify');
        Route::post('attempts/{attempt}/reject', [BookingController::class, 'rejectAttempt'])->name('attempts.reject');
        Route::get('bookings/{booking}/receipt', [BookingController::class, 'receipt'])->name('bookings.receipt');
    });

    // Commission runs — view gated by commission.view, promote by commission.adjust (KPDN gate).
    Route::middleware('permission:commission.view')->group(function () {
        Route::get('commissions', [CommissionController::class, 'index'])->name('commissions.index');
        Route::get('commissions/{commission}', [CommissionController::class, 'show'])->name('commissions.show');
    });
    Route::post('commissions/{commission}/promote', [CommissionController::class, 'promote'])
        ->middleware('permission:commission.adjust')->name('commissions.promote');

    // Dynamic layer configuration (settings.manage gated).
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('commission-levels', [CommissionLevelController::class, 'index'])->name('commission-levels.index');
        Route::post('commission-levels', [CommissionLevelController::class, 'store'])->name('commission-levels.store');
        Route::put('commission-levels/{commissionLevel}', [CommissionLevelController::class, 'update'])->name('commission-levels.update');
        Route::delete('commission-levels/{commissionLevel}', [CommissionLevelController::class, 'destroy'])->name('commission-levels.destroy');

        Route::get('settings/layers', [SettingsController::class, 'layers'])->name('settings.layers');
        Route::put('settings/layers', [SettingsController::class, 'updateLayers'])->name('settings.layers.update');
    });

    // Agent's own wallet + withdrawal request.
    Route::get('wallet', [WalletController::class, 'index'])->name('wallet.index');
    Route::post('wallet/withdraw', [WalletController::class, 'requestWithdrawal'])->name('wallet.withdraw');
    Route::get('wallet/statement', [WalletController::class, 'statement'])->name('wallet.statement');

    // Withdrawal approval queue (withdrawals.manage gated).
    Route::middleware('permission:withdrawals.manage')->group(function () {
        Route::get('withdrawals', [WithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::post('withdrawals/{withdrawal}/approve', [WithdrawalController::class, 'approve'])->name('withdrawals.approve');
        Route::post('withdrawals/{withdrawal}/paid', [WithdrawalController::class, 'markPaid'])->name('withdrawals.paid');
        Route::post('withdrawals/{withdrawal}/reject', [WithdrawalController::class, 'reject'])->name('withdrawals.reject');
    });
});

// Agent referral landing — /a/{code} pre-fills the sponsor on the register form.
Route::get('a/{code}', [AuthController::class, 'showRegister'])->name('referral');

// Per-agent package landing — /{code}/p/{slug}. Kept last so it never shadows named routes.
Route::get('{code}/p/{package}', [PackageBrowseController::class, 'agentShow'])->name('agent.package');
