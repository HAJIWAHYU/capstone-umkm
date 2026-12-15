@php
    $authUser = Auth::user();
    $roleLabel = $authUser->isAdminLapak()
        ? __('Karyawan')
        : str_replace('_', ' ', strtoupper($authUser->role?->name ?? 'PENGGUNA'));
    $initials = collect(preg_split('/\s+/', trim($authUser->name)))
        ->filter()->take(2)
        ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('');
@endphp

{{-- Brand --}}
<div class="flex h-16 shrink-0 items-center border-b border-gray-200 px-5">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
        <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-brand-600 text-white">
            <x-application-logo class="h-5 w-5" />
        </span>
        <span class="leading-tight">
            <span class="block text-sm font-bold text-gray-900">{{ config('app.display_name') }}</span>
            <span class="block pr-16 text-xs text-gray-600 lg:pr-0">Titip Jual &amp; Kasir</span>
        </span>
    </a>
</div>

{{-- Menu --}}
<nav class="flex-1 space-y-5 overflow-y-auto px-3 py-4">
    @include('layouts.sidebar-menu')
</nav>

{{-- Pengguna --}}
<div class="shrink-0 space-y-2 border-t border-gray-200 bg-gray-50 p-3">
    <div class="flex items-center gap-3">
        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-800">
            {{ $initials ?: 'U' }}
        </span>
        <div class="min-w-0 flex-1">
            <p class="truncate text-sm font-semibold text-gray-900">{{ $authUser->name }}</p>
            <p class="truncate text-[11px] font-medium tracking-wide text-gray-600">{{ $roleLabel }}</p>
        </div>
    </div>
    <a href="{{ route('profile.edit') }}" class="btn-secondary btn-sm w-full !justify-start">
        <x-icon name="user" /> {{ __('Profil Saya') }}
    </a>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-sm w-full !justify-start border-rose-200 bg-white text-rose-700 hover:bg-rose-50">
            <x-icon name="logout" /> {{ __('Keluar dari Aplikasi') }}
        </button>
    </form>
</div>
