<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Tambah Mitra') }}"
                       description="{{ __('Opsi cadangan bagi pengelola untuk mendaftarkan mitra secara manual. Kode mitra dibuat otomatis.') }}"
                       :back="route('members.index')" />
    </x-slot>

    <form method="POST"
          action="{{ route('members.store') }}"
          x-data="{ createAccount: {{ old('create_account', '0') == '1' ? 'true' : 'false' }} }"
          class="max-w-3xl space-y-6">
        @csrf

        <x-card title="{{ __('Profil Mitra') }}">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                {{-- Nama Mitra --}}
                <div class="sm:col-span-2">
                    <x-input-label for="name" :value="__('Nama Mitra / Usaha *')" />
                    <x-text-input id="name" name="name" type="text" :value="old('name')" required autofocus placeholder="Contoh: Ibu Siti / Dapur Berkah" />
                    <x-input-error :messages="$errors->get('name')" />
                    <p class="form-hint">{{ __('Kode mitra akan dibuat otomatis oleh sistem (perkiraan: :code).', ['code' => $suggestedCode]) }}</p>
                </div>

                {{-- Telepon / WhatsApp --}}
                <div class="sm:col-span-2">
                    <x-input-label for="phone" :value="__('Nomor WhatsApp / HP')" />
                    <x-text-input id="phone" name="phone" type="text" :value="old('phone')" placeholder="Contoh: 081234567890" />
                    <x-input-error :messages="$errors->get('phone')" />
                    <p class="form-hint">{{ __('Untuk konfirmasi pembayaran atau pengiriman barang.') }}</p>
                </div>

                {{-- Alamat --}}
                <div class="sm:col-span-2">
                    <x-input-label for="address" :value="__('Alamat Domisili / Tempat Usaha')" />
                    <textarea id="address" name="address" rows="3" class="form-textarea" placeholder="Contoh: Jl. Kenanga No. 12, RT 01/02...">{{ old('address') }}</textarea>
                    <x-input-error :messages="$errors->get('address')" />
                </div>

                {{-- Status Keaktifan --}}
                <div class="sm:col-span-2">
                    <label for="is_active" class="flex cursor-pointer items-start gap-3">
                        <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', '1') == '1' ? 'checked' : '' }} class="form-checkbox mt-0.5">
                        <span>
                            <span class="block text-sm font-medium text-gray-900">{{ __('Mitra aktif') }}</span>
                            <span class="block text-xs text-gray-500">{{ __('Mitra aktif dapat langsung menitipkan produk konsinyasi.') }}</span>
                        </span>
                    </label>
                </div>
            </div>
        </x-card>

        <x-card title="{{ __('Akun Login Member (Opsional)') }}" description="{{ __('Centang di bawah jika sekalian ingin membuatkan akun login untuk mitra ini.') }}">
            <div class="space-y-5">
                <label for="create_account" class="flex cursor-pointer items-start gap-3">
                    <input type="checkbox" id="create_account" name="create_account" value="1" x-model="createAccount" class="form-checkbox mt-0.5">
                    <span>
                        <span class="block text-sm font-medium text-gray-900">{{ __('Sekalian buatkan akun login Member') }}</span>
                        <span class="block text-xs text-gray-500">{{ __('Mitra dapat langsung masuk untuk memantau penjualan dan pendapatan.') }}</span>
                    </span>
                </label>

                <div x-show="createAccount" x-cloak class="grid grid-cols-1 gap-5 border-t border-gray-100 pt-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-input-label for="email" :value="__('Email Login Member *')" />
                        <x-text-input id="email" name="email" type="email" :value="old('email')" x-bind:required="createAccount" placeholder="Contoh: siti@umkm.id" />
                        <x-input-error :messages="$errors->get('email')" />
                    </div>

                    <div>
                        <x-input-label for="password" :value="__('Kata Sandi *')" />
                        <x-text-input id="password" name="password" type="password" x-bind:required="createAccount" placeholder="Minimal 8 karakter" />
                        <x-input-error :messages="$errors->get('password')" />
                    </div>

                    <div>
                        <x-input-label for="password_confirmation" :value="__('Ulangi Kata Sandi *')" />
                        <x-text-input id="password_confirmation" name="password_confirmation" type="password" x-bind:required="createAccount" placeholder="Ketik ulang kata sandi" />
                    </div>
                </div>
            </div>

            <x-slot name="footer">
                <a href="{{ route('members.index') }}" class="btn-secondary">{{ __('Batal') }}</a>
                <x-primary-button>{{ __('Simpan Mitra') }}</x-primary-button>
            </x-slot>
        </x-card>
    </form>
</x-app-layout>
