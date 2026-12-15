<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ auth()->user()->isOwner() ? __('Rincian Titip Jual') : __('Barang Titipan Masuk') }}"
                       description="{{ __('Riwayat serah terima barang titipan dari mitra ke Gudang Base.') }}">
            <x-slot name="actions">
                @if (auth()->user()->isOwner())
                    <a href="{{ request()->fullUrlWithoutQuery(['view', 'page']) }}" class="btn-ghost">
                        <x-icon name="arrow-left" /> {{ __('Ringkasan Laporan') }}
                    </a>
                @endif
                @can('create', App\Models\Consignment::class)
                    <a href="{{ route('consignments.create') }}" class="btn-primary">
                        <x-icon name="plus" /> {{ __('Terima Barang') }}
                    </a>
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="card">
        {{-- Filter --}}
        @include('consignments.filters', ['transactionView' => auth()->user()->isOwner()])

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
