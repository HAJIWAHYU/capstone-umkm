<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Surat Retur: :number', ['number' => $return->return_number]) }}"
                       description="{{ __('Pengembalian barang titipan dari lapak cabang ke Gudang Base.') }}"
                       :back="route('returns.index')">
            <div class="mt-2">
                <x-status-badge :status="$return->status" />
            </div>

            <x-slot name="actions">
                @can('cancel', $return)
                    <form method="POST" action="{{ route('returns.cancel', $return) }}" onsubmit="return confirm('Apakah Anda yakin ingin MEMBATALKAN pengajuan retur ini? Stok di lapak akan dikembalikan secara otomatis.')">
                        @csrf
                        <button type="submit" class="btn-secondary text-rose-600 hover:text-rose-700">
                            <x-icon name="x-circle" /> {{ __('Batalkan Retur') }}
                        </button>
                    </form>
                @endcan

                @can('receive', $return)
                    <form method="POST" action="{{ route('returns.receive', $return) }}" onsubmit="return confirm('Apakah Anda yakin barang fisik retur ini sudah sampai dan diterima di Gudang Base?')">
                        @csrf
                        <button type="submit" class="btn-primary">
                            <x-icon name="check" /> {{ __('Konfirmasi Terima di Base') }}
                        </button>
                    </form>
                @endcan

                @can('complete', $return)
                    <form method="POST" action="{{ route('returns.complete', $return) }}" onsubmit="return confirm('Apakah seluruh pemeriksaan barang retur ini telah selesai?')">
                        @csrf
                        <button type="submit" class="btn-primary">
                            <x-icon name="check-circle" /> {{ __('Selesaikan Retur') }}
                        </button>
                    </form>
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    @if($errors->any())
        <x-alert type="error" :message="$errors->first()" />
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Informasi retur --}}
        <x-card title="{{ __('Informasi Retur') }}" class="lg:col-span-2">
            <dl class="dl -my-3">
                <div class="dl-row">
                    <dt>{{ __('Lapak Asal') }}</dt>
                    <dd>
                        {{ $return->lapak->lapak_name ?? '-' }}
                        <div class="text-xs font-normal text-gray-500">{{ $return->lapak->address ?? 'Base Pusat' }}</div>
                    </dd>
                </div>
                <div class="dl-row">
                    <dt>{{ __('Tanggal Pengajuan') }}</dt>
                    <dd>
                        {{ $return->return_date ? $return->return_date->translatedFormat('d F Y') : '-' }}
                        <span class="font-normal text-gray-500">{{ $return->created_at ? $return->created_at->format('H:i') . ' WIB' : '' }}</span>
                    </dd>
                </div>
                <div class="dl-row">
                    <dt>{{ __('Petugas Pengaju') }}</dt>
                    <dd>
                        {{ $return->recordedBy->name ?? '-' }}
                        <div class="text-xs font-normal text-gray-500">{{ $return->recordedBy->role?->name ?? 'Kasir Lapak' }}</div>
                    </dd>
                </div>
                @if($return->notes)
                    <div class="dl-row">
                        <dt>{{ __('Catatan') }}</dt>
                        <dd class="whitespace-pre-line font-normal text-gray-700">{{ $return->notes }}</dd>
                    </div>
                @endif
            </dl>
        </x-card>

        {{-- Ringkasan --}}
        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-1">
            <x-stat-card label="{{ __('Total Barang Diretur') }}"
                         value="{{ $return->details->sum('quantity') }} pcs"
                         icon="return" />
            <x-stat-card label="{{ __('Jenis Produk') }}"
                         value="{{ $return->details->count() }}"
                         hint="{{ __('jenis produk titipan') }}"
                         icon="cube" />
        </div>
    </div>

    {{-- Rincian barang --}}
    <x-card title="{{ __('Rincian Barang') }}" description="{{ __('Produk mitra yang dikembalikan dari lapak.') }}" :padding="false">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="w-12">#</th>
                        <th>{{ __('Produk') }}</th>
                        <th>{{ __('Mitra') }}</th>
                        <th>{{ __('No. Konsinyasi') }}</th>
                        <th class="text-right">{{ __('Jumlah') }}</th>
                        <th>{{ __('Alasan') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($return->details as $index => $item)
                        @php
                            $cd = $item->consignmentDetail;
                            $prod = $cd?->product;
                        @endphp
                        <tr>
                            <td class="text-xs text-gray-400 tabular-nums">
                                {{ $index + 1 }}
                            </td>
                            <td>
                                <div class="font-medium text-gray-900">
                                    {{ $prod?->product_name ?? '-' }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $prod?->product_code ?? '-' }}
                                </div>
                            </td>
                            <td>
                                {{ $prod?->member?->name ?? '-' }}
                            </td>
                            <td class="text-gray-500">
                                {{ $cd?->consignment?->consignment_number ?? '-' }}
                            </td>
                            <td class="money text-right font-medium text-gray-900">
                                {{ $item->quantity }} pcs
                            </td>
                            <td>
                                {{ $item->reason ?? '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="4" class="text-right">
                            {{ __('Total') }}
                        </td>
                        <td class="money text-right">
                            {{ $return->details->sum('quantity') }} pcs
                        </td>
                        <td></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-card>
</x-app-layout>
