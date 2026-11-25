<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Tambah Mitra') }}"
                       description="{{ __('Daftarkan mitra produsen titip jual baru.') }}"
                       :back="route('members.index')" />
    </x-slot>

    <form method="POST" action="{{ route('members.store') }}" class="max-w-3xl">
        @csrf

        <x-card title="{{ __('Profil Mitra') }}">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                {{-- Kode Mitra --}}
                <div>
                    <x-input-label for="member_code" :value="__('Kode Mitra *')" />
                    <x-text-input id="member_code" name="member_code" type="text" class="uppercase" :value="old('member_code', $suggestedCode)" required autofocus />
                    <x-input-error :messages="$errors->get('member_code')" />
                    <p class="form-hint">{{ __('Harus unik, mis. MBR-001. Terisi otomatis dengan saran kode.') }}</p>
                </div>

                {{-- Nama Mitra --}}
                <div>
                    <x-input-label for="name" :value="__('Nama Mitra / Usaha *')" />
                    <x-text-input id="name" name="name" type="text" :value="old('name')" required placeholder="Contoh: Ibu Siti / Dapur Berkah" />
                    <x-input-error :messages="$errors->get('name')" />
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
                            <span class="block text-xs text-gray-500">{{ __('Mitra aktif dapat menitipkan produk konsinyasi.') }}</span>
                        </span>
                    </label>
                </div>
            </div>

            <x-slot name="footer">
                <a href="{{ route('members.index') }}" class="btn-secondary">{{ __('Batal') }}</a>
                <x-primary-button>{{ __('Simpan Mitra') }}</x-primary-button>
            </x-slot>
        </x-card>
    </form>
</x-app-layout>
