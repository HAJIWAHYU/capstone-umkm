<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Dashboard') }}" description="{{ __('Selamat datang di :name.', ['name' => config('app.display_name')]) }}" />
    </x-slot>

    <x-card>
        <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-brand-50 text-brand-700">
                <x-icon name="check-circle" class="h-5 w-5" />
            </span>
            <p class="text-sm text-gray-700">{{ __('Anda sudah berhasil masuk. Gunakan menu navigasi untuk mulai bekerja.') }}</p>
        </div>
    </x-card>
</x-app-layout>
