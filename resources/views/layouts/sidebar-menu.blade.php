@php
    $groupLabel = 'px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-gray-500';
@endphp

@if (Auth::user()->isOwner() || Auth::user()->isAdminBase())
    <div>
        <p class="{{ $groupLabel }}">{{ __('Utama') }}</p>
        <div class="space-y-1">
            @if (Auth::user()->isOwner())
                <x-sidebar-link icon="squares" :href="route('owner.dashboard')" :active="request()->routeIs('owner.dashboard')">
                    {{ __('Dashboard Owner') }}
                </x-sidebar-link>
            @else
                <x-sidebar-link icon="squares" :href="route('admin-base.dashboard')" :active="request()->routeIs('admin-base.dashboard')">
                    {{ __('Dashboard Admin Base') }}
                </x-sidebar-link>
            @endif
            <x-sidebar-link icon="users" :href="route('members.index')" :active="request()->routeIs('members.*')">
                {{ __('Anggota') }}
            </x-sidebar-link>
            <x-sidebar-link icon="cube" :href="route('products.index')" :active="request()->routeIs('products.*')">
                {{ __('Produk') }}
            </x-sidebar-link>
            <x-sidebar-link icon="store" :href="route('lapaks.index')" :active="request()->routeIs('lapaks.*')">
                {{ __('Lapak') }}
            </x-sidebar-link>
            <x-sidebar-link icon="truck" :href="route('shipping-tariffs.index')" :active="request()->routeIs('shipping-tariffs.*')">
                {{ __('Tarif Ongkir') }}
            </x-sidebar-link>
        </div>
    </div>

    <div>
        <p class="{{ $groupLabel }}">{{ __('Operasional') }}</p>
        <div class="space-y-1">
            <x-sidebar-link icon="truck" :href="route('consignments.index')" :active="request()->routeIs('consignments.*')">
                {{ __('Titip Jual') }}
            </x-sidebar-link>
            <x-sidebar-link icon="cart" :href="route('daily-sales.index')" :active="request()->routeIs('daily-sales.*')">
                {{ __('Penjualan Lapak') }}
            </x-sidebar-link>
            <x-sidebar-link icon="return" :href="route('returns.index')" :active="request()->routeIs('returns.*')">
                {{ __('Retur') }}
            </x-sidebar-link>
        </div>
    </div>

    <div>
        <p class="{{ $groupLabel }}">{{ __('Keuangan') }}</p>
        <div class="space-y-1">
            <x-sidebar-link icon="banknotes" :href="route('member-daily-earnings.index')" :active="request()->routeIs('member-daily-earnings.*')">
                {{ __('Pendapatan Member') }}
            </x-sidebar-link>
            <x-sidebar-link icon="wallet" :href="route('settlements.index')" :active="request()->routeIs('settlements.*')">
                {{ __('Siap Dibayar') }}
            </x-sidebar-link>
            <x-sidebar-link icon="document" :href="route('payments.index')" :active="request()->routeIs('payments.*')">
                {{ __('Riwayat Pembayaran') }}
            </x-sidebar-link>
        </div>
    </div>

@elseif (Auth::user()->isAdminLapak())
    <div>
        <p class="{{ $groupLabel }}">{{ __('Kasir Lapak') }}</p>
        <div class="space-y-1">
            <x-sidebar-link icon="squares" :href="route('admin-lapak.dashboard')" :active="request()->routeIs('admin-lapak.dashboard')">
                {{ __('Dashboard Admin Lapak') }}
            </x-sidebar-link>
            @if (Auth::user()->canRecordDirectConsignment())
                <x-sidebar-link icon="truck" :href="route('consignments.index')" :active="request()->routeIs('consignments.*')">
                    {{ __('Barang Masuk') }}
                </x-sidebar-link>
            @endif
            <x-sidebar-link icon="cart" :href="route('daily-sales.index')" :active="request()->routeIs('daily-sales.*')">
                {{ __('Penjualan') }}
            </x-sidebar-link>
            <x-sidebar-link icon="return" :href="route('returns.index')" :active="request()->routeIs('returns.*')">
                {{ __('Retur ke Base') }}
            </x-sidebar-link>
            <x-sidebar-link icon="banknotes" :href="route('member-daily-earnings.index')" :active="request()->routeIs('member-daily-earnings.*')">
                {{ __('Pendapatan Member') }}
            </x-sidebar-link>
        </div>
    </div>

@elseif (Auth::user()->isMember())
    <div>
        <p class="{{ $groupLabel }}">{{ __('Mitra') }}</p>
        <div class="space-y-1">
            <x-sidebar-link icon="squares" :href="route('member.dashboard')" :active="request()->routeIs('member.dashboard')">
                {{ __('Dashboard Mitra Member') }}
            </x-sidebar-link>
            <x-sidebar-link icon="cube" :href="route('products.index')" :active="request()->routeIs('products.*')">
                {{ __('Produk Saya') }}
            </x-sidebar-link>
            <x-sidebar-link icon="truck" :href="route('consignments.index')" :active="request()->routeIs('consignments.*')">
                {{ __('Titipan Saya') }}
            </x-sidebar-link>
            <x-sidebar-link icon="cart" :href="route('daily-sales.index')" :active="request()->routeIs('daily-sales.*')">
                {{ __('Penjualan') }}
            </x-sidebar-link>
            <x-sidebar-link icon="return" :href="route('returns.index')" :active="request()->routeIs('returns.*')">
                {{ __('Retur') }}
            </x-sidebar-link>
            <x-sidebar-link icon="banknotes" :href="route('member-daily-earnings.index')" :active="request()->routeIs('member-daily-earnings.*')">
                {{ __('Pendapatan Saya') }}
            </x-sidebar-link>
            <x-sidebar-link icon="document" :href="route('payments.index')" :active="request()->routeIs('payments.*')">
                {{ __('Bukti Pembayaran') }}
            </x-sidebar-link>
        </div>
    </div>

@else
    <div class="space-y-1">
        <x-sidebar-link icon="squares" :href="route('dashboard')" :active="request()->routeIs('dashboard')">
            {{ __('Dashboard') }}
        </x-sidebar-link>
    </div>
@endif
