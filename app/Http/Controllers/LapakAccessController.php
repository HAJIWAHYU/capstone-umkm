<?php

namespace App\Http\Controllers;

use App\Models\Lapak;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class LapakAccessController extends Controller
{
    /**
     * Menampilkan informasi operasional lapak tertentu dengan verifikasi otorisasi server-side.
     */
    public function show(Request $request, Lapak $lapak): View
    {
        Gate::authorize('view', $lapak);

        return view('lapaks.show', [
            'lapak' => $lapak,
            'user' => $request->user(),
        ]);
    }
}
