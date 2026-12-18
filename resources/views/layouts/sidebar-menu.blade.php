@php
    $groupLabel = 'px-3 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-gray-500';
@endphp

@if (Auth::user()->isOwner())
    @php
        $groups = [
            'Laporan' => ['daily-sales' => 'Penjualan', 'consignments' => 'Titip Jual', 'returns' => 'Retur'],
            'Keuangan' => ['@finance' => 'Pendapatan UMKM', 'member-daily-earnings' => 'Bagi Hasil Member', 'settlements' => 'Siap Dibayar', 'payments' => 'Riwayat Pembayaran'],
            'Analisis Bisnis' => ['@lapak' => 'Performa Lapak', '@products' => 'Performa Produk'],
            'Data Master' => ['members' => 'Anggota', 'products' => 'Produk', 'lapaks' => 'Lapak'],
        ];
        $current = request()->routeIs('owner.dashboard')
            ? '@'.request()->query('section', 'dashboard')
            : explode('.', request()->route()->getName())[0];
    @endphp
    <div class="space-y-2">
        <x-sidebar-link icon="squares" :href="route('owner.dashboard')" :active="$current === '@dashboard'">
            Dashboard Owner
        </x-sidebar-link>
        @foreach ($groups as $group => $links)
            <details @if(isset($links[$current])) open @endif>
                <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-gray-700 hover:bg-brand-50">{{ $group }}</summary>
                <div class="ml-3 space-y-1 border-l pl-2">
                    @foreach ($links as $key => $label)
                        @php
                            $url = str_starts_with($key, '@')
                                ? route('owner.dashboard', ['section' => substr($key, 1), 'period' => request()->query('period', '30d')])
                                : route($key.'.index');
                        @endphp
                        <x-sidebar-link :href="$url" :active="$current === $key">{{ $label }}</x-sidebar-link>
                    @endforeach
                </div>
            </details>
        @endforeach
    </div>
@elseif (Auth::user()->isAdminBase())
    <div>
        <p class="{{ $groupLabel }}">Utama</p>
        <div class="space-y-1">
            <x-sidebar-link icon="squares" :href="route('admin-base.dashboard')" :active="request()->routeIs('admin-base.dashboard')">
                Dashboard Admin Base
            </x-sidebar-link>
            <x-sidebar-link icon="users" :href="route('members.index')" :active="request()->routeIs('members.*')">
                {{ __('Anggota') }}
            </x-sidebar-link>
            <x-sidebar-link icon="users" :href="route('member-accounts.index')" :active="request()->routeIs('member-accounts.*')">
                {{ __('Persetujuan Akun Member') }}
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
        <p class="{{ $groupLabel }}">{{ __('Karyawan') }}</p>
        <div class="space-y-1">
            <x-sidebar-link icon="squares" :href="route('admin-lapak.dashboard')" :active="request()->routeIs('admin-lapak.dashboard')">
                {{ __('Dashboard Karyawan') }}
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
                {{ __('Retur Produk') }}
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
