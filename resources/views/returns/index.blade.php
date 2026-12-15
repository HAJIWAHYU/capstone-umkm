<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ auth()->user()->isOwner() ? __('Rincian Retur') : __('Retur Produk') }}"
                       description="{{ __('Pengembalian produk titipan dari lapak cabang ke Gudang Base.') }}">
            <x-slot name="actions">
                @if (auth()->user()->isOwner())
                    <a href="{{ request()->fullUrlWithoutQuery(['view', 'page']) }}" class="btn-ghost">
                        <x-icon name="arrow-left" /> {{ __('Ringkasan Laporan') }}
                    </a>
                @endif
                @can('create', App\Models\ProductReturn::class)
                    <a href="{{ route('returns.create') }}" class="btn-primary">
                        <x-icon name="plus" /> {{ __('Ajukan Retur Baru') }}
                    </a>
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="card">
        {{-- Filter --}}
        @include('returns.filters', ['transactionView' => auth()->user()->isOwner()])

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
