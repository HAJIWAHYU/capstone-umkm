<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Ruang Kerja Kasir Lapak') }}">
            <p class="mt-1 text-sm text-gray-500">
                {{ __('Selamat bertugas, :name', ['name' => $user->name]) }}
                <span class="text-gray-300">&middot;</span>
                {{ now()->translatedFormat('l, d F Y') }}
            </p>
            <x-slot name="actions">
                <span class="badge-neutral">{{ __('ADMIN_LAPAK') }}</span>
                <a href="{{ route('returns.create') }}" class="btn-secondary">
                    <x-icon name="return" /> {{ __('Ajukan Retur') }}
                </a>
                <a href="{{ route('daily-sales.create') }}" class="btn-primary">
                    <x-icon name="plus" /> {{ __('Input Penjualan') }}
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <x-card :title="__('Lapak Penugasan Anda Hari Ini')" :description="__('Lapak dengan jadwal tugas aktif untuk akun Anda.')" :padding="false">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Lapak') }}</th>
                        <th>{{ __('Alamat') }}</th>
                        <th>{{ __('Ongkir') }}</th>
                        <th>{{ __('Masa Tugas') }}</th>
                        <th class="text-right"><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @if($activeLapaks->isEmpty())
                        <tr>
                            <td colspan="5" class="!p-0">
                                <x-empty-state icon="store"
                                               title="{{ __('Belum Ada Lapak yang Ditugaskan') }}"
                                               description="{{ __('Akun Anda belum memiliki penugasan lapak aktif. Hubungi Admin Gudang Base atau Owner untuk menambahkan jadwal tugas Anda.') }}" />
                            </td>
                        </tr>
                    @else
                        @foreach($activeLapaks as $lapak)
                            <tr>
                                <td class="font-medium text-gray-900">{{ $lapak->lapak_name }}</td>
                                <td class="text-gray-600">{{ $lapak->address ?? __('Alamat cabang UMKM') }}</td>
                                <td>
                                    <span class="{{ $lapak->use_shipping ? 'badge-info' : 'badge-neutral' }}">
                                        {{ $lapak->use_shipping ? 'Ada Ongkir' : 'Bebas Ongkir' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap text-gray-600">
                                    {{ $lapak->pivot->start_date ? \Carbon\Carbon::parse($lapak->pivot->start_date)->format('d M Y') : '-' }} s/d {{ $lapak->pivot->end_date ? \Carbon\Carbon::parse($lapak->pivot->end_date)->format('d M Y') : 'Seterusnya' }}
                                </td>
                                <td class="text-right">
                                    <a href="{{ route('lapaks.show', $lapak) }}" class="btn-ghost btn-sm">
                                        {{ __('Buka Lapak') }} <x-icon name="chevron-right" />
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    @endif
                </tbody>
            </table>
        </div>
    </x-card>

    <section class="space-y-3">
        <h2 class="section-title">{{ __('Apa yang ingin Anda lakukan?') }}</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <x-stat-card :label="__('Catat Penjualan Hari Ini')"
                         :hint="__('Catat jumlah produk titipan yang terjual. Total uang dihitung otomatis.')"
                         icon="cart" tone="brand" :href="route('daily-sales.create')" />
            <x-stat-card :label="__('Riwayat Penjualan')"
                         :hint="__('Daftar penjualan harian yang sudah dicatat.')"
                         icon="document" :href="route('daily-sales.index')" />
            <x-stat-card :label="__('Ajukan Retur Barang')"
                         :hint="__('Produk tidak laku, basi, atau rusak dikembalikan ke gudang pusat agar stok dicocokkan.')"
                         icon="return" :href="route('returns.create')" />
            <x-stat-card :label="__('Riwayat Retur')"
                         :hint="__('Status pengembalian barang ke gudang pusat.')"
                         icon="inbox" :href="route('returns.index')" />
        </div>
    </section>
</x-app-layout>
