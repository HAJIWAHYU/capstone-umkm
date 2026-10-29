<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Member;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ProductController extends Controller
{
    /**
     * Menampilkan daftar katalog produk dengan pagination dan pencarian.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Product::class);

        $user = $request->user();
        $query = Product::with('member');

        // Scoping: Jika user adalah MEMBER, batasi hanya melihat produk miliknya sendiri
        if ($user->isMember()) {
            $query->where('member_id', $user->member_id);
        } elseif ($memberId = $request->input('member_id')) {
            $query->where('member_id', $memberId);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%")
                  ->orWhereHas('member', function ($mq) use ($search) {
                      $mq->where('name', 'like', "%{$search}%")
                        ->orWhere('member_code', 'like', "%{$search}%");
                  });
            });
        }

        $products = $query->orderBy('product_name')->paginate(10)->withQueryString();
        $members = ($user->isOwner() || $user->isAdminBase())
            ? Member::where('is_active', true)->orderBy('name')->get()
            : collect();

        return view('products.index', [
            'products' => $products,
            'members' => $members,
            'search' => $search,
            'selectedMemberId' => $request->input('member_id'),
        ]);
    }

    /**
     * Menampilkan formulir pendaftaran produk titipan baru.
     */
    public function create(): View
    {
        Gate::authorize('create', Product::class);

        $activeMembers = Member::where('is_active', true)->orderBy('name')->get();

        return view('products.create', [
            'members' => $activeMembers,
        ]);
    }

    /**
     * Menyimpan data produk titipan baru ke database.
     */
    public function store(StoreProductRequest $request): RedirectResponse
    {
        $member = Member::findOrFail($request->member_id);

        if (! $member->is_active) {
            return back()->withInput()->withErrors([
                'member_id' => 'Produk titipan tidak dapat didaftarkan untuk anggota yang berstatus nonaktif.',
            ]);
        }

        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $product = Product::create($validated);

        return redirect()->route('products.index')->with(
            'success',
            "Produk '{$product->product_name}' ({$product->product_code}) milik '{$member->name}' berhasil ditambahkan."
        );
    }

    /**
     * Menampilkan detail informasi produk titipan.
     */
    public function show(Product $product): View
    {
        Gate::authorize('view', $product);

        $product->load('member');
        $consignmentHistoryCount = $product->consignmentDetails()->count();

        return view('products.show', [
            'product' => $product,
            'consignmentHistoryCount' => $consignmentHistoryCount,
        ]);
    }

    /**
     * Menampilkan formulir pengubahan data produk titipan.
     */
    public function edit(Product $product): View
    {
        Gate::authorize('update', $product);

        // Sertakan member pemilik saat ini meskipun nonaktif, plus semua member aktif
        $members = Member::where('is_active', true)
            ->orWhere('id', $product->member_id)
            ->orderBy('name')
            ->get();

        return view('products.edit', [
            'product' => $product,
            'members' => $members,
        ]);
    }

    /**
     * Menyimpan pembaruan data produk titipan.
     */
    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $validated = $request->validated();
        $validated['is_active'] = $request->boolean('is_active', true);

        $product->update($validated);

        return redirect()->route('products.show', $product)->with(
            'success',
            "Data produk '{$product->product_name}' berhasil diperbarui."
        );
    }

    /**
     * Menghapus atau menonaktifkan produk titipan demi melindungi histori transaksi.
     */
    public function destroy(Product $product): RedirectResponse
    {
        Gate::authorize('delete', $product);

        // Periksa apakah produk pernah tercatat pada alokasi konsinyasi
        if ($product->consignmentDetails()->exists()) {
            $product->update(['is_active' => false]);

            return redirect()->route('products.index')->with(
                'warning',
                "Produk '{$product->product_name}' memiliki histori konsinyasi sehingga dinonaktifkan (tidak dihapus permanen demi menjaga histori stok)."
            );
        }

        $productName = $product->product_name;
        $product->delete();

        return redirect()->route('products.index')->with(
            'success',
            "Produk '{$productName}' berhasil dihapus."
        );
    }
}
