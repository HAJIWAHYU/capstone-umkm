@props(['title'])

@php
    $activeFilters = count(array_filter(request()->only(['search', 'lapak_id', 'member_id', 'status', 'date_from', 'date_to']), fn ($value) => filled($value)));
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="$title">
            <x-slot name="actions">
                <a href="{{ request()->fullUrlWithQuery(['view' => 'transactions']) }}" class="btn-secondary">
                    <x-icon name="document" /> {{ __('Rincian Transaksi') }}
                </a>
            </x-slot>
        </x-page-header>
    </x-slot>

    <details class="card group">
        <summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-xl px-4 py-3 text-sm font-semibold text-gray-900 hover:bg-gray-50 group-open:rounded-b-none group-open:border-b group-open:border-gray-200 [&::-webkit-details-marker]:hidden">
            <span class="flex flex-wrap items-center gap-2">
                <x-icon name="filter" class="h-4 w-4 text-gray-600" />
                {{ __('Filter Laporan') }}
                @if ($activeFilters > 0)
                    <span class="badge-info">{{ __(':count filter aktif', ['count' => $activeFilters]) }}</span>
                @endif
            </span>
            <x-icon name="chevron-down" class="h-4 w-4 text-gray-600 group-open:rotate-180" />
        </summary>
        {{ $filters }}
    </details>

    {{ $slot }}
</x-app-layout>
