<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Catat Penjualan Hari Ini') }}"
                       description="{{ __('Masukkan jumlah produk yang terjual. Total dihitung otomatis.') }}"
                       :back="route('daily-sales.index')" />
    </x-slot>

    @php
        // Kelompokkan barang konsinyasi yang tersedia berdasarkan produk & harga normal yang sama
        // agar produk yang masuk lewat beberapa titipan tampil 1 baris saja (dialokasikan FIFO saat simpan)
        $groupedProducts = $availableConsignments
            ->groupBy(function ($detail) {
                return $detail->product_id . '|' . (float) $detail->selling_price_snapshot;
            })
            ->map(function ($group, $groupKey) {
                $sortedGroup = $group->sortBy('id')->values();
                $first = $sortedGroup->first();

                return [
                    'key' => 'p_' . $first->product_id . '_' . (int) round((float) $first->selling_price_snapshot),
                    'product_id' => $first->product_id,
                    'product_code' => $first->product?->product_code ?? '-',
                    'product_name' => $first->product?->product_name ?? '-',
                    'member_name' => $first->product?->member?->name ?? '-',
                    'available_stock' => (int) $sortedGroup->sum('available_stock'),
                    'batch_count' => $sortedGroup->count(),
                    'normal_member_price' => (float) $first->member_price_snapshot,
                    'normal_owner_fee' => (float) $first->owner_fee_snapshot,
                    'normal_selling_price' => (float) $first->selling_price_snapshot,
                    'batches' => $sortedGroup->map(fn ($d) => [
                        'id' => $d->id,
                        'available_stock' => (int) $d->available_stock,
                    ])->values()->all(),
                ];
            })
            ->values();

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
             products: {{ json_encode($groupedProducts) }},
             promoRules: {{ json_encode($promoRulesJson) }},
             defaultPromoRuleId: '{{ $activePromoRules->first()?->id ?? '' }}',
             entries: {},
             init() {
                 this.products.forEach(item => {
                     this.entries[item.key] = {
                         key: item.key,
                         stock: item.available_stock,
                         limited: false,
                         normal_qty: 0,
                         promo_qty: 0,
                         promo_rule_id: '',
                         promo_member_reduction: 0
                     };
                 });

                 @if(old('items'))
                     const oldItems = {{ json_encode(old('items')) }};
                     Object.values(oldItems).forEach(oldItem => {
                         const prod = this.products.find(p => p.batches.some(b => b.id == oldItem.consignment_detail_id));
                         if (prod && this.entries[prod.key]) {
                             this.entries[prod.key].normal_qty += parseInt(oldItem.normal_qty) || 0;
                             this.entries[prod.key].promo_qty += parseInt(oldItem.promo_qty) || 0;
                             if (oldItem.promo_rule_id) {
                                 this.entries[prod.key].promo_rule_id = oldItem.promo_rule_id;
                             }
                             if (oldItem.promo_member_reduction !== undefined && oldItem.promo_member_reduction !== null && oldItem.promo_member_reduction !== '') {
                                 this.entries[prod.key].promo_member_reduction = parseFloat(oldItem.promo_member_reduction) || 0;
                             }
                         }
                     });
                     Object.values(this.entries).forEach(entry => {
                         const normal = entry.normal_qty;
                         const promo = entry.promo_qty;
                         entry.normal_qty = Math.min(entry.stock, Math.max(0, normal));
                         entry.promo_qty = Math.min(entry.stock - entry.normal_qty, Math.max(0, promo));
                         entry.limited = normal !== entry.normal_qty || promo !== entry.promo_qty;
                         this.onPromoQtyChange(entry.key);
                     });
                 @endif
             },
             updateQty(key, field, input) {
                 const entry = this.entries[key];
                 const other = field === 'normal_qty' ? 'promo_qty' : 'normal_qty';
                 const remaining = entry.stock - entry[other];
                 const requested = Number(input.value);
                 const qty = Math.min(remaining, Math.max(0, Math.trunc(requested)));
                 entry.limited = requested > remaining;
                 entry[field] = qty;
                 if (input.value !== '') input.value = qty;
                 if (field === 'promo_qty') this.onPromoQtyChange(key);
             },
             onPromoQtyChange(key) {
                 const entry = this.entries[key];
                 if (!entry) return;
                 const promoQty = parseInt(entry.promo_qty) || 0;
                 if (promoQty > 0 && !entry.promo_rule_id && this.defaultPromoRuleId) {
                     entry.promo_rule_id = this.defaultPromoRuleId;
                 } else if (promoQty <= 0) {
                     entry.promo_rule_id = '';
                     entry.promo_member_reduction = 0;
                 }
             },
             getSelectedPromoRule(key) {
                 const entry = this.entries[key];
                 if (!entry) return null;
                 const ruleId = entry.promo_rule_id || this.defaultPromoRuleId;
                 return this.promoRules.find(r => r.id == ruleId) || null;
             },
             get activeItems() {
                 return Object.values(this.entries).filter(e => (parseInt(e.normal_qty) || 0) + (parseInt(e.promo_qty) || 0) > 0);
             },
             get totalQuantity() {
                 return Object.values(this.entries).reduce((sum, e) => {
                     return sum + (parseInt(e.normal_qty) || 0) + (parseInt(e.promo_qty) || 0);
                 }, 0);
             },
             getPromoSellingPrice(key) {
                 const item = this.products.find(c => c.key === key);
                 const entry = this.entries[key];
                 if (!item || !entry) return 0;

                 const ruleId = entry.promo_rule_id || ((parseInt(entry.promo_qty) || 0) > 0 ? this.defaultPromoRuleId : '');
                 if (!ruleId) return item.normal_selling_price;

                 const rule = this.promoRules.find(r => r.id == ruleId);
                 if (!rule) return item.normal_selling_price;

                 const promoOwnerFee = Math.max(0, item.normal_owner_fee - rule.owner_fee_reduction);
                 const memberReduction = Math.max(0, parseFloat(entry.promo_member_reduction) || 0);
                 const promoMemberPrice = Math.max(0, item.normal_member_price - memberReduction);

                 return promoMemberPrice + promoOwnerFee;
             },
             getItemSubtotal(key) {
                 const item = this.products.find(c => c.key === key);
                 const entry = this.entries[key];
                 if (!item || !entry) return 0;

                 const normalQty = parseInt(entry.normal_qty) || 0;
                 const promoQty = parseInt(entry.promo_qty) || 0;
                 const promoSellingPrice = this.getPromoSellingPrice(key);

                 return (normalQty * item.normal_selling_price) + (promoQty * promoSellingPrice);
             },
             get totalSellingValue() {
                 return Object.keys(this.entries).reduce((sum, key) => {
                     return sum + this.getItemSubtotal(key);
                 }, 0);
             },
             // Distribusikan input per produk ke batch consignment_detail_id secara FIFO
             get allocatedPayloadItems() {
                 const result = [];
                 this.products.forEach(prod => {
                     const entry = this.entries[prod.key];
                     if (!entry) return;

                     let remNormal = Math.max(0, parseInt(entry.normal_qty) || 0);
                     let remPromo = Math.max(0, parseInt(entry.promo_qty) || 0);
                     if (remNormal + remPromo <= 0) return;

                     const promoRuleId = entry.promo_rule_id || this.defaultPromoRuleId;
                     const promoMemberReduction = Math.max(0, parseFloat(entry.promo_member_reduction) || 0);

                     prod.batches.forEach(batch => {
                         if (remNormal + remPromo <= 0) return;

                         let capacity = batch.available_stock;

                         const takeNormal = Math.min(remNormal, capacity);
                         remNormal -= takeNormal;
                         capacity -= takeNormal;

                         const takePromo = Math.min(remPromo, capacity);
                         remPromo -= takePromo;

                         if (takeNormal + takePromo > 0) {
                             result.push({
                                 consignment_detail_id: batch.id,
                                 normal_qty: takeNormal,
                                 promo_qty: takePromo,
                                 promo_rule_id: takePromo > 0 ? promoRuleId : '',
                                 promo_member_reduction: takePromo > 0 ? promoMemberReduction : 0
                             });
                         }
                     });
                 });
                 return result;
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

        @php
            $limitReached = isset($existingSale) && $existingSale && $existingSale->submission_count >= \App\Models\DailySale::MAX_SUBMISSIONS_PER_DAY;
        @endphp

        @if($limitReached)
            <x-alert type="warning" :title="__('Batas pencatatan hari ini (3x) sudah tercapai')">
                <p>
                    {{ __('Penjualan untuk lapak ini pada tanggal tersebut sudah dicatat :count kali (batas maksimal :max kali per hari).', ['count' => $existingSale->submission_count, 'max' => \App\Models\DailySale::MAX_SUBMISSIONS_PER_DAY]) }}
                    <a href="{{ route('daily-sales.show', $existingSale) }}" class="font-semibold underline">{{ __('Lihat Rekap Hari Ini') }}</a>
                </p>
            </x-alert>
        @elseif(isset($existingSale) && $existingSale)
            <x-alert type="info" :title="__('Pencatatan susulan ke-:next dari maksimal :max kali hari ini', ['next' => $existingSale->submission_count + 1, 'max' => \App\Models\DailySale::MAX_SUBMISSIONS_PER_DAY])">
                <p>
                    {{ __('Sisa stok di bawah sudah otomatis dikurangi penjualan sebelumnya. Penjualan baru yang Anda simpan akan digabungkan ke rekap hari ini.') }}
                    <a href="{{ route('daily-sales.show', $existingSale) }}" class="font-semibold underline">{{ __('Lihat Rekap Saat Ini') }}</a>
                </p>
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
                    <span class="badge-neutral">{{ $groupedProducts->count() }} {{ __('produk tersedia') }}</span>
                </x-slot>

                @if($groupedProducts->isEmpty())
                    <x-empty-state icon="cube"
                                   title="{{ __('Belum ada stok barang di lapak ini') }}"
                                   description="{{ __('Stok barang konsinyasi masih kosong. Hubungi Admin Base untuk mengalokasikan barang titipan ke lapak Anda.') }}" />
                @else
                    {{-- Input tersembunyi hasil distribusi FIFO ke batch consignment_detail_id --}}
                    <template x-for="(item, idx) in allocatedPayloadItems" :key="item.consignment_detail_id">
                        <div>
                            <input type="hidden" :name="'items[' + idx + '][consignment_detail_id]'" :value="item.consignment_detail_id" />
                            <input type="hidden" :name="'items[' + idx + '][normal_qty]'" :value="item.normal_qty" />
                            <input type="hidden" :name="'items[' + idx + '][promo_qty]'" :value="item.promo_qty" />
                            <input type="hidden" :name="'items[' + idx + '][promo_rule_id]'" :value="item.promo_rule_id" />
                            <input type="hidden" :name="'items[' + idx + '][promo_member_reduction]'" :value="item.promo_member_reduction" />
                        </div>
                    </template>

                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="min-w-[220px]">{{ __('Produk') }}</th>
                                    <th class="text-right">{{ __('Sisa Stok') }}</th>
                                    <th class="text-right">{{ __('Harga Normal') }}</th>
                                    <th class="text-center">{{ __('Terjual Normal') }}</th>
                                    <th class="text-center">{{ __('Terjual Promo') }}</th>
                                    <th class="min-w-[130px] text-right">{{ __('Subtotal') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($groupedProducts as $prod)
                                    @php $key = $prod['key']; @endphp
                                    <tr :class="{ 'bg-brand-50/50': ((parseInt(entries['{{ $key }}']?.normal_qty) || 0) + (parseInt(entries['{{ $key }}']?.promo_qty) || 0)) > 0 }">
                                        <td>
                                            <div class="font-medium text-gray-900">{{ $prod['product_name'] }}</div>
                                            <div class="text-xs text-gray-500">
                                                {{ $prod['product_code'] }} &middot; {{ $prod['member_name'] }}
                                            </div>
                                        </td>

                                        <td class="money text-right font-medium text-gray-900">
                                            {{ $prod['available_stock'] }}
                                            <span x-show="entries['{{ $key }}'].limited" x-cloak role="status"
                                                  class="block text-xs text-amber-800">Batas stok tercapai</span>
                                        </td>

                                        <td class="money text-right">
                                            Rp{{ number_format($prod['normal_selling_price'], 0, ',', '.') }}
                                        </td>

                                        <td class="text-center">
                                            <input type="number"
                                                   :value="entries['{{ $key }}'].normal_qty"
                                                   @input="updateQty('{{ $key }}', 'normal_qty', $el)"
                                                   min="0"
                                                   :max="{{ $prod['available_stock'] }} - entries['{{ $key }}'].promo_qty"
                                                   step="1"
                                                   placeholder="0"
                                                   aria-label="{{ __('Qty normal') }} {{ $prod['product_name'] }}"
                                                   class="form-input mx-auto w-20 text-center font-medium tabular-nums" />
                                        </td>

                                        <td class="text-center">
                                            <input type="number"
                                                   :value="entries['{{ $key }}'].promo_qty"
                                                   @input="updateQty('{{ $key }}', 'promo_qty', $el)"
                                                   min="0"
                                                   :max="{{ $prod['available_stock'] }} - entries['{{ $key }}'].normal_qty"
                                                   step="1"
                                                   placeholder="0"
                                                   :disabled="promoRules.length === 0"
                                                   aria-label="{{ __('Qty promo') }} {{ $prod['product_name'] }}"
                                                   class="form-input mx-auto w-20 text-center font-medium tabular-nums disabled:bg-gray-100" />
                                        </td>

                                        <td class="money text-right font-semibold text-gray-900">
                                            <span x-text="formatRupiah(getItemSubtotal('{{ $key }}'))">Rp0</span>
                                        </td>
                                    </tr>

                                    {{-- Baris rincian promo (muncul otomatis hanya jika Terjual Promo > 0) --}}
                                    <tr x-show="(parseInt(entries['{{ $key }}']?.promo_qty) || 0) > 0"
                                        x-cloak
                                        class="bg-amber-50/60">
                                        <td colspan="6" class="!py-3 !px-5">
                                            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                                                <div class="flex flex-wrap items-center gap-3">
                                                    <span class="badge-warning">{{ __('Promo') }}</span>
                                                    <span class="text-xs text-gray-700">
                                                        {{ __('Fee UMKM otomatis') }}
                                                        <strong class="text-gray-900" x-text="'-' + formatRupiah(getSelectedPromoRule('{{ $key }}')?.owner_fee_reduction || 0)"></strong>
                                                    </span>

                                                    @if ($activePromoRules->count() > 1)
                                                        <select x-model="entries['{{ $key }}'].promo_rule_id"
                                                                aria-label="{{ __('Aturan promo') }} {{ $prod['product_name'] }}"
                                                                class="form-select w-auto py-1 text-xs">
                                                            <template x-for="rule in promoRules" :key="rule.id">
                                                                <option :value="rule.id" x-text="rule.name"></option>
                                                            </template>
                                                        </select>
                                                    @endif
                                                </div>

                                                <div class="flex flex-wrap items-center gap-3">
                                                    <label class="text-xs font-medium text-gray-700" for="member_red_{{ $key }}">
                                                        {{ __('Potongan dari Member:') }}
                                                    </label>

                                                    <div class="inline-flex items-center gap-1">
                                                        <button type="button"
                                                                @click="entries['{{ $key }}'].promo_member_reduction = 0"
                                                                :class="(parseFloat(entries['{{ $key }}'].promo_member_reduction) || 0) === 0 ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'"
                                                                class="rounded-md border px-2 py-1 text-xs font-medium transition">
                                                            Rp0
                                                        </button>
                                                        <button type="button"
                                                                @click="entries['{{ $key }}'].promo_member_reduction = 1000"
                                                                :class="(parseFloat(entries['{{ $key }}'].promo_member_reduction) || 0) === 1000 ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'"
                                                                class="rounded-md border px-2 py-1 text-xs font-medium transition">
                                                            Rp1.000
                                                        </button>
                                                        <button type="button"
                                                                @click="entries['{{ $key }}'].promo_member_reduction = 2000"
                                                                :class="(parseFloat(entries['{{ $key }}'].promo_member_reduction) || 0) === 2000 ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'"
                                                                class="rounded-md border px-2 py-1 text-xs font-medium transition">
                                                            Rp2.000
                                                        </button>
                                                    </div>

                                                    <div class="relative w-28">
                                                        <span class="pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-gray-400">Rp</span>
                                                        <input id="member_red_{{ $key }}"
                                                               type="number"
                                                               x-model.number="entries['{{ $key }}'].promo_member_reduction"
                                                               min="0"
                                                               max="{{ max(0, (int) $prod['normal_member_price'] - 1) }}"
                                                               step="500"
                                                               placeholder="0"
                                                               class="form-input py-1 pl-8 pr-2 text-right text-xs font-medium tabular-nums" />
                                                    </div>

                                                    <span class="text-xs text-gray-600">
                                                        {{ __('Harga promo:') }}
                                                        <strong class="text-gray-900" x-text="formatRupiah(getPromoSellingPrice('{{ $key }}')) + '/pcs'"></strong>
                                                    </span>
                                                </div>
                                            </div>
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
                                :disabled="totalQuantity === 0 || {{ ($noAssignment || $limitReached) ? 'true' : 'false' }}"
                                class="btn-primary flex-1 sm:flex-none">
                            <x-icon name="check" /> {{ __('Simpan Penjualan') }}
                        </button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>
