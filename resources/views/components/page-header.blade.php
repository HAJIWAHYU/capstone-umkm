{{--
    Header halaman. Taruh di dalam <x-slot name="header"> pada <x-app-layout>.

    <x-page-header title="Katalog Produk" description="Kelola produk titipan mitra." :back="route('products.index')">
        <x-slot name="actions">
            <a href="..." class="btn-primary"><x-icon name="plus" /> Tambah</a>
        </x-slot>
    </x-page-header>
--}}
@props(['title', 'description' => null, 'back' => null])

<div {{ $attributes->merge(['class' => 'space-y-3']) }}>
    @if ($back)
        <a href="{{ $back }}" class="btn-secondary btn-sm">
            <x-icon name="arrow-left" />
            {{ __('Kembali') }}
        </a>
    @endif

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h1 class="break-words text-xl font-bold tracking-tight text-gray-900 sm:text-2xl">{{ $title }}</h1>
            @if ($description)
                <p class="mt-1 max-w-3xl text-sm text-gray-600">{{ $description }}</p>
            @endif
            {{ $slot }}
        </div>

        @isset($actions)
            {{-- Di HP tombol aksi melebar agar mudah ditekan; badge tetap seukuran isinya --}}
            <div class="flex flex-wrap items-center gap-2 sm:shrink-0 [&>a]:flex-1 [&>button]:flex-1 [&>form]:flex-1 sm:[&>a]:flex-none sm:[&>button]:flex-none sm:[&>form]:flex-none">
                {{ $actions }}
            </div>
        @endisset
    </div>
</div>
