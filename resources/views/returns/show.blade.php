<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight font-mono">
                        {{ $return->return_number }}
                    </h2>
                    @if($return->status === App\Models\ProductReturn::STATUS_DIAJUKAN_LAPAK)
                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                            DIAJUKAN LAPAK
                        </span>
                    @elseif($return->status === App\Models\ProductReturn::STATUS_DITERIMA_BASE)
                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">
                            DITERIMA BASE
                        </span>
                    @elseif($return->status === App\Models\ProductReturn::STATUS_SELESAI)
                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                            SELESAI
                        </span>
                    @elseif($return->status === App\Models\ProductReturn::STATUS_DIBATALKAN)
                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">
                            DIBATALKAN
                        </span>
                    @else
                        <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">
                            {{ $return->status }}
                        </span>
                    @endif
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Detail transaksi pengembalian produk konsinyasi dari lapak ke Gudang Base.') }}
                </p>
            </div>

            <!-- Tombol Aksi Status Sesuai Otorisasi -->
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('returns.index') }}" class="px-3.5 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-xs font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                    &larr; {{ __('Daftar Retur') }}
                </a>

                @can('receive', $return)
                    <form method="POST" action="{{ route('returns.receive', $return) }}" onsubmit="return confirm('Apakah Anda yakin barang fisik retur ini telah tiba dan diterima dengan benar di Gudang Base?')">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold rounded-lg shadow-sm transition flex items-center gap-1.5">
                            <span>📥</span>
                            <span>{{ __('Terima Barang di Base') }}</span>
                        </button>
                    </form>
                @endcan

                @can('complete', $return)
                    <form method="POST" action="{{ route('returns.complete', $return) }}" onsubmit="return confirm('Apakah seluruh pemeriksaan fisik barang retur telah selesai dilakukan?')">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded-lg shadow-sm transition flex items-center gap-1.5">
                            <span>✅</span>
                            <span>{{ __('Selesaikan Retur') }}</span>
                        </button>
                    </form>
                @endcan

                @can('cancel', $return)
                    <form method="POST" action="{{ route('returns.cancel', $return) }}" onsubmit="return confirm('Apakah Anda yakin ingin MEMBATALKAN pengajuan retur ini? Stok tersedia akan dipulihkan secara otomatis.')">
                        @csrf
                        <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-lg shadow-sm transition flex items-center gap-1.5">
                            <span>❌</span>
                            <span>{{ __('Batalkan Pengajuan') }}</span>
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
            @if(session('error'))
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm">
                    ⚠️ {{ session('error') }}
                </div>
            @endif
            @if($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm">
                    ⚠️ {{ $errors->first() }}
                </div>
            @endif

            <!-- Metadata Card -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <h3 class="text-xs font-bold text-gray-400 uppercase tracking-wider mb-4">
                    {{ __('Informasi Transaksi Retur') }}
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                    <div>
                        <span class="text-xs text-gray-400 block">{{ __('Lapak Cabang') }}</span>
                        <span class="text-base font-semibold text-gray-800 dark:text-gray-100">
                            {{ $return->lapak->lapak_name ?? '-' }}
                        </span>
                        <div class="text-xs text-gray-400 mt-0.5">
                            {{ $return->lapak->address ?? 'Pusat' }}
                        </div>
                    </div>

                    <div>
                        <span class="text-xs text-gray-400 block">{{ __('Tanggal Pengajuan') }}</span>
                        <span class="text-base font-semibold text-gray-800 dark:text-gray-100">
                            {{ $return->return_date ? $return->return_date->translatedFormat('d F Y') : '-' }}
                        </span>
                        <div class="text-xs text-gray-400 mt-0.5">
                            {{ $return->created_at ? $return->created_at->format('H:i') . ' WIB' : '' }}
                        </div>
                    </div>

                    <div>
                        <span class="text-xs text-gray-400 block">{{ __('Dicatat Oleh') }}</span>
                        <span class="text-base font-semibold text-gray-800 dark:text-gray-100">
                            {{ $return->recordedBy->name ?? '-' }}
                        </span>
                        <div class="text-xs text-gray-400 mt-0.5">
                            {{ $return->recordedBy->role?->name ?? 'Staf' }}
                        </div>
                    </div>

                    <div>
                        <span class="text-xs text-gray-400 block">{{ __('Total Kuantitas') }}</span>
                        <span class="text-base font-bold text-red-600 dark:text-red-400">
                            {{ $return->details->sum('quantity') }} unit
                        </span>
                        <div class="text-xs text-gray-400 mt-0.5">
                            {{ $return->details->count() }} jenis barang
                        </div>
                    </div>
                </div>

                @if($return->notes)
                    <div class="mt-6 pt-4 border-t border-gray-100 dark:border-gray-700">
                        <span class="text-xs font-semibold text-gray-400 uppercase tracking-wider block mb-1">
                            {{ __('Catatan & Riwayat Audit Status') }}
                        </span>
                        <div class="text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-900/50 p-3 rounded-lg font-mono whitespace-pre-line text-xs">
                            {{ $return->notes }}
                        </div>
                    </div>
                @endif
            </div>

            <!-- Rincian Barang yang Diretur -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="p-6 border-b border-gray-100 dark:border-gray-700">
                    <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">
                        {{ __('Rincian Barang yang Diretur ke Base') }}
                    </h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        {{ __('Daftar barang titipan member yang dikembalikan dari lapak ke Base.') }}
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-500 uppercase bg-gray-50 dark:bg-gray-700/50 border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-6 py-3.5">#</th>
                                <th class="px-6 py-3.5">{{ __('Produk') }}</th>
                                <th class="px-6 py-3.5">{{ __('Pemilik Titipan (Member)') }}</th>
                                <th class="px-6 py-3.5">{{ __('No. Konsinyasi') }}</th>
                                <th class="px-6 py-3.5 text-center">{{ __('Jumlah Retur') }}</th>
                                <th class="px-6 py-3.5">{{ __('Alasan Pengembalian') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($return->details as $index => $item)
                                @php
                                    $cd = $item->consignmentDetail;
                                    $prod = $cd?->product;
                                @endphp
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/30 transition">
                                    <td class="px-6 py-4 text-xs font-mono text-gray-400">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $prod?->product_name ?? '-' }}
                                        </div>
                                        <div class="text-xs font-mono text-gray-400 mt-0.5">
                                            {{ $prod?->product_code ?? '-' }}
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-gray-700 dark:text-gray-300 font-medium">
                                        {{ $prod?->member?->name ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 font-mono text-xs text-gray-500 dark:text-gray-400">
                                        {{ $cd?->consignment?->consignment_number ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-center font-bold text-red-600 dark:text-red-400">
                                        {{ $item->quantity }} unit
                                    </td>
                                    <td class="px-6 py-4 text-gray-600 dark:text-gray-300 text-xs">
                                        {{ $item->reason ?? '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-700/50 font-bold border-t border-gray-100 dark:border-gray-700">
                            <tr>
                                <td colspan="4" class="px-6 py-4 text-right text-gray-600 dark:text-gray-300 uppercase text-xs tracking-wider">
                                    {{ __('Total Kuantitas Diretur:') }}
                                </td>
                                <td class="px-6 py-4 text-center text-red-600 dark:text-red-400 text-base">
                                    {{ $return->details->sum('quantity') }} unit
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
