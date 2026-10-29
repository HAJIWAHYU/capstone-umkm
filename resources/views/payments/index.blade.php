<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                        @if(Auth::user()->isMember())
                            {{ __('Riwayat & Bukti Pembayaran Saya') }}
                        @else
                            {{ __('Riwayat Pembayaran Bagi Hasil (Disbursement History)') }}
                        @endif
                    </h2>
                    @if(Auth::user()->isMember() && Auth::user()->member)
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-900/50 text-emerald-800 dark:text-emerald-300">
                            {{ Auth::user()->member->name }}
                        </span>
                    @endif
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Daftar transaksi pelunasan hak bagi hasil konsinyasi yang telah dicairkan dan tercatat dalam sistem.') }}
                </p>
            </div>
            @if(Auth::user()->isOwner() || Auth::user()->isAdminBase())
                <div class="flex items-center gap-2">
                    <a href="{{ route('settlements.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                        <span>⏳</span> {{ __('Tagihan Siap Bayar') }}
                    </a>
                    <a href="{{ route('payments.create') }}" class="inline-flex items-center gap-1.5 px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg shadow-sm transition">
                        <span>💳</span> {{ __('Bayar Bagi Hasil') }}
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

            <!-- Filter Panel -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-5">
                <form method="GET" action="{{ route('payments.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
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
                        <label for="payment_method" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider mb-1">
                            {{ __('Metode Bayar') }}
                        </label>
                        <select id="payment_method" name="payment_method" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">{{ __('Semua Metode') }}</option>
                            <option value="TRANSFER" @selected($selectedMethod === 'TRANSFER')>{{ __('TRANSFER') }}</option>
                            <option value="TUNAI" @selected($selectedMethod === 'TUNAI')>{{ __('TUNAI') }}</option>
                        </select>
                    </div>

                    <div>
                        <label for="date_from" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider mb-1">
                            {{ __('Tanggal Bayar Mulai') }}
                        </label>
                        <input type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="date_to" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider mb-1">
                            {{ __('Tanggal Bayar Sampai') }}
                        </label>
                        <input type="date" id="date_to" name="date_to" value="{{ $dateTo }}" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div>
                        <label for="search" class="block text-xs font-semibold text-gray-600 dark:text-gray-300 uppercase tracking-wider mb-1">
                            {{ __('Cari Transaksi') }}
                        </label>
                        <div class="flex gap-2">
                            <input type="text" id="search" name="search" value="{{ $search }}" placeholder="{{ __('No. Bayar / Catatan...') }}" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                            <button type="submit" class="px-3 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-lg transition shrink-0">
                                {{ __('Cari') }}
                            </button>
                            @if($selectedMemberId || $selectedMethod || $dateFrom || $dateTo || $search)
                                <a href="{{ route('payments.index') }}" class="px-2.5 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 text-xs rounded-lg transition shrink-0" title="{{ __('Reset Filter') }}">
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
                            {{ __('Daftar Transaksi Pembayaran') }}
                        </h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            {{ __('Total :count transaksi pelunasan bagi hasil tercatat.', ['count' => $payments->total()]) }}
                        </p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                        <thead class="bg-gray-50 dark:bg-gray-700/50 text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400 font-semibold border-b border-gray-100 dark:border-gray-700">
                            <tr>
                                <th class="px-5 py-3.5">{{ __('Nomor Pembayaran') }}</th>
                                <th class="px-5 py-3.5">{{ __('Tanggal Bayar') }}</th>
                                @if(!Auth::user()->isMember())
                                    <th class="px-5 py-3.5">{{ __('Mitra Penerima') }}</th>
                                @endif
                                <th class="px-5 py-3.5 text-center">{{ __('Metode') }}</th>
                                <th class="px-5 py-3.5 text-center">{{ __('Jml Tagihan') }}</th>
                                <th class="px-5 py-3.5 text-right">{{ __('Total Dicairkan') }}</th>
                                <th class="px-5 py-3.5">{{ __('Petugas Kasir') }}</th>
                                <th class="px-5 py-3.5 text-center">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse($payments as $payment)
                                <tr class="hover:bg-gray-50/75 dark:hover:bg-gray-700/30 transition">
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <div class="font-mono font-bold text-xs text-indigo-600 dark:text-indigo-400">
                                            {{ $payment->payment_number }}
                                        </div>
                                        @if($payment->notes)
                                            <div class="text-[11px] text-gray-400 truncate max-w-xs mt-0.5">
                                                {{ $payment->notes }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap font-mono text-xs text-gray-800 dark:text-gray-200">
                                        {{ $payment->payment_date?->format('d/m/Y') }}
                                    </td>
                                    @if(!Auth::user()->isMember())
                                        <td class="px-5 py-4 whitespace-nowrap">
                                            <div class="font-medium text-gray-900 dark:text-gray-100 text-xs">
                                                {{ $payment->member?->name }}
                                            </div>
                                            <div class="text-[10px] font-mono text-gray-400">
                                                {{ $payment->member?->member_code }}
                                            </div>
                                        </td>
                                    @endif
                                    <td class="px-5 py-4 whitespace-nowrap text-center">
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider
                                            @if($payment->payment_method === 'TRANSFER') bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300
                                            @else bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300
                                            @endif">
                                            {{ $payment->payment_method }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-center font-mono text-xs text-gray-900 dark:text-gray-100">
                                        {{ $payment->details_count }} {{ __('rekap') }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-right font-mono font-bold text-sm text-emerald-600 dark:text-emerald-400">
                                        Rp{{ number_format((float) $payment->total_amount, 0, ',', '.') }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-xs text-gray-600 dark:text-gray-400">
                                        {{ $payment->processedBy?->name ?? 'Sistem' }}
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap text-center">
                                        <div class="flex items-center justify-center gap-1.5">
                                            <a href="{{ route('payments.show', $payment) }}" class="inline-flex items-center gap-1 px-2.5 py-1 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-semibold rounded transition" title="{{ __('Lihat Rincian') }}">
                                                <span>👁️</span> {{ __('Rincian') }}
                                            </a>
                                            <a href="{{ route('payments.print', $payment) }}" target="_blank" class="inline-flex items-center gap-1 px-2.5 py-1 bg-indigo-50 hover:bg-indigo-100 dark:bg-indigo-900/30 dark:hover:bg-indigo-900/50 text-indigo-700 dark:text-indigo-300 text-xs font-semibold rounded transition" title="{{ __('Cetak Kuitansi') }}">
                                                <span>🖨️</span> {{ __('Cetak') }}
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ Auth::user()->isMember() ? 7 : 8 }}" class="px-5 py-12 text-center text-gray-400 dark:text-gray-500">
                                        <div class="text-3xl mb-2">📜</div>
                                        <div class="font-medium text-sm">{{ __('Belum ada riwayat pembayaran.') }}</div>
                                        <div class="text-xs mt-1 text-gray-400">{{ __('Transaksi pencairan bagi hasil yang telah diproses akan muncul di sini.') }}</div>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($payments->hasPages())
                    <div class="px-6 py-4 border-t border-gray-100 dark:border-gray-700">
                        {{ $payments->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
