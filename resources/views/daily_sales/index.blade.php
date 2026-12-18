<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ auth()->user()->isOwner() ? __('Rincian Penjualan') : __('Rekap Penjualan Harian Lapak') }}"
                       description="{{ __('Catatan penjualan harian barang titipan di setiap lapak.') }}">
            <x-slot name="actions">
                @if (auth()->user()->isOwner())
                    <a href="{{ request()->fullUrlWithoutQuery(['view', 'page']) }}" class="btn-ghost">
                        <x-icon name="arrow-left" /> {{ __('Ringkasan Laporan') }}
                    </a>
                @endif
                @can('create', App\Models\DailySale::class)
                    <a href="{{ route('daily-sales.create') }}" class="btn-primary">
                        <x-icon name="plus" /> {{ __('Catat Penjualan') }}
                    </a>
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="card">
        {{-- Filter --}}
        @include('daily_sales.filters', ['transactionView' => auth()->user()->isOwner()])

        {{-- Tabel --}}
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Tanggal') }}</th>
                        <th>{{ __('Lapak') }}</th>
                        <th>{{ __('Pencatat') }}</th>
                        <th class="text-right">{{ __('Qty Normal') }}</th>
                        <th class="text-right">{{ __('Qty Promo') }}</th>
                        <th class="text-right">{{ __('Total Terjual') }}</th>
                        <th class="text-right">Sisa setelah normal</th>
                        <th class="text-right">Sisa setelah promo</th>
                        <th class="text-right">{{ __('Retur') }}</th>
                        <th class="text-right">{{ __('Stok akhir') }}</th>
                        <th class="text-right">{{ __('Total Penjualan') }}</th>
                        <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($dailySales as $sale)
                        @php
                            $normalQty = $sale->details->sum('normal_qty');
                            $promoQty = $sale->details->sum('promo_qty');
                            $totalQty = $normalQty + $promoQty;
                            $totalRevenue = $sale->total_selling_amount;
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap font-medium text-gray-900">
                                {{ $sale->sale_date->translatedFormat('d M Y') }}
                            </td>
                            <td>
                                <a href="{{ route('daily-sales.show', $sale) }}" class="font-medium text-gray-900 hover:text-brand-700">
                                    {{ $sale->lapak?->lapak_name ?? '-' }}
                                </a>
                                <div class="text-xs text-gray-500">
                                    {{ $sale->details->count() }} {{ __('item produk') }}
                                </div>
                            </td>
                            <td class="text-gray-600">
                                {{ $sale->recordedByUser?->name ?? '-' }}
                            </td>
                            <td class="money text-right">
                                {{ number_format($normalQty, 0, ',', '.') }}
                            </td>
                            <td class="money text-right {{ $promoQty > 0 ? 'font-medium text-amber-600' : 'text-gray-400' }}">
                                {{ number_format($promoQty, 0, ',', '.') }}
                            </td>
                            <td class="money text-right font-medium text-gray-900">
                                {{ number_format($totalQty, 0, ',', '.') }}
                            </td>
                            <td class="money text-right">{{ number_format($sale->after_normal, 0, ',', '.') }}</td>
                            <td class="money text-right">{{ number_format($sale->after_promo, 0, ',', '.') }}</td>
                            <td class="money text-right">
                                @php $returnedQty = (int) ($sale->returned_qty_total ?? 0); @endphp
                                @if ($returnedQty > 0)
                                    <span class="font-medium text-rose-600">{{ number_format($returnedQty, 0, ',', '.') }} pcs</span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="money text-right">
                                @php $remainingStock = (int) ($sale->remaining_stock_total ?? 0); @endphp
                                @if ($remainingStock > 0)
                                    <span class="badge-warning">{{ number_format($remainingStock, 0, ',', '.') }} pcs</span>
                                @else
                                    <span class="badge-success">{{ __('Habis (0)') }}</span>
                                @endif
                            </td>
                            <td class="money text-right font-semibold text-gray-900">
                                Rp{{ number_format($totalRevenue, 0, ',', '.') }}
                            </td>
                            <td class="text-right">
                                <a href="{{ route('daily-sales.show', $sale) }}" class="btn-ghost btn-sm">
                                    {{ __('Rincian') }} <x-icon name="chevron-right" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="12" class="!p-0">
                                <x-empty-state icon="cart"
                                               title="{{ __('Belum ada data rekap penjualan') }}"
                                               description="{{ ($search || $selectedLapakId || $dateFrom || $dateTo) ? __('Tidak ada penjualan yang cocok dengan filter.') : __('Penjualan harian yang dicatat akan muncul di sini.') }}">
                                    @can('create', App\Models\DailySale::class)
                                        <a href="{{ route('daily-sales.create') }}" class="btn-primary btn-sm">
                                            <x-icon name="plus" /> {{ __('Catat Penjualan') }}
                                        </a>
                                    @endcan
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($dailySales->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $dailySales->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
