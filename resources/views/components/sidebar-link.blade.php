@props(['active' => false, 'href' => '#', 'icon' => null])

@php
$classes = $active
    ? 'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-semibold bg-brand-600 text-white shadow-sm'
    : 'group flex items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium text-gray-700 hover:bg-brand-50 hover:text-brand-900';
@endphp

<a href="{{ $href }}" @if ($active) aria-current="page" @endif {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon)
        <x-icon :name="$icon" @class(['h-5 w-5', 'text-white' => $active, 'text-gray-500 group-hover:text-brand-700' => ! $active]) />
    @endif
    <span class="leading-tight">{{ $slot }}</span>
</a>
