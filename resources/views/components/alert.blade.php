{{--
    Pesan notifikasi besar dan jelas.
    <x-alert type="success" message="Data tersimpan." />   atau   <x-alert type="error">Isi bebas</x-alert>
    type: success | error | danger | warning | info.  :dismissible="true" menampilkan tombol tutup.
    Judul otomatis (Berhasil / Gagal / Perhatian / Informasi) bila ada message dan title tidak diisi.
--}}
@props(['type' => 'info', 'message' => null, 'title' => null, 'dismissible' => false])

@php
    $config = match ($type) {
        'success' => ['box' => 'border-emerald-400 bg-emerald-50 text-emerald-950', 'icon' => 'check-circle', 'iconColor' => 'text-emerald-600', 'title' => 'Berhasil'],
        'error', 'danger' => ['box' => 'border-rose-400 bg-rose-50 text-rose-950', 'icon' => 'x-circle', 'iconColor' => 'text-rose-600', 'title' => 'Gagal'],
        'warning' => ['box' => 'border-amber-400 bg-amber-50 text-amber-950', 'icon' => 'warning', 'iconColor' => 'text-amber-600', 'title' => 'Perhatian'],
        default => ['box' => 'border-sky-400 bg-sky-50 text-sky-950', 'icon' => 'info', 'iconColor' => 'text-sky-600', 'title' => 'Informasi'],
    };
    $heading = $title ?? ($message ? $config['title'] : null);
@endphp

<div role="alert"
     @if ($dismissible) x-data="{ show: true }" x-show="show" x-transition.opacity @endif
     {{ $attributes->merge(['class' => 'flex items-start gap-3 rounded-lg border px-4 py-3 text-sm ' . $config['box']]) }}>
    <x-icon :name="$config['icon']" class="mt-0.5 h-5 w-5 {{ $config['iconColor'] }}" />
    <div class="min-w-0 flex-1 leading-relaxed">
        @if ($heading)
            <p class="font-semibold">{{ $heading }}</p>
        @endif
        @if ($message)
            <p>{{ $message }}</p>
        @endif
        {{ $slot }}
    </div>
    @if ($dismissible)
        <button type="button" @click="show = false" class="inline-flex shrink-0 items-center gap-1 rounded-lg px-2 py-0.5 text-xs font-semibold hover:bg-white/70">
            <x-icon name="x" class="h-4 w-4" /> {{ __('Tutup') }}
        </button>
    @endif
</div>
