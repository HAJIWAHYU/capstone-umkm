<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Ruang Kerja Karyawan') }}">
            <p class="mt-1 text-sm text-gray-500">
                {{ __('Selamat bertugas, :name', ['name' => $user->name]) }}
                <span class="text-gray-300">&middot;</span>
                {{ now()->translatedFormat('l, d F Y') }}
            </p>
            <x-slot name="actions">
                <span class="badge-neutral">{{ __('Karyawan') }}</span>
                <a href="{{ route('returns.create') }}" class="btn-secondary">
                    <x-icon name="return" /> {{ __('Ajukan Retur') }}
                </a>
                <a href="{{ route('daily-sales.create') }}" class="btn-primary">
                    <x-icon name="plus" /> {{ __('Input Penjualan') }}
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <section class="space-y-3" aria-labelledby="assigned-lapaks">
        <h2 id="assigned-lapaks" class="section-title">{{ __('Lapak Penugasan Hari Ini') }}</h2>

        @if ($activeLapaks->isEmpty())
            <div class="card">
                <x-empty-state icon="store"
                               title="{{ __('Belum Ada Lapak yang Ditugaskan') }}"
                               description="{{ __('Akun Anda belum memiliki penugasan lapak aktif. Hubungi Admin Gudang Base atau Owner untuk menambahkan jadwal tugas Anda.') }}" />
            </div>
        @else
            <ul role="list" class="space-y-3">
                @foreach ($activeLapaks as $lapak)
                    <li class="card grid gap-4 p-4 sm:p-5 md:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_auto] md:items-center md:gap-5">
                        <div class="flex min-w-0 items-start gap-3">
                            <div class="grid h-12 w-12 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700 ring-1 ring-inset ring-brand-100">
                                <x-icon name="store" class="h-6 w-6" />
                            </div>
                            <div class="min-w-0">
                                <h3 class="break-words text-base font-semibold text-gray-900">{{ $lapak->lapak_name }}</h3>
                                @if (filled($lapak->address))
                                    <p class="break-words text-sm text-gray-600">{{ $lapak->address }}</p>
                                @endif
                                <span @class(['mt-2', 'badge-info' => $lapak->use_shipping, 'badge-success' => ! $lapak->use_shipping])>
                                    <x-icon :name="$lapak->use_shipping ? 'truck' : 'check'" class="h-3.5 w-3.5" />
                                    {{ $lapak->use_shipping ? __('Ada Ongkir') : __('Bebas Ongkir') }}
                                </span>
                            </div>
                        </div>

                        <dl class="rounded-lg bg-gray-50 px-3 py-2.5">
                            <dt class="flex items-center gap-1.5 text-xs font-medium text-gray-600">
                                <x-icon name="calendar" class="h-4 w-4" />
                                {{ __('Masa Tugas') }}
                            </dt>
                            <dd class="mt-1 text-sm font-medium text-gray-900">
                                {{ $lapak->pivot->start_date ? \Carbon\Carbon::parse($lapak->pivot->start_date)->translatedFormat('d M Y') : '–' }}
                                &ndash;
                                {{ $lapak->pivot->end_date ? \Carbon\Carbon::parse($lapak->pivot->end_date)->translatedFormat('d M Y') : __('Seterusnya') }}
                            </dd>
                        </dl>

                        <a href="{{ route('lapaks.show', $lapak) }}" class="btn-ghost w-full justify-between md:w-auto"
                           aria-label="{{ __('Buka Lapak: :name', ['name' => $lapak->lapak_name]) }}">
                            {{ __('Buka Lapak') }}
                            <x-icon name="chevron-right" class="h-4 w-4" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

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
