<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="__('Rincian Pembayaran: :number', ['number' => $payment->payment_number])"
                       :back="route('payments.index')">
            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-gray-500">
                <span class="badge-success">
                    <x-icon name="check" class="h-3 w-3" /> {{ __('LUNAS') }}
                </span>
                <span>
                    {{ __('Penerima:') }} <span class="font-medium text-gray-900">{{ $payment->member?->name }}</span> ({{ $payment->member?->member_code }})
                </span>
                <span>
                    {{ __('Tanggal Bayar:') }} <span class="font-medium text-gray-900">{{ $payment->payment_date?->format('d/m/Y') }}</span>
                </span>
            </div>

            <x-slot name="actions">
                <a href="{{ route('payments.print', $payment) }}" target="_blank" class="btn-primary">
                    <x-icon name="printer" /> {{ __('Cetak Kuitansi Resmi') }}
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card icon="banknotes" tone="brand"
                     :label="__('Total Uang Dicairkan')"
                     value="Rp {{ number_format((float) $payment->total_amount, 0, ',', '.') }}"
                     :hint="__('Lunas 100% diterima mitra')" />

        <x-stat-card icon="document"
                     :label="__('Jumlah Rekap Penjualan')"
                     value="{{ $payment->details->count() }} hari rekap"
                     :hint="__('Dilunasi dalam pembayaran ini')" />

        <x-stat-card icon="wallet"
                     :label="__('Cara Pembayaran')"
                     :value="$payment->payment_method === 'TRANSFER' ? 'Transfer Bank' : 'Uang Tunai (Cash)'"
                     :hint="$payment->payment_method === 'TRANSFER' ? __('Ditransfer ke rekening mitra') : __('Diserahkan di kasir base')" />

        <x-stat-card icon="user"
                     :label="__('Petugas Kasir')"
                     :value="$payment->processedBy?->name ?? 'Sistem'"
                     hint="{{ $payment->created_at?->format('d/m/Y H:i') }} WIB" />
    </div>

    {{-- Penerima & catatan --}}
    <x-card :title="__('Informasi Penerima & Catatan')">
        <dl class="dl -my-3">
            <div class="dl-row">
                <dt>{{ __('Nama Mitra UMKM') }}</dt>
                <dd>
                    {{ $payment->member?->name }}
                    <div class="text-xs font-normal text-gray-500">{{ $payment->member?->member_code }}</div>
                </dd>
            </div>
            <div class="dl-row">
                <dt>{{ __('Nomor Telepon') }}</dt>
                <dd>{{ $payment->member?->phone ?? '-' }}</dd>
            </div>
            <div class="dl-row">
                <dt>{{ __('Alamat') }}</dt>
                <dd class="font-normal">{{ $payment->member?->address ?? '-' }}</dd>
            </div>
            <div class="dl-row">
                <dt>{{ __('Catatan / Referensi') }}</dt>
                <dd class="font-normal">{{ $payment->notes ?: '-' }}</dd>
            </div>
        </dl>
    </x-card>

    {{-- Rincian rekap --}}
    <x-card :title="__('Rincian Rekap Penjualan yang Dilunasi')"
            :description="__('Penjualan harian mitra yang uangnya telah diserahkan.')"
            :padding="false">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Tanggal Rekap') }}</th>
                        <th>{{ __('Lapak') }}</th>
                        <th class="text-right">{{ __('Barang Terjual') }}</th>
                        <th class="text-right">{{ __('Pendapatan Kotor') }}</th>
                        <th class="text-right">{{ __('Ongkos Kirim') }}</th>
                        <th class="text-right">{{ __('Nominal Dilunasi') }}</th>
                        <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($payment->details as $detail)
                        @php $earning = $detail->memberDailyEarning; @endphp
                        <tr>
                            <td class="whitespace-nowrap tabular-nums text-gray-900">
                                {{ $earning?->dailySale?->sale_date?->format('d/m/Y') ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap">
                                {{ $earning?->dailySale?->lapak?->lapak_name ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap text-right tabular-nums">
                                {{ number_format($earning?->total_qty ?? 0, 0, ',', '.') }} <span class="text-xs text-gray-500">pcs</span>
                            </td>
                            <td class="money text-right">
                                Rp {{ number_format((float) ($earning?->gross_earning ?? 0), 0, ',', '.') }}
                            </td>
                            <td class="money text-right">
                                @if((float) ($earning?->shipping_fee ?? 0) > 0)
                                    <span class="text-rose-600">- Rp {{ number_format((float) $earning->shipping_fee, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-gray-400">Rp 0</span>
                                @endif
                            </td>
                            <td class="money text-right font-medium text-gray-900">
                                Rp {{ number_format((float) $detail->amount_paid, 0, ',', '.') }}
                            </td>
                            <td class="text-right">
                                @if($earning)
                                    <a href="{{ route('member-daily-earnings.show', $earning) }}" class="btn-ghost btn-sm" title="{{ __('Lihat Rincian Rekap Penjualan') }}">
                                        {{ __('Detail') }}
                                    </a>
                                @else
                                    <span class="text-xs text-gray-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="5" class="text-right">
                            {{ __('Total Dibayarkan (Lunas)') }}
                        </td>
                        <td class="money text-right text-brand-700">
                            Rp {{ number_format((float) $payment->total_amount, 0, ',', '.') }}
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-card>
</x-app-layout>
