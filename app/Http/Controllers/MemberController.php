<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class MemberController extends Controller
{
    /**
     * Menampilkan daftar seluruh anggota dengan pagination dan pencarian.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Member::class);

        $status = $request->input('status', 'all');
        $search = $request->input('search');

        $pendingCount = Member::query()->where('is_active', false)->count();

        $query = Member::query()
            ->with('user')
            ->withCount('products');

        if ($status === 'pending') {
            $query->where('is_active', false);
        } elseif ($status === 'active') {
            $query->where('is_active', true);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('member_code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'like', "%{$search}%"));
            });
        }

        $members = $query
            ->orderBy('is_active') // Yang menunggu persetujuan (false) tampil paling atas
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('members.index', [
            'members' => $members,
            'search' => $search,
            'status' => $status,
            'pendingCount' => $pendingCount,
        ]);
    }

    /**
     * Menampilkan formulir pendaftaran anggota baru (opsi cadangan oleh Admin).
     */
    public function create(): View
    {
        Gate::authorize('create', Member::class);

        return view('members.create', [
            'suggestedCode' => Member::generateNextCode(),
        ]);
    }

    /**
     * Menyimpan data anggota baru (kode otomatis jika kosong, opsional sekalian buat akun login).
     */
    public function store(StoreMemberRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $member = DB::transaction(function () use ($request, $validated): Member {
            $member = Member::create([
                'member_code' => ! empty($validated['member_code'])
                    ? strtoupper(trim($validated['member_code']))
                    : Member::generateNextCode(),
                'name' => $validated['name'],
                'phone' => $validated['phone'] ?? null,
                'address' => $validated['address'] ?? null,
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ($request->boolean('create_account')) {
                $memberRole = Role::firstOrCreate(
                    ['name' => Role::MEMBER],
                    ['display_name' => 'Member Titip Jual', 'description' => 'Member Titip Jual']
                );

                User::create([
                    'role_id' => $memberRole->id,
                    'member_id' => $member->id,
                    'name' => $member->name,
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                    'is_active' => true,
                ]);
            }

            return $member;
        });

        $message = $request->boolean('create_account')
            ? "Anggota '{$member->name}' ({$member->member_code}) beserta akun login berhasil didaftarkan."
            : "Anggota '{$member->name}' ({$member->member_code}) berhasil didaftarkan.";

        return redirect()->route('members.index')->with('success', $message);
    }

    /**
     * Menyetujui dan mengaktifkan mitra (beserta akun loginnya jika ada) dalam 1 klik.
     */
    public function approve(Member $member): RedirectResponse
    {
        Gate::authorize('update', $member);

        DB::transaction(function () use ($member): void {
            $member->update(['is_active' => true]);

            if ($member->user && ! $member->user->is_active) {
                $member->user->update(['is_active' => true]);
            }
        });

        return redirect()->route('members.index')->with(
            'success',
            "Mitra '{$member->name}' ({$member->member_code}) berhasil disetujui dan diaktifkan."
        );
    }

    /**
     * Menampilkan profil detail anggota dan daftar produk titipannya.
     */
    public function show(Member $member): View
    {
        Gate::authorize('view', $member);

        $member->load('user');
        $products = $member->products()->orderBy('product_name')->paginate(10);

        return view('members.show', [
            'member' => $member,
            'products' => $products,
        ]);
    }

    /**
     * Menampilkan formulir pengubahan data anggota.
     */
    public function edit(Member $member): View
    {
        Gate::authorize('update', $member);

        return view('members.edit', [
            'member' => $member,
        ]);
    }

    /**
     * Menyimpan perubahan data anggota.
     */
    public function update(UpdateMemberRequest $request, Member $member): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $member->update($validated);

        return redirect()->route('members.show', $member)->with('success', "Data anggota '{$member->name}' berhasil diperbarui.");
    }

    /**
     * Menghapus atau menonaktifkan anggota (melindungi integritas relasi foreign key).
     */
    public function destroy(Member $member): RedirectResponse
    {
        Gate::authorize('delete', $member);

        // Periksa apakah anggota memiliki keterkaitan data transaksional atau master produk
        $hasRelations = $member->products()->exists()
            || $member->consignments()->exists()
            || $member->memberDailyEarnings()->exists()
            || $member->payments()->exists();

        if ($hasRelations) {
            // Nonaktifkan demi menjaga integritas histori
            $member->update(['is_active' => false]);

            return redirect()->route('members.index')->with(
                'warning',
                "Anggota '{$member->name}' memiliki riwayat transaksi/produk sehingga dinonaktifkan (tidak dihapus fisik demi integritas data)."
            );
        }

        $memberName = $member->name;
        $member->delete();

        return redirect()->route('members.index')->with('success', "Anggota '{$memberName}' berhasil dihapus.");
    }
}
