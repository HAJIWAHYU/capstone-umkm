<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                        {{ __('Tanda Terima Konsinyasi:') }} <span class="font-mono text-indigo-600 dark:text-indigo-400">{{ $consignment->consignment_number }}</span>
                    </h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300">
                        {{ __('Tercatat Sah di Base') }}
                    </span>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Tanggal Penerimaan:') }} <span class="font-semibold text-gray-700 dark:text-gray-300">{{ $consignment->consignment_date->translatedFormat('d F Y') }}</span>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('consignments.index') }}" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 text-xs font-semibold rounded-lg transition">
                    &larr; {{ __('Kembali ke Riwayat') }}
                </a>
                <button type="button" onclick="window.print()" class="px-3 py-1.5 bg-gray-800 hover:bg-gray-900 dark:bg-gray-600 dark:hover:bg-gray-500 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                    🖨️ {{ __('Cetak Surat Serah Terima') }}
                </button>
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

            <!-- Ringkasan Statistik Penerimaan (4 Cards) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Total Unit Masuk') }}</div>
                    <div class="text-2xl font-bold font-mono text-gray-900 dark:text-gray-100 mt-2">
                        {{ number_format($totalUnits, 0, ',', '.') }} <span class="text-xs font-normal text-gray-400">unit</span>
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">{{ count($consignment->details) }} {{ __('jenis item barang') }}</div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Estimasi Nilai Jual') }}</div>
                    <div class="text-2xl font-bold font-mono text-indigo-600 dark:text-indigo-400 mt-2">
                        Rp{{ number_format($totalSellingValue, 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">{{ __('Total omzet konsumen') }}</div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Potensi Hak Pokok Member') }}</div>
                    <div class="text-2xl font-bold font-mono text-gray-900 dark:text-gray-100 mt-2">
                        Rp{{ number_format($totalMemberValue, 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">{{ __('Kewajiban bayar jika terjual semua') }}</div>
                </div>

                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                    <div class="text-xs font-semibold text-gray-400 uppercase tracking-wider">{{ __('Potensi Fee Pengelolaan') }}</div>
                    <div class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400 mt-2">
                        Rp{{ number_format($totalOwnerFeeValue, 0, ',', '.') }}
                    </div>
                    <div class="text-[11px] text-gray-400 mt-1">{{ __('Estimasi margin bagi hasil UMKM') }}</div>
                </div>
            </div>

            <!-- Kartu Informasi Pengirim & Penerima -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100 uppercase tracking-wider border-b border-gray-100 dark:border-gray-700 pb-3 mb-4">
                    {{ __('Pihak yang Terlibat dalam Serah Terima') }}
                </h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 text-sm">
                    <div>
                        <div class="text-xs text-gray-400 uppercase font-medium">{{ __('Mitra / Anggota Penitip') }}</div>
                        <div class="font-semibold text-gray-900 dark:text-gray-100 mt-1">
                            @if($consignment->member)
                                <a href="{{ route('members.show', $consignment->member) }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">
                                    {{ $consignment->member->name }}
                                </a>
                            @else
                                -
                            @endif
                        </div>
                        <div class="text-xs text-gray-400 font-mono">{{ $consignment->member?->member_code }}</div>
                    </div>

                    <div>
                        <div class="text-xs text-gray-400 uppercase font-medium">{{ __('Petugas Penerima (Admin Base)') }}</div>
                        <div class="font-semibold text-gray-900 dark:text-gray-100 mt-1">
                            {{ $consignment->receivedByUser?->name ?? '-' }}
                        </div>
                        <div class="text-xs text-gray-400">{{ $consignment->receivedByUser?->email }}</div>
                    </div>

                    <div>
                        <div class="text-xs text-gray-400 uppercase font-medium">{{ __('Waktu Pencatatan Sistem') }}</div>
                        <div class="font-semibold text-gray-900 dark:text-gray-100 mt-1">
                            {{ $consignment->created_at?->translatedFormat('d F Y H:i') ?? '-' }}
                        </div>
                        <div class="text-xs text-gray-400">WIB (Asia/Jakarta)</div>
                    </div>

                    <div>
                        <div class="text-xs text-gray-400 uppercase font-medium">{{ __('Catatan / Keterangan') }}</div>
                        <div class="text-gray-700 dark:text-gray-300 mt-1 italic text-xs">
                            {{ $consignment->notes ?: __('Tidak ada catatan khusus.') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabel Detail Item & Snapshot Harga -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-4 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-semibold text-gray-900 dark:text-gray-100">
                            {{ __('Rincian Produk Titipan & Snapshot Harga') }}
                        </h3>
                        <p class="text-xs text-gray-400 mt-0.5">
                            {{ __('Snapshot harga di bawah bersifat permanen dan tidak akan terpengaruh jika harga master diubah di masa depan.') }}
                        </p>
                    </div>
                    <span class="text-xs font-mono font-medium text-gray-500">
                        {{ count($consignment->details) }} {{ __('baris item') }}
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-xs uppercase font-semibold text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-6 py-3.5">#</th>
                                <th class="px-6 py-3.5">{{ __('Produk') }}</th>
                                <th class="px-6 py-3.5">{{ __('Lapak Penempatan') }}</th>
                                <th class="px-6 py-3.5 text-center">{{ __('Jumlah Masuk') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Snapshot Harga Member') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Snapshot Fee UMKM') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Snapshot Harga Jual') }}</th>
                                <th class="px-6 py-3.5 text-right">{{ __('Subtotal Jual') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($consignment->details as $index => $detail)
                                <tr class="hover:bg-gray-50/70 dark:hover:bg-gray-700/30 transition">
                                    <td class="px-6 py-4 text-xs font-mono text-gray-400">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-gray-900 dark:text-gray-100">
                                            @if($detail->product)
                                                <a href="{{ route('products.show', $detail->product) }}" class="hover:underline text-indigo-600 dark:text-indigo-400">
                                                    {{ $detail->product->product_name }}
                                                </a>
                                            @else
                                                -
                                            @endif
                                        </div>
                                        <div class="text-xs text-gray-400 font-mono">
                                            {{ $detail->product?->product_code }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 font-medium text-gray-800 dark:text-gray-200">
                                        {{ $detail->lapak?->lapak_name ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-center font-mono font-bold text-gray-900 dark:text-gray-100">
                                        {{ number_format($detail->quantity, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-right font-mono text-xs">
                                        Rp{{ number_format((float) $detail->member_price_snapshot, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-right font-mono text-xs text-emerald-600 dark:text-emerald-400">
                                        Rp{{ number_format((float) $detail->owner_fee_snapshot, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-right font-mono text-xs font-semibold text-gray-900 dark:text-gray-100">
                                        Rp{{ number_format((float) $detail->selling_price_snapshot, 0, ',', '.') }}
                                    </td>
                                    <td class="px-6 py-4 text-right font-mono text-xs font-bold text-indigo-600 dark:text-indigo-400">
                                        Rp{{ number_format($detail->quantity * (float) $detail->selling_price_snapshot, 0, ',', '.') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-700/50 font-semibold text-xs border-t border-gray-100 dark:border-gray-700">
                            <tr>
                                <td colspan="3" class="px-6 py-3.5 text-right uppercase text-gray-500">
                                    {{ __('Total Keseluruhan:') }}
                                </td>
                                <td class="px-6 py-3.5 text-center font-mono font-bold text-gray-900 dark:text-gray-100">
                                    {{ number_format($totalUnits, 0, ',', '.') }}
                                </td>
                                <td colspan="3"></td>
                                <td class="px-6 py-3.5 text-right font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                    Rp{{ number_format($totalSellingValue, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
