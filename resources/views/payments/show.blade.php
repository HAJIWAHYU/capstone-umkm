<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                        {{ __('Rincian Pembayaran Bagi Hasil: :number', ['number' => $payment->payment_number]) }}
                    </h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300">
                        ✓ {{ __('LUNAS') }}
                    </span>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Penerima:') }} <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $payment->member?->name }}</span> ({{ $payment->member?->member_code }}) &bull;
                    {{ __('Tanggal Bayar:') }} <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $payment->payment_date?->format('d/m/Y') }}</span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('payments.index') }}" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 text-xs font-semibold rounded-lg transition">
                    &larr; {{ __('Kembali ke Riwayat') }}
                </a>
                <a href="{{ route('payments.print', $payment) }}" target="_blank" class="px-4 py-1.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition inline-flex items-center gap-1.5">
                    <span>🖨️</span> {{ __('Cetak Bukti Pembayaran') }}
                </a>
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

            <!-- 4 Metric Cards -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Total Dana Dicairkan') }}</div>
                    <div class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400 mt-2">
                        Rp{{ number_format((float) $payment->total_amount, 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">
                        {{ __('Pelunasan 100% tanpa potongan') }}
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Jumlah Tagihan Dilunasi') }}</div>
                    <div class="text-2xl font-bold font-mono text-gray-900 dark:text-gray-100 mt-2">
                        {{ $payment->details->count() }} <span class="text-xs font-normal text-gray-400">tagihan</span>
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">
                        {{ __('Akumulasi settlement') }}
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Metode Pembayaran') }}</div>
                    <div class="text-lg font-bold text-gray-900 dark:text-gray-100 mt-2 flex items-center gap-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-bold uppercase
                            @if($payment->payment_method === 'TRANSFER') bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300
                            @else bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300
                            @endif">
                            {{ $payment->payment_method }}
                        </span>
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">
                        {{ $payment->payment_method === 'TRANSFER' ? __('Transfer rekening bank') : __('Tunai di kasir Base') }}
                    </div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Petugas Kasir') }}</div>
                    <div class="text-base font-bold text-gray-900 dark:text-gray-100 mt-2 truncate">
                        {{ $payment->processedBy?->name ?? 'Sistem' }}
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">
                        {{ $payment->created_at?->format('d/m/Y H:i') }} WIB
                    </div>
                </div>
            </div>

            <!-- Identitas Penerima & Catatan -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h4 class="font-bold text-sm text-gray-900 dark:text-gray-100 uppercase tracking-wider mb-4">
                    {{ __('Informasi Penerima & Pembayaran') }}
                </h4>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-xs">
                    <div>
                        <span class="text-gray-400 block mb-1 uppercase tracking-wider font-semibold">{{ __('Nama Lengkap Mitra') }}</span>
                        <span class="font-bold text-gray-900 dark:text-gray-100 text-sm">{{ $payment->member?->name }}</span>
                        <div class="text-gray-500 font-mono mt-0.5">{{ $payment->member?->member_code }}</div>
                    </div>
                    <div>
                        <span class="text-gray-400 block mb-1 uppercase tracking-wider font-semibold">{{ __('Kontak / No. Telepon') }}</span>
                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $payment->member?->phone ?? '-' }}</span>
                        <div class="text-gray-400 mt-0.5">{{ $payment->member?->address ?? '-' }}</div>
                    </div>
                    <div>
                        <span class="text-gray-400 block mb-1 uppercase tracking-wider font-semibold">{{ __('Catatan / Referensi') }}</span>
                        <span class="font-medium text-gray-800 dark:text-gray-200">{{ $payment->notes ?: '-' }}</span>
                    </div>
                </div>
            </div>

            <!-- Rincian Tagihan yang Dilunasi -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                    <div>
                        <h3 class="font-bold text-base text-gray-900 dark:text-gray-100">
                            {{ __('Rincian Tagihan Pendapatan yang Dilunasi') }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ __('Data snapshot nominal pendapatan harian pada saat transaksi pembayaran ini diproses.') }}
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400 font-semibold border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-5 py-3.5">{{ __('Tanggal Rekap') }}</th>
                                <th class="px-5 py-3.5">{{ __('Lapak Terkait') }}</th>
                                <th class="px-5 py-3.5 text-center">{{ __('Qty Terjual') }}</th>
                                <th class="px-5 py-3.5 text-right">{{ __('Pendapatan Kotor') }}</th>
                                <th class="px-5 py-3.5 text-right">{{ __('Potongan Ongkir') }}</th>
                                <th class="px-5 py-3.5 text-right">{{ __('Nominal Dilunasi') }}</th>
                                <th class="px-5 py-3.5 text-center">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($payment->details as $detail)
                                @php $earning = $detail->memberDailyEarning; @endphp
                                <tr class="hover:bg-gray-50/75 dark:hover:bg-gray-700/30 transition">
                                    <td class="px-5 py-4 whitespace-nowrap font-mono text-xs text-gray-800 dark:text-gray-200">
                                        {{ $earning?->dailySale?->sale_date?->format('d/m/Y') ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-xs font-medium text-gray-700 dark:text-gray-300">
                                        {{ $earning?->dailySale?->lapak?->lapak_name ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-center font-mono text-xs text-gray-900 dark:text-gray-100">
                                        {{ number_format($earning?->total_qty ?? 0, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-right font-mono text-xs text-gray-600 dark:text-gray-400">
                                        Rp{{ number_format((float) ($earning?->gross_earning ?? 0), 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-right font-mono text-xs text-rose-500 dark:text-rose-400">
                                        @if((float) ($earning?->shipping_fee ?? 0) > 0)
                                            - Rp{{ number_format((float) $earning->shipping_fee, 0, ',', '.') }}
                                        @else
                                            <span class="text-gray-400">Rp0</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-right font-mono font-bold text-sm text-emerald-600 dark:text-emerald-400">
                                        Rp{{ number_format((float) $detail->amount_paid, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-center">
                                        @if($earning)
                                            <a href="{{ route('member-daily-earnings.show', $earning) }}" class="text-xs text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 font-semibold" title="{{ __('Lihat Rincian Rekap Penjualan') }}">
                                                {{ __('Detail') }} &rarr;
                                            </a>
                                        @else
                                            <span class="text-xs text-gray-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-700/50 font-semibold text-xs border-t border-gray-200 dark:border-gray-600">
                            <tr>
                                <td colspan="5" class="px-5 py-3 text-right uppercase tracking-wider text-gray-600 dark:text-gray-300">
                                    {{ __('Total Dibayarkan:') }}
                                </td>
                                <td class="px-5 py-3 text-right font-mono font-extrabold text-base text-emerald-600 dark:text-emerald-400">
                                    Rp{{ number_format((float) $payment->total_amount, 0, ',', '.') }}
                                </td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
