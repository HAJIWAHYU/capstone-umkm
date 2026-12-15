<x-owner-report :title="__('Laporan Titip Jual')">
    <x-slot name="filters">
        @include('consignments.filters', ['transactionView' => false])
    </x-slot>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card :label="__('Barang Masuk')" :value="number_format($quantity, 0, ',', '.').' pcs'" icon="cube" />
        <x-stat-card :label="__('Penerimaan Titipan')" :value="number_format($consignmentCount, 0, ',', '.')" icon="document" />
        <x-stat-card :label="__('Lapak Penerima')" :value="number_format($lapakCount, 0, ',', '.')" icon="store" />
    </div>

    <x-report-breakdown :title="__('Distribusi Barang per Lapak')" :rows="$lapakTotals" />
</x-owner-report>
