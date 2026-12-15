<x-owner-report :title="__('Laporan Penjualan')">
    <x-slot name="filters">
        @include('daily_sales.filters', ['transactionView' => false])
    </x-slot>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card :label="__('Omzet')" :value="'Rp '.number_format($revenue, 0, ',', '.')" icon="banknotes" />
        <x-stat-card :label="__('Barang Terjual')" :value="number_format($quantity, 0, ',', '.').' pcs'" icon="cart" />
        <x-stat-card :label="__('Lapak dengan Penjualan')" :value="number_format($lapakCount, 0, ',', '.')" icon="store" />
    </div>

    <div class="grid items-start gap-4 xl:grid-cols-2">
        <x-report-breakdown :title="__('Tren Omzet Harian')"
                            :description="__('Hingga 14 tanggal penjualan terakhir dalam filter.')"
                            :rows="$dailyTrend" unit="Rp" />
        <x-report-breakdown :title="__('Omzet per Lapak')" :rows="$lapakTotals" unit="Rp" />
    </div>
</x-owner-report>
