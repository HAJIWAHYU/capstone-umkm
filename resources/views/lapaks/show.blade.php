<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Lapak: :name', ['name' => $lapak->lapak_name]) }}"
                       description="{{ __('Informasi cabang penjualan UMKM.') }}"
                       :back="route('dashboard')" />
    </x-slot>

    <div class="max-w-3xl space-y-6">
        <x-card>
            <div class="flex items-start gap-4">
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-gray-100 text-gray-600">
                    <x-icon name="store" class="h-5 w-5" />
                </span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm text-gray-500">{{ __('Nama Lapak') }}</p>
                    <h2 class="mt-0.5 text-lg font-semibold text-gray-900">{{ $lapak->lapak_name }}</h2>
                </div>
                <x-status-badge :status="$lapak->is_active ? 'AKTIF' : 'NONAKTIF'" />
            </div>

            <dl class="dl mt-4 border-t border-gray-100">
                <div class="dl-row">
                    <dt>{{ __('Alamat') }}</dt>
                    <dd>{{ $lapak->address ?? 'Pusat Distribusi UMKM' }}</dd>
                </div>
                <div class="dl-row">
                    <dt>{{ __('Ongkos Kirim') }}</dt>
                    <dd>
                        @if($lapak->use_shipping)
                            <span class="badge-info">{{ __('Menggunakan Tarif Ongkir') }}</span>
                        @else
                            <span class="badge-neutral">{{ __('Bebas Ongkir (Rp 0)') }}</span>
                        @endif
                    </dd>
                </div>
            </dl>
        </x-card>

        <x-alert type="success"
                 title="{{ __('Penugasan Sah') }}"
                 message="{{ __('Akun Anda memiliki akses resmi untuk mencatat penjualan di lapak ini.') }}" />
    </div>
</x-app-layout>
