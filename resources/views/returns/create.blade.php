<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Pengajuan Retur Produk dari Lapak ke Base') }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Ajukan pengembalian sisa stok produk titipan yang tidak terjual atau rusak ke Gudang Base.') }}
                </p>
            </div>
            <a href="{{ route('returns.index') }}" class="text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 underline">
                &larr; {{ __('Kembali ke Riwayat Retur') }}
            </a>
        </div>
    </x-slot>

    @php
        $consignmentsJson = $availableConsignments->map(function ($detail) {
            return [
                'id' => $detail->id,
                'product_id' => $detail->product_id,
                'product_code' => $detail->product?->product_code ?? '-',
                'product_name' => $detail->product?->product_name ?? '-',
                'member_name' => $detail->product?->member?->name ?? '-',
                'available_stock' => $detail->available_stock,
            ];
        })->values();
    @endphp

    <div class="py-8"
         x-data="{
             selectedLapakId: '{{ $selectedLapak?->id ?? '' }}',
             returnDate: '{{ $returnDate }}',
             consignments: {{ json_encode($consignmentsJson) }},
             entries: {},
             init() {
                 this.consignments.forEach(item => {
                     this.entries[item.id] = {
                         consignment_detail_id: item.id,
                         quantity: 0,
                         reason: 'Produk tidak terjual'
                     };
                 });

                 @if(old('items'))
                     const oldItems = {{ json_encode(old('items')) }};
                     Object.values(oldItems).forEach(oldItem => {
                         if (this.entries[oldItem.consignment_detail_id]) {
                             this.entries[oldItem.consignment_detail_id].quantity = parseInt(oldItem.quantity) || 0;
                             this.entries[oldItem.consignment_detail_id].reason = oldItem.reason || 'Produk tidak terjual';
                         }
                     });
                 @endif
             },
             get activeItems() {
                 return Object.values(this.entries).filter(e => (parseInt(e.quantity) || 0) > 0);
             },
             get totalQuantity() {
                 return Object.values(this.entries).reduce((sum, e) => {
                     return sum + (parseInt(e.quantity) || 0);
                 }, 0);
             },
             changeLapakOrDate() {
                 window.location.href = '{{ route('returns.create') }}?lapak_id=' + this.selectedLapakId + '&return_date=' + this.returnDate;
             }
         }">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <!-- Flash Error -->
            @if(session('error'))
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm">
                    ⚠️ {{ session('error') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-900/30 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm">
                    <p class="font-bold mb-1">{{ __('Terjadi kesalahan pengisian:') }}</p>
                    <ul class="list-disc list-inside space-y-1">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($noAssignment)
                <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl p-6 text-center">
                    <span class="text-4xl">⚠️</span>
                    <h3 class="text-lg font-bold text-amber-900 dark:text-amber-200 mt-2">
                        {{ __('Tidak Ada Penugasan Lapak Aktif') }}
                    </h3>
                    <p class="text-sm text-amber-700 dark:text-amber-300 mt-1">
                        {{ __('Anda tidak memiliki jadwal penugasan kasir yang aktif pada tanggal :date.', ['date' => \Carbon\Carbon::parse($returnDate)->translatedFormat('d F Y')]) }}
                    </p>
                </div>
            @else
                <!-- Parameter Transaksi -->
                <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-6">
                    <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-4 flex items-center gap-2">
                        <span>🏬</span> {{ __('Pilih Lapak Cabang & Tanggal Pengajuan') }}
                    </h3>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">
                                {{ __('Lapak Cabang Asal Barang') }}
                            </label>
                            <select x-model="selectedLapakId" @change="changeLapakOrDate()" class="w-full text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-red-500 focus:border-red-500">
                                @foreach($authorizedLapaks as $lapak)
                                    <option value="{{ $lapak->id }}" {{ $selectedLapak?->id == $lapak->id ? 'selected' : '' }}>
                                        {{ $lapak->lapak_name }} ({{ $lapak->address ?? 'Pusat' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">
                                {{ __('Tanggal Pengajuan Retur') }}
                            </label>
                            <input type="date" x-model="returnDate" @change="changeLapakOrDate()" class="w-full text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-red-500 focus:border-red-500" />
                        </div>
                    </div>
                </div>

                <!-- Formulir Pengajuan Barang Retur -->
                @if($availableConsignments->isEmpty())
                    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 p-8 text-center">
                        <span class="text-4xl">📦</span>
                        <h4 class="text-base font-semibold text-gray-800 dark:text-gray-200 mt-2">
                            {{ __('Tidak Ada Stok Barang yang Dapat Diretur') }}
                        </h4>
                        <p class="text-xs text-gray-400 mt-1">
                            {{ __('Seluruh produk konsinyasi di lapak ini memiliki sisa stok 0 atau belum ada alokasi konsinyasi.') }}
                        </p>
                    </div>
                @else
                    <form method="POST"
                          action="{{ route('returns.store') }}"
                          @submit="Object.keys(entries).forEach(id => {
                              if (!entries[id].quantity || entries[id].quantity <= 0) {
                                  $el.querySelectorAll('[data-item-id=\'' + id + '\']').forEach(inp => inp.disabled = true);
                              }
                          })"
                          class="space-y-6">
                        @csrf
                        <input type="hidden" name="lapak_id" value="{{ $selectedLapak?->id }}" />
                        <input type="hidden" name="return_date" value="{{ $returnDate }}" />

                        <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700 overflow-hidden">
                            <div class="p-6 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between">
                                <div>
                                    <h3 class="text-base font-bold text-gray-900 dark:text-gray-100">
                                        {{ __('Daftar Barang Konsinyasi Tersedia di Lapak') }}
                                    </h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                                        {{ __('Isi kuantitas retur dan alasan untuk produk yang ingin dikembalikan ke Base.') }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <span class="text-xs text-gray-400 block">{{ __('Total Diretur') }}</span>
                                    <span class="text-lg font-bold text-red-600 dark:text-red-400" x-text="totalQuantity + ' unit'">0 unit</span>
                                </div>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-sm text-left">
                                    <thead class="text-xs text-gray-500 uppercase bg-gray-50 dark:bg-gray-700/50 border-b border-gray-100 dark:border-gray-700">
                                        <tr>
                                            <th class="px-6 py-3.5">{{ __('Produk / Kode') }}</th>
                                            <th class="px-6 py-3.5">{{ __('Pemilik Titipan (Member)') }}</th>
                                            <th class="px-6 py-3.5 text-center">{{ __('Stok Tersedia') }}</th>
                                            <th class="px-6 py-3.5 text-center w-40">{{ __('Kuantitas Retur') }}</th>
                                            <th class="px-6 py-3.5 w-64">{{ __('Alasan Pengembalian') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                        @foreach($availableConsignments as $index => $detail)
                                            @php
                                                $prod = $detail->product;
                                            @endphp
                                            <tr class="hover:bg-gray-50/50 dark:hover:bg-gray-700/30 transition">
                                                <td class="px-6 py-4">
                                                    <div class="font-semibold text-gray-900 dark:text-gray-100">
                                                        {{ $prod?->product_name ?? '-' }}
                                                    </div>
                                                    <div class="text-xs font-mono text-gray-400 mt-0.5">
                                                        {{ $prod?->product_code ?? '-' }} | No. Konsinyasi: {{ $detail->consignment?->consignment_number ?? '-' }}
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 text-gray-600 dark:text-gray-300">
                                                    {{ $prod?->member?->name ?? '-' }}
                                                </td>
                                                <td class="px-6 py-4 text-center">
                                                    <span class="px-2.5 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300">
                                                        {{ $detail->available_stock }} unit
                                                    </span>
                                                </td>
                                                <td class="px-6 py-4 text-center">
                                                    <!-- Hidden input untuk ID detail konsinyasi -->
                                                    <input type="hidden"
                                                           data-item-id="{{ $detail->id }}"
                                                           name="items[{{ $index }}][consignment_detail_id]"
                                                           value="{{ $detail->id }}" />
                                                    <input type="number"
                                                           data-item-id="{{ $detail->id }}"
                                                           name="items[{{ $index }}][quantity]"
                                                           x-model.number="entries[{{ $detail->id }}].quantity"
                                                           min="0"
                                                           max="{{ $detail->available_stock }}"
                                                           class="w-24 text-center text-sm font-semibold rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-red-500 focus:border-red-500"
                                                           placeholder="0" />
                                                </td>
                                                <td class="px-6 py-4">
                                                    <input type="text"
                                                           data-item-id="{{ $detail->id }}"
                                                           name="items[{{ $index }}][reason]"
                                                           x-model="entries[{{ $detail->id }}].reason"
                                                           class="w-full text-xs rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-red-500 focus:border-red-500"
                                                           placeholder="Contoh: Tidak laku / rusak" />
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            <!-- Catatan Retur & Ringkasan -->
                            <div class="p-6 bg-gray-50/50 dark:bg-gray-700/30 border-t border-gray-100 dark:border-gray-700 space-y-4">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-500 uppercase tracking-wider mb-1">
                                        {{ __('Catatan Tambahan Pengajuan Retur (Opsional)') }}
                                    </label>
                                    <textarea name="notes" rows="2" class="w-full text-sm rounded-lg border-gray-200 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-100 focus:ring-red-500 focus:border-red-500" placeholder="Keterangan kondisi fisik kemasan, alasan pengembalian massal, dsb...">{{ old('notes') }}</textarea>
                                </div>

                                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-2">
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        ℹ️ {{ __('Produk yang diajukan retur dengan kuantitas > 0 akan mengurangi stok tersedia di lapak secara otomatis.') }}
                                    </div>

                                    <div class="flex items-center gap-3">
                                        <a href="{{ route('returns.index') }}" class="px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg text-xs font-semibold text-gray-700 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition">
                                            {{ __('Batal') }}
                                        </a>

                                        <button type="submit"
                                                :disabled="totalQuantity <= 0"
                                                :class="{ 'opacity-50 cursor-not-allowed': totalQuantity <= 0 }"
                                                onclick="return confirm('Apakah Anda yakin data pengajuan retur barang ini sudah benar?')"
                                                class="px-5 py-2.5 bg-red-600 hover:bg-red-700 text-white text-xs font-semibold rounded-lg shadow-sm transition flex items-center gap-2">
                                            <span>📤</span>
                                            <span>{{ __('Kirim Pengajuan Retur ke Base') }}</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
