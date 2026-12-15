<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.display_name') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700&display=swap" rel="stylesheet" />

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="h-full font-sans antialiased" x-data="{ sidebarOpen: false }" @keydown.escape.window="sidebarOpen = false">
        <div class="min-h-full">
            @include('layouts.navigation')

            <div class="flex min-h-screen flex-col lg:pl-64">
                {{-- Top bar (mobile) --}}
                <header class="sticky top-0 z-20 flex h-14 items-center justify-between gap-3 border-b border-gray-200 bg-white px-4 lg:hidden">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-base font-bold text-gray-900">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-brand-600 text-white">
                            <x-application-logo class="h-5 w-5" />
                        </span>
                        {{ config('app.display_name') }}
                    </a>
                    <button type="button" @click="sidebarOpen = true" class="btn-primary btn-sm">
                        <x-icon name="menu" /> {{ __('Menu') }}
                    </button>
                </header>

                <main class="flex-1">
                    <div class="page-container space-y-6">
                        @isset($header)
                            <div>{{ $header }}</div>
                        @endisset

                        @if (session('success') || session('error') || session('warning') || session('info'))
                            <div class="space-y-3">
                                @if (session('success'))
                                    <x-alert type="success" :message="session('success')" dismissible />
                                @endif
                                @if (session('error'))
                                    <x-alert type="error" :message="session('error')" dismissible />
                                @endif
                                @if (session('warning'))
                                    <x-alert type="warning" :message="session('warning')" dismissible />
                                @endif
                                @if (session('info'))
                                    <x-alert type="info" :message="session('info')" dismissible />
                                @endif
                            </div>
                        @endif

                        {{ $slot }}
                    </div>
                </main>

                <footer class="px-4 py-6 text-center text-xs text-gray-500 sm:px-6 lg:px-8">
                    &copy; {{ date('Y') }} {{ config('app.display_name') }}
                </footer>
            </div>
        </div>
        @stack('scripts')
    </body>
</html>
