<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Aturan Ongkir Lapak') }}"
                       description="{{ __('Atur tarif potongan ongkos kirim berdasarkan jumlah produk terjual per mitra per hari (maks. :max pcs).', ['max' => $maxAllowedQty]) }}">
            <x-slot name="actions">
                <a href="{{ route('lapaks.index') }}" class="btn-secondary">
                    <x-icon name="store" /> {{ __('Kelola Lapak') }}
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    {{-- Info Lapak yang Menggunakan Ongkir --}}
    <x-alert type="info"
             :title="__('Lapak yang menerapkan potongan ongkir')">
        <p>
            @if ($shippingLapaks->isNotEmpty())
                {{ __('Tarif di bawah berlaku untuk:') }}
                <strong>{{ $shippingLapaks->pluck('lapak_name')->join(', ') }}</strong>.
            @else
                {{ __('Saat ini belum ada lapak yang mengaktifkan potongan ongkir.') }}
            @endif
            {{ __('Perubahan tarif hanya berlaku untuk perhitungan pendapatan berikutnya; pendapatan yang sudah dibayar tidak berubah.') }}
        </p>
    </x-alert>

    @if ($errors->any())
        <x-alert type="error" :title="__('Gagal menyimpan tarif ongkir')">
            <ul class="mt-1 list-inside list-disc space-y-0.5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    {{-- Daftar Tarif Ongkir --}}
    <x-card title="{{ __('Daftar Tarif Ongkir') }}"
            description="{{ __('Pastikan rentang jumlah (pcs) antar tarif aktif tidak saling bertabrakan.') }}"
            :padding="false">
        <div class="table-wrap" x-data="{ editId: {{ old('edit_tariff_id') ? (int) old('edit_tariff_id') : 'null' }} }">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Rentang Jumlah Terjual') }}</th>
                        <th class="text-right">{{ __('Tarif Ongkir') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($tariffs as $tariff)
                        <tr>
                            <td class="font-medium text-gray-900 tabular-nums">
                                {{ $tariff->min_qty }} &ndash; {{ $tariff->max_qty }} pcs
                            </td>
                            <td class="money text-right font-semibold text-gray-900">
                                Rp{{ number_format((float) $tariff->shipping_fee, 0, ',', '.') }}
                            </td>
                            <td>
                                <x-status-badge :status="$tariff->is_active ? 'AKTIF' : 'NONAKTIF'" />
                            </td>
                            <td class="text-right">
                                <div class="flex justify-end gap-1.5">
                                    <button type="button"
                                            @click="editId = (editId === {{ $tariff->id }} ? null : {{ $tariff->id }})"
                                            class="btn-ghost btn-sm">
                                        {{ __('Ubah') }}
                                    </button>
                                    <form method="POST" action="{{ route('shipping-tariffs.destroy', $tariff) }}" onsubmit="return confirm('Hapus atau nonaktifkan tarif ongkir ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost btn-sm text-rose-600 hover:bg-rose-50 hover:text-rose-700">
                                            {{ __('Hapus') }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        {{-- Form Ubah Inline --}}
                        <tr x-show="editId === {{ $tariff->id }}" x-cloak class="bg-gray-50">
                            <td colspan="4" class="!p-4">
                                <form method="POST" action="{{ route('shipping-tariffs.update', $tariff) }}" class="space-y-4">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="edit_tariff_id" value="{{ $tariff->id }}">

                                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-4">
                                        <div>
                                            <x-input-label for="min_qty_{{ $tariff->id }}" :value="__('Min. Qty (pcs) *')" />
                                            <x-text-input id="min_qty_{{ $tariff->id }}" name="min_qty" type="number" min="1" max="{{ $maxAllowedQty }}"
                                                          :value="old('edit_tariff_id') == $tariff->id ? old('min_qty') : $tariff->min_qty" required />
                                        </div>
                                        <div>
                                            <x-input-label for="max_qty_{{ $tariff->id }}" :value="__('Maks. Qty (pcs) *')" />
                                            <x-text-input id="max_qty_{{ $tariff->id }}" name="max_qty" type="number" min="1" max="{{ $maxAllowedQty }}"
                                                          :value="old('edit_tariff_id') == $tariff->id ? old('max_qty') : $tariff->max_qty" required />
                                        </div>
                                        <div>
                                            <x-input-label for="shipping_fee_{{ $tariff->id }}" :value="__('Tarif Ongkir (Rp) *')" />
                                            <x-text-input id="shipping_fee_{{ $tariff->id }}" name="shipping_fee" type="number" min="0" step="500"
                                                          :value="old('edit_tariff_id') == $tariff->id ? old('shipping_fee') : (int) $tariff->shipping_fee" required />
                                        </div>
                                        <div class="flex items-end pb-2">
                                            <label class="flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-900">
                                                <input type="checkbox" name="is_active" value="1"
                                                       {{ (old('edit_tariff_id') == $tariff->id ? old('is_active') : $tariff->is_active) ? 'checked' : '' }}
                                                       class="form-checkbox">
                                                <span>{{ __('Aktif') }}</span>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="flex justify-end gap-2">
                                        <button type="button" @click="editId = null" class="btn-secondary btn-sm">{{ __('Batal') }}</button>
                                        <x-primary-button class="btn-sm">{{ __('Simpan Perubahan') }}</x-primary-button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="!p-0">
                                <x-empty-state icon="truck"
                                               title="{{ __('Belum ada tarif ongkir') }}"
                                               description="{{ __('Tambahkan aturan tarif ongkir pertama di bawah ini.') }}" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-card>

    {{-- Form Tambah Tarif Baru --}}
    <form method="POST" action="{{ route('shipping-tariffs.store') }}" class="max-w-3xl">
        @csrf
        <x-card title="{{ __('Tambah Aturan Tarif Ongkir Baru') }}"
                description="{{ __('Contoh: 1 sampai 10 pcs dikenakan ongkir Rp5.000.') }}">
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <div>
                    <x-input-label for="new_min_qty" :value="__('Jumlah Minimal (pcs) *')" />
                    <x-text-input id="new_min_qty" name="min_qty" type="number" min="1" max="{{ $maxAllowedQty }}"
                                  :value="! old('edit_tariff_id') ? old('min_qty') : ''" required placeholder="Contoh: 1" />
                </div>
                <div>
                    <x-input-label for="new_max_qty" :value="__('Jumlah Maksimal (pcs) *')" />
                    <x-text-input id="new_max_qty" name="max_qty" type="number" min="1" max="{{ $maxAllowedQty }}"
                                  :value="! old('edit_tariff_id') ? old('max_qty') : ''" required placeholder="Contoh: 10" />
                </div>
                <div>
                    <x-input-label for="new_shipping_fee" :value="__('Tarif Ongkir (Rp) *')" />
                    <x-text-input id="new_shipping_fee" name="shipping_fee" type="number" min="0" step="500"
                                  :value="! old('edit_tariff_id') ? old('shipping_fee') : ''" required placeholder="Contoh: 5000" />
                </div>

                <div class="sm:col-span-3">
                    <label for="new_is_active" class="flex cursor-pointer items-center gap-2 text-sm font-medium text-gray-900">
                        <input type="checkbox" id="new_is_active" name="is_active" value="1" checked class="form-checkbox">
                        <span>{{ __('Aktifkan tarif ini segera') }}</span>
                    </label>
                </div>
            </div>

            <x-slot name="footer">
                <x-primary-button>{{ __('Tambah Tarif Ongkir') }}</x-primary-button>
            </x-slot>
        </x-card>
    </form>
</x-app-layout>
