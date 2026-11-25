<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ $member->name }}"
                       description="{{ __('Kode Mitra:') }} {{ $member->member_code }}"
                       :back="Auth::user()->isMember() ? route('member.dashboard') : route('members.index')">
            <div class="mt-2">
                <x-status-badge :status="$member->is_active ? 'AKTIF' : 'NONAKTIF'" />
            </div>

            <x-slot name="actions">
                @can('update', $member)
                    <a href="{{ route('members.edit', $member) }}" class="btn-secondary">
                        <x-icon name="pencil" /> {{ __('Ubah Data') }}
                    </a>
                @endcan
                @can('create', App\Models\Consignment::class)
                    @if ($member->is_active)
                        <a href="{{ route('consignments.create', ['member_id' => $member->id]) }}" class="btn-primary">
                            <x-icon name="truck" /> {{ __('Terima Barang Titipan') }}
                        </a>
                    @endif
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    {{-- Profil --}}
    <x-card title="{{ __('Profil Mitra') }}">
        <dl class="dl -my-3">
            <div class="dl-row">
                <dt>{{ __('Kode Mitra') }}</dt>
                <dd>{{ $member->member_code }}</dd>
            </div>
            <div class="dl-row">
                <dt>{{ __('Nama Mitra / Usaha') }}</dt>
                <dd>{{ $member->name }}</dd>
            </div>
            <div class="dl-row">
                <dt>{{ __('Nomor WhatsApp / HP') }}</dt>
                <dd>{{ $member->phone ?? '-' }}</dd>
            </div>
            <div class="dl-row">
                <dt>{{ __('Alamat Produksi / Domisili') }}</dt>
                <dd class="!font-normal">{{ $member->address ?? '-' }}</dd>
            </div>
            <div class="dl-row">
                <dt>{{ __('Status') }}</dt>
                <dd>{{ $member->is_active ? __('Aktif') : __('Nonaktif') }}</dd>
            </div>
        </dl>
    </x-card>

    {{-- Produk milik mitra --}}
    <x-card title="{{ __('Produk Titipan') }}"
            description="{{ __('Produk yang didaftarkan untuk titip jual oleh :name.', ['name' => $member->name]) }}"
            :padding="false">
        @can('create', App\Models\Product::class)
            <x-slot name="actions">
                <a href="{{ route('products.create') }}?member_id={{ $member->id }}" class="btn-secondary btn-sm">
                    <x-icon name="plus" /> {{ __('Tambah Produk') }}
                </a>
            </x-slot>
        @endcan

        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Produk') }}</th>
                        <th class="text-right">{{ __('Harga Pokok') }}</th>
                        <th class="text-right">{{ __('Fee UMKM') }}</th>
                        <th class="text-right">{{ __('Harga Jual') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <a href="{{ route('products.show', $product) }}" class="font-medium text-gray-900 hover:text-brand-700">{{ $product->product_name }}</a>
                                <div class="text-xs text-gray-500">{{ $product->product_code }}</div>
                            </td>
                            <td class="money text-right">Rp {{ number_format((float) $product->member_price, 0, ',', '.') }}</td>
                            <td class="money text-right">Rp {{ number_format((float) $product->default_owner_fee, 0, ',', '.') }}</td>
                            <td class="money text-right font-medium text-gray-900">Rp {{ number_format((float) $product->normal_selling_price, 0, ',', '.') }}</td>
                            <td>
                                <x-status-badge :status="$product->is_active ? 'AKTIF' : 'NONAKTIF'" />
                            </td>
                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('products.show', $product) }}" class="btn-ghost btn-sm">{{ __('Detail') }}</a>
                                    @can('update', $product)
                                        <a href="{{ route('products.edit', $product) }}" class="btn-ghost btn-sm">{{ __('Ubah') }}</a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="!p-0">
                                <x-empty-state icon="cube"
                                               title="{{ __('Belum ada produk') }}"
                                               description="{{ __('Belum ada produk yang didaftarkan untuk mitra ini.') }}" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products instanceof \Illuminate\Pagination\LengthAwarePaginator && $products->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $products->links() }}
            </div>
        @endif
    </x-card>
</x-app-layout>
