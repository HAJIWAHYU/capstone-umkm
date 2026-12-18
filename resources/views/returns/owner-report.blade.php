@use('App\Models\ProductReturn')

<x-owner-report :title="__('Laporan Retur')">
    <x-slot name="filters">
        @include('returns.filters', ['transactionView' => false])
    </x-slot>

    <div class="grid gap-4 sm:grid-cols-3">
        <x-stat-card :label="__('Retur Tercatat')" :value="number_format($returnCount, 0, ',', '.')" icon="return" />
        <x-stat-card :label="__('Belum Selesai')" :value="number_format($pendingCount, 0, ',', '.')"
                     :hint="__('Catatan sebelum retur baru langsung berstatus Selesai.')" icon="clock" tone="warning" />
        <x-stat-card :label="__('Jumlah Barang Retur')" :value="number_format($quantity, 0, ',', '.').' pcs'"
                     :hint="__('Di luar retur yang dibatalkan.')" icon="cube" />
    </div>

    <x-card :title="__('Status Retur')">
        <ul role="list" class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ([ProductReturn::STATUS_DIAJUKAN_LAPAK, ProductReturn::STATUS_DITERIMA_BASE, ProductReturn::STATUS_SELESAI, ProductReturn::STATUS_DIBATALKAN] as $status)
                <li>
                    <a href="{{ request()->fullUrlWithQuery(['status' => $status, 'view' => 'transactions']) }}"
                       class="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-gray-200 p-3 hover:border-brand-300 hover:bg-brand-50">
                        <x-status-badge :status="$status" />
                        <span class="font-semibold tabular-nums text-gray-900">
                            {{ number_format($statusCounts->get($status, 0), 0, ',', '.') }}
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </x-card>

    <div class="grid items-start gap-4 xl:grid-cols-2">
        <x-report-breakdown :title="__('Produk dengan Retur Terbanyak')" :rows="$productTotals" />
        <x-report-breakdown :title="__('Lapak dengan Retur Terbanyak')" :rows="$lapakTotals" />
    </div>
</x-owner-report>
