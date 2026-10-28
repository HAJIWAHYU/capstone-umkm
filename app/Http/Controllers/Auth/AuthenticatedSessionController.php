<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $user = Auth::user();

        $targetRoute = match ($user?->role?->name) {
            \App\Models\Role::OWNER => route('owner.dashboard', absolute: false),
            \App\Models\Role::ADMIN_BASE => route('admin-base.dashboard', absolute: false),
            \App\Models\Role::ADMIN_LAPAK => route('admin-lapak.dashboard', absolute: false),
            \App\Models\Role::MEMBER => route('member.dashboard', absolute: false),
            default => route('dashboard', absolute: false),
        };

        return redirect()->intended($targetRoute);
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
