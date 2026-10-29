<nav x-data="{ open: false }" class="bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}">
                        <x-application-logo class="block h-9 w-auto fill-current text-indigo-600 dark:text-indigo-400" />
                    </a>
                </div>

                <!-- Navigation Links Berdasarkan Role -->
                <div class="hidden space-x-6 sm:-my-px sm:ms-10 sm:flex items-center">
                    @if(Auth::user()->isOwner())
                        <x-nav-link :href="route('owner.dashboard')" :active="request()->routeIs('owner.dashboard')">
                            {{ __('Dashboard') }}
                        </x-nav-link>
                    @elseif(Auth::user()->isAdminBase())
                        <x-nav-link :href="route('admin-base.dashboard')" :active="request()->routeIs('admin-base.dashboard')">
                            {{ __('Dashboard') }}
                        </x-nav-link>
                    @elseif(Auth::user()->isAdminLapak())
                        <x-nav-link :href="route('admin-lapak.dashboard')" :active="request()->routeIs('admin-lapak.dashboard')">
                            {{ __('Dashboard') }}
                        </x-nav-link>
                    @elseif(Auth::user()->isMember())
                        <x-nav-link :href="route('member.dashboard')" :active="request()->routeIs('member.dashboard')">
                            {{ __('Dashboard') }}
                        </x-nav-link>
                    @else
                        <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                            {{ __('Dashboard') }}
                        </x-nav-link>
                    @endif

                    @if(Auth::user()->isOwner() || Auth::user()->isAdminBase())
                        <x-nav-link :href="route('members.index')" :active="request()->routeIs('members.*')">
                            {{ __('Anggota') }}
                        </x-nav-link>
                        <x-nav-link :href="route('products.index')" :active="request()->routeIs('products.*')">
                            {{ __('Produk') }}
                        </x-nav-link>
                        <x-nav-link :href="route('consignments.index')" :active="request()->routeIs('consignments.*')">
                            {{ __('Konsinyasi') }}
                        </x-nav-link>
                        <x-nav-link :href="route('daily-sales.index')" :active="request()->routeIs('daily-sales.*')">
                            {{ __('Penjualan Lapak') }}
                        </x-nav-link>
                        <x-nav-link :href="route('returns.index')" :active="request()->routeIs('returns.*')">
                            {{ __('Retur Lapak') }}
                        </x-nav-link>
                        <x-nav-link :href="route('member-daily-earnings.index')" :active="request()->routeIs('member-daily-earnings.*')">
                            {{ __('Pendapatan Member') }}
                        </x-nav-link>
                        <x-nav-link :href="route('settlements.index')" :active="request()->routeIs('settlements.*')">
                            {{ __('Settlement') }}
                        </x-nav-link>
                        <x-nav-link :href="route('payments.index')" :active="request()->routeIs('payments.*')">
                            {{ __('Riwayat Pembayaran') }}
                        </x-nav-link>
                    @elseif(Auth::user()->isAdminLapak())
                        <x-nav-link :href="route('daily-sales.index')" :active="request()->routeIs('daily-sales.*')">
                            {{ __('Penjualan Kasir') }}
                        </x-nav-link>
                        <x-nav-link :href="route('returns.index')" :active="request()->routeIs('returns.*')">
                            {{ __('Retur ke Base') }}
                        </x-nav-link>
                        <x-nav-link :href="route('member-daily-earnings.index')" :active="request()->routeIs('member-daily-earnings.*')">
                            {{ __('Pendapatan Member') }}
                        </x-nav-link>
                    @elseif(Auth::user()->isMember())
                        <x-nav-link :href="route('products.index')" :active="request()->routeIs('products.*')">
                            {{ __('Produk Saya') }}
                        </x-nav-link>
                        <x-nav-link :href="route('consignments.index')" :active="request()->routeIs('consignments.*')">
                            {{ __('Titipan Saya') }}
                        </x-nav-link>
                        <x-nav-link :href="route('daily-sales.index')" :active="request()->routeIs('daily-sales.*')">
                            {{ __('Penjualan Produk Saya') }}
                        </x-nav-link>
                        <x-nav-link :href="route('returns.index')" :active="request()->routeIs('returns.*')">
                            {{ __('Retur Produk Saya') }}
                        </x-nav-link>
                        <x-nav-link :href="route('member-daily-earnings.index')" :active="request()->routeIs('member-daily-earnings.*')">
                            {{ __('Pendapatan Saya') }}
                        </x-nav-link>
                        <x-nav-link :href="route('payments.index')" :active="request()->routeIs('payments.*')">
                            {{ __('Bukti Pembayaran') }}
                        </x-nav-link>
                    @endif
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <!-- Role Badge Indicator -->
                <span class="me-3 px-2.5 py-0.5 rounded-full text-[11px] font-bold tracking-wide uppercase
                    @if(Auth::user()->isOwner()) bg-purple-100 text-purple-800 dark:bg-purple-900/50 dark:text-purple-300 border border-purple-200 dark:border-purple-700
                    @elseif(Auth::user()->isAdminBase()) bg-blue-100 text-blue-800 dark:bg-blue-900/50 dark:text-blue-300 border border-blue-200 dark:border-blue-700
                    @elseif(Auth::user()->isAdminLapak()) bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300 border border-amber-200 dark:border-amber-700
                    @elseif(Auth::user()->isMember()) bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-700
                    @else bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300
                    @endif">
                    {{ Auth::user()->role?->name ?? 'PENGGUNA' }}
                </span>

                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 hover:text-gray-700 dark:hover:text-gray-300 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profile') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Log Out') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none focus:bg-gray-100 dark:focus:bg-gray-900 focus:text-gray-500 dark:focus:text-gray-400 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            @if(Auth::user()->isOwner())
                <x-responsive-nav-link :href="route('owner.dashboard')" :active="request()->routeIs('owner.dashboard')">
                    {{ __('Dashboard Owner') }}
                </x-responsive-nav-link>
            @elseif(Auth::user()->isAdminBase())
                <x-responsive-nav-link :href="route('admin-base.dashboard')" :active="request()->routeIs('admin-base.dashboard')">
                    {{ __('Dashboard Admin Base') }}
                </x-responsive-nav-link>
            @elseif(Auth::user()->isAdminLapak())
                <x-responsive-nav-link :href="route('admin-lapak.dashboard')" :active="request()->routeIs('admin-lapak.dashboard')">
                    {{ __('Dashboard Admin Lapak') }}
                </x-responsive-nav-link>
            @elseif(Auth::user()->isMember())
                <x-responsive-nav-link :href="route('member.dashboard')" :active="request()->routeIs('member.dashboard')">
                    {{ __('Dashboard Mitra Member') }}
                </x-responsive-nav-link>
            @else
                <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                    {{ __('Dashboard') }}
                </x-responsive-nav-link>
            @endif

            @if(Auth::user()->isOwner() || Auth::user()->isAdminBase())
                <x-responsive-nav-link :href="route('members.index')" :active="request()->routeIs('members.*')">
                    {{ __('Master Anggota') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('products.index')" :active="request()->routeIs('products.*')">
                    {{ __('Master Produk') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('consignments.index')" :active="request()->routeIs('consignments.*')">
                    {{ __('Penerimaan Konsinyasi') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('daily-sales.index')" :active="request()->routeIs('daily-sales.*')">
                    {{ __('Penjualan Lapak') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('returns.index')" :active="request()->routeIs('returns.*')">
                    {{ __('Retur Lapak') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('member-daily-earnings.index')" :active="request()->routeIs('member-daily-earnings.*')">
                    {{ __('Pendapatan Member') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('settlements.index')" :active="request()->routeIs('settlements.*')">
                    {{ __('Settlement / Siap Bayar') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('payments.index')" :active="request()->routeIs('payments.*')">
                    {{ __('Riwayat Pembayaran') }}
                </x-responsive-nav-link>
            @elseif(Auth::user()->isAdminLapak())
                <x-responsive-nav-link :href="route('daily-sales.index')" :active="request()->routeIs('daily-sales.*')">
                    {{ __('Penjualan Kasir Lapak') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('returns.index')" :active="request()->routeIs('returns.*')">
                    {{ __('Retur ke Base') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('member-daily-earnings.index')" :active="request()->routeIs('member-daily-earnings.*')">
                    {{ __('Pendapatan Member') }}
                </x-responsive-nav-link>
            @elseif(Auth::user()->isMember())
                <x-responsive-nav-link :href="route('products.index')" :active="request()->routeIs('products.*')">
                    {{ __('Katalog Produk Saya') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('consignments.index')" :active="request()->routeIs('consignments.*')">
                    {{ __('Titipan Barang Saya') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('daily-sales.index')" :active="request()->routeIs('daily-sales.*')">
                    {{ __('Penjualan Produk Saya') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('returns.index')" :active="request()->routeIs('returns.*')">
                    {{ __('Retur Produk Saya') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('member-daily-earnings.index')" :active="request()->routeIs('member-daily-earnings.*')">
                    {{ __('Pendapatan Saya') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('payments.index')" :active="request()->routeIs('payments.*')">
                    {{ __('Bukti Pembayaran') }}
                </x-responsive-nav-link>
            @endif
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200 dark:border-gray-600">
            <div class="px-4 flex items-center justify-between">
                <div>
                    <div class="font-medium text-base text-gray-800 dark:text-gray-200">{{ Auth::user()->name }}</div>
                    <div class="font-medium text-sm text-gray-500">{{ Auth::user()->email }}</div>
                </div>
                <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase
                    @if(Auth::user()->isOwner()) bg-purple-100 text-purple-800
                    @elseif(Auth::user()->isAdminBase()) bg-blue-100 text-blue-800
                    @elseif(Auth::user()->isAdminLapak()) bg-amber-100 text-amber-800
                    @elseif(Auth::user()->isMember()) bg-emerald-100 text-emerald-800
                    @else bg-gray-100 text-gray-800
                    @endif">
                    {{ Auth::user()->role?->name ?? 'PENGGUNA' }}
                </span>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profile') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Log Out') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
