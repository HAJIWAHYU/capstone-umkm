<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLapakAdminRequest;
use App\Http\Requests\StoreLapakRequest;
use App\Http\Requests\UpdateLapakRequest;
use App\Models\Lapak;
use App\Models\Role;
use App\Models\User;
use App\Models\UserLapak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LapakController extends Controller
{
    /**
     * Menampilkan daftar seluruh lapak beserta admin yang bertugas.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Lapak::class);

        $query = Lapak::query()->with([
            'userLapaks' => fn ($q) => $q->where('is_active', true)->with('user'),
        ]);

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('lapak_name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $lapaks = $query->orderBy('lapak_name')->paginate(10)->withQueryString();

        return view('lapaks.index', [
            'lapaks' => $lapaks,
            'search' => $search,
        ]);
    }

    /**
     * Menampilkan formulir penambahan lapak baru (opsional sekaligus akun admin lapak).
     */
    public function create(): View
    {
        Gate::authorize('create', Lapak::class);

        return view('lapaks.create');
    }

    /**
     * Menyimpan lapak baru dan opsional membuat akun admin lapak + penugasannya.
     */
    public function store(StoreLapakRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $lapak = DB::transaction(function () use ($request, $validated): Lapak {
            $lapak = Lapak::create([
                'lapak_name' => $validated['lapak_name'],
                'address' => $validated['address'] ?? null,
                'use_shipping' => $request->boolean('use_shipping', false),
                'allow_direct_consignment' => $request->boolean('allow_direct_consignment', false),
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ($request->boolean('create_admin')) {
                $adminLapakRole = Role::where('name', Role::ADMIN_LAPAK)->firstOrFail();

                $adminUser = User::create([
                    'role_id' => $adminLapakRole->id,
                    'name' => $validated['admin_name'],
                    'email' => $validated['admin_email'],
                    'password' => $validated['admin_password'],
                    'is_active' => true,
                ]);

                UserLapak::create([
                    'user_id' => $adminUser->id,
                    'lapak_id' => $lapak->id,
                    'start_date' => $validated['start_date'] ?: now()->toDateString(),
                    'end_date' => $validated['end_date'] ?? null,
                    'is_active' => true,
                ]);
            }

            return $lapak;
        });

        $message = $request->boolean('create_admin')
            ? "Lapak '{$lapak->lapak_name}' beserta akun Admin Lapak berhasil ditambahkan."
            : "Lapak '{$lapak->lapak_name}' berhasil ditambahkan.";

        return redirect()->route('lapaks.show', $lapak)->with('success', $message);
    }

    /**
     * Menampilkan detail lapak beserta daftar penugasan admin lapak.
     */
    public function show(Request $request, Lapak $lapak): View
    {
        Gate::authorize('view', $lapak);

        $assignments = $lapak->userLapaks()
            ->with('user.role')
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get();

        $existingAdminLapaks = collect();
        if ($request->user()->can('manageAdmins', $lapak)) {
            $existingAdminLapaks = User::query()
                ->whereHas('role', fn ($q) => $q->where('name', Role::ADMIN_LAPAK))
                ->where('is_active', true)
                ->orderBy('name')
                ->get();
        }

        return view('lapaks.show', [
            'lapak' => $lapak,
            'user' => $request->user(),
            'assignments' => $assignments,
            'existingAdminLapaks' => $existingAdminLapaks,
        ]);
    }

    /**
     * Menampilkan formulir ubah data lapak.
     */
    public function edit(Lapak $lapak): View
    {
        Gate::authorize('update', $lapak);

        return view('lapaks.edit', [
            'lapak' => $lapak,
        ]);
    }

    /**
     * Menyimpan perubahan data lapak.
     */
    public function update(UpdateLapakRequest $request, Lapak $lapak): RedirectResponse
    {
        $validated = $request->validated();

        $lapak->update([
            'lapak_name' => $validated['lapak_name'],
            'address' => $validated['address'] ?? null,
            'use_shipping' => $request->boolean('use_shipping', false),
            'allow_direct_consignment' => $request->boolean('allow_direct_consignment', false),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('lapaks.show', $lapak)->with('success', "Data lapak '{$lapak->lapak_name}' berhasil diperbarui.");
    }

    /**
     * Menghapus atau menonaktifkan lapak dengan tetap menjaga integritas data transaksi.
     */
    public function destroy(Lapak $lapak): RedirectResponse
    {
        Gate::authorize('delete', $lapak);

        $hasRelations = $lapak->consignmentDetails()->exists()
            || $lapak->dailySales()->exists()
            || $lapak->productReturns()->exists();

        if ($hasRelations) {
            $lapak->update(['is_active' => false]);

            return redirect()->route('lapaks.index')->with(
                'warning',
                "Lapak '{$lapak->lapak_name}' memiliki riwayat transaksi sehingga dinonaktifkan (tidak dihapus fisik demi integritas data)."
            );
        }

        $lapakName = $lapak->lapak_name;
        $lapak->delete();

        return redirect()->route('lapaks.index')->with('success', "Lapak '{$lapakName}' berhasil dihapus.");
    }

    /**
     * Membuat akun Admin Lapak baru atau menugaskan Admin Lapak yang sudah ada ke lapak ini.
     */
    public function storeAdmin(StoreLapakAdminRequest $request, Lapak $lapak): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($validated, $lapak): void {
            if ($validated['mode'] === 'new') {
                $adminLapakRole = Role::where('name', Role::ADMIN_LAPAK)->firstOrFail();

                $adminUser = User::create([
                    'role_id' => $adminLapakRole->id,
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'is_active' => true,
                ]);
            } else {
                $adminUser = User::with('role')->findOrFail($validated['user_id']);

                if (! $adminUser->isAdminLapak()) {
                    throw ValidationException::withMessages([
                        'user_id' => 'Akun yang dipilih bukan berperan sebagai Admin Lapak.',
                    ]);
                }
            }

            UserLapak::create([
                'user_id' => $adminUser->id,
                'lapak_id' => $lapak->id,
                'start_date' => $validated['start_date'],
                'end_date' => $validated['end_date'] ?? null,
                'is_active' => true,
            ]);
        });

        $message = $validated['mode'] === 'new'
            ? "Akun Admin Lapak baru berhasil dibuat dan ditugaskan ke '{$lapak->lapak_name}'."
            : "Admin Lapak berhasil ditugaskan ke '{$lapak->lapak_name}'.";

        return redirect()->route('lapaks.show', $lapak)->with('success', $message);
    }

    /**
     * Mengaktifkan atau menonaktifkan penugasan admin pada lapak tertentu.
     */
    public function toggleAdminAssignment(Lapak $lapak, UserLapak $userLapak): RedirectResponse
    {
        Gate::authorize('manageAdmins', $lapak);

        if ((int) $userLapak->lapak_id !== (int) $lapak->id) {
            abort(404);
        }

        $userLapak->update([
            'is_active' => ! $userLapak->is_active,
        ]);

        $statusLabel = $userLapak->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('lapaks.show', $lapak)->with(
            'success',
            "Penugasan admin '{$userLapak->user?->name}' pada lapak ini berhasil {$statusLabel}."
        );
    }

    /**
     * Mengubah kata sandi akun Admin Lapak yang ditugaskan pada lapak ini (untuk kasus lupa sandi).
     */
    public function resetAdminPassword(Request $request, Lapak $lapak, User $user): RedirectResponse
    {
        Gate::authorize('manageAdmins', $lapak);

        $isAssignedToLapak = $lapak->userLapaks()->where('user_id', $user->id)->exists();
        if (! $user->isAdminLapak() || ! $isAssignedToLapak) {
            abort(404);
        }

        $validated = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $user->update([
            'password' => $validated['password'],
        ]);

        return redirect()->route('lapaks.show', $lapak)->with(
            'success',
            "Kata sandi akun Admin Lapak '{$user->name}' berhasil diperbarui."
        );
    }
}
