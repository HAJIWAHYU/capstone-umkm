<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Ubah Produk') }}"
                       description="{{ $product->product_name }} · {{ $product->product_code }}"
                       :back="route('products.show', $product)" />
    </x-slot>

    <div class="max-w-3xl space-y-6"
         x-data="{
             memberPrice: {{ old('member_price', $product->member_price) }},
             ownerFee: {{ old('default_owner_fee', $product->default_owner_fee) }},
             get sellingPrice() {
                 const mp = parseFloat(this.memberPrice) || 0;
                 const of = parseFloat(this.ownerFee) || 0;
                 return mp + of;
             },
             formatRupiah(val) {
                 return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
             }
         }">

        <x-alert type="info" title="{{ __('Catatan perubahan harga') }}">
            {{ __('Perubahan harga pokok dan fee hanya berlaku untuk barang yang diterima di masa depan. Rekap penjualan yang sudah tersimpan tidak akan berubah.') }}
        </x-alert>

        <form method="POST" action="{{ route('products.update', $product) }}">
            @csrf
            @method('PUT')

            <x-card title="{{ __('Data Produk') }}">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    {{-- Mitra Pemilik Produk --}}
                    <div class="sm:col-span-2">
                        <x-input-label for="member_id" :value="__('Mitra Pemilik *')" />
                        <select id="member_id" name="member_id" class="form-select" required>
                            @foreach($members as $m)
                                <option value="{{ $m->id }}" {{ old('member_id', $product->member_id) == $m->id ? 'selected' : '' }}>
                                    {{ $m->name }} ({{ $m->member_code }}) {{ !$m->is_active ? '[NONAKTIF]' : '' }}
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('member_id')" />
                    </div>

                    {{-- Kode Produk --}}
                    <div>
                        <x-input-label for="product_code" :value="__('Kode Produk (SKU) *')" />
                        <x-text-input id="product_code" name="product_code" type="text" class="uppercase" :value="old('product_code', $product->product_code)" required />
                        <x-input-error :messages="$errors->get('product_code')" />
                    </div>

                    {{-- Nama Produk --}}
                    <div>
                        <x-input-label for="product_name" :value="__('Nama Produk *')" />
                        <x-text-input id="product_name" name="product_name" type="text" :value="old('product_name', $product->product_name)" required />
                        <x-input-error :messages="$errors->get('product_name')" />
                    </div>

                    {{-- Harga Pokok Member --}}
                    <div>
                        <x-input-label for="member_price" :value="__('Harga Pokok Mitra (Rp) *')" />
                        <x-text-input id="member_price" name="member_price" type="number" step="0.01" min="0.01" class="text-right tabular-nums" x-model="memberPrice" required />
                        <x-input-error :messages="$errors->get('member_price')" />
                    </div>

                    {{-- Default Fee Owner --}}
                    <div>
                        <x-input-label for="default_owner_fee" :value="__('Fee UMKM (Rp) *')" />
                        <x-text-input id="default_owner_fee" name="default_owner_fee" type="number" step="0.01" min="0" class="text-right tabular-nums" x-model="ownerFee" required />
                        <x-input-error :messages="$errors->get('default_owner_fee')" />
                    </div>

                    {{-- Kalkulasi harga jual --}}
                    <div class="flex items-center justify-between gap-4 rounded-lg border border-gray-200 bg-gray-50 px-4 py-3 sm:col-span-2">
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ __('Harga Jual ke Pembeli') }}</p>
                            <p class="text-xs text-gray-500">{{ __('Harga Pokok Mitra + Fee UMKM') }}</p>
                        </div>
                        <div class="money text-xl font-semibold text-brand-700" x-text="formatRupiah(sellingPrice)">
                            Rp 0
                        </div>
                    </div>

                    {{-- Status Keaktifan --}}
                    <div class="sm:col-span-2">
                        <label for="is_active" class="flex cursor-pointer items-start gap-3">
                            <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $product->is_active ? '1' : '0') == '1' ? 'checked' : '' }} class="form-checkbox mt-0.5">
                            <span class="text-sm font-medium text-gray-900">{{ __('Produk aktif') }}</span>
                        </label>
                    </div>
                </div>

                <x-slot name="footer">
                    <a href="{{ route('products.show', $product) }}" class="btn-secondary">{{ __('Batal') }}</a>
                    <x-primary-button>{{ __('Simpan Perubahan') }}</x-primary-button>
                </x-slot>
            </x-card>
        </form>
    </div>
</x-app-layout>
