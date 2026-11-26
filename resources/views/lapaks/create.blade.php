<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Tambah Lapak') }}"
                       description="{{ __('Buat cabang lapak baru dan opsional langsung buatkan akun Admin Lapak.') }}"
                       :back="route('lapaks.index')" />
    </x-slot>

    <form method="POST"
          action="{{ route('lapaks.store') }}"
          x-data="{ createAdmin: {{ old('create_admin', '1') == '1' ? 'true' : 'false' }} }"
          class="max-w-3xl space-y-6">
        @csrf

        {{-- Bagian 1: Informasi Lapak --}}
        <x-card title="{{ __('Informasi Lapak') }}">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <x-input-label for="lapak_name" :value="__('Nama Lapak *')" />
                    <x-text-input id="lapak_name" name="lapak_name" type="text" :value="old('lapak_name')" required autofocus placeholder="Contoh: Lapak Pasar Baru" />
                    <x-input-error :messages="$errors->get('lapak_name')" />
                </div>

                <div class="sm:col-span-2">
                    <x-input-label for="address" :value="__('Alamat / Lokasi Lapak')" />
                    <textarea id="address" name="address" rows="3" class="form-textarea" placeholder="Contoh: Jl. Sudirman No. 45, Depan Pasar...">{{ old('address') }}</textarea>
                    <x-input-error :messages="$errors->get('address')" />
                </div>

                <div class="sm:col-span-2 space-y-3">
                    <label for="use_shipping" class="flex cursor-pointer items-start gap-3">
                        <input type="checkbox" id="use_shipping" name="use_shipping" value="1" {{ old('use_shipping') == '1' ? 'checked' : '' }} class="form-checkbox mt-0.5">
                        <span>
                            <span class="block text-sm font-medium text-gray-900">{{ __('Gunakan potongan ongkos kirim') }}</span>
                            <span class="block text-xs text-gray-500">{{ __('Centang jika pengiriman barang ke lapak ini dikenakan tarif ongkir untuk mitra.') }}</span>
                        </span>
                    </label>

                    <label for="allow_direct_consignment" class="flex cursor-pointer items-start gap-3">
                        <input type="checkbox" id="allow_direct_consignment" name="allow_direct_consignment" value="1" {{ old('allow_direct_consignment') == '1' ? 'checked' : '' }} class="form-checkbox mt-0.5">
                        <span>
                            <span class="block text-sm font-medium text-gray-900">{{ __('Barang masuk diinput langsung oleh Admin Lapak') }}</span>
                            <span class="block text-xs text-gray-500">{{ __('Centang jika mitra mengantar barang langsung ke lapak ini (mis. Lapak Megaasri). Jika tidak, barang masuk diinput oleh Admin Pusat.') }}</span>
                        </span>
                    </label>

                    <label for="is_active" class="flex cursor-pointer items-start gap-3">
                        <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }} class="form-checkbox mt-0.5">
                        <span>
                            <span class="block text-sm font-medium text-gray-900">{{ __('Lapak aktif') }}</span>
                            <span class="block text-xs text-gray-500">{{ __('Lapak aktif dapat menerima distribusi barang dan mencatat penjualan harian.') }}</span>
                        </span>
                    </label>
                </div>
            </div>
        </x-card>

        {{-- Bagian 2: Akun Admin Lapak (Opsional) --}}
        <x-card title="{{ __('Akun Admin Lapak (Kasir)') }}" description="{{ __('Anda bisa langsung membuat akun login untuk penjaga lapak ini, atau menambahkannya nanti di halaman detail lapak.') }}">
            <div class="space-y-5">
                <label for="create_admin" class="flex cursor-pointer items-start gap-3">
                    <input type="checkbox" id="create_admin" name="create_admin" value="1" x-model="createAdmin" class="form-checkbox mt-0.5">
                    <span>
                        <span class="block text-sm font-medium text-gray-900">{{ __('Sekalian buat akun Admin Lapak baru') }}</span>
                        <span class="block text-xs text-gray-500">{{ __('Akun otomatis mendapat peran Admin Lapak dan langsung ditugaskan ke lapak ini.') }}</span>
                    </span>
                </label>

                <div x-show="createAdmin" x-cloak class="grid grid-cols-1 gap-5 border-t border-gray-100 pt-5 sm:grid-cols-2">
                    <div>
                        <x-input-label for="admin_name" :value="__('Nama Admin Lapak *')" />
                        <x-text-input id="admin_name" name="admin_name" type="text" :value="old('admin_name')" x-bind:required="createAdmin" placeholder="Contoh: Rina Kasir" />
                        <x-input-error :messages="$errors->get('admin_name')" />
                    </div>

                    <div>
                        <x-input-label for="admin_email" :value="__('Email Login Admin *')" />
                        <x-text-input id="admin_email" name="admin_email" type="email" :value="old('admin_email')" x-bind:required="createAdmin" placeholder="Contoh: rina.lapak@umkm.id" />
                        <x-input-error :messages="$errors->get('admin_email')" />
                    </div>

                    <div>
                        <x-input-label for="admin_password" :value="__('Kata Sandi *')" />
                        <x-text-input id="admin_password" name="admin_password" type="password" x-bind:required="createAdmin" placeholder="Minimal 8 karakter" />
                        <x-input-error :messages="$errors->get('admin_password')" />
                    </div>

                    <div>
                        <x-input-label for="admin_password_confirmation" :value="__('Ulangi Kata Sandi *')" />
                        <x-text-input id="admin_password_confirmation" name="admin_password_confirmation" type="password" x-bind:required="createAdmin" placeholder="Ketik ulang kata sandi" />
                    </div>

                    <div>
                        <x-input-label for="start_date" :value="__('Tanggal Mulai Tugas')" />
                        <x-text-input id="start_date" name="start_date" type="date" :value="old('start_date', now()->toDateString())" />
                        <x-input-error :messages="$errors->get('start_date')" />
                    </div>

                    <div>
                        <x-input-label for="end_date" :value="__('Tanggal Selesai Tugas (Opsional)')" />
                        <x-text-input id="end_date" name="end_date" type="date" :value="old('end_date')" />
                        <x-input-error :messages="$errors->get('end_date')" />
                        <p class="form-hint">{{ __('Kosongkan jika bertugas seterusnya.') }}</p>
                    </div>
                </div>
            </div>

            <x-slot name="footer">
                <a href="{{ route('lapaks.index') }}" class="btn-secondary">{{ __('Batal') }}</a>
                <x-primary-button>{{ __('Simpan Lapak') }}</x-primary-button>
            </x-slot>
        </x-card>
    </form>
</x-app-layout>
