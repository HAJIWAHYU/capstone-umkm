<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <div>
                <h2 class="font-bold text-2xl text-gray-800 dark:text-gray-100 leading-tight">
                    {{ __('Data Anggota: :name', ['name' => $member->name]) }}
                </h2>
                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">
                    {{ __('Profil resmi mitra titip jual UMKM.') }}
                </p>
            </div>
            <a href="{{ route('dashboard') }}" class="text-xs font-semibold text-gray-600 dark:text-gray-300 hover:text-gray-900 underline">
                &larr; {{ __('Kembali ke Dashboard') }}
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow-sm rounded-xl p-6 border border-gray-100 dark:border-gray-700 space-y-4">
                <div class="flex items-center justify-between pb-4 border-b border-gray-100 dark:border-gray-700">
                    <div>
                        <span class="text-xs uppercase font-semibold text-gray-400">{{ __('Kode Anggota') }}</span>
                        <h3 class="text-xl font-mono font-bold text-gray-900 dark:text-gray-100">{{ $member->member_code }}</h3>
                    </div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold {{ $member->is_active ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-red-100 text-red-800' }}">
                        {{ $member->is_active ? 'Status Anggota: Aktif' : 'Status Anggota: Non-Aktif' }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    <div>
                        <span class="text-xs text-gray-400 block">{{ __('Nama Mitra / Usaha') }}</span>
                        <span class="text-gray-700 dark:text-gray-300 font-semibold">{{ $member->name }}</span>
                    </div>
                    <div>
                        <span class="text-xs text-gray-400 block">{{ __('Nomor Telepon') }}</span>
                        <span class="text-gray-700 dark:text-gray-300 font-medium">{{ $member->phone }}</span>
                    </div>
                    <div class="md:col-span-2">
                        <span class="text-xs text-gray-400 block">{{ __('Alamat') }}</span>
                        <span class="text-gray-700 dark:text-gray-300 font-medium">{{ $member->address ?? '-' }}</span>
                    </div>
                </div>

                <div class="p-4 rounded-lg bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800/40 text-emerald-800 dark:text-emerald-300 text-xs">
                    🛡️ {{ __('Otorisasi Server-Side Anti-IDOR Berhasil: Anda hanya dapat mengakses data anggota ini karena terikat sah pada identitas akun Anda.') }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
