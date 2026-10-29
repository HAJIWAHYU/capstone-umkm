<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Perbarui Data Produk Titipan') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Ubah informasi produk, kepemilikan, atau sesuaikan harga pokok dan fee UMKM.') }}
                </p>
            </div>
            <a href="{{ route('products.show', $product) }}" class="text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 underline">
                &larr; {{ __('Kembali ke Detail Produk') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 sm:p-8"
                 x-data="{
                     memberPrice: {{ old('member_price', $product->member_price) }},
                     ownerFee: {{ old('default_owner_fee', $product->default_owner_fee) }},
                     get sellingPrice() {
                         const mp = parseFloat(this.memberPrice) || 0;
                         const of = parseFloat(this.ownerFee) || 0;
                         return mp + of;
                     },
                     formatRupiah(val) {
                         return 'Rp' + new Intl.NumberFormat('id-ID').format(val);
                     }
                 }">

                <!-- Info Alert: Price Snapshot Immutability -->
                <div class="mb-6 p-4 rounded-xl bg-blue-50 dark:bg-blue-950/40 border border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-300 text-xs">
                    ℹ️ <strong>{{ __('Perhatian Immutabilitas Histori:') }}</strong> {{ __('Perubahan harga pokok dan fee di sini hanya berlaku untuk transaksi konsinyasi baru di masa depan. Transaksi atau konsinyasi yang sudah tercatat sebelumnya akan tetap menggunakan snapshot harga saat transaksi tersebut dibuat.') }}
                </div>

                <form method="POST" action="{{ route('products.update', $product) }}" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <!-- Anggota Pemilik Produk -->
                    <div>
                        <x-input-label for="member_id" :value="__('Anggota Pemilik Produk (Mitra)')" />
                        <select id="member_id" name="member_id" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>
                            @foreach($members as $m)
                                <option value="{{ $m->id }}" {{ old('member_id', $product->member_id) == $m->id ? 'selected' : '' }}>
                                    {{ $m->name }} ({{ $m->member_code }}) {{ !$m->is_active ? '[NONAKTIF]' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error class="mt-2" :messages="$errors->get('member_id')" />
                    </div>

                    <!-- Kode Produk -->
                    <div>
                        <x-input-label for="product_code" :value="__('Kode Produk (SKU Unik)')" />
                        <x-text-input id="product_code" name="product_code" type="text" class="mt-1 block w-full font-mono uppercase" :value="old('product_code', $product->product_code)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('product_code')" />
                    </div>

                    <!-- Nama Produk -->
                    <div>
                        <x-input-label for="product_name" :value="__('Nama Produk Titipan')" />
                        <x-text-input id="product_name" name="product_name" type="text" class="mt-1 block w-full" :value="old('product_name', $product->product_name)" required />
                        <x-input-error class="mt-2" :messages="$errors->get('product_name')" />
                    </div>

                    <!-- Skema Harga: 2 Kolom -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                        <!-- Harga Pokok Member -->
                        <div>
                            <x-input-label for="member_price" :value="__('Harga Pokok Member (Rp)')" />
                            <x-text-input id="member_price" name="member_price" type="number" step="0.01" min="0.01" class="mt-1 block w-full text-right font-mono" x-model="memberPrice" required />
                            <x-input-error class="mt-2" :messages="$errors->get('member_price')" />
                        </div>

                        <!-- Default Fee Owner -->
                        <div>
                            <x-input-label for="default_owner_fee" :value="__('Fee Pengelolaan UMKM / Owner (Rp)')" />
                            <x-text-input id="default_owner_fee" name="default_owner_fee" type="number" step="0.01" min="0" class="mt-1 block w-full text-right font-mono" x-model="ownerFee" required />
                            <x-input-error class="mt-2" :messages="$errors->get('default_owner_fee')" />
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
                        <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $product->is_active ? '1' : '0') == '1' ? 'checked' : '' }} class="rounded border-gray-300 dark:border-gray-700 text-indigo-600 focus:ring-indigo-500">
                        <label for="is_active" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            {{ __('Produk berstatus aktif dan siap digunakan dalam operasional konsinyasi') }}
                        </label>
                    </div>

                    <!-- Tombol Aksi -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <a href="{{ route('products.show', $product) }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition">
                            {{ __('Batal') }}
                        </a>
                        <x-primary-button>
                            {{ __('Simpan Perubahan') }}
                        </x-primary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
