<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LapakAccessController;
use App\Http\Controllers\MemberAccessController;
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
    Route::get('/lapaks/{lapak}', [LapakAccessController::class, 'show'])->name('lapaks.show');
    Route::get('/members/{member}', [MemberAccessController::class, 'show'])->name('members.show');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
