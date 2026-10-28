<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MemberAccessController extends Controller
{
    /**
     * Menampilkan data transparansi member dengan verifikasi otorisasi server-side (anti-IDOR).
     */
    public function show(Request $request, Member $member): View
    {
        Gate::authorize('view', $member);

        return view('members.show', [
            'member' => $member,
            'user' => $request->user(),
        ]);
    }
}
