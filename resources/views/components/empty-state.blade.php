{{--
    Tampilan saat data kosong.
    <x-empty-state title="Belum ada produk" description="Produk yang didaftarkan akan muncul di sini." icon="cube">
        <a href="..." class="btn-primary">Tambah Produk</a>
    </x-empty-state>
--}}
@props(['title', 'description' => null, 'icon' => 'inbox'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-4 py-10 text-center']) }}>
    <span class="flex h-12 w-12 items-center justify-center rounded-full bg-gray-100 text-gray-500">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>
    <p class="mt-3 text-sm font-semibold text-gray-900">{{ $title }}</p>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-gray-600">{{ $description }}</p>
    @endif
    @if (trim($slot) !== '')
        <div class="mt-4 flex flex-wrap justify-center gap-2">{{ $slot }}</div>
    @endif
</div>
