<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                        {{ __('Formulir Pembayaran Bagi Hasil (Batch Settlement)') }}
                    </h2>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-100 dark:bg-indigo-900/50 text-indigo-800 dark:text-indigo-300">
                        {{ __('Pelunasan Penuh') }}
                    </span>
                </div>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Pilih mitra member dan tentukan satu atau beberapa tagihan pendapatan untuk dilunasi secara penuh dalam satu transaksi atomik.') }}
                </p>
            </div>
            <div class="flex items-center gap-2">
                <a href="{{ route('settlements.index') }}" class="inline-flex items-center gap-1.5 px-3 py-2 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-200 text-xs font-semibold rounded-lg transition">
                    &larr; {{ __('Kembali ke Daftar Tagihan') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Flash & Error Notifications -->
            @if(session('success'))
                <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm">
                    ✅ {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm space-y-1">
                    <div class="font-bold flex items-center gap-1.5">
                        <span>⚠️</span> {{ __('Gagal memproses pembayaran:') }}
                    </div>
                    <ul class="list-disc list-inside text-xs mt-1 space-y-0.5">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Step 1: Member Selector Card -->
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                <form method="GET" action="{{ route('payments.create') }}" id="memberSelectForm" class="space-y-4">
                    <div class="max-w-xl">
                        <label for="member_id_select" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1">
                            {{ __('Pilih Mitra Member Penerima Pembayaran *') }}
                        </label>
                        <div class="flex gap-2">
                            <select id="member_id_select" name="member_id" onchange="document.getElementById('memberSelectForm').submit()" class="w-full text-sm rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                                @if($eligibleMembers->isEmpty())
                                    <option value="">{{ __('Tidak ada member dengan tagihan belum dibayar') }}</option>
                                @else
                                    @foreach($eligibleMembers as $mbr)
                                        <option value="{{ $mbr->id }}" @selected($selectedMember?->id === $mbr->id)>
                                            {{ $mbr->name }} ({{ $mbr->member_code }})
                                        </option>
                                    @endforeach
                                @endif
                            </select>
                            <noscript>
                                <button type="submit" class="px-3 py-2 bg-indigo-600 text-white text-xs font-semibold rounded-lg">
                                    {{ __('Muat') }}
                                </button>
                            </noscript>
                        </div>
                        <p class="text-[11px] text-gray-400 mt-1">
                            {{ __('Sistem hanya mengizinkan pelunasan tagihan dari mitra member yang sama dalam satu transaksi.') }}
                        </p>
                    </div>
                </form>
            </div>

            @if($selectedMember && $unpaidEarnings->isNotEmpty())
                @php
                    // Siapkan dataset JSON untuk reaktivitas Alpine.js
                    $earningsData = $unpaidEarnings->mapWithKeys(function ($e) {
                        return [$e->id => (float) $e->net_earning];
                    });
                    $initialSelected = !empty($preselectedEarningIds)
                        ? array_values(array_intersect($preselectedEarningIds, $unpaidEarnings->pluck('id')->all()))
                        : $unpaidEarnings->pluck('id')->all();
                @endphp

                <!-- Step 2: Payment Form with Alpine.js Reactive Calculation -->
                <div x-data="{
                    earnings: {{ Js::from($earningsData) }},
                    selected: {{ Js::from($initialSelected) }},
                    get totalAmount() {
                        return this.selected.reduce((sum, id) => sum + (this.earnings[id] || 0), 0);
                    },
                    get allSelected() {
                        const allIds = Object.keys(this.earnings).map(Number);
                        return allIds.length > 0 && allIds.every(id => this.selected.includes(id));
                    },
                    toggleAll() {
                        const allIds = Object.keys(this.earnings).map(Number);
                        if (this.allSelected) {
                            this.selected = [];
                        } else {
                            this.selected = [...allIds];
                        }
                    },
                    formatRupiah(number) {
                        return 'Rp' + new Intl.NumberFormat('id-ID').format(Math.round(number));
                    }
                }" class="space-y-6">

                    <form method="POST" action="{{ route('payments.store') }}" id="batchPaymentForm" onsubmit="return confirm('Apakah Anda yakin ingin memproses pelunasan penuh sebesar ' + document.getElementById('liveTotalDisplay').innerText + ' untuk mitra {{ $selectedMember->name }}?');">
                        @csrf
                        <input type="hidden" name="member_id" value="{{ $selectedMember->id }}">

                        <!-- Earnings Selection Table Card -->
                        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden mb-6">
                            <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                <div>
                                    <h3 class="font-bold text-base text-gray-900 dark:text-gray-100">
                                        {{ __('Pilih Tagihan Pendapatan Milik :member', ['member' => $selectedMember->name]) }}
                                    </h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                        {{ __('Centang tagihan yang akan dicairkan. Seluruh tagihan yang dicentang akan dilunasi penuh.') }}
                                    </p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <button type="button" @click="toggleAll()" class="px-3 py-1.5 bg-gray-100 hover:bg-gray-200 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-700 dark:text-gray-300 text-xs font-semibold rounded-lg transition">
                                        <span x-text="allSelected ? 'Batalkan Semua Pilihan' : 'Pilih Semua Tagihan'"></span>
                                    </button>
                                </div>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm text-gray-600 dark:text-gray-300">
                                    <thead class="bg-gray-50 dark:bg-gray-700/50 text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400 font-semibold border-b border-gray-100 dark:border-gray-700">
                                        <tr>
                                            <th class="px-5 py-3.5 text-center w-12">
                                                <input type="checkbox" :checked="allSelected" @click="toggleAll()" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                            </th>
                                            <th class="px-5 py-3.5">{{ __('Tanggal Rekap') }}</th>
                                            <th class="px-5 py-3.5">{{ __('Lapak Terkait') }}</th>
                                            <th class="px-5 py-3.5 text-center">{{ __('Qty Terjual') }}</th>
                                            <th class="px-5 py-3.5 text-right">{{ __('Pendapatan Kotor') }}</th>
                                            <th class="px-5 py-3.5 text-right">{{ __('Potongan Ongkir') }}</th>
                                            <th class="px-5 py-3.5 text-right">{{ __('Nominal Bersih') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                        @foreach($unpaidEarnings as $earning)
                                            <tr :class="selected.includes({{ $earning->id }}) ? 'bg-indigo-50/40 dark:bg-indigo-900/10' : ''" class="hover:bg-gray-50/75 dark:hover:bg-gray-700/30 transition">
                                                <td class="px-5 py-4 text-center whitespace-nowrap">
                                                    <input type="checkbox" name="earning_ids[]" value="{{ $earning->id }}" :value="{{ $earning->id }}" x-model.number="selected" class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500">
                                                </td>
                                                <td class="px-5 py-4 whitespace-nowrap font-mono text-xs text-gray-800 dark:text-gray-200">
                                                    {{ $earning->dailySale?->sale_date?->format('d/m/Y') }}
                                                </td>
                                                <td class="px-5 py-4 whitespace-nowrap text-xs font-medium text-gray-700 dark:text-gray-300">
                                                    {{ $earning->dailySale?->lapak?->lapak_name }}
                                                </td>
                                                <td class="px-5 py-4 whitespace-nowrap text-center font-mono text-xs text-gray-900 dark:text-gray-100">
                                                    {{ number_format($earning->total_qty, 0, ',', '.') }}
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
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Step 3: Payment Summary & Transaction Parameters Card -->
                        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                            <!-- Left: Form Input Attributes -->
                            <div class="lg:col-span-2 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 space-y-4">
                                <h4 class="font-bold text-sm text-gray-900 dark:text-gray-100 uppercase tracking-wider mb-2">
                                    {{ __('Informasi & Parameter Pembayaran') }}
                                </h4>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label for="payment_date" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1">
                                            {{ __('Tanggal Pembayaran Aktual *') }}
                                        </label>
                                        <input type="date" id="payment_date" name="payment_date" value="{{ old('payment_date', $paymentDate) }}" required class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                                        <p class="text-[11px] text-gray-400 mt-1">{{ __('Tanggal dana diserahkan atau ditransfer.') }}</p>
                                    </div>

                                    <div>
                                        <label for="payment_method" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1">
                                            {{ __('Metode Pembayaran *') }}
                                        </label>
                                        <select id="payment_method" name="payment_method" required class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">
                                            <option value="TRANSFER" @selected(old('payment_method') === 'TRANSFER')>{{ __('Transfer Bank / Rekening') }}</option>
                                            <option value="TUNAI" @selected(old('payment_method') === 'TUNAI')>{{ __('Tunai / Cash Kasir Base') }}</option>
                                        </select>
                                        <p class="text-[11px] text-gray-400 mt-1">{{ __('Cara pencairan dana ke mitra member.') }}</p>
                                    </div>
                                </div>

                                <div>
                                    <label for="notes" class="block text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider mb-1">
                                        {{ __('Catatan Pembayaran (Opsional)') }}
                                    </label>
                                    <textarea id="notes" name="notes" rows="2" placeholder="{{ __('Nomor referensi mutasi / catatan serah terima...') }}" class="w-full text-xs rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-200 focus:border-indigo-500 focus:ring-indigo-500">{{ old('notes') }}</textarea>
                                </div>

                                <div class="p-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg text-xs text-amber-800 dark:text-amber-300 space-y-1">
                                    <div class="font-semibold flex items-center gap-1.5">
                                        <span>🔒</span> {{ __('Integritas Finansial Server-Side:') }}
                                    </div>
                                    <p class="text-[11px] text-amber-700 dark:text-amber-400">
                                        {{ __('Total pembayaran dihitung secara independen dan diverifikasi oleh server berdasarkan snapshot data earning yang sah. Manipulasi nominal di sisi klien tidak akan mempengaruhi total transaksi yang dicatat.') }}
                                    </p>
                                </div>
                            </div>

                            <!-- Right: Total Summary & Submit Action -->
                            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex flex-col justify-between space-y-4">
                                <div>
                                    <h4 class="font-bold text-sm text-gray-900 dark:text-gray-100 uppercase tracking-wider mb-3">
                                        {{ __('Ringkasan Pelunasan') }}
                                    </h4>

                                    <div class="space-y-3 divide-y divide-gray-100 dark:divide-gray-700 text-xs">
                                        <div class="flex justify-between items-center pt-2">
                                            <span class="text-gray-500 dark:text-gray-400">{{ __('Penerima:') }}</span>
                                            <span class="font-bold text-gray-900 dark:text-gray-100">{{ $selectedMember->name }}</span>
                                        </div>
                                        <div class="flex justify-between items-center pt-2">
                                            <span class="text-gray-500 dark:text-gray-400">{{ __('Jumlah Tagihan:') }}</span>
                                            <span class="font-mono font-bold text-gray-900 dark:text-gray-100">
                                                <span x-text="selected.length"></span> {{ __('tagihan') }}
                                            </span>
                                        </div>
                                        <div class="flex justify-between items-center pt-3">
                                            <span class="text-gray-700 dark:text-gray-300 font-semibold">{{ __('Total Dibayar:') }}</span>
                                            <span id="liveTotalDisplay" class="font-mono text-xl font-extrabold text-emerald-600 dark:text-emerald-400" x-text="formatRupiah(totalAmount)"></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="space-y-2 pt-4 border-t border-gray-100 dark:border-gray-700">
                                    <button type="submit" :disabled="selected.length === 0" :class="selected.length === 0 ? 'opacity-50 cursor-not-allowed bg-gray-400' : 'bg-emerald-600 hover:bg-emerald-700 text-white'" class="w-full py-3 px-4 font-bold text-xs uppercase tracking-wider rounded-lg shadow-sm transition flex items-center justify-center gap-2">
                                        <span>💳</span> {{ __('Proses Pembayaran Penuh') }}
                                    </button>
                                    <p class="text-[10px] text-center text-gray-400">
                                        {{ __('Status tagihan otomatis berubah menjadi SUDAH DIBAYAR.') }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            @elseif($selectedMember)
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-12 text-center text-gray-400">
                    <div class="text-4xl mb-3">✅</div>
                    <h3 class="font-bold text-base text-gray-800 dark:text-gray-200">
                        {{ __('Tidak ada tagihan tertunggak untuk :member', ['member' => $selectedMember->name]) }}
                    </h3>
                    <p class="text-xs text-gray-400 mt-1 max-w-md mx-auto">
                        {{ __('Semua hak bagi hasil mitra member ini telah lunas dibayarkan. Silakan pilih member lain yang memiliki tagihan siap bayar.') }}
                    </p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
