<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Catat Retur Produk') }}"
                       description="{{ __('Catat pengembalian barang titipan yang tidak terjual, rusak, atau ditarik dari lapak.') }}"
                       :back="route('returns.index')" />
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

    <div class="space-y-6"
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
                         stock: item.available_stock,
                         limited: false,
                         reason: 'Produk tidak terjual'
                     };
                 });

                 @if(old('items'))
                     const oldItems = {{ json_encode(old('items')) }};
                     Object.values(oldItems).forEach(oldItem => {
                         if (this.entries[oldItem.consignment_detail_id]) {
                             this.setQuantity(oldItem.consignment_detail_id, oldItem.quantity);
                             this.entries[oldItem.consignment_detail_id].reason = oldItem.reason || 'Produk tidak terjual';
                         }
                     });
                 @endif
             },
             setQuantity(id, value, input = null) {
                 const entry = this.entries[id];
                 const requested = Number(value) || 0;
                 entry.limited = requested > entry.stock;
                 entry.quantity = Math.min(entry.stock, Math.max(0, Math.trunc(requested)));
                 if (input && value !== '') input.value = entry.quantity;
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

        @if($errors->any())
            <x-alert type="error" title="{{ __('Mohon periksa kesalahan pengisian berikut:') }}">
                <ul class="mt-1 list-disc space-y-0.5 pl-5">
                    @foreach($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        @if($noAssignment)
            <div class="card">
                <x-empty-state icon="warning"
                               title="{{ __('Tidak Ada Jadwal Penugasan Lapak') }}"
                               description="{{ __('Anda tidak memiliki penugasan aktif di lapak mana pun pada tanggal :date.', ['date' => \Carbon\Carbon::parse($returnDate)->translatedFormat('d F Y')]) }}" />
            </div>
        @else
            {{-- Lapak & tanggal --}}
            <x-card title="{{ __('Lapak & Tanggal') }}">
                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                    <div>
                        <label for="lapak_select" class="form-label">{{ __('Lapak Asal Barang') }} <span class="text-rose-600">*</span></label>
                        <select id="lapak_select" x-model="selectedLapakId" @change="changeLapakOrDate()" class="form-select">
                            @foreach($authorizedLapaks as $lapak)
                                <option value="{{ $lapak->id }}" {{ $selectedLapak?->id == $lapak->id ? 'selected' : '' }}>
                                    {{ $lapak->lapak_name }} ({{ $lapak->address ?? 'Pusat' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="return_date_input" class="form-label">{{ __('Tanggal Retur') }} <span class="text-rose-600">*</span></label>
                        <input id="return_date_input" type="date" x-model="returnDate" @change="changeLapakOrDate()" class="form-input" />
                    </div>
                </div>
            </x-card>

            {{-- Barang retur --}}
            @if($availableConsignments->isEmpty())
                <div class="card">
                    <x-empty-state icon="cube"
                                   title="{{ __('Tidak Ada Stok yang Bisa Diretur') }}"
                                   description="{{ __('Seluruh stok titipan di lapak ini telah terjual atau belum ada barang masuk.') }}" />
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

                    <section class="card">
                        <header class="card-header">
                            <div class="min-w-0">
                                <h2 class="card-title">{{ __('Barang Tersedia di Lapak') }}</h2>
                                <p class="card-desc">{{ __('Isi jumlah yang dikembalikan beserta alasannya.') }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-xs text-gray-500">{{ __('Total diretur') }}</p>
                                <p class="money text-lg font-semibold text-gray-900" x-text="totalQuantity + ' pcs'">0 pcs</p>
                            </div>
                        </header>

                        <div class="table-wrap">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>{{ __('Produk') }}</th>
                                        <th>{{ __('Mitra') }}</th>
                                        <th class="text-right">{{ __('Sisa Stok') }}</th>
                                        <th class="w-32">{{ __('Jumlah Retur') }}</th>
                                        <th class="w-72">{{ __('Alasan') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($availableConsignments as $index => $detail)
                                        @php
                                            $prod = $detail->product;
                                        @endphp
                                        <tr>
                                            <td>
                                                <div class="font-medium text-gray-900">
                                                    {{ $prod?->product_name ?? '-' }}
                                                </div>
                                                <div class="text-xs text-gray-500">
                                                    {{ $prod?->product_code ?? '-' }} &middot; No: {{ $detail->consignment?->consignment_number ?? '-' }}
                                                </div>
                                            </td>
                                            <td>
                                                {{ $prod?->member?->name ?? '-' }}
                                            </td>
                                            <td class="money text-right">
                                                {{ $detail->available_stock }} pcs
                                            </td>
                                            <td>
                                                <input type="hidden"
                                                       data-item-id="{{ $detail->id }}"
                                                       name="items[{{ $index }}][consignment_detail_id]"
                                                       value="{{ $detail->id }}" />
                                                <input type="number"
                                                       data-item-id="{{ $detail->id }}"
                                                       name="items[{{ $index }}][quantity]"
                                                       :value="entries[{{ $detail->id }}].quantity"
                                                       @input="setQuantity({{ $detail->id }}, $el.value, $el)"
                                                       step="1"
                                                       min="0"
                                                       max="{{ $detail->available_stock }}"
                                                       class="form-input w-24 text-right tabular-nums"
                                                       placeholder="0" />
                                                <span x-cloak x-show="entries[{{ $detail->id }}].limited" role="status"
                                                      class="block text-xs text-amber-800">
                                                    Maksimal {{ $detail->available_stock }} pcs
                                                </span>
                                            </td>
                                            <td>
                                                <input type="text"
                                                       data-item-id="{{ $detail->id }}"
                                                       name="items[{{ $index }}][reason]"
                                                       x-model="entries[{{ $detail->id }}].reason"
                                                       class="form-input"
                                                       placeholder="Contoh: Tidak laku / rusak kemasan" />
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div class="card-body border-t border-gray-100">
                            <label for="notes" class="form-label">{{ __('Catatan Tambahan') }} <span class="font-normal text-gray-400">({{ __('opsional') }})</span></label>
                            <textarea id="notes" name="notes" rows="2" class="form-textarea" placeholder="Keterangan kondisi fisik barang, catatan pengiriman kurir...">{{ old('notes') }}</textarea>
                            <p class="form-hint">{{ __('Setelah disimpan, retur langsung berstatus Selesai, mengurangi stok lapak, dan tidak dapat dibatalkan.') }}</p>
                        </div>

                        <footer class="card-footer">
                            <a href="{{ route('returns.index') }}" class="btn-secondary">
                                {{ __('Batal') }}
                            </a>
                            <button type="submit"
                                    :disabled="totalQuantity <= 0"
                                    :class="{ 'opacity-50 cursor-not-allowed': totalQuantity <= 0 }"
                                    onclick="return confirm('Simpan retur sebagai Selesai? Pastikan jumlah dan alasan retur sudah benar.')"
                                    class="btn-primary">
                                <x-icon name="return" />
                                <span>{{ __('Simpan Retur') }}</span>
                            </button>
                        </footer>
                    </section>
                </form>
            @endif
        @endif
    </div>
</x-app-layout>
