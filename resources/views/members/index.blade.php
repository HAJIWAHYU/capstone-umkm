<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Data Mitra') }}"
                       description="{{ __('Mitra produsen yang menitipkan produk di UMKM.') }}">
            @can('create', App\Models\Member::class)
                <x-slot name="actions">
                    <a href="{{ route('members.create') }}" class="btn-primary">
                        <x-icon name="plus" /> {{ __('Tambah Mitra') }}
                    </a>
                </x-slot>
            @endcan
        </x-page-header>
    </x-slot>

    <div class="card">
        {{-- Pencarian --}}
        <form method="GET" action="{{ route('members.index') }}" class="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('Cari nama, kode, atau nomor HP mitra...') }}" class="form-input pl-9">
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn-secondary">{{ __('Cari') }}</button>
                @if ($search)
                    <a href="{{ route('members.index') }}" class="btn-ghost">{{ __('Reset') }}</a>
                @endif
            </div>
        </form>

        {{-- Tabel --}}
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Mitra') }}</th>
                        <th>{{ __('Kontak & Alamat') }}</th>
                        <th class="text-right">{{ __('Produk') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($members as $member)
                        <tr>
                            <td>
                                <a href="{{ route('members.show', $member) }}" class="font-medium text-gray-900 hover:text-brand-700">{{ $member->name }}</a>
                                <div class="text-xs text-gray-500">{{ $member->member_code }}</div>
                            </td>
                            <td>
                                <div class="text-gray-900">{{ $member->phone ?? '-' }}</div>
                                <div class="max-w-xs truncate text-xs text-gray-500">{{ $member->address ?? '-' }}</div>
                            </td>
                            <td class="text-right tabular-nums">{{ $member->products_count }}</td>
                            <td>
                                <x-status-badge :status="$member->is_active ? 'AKTIF' : 'NONAKTIF'" />
                            </td>
                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('members.show', $member) }}" class="btn-ghost btn-sm">{{ __('Detail') }}</a>
                                    @can('update', $member)
                                        <a href="{{ route('members.edit', $member) }}" class="btn-ghost btn-sm">{{ __('Ubah') }}</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="!p-0">
                                <x-empty-state icon="users"
                                               title="{{ __('Tidak ada mitra') }}"
                                               description="{{ $search ? __('Tidak ada data mitra yang cocok.') : __('Mitra yang didaftarkan akan muncul di sini.') }}" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($members->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $members->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
