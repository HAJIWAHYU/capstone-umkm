<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Catat Penjualan Hari Ini') }}"
                       description="{{ __('Masukkan jumlah produk yang terjual. Total dihitung otomatis.') }}"
                       :back="route('daily-sales.index')" />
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

    <div class="space-y-6"
         x-data="{
             selectedLapakId: '{{ $selectedLapak?->id ?? '' }}',
             saleDate: '{{ $saleDate }}',
             consignments: {{ json_encode($consignmentsJson) }},
             promoRules: {{ json_encode($promoRulesJson) }},
             entries: {},
             init() {
                 this.consignments.forEach(item => {
                     this.entries[item.id] = {
                         consignment_detail_id: item.id,
                         normal_qty: 0,
                         promo_qty: 0,
                         promo_rule_id: ''
                     };
                 });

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

        {{-- Tidak ada penugasan lapak aktif --}}
        @if($noAssignment)
            <x-alert type="warning" :title="__('Tidak ada penugasan lapak aktif pada tanggal ini')">
                <p>{{ __('Akun Anda tidak memiliki jadwal tugas kasir aktif untuk tanggal :date.', ['date' => \Carbon\Carbon::parse($saleDate)->translatedFormat('d F Y')]) }}</p>
                <p class="mt-1 text-xs">{{ __('Pilih tanggal lain yang sesuai dengan rentang tugas Anda atau hubungi Admin Base.') }}</p>
            </x-alert>
        @endif

        {{-- Error validasi server --}}
        @if($errors->any())
            <x-alert type="error" :title="__('Gagal menyimpan. Periksa kembali input Anda.')">
                <ul class="mt-1 list-inside list-disc space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST" action="{{ route('daily-sales.store') }}" class="space-y-6">
            @csrf

            {{-- Lapak & tanggal --}}
            <x-card :title="__('Lapak & tanggal')">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="lapak_id" class="form-label">{{ __('Lapak tempat bertugas') }}</label>
                        <select id="lapak_id" name="lapak_id" x-model="selectedLapakId" @change="reloadForLapakOrDate()" class="form-select" required>
                            @foreach($authorizedLapaks as $l)
                                <option value="{{ $l->id }}" {{ ($selectedLapak?->id == $l->id) ? 'selected' : '' }}>
                                    {{ $l->lapak_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="sale_date" class="form-label">{{ __('Tanggal penjualan') }}</label>
                        <input id="sale_date" name="sale_date" type="date" x-model="saleDate" @change="reloadForLapakOrDate()" class="form-input" value="{{ $saleDate }}" required />
                    </div>

                    <div class="sm:col-span-2 lg:col-span-1">
                        <label for="notes" class="form-label">{{ __('Catatan') }} <span class="font-normal text-gray-400">({{ __('opsional') }})</span></label>
                        <input id="notes" name="notes" type="text" class="form-input" value="{{ old('notes') }}" placeholder="{{ __('Contoh: Ramai pesanan arisan') }}" />
                    </div>
                </div>
            </x-card>

            {{-- Produk terjual --}}
            <x-card :title="__('Produk terjual')"
                    :description="__('Isi jumlah terjual normal dan/atau promo. Jumlah tidak boleh melebihi sisa stok.')"
                    :padding="false">
                <x-slot name="actions">
                    <span class="badge-neutral">{{ count($availableConsignments) }} {{ __('produk tersedia') }}</span>
                </x-slot>

                @if($availableConsignments->isEmpty())
                    <x-empty-state icon="cube"
                                   title="{{ __('Belum ada stok barang di lapak ini') }}"
                                   description="{{ __('Stok barang konsinyasi masih kosong. Hubungi Admin Base untuk mengalokasikan barang titipan ke lapak Anda.') }}" />
                @else
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="min-w-[200px]">{{ __('Produk') }}</th>
                                    <th class="text-right">{{ __('Sisa Stok') }}</th>
                                    <th class="text-right">{{ __('Harga Jual') }}</th>
                                    <th class="text-center">{{ __('Qty Normal') }}</th>
                                    <th class="min-w-[180px]">{{ __('Promo') }}</th>
                                    <th class="text-center">{{ __('Qty Promo') }}</th>
                                    <th class="min-w-[120px] text-right">{{ __('Subtotal') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($availableConsignments as $index => $detail)
                                    <tr :class="{ 'bg-brand-50/50': ((parseInt(entries[{{ $detail->id }}]?.normal_qty) || 0) + (parseInt(entries[{{ $detail->id }}]?.promo_qty) || 0)) > 0 }">
                                        <!-- Hidden ID Input -->
                                        <input type="hidden" name="items[{{ $index }}][consignment_detail_id]" value="{{ $detail->id }}" />

                                        <td>
                                            <div class="font-medium text-gray-900">{{ $detail->product?->product_name }}</div>
                                            <div class="text-xs text-gray-500">
                                                {{ $detail->product?->product_code }} &middot; {{ $detail->product?->member?->name }}
                                            </div>
                                        </td>

                                        <td class="money text-right font-medium text-gray-900">
                                            {{ $detail->available_stock }}
                                        </td>

                                        <td class="money text-right">
                                            Rp{{ number_format((float) $detail->selling_price_snapshot, 0, ',', '.') }}
                                        </td>

                                        <td class="text-center">
                                            <input type="number"
                                                   name="items[{{ $index }}][normal_qty]"
                                                   x-model.number="entries[{{ $detail->id }}].normal_qty"
                                                   min="0"
                                                   max="{{ $detail->available_stock }}"
                                                   step="1"
                                                   placeholder="0"
                                                   aria-label="{{ __('Qty normal') }} {{ $detail->product?->product_name }}"
                                                   class="form-input mx-auto w-20 text-center font-medium tabular-nums" />
                                        </td>

                                        <td>
                                            <select name="items[{{ $index }}][promo_rule_id]"
                                                    x-model="entries[{{ $detail->id }}].promo_rule_id"
                                                    aria-label="{{ __('Promo') }} {{ $detail->product?->product_name }}"
                                                    class="form-select">
                                                <option value="">{{ __('Tanpa promo') }}</option>
                                                <template x-for="rule in promoRules" :key="rule.id">
                                                    <option :value="rule.id" x-text="rule.name + ' (-' + formatRupiah(rule.total_reduction) + ')'"></option>
                                                </template>
                                            </select>
                                        </td>

                                        <td class="text-center">
                                            <input type="number"
                                                   name="items[{{ $index }}][promo_qty]"
                                                   x-model.number="entries[{{ $detail->id }}].promo_qty"
                                                   min="0"
                                                   max="{{ $detail->available_stock }}"
                                                   step="1"
                                                   placeholder="0"
                                                   aria-label="{{ __('Qty promo') }} {{ $detail->product?->product_name }}"
                                                   class="form-input mx-auto w-20 text-center font-medium tabular-nums" />
                                        </td>

                                        <td class="money text-right font-semibold text-gray-900">
                                            <span x-text="formatRupiah(getItemSubtotal({{ $detail->id }}))">Rp0</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-card>

            {{-- Ringkasan & simpan (menempel di bawah layar) --}}
            <div class="sticky bottom-0 z-10 -mx-4 border-t border-gray-200 bg-white/95 px-4 py-4 backdrop-blur sm:mx-0 sm:rounded-xl sm:border sm:px-5 sm:shadow-sm">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-end gap-6">
                        <div>
                            <p class="text-xs text-gray-500">{{ __('Total penjualan') }}</p>
                            <p class="text-2xl font-semibold tracking-tight text-gray-900 tabular-nums" x-text="formatRupiah(totalSellingValue)">Rp0</p>
                        </div>
                        <div class="pb-1 text-sm text-gray-500 tabular-nums">
                            <span x-text="activeItems.length + ' Jenis Produk'">0 Jenis Produk</span>
                            <span class="mx-1 text-gray-300">&middot;</span>
                            <span x-text="totalQuantity + ' Bungkus / Pcs'">0 Bungkus / Pcs</span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ route('daily-sales.index') }}" class="btn-secondary">{{ __('Batal') }}</a>
                        <button type="submit"
                                :disabled="totalQuantity === 0 || {{ $noAssignment ? 'true' : 'false' }}"
                                class="btn-primary flex-1 sm:flex-none">
                            <x-icon name="check" /> {{ __('Simpan Penjualan') }}
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
