<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Catat Barang Masuk') }}"
                       description="{{ Auth::user()->isAdminLapak() ? __('Catat barang titipan yang diantar langsung oleh mitra ke lapak Anda.') : __('Catat barang titipan yang diterima di Gudang Base dan bagikan stok ke lapak tujuan.') }}"
                       :back="route('consignments.index')" />
    </x-slot>

    @php
        $defaultLapakId = $lapaks->count() === 1 ? (string) $lapaks->first()->id : '';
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

    <div class="space-y-6"
         x-data="{
             selectedMemberId: '{{ old('member_id', $preselectedMemberId ?? '') }}',
             defaultLapakId: '{{ $defaultLapakId }}',
             allProducts: {{ json_encode($productsJson) }},
             items: [
                 { product_id: '', lapak_id: '{{ $defaultLapakId }}', quantity: 1 }
             ],
             get availableProducts() {
                 if (!this.selectedMemberId) return [];
                 return this.allProducts.filter(p => p.member_id == this.selectedMemberId);
             },
             onMemberChange() {
                 this.items.forEach(item => {
                     const valid = this.availableProducts.some(p => p.id == item.product_id);
                     if (!valid) item.product_id = '';
                 });
             },
             addItem() {
                 this.items.push({ product_id: '', lapak_id: this.defaultLapakId, quantity: 1 });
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
                 return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
             }
         }"
         x-init="
             @if(old('items'))
                 items = {{ json_encode(old('items')) }};
             @endif
         ">

        @if($errors->any())
            <x-alert type="error" title="{{ __('Mohon periksa data yang Anda masukkan:') }}">
                <ul class="mt-1 list-inside list-disc space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        <form method="POST" action="{{ route('consignments.store') }}" class="space-y-6">
            @csrf

            {{-- Informasi penerimaan --}}
            <x-card title="{{ __('Informasi Penerimaan') }}"
                    description="{{ __('Mitra pemilik barang dan tanggal barang diterima.') }}">
                <div class="space-y-5">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <div>
                            <x-input-label for="member_id">
                                {{ __('Mitra Pemilik Barang') }} <span class="text-rose-600">*</span>
                            </x-input-label>
                            <select id="member_id" name="member_id" x-model="selectedMemberId" @change="onMemberChange()" class="form-select" required autofocus>
                                <option value="">{{ __('-- Pilih Mitra Pemilik Produk --') }}</option>
                                @foreach($members as $m)
                                    <option value="{{ $m->id }}">
                                        {{ $m->name }} ({{ $m->member_code }})
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error :messages="$errors->get('member_id')" />
                        </div>

                        <div>
                            <x-input-label for="consignment_date">
                                {{ __('Tanggal Barang Masuk') }} <span class="text-rose-600">*</span>
                            </x-input-label>
                            <x-text-input id="consignment_date" name="consignment_date" type="date" :value="old('consignment_date', date('Y-m-d'))" required />
                            <p class="form-hint">{{ __('Tanggal barang fisik diterima di gudang base.') }}</p>
                            <x-input-error :messages="$errors->get('consignment_date')" />
                        </div>

                        <div>
                            <x-input-label for="consignment_number" :value="__('Nomor Surat Masuk (Opsional)')" />
                            <x-text-input id="consignment_number" name="consignment_number" type="text" class="uppercase" :value="old('consignment_number', $suggestedNumber)" placeholder="Otomatis dari sistem" />
                            <p class="form-hint">{{ __('Kosongkan agar nomor dibuat otomatis.') }}</p>
                            <x-input-error :messages="$errors->get('consignment_number')" />
                        </div>
                    </div>

                    <div>
                        <x-input-label for="notes" :value="__('Catatan (Opsional)')" />
                        <textarea id="notes" name="notes" rows="2" class="form-textarea" placeholder="Contoh: Diantar langsung oleh Ibu Siti dalam 2 wadah tertutup...">{{ old('notes') }}</textarea>
                        <x-input-error :messages="$errors->get('notes')" />
                    </div>
                </div>
            </x-card>

            {{-- Rincian produk & lapak --}}
            <x-card title="{{ __('Rincian Produk & Lapak Tujuan') }}"
                    description="{{ __('Pilih produk, lapak tujuan, dan jumlah yang diterima.') }}"
                    :padding="false">
                <x-slot name="actions">
                    <button type="button" @click="addItem()" :disabled="!selectedMemberId" class="btn-secondary btn-sm">
                        <x-icon name="plus" /> {{ __('Tambah Baris') }}
                    </button>
                </x-slot>

                {{-- Belum memilih mitra --}}
                <div x-show="!selectedMemberId">
                    <x-empty-state icon="users"
                                   title="{{ __('Pilih mitra pemilik barang terlebih dahulu.') }}"
                                   description="{{ __('Daftar produk akan menyesuaikan dengan produk milik mitra yang dipilih.') }}" />
                </div>

                {{-- Mitra belum memiliki produk aktif --}}
                <div x-show="selectedMemberId && availableProducts.length === 0" class="p-5">
                    <x-alert type="warning"
                             title="{{ __('Mitra ini belum memiliki produk aktif.') }}"
                             message="{{ __('Daftarkan produk untuk mitra ini terlebih dahulu melalui menu Master Produk.') }}" />
                </div>

                {{-- Tabel item konsinyasi --}}
                <div x-show="selectedMemberId && availableProducts.length > 0">
                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="min-w-[220px]">{{ __('Produk') }}</th>
                                    <th class="min-w-[180px]">{{ __('Lapak Tujuan') }}</th>
                                    <th class="w-28">{{ __('Jumlah (pcs)') }}</th>
                                    <th class="text-right">{{ __('Harga Member') }}</th>
                                    <th class="text-right">{{ __('Fee UMKM') }}</th>
                                    <th class="text-right">{{ __('Harga Jual') }}</th>
                                    <th class="text-right">{{ __('Subtotal') }}</th>
                                    <th class="w-12"><span class="sr-only">{{ __('Hapus') }}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                <template x-for="(item, index) in items" :key="index">
                                    <tr>
                                        <td>
                                            <select :name="'items[' + index + '][product_id]'" x-model="item.product_id" class="form-select" required>
                                                <option value="">{{ __('-- Pilih Produk --') }}</option>
                                                <template x-for="prod in availableProducts" :key="prod.id">
                                                    <option :value="prod.id" x-text="prod.name + ' (' + prod.code + ')'"></option>
                                                </template>
                                            </select>
                                        </td>

                                        <td>
                                            <select :name="'items[' + index + '][lapak_id]'" x-model="item.lapak_id" class="form-select" required>
                                                <option value="">{{ __('-- Pilih Lapak --') }}</option>
                                                @foreach($lapaks as $l)
                                                    <option value="{{ $l->id }}">{{ $l->lapak_name }}</option>
                                                @endforeach
                                            </select>
                                        </td>

                                        <td>
                                            <input type="number" :name="'items[' + index + '][quantity]'" x-model.number="item.quantity" min="1" step="1" class="form-input w-24 text-right tabular-nums" required />
                                        </td>

                                        <td class="money text-right">
                                            <span x-text="getProduct(item.product_id) ? formatRupiah(getProduct(item.product_id).member_price) : '-'"></span>
                                        </td>

                                        <td class="money text-right">
                                            <span x-text="getProduct(item.product_id) ? formatRupiah(getProduct(item.product_id).owner_fee) : '-'"></span>
                                        </td>

                                        <td class="money text-right">
                                            <span x-text="getProduct(item.product_id) ? formatRupiah(getProduct(item.product_id).selling_price) : '-'"></span>
                                        </td>

                                        <td class="money text-right font-medium text-gray-900">
                                            <span x-text="getProduct(item.product_id) ? formatRupiah(getProduct(item.product_id).selling_price * (parseInt(item.quantity) || 0)) : '-'"></span>
                                        </td>

                                        <td class="text-right">
                                            <button type="button" @click="removeItem(index)" :disabled="items.length === 1" class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50 hover:text-rose-700" title="{{ __('Hapus baris') }}">
                                                <x-icon name="trash" />
                                                <span class="sr-only">{{ __('Hapus') }}</span>
                                            </button>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    {{-- Ringkasan akumulasi --}}
                    <dl class="grid grid-cols-2 gap-4 border-t border-gray-100 p-5 sm:grid-cols-4">
                        <div>
                            <dt class="text-xs text-gray-500">{{ __('Total Barang Masuk') }}</dt>
                            <dd class="mt-1 text-lg font-semibold text-gray-900 tabular-nums" x-text="totalUnits + ' Pcs'">0 Pcs</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">{{ __('Total Nilai Jual') }}</dt>
                            <dd class="money mt-1 text-lg font-semibold text-brand-700" x-text="formatRupiah(totalSellingValue)">Rp 0</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">{{ __('Hak Pokok Mitra') }}</dt>
                            <dd class="money mt-1 text-lg font-semibold text-gray-900" x-text="formatRupiah(totalMemberValue)">Rp 0</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">{{ __('Fee Bagi Hasil UMKM') }}</dt>
                            <dd class="money mt-1 text-lg font-semibold text-gray-900" x-text="formatRupiah(totalOwnerFeeValue)">Rp 0</dd>
                        </div>
                    </dl>
                </div>

                <x-slot name="footer">
                    <a href="{{ route('consignments.index') }}" class="btn-secondary">
                        {{ __('Batal') }}
                    </a>
                    <button type="submit" :disabled="!selectedMemberId || availableProducts.length === 0" class="btn-primary">
                        {{ __('Simpan Barang Masuk') }}
                    </button>
                </x-slot>
            </x-card>
        </form>
    </div>
</x-app-layout>
