<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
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

        $query = Member::query()->withCount('products');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('member_code', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $members = $query->orderBy('name')->paginate(10)->withQueryString();

        return view('members.index', [
            'members' => $members,
            'search' => $search,
        ]);
    }

    /**
     * Menampilkan formulir pendaftaran anggota baru.
     */
    public function create(): View
    {
        Gate::authorize('create', Member::class);

        // Rekomendasi kode anggota baru otomatis
        $lastId = Member::max('id') ?? 0;
        $suggestedCode = 'MBR-' . str_pad($lastId + 1, 3, '0', STR_PAD_LEFT);

        return view('members.create', [
            'suggestedCode' => $suggestedCode,
        ]);
    }

    /**
     * Menyimpan data anggota baru ke database.
     */
    public function store(StoreMemberRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $member = Member::create($validated);

        return redirect()->route('members.index')->with('success', "Anggota '{$member->name}' ({$member->member_code}) berhasil didaftarkan.");
    }

    /**
     * Menampilkan profil detail anggota dan daftar produk titipannya.
     */
    public function show(Member $member): View
    {
        Gate::authorize('view', $member);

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
