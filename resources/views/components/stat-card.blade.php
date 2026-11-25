{{--
    Ubin menu / ringkasan untuk dashboard.
    <x-stat-card label="Penjualan" hint="Catat penjualan hari ini" icon="cart" :href="route('daily-sales.index')" />
    tone: neutral (default) | brand | warning | danger
    Bila ada href, seluruh ubin bisa diklik dan menampilkan tulisan "Buka" (ubah lewat prop action).
--}}
@props(['label', 'value' => null, 'hint' => null, 'icon' => null, 'href' => null, 'tone' => 'neutral', 'action' => null])

@php
    $iconTone = match ($tone) {
        'warning' => 'bg-amber-100 text-amber-800',
        'danger' => 'bg-rose-100 text-rose-800',
        default => 'bg-brand-100 text-brand-800',
    };
    $tag = $href ? 'a' : 'div';
@endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => 'card group flex h-full flex-col gap-3 p-4 sm:p-5' . ($href ? ' transition hover:border-brand-500 hover:shadow-md' : '')]) }}>
    <div class="flex items-start gap-3">
        @if ($icon)
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg {{ $iconTone }}">
                <x-icon :name="$icon" class="h-5 w-5" />
            </span>
        @endif
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold leading-snug text-gray-900">{{ $label }}</p>
            @if (! is_null($value))
                <p class="mt-1 text-xl font-bold tracking-tight text-gray-900 tabular-nums">{{ $value }}</p>
            @endif
            @if ($hint)
                <p class="mt-1 text-sm text-gray-600">{{ $hint }}</p>
            @endif
            {{ $slot }}
        </div>
    </div>
    @if ($href)
        <span class="mt-auto inline-flex items-center gap-1 text-sm font-semibold text-brand-700 group-hover:text-brand-900">
            {{ $action ?? __('Buka') }}
            <x-icon name="arrow-right" class="h-4 w-4 transition group-hover:translate-x-0.5" />
        </span>
    @endif
</{{ $tag }}>
