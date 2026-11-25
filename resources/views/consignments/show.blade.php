<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Surat Masuk: :number', ['number' => $consignment->consignment_number]) }}"
                       :back="route('consignments.index')">
            <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-gray-500">
                <span class="badge-success">
                    {{ __('Tercatat di Base') }}
                </span>
                <span>{{ __('Diterima') }} {{ $consignment->consignment_date->translatedFormat('d F Y') }}</span>
            </div>
            <x-slot name="actions">
                <button type="button" onclick="window.print()" class="btn-secondary">
                    <x-icon name="printer" /> {{ __('Cetak Surat Serah Terima') }}
                </button>
            </x-slot>
        </x-page-header>
    </x-slot>

    {{-- Ringkasan --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <x-stat-card label="{{ __('Total Barang Masuk') }}"
                     value="{{ number_format($totalUnits, 0, ',', '.') }} pcs"
                     hint="{{ count($consignment->details) }} {{ __('jenis item barang') }}"
                     icon="cube" />
        <x-stat-card label="{{ __('Estimasi Nilai Jual') }}"
                     value="Rp {{ number_format($totalSellingValue, 0, ',', '.') }}"
                     hint="{{ __('Total omzet jika semua terjual') }}"
                     icon="cart" tone="brand" />
        <x-stat-card label="{{ __('Potensi Hak Pokok Mitra') }}"
                     value="Rp {{ number_format($totalMemberValue, 0, ',', '.') }}"
                     hint="{{ __('Kewajiban bayar ke mitra jika terjual') }}"
                     icon="wallet" />
        <x-stat-card label="{{ __('Potensi Fee Pengelolaan') }}"
                     value="Rp {{ number_format($totalOwnerFeeValue, 0, ',', '.') }}"
                     hint="{{ __('Estimasi margin bagi hasil UMKM') }}"
                     icon="banknotes" />
    </div>

    {{-- Pihak serah terima --}}
    <x-card title="{{ __('Informasi Serah Terima') }}">
        <dl class="dl -my-3">
            <div class="dl-row">
                <dt>{{ __('Mitra Penitip') }}</dt>
                <dd>
                    @if($consignment->member)
                        <a href="{{ route('members.show', $consignment->member) }}" class="link">
                            {{ $consignment->member->name }}
                        </a>
                    @else
                        -
                    @endif
                    <span class="ml-1 text-xs font-normal text-gray-500">{{ $consignment->member?->member_code }}</span>
                </dd>
            </div>
            <div class="dl-row">
                <dt>{{ __('Petugas Penerima') }}</dt>
                <dd>
                    {{ $consignment->receivedByUser?->name ?? '-' }}
                    <span class="ml-1 text-xs font-normal text-gray-500">{{ $consignment->receivedByUser?->email }}</span>
                </dd>
            </div>
            <div class="dl-row">
                <dt>{{ __('Waktu Pencatatan') }}</dt>
                <dd>{{ $consignment->created_at?->translatedFormat('d F Y H:i') ?? '-' }} <span class="text-xs font-normal text-gray-500">WIB</span></dd>
            </div>
            <div class="dl-row">
                <dt>{{ __('Catatan') }}</dt>
                <dd class="!font-normal text-gray-700">{{ $consignment->notes ?: __('Tidak ada catatan khusus.') }}</dd>
            </div>
        </dl>
    </x-card>

    {{-- Rincian item --}}
    <x-card title="{{ __('Rincian Produk & Harga Disepakati') }}"
            description="{{ __('Harga di bawah tersimpan permanen untuk menjamin keadilan perhitungan bagi hasil.') }}"
            :padding="false">
        <x-slot name="actions">
            <span class="badge-neutral">{{ count($consignment->details) }} {{ __('baris item') }}</span>
        </x-slot>

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th class="w-10">#</th>
                        <th>{{ __('Produk') }}</th>
                        <th>{{ __('Lapak Penempatan') }}</th>
                        <th class="text-right">{{ __('Jumlah') }}</th>
                        <th class="text-right">{{ __('Harga Pokok') }}</th>
                        <th class="text-right">{{ __('Fee UMKM') }}</th>
                        <th class="text-right">{{ __('Harga Jual') }}</th>
                        <th class="text-right">{{ __('Subtotal') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($consignment->details as $index => $detail)
                        <tr>
                            <td class="text-xs text-gray-400 tabular-nums">{{ $index + 1 }}</td>
                            <td>
                                @if($detail->product)
                                    <a href="{{ route('products.show', $detail->product) }}" class="font-medium text-gray-900 hover:text-brand-700">
                                        {{ $detail->product->product_name }}
                                    </a>
                                @else
                                    -
                                @endif
                                <div class="text-xs text-gray-500">{{ $detail->product?->product_code }}</div>
                            </td>
                            <td>{{ $detail->lapak?->lapak_name ?? '-' }}</td>
                            <td class="text-right tabular-nums whitespace-nowrap">
                                {{ number_format($detail->quantity, 0, ',', '.') }} <span class="text-xs text-gray-500">pcs</span>
                            </td>
                            <td class="money text-right">Rp {{ number_format((float) $detail->member_price_snapshot, 0, ',', '.') }}</td>
                            <td class="money text-right">Rp {{ number_format((float) $detail->owner_fee_snapshot, 0, ',', '.') }}</td>
                            <td class="money text-right">Rp {{ number_format((float) $detail->selling_price_snapshot, 0, ',', '.') }}</td>
                            <td class="money text-right font-medium text-gray-900">Rp {{ number_format($detail->quantity * (float) $detail->selling_price_snapshot, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="3" class="text-right">{{ __('Total') }}</td>
                        <td class="text-right tabular-nums whitespace-nowrap">{{ number_format($totalUnits, 0, ',', '.') }} pcs</td>
                        <td colspan="3"></td>
                        <td class="money text-right text-brand-700">Rp {{ number_format($totalSellingValue, 0, ',', '.') }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </x-card>
</x-app-layout>
