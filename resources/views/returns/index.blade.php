<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Pengembalian Produk (Retur) Lapak ke Base') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Manajemen alur pengembalian produk konsinyasi dari lapak cabang ke Gudang Base.') }}
                </p>
            </div>
            @can('create', App\Models\ProductReturn::class)
                <a href="{{ route('returns.create') }}" class="inline-flex items-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                    + {{ __('Ajukan Retur Baru') }}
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
                <form method="GET" action="{{ route('returns.index') }}" class="flex flex-col lg:flex-row gap-3">
                    <div class="relative flex-1">
                        <input type="text" name="search" value="{{ $search }}" placeholder="Cari nomor retur, nama lapak, catatan..." class="w-full text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-red-500 focus:border-red-500" />
                    </div>

                    @if($availableLapaks->isNotEmpty())
                        <div class="lg:w-48">
                            <select name="lapak_id" class="w-full text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-red-500 focus:border-red-500">
                                <option value="">{{ __('Semua Lapak') }}</option>
                                @foreach($availableLapaks as $l)
                                    <option value="{{ $l->id }}" {{ $selectedLapakId == $l->id ? 'selected' : '' }}>
                                        {{ $l->lapak_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="lg:w-48">
                        <select name="status" class="w-full text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-red-500 focus:border-red-500">
                            <option value="">{{ __('Semua Status') }}</option>
                            <option value="DIAJUKAN_LAPAK" {{ $selectedStatus === 'DIAJUKAN_LAPAK' ? 'selected' : '' }}>DIAJUKAN LAPAK</option>
                            <option value="DITERIMA_BASE" {{ $selectedStatus === 'DITERIMA_BASE' ? 'selected' : '' }}>DITERIMA BASE</option>
                            <option value="SELESAI" {{ $selectedStatus === 'SELESAI' ? 'selected' : '' }}>SELESAI</option>
                            <option value="DIBATALKAN" {{ $selectedStatus === 'DIBATALKAN' ? 'selected' : '' }}>DIBATALKAN</option>
                        </select>
                    </div>

                    <div class="flex items-center gap-2">
                        <input type="date" name="date_from" value="{{ $dateFrom }}" class="text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" title="Dari Tanggal" />
                        <span class="text-xs text-gray-400">-</span>
                        <input type="date" name="date_to" value="{{ $dateTo }}" class="text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100" title="Sampai Tanggal" />
                    </div>

                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-gray-900 hover:bg-gray-800 text-white text-xs font-semibold rounded-lg transition">
                            {{ __('Filter') }}
                        </button>
                        @if($search || $selectedLapakId || $selectedStatus || $dateFrom || $dateTo)
                            <a href="{{ route('returns.index') }}" class="px-3 py-2 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 text-xs font-semibold rounded-lg transition flex items-center">
                                {{ __('Reset') }}
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Tabel Data Retur -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-500 uppercase bg-gray-50 dark:bg-gray-700/50 border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-6 py-4">{{ __('Nomor Retur') }}</th>
                                <th class="px-6 py-4">{{ __('Tanggal') }}</th>
                                <th class="px-6 py-4">{{ __('Lapak Cabang') }}</th>
                                <th class="px-6 py-4">{{ __('Pengaju') }}</th>
                                <th class="px-6 py-4 text-center">{{ __('Total Item / Qty') }}</th>
                                <th class="px-6 py-4 text-center">{{ __('Status') }}</th>
                                <th class="px-6 py-4 text-right">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse($returns as $ret)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/30 transition">
                                    <td class="px-6 py-4 font-mono font-semibold text-gray-900 dark:text-gray-100">
                                        <a href="{{ route('returns.show', $ret) }}" class="text-red-600 hover:text-red-700 dark:text-red-400">
                                            {{ $ret->return_number }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 text-gray-600 dark:text-gray-300">
                                        {{ $ret->return_date ? $ret->return_date->translatedFormat('d M Y') : '-' }}
                                    </td>
                                    <td class="px-6 py-4 font-medium text-gray-800 dark:text-gray-200">
                                        {{ $ret->lapak->lapak_name ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-gray-600 dark:text-gray-300">
                                        {{ $ret->recordedBy->name ?? '-' }}
                                    </td>
                                    <td class="px-6 py-4 text-center font-semibold text-gray-800 dark:text-gray-200">
                                        {{ $ret->details->count() }} item ({{ $ret->details->sum('quantity') }} unit)
                                    </td>
                                    <td class="px-6 py-4 text-center">
                                        @if($ret->status === App\Models\ProductReturn::STATUS_DIAJUKAN_LAPAK)
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                                DIAJUKAN LAPAK
                                            </span>
                                        @elseif($ret->status === App\Models\ProductReturn::STATUS_DITERIMA_BASE)
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300">
                                                DITERIMA BASE
                                            </span>
                                        @elseif($ret->status === App\Models\ProductReturn::STATUS_SELESAI)
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                                SELESAI
                                            </span>
                                        @elseif($ret->status === App\Models\ProductReturn::STATUS_DIBATALKAN)
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300">
                                                DIBATALKAN
                                            </span>
                                        @else
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300">
                                                {{ $ret->status }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('returns.show', $ret) }}" class="inline-flex items-center px-3 py-1.5 text-xs font-semibold text-gray-700 dark:text-gray-300 bg-gray-100 dark:bg-gray-700 hover:bg-gray-200 dark:hover:bg-gray-600 rounded-lg transition">
                                            {{ __('Detail') }} &rarr;
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-12 text-center text-gray-400 dark:text-gray-500">
                                        <div class="flex flex-col items-center justify-center">
                                            <span class="text-4xl mb-2">📦</span>
                                            <p class="font-medium text-base">{{ __('Belum ada riwayat retur produk.') }}</p>
                                            <p class="text-xs text-gray-400 mt-1">{{ __('Gunakan tombol di atas untuk mengajukan retur produk baru dari lapak ke Base.') }}</p>
                                        </div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($returns->hasPages())
                    <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
                        {{ $returns->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
