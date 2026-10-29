<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Katalog Master Produk Titipan') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Kelola data produk konsinyasi, kepemilikan anggota, harga pokok member, dan fee pengelolaan UMKM.') }}
                </p>
            </div>
            @can('create', App\Models\Product::class)
                <a href="{{ route('products.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                    + {{ __('Daftarkan Produk Baru') }}
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Flash Notification -->
            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm flex items-center justify-between">
                    <span>✅ {{ session('success') }}</span>
                </div>
            @endif
            @if(session('warning'))
                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-900/30 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-sm flex items-center justify-between">
                    <span>⚠️ {{ session('warning') }}</span>
                </div>
            @endif

            <!-- Pencarian & Filter Bar -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
                <form method="GET" action="{{ route('products.index') }}" class="flex flex-col sm:flex-row gap-3">
                    <div class="relative flex-1">
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama produk, kode produk, atau anggota pemilik..." class="w-full text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500" />
                    </div>

                    @if($members->isNotEmpty())
                        <div class="sm:w-64">
                            <select name="member_id" class="w-full text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-indigo-500 focus:border-indigo-500">
                                <option value="">{{ __('Semua Anggota Pemilik') }}</option>
                                @foreach($members as $m)
                                    <option value="{{ $m->id }}" {{ $selectedMemberId == $m->id ? 'selected' : '' }}>
                                        {{ $m->name }} ({{ $m->member_code }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-gray-800 hover:bg-gray-900 dark:bg-gray-700 dark:hover:bg-gray-600 text-white text-sm font-medium rounded-lg transition">
                            {{ __('Filter') }}
                        </button>
                        @if($search || $selectedMemberId)
                            <a href="{{ route('products.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 text-gray-700 text-sm font-medium rounded-lg transition">
                                {{ __('Reset') }}
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tabel Data Produk -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-xs uppercase font-semibold text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-6 py-3.5">{{ __('Kode Produk') }}</th>
                                <th class="px-6 py-3.5">{{ __('Nama Produk') }}</th>
                                <th class="px-6 py-3.5">{{ __('Anggota Pemilik') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Harga Member') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Fee Owner') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Harga Jual') }}</th>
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
                                    <td class="px-6 py-4 text-xs">
                                        <div class="font-semibold text-gray-900 dark:text-gray-100">{{ $product->member?->name ?? '-' }}</div>
                                        <div class="text-gray-400 font-mono">{{ $product->member?->member_code }}</div>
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
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $product->is_active ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300' }}">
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
                                    <td colspan="8" class="px-6 py-12 text-center text-gray-400">
                                        {{ __('Tidak ada produk yang cocok dengan kriteria pencarian.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($products->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-700">
                        {{ $products->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
