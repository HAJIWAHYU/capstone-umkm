<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Katalog Produk') }}"
                       description="{{ __('Produk titipan mitra beserta harga pokok, fee UMKM, dan harga jual.') }}">
            @can('create', App\Models\Product::class)
                <x-slot name="actions">
                    <a href="{{ route('products.create') }}" class="btn-primary">
                        <x-icon name="plus" /> {{ __('Tambah Produk') }}
                    </a>
                </x-slot>
            @endcan
        </x-page-header>
    </x-slot>

    <div class="card">
        {{-- Filter --}}
        <form method="GET" action="{{ route('products.index') }}" class="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:items-center">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('Cari nama/kode produk atau mitra...') }}" class="form-input pl-9">
            </div>

            @if ($members->isNotEmpty())
                <select name="member_id" class="form-select sm:w-60">
                    <option value="">{{ __('Semua mitra') }}</option>
                    @foreach ($members as $m)
                        <option value="{{ $m->id }}" {{ $selectedMemberId == $m->id ? 'selected' : '' }}>
                            {{ $m->name }} ({{ $m->member_code }})
                        </option>
                    @endforeach
                </select>
            @endif

            <div class="flex gap-2">
                <button type="submit" class="btn-secondary">{{ __('Terapkan') }}</button>
                @if ($search || $selectedMemberId)
                    <a href="{{ route('products.index') }}" class="btn-ghost">{{ __('Reset') }}</a>
                @endif
            </div>
        </form>

        {{-- Tabel --}}
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Produk') }}</th>
                        <th>{{ __('Mitra') }}</th>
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
                            <td>
                                <div class="text-gray-900">{{ $product->member?->name ?? '-' }}</div>
                                <div class="text-xs text-gray-500">{{ $product->member?->member_code }}</div>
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
                            <td colspan="7" class="!p-0">
                                <x-empty-state icon="cube"
                                               title="{{ __('Tidak ada produk') }}"
                                               description="{{ ($search || $selectedMemberId) ? __('Tidak ada produk yang cocok dengan filter.') : __('Produk yang didaftarkan akan muncul di sini.') }}" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($products->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $products->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
