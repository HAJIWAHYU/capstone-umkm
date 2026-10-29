<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Pendaftaran Produk Titipan Baru') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Daftarkan produk konsinyasi baru milik anggota beserta penetapan harga pokok dan fee UMKM.') }}
                </p>
            </div>
            <a href="{{ route('products.index') }}" class="text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 underline">
                &larr; {{ __('Kembali ke Katalog Produk') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 sm:p-8"
                 x-data="{
                     memberPrice: {{ old('member_price', 0) }},
                     ownerFee: {{ old('default_owner_fee', 0) }},
                     get sellingPrice() {
                         const mp = parseFloat(this.memberPrice) || 0;
                         const of = parseFloat(this.ownerFee) || 0;
                         return mp + of;
                     },
                     formatRupiah(val) {
                         return 'Rp' + new Intl.NumberFormat('id-ID').format(val);
                     }
                 }">
                <form method="POST" action="{{ route('products.store') }}" class="space-y-6">
                    @csrf

                    <!-- Anggota Pemilik Produk -->
                    <div>
                        <x-input-label for="member_id" :value="__('Anggota Pemilik Produk (Mitra)')" />
                        <select id="member_id" name="member_id" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required autofocus>
                            <option value="">{{ __('-- Pilih Anggota Pemilik --') }}</option>
                            @foreach($members as $m)
                                <option value="{{ $m->id }}" {{ old('member_id') == $m->id ? 'selected' : '' }}>
                                    {{ $m->name }} ({{ $m->member_code }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('member_id')" />
                        <p class="text-xs text-gray-400 mt-1">{{ __('Setiap produk konsinyasi wajib terkait langsung dengan satu anggota pemilik sah.') }}</p>
                    </div>

                    <!-- Kode Produk -->
                    <div>
                        <x-input-label for="product_code" :value="__('Kode Produk (SKU Unik)')" />
                        <x-text-input id="product_code" name="product_code" type="text" class="mt-1 block w-full font-mono uppercase" :value="old('product_code')" required placeholder="Misal: PRD-001, SNK-001" />
                        <x-input-error class="mt-2" :messages="$errors->get('product_code')" />
                        <p class="text-xs text-gray-400 mt-1">{{ __('Gunakan format kode unik yang mudah dibaca saat penerimaan barang.') }}</p>
                    </div>

                    <!-- Nama Produk -->
                    <div>
                        <x-input-label for="product_name" :value="__('Nama Produk Titipan')" />
                        <x-text-input id="product_name" name="product_name" type="text" class="mt-1 block w-full" :value="old('product_name')" required placeholder="Misal: Keripik Singkong Balado 250g" />
                        <x-input-error class="mt-2" :messages="$errors->get('product_name')" />
                    </div>

                    <!-- Skema Harga: 2 Kolom -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <!-- Harga Pokok Member -->
                        <div>
                            <x-input-label for="member_price" :value="__('Harga Pokok Member (Rp)')" />
                            <x-text-input id="member_price" name="member_price" type="number" step="0.01" min="0.01" class="mt-1 block w-full text-right font-mono" x-model="memberPrice" required placeholder="0" />
                            <x-input-error class="mt-2" :messages="$errors->get('member_price')" />
                            <p class="text-xs text-gray-400 mt-1">{{ __('Nominal bersih yang menjadi hak member per unit terjual.') }}</p>
                        </div>

                        <!-- Default Fee Owner -->
                        <div>
                            <x-input-label for="default_owner_fee" :value="__('Fee Pengelolaan UMKM / Owner (Rp)')" />
                            <x-text-input id="default_owner_fee" name="default_owner_fee" type="number" step="0.01" min="0" class="mt-1 block w-full text-right font-mono" x-model="ownerFee" required placeholder="0" />
                            <x-input-error class="mt-2" :messages="$errors->get('default_owner_fee')" />
                            <p class="text-xs text-gray-400 mt-1">{{ __('Bagi hasil / komisi pengelolaan operasional UMKM.') }}</p>
                        </div>
                    </div>

                    <!-- Live Calculation Card -->
                    <div class="p-4 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-800/60 flex items-center justify-between">
                        <div>
                            <div class="text-xs font-semibold text-indigo-700 dark:text-indigo-300 uppercase tracking-wider">
                                {{ __('Estimasi Harga Jual Normal Konsumen') }}
                            </div>
                            <div class="text-xs text-indigo-600/80 dark:text-indigo-400/80 mt-0.5">
                                {{ __('Harga Pokok Member + Fee UMKM') }}
                            </div>
                        </div>
                        <div class="text-xl font-bold font-mono text-indigo-900 dark:text-indigo-200" x-text="formatRupiah(sellingPrice)">
                            Rp0
                        </div>
                    </div>

                    <!-- Status Keaktifan -->
                    <div class="flex items-center gap-3 pt-2">
                        <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }} class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 focus:ring-indigo-500">
                        <label for="is_active" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('Produk berstatus aktif dan siap diterima pada transaksi konsinyasi Base') }}
                        </label>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <a href="{{ route('products.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition">
                            {{ __('Batal') }}
                        </a>
                        <x-primary-button>
                            {{ __('Daftarkan Produk') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
