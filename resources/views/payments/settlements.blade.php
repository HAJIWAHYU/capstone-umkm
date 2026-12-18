<x-app-layout>
    <x-slot name="header">
        <x-page-header title="{{ __('Settlement — Tagihan Siap Dicairkan') }}"
                       description="{{ __('Pendapatan bersih mitra dari penjualan titip jual yang siap dibayarkan.') }}">
            <x-slot name="actions">
                <a href="{{ route('payments.index') }}" class="btn-secondary">
                    <x-icon name="document" /> {{ __('Riwayat Transfer') }}
                </a>
                @can('create', App\Models\Payment::class)
                    <a href="{{ route('payments.create') }}" class="btn-primary">
                        <x-icon name="banknotes" /> {{ __('Bayar Sekaligus (Batch)') }}
                    </a>
                @endcan
            </x-slot>
        </x-page-header>
    </x-slot>

    <div class="card">
        {{-- Filter --}}
        <form method="GET" action="{{ route('settlements.index') }}" class="grid grid-cols-1 gap-3 border-b border-gray-100 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
            <div>
                <label for="member_id" class="form-label">{{ __('Mitra Member') }}</label>
                <select id="member_id" name="member_id" class="form-select">
                    <option value="">{{ __('Semua Member') }}</option>
                    @foreach($availableMembers as $mbr)
                        <option value="{{ $mbr->id }}" @selected($selectedMemberId == $mbr->id)>
                            {{ $mbr->name }} ({{ $mbr->member_code }})
                        </option>
                    @endforeach
                </select>
            </div>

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

            <div>
                <label for="date_from" class="form-label">{{ __('Tanggal Mulai') }}</label>
                <input type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" class="form-input">
            </div>

            <div>
                <label for="date_to" class="form-label">{{ __('Tanggal Akhir') }}</label>
                <input type="date" id="date_to" name="date_to" value="{{ $dateTo }}" class="form-input">
            </div>

            <div>
                <label for="search" class="form-label">{{ __('Kata Kunci') }}</label>
                <div class="flex gap-2">
                    <input type="text" id="search" name="search" value="{{ $search }}" placeholder="{{ __('Nama / Kode...') }}" class="form-input">
                    <button type="submit" class="btn-secondary shrink-0">{{ __('Cari') }}</button>
                    @if($selectedMemberId || $selectedLapakId || $dateFrom || $dateTo || $search)
                        <a href="{{ route('settlements.index') }}" class="btn-ghost shrink-0 px-2.5" title="{{ __('Reset Filter') }}">
                            <x-icon name="x" />
                            <span class="sr-only">{{ __('Reset Filter') }}</span>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-3">
            <h2 class="card-title">{{ __('Daftar Tagihan Siap Bayar') }}</h2>
            <p class="text-xs text-gray-500">
                {{ __(':count tagihan menunggu pencairan', ['count' => $earnings->total()]) }}
            </p>
        </div>

        {{-- Tabel --}}
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Mitra Member') }}</th>
                        <th>{{ __('Tanggal Rekap') }}</th>
                        <th>{{ __('Lapak') }}</th>
                        <th class="text-right">{{ __('Qty Terjual') }}</th>
                        <th class="text-right">{{ __('Pendapatan Kotor') }}</th>
                        <th class="text-right">{{ __('Ongkir') }}</th>
                        <th class="text-right">{{ __('Siap Dicairkan') }}</th>
                        <th>{{ __('Status') }}</th>
                        <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($earnings as $earning)
                        <tr>
                            <td class="whitespace-nowrap">
                                <div class="font-medium text-gray-900">{{ $earning->member?->name }}</div>
                                <div class="text-xs text-gray-500">{{ $earning->member?->member_code }}</div>
                            </td>
                            <td class="whitespace-nowrap tabular-nums">
                                {{ $earning->dailySale?->sale_date?->format('d/m/Y') }}
                            </td>
                            <td class="whitespace-nowrap">
                                {{ $earning->dailySale?->lapak?->lapak_name }}
                            </td>
                            <td class="whitespace-nowrap text-right tabular-nums">
                                {{ number_format($earning->total_qty, 0, ',', '.') }}
                            </td>
                            <td class="money text-right">
                                Rp{{ number_format((float) $earning->gross_earning, 0, ',', '.') }}
                            </td>
                            <td class="money text-right">
                                @if((float) $earning->shipping_fee > 0)
                                    <span class="text-rose-600">- Rp{{ number_format((float) $earning->shipping_fee, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-gray-400">Rp0</span>
                                @endif
                            </td>
                            <td class="money text-right font-medium text-gray-900">
                                Rp{{ number_format((float) $earning->net_earning, 0, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap">
                                <x-status-badge :status="$earning->payment_status" />
                            </td>
                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('member-daily-earnings.show', $earning) }}" class="btn-ghost btn-sm" title="{{ __('Lihat Detail') }}">
                                        {{ __('Rincian') }}
                                    </a>
                                    @can('create', App\Models\Payment::class)
                                        <a href="{{ route('payments.create', ['member_id' => $earning->member_id, 'earning_ids' => [$earning->id]]) }}" class="btn-primary btn-sm" title="{{ __('Cairkan Tagihan Ini') }}">
                                            {{ __('Bayar') }}
                                        </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="!p-0">
                                <x-empty-state icon="check-circle"
                                               title="{{ __('Tidak ada tagihan yang menunggu pembayaran') }}"
                                               description="{{ __('Semua rekap pendapatan mitra sudah selesai dibayar.') }}" />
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
