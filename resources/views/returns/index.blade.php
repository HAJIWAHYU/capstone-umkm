<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Retur Produk') }}"
                       description="{{ __('Pengembalian produk titipan dari lapak cabang ke Gudang Base.') }}">
            @can('create', App\Models\ProductReturn::class)
                <x-slot name="actions">
                    <a href="{{ route('returns.create') }}" class="btn-primary">
                        <x-icon name="plus" /> {{ __('Ajukan Retur Baru') }}
                    </a>
                </x-slot>
            @endcan
        </x-page-header>
    </x-slot>

    <div class="card">
        {{-- Filter --}}
        <form method="GET" action="{{ route('returns.index') }}" class="grid grid-cols-1 gap-3 border-b border-gray-100 p-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
            <div class="lg:col-span-2">
                <label for="search" class="form-label">{{ __('Cari') }}</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input type="text" id="search" name="search" value="{{ $search }}" placeholder="{{ __('No. retur, lapak, catatan...') }}" class="form-input pl-9">
                </div>
            </div>

            @if($availableLapaks->isNotEmpty())
                <div>
                    <label for="lapak_id" class="form-label">{{ __('Lapak') }}</label>
                    <select id="lapak_id" name="lapak_id" class="form-select">
                        <option value="">{{ __('Semua Lapak') }}</option>
                        @foreach($availableLapaks as $l)
                            <option value="{{ $l->id }}" {{ $selectedLapakId == $l->id ? 'selected' : '' }}>
                                {{ $l->lapak_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label for="status" class="form-label">{{ __('Status') }}</label>
                <select id="status" name="status" class="form-select">
                    <option value="">{{ __('Semua Status') }}</option>
                    <option value="DIAJUKAN_LAPAK" {{ $selectedStatus === 'DIAJUKAN_LAPAK' ? 'selected' : '' }}>{{ __('Diajukan Lapak') }}</option>
                    <option value="DITERIMA_BASE" {{ $selectedStatus === 'DITERIMA_BASE' ? 'selected' : '' }}>{{ __('Diterima Base') }}</option>
                    <option value="SELESAI" {{ $selectedStatus === 'SELESAI' ? 'selected' : '' }}>{{ __('Selesai') }}</option>
                    <option value="DIBATALKAN" {{ $selectedStatus === 'DIBATALKAN' ? 'selected' : '' }}>{{ __('Dibatalkan') }}</option>
                </select>
            </div>

            <div>
                <label for="date_from" class="form-label">{{ __('Dari Tanggal') }}</label>
                <input type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" class="form-input">
            </div>

            <div>
                <label for="date_to" class="form-label">{{ __('Sampai Tanggal') }}</label>
                <input type="date" id="date_to" name="date_to" value="{{ $dateTo }}" class="form-input">
            </div>

            <div class="flex gap-2 sm:col-span-2 lg:col-span-6 lg:justify-end">
                <button type="submit" class="btn-secondary">
                    <x-icon name="filter" /> {{ __('Terapkan') }}
                </button>
                @if($search || $selectedLapakId || $selectedStatus || $dateFrom || $dateTo)
                    <a href="{{ route('returns.index') }}" class="btn-ghost">{{ __('Reset') }}</a>
                @endif
            </div>
        </form>

        {{-- Tabel --}}
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Nomor Retur') }}</th>
                        <th>{{ __('Tanggal') }}</th>
                        <th>{{ __('Lapak') }}</th>
                        <th>{{ __('Pengaju') }}</th>
                        <th class="text-right">{{ __('Jumlah') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($returns as $ret)
                        <tr>
                            <td>
                                <a href="{{ route('returns.show', $ret) }}" class="font-medium text-gray-900 hover:text-brand-700">
                                    {{ $ret->return_number }}
                                </a>
                            </td>
                            <td class="whitespace-nowrap">
                                {{ $ret->return_date ? $ret->return_date->translatedFormat('d M Y') : '-' }}
                            </td>
                            <td class="text-gray-900">
                                {{ $ret->lapak->lapak_name ?? '-' }}
                            </td>
                            <td>
                                {{ $ret->recordedBy->name ?? '-' }}
                            </td>
                            <td class="money text-right">
                                <span class="font-medium text-gray-900">{{ $ret->details->sum('quantity') }} pcs</span>
                                <div class="text-xs text-gray-500">{{ $ret->details->count() }} jenis</div>
                            </td>
                            <td>
                                <x-status-badge :status="$ret->status" />
                            </td>
                            <td class="text-right">
                                <a href="{{ route('returns.show', $ret) }}" class="btn-ghost btn-sm">{{ __('Detail') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="!p-0">
                                <x-empty-state icon="return"
                                               title="{{ __('Belum ada riwayat retur') }}"
                                               description="{{ __('Pengajuan retur dari lapak ke base akan muncul di sini.') }}" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($returns->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $returns->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
