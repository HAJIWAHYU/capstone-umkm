<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Data Lapak') }}"
                       description="{{ __('Daftar cabang penjualan UMKM beserta admin kasir yang bertugas.') }}">
            @can('create', App\Models\Lapak::class)
                <x-slot name="actions">
                    <a href="{{ route('lapaks.create') }}" class="btn-primary">
                        <x-icon name="plus" /> {{ __('Tambah Lapak') }}
                    </a>
                </x-slot>
            @endcan
        </x-page-header>
    </x-slot>

    <div class="card">
        {{-- Pencarian --}}
        <form method="GET" action="{{ route('lapaks.index') }}" class="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('Cari nama lapak atau alamat...') }}" class="form-input pl-9">
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn-secondary">{{ __('Cari') }}</button>
                @if ($search)
                    <a href="{{ route('lapaks.index') }}" class="btn-ghost">{{ __('Reset') }}</a>
                @endif
            </div>
        </form>

        {{-- Tabel --}}
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Lapak') }}</th>
                        <th>{{ __('Ongkos Kirim') }}</th>
                        <th>{{ __('Admin Lapak Aktif') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lapaks as $lapak)
                        <tr>
                            <td>
                                <a href="{{ route('lapaks.show', $lapak) }}" class="font-medium text-gray-900 hover:text-brand-700">{{ $lapak->lapak_name }}</a>
                                <div class="max-w-xs truncate text-xs text-gray-500">{{ $lapak->address ?: '-' }}</div>
                            </td>
                            <td>
                                <div class="flex flex-col items-start gap-1">
                                    @if ($lapak->use_shipping)
                                        <span class="badge-info">{{ __('Ada Ongkir') }}</span>
                                    @else
                                        <span class="badge-neutral">{{ __('Bebas Ongkir') }}</span>
                                    @endif
                                    <span class="text-xs text-gray-500">
                                        {{ $lapak->allow_direct_consignment ? __('Stok masuk: Admin Lapak') : __('Stok masuk: Admin Pusat') }}
                                    </span>
                                </div>
                            </td>
                            <td>
                                @php
                                    $activeAdmins = $lapak->userLapaks->pluck('user.name')->filter()->unique()->values();
                                @endphp
                                @if ($activeAdmins->isNotEmpty())
                                    <div class="text-sm text-gray-900">{{ $activeAdmins->join(', ') }}</div>
                                    <div class="text-xs text-gray-500">{{ $activeAdmins->count() }} {{ __('admin bertugas') }}</div>
                                @else
                                    <span class="text-xs text-gray-500">{{ __('Belum ada admin') }}</span>
                                @endif
                            </td>
                            <td>
                                <x-status-badge :status="$lapak->is_active ? 'AKTIF' : 'NONAKTIF'" />
                            </td>
                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('lapaks.show', $lapak) }}" class="btn-ghost btn-sm">{{ __('Detail & Admin') }}</a>
                                    @can('update', $lapak)
                                        <a href="{{ route('lapaks.edit', $lapak) }}" class="btn-ghost btn-sm">{{ __('Ubah') }}</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="!p-0">
                                <x-empty-state icon="store"
                                               title="{{ __('Belum ada lapak') }}"
                                               description="{{ $search ? __('Tidak ada lapak yang cocok dengan pencarian.') : __('Tambahkan lapak cabang penjualan pertama Anda.') }}" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($lapaks->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $lapaks->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
