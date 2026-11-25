<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ $product->product_name }}"
                       description="{{ __('Kode Produk (SKU):') }} {{ $product->product_code }}"
                       :back="route('products.index')">
            <div class="mt-2">
                <x-status-badge :status="$product->is_active ? 'AKTIF' : 'NONAKTIF'" />
            </div>

            @can('update', $product)
                <x-slot name="actions">
                    <a href="{{ route('products.edit', $product) }}" class="btn-secondary">
                        <x-icon name="pencil" /> {{ __('Ubah Data') }}
                    </a>
                </x-slot>
            @endcan
        </x-page-header>
    </x-slot>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Informasi Produk & Kepemilikan --}}
        <div class="space-y-6 lg:col-span-2">
            <x-card title="{{ __('Informasi Produk') }}">
                <dl class="dl -my-3">
                    <div class="dl-row">
                        <dt>{{ __('Kode Produk') }}</dt>
                        <dd>{{ $product->product_code }}</dd>
                    </div>
                    <div class="dl-row">
                        <dt>{{ __('Nama Produk') }}</dt>
                        <dd>{{ $product->product_name }}</dd>
                    </div>
                    <div class="dl-row">
                        <dt>{{ __('Mitra Pemilik') }}</dt>
                        <dd>
                            @if($product->member)
                                <a href="{{ route('members.show', $product->member) }}" class="link">{{ $product->member->name }}</a>
                                <span class="text-xs font-normal text-gray-500">({{ $product->member->member_code }})</span>
                            @else
                                <span class="text-gray-400">-</span>
                            @endif
                        </dd>
                    </div>
                    <div class="dl-row">
                        <dt>{{ __('Status Produk') }}</dt>
                        <dd>{{ $product->is_active ? __('Aktif (Bisa dititipkan)') : __('Nonaktif') }}</dd>
                    </div>
                    <div class="dl-row">
                        <dt>{{ __('Riwayat Titip Jual') }}</dt>
                        <dd class="tabular-nums">{{ $consignmentHistoryCount }} {{ __('kali masuk') }}</dd>
                    </div>
                    <div class="dl-row">
                        <dt>{{ __('Tanggal Didaftarkan') }}</dt>
                        <dd class="!font-normal">{{ $product->created_at?->translatedFormat('d F Y H:i') ?? '-' }} WIB</dd>
                    </div>
                    <div class="dl-row">
                        <dt>{{ __('Pembaruan Terakhir') }}</dt>
                        <dd class="!font-normal">{{ $product->updated_at?->translatedFormat('d F Y H:i') ?? '-' }} WIB</dd>
                    </div>
                </dl>
            </x-card>

            {{-- Tindakan Hapus / Nonaktifkan --}}
            @can('delete', $product)
                <x-card>
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-900">{{ __('Hapus atau nonaktifkan produk') }}</p>
                            <p class="mt-0.5 text-sm text-gray-500">
                                {{ __('Jika produk ini pernah memiliki riwayat titip jual, sistem akan menonaktifkannya secara aman tanpa menghapus riwayat lama.') }}
                            </p>
                        </div>
                        <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Apakah Anda yakin ingin menghapus atau menonaktifkan produk ini?');" class="shrink-0">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger btn-sm">
                                <x-icon name="trash" /> {{ __('Hapus / Nonaktifkan') }}
                            </button>
                        </form>
                    </div>
                </x-card>
            @endcan
        </div>

        {{-- Rincian Harga --}}
        <x-card title="{{ __('Rincian Harga') }}" class="self-start">
            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-gray-500">{{ __('Harga Pokok Mitra') }}</dt>
                    <dd class="money font-medium text-gray-900">Rp {{ number_format((float) $product->member_price, 0, ',', '.') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-gray-500">{{ __('Fee UMKM') }}</dt>
                    <dd class="money font-medium text-gray-900">+ Rp {{ number_format((float) $product->default_owner_fee, 0, ',', '.') }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 border-t border-gray-100 pt-3">
                    <dt class="font-medium text-gray-900">{{ __('Harga Jual Pembeli') }}</dt>
                    <dd class="money text-xl font-semibold text-brand-700">Rp {{ number_format($product->normal_selling_price, 0, ',', '.') }}</dd>
                </div>
            </dl>

            <p class="mt-5 rounded-lg bg-gray-50 p-3 text-xs leading-relaxed text-gray-500">
                <span class="font-medium text-gray-700">{{ __('Aturan perhitungan:') }}</span>
                {{ __('Saat barang diterima di gudang base, harga pokok dan fee di atas disimpan otomatis sebagai harga patokan transaksi tersebut.') }}
            </p>
        </x-card>
    </div>
</x-app-layout>
