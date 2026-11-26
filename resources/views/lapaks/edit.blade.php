<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Ubah Data Lapak') }}"
                       description="{{ $lapak->lapak_name }}"
                       :back="route('lapaks.show', $lapak)" />
    </x-slot>

    <div class="max-w-3xl space-y-6">
        <form method="POST" action="{{ route('lapaks.update', $lapak) }}">
            @csrf
            @method('PUT')

            <x-card title="{{ __('Informasi Lapak') }}">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <x-input-label for="lapak_name" :value="__('Nama Lapak *')" />
                        <x-text-input id="lapak_name" name="lapak_name" type="text" :value="old('lapak_name', $lapak->lapak_name)" required autofocus />
                        <x-input-error :messages="$errors->get('lapak_name')" />
                    </div>

                    <div class="sm:col-span-2">
                        <x-input-label for="address" :value="__('Alamat / Lokasi Lapak')" />
                        <textarea id="address" name="address" rows="3" class="form-textarea">{{ old('address', $lapak->address) }}</textarea>
                        <x-input-error :messages="$errors->get('address')" />
                    </div>

                    <div class="sm:col-span-2 space-y-3">
                        <label for="use_shipping" class="flex cursor-pointer items-start gap-3">
                            <input type="checkbox" id="use_shipping" name="use_shipping" value="1" {{ old('use_shipping', $lapak->use_shipping ? '1' : '0') == '1' ? 'checked' : '' }} class="form-checkbox mt-0.5">
                            <span>
                                <span class="block text-sm font-medium text-gray-900">{{ __('Gunakan potongan ongkos kirim') }}</span>
                                <span class="block text-xs text-gray-500">{{ __('Centang jika pengiriman barang ke lapak ini dikenakan tarif ongkir untuk mitra.') }}</span>
                            </span>
                        </label>

                        <label for="allow_direct_consignment" class="flex cursor-pointer items-start gap-3">
                            <input type="checkbox" id="allow_direct_consignment" name="allow_direct_consignment" value="1" {{ old('allow_direct_consignment', $lapak->allow_direct_consignment ? '1' : '0') == '1' ? 'checked' : '' }} class="form-checkbox mt-0.5">
                            <span>
                                <span class="block text-sm font-medium text-gray-900">{{ __('Barang masuk diinput langsung oleh Admin Lapak') }}</span>
                                <span class="block text-xs text-gray-500">{{ __('Centang jika mitra mengantar barang langsung ke lapak ini (mis. Lapak Megaasri). Jika tidak, barang masuk diinput oleh Admin Pusat.') }}</span>
                            </span>
                        </label>

                        <label for="is_active" class="flex cursor-pointer items-start gap-3">
                            <input type="checkbox" id="is_active" name="is_active" value="1" {{ old('is_active', $lapak->is_active ? '1' : '0') == '1' ? 'checked' : '' }} class="form-checkbox mt-0.5">
                            <span>
                                <span class="block text-sm font-medium text-gray-900">{{ __('Lapak aktif') }}</span>
                                <span class="block text-xs text-gray-500">{{ __('Nonaktifkan jika lapak sedang tutup atau tidak beroperasi sementara.') }}</span>
                            </span>
                        </label>
                    </div>
                </div>

                <x-slot name="footer">
                    <a href="{{ route('lapaks.show', $lapak) }}" class="btn-secondary">{{ __('Batal') }}</a>
                    <x-primary-button>{{ __('Simpan Perubahan') }}</x-primary-button>
                </x-slot>
            </x-card>
        </form>

        @can('delete', $lapak)
            <x-card title="{{ __('Hapus / Nonaktifkan Lapak') }}">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <p class="text-sm text-gray-600">
                        {{ __('Jika lapak sudah memiliki riwayat transaksi, lapak hanya akan dinonaktifkan agar catatan keuangan tetap aman.') }}
                    </p>
                    <form method="POST" action="{{ route('lapaks.destroy', $lapak) }}" onsubmit="return confirm('Yakin ingin menghapus atau menonaktifkan lapak ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger shrink-0">{{ __('Hapus Lapak') }}</button>
                    </form>
                </div>
            </x-card>
        @endcan
    </div>
</x-app-layout>
