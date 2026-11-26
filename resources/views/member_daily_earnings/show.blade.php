<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Rincian Pendapatan: :member', ['member' => $earning->member?->name]) }}"
                       :back="route('member-daily-earnings.index')">
            <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-gray-500">
                <x-status-badge :status="$earning->payment_status" />
                <span class="inline-flex items-center gap-1.5">
                    <x-icon name="store" class="h-4 w-4 text-gray-400" />
                    {{ $earning->dailySale?->lapak?->lapak_name }}
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <x-icon name="calendar" class="h-4 w-4 text-gray-400" />
                    {{ $earning->dailySale?->sale_date?->translatedFormat('l, d F Y') }}
                </span>
            </div>

            <x-slot name="actions">
                <button type="button" onclick="window.print()" class="btn-secondary">
                    <x-icon name="printer" /> {{ __('Cetak') }}
                </button>

                @can('update', $earning)
                    <form method="POST" action="{{ route('member-daily-earnings.recalculate', $earning) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghitung ulang pendapatan untuk mitra ini?');">
                        @csrf
                        <button type="submit" class="btn-primary">
                            <x-icon name="refresh" /> {{ __('Hitung Ulang') }}
                        </button>
                    </form>
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    @if($errors->any())
        <x-alert type="error" :message="$errors->first()" />
    @endif

    @php
        $shippingValue = (float) $earning->shipping_fee > 0
            ? '- Rp ' . number_format((float) $earning->shipping_fee, 0, ',', '.')
            : 'Rp 0';
        $shippingHint = $earning->dailySale?->lapak?->use_shipping
            ? __('Sesuai tarif tier lapak')
            : __('Lapak bebas ongkir');
    @endphp

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="{{ __('Barang Terjual') }}"
                     value="{{ number_format($earning->total_qty, 0, ',', '.') }} pcs"
                     hint="{{ __('Produk milik mitra ini') }}"
                     icon="cube" />
        <x-stat-card label="{{ __('Pendapatan Kotor') }}"
                     value="Rp {{ number_format((float) $earning->gross_earning, 0, ',', '.') }}"
                     hint="{{ __('Sebelum dikurangi ongkir') }}"
                     icon="banknotes" />
        <x-stat-card label="{{ __('Potongan Ongkir') }}"
                     :value="$shippingValue"
                     :hint="$shippingHint"
                     icon="truck"
                     :tone="(float) $earning->shipping_fee > 0 ? 'warning' : 'neutral'" />
        <x-stat-card label="{{ __('Uang Bersih Mitra') }}"
                     value="Rp {{ number_format((float) $earning->net_earning, 0, ',', '.') }}"
                     hint="= {{ __('Kotor - Ongkir') }}"
                     icon="wallet"
                     tone="brand" />
    </div>

    {{-- Rincian produk --}}
    <x-card title="{{ __('Produk Terjual') }}" description="{{ __('Harga dan kuantitas sesuai saat transaksi dicatat.') }}" :padding="false">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Produk') }}</th>
                        <th class="text-right">{{ __('Normal') }}</th>
                        <th class="text-right">{{ __('Promo') }}</th>
                        <th class="text-right">{{ __('Pendapatan Kotor') }}</th>
                        @if(!Auth::user()->isMember())
                            <th class="text-right">{{ __('Fee UMKM') }}</th>
                        @endif
                        <th class="text-right">{{ __('Total Jual') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @php
                        $totalItemMemberGross = 0;
                        $totalItemOwnerFee = 0;
                        $totalItemSelling = 0;
                    @endphp
                    @forelse($saleItems as $item)
                        @php
                            $itemNormalGross = (int) $item->normal_qty * (float) $item->normal_member_price_snapshot;
                            $itemPromoGross = (int) $item->promo_qty * (float) $item->promo_member_price_snapshot;
                            $itemGross = $itemNormalGross + $itemPromoGross;

                            $itemNormalOwner = (int) $item->normal_qty * (float) $item->normal_owner_fee_snapshot;
                            $itemPromoOwner = (int) $item->promo_qty * (float) $item->promo_owner_fee_snapshot;
                            $itemOwner = $itemNormalOwner + $itemPromoOwner;

                            $itemSelling = $item->total_selling_price;

                            $totalItemMemberGross += $itemGross;
                            $totalItemOwnerFee += $itemOwner;
                            $totalItemSelling += $itemSelling;
                        @endphp
                        <tr>
                            <td>
                                <div class="font-medium text-gray-900">
                                    {{ $item->consignmentDetail?->product?->product_name }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $item->consignmentDetail?->product?->product_code }}
                                </div>
                            </td>
                            <td class="money text-right">
                                <div class="text-gray-900">{{ $item->normal_qty }} pcs</div>
                                <div class="text-xs text-gray-500">
                                    @ Rp {{ number_format((float) $item->normal_member_price_snapshot, 0, ',', '.') }}
                                </div>
                            </td>
                            <td class="money text-right">
                                @if($item->promo_qty > 0)
                                    @php
                                        $memberDisc = max(0, (float) $item->normal_member_price_snapshot - (float) $item->promo_member_price_snapshot);
                                        $feeDisc = max(0, (float) $item->normal_owner_fee_snapshot - (float) $item->promo_owner_fee_snapshot);
                                    @endphp
                                    <div class="text-gray-900">{{ $item->promo_qty }} pcs</div>
                                    <div class="text-xs text-gray-500">
                                        @ Rp {{ number_format((float) $item->promo_member_price_snapshot, 0, ',', '.') }}
                                    </div>
                                    <span class="badge-warning mt-1">
                                        @if($memberDisc > 0)
                                            {{ __('Member -Rp:m · UMKM -Rp:u', ['m' => number_format($memberDisc, 0, ',', '.'), 'u' => number_format($feeDisc, 0, ',', '.')]) }}
                                        @else
                                            {{ __('Fee UMKM -Rp:u', ['u' => number_format($feeDisc, 0, ',', '.')]) }}
                                        @endif
                                    </span>
                                @else
                                    <span class="text-gray-400">-</span>
                                @endif
                            </td>
                            <td class="money text-right font-medium text-gray-900">
                                Rp {{ number_format($itemGross, 0, ',', '.') }}
                            </td>
                            @if(!Auth::user()->isMember())
                                <td class="money text-right">
                                    Rp {{ number_format($itemOwner, 0, ',', '.') }}
                                </td>
                            @endif
                            <td class="money text-right">
                                Rp {{ number_format($itemSelling, 0, ',', '.') }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ Auth::user()->isMember() ? 5 : 6 }}" class="!p-0">
                                <x-empty-state icon="cart" title="{{ __('Tidak ada rincian item penjualan.') }}" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-right">
                            {{ __('Total') }}
                        </td>
                        <td class="money text-right">
                            Rp {{ number_format($totalItemMemberGross, 0, ',', '.') }}
                        </td>
                        @if(!Auth::user()->isMember())
                            <td class="money text-right">
                                Rp {{ number_format($totalItemOwnerFee, 0, ',', '.') }}
                            </td>
                        @endif
                        <td class="money text-right">
                            Rp {{ number_format($totalItemSelling, 0, ',', '.') }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-card>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        {{-- Ongkir --}}
        <x-card title="{{ __('Ongkos Kirim Lapak') }}">
            <dl class="dl -my-3">
                <div class="dl-row">
                    <dt>{{ __('Sistem Lapak') }}</dt>
                    <dd>
                        @if($earning->dailySale?->lapak?->use_shipping)
                            <span class="badge-info">{{ __('Ada Ongkos Kirim') }}</span>
                        @else
                            <span class="badge-neutral">{{ __('Bebas Ongkir (Rp 0)') }}</span>
                        @endif
                    </dd>
                </div>
                <div class="dl-row">
                    <dt>{{ __('Jumlah Terjual Mitra') }}</dt>
                    <dd class="money">{{ $earning->total_qty }} pcs</dd>
                </div>
                <div class="dl-row">
                    <dt>{{ __('Tier Tarif Diterapkan') }}</dt>
                    <dd>
                        @if($earning->shippingTariff)
                            {{ $earning->shippingTariff->min_qty }} - {{ $earning->shippingTariff->max_qty }} pcs
                        @else
                            <span class="font-normal text-gray-500">{{ __('Tidak Ada Tarif (Bebas Ongkir / 0 pcs)') }}</span>
                        @endif
                    </dd>
                </div>
                <div class="dl-row">
                    <dt>{{ __('Total Potongan Ongkir') }}</dt>
                    <dd class="money font-semibold">Rp {{ number_format((float) $earning->shipping_fee, 0, ',', '.') }}</dd>
                </div>
            </dl>
        </x-card>

        {{-- Pembayaran --}}
        <x-card title="{{ __('Status Pembayaran') }}">
            <dl class="dl -my-3">
                <div class="dl-row">
                    <dt>{{ __('Status') }}</dt>
                    <dd><x-status-badge :status="$earning->payment_status" /></dd>
                </div>

                @if($earning->paymentDetail && $earning->paymentDetail->payment)
                    <div class="dl-row">
                        <dt>{{ __('Nomor Kuitansi') }}</dt>
                        <dd>{{ $earning->paymentDetail->payment->payment_number }}</dd>
                    </div>
                    <div class="dl-row">
                        <dt>{{ __('Tanggal Transfer') }}</dt>
                        <dd>{{ $earning->paymentDetail->payment->payment_date?->translatedFormat('d F Y') }}</dd>
                    </div>
                    <div class="dl-row">
                        <dt>{{ __('Metode') }}</dt>
                        <dd>{{ $earning->paymentDetail->payment->payment_method }}</dd>
                    </div>
                @else
                    <div class="py-3 text-sm text-gray-500">
                        {{ __('Tagihan ini belum dimasukkan ke dalam pembayaran bagi hasil. Tagihan dapat dihitung ulang jika ada koreksi penjualan sebelum statusnya dibayar.') }}
                    </div>
                @endif

                <div class="dl-row">
                    <dt>{{ __('Waktu Perhitungan') }}</dt>
                    <dd class="font-normal text-gray-700">{{ $earning->calculated_at?->translatedFormat('d M Y H:i') ?? '-' }} WIB</dd>
                </div>
            </dl>
        </x-card>
    </div>
</x-app-layout>
