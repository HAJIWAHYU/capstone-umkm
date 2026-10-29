<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                        {{ $product->product_name }}
                    </h2>
                    @if($product->is_active)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300">
                            {{ __('Aktif') }}
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-400">
                            {{ __('Nonaktif') }}
                        </span>
                    @endif
                </div>
                <p class="text-sm font-mono text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Kode Produk (SKU):') }} <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $product->product_code }}</span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('products.index') }}" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 text-xs font-semibold rounded-lg transition">
                    &larr; {{ __('Kembali ke Katalog') }}
                </a>
                @can('update', $product)
                    <a href="{{ route('products.edit', $product) }}" class="px-3 py-1.5 bg-amber-500 hover:bg-amber-600 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                        ✏️ {{ __('Ubah Data') }}
                    </a>
                @endcan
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
            @if(session('warning'))
                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-900/30 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 text-sm">
                    ⚠️ {{ session('warning') }}
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Informasi Produk & Kepemilikan -->
                <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 space-y-6">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-100 dark:border-gray-700 pb-3">
                        {{ __('Informasi Master Produk') }}
                    </h3>

                    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                        <div>
                            <dt class="text-xs font-medium text-gray-400 uppercase tracking-wider">{{ __('Kode Produk') }}</dt>
                            <dd class="mt-1 font-mono font-semibold text-gray-900 dark:text-gray-100">{{ $product->product_code }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-400 uppercase tracking-wider">{{ __('Nama Produk') }}</dt>
                            <dd class="mt-1 font-semibold text-gray-900 dark:text-gray-100">{{ $product->product_name }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-400 uppercase tracking-wider">{{ __('Anggota Pemilik Sah') }}</dt>
                            <dd class="mt-1 text-gray-900 dark:text-gray-100">
                                @if($product->member)
                                    <a href="{{ route('members.show', $product->member) }}" class="font-semibold text-indigo-600 dark:text-indigo-400 hover:underline">
                                        {{ $product->member->name }}
                                    </a>
                                    <span class="text-xs text-gray-400 font-mono">({{ $product->member->member_code }})</span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-400 uppercase tracking-wider">{{ __('Status Operasional') }}</dt>
                            <dd class="mt-1 text-gray-900 dark:text-gray-100">
                                {{ $product->is_active ? __('Aktif (Bisa dititipkan)') : __('Nonaktif (Ditangguhkan)') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-400 uppercase tracking-wider">{{ __('Tanggal Didaftarkan') }}</dt>
                            <dd class="mt-1 text-gray-600 dark:text-gray-400">{{ $product->created_at?->translatedFormat('d F Y H:i') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-gray-400 uppercase tracking-wider">{{ __('Pembaruan Terakhir') }}</dt>
                            <dd class="mt-1 text-gray-600 dark:text-gray-400">{{ $product->updated_at?->translatedFormat('d F Y H:i') ?? '-' }}</dd>
                        </div>
                    </dl>

                    <!-- Histori Konsinyasi -->
                    <div class="pt-4 border-t border-gray-100 dark:border-gray-700">
                        <h4 class="text-xs font-medium text-gray-400 uppercase tracking-wider mb-2">
                            {{ __('Histori Operasional Konsinyasi') }}
                        </h4>
                        <div class="flex items-center justify-between p-4 rounded-xl bg-gray-50 dark:bg-gray-700/40 text-sm">
                            <span class="text-gray-600 dark:text-gray-300">
                                {{ __('Total batch penerimaan konsinyasi yang mencakup produk ini:') }}
                            </span>
                            <span class="font-bold text-gray-900 dark:text-gray-100 font-mono">
                                {{ $consignmentHistoryCount }} {{ __('Batch') }}
                            </span>
                        </div>
                    </div>

                    <!-- Tindakan Hapus / Nonaktifkan -->
                    @can('delete', $product)
                        <div class="pt-4 border-t border-gray-100 dark:border-gray-700 flex items-center justify-between">
                            <div class="text-xs text-gray-500">
                                {{ __('Jika produk sudah memiliki histori konsinyasi, sistem akan otomatis menonaktifkan produk tanpa merusak data transaksi lama.') }}
                            </div>
                            <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus atau menonaktifkan produk ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 py-1.5 bg-rose-50 hover:bg-rose-100 dark:bg-rose-950/40 dark:hover:bg-rose-900/40 text-rose-700 dark:text-rose-300 text-xs font-semibold rounded-lg transition">
                                    🗑️ {{ __('Hapus / Nonaktifkan') }}
                                </button>
                            </form>
                        </div>
                    @endcan
                </div>

                <!-- Kartu Struktur Harga -->
                <div class="space-y-6">
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-100 dark:border-gray-700 pb-3">
                            {{ __('Struktur Harga Normal') }}
                        </h3>

                        <div class="mt-4 space-y-4">
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-gray-500 dark:text-gray-400">{{ __('Harga Pokok Member:') }}</span>
                                <span class="font-bold font-mono text-gray-900 dark:text-gray-100">
                                    Rp{{ number_format((float) $product->member_price, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-gray-500 dark:text-gray-400">{{ __('Fee Pengelolaan UMKM:') }}</span>
                                <span class="font-bold font-mono text-emerald-600 dark:text-emerald-400">
                                    + Rp{{ number_format((float) $product->default_owner_fee, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="pt-3 border-t border-gray-100 dark:border-gray-700 flex justify-between items-center">
                                <span class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">
                                    {{ __('Harga Jual Konsumen:') }}
                                </span>
                                <span class="text-lg font-bold font-mono text-indigo-600 dark:text-indigo-400">
                                    Rp{{ number_format($product->normal_selling_price, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>

                        <div class="mt-6 p-3 rounded-lg bg-gray-50 dark:bg-gray-700/30 text-[11px] text-gray-500 leading-relaxed">
                            💡 <strong>{{ __('Aturan Konsinyasi:') }}</strong> {{ __('Ketika produk diterima di Base, harga pokok dan fee di atas disimpan sebagai snapshot harga permanen pada batch penerimaan tersebut.') }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
