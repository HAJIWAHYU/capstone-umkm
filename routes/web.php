<?php

use App\Http\Controllers\ConsignmentController;
use App\Http\Controllers\DailySaleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LapakController;
use App\Http\Controllers\MemberAccountController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberDailyEarningController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReturnController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ShippingTariffController;
use App\Models\Role;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Central dashboard route: automatically dispatches to role-specific dashboard
Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth'])
    ->name('dashboard');

// Protected role-based dashboard routes
Route::middleware(['auth', 'role:'.Role::OWNER])->group(function () {
    Route::get('/owner/dashboard', [DashboardController::class, 'owner'])->name('owner.dashboard');
});

Route::middleware(['auth', 'role:'.Role::ADMIN_BASE])->group(function () {
    Route::get('/admin-base/dashboard', [DashboardController::class, 'adminBase'])->name('admin-base.dashboard');
});

Route::middleware(['auth', 'role:'.Role::ADMIN_LAPAK])->group(function () {
    Route::get('/admin-lapak/dashboard', [DashboardController::class, 'adminLapak'])->name('admin-lapak.dashboard');
});

Route::middleware(['auth', 'role:'.Role::MEMBER])->group(function () {
    Route::get('/member/dashboard', [DashboardController::class, 'member'])->name('member.dashboard');
});
// Server-side policy-protected access routes (anti-IDOR & lapak assignment verification)
Route::middleware('auth')->group(function () {
    Route::resource('members', MemberController::class);
    Route::post('/members/{member}/approve', [MemberController::class, 'approve'])->name('members.approve');
    Route::resource('products', ProductController::class);
    Route::resource('consignments', ConsignmentController::class)->only(['index', 'create', 'store', 'show']);
    Route::resource('daily-sales', DailySaleController::class)->only(['index', 'create', 'store', 'show']);
    Route::resource('returns', ProductReturnController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/returns/{return}/receive', [ProductReturnController::class, 'receive'])->name('returns.receive');
    Route::post('/returns/{return}/cancel', [ProductReturnController::class, 'cancel'])->name('returns.cancel');
    Route::post('/returns/{return}/complete', [ProductReturnController::class, 'complete'])->name('returns.complete');

    Route::get('/member-daily-earnings', [MemberDailyEarningController::class, 'index'])->name('member-daily-earnings.index');
    Route::post('/member-daily-earnings/generate', [MemberDailyEarningController::class, 'generate'])->name('member-daily-earnings.generate');
    Route::post('/daily-sales/{dailySale}/generate-earnings', [MemberDailyEarningController::class, 'generateFromDailySale'])->name('daily-sales.generate-earnings');
    Route::get('/member-daily-earnings/{memberDailyEarning}', [MemberDailyEarningController::class, 'show'])->name('member-daily-earnings.show');
    Route::post('/member-daily-earnings/{memberDailyEarning}/recalculate', [MemberDailyEarningController::class, 'recalculate'])->name('member-daily-earnings.recalculate');

    Route::resource('lapaks', LapakController::class);
    Route::post('/lapaks/{lapak}/admins', [LapakController::class, 'storeAdmin'])->name('lapaks.admins.store');
    Route::patch('/lapaks/{lapak}/admins/{userLapak}/toggle', [LapakController::class, 'toggleAdminAssignment'])->name('lapaks.admins.toggle');
    Route::patch('/lapaks/{lapak}/admins/{user}/password', [LapakController::class, 'resetAdminPassword'])->name('lapaks.admins.password');

    // Persetujuan & Penautan Akun Member + Pengaturan Tarif Ongkir (Owner & Admin Base)
    Route::middleware('role:'.Role::OWNER.','.Role::ADMIN_BASE)->group(function () {
        Route::get('/member-accounts', [MemberAccountController::class, 'index'])->name('member-accounts.index');
        Route::post('/member-accounts/{user}/approve', [MemberAccountController::class, 'approve'])->name('member-accounts.approve');
        Route::post('/member-accounts/{user}/unlink', [MemberAccountController::class, 'unlink'])->name('member-accounts.unlink');
        Route::patch('/member-accounts/{user}/toggle-active', [MemberAccountController::class, 'toggleActive'])->name('member-accounts.toggle-active');
        Route::patch('/member-accounts/{user}/password', [MemberAccountController::class, 'resetPassword'])->name('member-accounts.password');

        Route::get('/shipping-tariffs', [ShippingTariffController::class, 'index'])->name('shipping-tariffs.index');
        Route::post('/shipping-tariffs', [ShippingTariffController::class, 'store'])->name('shipping-tariffs.store');
        Route::put('/shipping-tariffs/{shippingTariff}', [ShippingTariffController::class, 'update'])->name('shipping-tariffs.update');
        Route::delete('/shipping-tariffs/{shippingTariff}', [ShippingTariffController::class, 'destroy'])->name('shipping-tariffs.destroy');
    });

    // Settlement & Payment Routes (Phase 7)
    Route::get('/settlements', [PaymentController::class, 'settlements'])->name('settlements.index');
    Route::resource('payments', PaymentController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/payments/{payment}/print', [PaymentController::class, 'print'])->name('payments.print');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
