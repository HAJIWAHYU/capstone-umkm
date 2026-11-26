<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Rincian Penjualan: :lapak', ['lapak' => $dailySale->lapak?->lapak_name]) }}"
                       description="{{ __('Tanggal penjualan:') }} {{ $dailySale->sale_date->translatedFormat('l, d F Y') }}"
                       :back="route('daily-sales.index')">
            <x-slot name="actions">
                <button type="button" onclick="window.print()" class="btn-secondary">
                    <x-icon name="printer" /> {{ __('Cetak') }}
                </button>
            </x-slot>
        </x-page-header>
    </x-slot>

    @php
        $totalNormalQty = $dailySale->details->sum('normal_qty');
        $totalPromoQty = $dailySale->details->sum('promo_qty');
        $totalUnits = $totalNormalQty + $totalPromoQty;
        $totalSelling = $dailySale->total_selling_amount;
        $totalMember = $dailySale->total_member_amount;
        $totalOwnerFee = $dailySale->total_owner_fee_amount;
    @endphp

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card icon="cube"
                     label="{{ __('Total terjual') }}"
                     value="{{ number_format($totalUnits, 0, ',', '.') }} bungkus"
                     hint="{{ $totalNormalQty }} normal · {{ $totalPromoQty }} promo" />

        <x-stat-card icon="banknotes" tone="brand"
                     label="{{ __('Total uang penjualan') }}"
                     value="Rp{{ number_format($totalSelling, 0, ',', '.') }}"
                     hint="{{ __('Uang masuk dari pembeli') }}" />

        <x-stat-card icon="users"
                     label="{{ __('Hak pokok mitra') }}"
                     value="Rp{{ number_format($totalMember, 0, ',', '.') }}"
                     hint="{{ __('Kewajiban bayar ke anggota') }}" />

        <x-stat-card icon="wallet"
                     label="{{ __('Fee pengelolaan UMKM') }}"
                     value="Rp{{ number_format($totalOwnerFee, 0, ',', '.') }}"
                     hint="{{ __('Margin operasional UMKM') }}" />
    </div>

    {{-- Informasi transaksi --}}
    <x-card :title="__('Informasi penjualan')">
        <dl class="dl -my-3">
            <div class="dl-row">
                <dt>{{ __('Lapak') }}</dt>
                <dd>
                    {{ $dailySale->lapak?->lapak_name ?? '-' }}
                    @if($dailySale->lapak?->address)
                        <div class="text-xs font-normal text-gray-500">{{ $dailySale->lapak?->address }}</div>
                    @endif
                </dd>
            </div>
            <div class="dl-row">
                <dt>{{ __('Petugas kasir') }}</dt>
                <dd>
                    {{ $dailySale->recordedByUser?->name ?? '-' }}
                    @if($dailySale->recordedByUser?->email)
                        <div class="text-xs font-normal text-gray-500">{{ $dailySale->recordedByUser?->email }}</div>
                    @endif
                </dd>
            </div>
            <div class="dl-row">
                <dt>{{ __('Waktu pencatatan') }}</dt>
                <dd>{{ $dailySale->created_at?->translatedFormat('d F Y, H:i') ?? '-' }} WIB</dd>
            </div>
            <div class="dl-row">
                <dt>{{ __('Catatan') }}</dt>
                <dd class="!font-normal text-gray-700">{{ $dailySale->notes ?: __('Tidak ada catatan khusus.') }}</dd>
            </div>
        </dl>
    </x-card>

    {{-- Rincian produk terjual --}}
    <x-card :title="__('Produk terjual')"
            :description="__('Harga dan aturan promo dikunci saat penjualan dicatat.')"
            :padding="false">
        <x-slot name="actions">
            <span class="badge-neutral">{{ count($dailySale->details) }} {{ __('produk') }}</span>
        </x-slot>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="w-10">#</th>
                        <th>{{ __('Produk') }}</th>
                        <th class="text-right">{{ __('Normal') }}</th>
                        <th class="text-right">{{ __('Promo') }}</th>
                        <th class="text-right">{{ __('Retur') }}</th>
                        <th class="text-right">{{ __('Sisa Stok') }}</th>
                        <th class="text-right">{{ __('Hak Mitra') }}</th>
                        <th class="text-right">{{ __('Fee UMKM') }}</th>
                        <th class="text-right">{{ __('Total Omzet') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($dailySale->details as $index => $detail)
                        @php
                            $product = $detail->consignmentDetail?->product;
                            $member = $product?->member;
                            $itemSubtotalSelling = $detail->total_selling_price;
                            $itemSubtotalMember = $detail->total_member_price;
                            $itemSubtotalOwner = $detail->total_owner_fee;
                        @endphp
                        <tr>
                            <td class="text-xs text-gray-400">{{ $index + 1 }}</td>
                            <td>
                                <div class="font-medium text-gray-900">{{ $product?->product_name ?? '-' }}</div>
                                <div class="text-xs text-gray-500">
                                    {{ $product?->product_code }} &middot; {{ $member?->name }}
                                </div>
                            </td>

                            <td class="money text-right">
                                <div class="font-medium text-gray-900">{{ $detail->normal_qty }} pcs</div>
                                <div class="text-xs text-gray-500">@ Rp{{ number_format((float) $detail->normal_selling_price_snapshot, 0, ',', '.') }}</div>
                            </td>

                            <td class="money text-right">
                                @if($detail->promo_qty > 0)
                                    @php
                                        $memberDisc = max(0, (float) $detail->normal_member_price_snapshot - (float) $detail->promo_member_price_snapshot);
                                        $feeDisc = max(0, (float) $detail->normal_owner_fee_snapshot - (float) $detail->promo_owner_fee_snapshot);
                                    @endphp
                                    <div class="font-medium text-amber-700">{{ $detail->promo_qty }} pcs</div>
                                    <div class="text-xs text-gray-500">@ Rp{{ number_format((float) $detail->promo_selling_price_snapshot, 0, ',', '.') }}</div>
                                    <span class="badge-warning mt-1">
                                        @if($memberDisc > 0)
                                            {{ __('Member -Rp:m · UMKM -Rp:u', ['m' => number_format($memberDisc, 0, ',', '.'), 'u' => number_format($feeDisc, 0, ',', '.')]) }}
                                        @else
                                            {{ __('Fee UMKM -Rp:u', ['u' => number_format($feeDisc, 0, ',', '.')]) }}
                                        @endif
                                    </span>
                                @else
                                    <span class="text-gray-300">-</span>
                                @endif
                            </td>

                            <td class="money text-right">
                                @php $returned = (int) ($detail->returned_qty ?? 0); @endphp
                                @if($returned > 0)
                                    <span class="font-medium text-rose-600">{{ number_format($returned, 0, ',', '.') }} pcs</span>
                                @else
                                    <span class="text-gray-300">-</span>
                                @endif
                            </td>

                            <td class="money text-right">
                                @php
                                    $remaining = (int) ($detail->remaining_stock ?? 0);
                                    $initial = (int) ($detail->initial_stock ?? 0);
                                @endphp
                                @if($remaining > 0)
                                    <span class="badge-warning">{{ number_format($remaining, 0, ',', '.') }} pcs</span>
                                @else
                                    <span class="badge-success">{{ __('Habis (0)') }}</span>
                                @endif
                                @if($initial > 0)
                                    <div class="mt-0.5 text-xs text-gray-500">{{ __('dari :init pcs', ['init' => number_format($initial, 0, ',', '.')]) }}</div>
                                @endif
                            </td>

                            <td class="money text-right">
                                Rp{{ number_format($itemSubtotalMember, 0, ',', '.') }}
                            </td>
                            <td class="money text-right">
                                Rp{{ number_format($itemSubtotalOwner, 0, ',', '.') }}
                            </td>
                            <td class="money text-right font-semibold text-gray-900">
                                Rp{{ number_format($itemSubtotalSelling, 0, ',', '.') }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="6" class="text-right">{{ __('Total') }}</td>
                        <td class="money text-right">Rp{{ number_format($totalMember, 0, ',', '.') }}</td>
                        <td class="money text-right">Rp{{ number_format($totalOwnerFee, 0, ',', '.') }}</td>
                        <td class="money text-right text-brand-700">Rp{{ number_format($totalSelling, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-card>

    {{-- Pendapatan member --}}
    <x-card :title="__('Pendapatan mitra member')"
            :description="__('Pendapatan kotor dikurangi ongkos kirim lapak = pendapatan bersih member.')"
            :padding="false">
        @if(Auth::user()->isOwner() || Auth::user()->isAdminBase())
            <x-slot name="actions">
                <form method="POST" action="{{ route('daily-sales.generate-earnings', $dailySale) }}">
                    @csrf
                    <button type="submit" class="btn-primary btn-sm">
                        <x-icon name="refresh" /> {{ __('Hitung / Perbarui Pendapatan Member') }}
                    </button>
                </form>
            </x-slot>
        @endif

        @if($dailySale->memberDailyEarnings->isNotEmpty())
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>{{ __('Mitra Member') }}</th>
                            <th class="text-right">{{ __('Total Qty') }}</th>
                            <th class="text-right">{{ __('Pendapatan Kotor') }}</th>
                            <th class="text-right">{{ __('Ongkos Kirim') }}</th>
                            <th class="text-right">{{ __('Pendapatan Bersih') }}</th>
                            <th>{{ __('Status') }}</th>
                            <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($dailySale->memberDailyEarnings as $earning)
                            @can('view', $earning)
                                <tr>
                                    <td class="whitespace-nowrap">
                                        <div class="font-medium text-gray-900">{{ $earning->member?->name }}</div>
                                        <div class="text-xs text-gray-500">{{ $earning->member?->member_code }}</div>
                                    </td>
                                    <td class="money text-right">{{ $earning->total_qty }} pcs</td>
                                    <td class="money text-right">
                                        Rp{{ number_format((float) $earning->gross_earning, 0, ',', '.') }}
                                    </td>
                                    <td class="money text-right">
                                        @if((float) $earning->shipping_fee > 0)
                                            <span class="text-rose-600">- Rp{{ number_format((float) $earning->shipping_fee, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-gray-400">Rp0</span>
                                        @endif
                                    </td>
                                    <td class="money text-right font-semibold text-gray-900">
                                        Rp{{ number_format((float) $earning->net_earning, 0, ',', '.') }}
                                    </td>
                                    <td>
                                        <x-status-badge :status="$earning->payment_status" />
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ route('member-daily-earnings.show', $earning) }}" class="btn-ghost btn-sm">
                                            {{ __('Rincian') }} <x-icon name="chevron-right" />
                                        </a>
                                    </td>
                                </tr>
                            @endcan
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <x-empty-state icon="wallet"
                           title="{{ __('Pendapatan member belum dihitung') }}"
                           :description="(Auth::user()->isOwner() || Auth::user()->isAdminBase()) ? __('Klik tombol “Hitung / Perbarui Pendapatan Member” di atas untuk memproses.') : __('Pendapatan member untuk penjualan ini belum dihitung oleh sistem.')" />
        @endif
    </x-card>
</x-app-layout>
