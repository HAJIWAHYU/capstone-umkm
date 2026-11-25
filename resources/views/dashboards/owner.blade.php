<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Dashboard Owner') }}"
                       description="{{ __('Selamat datang, :name. Pantau seluruh lapak, penjualan, dan bagi hasil mitra.', ['name' => $user->name]) }}">
            <x-slot name="actions">
                <span class="badge-neutral">{{ __('OWNER') }}</span>
                <a href="{{ route('settlements.index') }}" class="btn-primary">
                    <x-icon name="wallet" /> {{ __('Tagihan Siap Bayar') }}
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <section class="space-y-3">
        <h2 class="section-title">{{ __('Apa yang ingin Anda lakukan?') }}</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card :label="__('Penjualan Multi-Lapak')"
                         :hint="__('Rekap penjualan produk titipan di semua lapak.')"
                         icon="chart" :href="route('daily-sales.index')" />
            <x-stat-card :label="__('Bagi Hasil & Settlement')"
                         :hint="__('Pendapatan bersih anggota, fee UMKM, dan verifikasi pembayaran.')"
                         icon="wallet" tone="brand" :href="route('settlements.index')" />
            <x-stat-card :label="__('Anggota & Lapak')"
                         :hint="__('Data mitra, jadwal kasir, produk, dan tarif ongkir.')"
                         icon="users" :href="route('members.index')" />
            <x-stat-card :label="__('Riwayat & Kuitansi')"
                         :hint="__('Bukti transfer dan arsip kuitansi pembayaran mitra.')"
                         icon="banknotes" :href="route('payments.index')" />
        </div>
    </section>
</x-app-layout>
