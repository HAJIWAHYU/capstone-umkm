<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Tambah Produk') }}"
                       description="{{ __('Daftarkan produk titipan mitra beserta harga pokok dan fee UMKM.') }}"
                       :back="route('products.index')" />
    </x-slot>

    <div class="max-w-3xl"
         x-data="{
             memberPrice: {{ old('member_price', 0) }},
             ownerFee: {{ old('default_owner_fee', 0) }},
             get sellingPrice() {
                 const mp = parseFloat(this.memberPrice) || 0;
                 const of = parseFloat(this.ownerFee) || 0;
                 return mp + of;
             },
             formatRupiah(val) {
                 return 'Rp ' + new Intl.NumberFormat('id-ID').format(val);
             }
         }">
        <form method="POST" action="{{ route('products.store') }}">
            @csrf

            <x-card title="{{ __('Data Produk') }}">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    {{-- Mitra Pemilik Produk --}}
                    <div class="sm:col-span-2">
                        <x-input-label for="member_id" :value="__('Mitra Pemilik *')" />
                        <select id="member_id" name="member_id" class="form-select" required autofocus>
                            <option value="">{{ __('-- Pilih mitra --') }}</option>
                            @foreach($members as $m)
                                <option value="{{ $m->id }}" {{ old('member_id') == $m->id ? 'selected' : '' }}>
                                    {{ $m->name }} ({{ $m->member_code }})
                                </option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('member_id')" />
                        <p class="form-hint">{{ __('Setiap produk harus terhubung dengan mitra yang sah.') }}</p>
                    </div>

                    {{-- Kode Produk --}}
                    <div>
                        <x-input-label for="product_code" :value="__('Kode Produk (SKU) *')" />
                        <x-text-input id="product_code" name="product_code" type="text" class="uppercase" :value="old('product_code')" required placeholder="Contoh: PRD-001" />
                        <x-input-error :messages="$errors->get('product_code')" />
                        <p class="form-hint">{{ __('Kode singkat untuk mempermudah kasir mencari produk.') }}</p>
                    </div>

                    {{-- Nama Produk --}}
                    <div>
                        <x-input-label for="product_name" :value="__('Nama Produk *')" />
                        <x-text-input id="product_name" name="product_name" type="text" :value="old('product_name')" required placeholder="Contoh: Keripik Singkong Balado 250g" />
                        <x-input-error :messages="$errors->get('product_name')" />
                    </div>

                    {{-- Harga Pokok Member --}}
                    <div>
                        <x-input-label for="member_price" :value="__('Harga Pokok Mitra (Rp) *')" />
                        <x-text-input id="member_price" name="member_price" type="number" step="0.01" min="0.01" class="text-right tabular-nums" x-model="memberPrice" required placeholder="0" />
                        <x-input-error :messages="$errors->get('member_price')" />
                        <p class="form-hint">{{ __('Uang bersih hak mitra per pcs.') }}</p>
                    </div>

                    {{-- Default Fee Owner --}}
                    <div>
                        <x-input-label for="default_owner_fee" :value="__('Fee UMKM (Rp) *')" />
                        <x-text-input id="default_owner_fee" name="default_owner_fee" type="number" step="0.01" min="0" class="text-right tabular-nums" x-model="ownerFee" required placeholder="0" />
                        <x-input-error :messages="$errors->get('default_owner_fee')" />
                        <p class="form-hint">{{ __('Bagi hasil untuk UMKM per pcs.') }}</p>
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
                            <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }} class="form-checkbox mt-0.5">
                            <span>
                                <span class="block text-sm font-medium text-gray-900">{{ __('Produk aktif') }}</span>
                                <span class="block text-xs text-gray-500">{{ __('Siap diterima di base dan dijual di lapak.') }}</span>
                            </span>
                        </label>
                    </div>
                </div>

                <x-slot name="footer">
                    <a href="{{ route('products.index') }}" class="btn-secondary">{{ __('Batal') }}</a>
                    <x-primary-button>{{ __('Simpan Produk') }}</x-primary-button>
                </x-slot>
            </x-card>
        </form>
    </div>
</x-app-layout>
