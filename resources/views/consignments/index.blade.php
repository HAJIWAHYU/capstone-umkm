<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Barang Titipan Masuk') }}"
                       description="{{ __('Riwayat serah terima barang titipan dari mitra ke Gudang Base.') }}">
            @can('create', App\Models\Consignment::class)
                <x-slot name="actions">
                    <a href="{{ route('consignments.create') }}" class="btn-primary">
                        <x-icon name="plus" /> {{ __('Terima Barang') }}
                    </a>
                </x-slot>
            @endcan
        </x-page-header>
    </x-slot>

    <div class="card">
        {{-- Filter --}}
        <form method="GET" action="{{ route('consignments.index') }}" class="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:flex-wrap sm:items-end">
            <div class="min-w-0 sm:min-w-[14rem] sm:flex-1">
                <label for="search" class="form-label">{{ __('Cari') }}</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                    <input type="text" id="search" name="search" value="{{ $search }}" placeholder="{{ __('No. surat, nama mitra, kode...') }}" class="form-input pl-9">
                </div>
            </div>

            @if($members->isNotEmpty())
                <div class="sm:w-56">
                    <label for="member_id" class="form-label">{{ __('Mitra') }}</label>
                    <select id="member_id" name="member_id" class="form-select">
                        <option value="">{{ __('Semua Mitra') }}</option>
                        @foreach($members as $m)
                            <option value="{{ $m->id }}" {{ $selectedMemberId == $m->id ? 'selected' : '' }}>
                                {{ $m->name }} ({{ $m->member_code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="sm:w-40">
                <label for="date_from" class="form-label">{{ __('Dari Tanggal') }}</label>
                <input type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" class="form-input">
            </div>

            <div class="sm:w-40">
                <label for="date_to" class="form-label">{{ __('Sampai Tanggal') }}</label>
                <input type="date" id="date_to" name="date_to" value="{{ $dateTo }}" class="form-input">
            </div>

            <div class="flex gap-2">
                <button type="submit" class="btn-secondary">{{ __('Cari') }}</button>
                @if($search || $selectedMemberId || $dateFrom || $dateTo)
                    <a href="{{ route('consignments.index') }}" class="btn-ghost" title="{{ __('Reset Filter') }}">{{ __('Reset') }}</a>
                @endif
            </div>
        </form>

        {{-- Tabel --}}
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('No. Surat') }}</th>
                        <th>{{ __('Tanggal Masuk') }}</th>
                        <th>{{ __('Mitra') }}</th>
                        <th>{{ __('Penerima') }}</th>
                        <th class="text-right">{{ __('Jenis Produk') }}</th>
                        <th class="text-right">{{ __('Total Barang') }}</th>
                        <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($consignments as $consignment)
                        <tr>
                            <td>
                                <a href="{{ route('consignments.show', $consignment) }}" class="font-medium text-gray-900 hover:text-brand-700">
                                    {{ $consignment->consignment_number }}
                                </a>
                            </td>
                            <td class="whitespace-nowrap">
                                {{ $consignment->consignment_date->translatedFormat('d M Y') }}
                            </td>
                            <td>
                                <div class="text-gray-900">{{ $consignment->member?->name ?? '-' }}</div>
                                <div class="text-xs text-gray-500">{{ $consignment->member?->member_code }}</div>
                            </td>
                            <td class="text-gray-500">
                                {{ $consignment->receivedByUser?->name ?? '-' }}
                            </td>
                            <td class="text-right tabular-nums">
                                {{ $consignment->details->count() }} <span class="text-xs text-gray-500">jenis</span>
                            </td>
                            <td class="text-right font-medium text-gray-900 tabular-nums whitespace-nowrap">
                                {{ number_format($consignment->details->sum('quantity'), 0, ',', '.') }} <span class="text-xs font-normal text-gray-500">pcs</span>
                            </td>
                            <td class="text-right">
                                <a href="{{ route('consignments.show', $consignment) }}" class="btn-ghost btn-sm">{{ __('Detail') }}</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="!p-0">
                                <x-empty-state icon="truck"
                                               title="{{ __('Belum ada riwayat penerimaan barang.') }}"
                                               description="{{ ($search || $selectedMemberId || $dateFrom || $dateTo) ? __('Tidak ada data yang cocok dengan filter.') : __('Penerimaan barang titipan akan muncul di sini.') }}">
                                    @can('create', App\Models\Consignment::class)
                                        <a href="{{ route('consignments.create') }}" class="btn-primary btn-sm">
                                            <x-icon name="plus" /> {{ __('Terima Barang') }}
                                        </a>
                                    @endcan
                                </x-empty-state>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($consignments->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $consignments->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
