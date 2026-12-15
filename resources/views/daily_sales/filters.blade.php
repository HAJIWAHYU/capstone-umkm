<form method="GET" action="{{ route('daily-sales.index') }}" class="flex flex-col gap-3 border-b border-gray-100 p-4 lg:flex-row lg:items-center">
    @if ($transactionView)
        <input type="hidden" name="view" value="transactions">
    @endif
    <div class="relative flex-1">
        <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
        <input type="text" name="search" value="{{ $search }}" placeholder="{{ __('Cari nama lapak atau catatan...') }}" aria-label="{{ __('Cari nama lapak atau catatan') }}" class="form-input pl-9" />
    </div>

    @if($availableLapaks->isNotEmpty())
        <select name="lapak_id" aria-label="{{ __('Lapak') }}" class="form-select lg:w-56">
            <option value="">{{ __('Semua lapak') }}</option>
            @foreach($availableLapaks as $l)
                <option value="{{ $l->id }}" {{ $selectedLapakId == $l->id ? 'selected' : '' }}>
                    {{ $l->lapak_name }}
                </option>
            @endforeach
        </select>
    @endif

    <div class="flex items-center gap-2">
        <input type="date" name="date_from" value="{{ $dateFrom }}" class="form-input min-w-0 lg:w-40" title="{{ __('Dari tanggal') }}" aria-label="{{ __('Dari tanggal') }}" />
        <span class="text-sm text-gray-400">&ndash;</span>
        <input type="date" name="date_to" value="{{ $dateTo }}" class="form-input min-w-0 lg:w-40" title="{{ __('Sampai tanggal') }}" aria-label="{{ __('Sampai tanggal') }}" />
    </div>

    <div class="flex gap-2">
        <button type="submit" class="btn-secondary">{{ __('Terapkan') }}</button>
        @if($search || $selectedLapakId || $dateFrom || $dateTo)
            <a href="{{ route('daily-sales.index', $transactionView ? ['view' => 'transactions'] : []) }}" class="btn-ghost">{{ __('Reset') }}</a>
        @endif
    </div>
</form>
