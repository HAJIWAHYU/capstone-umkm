<x-app-layout>
    @php
        $title = match ($section) {
            'finance' => 'Pendapatan UMKM',
            'lapak' => 'Performa Lapak',
            'products' => 'Performa Produk',
            default => 'Dashboard Owner',
        };
        $rupiah = fn ($value) => 'Rp '.number_format($value, 0, ',', '.');
        $comparison = fn ($value) => $value === null
            ? 'Nilai periode sebelumnya nol'
            : ($value > 0 ? '+' : '').number_format($value, 1, ',', '.').'% dari '.$days.' hari sebelumnya';
    @endphp
    <x-slot name="header">
        <x-page-header :title="$title" description="Ringkasan performa bisnis UMKM" />
    </x-slot>

    <nav aria-label="Periode penjualan" class="flex flex-wrap gap-2">
        @foreach (['today' => 'Hari Ini', '7d' => '7 Hari', '30d' => '30 Hari', 'month' => 'Bulan Ini'] as $key => $label)
            <a href="{{ route('owner.dashboard', ['period' => $key, 'section' => $section]) }}"
               @if ($period === $key) aria-current="true" @endif
               class="rounded-lg px-3 py-2 text-sm font-semibold {{ $period === $key ? 'bg-brand-600 text-white' : 'bg-white text-gray-700 hover:bg-brand-50' }}">
                {{ $label }}
            </a>
        @endforeach
    </nav>

    @if (in_array($section, ['dashboard', 'finance']))
        <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <x-stat-card label="Total Omzet" :value="$rupiah($kpis['total_revenue'])"
                :hint="$comparison($growth['total_revenue'])" icon="chart" tone="brand" />
            <x-stat-card label="Pendapatan UMKM (Fee)" :value="$rupiah($kpis['total_owner_fee'])"
                :hint="$comparison($growth['total_owner_fee'])" icon="banknotes" />
            <x-stat-card label="Belum Dibayar ke Member" :value="$rupiah($kpis['unpaid_amount'])"
                :hint="$kpis['unpaid_count'].' tagihan dari semua periode'" icon="wallet" tone="warning" />
            <x-stat-card label="Produk Terjual" :value="number_format($kpis['total_qty'], 0, ',', '.').' pcs'"
                :hint="$comparison($growth['total_qty'])" icon="cube" />
        </section>
        <div class="card p-5">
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
    @endif

    @if ($section === 'finance')
        {{-- Status Pembayaran Mitra --}}
        <div class="card p-5">
            <div class="mb-4">
                <h2 class="text-base font-semibold text-gray-900">{{ __('Status Bagi Hasil Mitra (Semua Periode)') }}</h2>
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
    @else
    <section class="grid grid-cols-1 gap-6 {{ $section === 'dashboard' ? 'lg:grid-cols-2' : '' }}">
        @if ($section !== 'products')
            <div class="card min-w-0 p-5">
                <h2 class="mb-4 font-semibold text-gray-900">Performa Penjualan per Lapak</h2>
                @if (count($charts['lapak']['labels']))
                    <div class="relative w-full" style="height: {{ max(260, count($charts['lapak']['labels']) * 44) }}px">
                        <canvas id="ownerLapakChart"></canvas>
                    </div>
                @else
                    <p class="text-sm text-gray-500">Belum ada penjualan pada periode ini.</p>
                @endif
            </div>
        @endif
        @if ($section !== 'lapak')
        {{-- Top 5 Produk Terlaris --}}
        <div class="card overflow-hidden">
            <div class="flex items-center justify-between border-b border-gray-200 px-5 py-4">
                <div>
                    <h2 class="text-base font-semibold text-gray-900">{{ $section === 'products' ? 'Peringkat Produk' : 'Top 5 Produk Terlaris' }}</h2>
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
        @endif
    </section>
    @endif

    @if ($section === 'dashboard')
        <section class="card p-5">
            <h2 class="mb-4 font-semibold text-gray-900">Perlu Diperhatikan &middot; Saat Ini</h2>
            <div class="grid gap-4 text-sm text-brand-700 lg:grid-cols-3">
                <a class="hover:underline" href="{{ route('settlements.index') }}">
                    {{ $kpis['unpaid_count'] }} tagihan belum dibayar &rarr;
                </a>
                <a class="hover:underline" href="{{ route('returns.index', ['status' => \App\Models\ProductReturn::STATUS_DIAJUKAN_LAPAK]) }}">
                    {{ $kpis['pending_returns'] }} retur menunggu konfirmasi &rarr;
                </a>
                <details>
                    <summary class="cursor-pointer">{{ $missingLapaks->count() }} lapak aktif tanpa laporan hari ini</summary>
                    <ul class="mt-2 space-y-2">
                        @forelse ($missingLapaks as $lapak)
                            <li><a class="hover:underline" href="{{ route('lapaks.show', $lapak) }}">{{ $lapak->lapak_name }}</a></li>
                        @empty
                            <li>Tidak ada lapak yang perlu diperiksa.</li>
                        @endforelse
                    </ul>
                </details>
            </div>
        </section>
    @endif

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
                            indexAxis: 'y',
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    callbacks: {
                                        label: (ctx) => {
                                            const qty = lapakData.quantities[ctx.dataIndex] ?? 0;
                                            return 'Omzet: ' + formatRupiah(ctx.parsed.x) + ' (' + qty + ' item)';
                                        }
                                    }
                                }
                            },
                            scales: {
                                x: {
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
