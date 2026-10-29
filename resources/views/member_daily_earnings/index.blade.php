<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                        {{ __('Rekap Pendapatan Member & Ongkir') }}
                    </h2>
                    @if(Auth::user()->isMember() && Auth::user()->member)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300">
                            {{ Auth::user()->member->name }}
                        </span>
                    @endif
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Perhitungan pendapatan kotor, potongan ongkir per lapak, dan bagi hasil bersih per mitra konsinyasi.') }}
                </p>
            </div>
            @if(Auth::user()->isOwner() || Auth::user()->isAdminBase())
                <div class="flex items-center gap-2">
                    <a href="{{ route('daily-sales.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                        <span>➕</span> {{ __('Pilih Penjualan untuk Dihitung') }}
                    </a>
                </div>
            @endif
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
                        <span>⚠️</span> {{ __('Terdapat kesalahan dalam memproses permintaan:') }}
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
                <form method="GET" action="{{ route('member-daily-earnings.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    @if(!Auth::user()->isMember() && $availableLapaks->isNotEmpty())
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
                    @endif

                    @if(!Auth::user()->isMember() && $availableMembers->isNotEmpty())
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
                    @endif

                    <div>
                        <label for="payment_status" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider mb-1">
                            {{ __('Status Pembayaran') }}
                        </label>
                        <select id="payment_status" name="payment_status" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Semua Status') }}</option>
                            <option value="BELUM_DIBAYAR" @selected($selectedStatus === 'BELUM_DIBAYAR')>{{ __('BELUM DIBAYAR') }}</option>
                            <option value="SUDAH_DIBAYAR" @selected($selectedStatus === 'SUDAH_DIBAYAR')>{{ __('SUDAH DIBAYAR') }}</option>
                        </select>
                    </div>

                    <div>
                        <label for="date_from" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider mb-1">
                            {{ __('Tanggal Mulai') }}
                        </label>
                        <input type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="date_to" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider mb-1">
                            {{ __('Tanggal Selesai') }}
                        </label>
                        <input type="date" id="date_to" name="date_to" value="{{ $dateTo }}" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div class="sm:col-span-2 lg:col-span-5 flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-700">
                        <a href="{{ route('member-daily-earnings.index') }}" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-600 dark:text-gray-300 text-xs font-semibold rounded-lg transition">
                            {{ __('Reset Filter') }}
                        </a>
                        <button type="submit" class="px-4 py-1.5 bg-gray-800 hover:bg-gray-900 dark:bg-gray-600 dark:hover:bg-gray-500 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                            🔍 {{ __('Terapkan Filter') }}
                        </button>
                    </div>
                </form>
            </div>

            <!-- Tabel Data Pendapatan Member -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400 border-b border-gray-100 dark:border-gray-700 font-semibold">
                            <tr>
                                <th class="px-5 py-3.5">{{ __('Tanggal') }}</th>
                                <th class="px-5 py-3.5">{{ __('Lapak') }}</th>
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
                            @forelse($earnings as $earning)
                                <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/50 transition">
                                    <td class="px-5 py-4 whitespace-nowrap text-xs font-medium text-gray-900 dark:text-gray-100">
                                        {{ $earning->dailySale?->sale_date?->translatedFormat('d M Y') ?? '-' }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-xs">
                                        <span class="font-medium text-gray-900 dark:text-gray-100">
                                            {{ $earning->dailySale?->lapak?->lapak_name ?? '-' }}
                                        </span>
                                        @if($earning->dailySale?->lapak?->use_shipping)
                                            <span class="ms-1 px-1.5 py-0.2 rounded text-[10px] bg-blue-50 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300">
                                                {{ __('Ada Ongkir') }}
                                            </span>
                                        @else
                                            <span class="ms-1 px-1.5 py-0.2 rounded text-[10px] bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400">
                                                {{ __('Bebas Ongkir') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-xs">
                                        <div class="font-semibold text-gray-900 dark:text-gray-100">
                                            {{ $earning->member?->name ?? '-' }}
                                        </div>
                                        <div class="text-[11px] text-gray-400 font-mono">
                                            {{ $earning->member?->member_code ?? '-' }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-xs text-center font-mono font-semibold text-gray-800 dark:text-gray-200">
                                        {{ number_format($earning->total_qty, 0, ',', '.') }} <span class="text-[11px] font-normal text-gray-400">pcs</span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-xs text-right font-mono text-gray-900 dark:text-gray-100">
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
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300">
                                                ✓ {{ __('SUDAH DIBAYAR') }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-300">
                                                ⏳ {{ __('BELUM DIBAYAR') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-right text-xs">
                                        <a href="{{ route('member-daily-earnings.show', $earning) }}" class="inline-flex items-center gap-1 px-3 py-1 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-900/40 dark:hover:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 font-semibold rounded-lg transition">
                                            <span>🔍</span> {{ __('Rincian') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="px-5 py-12 text-center text-gray-400">
                                        <div class="text-3xl mb-2">📊</div>
                                        <div class="font-medium">{{ __('Belum ada data pendapatan harian yang sesuai filter.') }}</div>
                                        <p class="text-xs text-gray-500 mt-1">
                                            {{ __('Pendapatan dihitung dari transaksi penjualan harian lapak yang sudah tercatat.') }}
                                        </p>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($earnings->hasPages())
                    <div class="p-4 border-t border-gray-100 dark:border-gray-700">
                        {{ $earnings->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
