<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Ubah Data Mitra') }}"
                       description="{{ $member->name }} · {{ $member->member_code }}"
                       :back="route('members.show', $member)" />
    </x-slot>

    <form method="POST" action="{{ route('members.update', $member) }}" class="max-w-3xl">
        @csrf
        @method('PUT')

        <x-card title="{{ __('Profil Mitra') }}">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                {{-- Kode Mitra --}}
                <div>
                    <x-input-label for="member_code" :value="__('Kode Mitra *')" />
                    <x-text-input id="member_code" name="member_code" type="text" class="uppercase" :value="old('member_code', $member->member_code)" required />
                    <x-input-error :messages="$errors->get('member_code')" />
                </div>

                {{-- Nama Mitra --}}
                <div>
                    <x-input-label for="name" :value="__('Nama Mitra / Usaha *')" />
                    <x-text-input id="name" name="name" type="text" :value="old('name', $member->name)" required />
                    <x-input-error :messages="$errors->get('name')" />
                </div>

                {{-- Telepon / WhatsApp --}}
                <div class="sm:col-span-2">
                    <x-input-label for="phone" :value="__('Nomor WhatsApp / HP')" />
                    <x-text-input id="phone" name="phone" type="text" :value="old('phone', $member->phone)" />
                    <x-input-error :messages="$errors->get('phone')" />
                </div>

                {{-- Alamat --}}
                <div class="sm:col-span-2">
                    <x-input-label for="address" :value="__('Alamat Domisili / Tempat Usaha')" />
                    <textarea id="address" name="address" rows="3" class="form-textarea">{{ old('address', $member->address) }}</textarea>
                    <x-input-error :messages="$errors->get('address')" />
                </div>

                {{-- Status Keaktifan --}}
                <div class="sm:col-span-2">
                    <label for="is_active" class="flex cursor-pointer items-start gap-3">
                        <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $member->is_active ? '1' : '0') == '1' ? 'checked' : '' }} class="form-checkbox mt-0.5">
                        <span class="text-sm font-medium text-gray-900">{{ __('Mitra aktif') }}</span>
                    </label>
                </div>
            </div>

            <x-slot name="footer">
                <a href="{{ route('members.show', $member) }}" class="btn-secondary">{{ __('Batal') }}</a>
                <x-primary-button>{{ __('Simpan Perubahan') }}</x-primary-button>
            </x-slot>
        </x-card>
    </form>
</x-app-layout>
