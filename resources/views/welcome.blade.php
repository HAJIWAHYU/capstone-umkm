<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name', 'UMKM Bersama') }} — Sistem Konsinyasi &amp; Bagi Hasil</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Styles / Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-full flex-col bg-white font-sans text-gray-900 antialiased">

        <!-- Top bar -->
        <header class="border-b border-gray-100">
            <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-4 sm:px-6 lg:px-8">
                <a href="/" class="flex items-center gap-2.5">
                    <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600 text-white">
                        <x-application-logo class="h-4 w-4" />
                    </span>
                    <span class="text-sm font-semibold">{{ config('app.name', 'UMKM Bersama') }}</span>
                </a>

                <div class="flex items-center gap-2">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="btn-primary">
                            {{ __('Dashboard') }}
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn-secondary">
                            {{ __('Masuk') }}
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="btn-primary">
                                {{ __('Daftar') }}
                            </a>
                        @endif
                    @endauth
                </div>
            </div>
        </header>

        <main class="flex-1">
            <!-- Hero -->
            <section class="mx-auto max-w-3xl px-4 pb-16 pt-20 text-center sm:px-6 sm:pt-28 lg:px-8">
                <span class="badge-success">{{ __('Sistem titip jual untuk UMKM') }}</span>

                <h1 class="mt-5 text-3xl font-semibold tracking-tight text-gray-900 sm:text-5xl">
                    Penjualan &amp; bagi hasil mitra, tercatat rapi.
                </h1>

                <p class="mx-auto mt-5 max-w-xl text-base leading-relaxed text-gray-500">
                    Kelola titipan produk, penjualan harian lapak, retur, dan pencairan hasil mitra dalam satu aplikasi sederhana.
                </p>

                <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
                    @auth
                        <a href="{{ url('/dashboard') }}" class="btn-primary btn-lg">
                            {{ __('Buka Dashboard') }}
                            <x-icon name="arrow-right" />
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn-primary btn-lg">
                            {{ __('Masuk ke Akun') }}
                            <x-icon name="arrow-right" />
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="btn-secondary btn-lg">
                                {{ __('Daftar Akun Baru') }}
                            </a>
                        @endif
                    @endauth
                </div>
            </section>

            <!-- Features -->
            <section class="mx-auto max-w-6xl px-4 pb-20 sm:px-6 lg:px-8">
                <div class="grid gap-6 sm:grid-cols-3">
                    <div class="card p-6">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                            <x-icon name="truck" />
                        </span>
                        <h3 class="mt-4 text-sm font-semibold text-gray-900">{{ __('Titipan & distribusi') }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-gray-500">Catat barang titipan mitra dan distribusikan stok ke setiap lapak.</p>
                    </div>

                    <div class="card p-6">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                            <x-icon name="cart" />
                        </span>
                        <h3 class="mt-4 text-sm font-semibold text-gray-900">{{ __('Penjualan harian') }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-gray-500">Karyawan lapak cukup mengisi jumlah barang yang terjual setiap hari.</p>
                    </div>

                    <div class="card p-6">
                        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                            <x-icon name="banknotes" />
                        </span>
                        <h3 class="mt-4 text-sm font-semibold text-gray-900">{{ __('Bagi hasil transparan') }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-gray-500">Mitra melihat pendapatan bersihnya, pemilik memantau tagihan yang siap dicairkan.</p>
                    </div>
                </div>
            </section>
        </main>

        <!-- Footer -->
        <footer class="border-t border-gray-100">
            <div class="mx-auto max-w-6xl px-4 py-6 text-center text-xs text-gray-500 sm:px-6 lg:px-8">
                &copy; {{ date('Y') }} {{ config('app.name', 'UMKM Bersama') }}
            </div>
        </footer>

    </body>
</html>
