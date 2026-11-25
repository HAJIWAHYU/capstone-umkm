<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Operasional Gudang') }}"
                       description="{{ __('Halo, :name. Kelola titipan masuk, retur lapak, dan pembayaran member.', ['name' => $user->name]) }}">
            <x-slot name="actions">
                <span class="badge-neutral">{{ __('ADMIN_BASE') }}</span>
                <a href="{{ route('consignments.create') }}" class="btn-primary">
                    <x-icon name="plus" /> {{ __('Terima Titipan Baru') }}
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <section class="space-y-3">
        <h2 class="section-title">{{ __('Barang') }}</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-stat-card :label="__('Penerimaan Konsinyasi')"
                         :hint="__('Riwayat barang titipan dari anggota dan distribusi ke lapak.')"
                         icon="truck" :href="route('consignments.index')" />
            <x-stat-card :label="__('Penerimaan Retur Lapak')"
                         :hint="__('Cek fisik barang sisa dari lapak dan konfirmasi penerimaan.')"
                         icon="return" :href="route('returns.index')" />
            <x-stat-card :label="__('Katalog Produk')"
                         :hint="__('Produk titipan mitra beserta harganya.')"
                         icon="cube" :href="route('products.index')" />
        </div>
    </section>

    <section class="space-y-3">
        <h2 class="section-title">{{ __('Keuangan & Anggota') }}</h2>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-stat-card :label="__('Tagihan Siap Bayar')"
                         :hint="__('Cairkan hasil penjualan bersih anggota (sudah dipotong ongkir).')"
                         icon="wallet" tone="brand" :href="route('settlements.index')" />
            <x-stat-card :label="__('Riwayat Pembayaran')"
                         :hint="__('Arsip transfer dan cetak kuitansi.')"
                         icon="banknotes" :href="route('payments.index')" />
            <x-stat-card :label="__('Kelola Anggota')"
                         :hint="__('Data mitra titip jual dan kontaknya.')"
                         icon="users" :href="route('members.index')" />
        </div>
    </section>
</x-app-layout>
