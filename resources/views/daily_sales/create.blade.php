<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Pencatatan Penjualan Harian Lapak') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Catat kuantitas produk konsinyasi yang laku terjual (normal dan promo) dari stok lapak.') }}
                </p>
            </div>
            <a href="{{ route('daily-sales.index') }}" class="text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 underline">
                &larr; {{ __('Kembali ke Riwayat Penjualan') }}
            </a>
        </div>
    </x-slot>

    @php
        // Siapkan data JSON barang konsinyasi yang tersedia di lapak
        $consignmentsJson = $availableConsignments->map(function ($detail) {
            return [
                'id' => $detail->id,
                'product_id' => $detail->product_id,
                'product_code' => $detail->product?->product_code ?? '-',
                'product_name' => $detail->product?->product_name ?? '-',
                'member_name' => $detail->product?->member?->name ?? '-',
                'available_stock' => $detail->available_stock,
                'normal_member_price' => (float) $detail->member_price_snapshot,
                'normal_owner_fee' => (float) $detail->owner_fee_snapshot,
                'normal_selling_price' => (float) $detail->selling_price_snapshot,
            ];
        })->values();

        // Siapkan data JSON aturan promo yang berlaku
        $promoRulesJson = $activePromoRules->map(function ($rule) {
            return [
                'id' => $rule->id,
                'name' => $rule->rule_name,
                'member_reduction' => (float) $rule->member_reduction,
                'owner_fee_reduction' => (float) $rule->owner_fee_reduction,
                'total_reduction' => (float) $rule->member_reduction + (float) $rule->owner_fee_reduction,
            ];
        })->values();
    @endphp

    <div class="py-8"
         x-data="{
             selectedLapakId: '{{ $selectedLapak?->id ?? '' }}',
             saleDate: '{{ $saleDate }}',
             consignments: {{ json_encode($consignmentsJson) }},
             promoRules: {{ json_encode($promoRulesJson) }},
             entries: {},
             init() {
                 // Inisialisasi entri form untuk setiap barang konsinyasi
                 this.consignments.forEach(item => {
                     this.entries[item.id] = {
                         consignment_detail_id: item.id,
                         normal_qty: 0,
                         promo_qty: 0,
                         promo_rule_id: ''
                     };
                 });

                 // Muat ulang data lama jika ada validasi error
                 @if(old('items'))
                     const oldItems = {{ json_encode(old('items')) }};
                     Object.values(oldItems).forEach(oldItem => {
                         if (this.entries[oldItem.consignment_detail_id]) {
                             this.entries[oldItem.consignment_detail_id].normal_qty = parseInt(oldItem.normal_qty) || 0;
                             this.entries[oldItem.consignment_detail_id].promo_qty = parseInt(oldItem.promo_qty) || 0;
                             this.entries[oldItem.consignment_detail_id].promo_rule_id = oldItem.promo_rule_id || '';
                         }
                     });
                 @endif
             },
             get activeItems() {
                 return Object.values(this.entries).filter(e => (parseInt(e.normal_qty) || 0) + (parseInt(e.promo_qty) || 0) > 0);
             },
             get totalQuantity() {
                 return Object.values(this.entries).reduce((sum, e) => {
                     return sum + (parseInt(e.normal_qty) || 0) + (parseInt(e.promo_qty) || 0);
                 }, 0);
             },
             getItemSubtotal(detailId) {
                 const item = this.consignments.find(c => c.id == detailId);
                 const entry = this.entries[detailId];
                 if (!item || !entry) return 0;

                 const normalQty = parseInt(entry.normal_qty) || 0;
                 const promoQty = parseInt(entry.promo_qty) || 0;

                 let promoSellingPrice = item.normal_selling_price;
                 if (entry.promo_rule_id) {
                     const rule = this.promoRules.find(r => r.id == entry.promo_rule_id);
                     if (rule) {
                         promoSellingPrice = Math.max(0, item.normal_selling_price - rule.total_reduction);
                     }
                 }

                 return (normalQty * item.normal_selling_price) + (promoQty * promoSellingPrice);
             },
             get totalSellingValue() {
                 return Object.keys(this.entries).reduce((sum, id) => {
                     return sum + this.getItemSubtotal(id);
                 }, 0);
             },
             formatRupiah(val) {
                 return 'Rp' + new Intl.NumberFormat('id-ID').format(val);
             },
             reloadForLapakOrDate() {
                 window.location.href = '{{ route('daily-sales.create') }}?lapak_id=' + this.selectedLapakId + '&sale_date=' + this.saleDate;
             }
         }">

        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Alert Jika Tidak Ada Assignment Lapak Aktif -->
            @if($noAssignment)
                <div class="p-6 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-800 dark:text-amber-300 space-y-2">
                    <div class="flex items-center gap-2 font-bold text-base">
                        <span>⚠️</span> {{ __('Tidak Ada Penugasan Lapak Aktif pada Tanggal Ini') }}
                    </div>
                    <p class="text-sm">
                        {{ __('Akun Admin Lapak Anda tidak memiliki penugasan lapak yang aktif untuk tanggal :date.', ['date' => \Carbon\Carbon::parse($saleDate)->translatedFormat('d F Y')]) }}
                    </p>
                    <p class="text-xs text-amber-600 dark:text-amber-400">
                        {{ __('Silakan pilih tanggal lain yang sesuai dengan rentang assignment Anda atau hubungi Admin Base/Owner.') }}
                    </p>
                </div>
            @endif

            <!-- Alert Error Validasi Server -->
            @if($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm space-y-1">
                    <div class="font-bold">❌ Gagal Menyimpan Rekap Penjualan:</div>
                    <ul class="list-disc list-inside text-xs space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('daily-sales.store') }}" class="space-y-6">
                @csrf

                <!-- Kartu Pengaturan Lapak & Tanggal Transaksi -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 space-y-6">
                    <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100 border-b border-gray-100 dark:border-gray-700 pb-3">
                        {{ __('1. Informasi Lapak & Tanggal Rekap') }}
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                        <!-- Pilihan Lapak -->
                        <div>
                            <x-input-label for="lapak_id" :value="__('Lapak Cabang')" />
                            <select id="lapak_id" name="lapak_id" x-model="selectedLapakId" @change="reloadForLapakOrDate()" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-amber-500 focus:ring-amber-500 shadow-sm text-sm" required>
                                @foreach($authorizedLapaks as $l)
                                    <option value="{{ $l->id }}" {{ ($selectedLapak?->id == $l->id) ? 'selected' : '' }}>
                                        {{ $l->lapak_name }}
                                    </option>
                                @endforeach
                            </select>
                            <p class="text-xs text-gray-400 mt-1">{{ __('Hanya lapak yang ditugaskan kepada Anda yang dapat dipilih.') }}</p>
                        </div>

                        <!-- Tanggal Penjualan -->
                        <div>
                            <x-input-label for="sale_date" :value="__('Tanggal Transaksi Penjualan')" />
                            <input id="sale_date" name="sale_date" type="date" x-model="saleDate" @change="reloadForLapakOrDate()" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-amber-500 focus:ring-amber-500 shadow-sm text-sm" value="{{ $saleDate }}" required />
                            <p class="text-xs text-gray-400 mt-1">{{ __('1 lapak hanya dapat mencatat 1 kali rekap penjualan per hari.') }}</p>
                        </div>

                        <!-- Catatan Tambahan -->
                        <div class="sm:col-span-2 lg:col-span-1">
                            <x-input-label for="notes" :value="__('Catatan Transaksi (Opsional)')" />
                            <input id="notes" name="notes" type="text" class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-amber-500 focus:ring-amber-500 shadow-sm text-sm" value="{{ old('notes') }}" placeholder="Misal: Penjualan ramai akhir pekan..." />
                        </div>
                    </div>
                </div>

                <!-- Kartu Daftar Stok Konsinyasi & Input Penjualan -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-gray-100 dark:border-gray-700 pb-3">
                        <div>
                            <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                                {{ __('2. Rincian Penjualan Barang Konsinyasi di Lapak') }}
                            </h3>
                            <p class="text-xs text-gray-400 mt-0.5">
                                {{ __('Masukkan jumlah produk terjual normal atau promo. Pastikan jumlah penjualan tidak melebihi stok yang tersedia.') }}
                            </p>
                        </div>
                        <div class="text-xs text-gray-500 dark:text-gray-400">
                            {{ count($availableConsignments) }} {{ __('produk tersedia di lapak') }}
                        </div>
                    </div>

                    @if($availableConsignments->isEmpty())
                        <div class="p-8 text-center text-gray-400 bg-gray-50 dark:bg-gray-900/50 rounded-xl border border-dashed border-gray-200 dark:border-gray-700">
                            <span class="text-3xl">📦</span>
                            <p class="text-sm font-semibold mt-2">{{ __('Tidak Ada Stok Barang Konsinyasi yang Tersedia') }}</p>
                            <p class="text-xs mt-1 text-gray-500 max-w-md mx-auto">
                                {{ __('Saat ini belum ada barang konsinyasi dengan stok tersedia di lapak ini. Hubungi Gudang Base untuk mengirimkan alokasi barang titipan.') }}
                            </p>
                        </div>
                    @else
                        <!-- Tabel Input Penjualan per Barang Konsinyasi -->
                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                                <thead class="bg-gray-50 dark:bg-gray-700/50 text-xs uppercase font-semibold text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700">
                                    <tr>
                                        <th class="px-4 py-3 min-w-[200px]">{{ __('Produk & Mitra') }}</th>
                                        <th class="px-4 py-3 text-center w-24">{{ __('Sisa Stok') }}</th>
                                        <th class="px-4 py-3 text-right w-28">{{ __('Harga Jual') }}</th>
                                        <th class="px-4 py-3 text-center w-28">{{ __('Qty Normal') }}</th>
                                        <th class="px-4 py-3 min-w-[180px]">{{ __('Aturan Promo (Opsional)') }}</th>
                                        <th class="px-4 py-3 text-center w-28">{{ __('Qty Promo') }}</th>
                                        <th class="px-4 py-3 text-right min-w-[130px]">{{ __('Subtotal') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    @foreach($availableConsignments as $index => $detail)
                                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/30 transition"
                                            :class="{ 'bg-amber-50/40 dark:bg-amber-950/20': ((parseInt(entries[{{ $detail->id }}]?.normal_qty) || 0) + (parseInt(entries[{{ $detail->id }}]?.promo_qty) || 0)) > 0 }">
                                            <!-- Hidden ID Input -->
                                            <input type="hidden" name="items[{{ $index }}][consignment_detail_id]" value="{{ $detail->id }}" />

                                            <!-- Nama Produk & Pemilik -->
                                            <td class="px-4 py-3.5">
                                                <div class="font-medium text-gray-900 dark:text-gray-100">
                                                    {{ $detail->product?->product_name }}
                                                </div>
                                                <div class="text-xs text-gray-400 flex items-center gap-2 mt-0.5">
                                                    <span class="font-mono text-[11px]">{{ $detail->product?->product_code }}</span>
                                                    <span>•</span>
                                                    <span>{{ $detail->product?->member?->name }}</span>
                                                </div>
                                            </td>

                                            <!-- Sisa Stok Tersedia -->
                                            <td class="px-4 py-3.5 text-center font-mono font-bold text-gray-900 dark:text-gray-100">
                                                <span class="px-2 py-0.5 rounded-full text-xs bg-emerald-100 dark:bg-emerald-900/40 text-emerald-800 dark:text-emerald-300">
                                                    {{ $detail->available_stock }}
                                                </span>
                                            </td>

                                            <!-- Harga Jual Normal Konsumen -->
                                            <td class="px-4 py-3.5 text-right font-mono text-xs font-semibold text-gray-900 dark:text-gray-100">
                                                Rp{{ number_format((float) $detail->selling_price_snapshot, 0, ',', '.') }}
                                            </td>

                                            <!-- Input Qty Normal -->
                                            <td class="px-4 py-3.5 text-center">
                                                <input type="number"
                                                       name="items[{{ $index }}][normal_qty]"
                                                       x-model.number="entries[{{ $detail->id }}].normal_qty"
                                                       min="0"
                                                       max="{{ $detail->available_stock }}"
                                                       step="1"
                                                       class="w-20 text-xs font-mono font-bold text-center rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-amber-500" />
                                            </td>

                                            <!-- Pilihan Aturan Promo -->
                                            <td class="px-4 py-3.5">
                                                <select name="items[{{ $index }}][promo_rule_id]"
                                                        x-model="entries[{{ $detail->id }}].promo_rule_id"
                                                        class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-amber-500">
                                                    <option value="">{{ __('-- Tanpa Promo --') }}</option>
                                                    <template x-for="rule in promoRules" :key="rule.id">
                                                        <option :value="rule.id" x-text="rule.name + ' (-' + formatRupiah(rule.total_reduction) + ')'"></option>
                                                    </template>
                                                </select>
                                            </td>

                                            <!-- Input Qty Promo -->
                                            <td class="px-4 py-3.5 text-center">
                                                <input type="number"
                                                       name="items[{{ $index }}][promo_qty]"
                                                       x-model.number="entries[{{ $detail->id }}].promo_qty"
                                                       min="0"
                                                       max="{{ $detail->available_stock }}"
                                                       step="1"
                                                       class="w-20 text-xs font-mono font-bold text-center rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-amber-500" />
                                            </td>

                                            <!-- Subtotal Per Item -->
                                            <td class="px-4 py-3.5 text-right font-mono text-xs font-bold text-indigo-600 dark:text-indigo-400">
                                                <span x-text="formatRupiah(getItemSubtotal({{ $detail->id }}))">Rp0</span>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Ringkasan Akumulasi Penjualan Hari Ini -->
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 p-5 rounded-xl bg-gray-50 dark:bg-gray-700/40 border border-gray-100 dark:border-gray-700 text-xs">
                            <div>
                                <span class="text-gray-400 uppercase font-medium">{{ __('Jumlah Item Terjual') }}</span>
                                <div class="text-lg font-bold font-mono text-gray-900 dark:text-gray-100 mt-0.5" x-text="activeItems.length + ' Item'">0 Item</div>
                            </div>
                            <div>
                                <span class="text-gray-400 uppercase font-medium">{{ __('Total Kuantitas Terjual') }}</span>
                                <div class="text-lg font-bold font-mono text-gray-900 dark:text-gray-100 mt-0.5" x-text="totalQuantity + ' Pcs'">0 Pcs</div>
                            </div>
                            <div>
                                <span class="text-gray-400 uppercase font-medium">{{ __('Estimasi Total Omzet Jual') }}</span>
                                <div class="text-xl font-bold font-mono text-indigo-600 dark:text-indigo-400 mt-0.5" x-text="formatRupiah(totalSellingValue)">Rp0</div>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Tombol Aksi Simpan Rekap -->
                <div class="flex items-center justify-end gap-3 pt-4">
                    <a href="{{ route('daily-sales.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold rounded-lg transition">
                        {{ __('Batal') }}
                    </a>
                    <button type="submit"
                            :disabled="totalQuantity === 0 || {{ $noAssignment ? 'true' : 'false' }}"
                            class="px-6 py-2.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm transition disabled:opacity-50 disabled:cursor-not-allowed">
                        💾 {{ __('Simpan Rekap Penjualan Harian') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
