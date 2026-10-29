<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                        {{ __('Rekap Penjualan: :lapak', ['lapak' => $dailySale->lapak?->lapak_name]) }}
                    </h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300">
                        {{ __('Tersimpan di Sistem') }}
                    </span>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Tanggal Penjualan:') }} <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $dailySale->sale_date->translatedFormat('l, d F Y') }}</span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('daily-sales.index') }}" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 text-xs font-semibold rounded-lg transition">
                    &larr; {{ __('Kembali ke Riwayat') }}
                </a>
                <button type="button" onclick="window.print()" class="px-3 py-1.5 bg-gray-800 hover:bg-gray-900 dark:bg-gray-600 dark:hover:bg-gray-500 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                    🖨️ {{ __('Cetak Rekap Penjualan') }}
                </button>
            </div>
        </div>
    </x-slot>

    @php
        $totalNormalQty = $dailySale->details->sum('normal_qty');
        $totalPromoQty = $dailySale->details->sum('promo_qty');
        $totalUnits = $totalNormalQty + $totalPromoQty;
        $totalSelling = $dailySale->total_selling_amount;
        $totalMember = $dailySale->total_member_amount;
        $totalOwnerFee = $dailySale->total_owner_fee_amount;
    @endphp

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Flash Notification -->
            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm">
                    ✅ {{ session('success') }}
                </div>
            @endif

            <!-- Ringkasan Statistik Penjualan (4 Cards) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Total Unit Terjual') }}</div>
                    <div class="text-2xl font-bold font-mono text-gray-900 dark:text-gray-100 mt-2">
                        {{ number_format($totalUnits, 0, ',', '.') }} <span class="text-xs font-normal text-gray-400">pcs</span>
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">
                        {{ $totalNormalQty }} normal • {{ $totalPromoQty }} promo
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Total Omzet Penjualan') }}</div>
                    <div class="text-2xl font-bold font-mono text-indigo-600 dark:text-indigo-400 mt-2">
                        Rp{{ number_format($totalSelling, 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">{{ __('Total kas masuk konsumen') }}</div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Total Hak Pokok Mitra') }}</div>
                    <div class="text-2xl font-bold font-mono text-gray-900 dark:text-gray-100 mt-2">
                        Rp{{ number_format($totalMember, 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">{{ __('Kewajiban bayar ke anggota') }}</div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Total Fee Pengelolaan UMKM') }}</div>
                    <div class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400 mt-2">
                        Rp{{ number_format($totalOwnerFee, 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">{{ __('Margin operasional lapak') }}</div>
                </div>
            </div>

            <!-- Kartu Informasi Transaksi -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 uppercase tracking-wider border-b border-gray-100 dark:border-gray-700 pb-3 mb-4">
                    {{ __('Informasi Header Penjualan Harian') }}
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 text-sm">
                    <div>
                        <div class="text-xs text-gray-400 uppercase font-medium">{{ __('Lapak Cabang') }}</div>
                        <div class="font-semibold text-gray-900 dark:text-gray-100 mt-1">
                            {{ $dailySale->lapak?->lapak_name ?? '-' }}
                        </div>
                        <div class="text-xs text-gray-400">{{ $dailySale->lapak?->address }}</div>
                    </div>

                    <div>
                        <div class="text-xs text-gray-400 uppercase font-medium">{{ __('Petugas Kasir') }}</div>
                        <div class="font-semibold text-gray-900 dark:text-gray-100 mt-1">
                            {{ $dailySale->recordedByUser?->name ?? '-' }}
                        </div>
                        <div class="text-xs text-gray-400">{{ $dailySale->recordedByUser?->email }}</div>
                    </div>

                    <div>
                        <div class="text-xs text-gray-400 uppercase font-medium">{{ __('Waktu Pencatatan') }}</div>
                        <div class="font-semibold text-gray-900 dark:text-gray-100 mt-1">
                            {{ $dailySale->created_at?->translatedFormat('d F Y H:i') ?? '-' }}
                        </div>
                        <div class="text-xs text-gray-400">WIB (Asia/Jakarta)</div>
                    </div>

                    <div>
                        <div class="text-xs text-gray-400 uppercase font-medium">{{ __('Catatan / Keterangan') }}</div>
                        <div class="text-gray-700 dark:text-gray-300 mt-1 italic text-xs">
                            {{ $dailySale->notes ?: __('Tidak ada catatan khusus.') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Rincian Barang Terjual & Snapshot Harga -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                            {{ __('Rincian Barang Terjual & Snapshot Finansial') }}
                        </h3>
                        <p class="text-xs text-gray-400 mt-0.5">
                            {{ __('Snapshot harga dan aturan promo yang tersimpan tidak akan berubah meskipun master harga di masa depan mengalami perubahan.') }}
                        </p>
                    </div>
                    <span class="text-xs font-mono font-medium text-gray-500">
                        {{ count($dailySale->details) }} {{ __('baris produk') }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-xs uppercase font-semibold text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-5 py-3.5">#</th>
                                <th class="px-5 py-3.5">{{ __('Produk & Mitra') }}</th>
                                <th class="px-5 py-3.5 text-center">{{ __('Penjualan Normal') }}</th>
                                <th class="px-5 py-3.5 text-center">{{ __('Penjualan Promo') }}</th>
                                <th class="px-5 py-3.5 text-right">{{ __('Subtotal Hak Mitra') }}</th>
                                <th class="px-5 py-3.5 text-right">{{ __('Subtotal Fee UMKM') }}</th>
                                <th class="px-5 py-3.5 text-right">{{ __('Subtotal Omzet') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($dailySale->details as $index => $detail)
                                @php
                                    $product = $detail->consignmentDetail?->product;
                                    $member = $product?->member;
                                    $itemSubtotalSelling = $detail->total_selling_price;
                                    $itemSubtotalMember = $detail->total_member_price;
                                    $itemSubtotalOwner = $detail->total_owner_fee;
                                @endphp
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition">
                                    <td class="px-5 py-4 text-xs font-mono text-gray-400">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="font-medium text-gray-900 dark:text-gray-100">
                                            {{ $product?->product_name ?? '-' }}
                                        </div>
                                        <div class="text-xs text-gray-400 flex items-center gap-2 mt-0.5">
                                            <span class="font-mono text-[11px]">{{ $product?->product_code }}</span>
                                            <span>•</span>
                                            <span>{{ $member?->name }}</span>
                                        </div>
                                    </td>

                                    <!-- Kolom Normal -->
                                    <td class="px-5 py-4 text-center">
                                        <div class="font-bold font-mono text-gray-900 dark:text-gray-100">
                                            {{ $detail->normal_qty }} <span class="text-[11px] font-normal text-gray-400">pcs</span>
                                        </div>
                                        <div class="text-[11px] text-gray-400 font-mono">
                                            @ Rp{{ number_format((float) $detail->normal_selling_price_snapshot, 0, ',', '.') }}
                                        </div>
                                    </td>

                                    <!-- Kolom Promo -->
                                    <td class="px-5 py-4 text-center">
                                        @if($detail->promo_qty > 0)
                                            <div class="font-bold font-mono text-amber-600 dark:text-amber-400">
                                                {{ $detail->promo_qty }} <span class="text-[11px] font-normal">pcs</span>
                                            </div>
                                            <div class="text-[11px] text-amber-600/80 font-mono">
                                                @ Rp{{ number_format((float) $detail->promo_selling_price_snapshot, 0, ',', '.') }}
                                            </div>
                                            <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[10px] bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300">
                                                {{ $detail->promoRule?->rule_name }}
                                            </span>
                                        @else
                                            <span class="text-xs text-gray-300 dark:text-gray-600">-</span>
                                        @endif
                                    </td>

                                    <!-- Subtotal Hak Member -->
                                    <td class="px-5 py-4 text-right font-mono text-xs">
                                        Rp{{ number_format($itemSubtotalMember, 0, ',', '.') }}
                                    </td>

                                    <!-- Subtotal Fee UMKM -->
                                    <td class="px-5 py-4 text-right font-mono text-xs text-emerald-600 dark:text-emerald-400">
                                        Rp{{ number_format($itemSubtotalOwner, 0, ',', '.') }}
                                    </td>

                                    <!-- Subtotal Omzet Jual -->
                                    <td class="px-5 py-4 text-right font-mono text-xs font-bold text-indigo-600 dark:text-indigo-400">
                                        Rp{{ number_format($itemSubtotalSelling, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-700/50 font-semibold text-xs border-t border-gray-100 dark:border-gray-700">
                            <tr>
                                <td colspan="4" class="px-5 py-3.5 text-right uppercase text-gray-500">
                                    {{ __('Total Keseluruhan:') }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono">
                                    Rp{{ number_format($totalMember, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-emerald-600 dark:text-emerald-400">
                                    Rp{{ number_format($totalOwnerFee, 0, ',', '.') }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                    Rp{{ number_format($totalSelling, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Rekap Bagi Hasil & Pendapatan Member (Phase 5B) -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="font-bold text-base text-gray-900 dark:text-gray-100">
                            {{ __('Bagi Hasil & Pendapatan Member (Phase 5B)') }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ __('Kalkulasi pendapatan kotor member dikurangi biaya ongkir lapak untuk menghasilkan pendapatan bersih.') }}
                        </p>
                    </div>
                    @if(Auth::user()->isOwner() || Auth::user()->isAdminBase())
                        <form method="POST" action="{{ route('daily-sales.generate-earnings', $dailySale) }}">
                            @csrf
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                                <span>⚡</span> {{ __('Hitung / Sinkronkan Pendapatan Member') }}
                            </button>
                        </form>
                    @endif
                </div>

                @if($dailySale->memberDailyEarnings->isNotEmpty())
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                            <thead class="bg-gray-50 dark:bg-gray-700/50 text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400 font-semibold border-b border-gray-100 dark:border-gray-700">
                                <tr>
                                    <th class="px-5 py-3.5">{{ __('Mitra Member') }}</th>
                                    <th class="px-5 py-3.5 text-center">{{ __('Total Qty') }}</th>
                                    <th class="px-5 py-3.5 text-right">{{ __('Pendapatan Kotor') }}</th>
                                    <th class="px-5 py-3.5 text-right">{{ __('Ongkir') }}</th>
                                    <th class="px-5 py-3.5 text-right">{{ __('Pendapatan Bersih') }}</th>
                                    <th class="px-5 py-3.5 text-center">{{ __('Status Bayar') }}</th>
                                    <th class="px-5 py-3.5 text-right">{{ __('Aksi') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                @foreach($dailySale->memberDailyEarnings as $earning)
                                    @can('view', $earning)
                                        <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/50 transition">
                                            <td class="px-5 py-4 whitespace-nowrap text-xs">
                                                <div class="font-semibold text-gray-900 dark:text-gray-100">
                                                    {{ $earning->member?->name }}
                                                </div>
                                                <div class="text-[11px] text-gray-400 font-mono">
                                                    {{ $earning->member?->member_code }}
                                                </div>
                                            </td>
                                            <td class="px-5 py-4 whitespace-nowrap text-xs text-center font-mono font-semibold">
                                                {{ $earning->total_qty }} pcs
                                            </td>
                                            <td class="px-5 py-4 whitespace-nowrap text-xs text-right font-mono">
                                                Rp{{ number_format((float) $earning->gross_earning, 0, ',', '.') }}
                                            </td>
                                            <td class="px-5 py-4 whitespace-nowrap text-xs text-right font-mono text-rose-600 dark:text-rose-400">
                                                @if((float) $earning->shipping_fee > 0)
                                                    - Rp{{ number_format((float) $earning->shipping_fee, 0, ',', '.') }}
                                                @else
                                                    <span class="text-gray-400">Rp0</span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-4 whitespace-nowrap text-xs text-right font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                                Rp{{ number_format((float) $earning->net_earning, 0, ',', '.') }}
                                            </td>
                                            <td class="px-5 py-4 whitespace-nowrap text-center">
                                                @if($earning->payment_status === 'SUDAH_DIBAYAR')
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300">
                                                        ✓ {{ __('SUDAH DIBAYAR') }}
                                                    </span>
                                                @else
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300">
                                                        ⏳ {{ __('BELUM DIBAYAR') }}
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-4 whitespace-nowrap text-right text-xs">
                                                <a href="{{ route('member-daily-earnings.show', $earning) }}" class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-900/40 text-indigo-700 dark:text-indigo-300 font-semibold rounded-lg transition">
                                                    {{ __('Lihat') }} &rarr;
                                                </a>
                                            </td>
                                        </tr>
                                    @endcan
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="px-6 py-8 text-center text-gray-400 text-xs">
                        <p>{{ __('Pendapatan member untuk penjualan ini belum dihitung/digenerate.') }}</p>
                        @if(Auth::user()->isOwner() || Auth::user()->isAdminBase())
                            <p class="mt-1 text-gray-500">{{ __('Klik tombol "Hitung / Sinkronkan Pendapatan Member" di atas untuk memproses.') }}</p>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
