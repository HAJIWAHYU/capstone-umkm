<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Data Mitra') }}"
                       description="{{ __('Kelola mitra produsen, setujui pendaftar baru, dan atur akun login member.') }}">
            @can('create', App\Models\Member::class)
                <x-slot name="actions">
                    <a href="{{ route('members.create') }}" class="btn-primary">
                        <x-icon name="plus" /> {{ __('Tambah Mitra') }}
                    </a>
                </x-slot>
            @endcan
        </x-page-header>
    </x-slot>

    @if ($pendingCount > 0)
        <x-alert type="warning"
                 :title="__('Menunggu Persetujuan')"
                 :message="__('Terdapat :count mitra yang belum aktif / menunggu persetujuan. Klik tombol Setujui pada baris mitra untuk mengaktifkan.', ['count' => $pendingCount])" />
    @endif

    <div class="card">
        {{-- Pencarian & Filter --}}
        <form method="GET" action="{{ route('members.index') }}" class="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('Cari nama, kode, nomor HP, atau email mitra...') }}" class="form-input pl-9">
            </div>

            <div class="flex flex-wrap gap-2">
                <select name="status" class="form-select w-auto">
                    <option value="all" {{ ($status ?? 'all') === 'all' ? 'selected' : '' }}>{{ __('Semua Status') }}</option>
                    <option value="pending" {{ ($status ?? 'all') === 'pending' ? 'selected' : '' }}>{{ __('Menunggu / Nonaktif') }}</option>
                    <option value="active" {{ ($status ?? 'all') === 'active' ? 'selected' : '' }}>{{ __('Aktif') }}</option>
                </select>
                <button type="submit" class="btn-secondary">{{ __('Cari') }}</button>
                @if ($search || ($status ?? 'all') !== 'all')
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
                                <div class="text-xs text-gray-500">
                                    <span class="font-mono">{{ $member->member_code }}</span>
                                    @if ($member->user)
                                        &bull; {{ $member->user->email }}
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="text-gray-900">{{ $member->phone ?? '-' }}</div>
                                <div class="max-w-xs truncate text-xs text-gray-500">{{ $member->address ?? '-' }}</div>
                            </td>
                            <td class="text-right tabular-nums">{{ $member->products_count }}</td>
                            <td>
                                @if ($member->is_active)
                                    <x-status-badge status="AKTIF" />
                                @else
                                    <span class="badge-warning">{{ __('Menunggu Persetujuan') }}</span>
                                @endif
                            </td>
                            <td class="text-right">
                                <div class="flex flex-wrap justify-end gap-1">
                                    @if (! $member->is_active)
                                        @can('update', $member)
                                            <form method="POST" action="{{ route('members.approve', $member) }}">
                                                @csrf
                                                <button type="submit" class="btn-primary btn-sm">{{ __('Setujui') }}</button>
                                            </form>
                                        @endcan
                                    @endif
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
                                               description="{{ $search ? __('Tidak ada data mitra yang cocok.') : __('Mitra yang mendaftar akan muncul otomatis di sini.') }}" />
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
