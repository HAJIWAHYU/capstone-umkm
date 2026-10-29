<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Rekap Penjualan Harian Lapak') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Pencatatan rekap penjualan harian barang konsinyasi per lapak cabang beserta rincian normal dan promo.') }}
                </p>
            </div>
            @can('create', App\Models\DailySale::class)
                <a href="{{ route('daily-sales.create') }}" class="inline-flex items-center px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                    + {{ __('Catat Penjualan Baru') }}
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Flash Notification -->
            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm">
                    ✅ {{ session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm">
                    ⚠️ {{ session('error') }}
                </div>
            @endif

            <!-- Pencarian & Filter Bar -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-4">
                <form method="GET" action="{{ route('daily-sales.index') }}" class="flex flex-col lg:flex-row gap-3">
                    <div class="relative flex-1">
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama lapak atau catatan..." class="w-full text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-amber-500 focus:border-amber-500" />
                    </div>

                    @if($availableLapaks->isNotEmpty())
                        <div class="lg:w-64">
                            <select name="lapak_id" class="w-full text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-amber-500 focus:border-amber-500">
                                <option value="">{{ __('Semua Lapak Terkait') }}</option>
                                @foreach($availableLapaks as $l)
                                    <option value="{{ $l->id }}" {{ $selectedLapakId == $l->id ? 'selected' : '' }}>
                                        {{ $l->lapak_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="flex items-center gap-2">
                        <input type="date" name="date_from" value="{{ $dateFrom }}" class="text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" title="Dari Tanggal" />
                        <span class="text-xs text-gray-400">-</span>
                        <input type="date" name="date_to" value="{{ $dateTo }}" class="text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" title="Sampai Tanggal" />
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-gray-800 hover:bg-gray-900 dark:bg-gray-700 dark:hover:bg-gray-600 text-white text-sm font-medium rounded-lg transition">
                            {{ __('Filter') }}
                        </button>
                        @if($search || $selectedLapakId || $dateFrom || $dateTo)
                            <a href="{{ route('daily-sales.index') }}" class="px-4 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:text-gray-300 text-gray-700 text-sm font-medium rounded-lg transition">
                                {{ __('Reset') }}
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tabel Rekap Penjualan -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-xs uppercase font-semibold text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-6 py-3.5">{{ __('Tanggal') }}</th>
                                <th class="px-6 py-3.5">{{ __('Lapak Cabang') }}</th>
                                <th class="px-6 py-3.5">{{ __('Kasir / Petugas') }}</th>
                                <th class="px-6 py-3.5 text-center">{{ __('Qty Normal') }}</th>
                                <th class="px-6 py-3.5 text-center">{{ __('Qty Promo') }}</th>
                                <th class="px-6 py-3.5 text-center">{{ __('Total Qty') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Total Penjualan') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse($dailySales as $sale)
                                @php
                                    $normalQty = $sale->details->sum('normal_qty');
                                    $promoQty = $sale->details->sum('promo_qty');
                                    $totalQty = $normalQty + $promoQty;
                                    $totalRevenue = $sale->total_selling_amount;
                                @endphp
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition">
                                    <td class="px-6 py-4 font-medium text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                        📅 {{ $sale->sale_date->translatedFormat('d M Y') }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $sale->lapak?->lapak_name ?? '-' }}
                                        </div>
                                        <div class="text-xs text-gray-400">
                                            {{ $sale->details->count() }} {{ __('item produk') }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-xs text-gray-600 dark:text-gray-300">
                                        {{ $sale->recordedByUser?->name ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-center font-mono">
                                        {{ number_format($normalQty, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-center font-mono {{ $promoQty > 0 ? 'text-amber-600 dark:text-amber-400 font-semibold' : 'text-gray-400' }}">
                                        {{ number_format($promoQty, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-center font-mono font-bold text-gray-900 dark:text-gray-100">
                                        {{ number_format($totalQty, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-right font-mono font-bold text-indigo-600 dark:text-indigo-400 whitespace-nowrap">
                                        Rp{{ number_format($totalRevenue, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('daily-sales.show', $sale) }}" class="inline-flex items-center px-3 py-1 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 text-xs font-semibold rounded-lg transition">
                                            {{ __('Rincian') }} &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center text-gray-400">
                                        <div class="text-3xl mb-2">🧾</div>
                                        <p class="font-medium">{{ __('Belum ada data rekap penjualan harian.') }}</p>
                                        @can('create', App\Models\DailySale::class)
                                            <p class="text-xs mt-1 text-gray-500">{{ __('Gunakan tombol "Catat Penjualan Baru" untuk mulai mencatat transaksi.') }}</p>
                                        @endcan
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($dailySales->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-700">
                        {{ $dailySales->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
