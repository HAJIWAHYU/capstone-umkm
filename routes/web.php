<?php

use App\Http\Controllers\ConsignmentController;
use App\Http\Controllers\DailySaleController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LapakAccessController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberDailyEarningController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductReturnController;
use App\Http\Controllers\ProfileController;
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

    Route::get('/lapaks/{lapak}', [LapakAccessController::class, 'show'])->name('lapaks.show');

    // Settlement & Payment Routes (Phase 7)
    Route::get('/settlements', [PaymentController::class, 'settlements'])->name('settlements.index');
    Route::resource('payments', PaymentController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/payments/{payment}/print', [PaymentController::class, 'print'])->name('payments.print');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
