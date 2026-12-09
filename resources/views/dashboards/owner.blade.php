<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Dashboard Owner') }}"
                       description="{{ __('Selamat datang, :name. Ringkasan pemantauan omzet, fee UMKM, lapak, dan status bagi hasil mitra.', ['name' => $user->name]) }}">
            <x-slot name="actions">
                <span class="badge-neutral">{{ __('OWNER · MODE PANTAU') }}</span>
                <a href="{{ route('daily-sales.index') }}" class="btn-secondary">
                    <x-icon name="chart" /> {{ __('Lihat Penjualan') }}
                </a>
                <a href="{{ route('settlements.index') }}" class="btn-primary">
                    <x-icon name="wallet" /> {{ __('Tagihan Siap Bayar') }}
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    {{-- Filter Periode --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-gray-600">
            {{ __('Menampilkan performa penjualan untuk periode:') }}
            <span class="font-semibold text-gray-900">
                @if ($period === '7d')
                    {{ __('7 Hari Terakhir') }}
                @elseif ($period === 'month')
                    {{ __('Bulan Ini') }}
                @else
                    {{ __('30 Hari Terakhir') }}
                @endif
            </span>
        </p>

        <div class="inline-flex rounded-lg border border-gray-200 bg-white p-1 shadow-xs">
            @foreach (['7d' => __('7 Hari'), '30d' => __('30 Hari'), 'month' => __('Bulan Ini')] as $key => $label)
                <a href="{{ route('owner.dashboard', ['period' => $key]) }}"
                   class="rounded-md px-3 py-1.5 text-xs font-semibold transition {{ $period === $key ? 'bg-brand-600 text-white shadow-xs' : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Kartu Ringkasan KPI --}}
    <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card :label="__('Total Omzet Penjualan')"
                     :value="'Rp ' . number_format($kpis['total_revenue'], 0, ',', '.')"
                     :hint="__(':qty item terjual pada periode ini', ['qty' => number_format($kpis['total_qty'], 0, ',', '.')])"
                     icon="chart" tone="brand" />

        <x-stat-card :label="__('Total Fee UMKM (Owner)')"
                     :value="'Rp ' . number_format($kpis['total_owner_fee'], 0, ',', '.')"
                     :hint="__('Akumulasi margin fee UMKM dari penjualan')"
                     icon="banknotes" />

        <x-stat-card :label="__('Tagihan Mitra Belum Dibayar')"
                     :value="'Rp ' . number_format($kpis['unpaid_amount'], 0, ',', '.')"
                     :hint="__(':count tagihan harian menunggu pencairan', ['count' => $kpis['unpaid_count']])"
                     icon="wallet"
                     :tone="$kpis['unpaid_amount'] > 0 ? 'warning' : 'neutral'"
                     :href="route('settlements.index')"
                     :action="__('Lihat Tagihan')" />

        <x-stat-card :label="__('Lapak & Mitra Aktif')"
                     :value="$kpis['active_lapaks'] . ' Lapak · ' . $kpis['active_members'] . ' Mitra'"
                     :hint="$kpis['pending_returns'] > 0 ? __(':count retur menunggu konfirmasi base', ['count' => $kpis['pending_returns']]) : __('Tidak ada retur tertunda')"
                     icon="store"
                     :tone="$kpis['pending_returns'] > 0 ? 'danger' : 'neutral'" />
    </section>

    {{-- Grafik Utama --}}
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Tren Omzet & Fee UMKM Harian --}}
        <div class="card p-5 lg:col-span-2">
            <div class="mb-4 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">{{ __('Tren Omzet & Fee UMKM Harian') }}</h2>
                    <p class="text-xs text-gray-500">{{ __('Pergerakan omzet kotor dibandingkan dengan fee UMKM per hari') }}</p>
                </div>
            </div>
            <div class="relative h-72 w-full">
                <canvas id="ownerTrendChart"></canvas>
            </div>
        </div>

        {{-- Status Pembayaran Mitra --}}
        <div class="card p-5">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-gray-900">{{ __('Status Bagi Hasil Mitra') }}</h2>
                <p class="text-xs text-gray-500">{{ __('Perbandingan total nominal sudah dibayar vs belum dibayar') }}</p>
            </div>
            @if ($charts['settlement']['paid'] > 0 || $charts['settlement']['unpaid'] > 0)
                <div class="relative mx-auto h-60 w-full max-w-[260px]">
                    <canvas id="ownerSettlementChart"></canvas>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2 border-t border-gray-100 pt-3 text-xs">
                    <div>
                        <span class="text-gray-500">{{ __('Sudah Dibayar') }}</span>
                        <p class="font-semibold text-emerald-700 tabular-nums">Rp {{ number_format($charts['settlement']['paid'], 0, ',', '.') }}</p>
                    </div>
                    <div class="text-right">
                        <span class="text-gray-500">{{ __('Belum Dibayar') }}</span>
                        <p class="font-semibold text-amber-700 tabular-nums">Rp {{ number_format($charts['settlement']['unpaid'], 0, ',', '.') }}</p>
                    </div>
                </div>
            @else
                <div class="flex h-64 items-center justify-center text-sm text-gray-500">
                    {{ __('Belum ada data bagi hasil mitra.') }}
                </div>
            @endif
        </div>
    </section>

    {{-- Grafik Performa Per Lapak --}}
    <section class="card p-5">
        <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-semibold text-gray-900">{{ __('Performa Penjualan per Lapak') }}</h2>
                <p class="text-xs text-gray-500">{{ __('Perbandingan total omzet masing-masing lapak pada periode terpilih') }}</p>
            </div>
            <a href="{{ route('lapaks.index') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-900">
                {{ __('Lihat Semua Lapak') }} &rarr;
            </a>
        </div>
        @if (count($charts['lapak']['labels']) > 0)
            <div class="relative h-72 w-full">
                <canvas id="ownerLapakChart"></canvas>
            </div>
        @else
            <div class="flex h-48 items-center justify-center text-sm text-gray-500">
                {{ __('Belum ada penjualan tercatat pada periode ini.') }}
            </div>
        @endif
    </section>

    {{-- Tabel Ringkasan Pantauan --}}
    <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        {{-- Top 5 Produk Terlaris --}}
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">{{ __('Top 5 Produk Terlaris') }}</h2>
                    <p class="text-xs text-gray-500">{{ __('Berdasarkan jumlah item terjual pada periode terpilih') }}</p>
                </div>
                <a href="{{ route('products.index') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-900">
                    {{ __('Katalog') }} &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-5 py-3">{{ __('Produk') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Terjual') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Omzet') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($topProducts as $product)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3">
                                    <p class="font-medium text-gray-900">{{ $product->product_name }}</p>
                                    <p class="text-xs text-gray-500">{{ $product->product_code }}</p>
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-gray-900 tabular-nums">
                                    {{ number_format($product->total_qty, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-brand-700 tabular-nums">
                                    Rp {{ number_format($product->revenue, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-8 text-center text-gray-500">
                                    {{ __('Belum ada data produk terjual pada periode ini.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- 5 Laporan Penjualan Terbaru --}}
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">{{ __('Laporan Penjualan Terbaru') }}</h2>
                    <p class="text-xs text-gray-500">{{ __('5 pencatatan penjualan harian terakhir dari semua lapak') }}</p>
                </div>
                <a href="{{ route('daily-sales.index') }}" class="text-xs font-semibold text-brand-700 hover:text-brand-900">
                    {{ __('Semua') }} &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-50 text-left text-xs font-semibold uppercase tracking-wider text-gray-500">
                        <tr>
                            <th class="px-5 py-3">{{ __('Tanggal') }}</th>
                            <th class="px-5 py-3">{{ __('Lapak') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Qty') }}</th>
                            <th class="px-5 py-3 text-right">{{ __('Total Omzet') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 bg-white">
                        @forelse ($recentSales as $sale)
                            <tr class="hover:bg-gray-50">
                                <td class="px-5 py-3 whitespace-nowrap text-gray-700">
                                    <a href="{{ route('daily-sales.show', $sale) }}" class="font-medium text-brand-700 hover:underline">
                                        {{ $sale->sale_date?->translatedFormat('d M Y') }}
                                    </a>
                                </td>
                                <td class="px-5 py-3 text-gray-900">
                                    {{ $sale->lapak?->lapak_name ?? '-' }}
                                </td>
                                <td class="px-5 py-3 text-right font-medium text-gray-900 tabular-nums">
                                    {{ number_format($sale->total_quantity, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3 text-right font-semibold text-gray-900 tabular-nums">
                                    Rp {{ number_format($sale->total_selling_amount, 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-8 text-center text-gray-500">
                                    {{ __('Belum ada laporan penjualan tercatat.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                if (typeof window.Chart === 'undefined') {
                    return;
                }

                const formatRupiah = (value) => 'Rp ' + Number(value || 0).toLocaleString('id-ID');

                const trendData = @json($charts['trend']);
                const lapakData = @json($charts['lapak']);
                const settlementData = @json($charts['settlement']);

                const trendCanvas = document.getElementById('ownerTrendChart');
                if (trendCanvas) {
                    new window.Chart(trendCanvas, {
                        type: 'line',
                        data: {
                            labels: trendData.labels,
                            datasets: [
                                {
                                    label: 'Omzet Penjualan',
                                    data: trendData.revenues,
                                    borderColor: '#4f46e5',
                                    backgroundColor: 'rgba(79, 70, 229, 0.12)',
                                    fill: true,
                                    tension: 0.3,
                                    borderWidth: 2,
                                    pointRadius: 2.5,
                                },
                                {
                                    label: 'Fee UMKM (Owner)',
                                    data: trendData.owner_fees,
                                    borderColor: '#10b981',
                                    backgroundColor: 'rgba(16, 185, 129, 0.10)',
                                    fill: true,
                                    tension: 0.3,
                                    borderWidth: 2,
                                    pointRadius: 2.5,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            interaction: { mode: 'index', intersect: false },
                            plugins: {
                                legend: { position: 'top' },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => ctx.dataset.label + ': ' + formatRupiah(ctx.parsed.y)
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        callback: (value) => formatRupiah(value)
                                    }
                                }
                            }
                        }
                    });
                }

                const settlementCanvas = document.getElementById('ownerSettlementChart');
                if (settlementCanvas) {
                    new window.Chart(settlementCanvas, {
                        type: 'doughnut',
                        data: {
                            labels: ['Sudah Dibayar', 'Belum Dibayar'],
                            datasets: [{
                                data: [settlementData.paid, settlementData.unpaid],
                                backgroundColor: ['#10b981', '#f59e0b'],
                                borderWidth: 0,
                                hoverOffset: 6
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '65%',
                            plugins: {
                                legend: { position: 'bottom' },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => ctx.label + ': ' + formatRupiah(ctx.parsed)
                                    }
                                }
                            }
                        }
                    });
                }

                const lapakCanvas = document.getElementById('ownerLapakChart');
                if (lapakCanvas && lapakData.labels.length > 0) {
                    new window.Chart(lapakCanvas, {
                        type: 'bar',
                        data: {
                            labels: lapakData.labels,
                            datasets: [{
                                label: 'Total Omzet',
                                data: lapakData.revenues,
                                backgroundColor: 'rgba(79, 70, 229, 0.85)',
                                borderRadius: 6,
                                maxBarThickness: 48
                            }]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => {
                                            const qty = lapakData.quantities[ctx.dataIndex] ?? 0;
                                            return 'Omzet: ' + formatRupiah(ctx.parsed.y) + ' (' + qty + ' item)';
                                        }
                                    }
                                }
                            },
                            scales: {
                                y: {
                                    beginAtZero: true,
                                    ticks: {
                                        callback: (value) => formatRupiah(value)
                                    }
                                }
                            }
                        }
                    });
                }
            });
        </script>
    @endpush
</x-app-layout>
