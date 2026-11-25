{{--
    Kartu konten. Semua prop opsional.

    <x-card title="Rincian Produk" description="Info dasar" :padding="false">
        <x-slot name="actions"> ...tombol... </x-slot>
        ...isi...
        <x-slot name="footer"> ...tombol simpan... </x-slot>
    </x-card>

    :padding="false" dipakai bila isi berupa tabel (.table-wrap) agar tabel rapat ke tepi.
--}}
@props(['title' => null, 'description' => null, 'padding' => true])

<section {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title || isset($actions))
        <header class="card-header">
            <div class="min-w-0">
                @if ($title)
                    <h2 class="card-title">{{ $title }}</h2>
                @endif
                @if ($description)
                    <p class="card-desc">{{ $description }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
            @endisset
        </header>
    @endif

    <div @class(['card-body' => $padding])>
        {{ $slot }}
    </div>

    @isset($footer)
        <footer class="card-footer">{{ $footer }}</footer>
    @endisset
</section>
