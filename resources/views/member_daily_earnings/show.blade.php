<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                        {{ __('Rincian Pendapatan: :member', ['member' => $earning->member?->name]) }}
                    </h2>
                    @if($earning->payment_status === 'SUDAH_DIBAYAR')
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300">
                            ✓ {{ __('SUDAH DIBAYAR') }}
                        </span>
                    @else
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300">
                            ⏳ {{ __('BELUM DIBAYAR') }}
                        </span>
                    @endif
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Penjualan Lapak:') }} <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $earning->dailySale?->lapak?->lapak_name }}</span> &bull;
                    {{ __('Tanggal:') }} <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $earning->dailySale?->sale_date?->translatedFormat('l, d F Y') }}</span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('member-daily-earnings.index') }}" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 text-xs font-semibold rounded-lg transition">
                    &larr; {{ __('Kembali ke Daftar') }}
                </a>
                <button type="button" onclick="window.print()" class="px-3 py-1.5 bg-gray-800 hover:bg-gray-900 dark:bg-gray-600 dark:hover:bg-gray-500 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                    🖨️ {{ __('Cetak Rincian') }}
                </button>

                @can('update', $earning)
                    <form method="POST" action="{{ route('member-daily-earnings.recalculate', $earning) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghitung ulang pendapatan untuk member ini?');">
                        @csrf
                        <button type="submit" class="px-3 py-1.5 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                            🔄 {{ __('Hitung Ulang') }}
                        </button>
                    </form>
                @endcan
            </div>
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

            @if($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm">
                    ⚠️ {{ $errors->first() }}
                </div>
            @endif

            <!-- Ringkasan Statistik Pendapatan (4 Cards) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Total Unit Terjual') }}</div>
                    <div class="text-2xl font-bold font-mono text-gray-900 dark:text-gray-100 mt-2">
                        {{ number_format($earning->total_qty, 0, ',', '.') }} <span class="text-xs font-normal text-gray-400">pcs</span>
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">
                        {{ __('Dihitung per member') }}
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Pendapatan Kotor') }}</div>
                    <div class="text-2xl font-bold font-mono text-indigo-600 dark:text-indigo-400 mt-2">
                        Rp{{ number_format((float) $earning->gross_earning, 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">
                        {{ __('Berdasarkan snapshot harga') }}
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Biaya Ongkir Lapak') }}</div>
                    <div class="text-2xl font-bold font-mono text-rose-600 dark:text-rose-400 mt-2">
                        @if((float) $earning->shipping_fee > 0)
                            - Rp{{ number_format((float) $earning->shipping_fee, 0, ',', '.') }}
                        @else
                            Rp0
                        @endif
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">
                        @if($earning->dailySale?->lapak?->use_shipping)
                            {{ __('Tarif tier kuantitas aktif') }}
                        @else
                            {{ __('Lapak bebas ongkir') }}
                        @endif
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Pendapatan Bersih') }}</div>
                    <div class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400 mt-2">
                        Rp{{ number_format((float) $earning->net_earning, 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-emerald-600 dark:text-emerald-400 mt-1 font-semibold">
                        = {{ __('Kotor - Ongkir') }}
                    </div>
                </div>
            </div>

            <!-- Rincian Produk Titipan yang Terjual -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-base text-gray-900 dark:text-gray-100">
                            {{ __('Rincian Produk Titipan yang Terjual') }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ __('Data snapshot harga dan kuantitas penjualan saat transaksi dicatat.') }}
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400 font-semibold border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-5 py-3.5">{{ __('Produk Titipan') }}</th>
                                <th class="px-5 py-3.5 text-center">{{ __('Penjualan Normal') }}</th>
                                <th class="px-5 py-3.5 text-center">{{ __('Penjualan Promo') }}</th>
                                <th class="px-5 py-3.5 text-right">{{ __('Pendapatan Kotor') }}</th>
                                @if(!Auth::user()->isMember())
                                    <th class="px-5 py-3.5 text-right">{{ __('Fee UMKM') }}</th>
                                @endif
                                <th class="px-5 py-3.5 text-right">{{ __('Total Jual') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @php
                                $totalItemMemberGross = 0;
                                $totalItemOwnerFee = 0;
                                $totalItemSelling = 0;
                            @endphp
                            @forelse($saleItems as $item)
                                @php
                                    $itemNormalGross = (int) $item->normal_qty * (float) $item->normal_member_price_snapshot;
                                    $itemPromoGross = (int) $item->promo_qty * (float) $item->promo_member_price_snapshot;
                                    $itemGross = $itemNormalGross + $itemPromoGross;

                                    $itemNormalOwner = (int) $item->normal_qty * (float) $item->normal_owner_fee_snapshot;
                                    $itemPromoOwner = (int) $item->promo_qty * (float) $item->promo_owner_fee_snapshot;
                                    $itemOwner = $itemNormalOwner + $itemPromoOwner;

                                    $itemSelling = $item->total_selling_price;

                                    $totalItemMemberGross += $itemGross;
                                    $totalItemOwnerFee += $itemOwner;
                                    $totalItemSelling += $itemSelling;
                                @endphp
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/50 transition">
                                    <td class="px-5 py-4">
                                        <div class="font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $item->consignmentDetail?->product?->product_name }}
                                        </div>
                                        <div class="text-[11px] text-gray-400 font-mono">
                                            {{ $item->consignmentDetail?->product?->product_code }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        <div class="font-mono font-semibold text-gray-800 dark:text-gray-200">
                                            {{ $item->normal_qty }} <span class="text-[11px] font-normal text-gray-400">pcs</span>
                                        </div>
                                        <div class="text-[11px] text-gray-400 font-mono">
                                            @ Rp{{ number_format((float) $item->normal_member_price_snapshot, 0, ',', '.') }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 text-center">
                                        @if($item->promo_qty > 0)
                                            <div class="font-mono font-semibold text-amber-600 dark:text-amber-400">
                                                {{ $item->promo_qty }} <span class="text-[11px] font-normal">pcs</span>
                                            </div>
                                            <div class="text-[11px] text-amber-600/80 font-mono">
                                                @ Rp{{ number_format((float) $item->promo_member_price_snapshot, 0, ',', '.') }}
                                            </div>
                                            <span class="inline-block mt-0.5 px-1.5 py-0.2 rounded text-[10px] bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300">
                                                {{ $item->promoRule?->rule_name }}
                                            </span>
                                        @else
                                            <span class="text-xs text-gray-300 dark:text-gray-600">-</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-right font-mono text-xs font-semibold text-gray-900 dark:text-gray-100">
                                        Rp{{ number_format($itemGross, 0, ',', '.') }}
                                    </td>
                                    @if(!Auth::user()->isMember())
                                        <td class="px-5 py-4 text-right font-mono text-xs text-emerald-600 dark:text-emerald-400">
                                            Rp{{ number_format($itemOwner, 0, ',', '.') }}
                                        </td>
                                    @endif
                                    <td class="px-5 py-4 text-right font-mono text-xs text-indigo-600 dark:text-indigo-400">
                                        Rp{{ number_format($itemSelling, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ Auth::user()->isMember() ? 5 : 6 }}" class="px-5 py-8 text-center text-gray-400">
                                        {{ __('Tidak ada rincian item penjualan.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-700/50 font-semibold text-xs border-t border-gray-100 dark:border-gray-700">
                            <tr>
                                <td colspan="3" class="px-5 py-3.5 text-right uppercase text-gray-500">
                                    {{ __('Total Pendapatan Kotor:') }}
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono text-gray-900 dark:text-gray-100">
                                    Rp{{ number_format($totalItemMemberGross, 0, ',', '.') }}
                                </td>
                                @if(!Auth::user()->isMember())
                                    <td class="px-5 py-3.5 text-right font-mono text-emerald-600 dark:text-emerald-400">
                                        Rp{{ number_format($totalItemOwnerFee, 0, ',', '.') }}
                                    </td>
                                @endif
                                <td class="px-5 py-3.5 text-right font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                    Rp{{ number_format($totalItemSelling, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Detail Ongkir & Pembayaran Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <!-- Box 1: Informasi Ongkir -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 space-y-4">
                    <div class="flex items-center gap-2">
                        <span class="text-xl">🚚</span>
                        <h4 class="font-bold text-base text-gray-900 dark:text-gray-100">{{ __('Informasi & Aturan Ongkir Lapak') }}</h4>
                    </div>
                    <div class="space-y-3 text-xs">
                        <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
                            <span class="text-gray-500">{{ __('Konfigurasi Lapak:') }}</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">
                                @if($earning->dailySale?->lapak?->use_shipping)
                                    <span class="text-blue-600 dark:text-blue-400">✓ {{ __('Menggunakan Sistem Ongkir') }}</span>
                                @else
                                    <span class="text-gray-500">{{ __('Lapak Tanpa Ongkir (Rp0)') }}</span>
                                @endif
                            </span>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
                            <span class="text-gray-500">{{ __('Total Kuantitas Member:') }}</span>
                            <span class="font-mono font-semibold text-gray-800 dark:text-gray-200">
                                {{ $earning->total_qty }} pcs
                            </span>
                        </div>
                        <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
                            <span class="text-gray-500">{{ __('Tier Tarif Diterapkan:') }}</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">
                                @if($earning->shippingTariff)
                                    {{ $earning->shippingTariff->min_qty }} - {{ $earning->shippingTariff->max_qty }} pcs
                                @else
                                    <span class="text-gray-400">{{ __('Tidak Ada Tarif (Bebas Ongkir / 0 pcs)') }}</span>
                                @endif
                            </span>
                        </div>
                        <div class="flex items-center justify-between py-1.5">
                            <span class="text-gray-500 font-semibold">{{ __('Total Potongan Ongkir:') }}</span>
                            <span class="font-mono font-bold text-rose-600 dark:text-rose-400 text-sm">
                                Rp{{ number_format((float) $earning->shipping_fee, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Box 2: Status Pencairan & Audit Immutability -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 space-y-4">
                    <div class="flex items-center gap-2">
                        <span class="text-xl">💳</span>
                        <h4 class="font-bold text-base text-gray-900 dark:text-gray-100">{{ __('Status Pembayaran & Pencairan') }}</h4>
                    </div>
                    <div class="space-y-3 text-xs">
                        <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
                            <span class="text-gray-500">{{ __('Status:') }}</span>
                            <span>
                                @if($earning->payment_status === 'SUDAH_DIBAYAR')
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300">
                                        ✓ {{ __('SUDAH DIBAYAR (LUNAS)') }}
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300">
                                        ⏳ {{ __('BELUM DIBAYAR') }}
                                    </span>
                                @endif
                            </span>
                        </div>

                        @if($earning->paymentDetail && $earning->paymentDetail->payment)
                            <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
                                <span class="text-gray-500">{{ __('Nomor Pembayaran:') }}</span>
                                <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                    {{ $earning->paymentDetail->payment->payment_number }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between py-1.5 border-b border-gray-100 dark:border-gray-700">
                                <span class="text-gray-500">{{ __('Tanggal Transfer:') }}</span>
                                <span class="font-medium text-gray-800 dark:text-gray-200">
                                    {{ $earning->paymentDetail->payment->payment_date?->translatedFormat('d F Y') }}
                                </span>
                            </div>
                            <div class="flex items-center justify-between py-1.5">
                                <span class="text-gray-500">{{ __('Metode:') }}</span>
                                <span class="font-medium text-gray-800 dark:text-gray-200">
                                    {{ $earning->paymentDetail->payment->payment_method }}
                                </span>
                            </div>
                        @else
                            <div class="py-2 text-gray-500 leading-relaxed">
                                {{ __('Tagihan ini belum dimasukkan ke dalam batch pembayaran bagi hasil. Tagihan dapat dihitung ulang jika terdapat koreksi transaksi sebelum statusnya dibayar.') }}
                            </div>
                        @endif

                        <div class="pt-2 border-t border-gray-100 dark:border-gray-700 text-[11px] text-gray-400">
                            {{ __('Waktu Perhitungan:') }} {{ $earning->calculated_at?->translatedFormat('d M Y H:i') ?? '-' }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
