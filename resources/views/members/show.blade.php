<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Profil Anggota: :name', ['name' => $member->name]) }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Kode Anggota: :code', ['code' => $member->member_code]) }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                @can('create', App\Models\Consignment::class)
                    @if($member->is_active)
                        <a href="{{ route('consignments.create', ['member_id' => $member->id]) }}" class="px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                            📦 {{ __('Terima Barang Titipan') }}
                        </a>
                    @endif
                @endcan
                @can('update', $member)
                    <a href="{{ route('members.edit', $member) }}" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                        ✏️ {{ __('Ubah Data') }}
                    </a>
                @endcan
                <a href="{{ Auth::user()->isMember() ? route('member.dashboard') : route('members.index') }}" class="text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 underline px-2 py-1">
                    &larr; {{ Auth::user()->isMember() ? __('Kembali ke Dashboard') : __('Daftar Anggota') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Flash Notification -->
            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm">
                    ✅ {{ session('success') }}
                </div>
            @endif

            <!-- Kartu Profil Detail -->
            <div class="bg-white dark:bg-gray-800 shadow-sm rounded-xl p-6 border border-gray-100 dark:border-gray-700">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700">
                    <div class="flex items-center gap-3">
                        <span class="font-mono text-sm font-bold px-3 py-1 rounded-lg bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-700">
                            {{ $member->member_code }}
                        </span>
                        <h3 class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ $member->name }}</h3>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $member->is_active ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300' }}">
                        {{ $member->is_active ? '● Anggota Aktif' : '○ Anggota Nonaktif' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-4 text-sm">
                    <div>
                        <span class="text-xs uppercase font-semibold text-gray-400 block">{{ __('Nomor Kontak / WhatsApp') }}</span>
                        <span class="text-gray-800 dark:text-gray-200 font-medium">{{ $member->phone ?? '-' }}</span>
                    </div>
                    <div class="md:col-span-2">
                        <span class="text-xs uppercase font-semibold text-gray-400 block">{{ __('Alamat Produksi / Domisili') }}</span>
                        <span class="text-gray-800 dark:text-gray-200 font-medium">{{ $member->address ?? '-' }}</span>
                    </div>
                </div>

                @if(Auth::user()->isMember())
                    <div class="mt-4 p-3 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800/40 text-emerald-800 dark:text-emerald-300 text-xs">
                        🛡️ {{ __('Otorisasi Anti-IDOR: Data disajikan secara aman dan terikat langsung dengan akun login Anda.') }}
                    </div>
                @endif
            </div>

            <!-- Daftar Produk Titipan Milik Anggota Ini -->
            <div class="bg-white dark:bg-gray-800 shadow-sm rounded-xl border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-6 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-gray-100 dark:border-gray-700">
                    <div>
                        <h4 class="font-bold text-lg text-gray-900 dark:text-gray-100">
                            {{ __('Katalog Produk Titipan Anggota') }}
                        </h4>
                        <p class="text-xs text-gray-400 mt-0.5">
                            {{ __('Daftar produk makanan yang didaftarkan oleh :name untuk titip jual konsinyasi.', ['name' => $member->name]) }}
                        </p>
                    </div>
                    @can('create', App\Models\Product::class)
                        <a href="{{ route('products.create') }}?member_id={{ $member->id }}" class="inline-flex items-center px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                            + {{ __('Tambah Produk Baru') }}
                        </a>
                    @endcan
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-xs uppercase font-semibold text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-6 py-3.5">{{ __('Kode Produk') }}</th>
                                <th class="px-6 py-3.5">{{ __('Nama Produk') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Harga Pokok Member') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Fee Owner UMKM') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Harga Jual Normal') }}</th>
                                <th class="px-6 py-3.5 text-center">{{ __('Status') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse($products as $product)
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition">
                                    <td class="px-6 py-4 font-mono font-semibold text-gray-900 dark:text-gray-100">
                                        {{ $product->product_code }}
                                    </td>
                                    <td class="px-6 py-4 font-medium text-gray-900 dark:text-gray-100">
                                        {{ $product->product_name }}
                                    </td>
                                    <td class="px-6 py-4 text-right font-medium">
                                        Rp{{ number_format((float) $product->member_price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-right text-gray-500">
                                        Rp{{ number_format((float) $product->default_owner_fee, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-right font-bold text-indigo-600 dark:text-indigo-400">
                                        Rp{{ number_format((float) $product->normal_selling_price, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $product->is_active ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-red-100 text-red-800' }}">
                                            {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-right space-x-2 text-xs">
                                        <a href="{{ route('products.show', $product) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline font-semibold">
                                            {{ __('Detail') }}
                                        </a>
                                        @can('update', $product)
                                            <a href="{{ route('products.edit', $product) }}" class="text-amber-600 dark:text-amber-400 hover:underline font-semibold">
                                                {{ __('Ubah') }}
                                            </a>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-8 text-center text-gray-400">
                                        {{ __('Belum ada produk yang didaftarkan untuk anggota ini.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($products instanceof \Illuminate\Pagination\LengthAwarePaginator && $products->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-700">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
