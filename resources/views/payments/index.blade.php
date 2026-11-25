<x-app-layout>
    <x-slot name="header">
        <x-page-header :title="Auth::user()->isMember() ? __('Riwayat & Bukti Pembayaran Saya') : __('Riwayat Pembayaran ke Mitra')"
                       description="{{ __('Pencairan bagi hasil penjualan yang sudah dibayarkan dan tercatat resmi.') }}">
            @if(Auth::user()->isMember() && Auth::user()->member)
                <span class="badge-neutral mt-2">{{ Auth::user()->member->name }}</span>
            @endif

            @if(Auth::user()->isOwner() || Auth::user()->isAdminBase())
                <x-slot name="actions">
                    <a href="{{ route('settlements.index') }}" class="btn-secondary">
                        <x-icon name="clock" /> {{ __('Tagihan Siap Bayar') }}
                    </a>
                    <a href="{{ route('payments.create') }}" class="btn-primary">
                        <x-icon name="banknotes" /> {{ __('Bayar Bagi Hasil') }}
                    </a>
                </x-slot>
            @endif
        </x-page-header>
    </x-slot>

    <div class="card">
        {{-- Filter --}}
        <form method="GET" action="{{ route('payments.index') }}" class="grid grid-cols-1 gap-3 border-b border-gray-100 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
            @if(!Auth::user()->isMember() && $availableMembers->isNotEmpty())
                <div>
                    <x-input-label for="member_id" :value="__('Mitra UMKM')" />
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
                <x-input-label for="payment_method" :value="__('Cara Pembayaran')" />
                <select id="payment_method" name="payment_method" class="form-select">
                    <option value="">{{ __('Semua Cara Bayar') }}</option>
                    <option value="TRANSFER" @selected($selectedMethod === 'TRANSFER')>{{ __('Transfer Rekening') }}</option>
                    <option value="TUNAI" @selected($selectedMethod === 'TUNAI')>{{ __('Uang Tunai (Cash)') }}</option>
                </select>
            </div>

            <div>
                <x-input-label for="date_from" :value="__('Dari Tanggal')" />
                <x-text-input type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" />
            </div>

            <div>
                <x-input-label for="date_to" :value="__('Sampai Tanggal')" />
                <x-text-input type="date" id="date_to" name="date_to" value="{{ $dateTo }}" />
            </div>

            <div>
                <x-input-label for="search" :value="__('Cari Kuitansi')" />
                <div class="flex gap-2">
                    <x-text-input type="text" id="search" name="search" value="{{ $search }}" placeholder="{{ __('No. Kuitansi...') }}" />
                    <button type="submit" class="btn-secondary shrink-0">{{ __('Cari') }}</button>
                    @if($selectedMemberId || $selectedMethod || $dateFrom || $dateTo || $search)
                        <a href="{{ route('payments.index') }}" class="btn-ghost shrink-0 px-2.5" title="{{ __('Hapus Filter') }}">
                            <x-icon name="x" />
                            <span class="sr-only">{{ __('Hapus Filter') }}</span>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-4 py-3">
            <h2 class="card-title">{{ __('Daftar Kuitansi Pembayaran') }}</h2>
            <p class="text-xs text-gray-500">
                {{ __(':count transaksi', ['count' => $payments->total()]) }}
            </p>
        </div>

        {{-- Tabel --}}
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('Nomor Kuitansi') }}</th>
                        <th>{{ __('Tanggal Bayar') }}</th>
                        @if(!Auth::user()->isMember())
                            <th>{{ __('Mitra Penerima') }}</th>
                        @endif
                        <th>{{ __('Cara Bayar') }}</th>
                        <th class="text-right">{{ __('Jumlah Rekap') }}</th>
                        <th class="text-right">{{ __('Total Dibayarkan') }}</th>
                        <th>{{ __('Petugas') }}</th>
                        <th><span class="sr-only">{{ __('Aksi') }}</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td class="whitespace-nowrap">
                                <a href="{{ route('payments.show', $payment) }}" class="font-medium text-gray-900 hover:text-brand-700">
                                    {{ $payment->payment_number }}
                                </a>
                                @if($payment->notes)
                                    <div class="max-w-xs truncate text-xs text-gray-500">
                                        {{ $payment->notes }}
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap tabular-nums">
                                {{ $payment->payment_date?->format('d/m/Y') }}
                            </td>
                            @if(!Auth::user()->isMember())
                                <td class="whitespace-nowrap">
                                    <div class="text-gray-900">{{ $payment->member?->name }}</div>
                                    <div class="text-xs text-gray-500">{{ $payment->member?->member_code }}</div>
                                </td>
                            @endif
                            <td class="whitespace-nowrap">
                                <span class="{{ $payment->payment_method === 'TRANSFER' ? 'badge-info' : 'badge-neutral' }}">
                                    {{ $payment->payment_method }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap text-right tabular-nums">
                                {{ $payment->details_count }} {{ __('rekap') }}
                            </td>
                            <td class="money text-right font-medium text-gray-900">
                                Rp {{ number_format((float) $payment->total_amount, 0, ',', '.') }}
                            </td>
                            <td class="whitespace-nowrap text-gray-500">
                                {{ $payment->processedBy?->name ?? 'Sistem' }}
                            </td>
                            <td class="text-right">
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('payments.show', $payment) }}" class="btn-ghost btn-sm">
                                        {{ __('Rincian') }}
                                    </a>
                                    <a href="{{ route('payments.print', $payment) }}" target="_blank" class="btn-ghost btn-sm">
                                        <x-icon name="printer" /> {{ __('Cetak') }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ Auth::user()->isMember() ? 7 : 8 }}" class="!p-0">
                                <x-empty-state icon="banknotes"
                                               title="{{ __('Belum ada riwayat pembayaran') }}"
                                               description="{{ __('Kuitansi pencairan yang sudah diproses akan muncul di sini.') }}" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
            <div class="border-t border-gray-100 px-4 py-3">
                {{ $payments->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
