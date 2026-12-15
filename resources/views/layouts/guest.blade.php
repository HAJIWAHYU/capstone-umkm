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
    <body class="flex min-h-full flex-col items-center justify-center px-4 py-12 font-sans antialiased">
        <div class="w-full max-w-sm">
            <a href="/" class="mb-8 flex flex-col items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-600 text-white shadow-sm">
                    <x-application-logo class="h-5 w-5" />
                </span>
                <span class="text-center">
                    <span class="block text-base font-semibold text-gray-900">{{ config('app.display_name') }}</span>
                    <span class="block text-xs text-gray-500">Sistem Konsinyasi &amp; Bagi Hasil</span>
                </span>
            </a>

            <div class="card p-6 sm:p-8">
                {{ $slot }}
            </div>

            <p class="mt-6 text-center text-xs text-gray-500">
                <a href="/" class="hover:text-gray-900">&larr; {{ __('Kembali ke beranda') }}</a>
            </p>
        </div>
    </body>
</html>
