<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApproveMemberAccountRequest;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MemberAccountController extends Controller
{
    /**
     * Menampilkan daftar akun Member yang mendaftar beserta status persetujuan/penautannya.
     */
    public function index(Request $request): View
    {
        $status = $request->input('status', 'all');
        $search = $request->input('search');

        $baseQuery = User::query()
            ->whereHas('role', fn ($q) => $q->where('name', Role::MEMBER));

        $pendingCount = (clone $baseQuery)
            ->whereNull('member_id')
            ->where('is_active', true)
            ->count();

        $query = (clone $baseQuery)->with('member');

        if ($status === 'pending') {
            $query->whereNull('member_id')->where('is_active', true);
        } elseif ($status === 'approved') {
            $query->whereNotNull('member_id');
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Urutkan yang belum ditautkan (menunggu persetujuan) di paling atas
        $accounts = $query
            ->orderByRaw('CASE WHEN member_id IS NULL THEN 0 ELSE 1 END')
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        $unlinkedMembers = Member::query()
            ->whereDoesntHave('user')
            ->orderBy('name')
            ->get();

        $lastId = Member::max('id') ?? 0;
        $suggestedCode = 'MBR-' . str_pad((string) ($lastId + 1), 3, '0', STR_PAD_LEFT);

        return view('member_accounts.index', [
            'accounts' => $accounts,
            'pendingCount' => $pendingCount,
            'status' => $status,
            'search' => $search,
            'unlinkedMembers' => $unlinkedMembers,
            'suggestedCode' => $suggestedCode,
        ]);
    }

    /**
     * Menyetujui akun Member sekaligus menautkannya ke data Mitra (yang sudah ada atau baru).
     */
    public function approve(ApproveMemberAccountRequest $request, User $user): RedirectResponse
    {
        if (! $user->isMember()) {
            abort(404);
        }

        $validated = $request->validated();

        $member = DB::transaction(function () use ($validated, $user): Member {
            if ($validated['mode'] === 'existing') {
                $member = Member::findOrFail($validated['member_id']);

                if ($member->user()->where('id', '!=', $user->id)->exists()) {
                    throw ValidationException::withMessages([
                        'member_id' => 'Data mitra tersebut sudah ditautkan ke akun member lain.',
                    ]);
                }
            } else {
                $member = Member::create([
                    'member_code' => strtoupper(trim($validated['member_code'])),
                    'name' => $validated['member_name'],
                    'phone' => $validated['phone'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'is_active' => true,
                ]);
            }

            $user->update([
                'member_id' => $member->id,
                'is_active' => true,
            ]);

            return $member;
        });

        return redirect()->route('member-accounts.index')->with(
            'success',
            "Akun '{$user->name}' berhasil disetujui dan ditautkan ke Mitra '{$member->name}' ({$member->member_code})."
        );
    }

    /**
     * Melepas tautan data Mitra dari akun Member.
     */
    public function unlink(User $user): RedirectResponse
    {
        if (! $user->isMember()) {
            abort(404);
        }

        $user->update(['member_id' => null]);

        return redirect()->route('member-accounts.index')->with(
            'success',
            "Tautan mitra pada akun '{$user->name}' berhasil dilepas."
        );
    }

    /**
     * Mengaktifkan atau menonaktifkan akun Member.
     */
    public function toggleActive(User $user): RedirectResponse
    {
        if (! $user->isMember()) {
            abort(404);
        }

        $user->update(['is_active' => ! $user->is_active]);

        $statusLabel = $user->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('member-accounts.index')->with(
            'success',
            "Akun member '{$user->name}' berhasil {$statusLabel}."
        );
    }

    /**
     * Mengubah kata sandi akun Member (untuk kasus lupa sandi).
     */
    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        if (! $user->isMember()) {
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

        $redirect = $request->input('redirect_to') === 'member' && $user->member_id
            ? redirect()->route('members.show', $user->member_id)
            : redirect()->route('member-accounts.index');

        return $redirect->with(
            'success',
            "Kata sandi akun member '{$user->name}' berhasil diperbarui."
        );
    }
}
