{{-- Desktop sidebar --}}
<aside class="hidden border-r border-gray-200 bg-white lg:fixed lg:inset-y-0 lg:z-30 lg:flex lg:w-64 lg:flex-col">
    @include('layouts.partials.sidebar-content')
</aside>

{{-- Mobile drawer --}}
<div x-show="sidebarOpen" x-cloak class="relative z-50 lg:hidden" role="dialog" aria-modal="true">
    <div x-show="sidebarOpen"
         x-transition:enter="transition-opacity ease-linear duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
         x-transition:leave="transition-opacity ease-linear duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
         @click="sidebarOpen = false"
         class="fixed inset-0 bg-gray-900/40"></div>

    <div x-show="sidebarOpen"
         x-transition:enter="transition ease-out duration-200 transform" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
         x-transition:leave="transition ease-in duration-150 transform" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full"
         class="fixed inset-y-0 left-0 flex w-72 max-w-[85%] flex-col bg-white shadow-xl">
        <button type="button" @click="sidebarOpen = false" class="btn-secondary btn-sm absolute right-3 top-4 z-10">
            <x-icon name="x" /> {{ __('Tutup') }}
        </button>
        @include('layouts.partials.sidebar-content')
    </div>
</div>
