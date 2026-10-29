<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                        {{ __('Settlement — Tagihan Siap Dicairkan') }}
                    </h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300">
                        {{ __('Khusus Tagihan Belum Dibayar') }}
                    </span>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Daftar akumulasi bagi hasil penjualan konsinyasi mitra member yang telah diverifikasi dan siap untuk dicairkan secara penuh.') }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('payments.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                    <span>💳</span> {{ __('Formulir Pembayaran Batch') }}
                </a>
                <a href="{{ route('payments.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-semibold rounded-lg transition">
                    <span>📜</span> {{ __('Riwayat Pembayaran') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Flash Notification -->
            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm flex items-center justify-between">
                    <span>✅ {{ session('success') }}</span>
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm space-y-1">
                    <div class="font-bold flex items-center gap-1.5">
                        <span>⚠️</span> {{ __('Terdapat kendala:') }}
                    </div>
                    <ul class="list-disc list-inside text-xs mt-1 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Filter Panel -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                <form method="GET" action="{{ route('settlements.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    <div>
                        <label for="member_id" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider mb-1">
                            {{ __('Mitra Member') }}
                        </label>
                        <select id="member_id" name="member_id" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Semua Member') }}</option>
                            @foreach($availableMembers as $mbr)
                                <option value="{{ $mbr->id }}" @selected($selectedMemberId == $mbr->id)>
                                    {{ $mbr->name }} ({{ $mbr->member_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="lapak_id" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider mb-1">
                            {{ __('Lapak') }}
                        </label>
                        <select id="lapak_id" name="lapak_id" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Semua Lapak') }}</option>
                            @foreach($availableLapaks as $lapak)
                                <option value="{{ $lapak->id }}" @selected($selectedLapakId == $lapak->id)>
                                    {{ $lapak->lapak_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="date_from" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider mb-1">
                            {{ __('Tanggal Penjualan Dari') }}
                        </label>
                        <input type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="date_to" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider mb-1">
                            {{ __('Tanggal Penjualan Sampai') }}
                        </label>
                        <input type="date" id="date_to" name="date_to" value="{{ $dateTo }}" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="search" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider mb-1">
                            {{ __('Cari Kata Kunci') }}
                        </label>
                        <div class="flex gap-2">
                            <input type="text" id="search" name="search" value="{{ $search }}" placeholder="{{ __('Nama / Kode / Lapak...') }}" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                            <button type="submit" class="px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg transition shrink-0">
                                {{ __('Cari') }}
                            </button>
                            @if($selectedMemberId || $selectedLapakId || $dateFrom || $dateTo || $search)
                                <a href="{{ route('settlements.index') }}" class="px-2.5 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 text-xs rounded-lg transition shrink-0" title="{{ __('Reset Filter') }}">
                                    ✕
                                </a>
                            @endif
                        </div>
                    </div>
                </form>
            </div>

            <!-- Table Card -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h3 class="font-bold text-base text-gray-900 dark:text-gray-100">
                            {{ __('Daftar Tagihan Siap Bayar') }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ __('Menampilkan :count tagihan yang memenuhi syarat pencairan.', ['count' => $earnings->total()]) }}
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400 font-semibold border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-5 py-3.5">{{ __('Mitra Member') }}</th>
                                <th class="px-5 py-3.5">{{ __('Tanggal Rekap') }}</th>
                                <th class="px-5 py-3.5">{{ __('Lapak Terkait') }}</th>
                                <th class="px-5 py-3.5 text-center">{{ __('Qty Terjual') }}</th>
                                <th class="px-5 py-3.5 text-right">{{ __('Pendapatan Kotor') }}</th>
                                <th class="px-5 py-3.5 text-right">{{ __('Ongkir') }}</th>
                                <th class="px-5 py-3.5 text-right">{{ __('Siap Dicairkan') }}</th>
                                <th class="px-5 py-3.5 text-center">{{ __('Status') }}</th>
                                <th class="px-5 py-3.5 text-center">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse($earnings as $earning)
                                <tr class="hover:bg-gray-50/75 dark:hover:bg-gray-700/30 transition">
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <div class="font-medium text-gray-900 dark:text-gray-100 text-sm">
                                            {{ $earning->member?->name }}
                                        </div>
                                        <div class="text-xs font-mono text-gray-400 mt-0.5">
                                            {{ $earning->member?->member_code }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="font-mono text-xs text-gray-800 dark:text-gray-200">
                                            {{ $earning->dailySale?->sale_date?->format('d/m/Y') }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span class="font-medium text-gray-700 dark:text-gray-300 text-xs">
                                            {{ $earning->dailySale?->lapak?->lapak_name }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-center">
                                        <span class="font-mono font-semibold text-xs text-gray-900 dark:text-gray-100">
                                            {{ number_format($earning->total_qty, 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-right font-mono text-xs text-gray-600 dark:text-gray-400">
                                        Rp{{ number_format((float) $earning->gross_earning, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-right font-mono text-xs text-rose-500 dark:text-rose-400">
                                        @if((float) $earning->shipping_fee > 0)
                                            - Rp{{ number_format((float) $earning->shipping_fee, 0, ',', '.') }}
                                        @else
                                            <span class="text-gray-400">Rp0</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-right font-mono font-bold text-sm text-emerald-600 dark:text-emerald-400">
                                        Rp{{ number_format((float) $earning->net_earning, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-semibold bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300">
                                            ⏳ {{ __('BELUM DIBAYAR') }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <a href="{{ route('member-daily-earnings.show', $earning) }}" class="p-1.5 text-gray-500 hover:text-indigo-600 dark:hover:text-indigo-400 transition" title="{{ __('Lihat Detail Rincian') }}">
                                                👁️
                                            </a>
                                            <a href="{{ route('payments.create', ['member_id' => $earning->member_id, 'earning_ids' => [$earning->id]]) }}" class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold rounded shadow-sm transition" title="{{ __('Cairkan Tagihan Ini') }}">
                                                <span>💵</span> {{ __('Bayar') }}
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-5 py-12 text-center text-gray-400 dark:text-gray-500">
                                        <div class="text-3xl mb-2">🎉</div>
                                        <div class="font-medium text-sm">{{ __('Tidak ada tagihan yang menunggu pembayaran.') }}</div>
                                        <div class="text-xs mt-1 text-gray-400">{{ __('Semua rekap pendapatan mitra member sudah lunas atau belum ada penjualan baru yang dihitung.') }}</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($earnings->hasPages())
                    <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
                        {{ $earnings->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
