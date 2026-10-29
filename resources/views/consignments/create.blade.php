<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Pencatatan Penerimaan Barang Konsinyasi (Admin Base)') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Pencatatan fisik serah terima produk titipan anggota dan alokasi stok ke lapak tujuan.') }}
                </p>
            </div>
            <a href="{{ route('consignments.index') }}" class="text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 underline">
                &larr; {{ __('Kembali ke Riwayat Konsinyasi') }}
            </a>
        </div>
    </x-slot>

    @php
        // Siapkan mapping produk berdasarkan member_id dalam format JSON untuk Alpine.js
        $productsJson = $products->map(function($p) {
            return [
                'id' => $p->id,
                'member_id' => $p->member_id,
                'code' => $p->product_code,
                'name' => $p->product_name,
                'member_price' => (float) $p->member_price,
                'owner_fee' => (float) $p->default_owner_fee,
                'selling_price' => (float) ($p->member_price + $p->default_owner_fee),
            ];
        })->values();
    @endphp

    <div class="py-8"
         x-data="{
             selectedMemberId: '{{ old('member_id', $preselectedMemberId ?? '') }}',
             allProducts: {{ json_encode($productsJson) }},
             items: [
                 { product_id: '', lapak_id: '', quantity: 1 }
             ],
             get availableProducts() {
                 if (!this.selectedMemberId) return [];
                 return this.allProducts.filter(p => p.member_id == this.selectedMemberId);
             },
             onMemberChange() {
                 // Reset pilihan produk di setiap baris jika member berganti
                 this.items.forEach(item => {
                     const valid = this.availableProducts.some(p => p.id == item.product_id);
                     if (!valid) item.product_id = '';
                 });
             },
             addItem() {
                 this.items.push({ product_id: '', lapak_id: '', quantity: 1 });
             },
             removeItem(index) {
                 if (this.items.length > 1) {
                     this.items.splice(index, 1);
                 }
             },
             getProduct(productId) {
                 return this.allProducts.find(p => p.id == productId);
             },
             get totalUnits() {
                 return this.items.reduce((sum, item) => sum + (parseInt(item.quantity) || 0), 0);
             },
             get totalSellingValue() {
                 return this.items.reduce((sum, item) => {
                     const p = this.getProduct(item.product_id);
                     const qty = parseInt(item.quantity) || 0;
                     return sum + (p ? (p.selling_price * qty) : 0);
                 }, 0);
             },
             get totalMemberValue() {
                 return this.items.reduce((sum, item) => {
                     const p = this.getProduct(item.product_id);
                     const qty = parseInt(item.quantity) || 0;
                     return sum + (p ? (p.member_price * qty) : 0);
                 }, 0);
             },
             get totalOwnerFeeValue() {
                 return this.items.reduce((sum, item) => {
                     const p = this.getProduct(item.product_id);
                     const qty = parseInt(item.quantity) || 0;
                     return sum + (p ? (p.owner_fee * qty) : 0);
                 }, 0);
             },
             formatRupiah(val) {
                 return 'Rp' + new Intl.NumberFormat('id-ID').format(val);
             }
         }"
         x-init="
             @if(old('items'))
                 items = {{ json_encode(old('items')) }};
             @endif
         ">

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Alert Error Validasi Server -->
            @if($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm space-y-1">
                    <div class="font-bold">❌ Terjadi kesalahan validasi pada data penerimaan:</div>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('consignments.store') }}" class="space-y-6">
                @csrf

                <!-- Kartu Informasi Penerimaan Header -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 space-y-6">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-100 dark:border-gray-700 pb-3">
                        {{ __('1. Informasi Serah Terima Konsinyasi') }}
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
                        <!-- Pilih Anggota Pemilik Barang -->
                        <div class="sm:col-span-1">
                            <x-input-label for="member_id" :value="__('Anggota Penitip (Mitra)')" />
                            <select id="member_id" name="member_id" x-model="selectedMemberId" @change="onMemberChange()" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required autofocus>
                                <option value="">{{ __('-- Pilih Anggota Penitip --') }}</option>
                                @foreach($members as $m)
                                    <option value="{{ $m->id }}">
                                        {{ $m->name }} ({{ $m->member_code }})
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-xs text-gray-400 mt-1">{{ __('Hanya anggota aktif yang dapat menyerahkan barang titipan.') }}</p>
                        </div>

                        <!-- Tanggal Penerimaan -->
                        <div>
                            <x-input-label for="consignment_date" :value="__('Tanggal Serah Terima')" />
                            <x-text-input id="consignment_date" name="consignment_date" type="date" class="mt-1 block w-full text-sm" :value="old('consignment_date', date('Y-m-d'))" required />
                        </div>

                        <!-- Nomor Konsinyasi (Opsional/Auto) -->
                        <div>
                            <x-input-label for="consignment_number" :value="__('Nomor Tanda Terima (Opsional)')" />
                            <x-text-input id="consignment_number" name="consignment_number" type="text" class="mt-1 block w-full font-mono uppercase text-sm" :value="old('consignment_number', $suggestedNumber)" placeholder="Kosongkan untuk nomor otomatis" />
                            <p class="text-xs text-gray-400 mt-1">{{ __('Disarankan menggunakan penomoran otomatis sistem.') }}</p>
                        </div>
                    </div>

                    <!-- Catatan Tambahan -->
                    <div>
                        <x-input-label for="notes" :value="__('Catatan / Keterangan Penerimaan (Opsional)')" />
                        <textarea id="notes" name="notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" placeholder="Misal: Barang diantar langsung oleh Pak Budi dalam 2 boks kontainer...">{{ old('notes') }}</textarea>
                    </div>
                </div>

                <!-- Kartu Alokasi Detail Produk & Lapak -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 space-y-6">
                    <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700 pb-3">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                                {{ __('2. Rincian Produk Titipan & Alokasi Lapak') }}
                            </h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                {{ __('Pilih produk milik anggota terpilih, tentukan lapak penempatan, dan masukkan jumlah yang diterima.') }}
                            </p>
                        </div>
                        <button type="button" @click="addItem()" :disabled="!selectedMemberId" class="inline-flex items-center px-3 py-1.5 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-950/50 dark:hover:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 text-xs font-semibold rounded-lg transition disabled:opacity-50 disabled:cursor-not-allowed">
                            + {{ __('Tambah Baris Produk') }}
                        </button>
                    </div>

                    <!-- Notifikasi Jika Belum Pilih Member -->
                    <div x-show="!selectedMemberId" class="p-6 text-center text-gray-400 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-dashed border-gray-200 dark:border-gray-700">
                        <span class="text-2xl">👤</span>
                        <p class="text-sm font-medium mt-1">{{ __('Silakan pilih Anggota Penitip terlebih dahulu pada langkah 1 di atas.') }}</p>
                    </div>

                    <!-- Notifikasi Jika Member Terpilih Belum Memiliki Produk Aktif -->
                    <div x-show="selectedMemberId && availableProducts.length === 0" class="p-6 text-center text-amber-700 bg-amber-50 dark:bg-amber-950/40 rounded-xl border border-amber-200 dark:border-amber-800">
                        <span class="text-2xl">⚠️</span>
                        <p class="text-sm font-semibold mt-1">{{ __('Anggota ini belum memiliki produk aktif yang terdaftar di sistem.') }}</p>
                        <p class="text-xs mt-1 text-amber-600 dark:text-amber-400">
                            {{ __('Silakan daftarkan produk titipan terlebih dahulu melalui menu Master Produk.') }}
                        </p>
                    </div>

                    <!-- Tabel Baris Item Konsinyasi -->
                    <div x-show="selectedMemberId && availableProducts.length > 0" class="space-y-4">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                                <thead class="bg-gray-50 dark:bg-gray-700/50 text-xs uppercase font-semibold text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700">
                                    <tr>
                                        <th class="px-4 py-3 min-w-[240px]">{{ __('Produk Milik Anggota') }}</th>
                                        <th class="px-4 py-3 min-w-[180px]">{{ __('Lapak Alokasi') }}</th>
                                        <th class="px-4 py-3 w-28 text-center">{{ __('Jumlah Unit') }}</th>
                                        <th class="px-4 py-3 text-right">{{ __('Harga Member') }}</th>
                                        <th class="px-4 py-3 text-right">{{ __('Fee Owner') }}</th>
                                        <th class="px-4 py-3 text-right">{{ __('Harga Jual') }}</th>
                                        <th class="px-4 py-3 text-right">{{ __('Subtotal Jual') }}</th>
                                        <th class="px-4 py-3 w-12 text-center">{{ __('Hapus') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    <template x-for="(item, index) in items" :key="index">
                                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/30">
                                            <!-- Pilihan Produk (Hanya Milik Member Terpilih) -->
                                            <td class="px-4 py-3">
                                                <select :name="'items[' + index + '][product_id]'" x-model="item.product_id" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 focus:ring-indigo-500" required>
                                                    <option value="">{{ __('-- Pilih Produk --') }}</option>
                                                    <template x-for="prod in availableProducts" :key="prod.id">
                                                        <option :value="prod.id" x-text="prod.name + ' (' + prod.code + ')'"></option>
                                                    </template>
                                                </select>
                                            </td>

                                            <!-- Pilihan Lapak Tujuan -->
                                            <td class="px-4 py-3">
                                                <select :name="'items[' + index + '][lapak_id]'" x-model="item.lapak_id" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 focus:ring-indigo-500" required>
                                                    <option value="">{{ __('-- Pilih Lapak --') }}</option>
                                                    @foreach($lapaks as $l)
                                                        <option value="{{ $l->id }}">{{ $l->lapak_name }}</option>
                                                    @endforeach
                                                </select>
                                            </td>

                                            <!-- Input Kuantitas (Integer > 0) -->
                                            <td class="px-4 py-3 text-center">
                                                <input type="number" :name="'items[' + index + '][quantity]'" x-model.number="item.quantity" min="1" step="1" class="w-24 text-xs font-mono font-bold text-center rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200 focus:ring-indigo-500" required />
                                            </td>

                                            <!-- Preview Snapshot Harga Pokok Member -->
                                            <td class="px-4 py-3 text-right font-mono text-xs">
                                                <span x-text="getProduct(item.product_id) ? formatRupiah(getProduct(item.product_id).member_price) : '-'"></span>
                                            </td>

                                            <!-- Preview Snapshot Fee Owner -->
                                            <td class="px-4 py-3 text-right font-mono text-xs text-emerald-600 dark:text-emerald-400">
                                                <span x-text="getProduct(item.product_id) ? formatRupiah(getProduct(item.product_id).owner_fee) : '-'"></span>
                                            </td>

                                            <!-- Preview Snapshot Harga Jual Konsumen -->
                                            <td class="px-4 py-3 text-right font-mono text-xs font-semibold text-gray-900 dark:text-gray-100">
                                                <span x-text="getProduct(item.product_id) ? formatRupiah(getProduct(item.product_id).selling_price) : '-'"></span>
                                            </td>

                                            <!-- Subtotal Nilai Jual -->
                                            <td class="px-4 py-3 text-right font-mono text-xs font-bold text-indigo-600 dark:text-indigo-400">
                                                <span x-text="getProduct(item.product_id) ? formatRupiah(getProduct(item.product_id).selling_price * (parseInt(item.quantity) || 0)) : '-'"></span>
                                            </td>

                                            <!-- Tombol Hapus Baris -->
                                            <td class="px-4 py-3 text-center">
                                                <button type="button" @click="removeItem(index)" :disabled="items.length === 1" class="text-rose-500 hover:text-rose-700 disabled:opacity-30 disabled:cursor-not-allowed">
                                                    ✕
                                                </button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </div>

                        <!-- Ringkasan Akumulasi Batch Penerimaan -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 p-4 rounded-xl bg-gray-50 dark:bg-gray-700/40 border border-gray-100 dark:border-gray-700 text-xs">
                            <div>
                                <span class="text-gray-400 uppercase font-medium">{{ __('Total Unit Masuk') }}</span>
                                <div class="text-lg font-bold font-mono text-gray-900 dark:text-gray-100 mt-0.5" x-text="totalUnits + ' Unit'">0 Unit</div>
                            </div>
                            <div>
                                <span class="text-gray-400 uppercase font-medium">{{ __('Estimasi Nilai Jual') }}</span>
                                <div class="text-lg font-bold font-mono text-indigo-600 dark:text-indigo-400 mt-0.5" x-text="formatRupiah(totalSellingValue)">Rp0</div>
                            </div>
                            <div>
                                <span class="text-gray-400 uppercase font-medium">{{ __('Potensi Hak Member') }}</span>
                                <div class="text-lg font-bold font-mono text-gray-900 dark:text-gray-100 mt-0.5" x-text="formatRupiah(totalMemberValue)">Rp0</div>
                            </div>
                            <div>
                                <span class="text-gray-400 uppercase font-medium">{{ __('Potensi Fee UMKM') }}</span>
                                <div class="text-lg font-bold font-mono text-emerald-600 dark:text-emerald-400 mt-0.5" x-text="formatRupiah(totalOwnerFeeValue)">Rp0</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tombol Simpan Transaksi -->
                <div class="flex items-center justify-end gap-3 pt-4">
                    <a href="{{ route('consignments.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition">
                        {{ __('Batal') }}
                    </a>
                    <button type="submit" :disabled="!selectedMemberId || availableProducts.length === 0" class="px-6 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition disabled:opacity-50 disabled:cursor-not-allowed">
                        💾 {{ __('Simpan Penerimaan Barang Konsinyasi') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
