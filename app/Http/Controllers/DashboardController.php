<?php

namespace App\Http\Controllers;

use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Dispatcher utama: Mengarahkan user ke dashboard sesuai role yang sah.
     */
    public function index(Request $request): RedirectResponse
    {
        $user = $request->user();

        return match ($user->role?->name) {
            Role::OWNER => redirect()->route('owner.dashboard'),
            Role::ADMIN_BASE => redirect()->route('admin-base.dashboard'),
            Role::ADMIN_LAPAK => redirect()->route('admin-lapak.dashboard'),
            Role::MEMBER => redirect()->route('member.dashboard'),
            default => redirect()->route('login'),
        };
    }

    /**
     * Dashboard untuk OWNER.
     */
    public function owner(Request $request): View
    {
        $user = $request->user();

        return view('dashboards.owner', [
            'user' => $user,
        ]);
    }

    /**
     * Dashboard untuk ADMIN_BASE.
     */
    public function adminBase(Request $request): View
    {
        $user = $request->user();

        return view('dashboards.admin-base', [
            'user' => $user,
        ]);
    }

    /**
     * Dashboard untuk ADMIN_LAPAK.
     */
    public function adminLapak(Request $request): View
    {
        $user = $request->user();
        $activeLapaks = $user->getActiveAssignedLapaks()->get();

        return view('dashboards.admin-lapak', [
            'user' => $user,
            'activeLapaks' => $activeLapaks,
        ]);
    }

    /**
     * Dashboard untuk MEMBER.
     */
    public function member(Request $request): View
    {
        $user = $request->user();
        // Identitas anggota diperoleh secara ketat dari relasi akun terautentikasi
        $member = $user->member;

        return view('dashboards.member', [
            'user' => $user,
            'member' => $member,
        ]);
    }
}
