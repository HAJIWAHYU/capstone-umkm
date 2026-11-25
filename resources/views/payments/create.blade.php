<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Bayar Uang Hasil Penjualan ke Mitra') }}"
                       description="{{ __('Pilih mitra, centang rekap yang akan dicairkan, lalu simpan pembayaran.') }}"
                       :back="route('settlements.index')" />
    </x-slot>

    @if($errors->any())
        <x-alert type="error" :title="__('Mohon periksa data yang Anda masukkan:')">
            <ul class="mt-1 list-inside list-disc space-y-0.5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    {{-- Pilih mitra --}}
    <div class="card">
        <form method="GET" action="{{ route('payments.create') }}" id="memberSelectForm" class="card-body">
            <div class="max-w-xl">
                <label for="member_id_select" class="form-label">
                    {{ __('Mitra UMKM penerima pembayaran') }} <span class="text-rose-600">*</span>
                </label>
                <div class="flex flex-col gap-2 sm:flex-row">
                    <select id="member_id_select" name="member_id" onchange="document.getElementById('memberSelectForm').submit()" class="form-select">
                        @if($eligibleMembers->isEmpty())
                            <option value="">{{ __('Tidak ada mitra yang memiliki tagihan belum dibayar') }}</option>
                        @else
                            @foreach($eligibleMembers as $mbr)
                                <option value="{{ $mbr->id }}" @selected($selectedMember?->id === $mbr->id)>
                                    {{ $mbr->name }} ({{ $mbr->member_code }})
                                </option>
                            @endforeach
                        @endif
                    </select>
                    <noscript>
                        <button type="submit" class="btn-primary">
                            {{ __('Pilih') }}
                        </button>
                    </noscript>
                </div>
                <p class="form-hint">
                    {{ __('Satu atau beberapa rekap penjualan dapat dibayar sekaligus untuk mitra yang dipilih.') }}
                </p>
            </div>
        </form>
    </div>

    @if($selectedMember && $unpaidEarnings->isNotEmpty())
        @php
            $earningsData = $unpaidEarnings->mapWithKeys(function ($e) {
                return [$e->id => (float) $e->net_earning];
            });
            $initialSelected = !empty($preselectedEarningIds)
                ? array_values(array_intersect($preselectedEarningIds, $unpaidEarnings->pluck('id')->all()))
                : $unpaidEarnings->pluck('id')->all();
        @endphp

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
                return 'Rp ' + new Intl.NumberFormat('id-ID').format(Math.round(number));
            }
        }">

            <form method="POST" action="{{ route('payments.store') }}" id="batchPaymentForm" class="space-y-6" onsubmit="return confirm('Apakah Anda yakin ingin membayar total ' + document.getElementById('liveTotalDisplay').innerText + ' kepada mitra {{ $selectedMember->name }}?');">
                @csrf
                <input type="hidden" name="member_id" value="{{ $selectedMember->id }}">

                {{-- Daftar tagihan --}}
                <section class="card">
                    <header class="card-header">
                        <div class="min-w-0">
                            <h2 class="card-title">
                                {{ __('Rekap Penjualan Milik :member', ['member' => $selectedMember->name]) }}
                            </h2>
                            <p class="card-desc">{{ __('Centang tanggal rekap yang ingin dibayar sekarang.') }}</p>
                        </div>
                        <button type="button" @click="toggleAll()" class="btn-secondary btn-sm">
                            <span x-text="allSelected ? 'Hapus Semua Centang' : 'Pilih Semua Tanggal'"></span>
                        </button>
                    </header>

                    <div class="table-wrap">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th class="w-12">
                                        <input type="checkbox" :checked="allSelected" @click="toggleAll()" class="form-checkbox cursor-pointer" aria-label="{{ __('Pilih semua') }}">
                                    </th>
                                    <th>{{ __('Tanggal Penjualan') }}</th>
                                    <th>{{ __('Lapak') }}</th>
                                    <th class="text-right">{{ __('Barang Terjual') }}</th>
                                    <th class="text-right">{{ __('Pendapatan Kotor') }}</th>
                                    <th class="text-right">{{ __('Ongkos Kirim') }}</th>
                                    <th class="text-right">{{ __('Uang Bersih Diterima') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($unpaidEarnings as $earning)
                                    <tr :class="selected.includes({{ $earning->id }}) ? 'bg-brand-50/50' : ''">
                                        <td>
                                            <input type="checkbox" name="earning_ids[]" value="{{ $earning->id }}" :value="{{ $earning->id }}" x-model.number="selected" class="form-checkbox cursor-pointer">
                                        </td>
                                        <td class="whitespace-nowrap tabular-nums text-gray-900">
                                            {{ $earning->dailySale?->sale_date?->format('d/m/Y') }}
                                        </td>
                                        <td class="whitespace-nowrap">
                                            {{ $earning->dailySale?->lapak?->lapak_name }}
                                        </td>
                                        <td class="whitespace-nowrap text-right tabular-nums">
                                            {{ number_format($earning->total_qty, 0, ',', '.') }} <span class="text-xs text-gray-500">pcs</span>
                                        </td>
                                        <td class="money text-right">
                                            Rp {{ number_format((float) $earning->gross_earning, 0, ',', '.') }}
                                        </td>
                                        <td class="money text-right">
                                            @if((float) $earning->shipping_fee > 0)
                                                <span class="text-rose-600">- Rp {{ number_format((float) $earning->shipping_fee, 0, ',', '.') }}</span>
                                            @else
                                                <span class="text-gray-400">Rp 0</span>
                                            @endif
                                        </td>
                                        <td class="money text-right font-medium text-gray-900">
                                            Rp {{ number_format((float) $earning->net_earning, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    {{-- Data pembayaran --}}
                    <section class="card lg:col-span-2">
                        <header class="card-header">
                            <h2 class="card-title">{{ __('Data Pembayaran') }}</h2>
                        </header>
                        <div class="card-body space-y-5">
                            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                                <div>
                                    <x-input-label for="payment_date" :value="__('Tanggal Pembayaran *')" />
                                    <x-text-input type="date" id="payment_date" name="payment_date" value="{{ old('payment_date', $paymentDate) }}" required />
                                    <p class="form-hint">{{ __('Tanggal uang diserahkan atau ditransfer ke mitra.') }}</p>
                                    <x-input-error :messages="$errors->get('payment_date')" />
                                </div>

                                <div>
                                    <x-input-label for="payment_method" :value="__('Cara Pembayaran *')" />
                                    <select id="payment_method" name="payment_method" required class="form-select">
                                        <option value="TRANSFER" @selected(old('payment_method') === 'TRANSFER')>{{ __('Transfer Bank / Rekening') }}</option>
                                        <option value="TUNAI" @selected(old('payment_method') === 'TUNAI')>{{ __('Uang Tunai (Cash di Kasir Base)') }}</option>
                                    </select>
                                    <p class="form-hint">{{ __('Transfer atau diserahkan langsung.') }}</p>
                                    <x-input-error :messages="$errors->get('payment_method')" />
                                </div>
                            </div>

                            <div>
                                <x-input-label for="notes" :value="__('Catatan (opsional)')" />
                                <textarea id="notes" name="notes" rows="2" placeholder="{{ __('Misal: Nomor bukti transfer BCA / Diterima langsung oleh Ibu Siti...') }}" class="form-textarea">{{ old('notes') }}</textarea>
                                <x-input-error :messages="$errors->get('notes')" />
                            </div>

                            <x-alert type="info" :message="__('Total pembayaran dihitung otomatis oleh sistem berdasarkan rekap penjualan yang sah dan tidak dapat diubah manual.')" />
                        </div>
                    </section>

                    {{-- Ringkasan --}}
                    <section class="card flex flex-col">
                        <header class="card-header">
                            <h2 class="card-title">{{ __('Ringkasan Pembayaran') }}</h2>
                        </header>
                        <div class="card-body flex-1 space-y-4 text-sm">
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-gray-500">{{ __('Mitra penerima') }}</span>
                                <span class="text-right font-medium text-gray-900">{{ $selectedMember->name }}</span>
                            </div>
                            <div class="flex items-center justify-between gap-3">
                                <span class="text-gray-500">{{ __('Rekap dipilih') }}</span>
                                <span class="font-medium text-gray-900 tabular-nums">
                                    <span x-text="selected.length"></span> {{ __('tanggal rekap') }}
                                </span>
                            </div>
                            <div class="border-t border-gray-100 pt-4">
                                <div class="text-sm text-gray-500">{{ __('Total dibayarkan') }}</div>
                                <div id="liveTotalDisplay" class="money mt-1 text-2xl font-semibold tracking-tight text-gray-900" x-text="formatRupiah(totalAmount)">
                                    Rp 0
                                </div>
                            </div>
                        </div>
                        <div class="card-footer flex-col !items-stretch">
                            <button type="submit" :disabled="selected.length === 0" :class="selected.length === 0 ? 'cursor-not-allowed' : ''" class="btn-primary w-full">
                                <x-icon name="check" /> {{ __('Simpan & Bayar Sekarang') }}
                            </button>
                            <p class="text-center text-xs text-gray-500">
                                {{ __('Status tagihan yang dicentang akan otomatis berubah menjadi LUNAS.') }}
                            </p>
                        </div>
                    </section>
                </div>
            </form>
        </div>
    @elseif($selectedMember)
        <div class="card">
            <x-empty-state icon="check-circle"
                           :title="__('Tidak ada tagihan tertunggak untuk :member', ['member' => $selectedMember->name])"
                           description="{{ __('Semua hasil penjualan mitra ini sudah lunas dibayarkan. Silakan pilih mitra lain.') }}" />
        </div>
    @endif
</x-app-layout>
