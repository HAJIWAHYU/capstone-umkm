<form method="GET" action="{{ route('returns.index') }}" class="grid grid-cols-1 gap-3 border-b border-gray-100 p-4 sm:grid-cols-2 lg:grid-cols-6 lg:items-end">
    @if ($transactionView)
        <input type="hidden" name="view" value="transactions">
    @endif
    <div class="lg:col-span-2">
        <label for="search" class="form-label">{{ __('Cari') }}</label>
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
            <input type="text" id="search" name="search" value="{{ $search }}" placeholder="{{ auth()->user()->isMember() ? __('No. retur atau lapak') : __('No. retur, lapak, atau catatan') }}" class="form-input pl-9">
        </div>
    </div>

    @if($availableLapaks->isNotEmpty())
        <div>
            <label for="lapak_id" class="form-label">{{ __('Lapak') }}</label>
            <select id="lapak_id" name="lapak_id" class="form-select">
                <option value="">{{ __('Semua Lapak') }}</option>
                @foreach($availableLapaks as $l)
                    <option value="{{ $l->id }}" {{ $selectedLapakId == $l->id ? 'selected' : '' }}>
                        {{ $l->lapak_name }}
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    <div>
        <label for="status" class="form-label">{{ __('Status') }}</label>
        <select id="status" name="status" class="form-select">
            <option value="">{{ __('Semua Status') }}</option>
            <option value="DIAJUKAN_LAPAK" {{ $selectedStatus === 'DIAJUKAN_LAPAK' ? 'selected' : '' }}>{{ __('Diajukan Lapak') }}</option>
            <option value="DITERIMA_BASE" {{ $selectedStatus === 'DITERIMA_BASE' ? 'selected' : '' }}>{{ __('Diterima Base') }}</option>
            <option value="SELESAI" {{ $selectedStatus === 'SELESAI' ? 'selected' : '' }}>{{ __('Selesai') }}</option>
            <option value="DIBATALKAN" {{ $selectedStatus === 'DIBATALKAN' ? 'selected' : '' }}>{{ __('Dibatalkan') }}</option>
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

    <div class="flex gap-2 sm:col-span-2 lg:col-span-6 lg:justify-end">
        <button type="submit" class="btn-secondary">
            <x-icon name="filter" /> {{ __('Terapkan') }}
        </button>
        @if($search || $selectedLapakId || $selectedStatus || $dateFrom || $dateTo)
            <a href="{{ route('returns.index', $transactionView ? ['view' => 'transactions'] : []) }}" class="btn-ghost">{{ __('Reset') }}</a>
        @endif
    </div>
</form>
