<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Pendapatan Mitra') }}"
                       description="{{ __('Pendapatan Kotor dikurangi Ongkos Kirim Lapak = Uang Bersih Mitra.') }}">
            @if(Auth::user()->isMember() && Auth::user()->member)
                <div class="mt-2">
                    <span class="badge-neutral">
                        <x-icon name="user" class="h-3.5 w-3.5" />
                        {{ Auth::user()->member->name }}
                    </span>
                </div>
            @endif

            @if(Auth::user()->isOwner() || Auth::user()->isAdminBase())
                <x-slot name="actions">
                    <a href="{{ route('daily-sales.index') }}" class="btn-primary">
                        <x-icon name="plus" /> {{ __('Pilih Penjualan untuk Dihitung') }}
                    </a>
                </x-slot>
            @endif
        </x-page-header>
    </x-slot>

    @if($errors->any())
        <x-alert type="error" title="{{ __('Terdapat kendala:') }}">
            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </x-alert>
    @endif

    <div class="card">
        {{-- Filter --}}
        <form method="GET" action="{{ route('member-daily-earnings.index') }}" class="grid grid-cols-1 gap-3 border-b border-gray-100 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
            @if(!Auth::user()->isMember() && $availableLapaks->isNotEmpty())
                <div>
                    <label for="lapak_id" class="form-label">{{ __('Lapak') }}</label>
                    <select id="lapak_id" name="lapak_id" class="form-select">
                        <option value="">{{ __('Semua Lapak') }}</option>
                        @foreach($availableLapaks as $lapak)
                            <option value="{{ $lapak->id }}" @selected($selectedLapakId == $lapak->id)>
                                {{ $lapak->lapak_name }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if(!Auth::user()->isMember() && $availableMembers->isNotEmpty())
                <div>
                    <label for="member_id" class="form-label">{{ __('Mitra') }}</label>
                    <select id="member_id" name="member_id" class="form-select">
                        <option value="">{{ __('Semua Mitra') }}</option>
                        @foreach($availableMembers as $mbr)
                            <option value="{{ $mbr->id }}" @selected($selectedMemberId == $mbr->id)>
                                {{ $mbr->name }} ({{ $mbr->member_code }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div>
                <label for="payment_status" class="form-label">{{ __('Status Bayar') }}</label>
                <select id="payment_status" name="payment_status" class="form-select">
                    <option value="">{{ __('Semua Status') }}</option>
                    <option value="BELUM_DIBAYAR" @selected($selectedStatus === 'BELUM_DIBAYAR')>{{ __('Belum Dibayar') }}</option>
                    <option value="SUDAH_DIBAYAR" @selected($selectedStatus === 'SUDAH_DIBAYAR')>{{ __('Sudah Dibayar') }}</option>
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

            <div class="flex gap-2 sm:col-span-2 lg:col-span-5 lg:justify-end">
                <button type="submit" class="btn-secondary">
                    <x-icon name="filter" /> {{ __('Terapkan') }}
                </button>
                @if($selectedLapakId || $selectedMemberId || $selectedStatus || $dateFrom || $dateTo)
                    <a href="{{ route('member-daily-earnings.index') }}" class="btn-ghost">{{ __('Reset') }}</a>
                @endif
            </div>
        </form>

        {{-- Tabel --}}
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Tanggal') }}</th>
                        <th>{{ __('Lapak') }}</th>
                        <th>{{ __('Mitra') }}</th>
                        <th class="text-right">{{ __('Terjual') }}</th>
                        <th class="text-right">{{ __('Pendapatan Kotor') }}</th>
                        <th class="text-right">{{ __('Ongkir') }}</th>
                        <th class="text-right">{{ __('Uang Bersih') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($earnings as $earning)
                        <tr>
                            <td class="whitespace-nowrap">
                                {{ $earning->dailySale?->sale_date?->translatedFormat('d M Y') ?? '-' }}
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="text-gray-900">
                                    {{ $earning->dailySale?->lapak?->lapak_name ?? '-' }}
                                </div>
                                @if($earning->dailySale?->lapak?->use_shipping)
                                    <div class="text-xs text-gray-500">{{ __('Ada Ongkir') }}</div>
                                @else
                                    <div class="text-xs text-gray-400">{{ __('Bebas Ongkir') }}</div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap">
                                <div class="font-medium text-gray-900">
                                    {{ $earning->member?->name ?? '-' }}
                                </div>
                                <div class="text-xs text-gray-500">
                                    {{ $earning->member?->member_code ?? '-' }}
                                </div>
                            </td>
                            <td class="money text-right">
                                {{ number_format($earning->total_qty, 0, ',', '.') }} pcs
                            </td>
                            <td class="money text-right">
                                Rp {{ number_format((float) $earning->gross_earning, 0, ',', '.') }}
                            </td>
                            <td class="money text-right">
                                @if((float) $earning->shipping_fee > 0)
                                    <span class="text-rose-600">- Rp {{ number_format((float) $earning->shipping_fee, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-gray-400">Rp 0</span>
                                @endif
                            </td>
                            <td class="money text-right font-semibold text-gray-900">
                                Rp {{ number_format((float) $earning->net_earning, 0, ',', '.') }}
                            </td>
                            <td>
                                <x-status-badge :status="$earning->payment_status" />
                            </td>
                            <td class="text-right">
                                <a href="{{ route('member-daily-earnings.show', $earning) }}" class="btn-ghost btn-sm">
                                    {{ __('Rincian') }}
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="!p-0">
                                <x-empty-state icon="wallet"
                                               title="{{ __('Belum ada data pendapatan') }}"
                                               description="{{ __('Pendapatan dihitung otomatis dari rekap penjualan harian yang dimasukkan kasir lapak.') }}" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($earnings->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $earnings->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
