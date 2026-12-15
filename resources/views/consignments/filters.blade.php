<form method="GET" action="{{ route('consignments.index') }}" class="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:flex-wrap sm:items-end">
    @if ($transactionView)
        <input type="hidden" name="view" value="transactions">
    @endif
    <div class="min-w-0 sm:min-w-[14rem] sm:flex-1">
        <label for="search" class="form-label">{{ __('Cari') }}</label>
        <div class="relative">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
            <input type="text" id="search" name="search" value="{{ $search }}" placeholder="{{ __('No. surat, nama mitra, kode...') }}" class="form-input pl-9">
        </div>
    </div>

    @if($members->isNotEmpty())
        <div class="sm:w-56">
            <label for="member_id" class="form-label">{{ __('Mitra') }}</label>
            <select id="member_id" name="member_id" class="form-select">
                <option value="">{{ __('Semua Mitra') }}</option>
                @foreach($members as $m)
                    <option value="{{ $m->id }}" {{ $selectedMemberId == $m->id ? 'selected' : '' }}>
                        {{ $m->name }} ({{ $m->member_code }})
                    </option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="sm:w-40">
        <label for="date_from" class="form-label">{{ __('Dari Tanggal') }}</label>
        <input type="date" id="date_from" name="date_from" value="{{ $dateFrom }}" class="form-input">
    </div>

    <div class="sm:w-40">
        <label for="date_to" class="form-label">{{ __('Sampai Tanggal') }}</label>
        <input type="date" id="date_to" name="date_to" value="{{ $dateTo }}" class="form-input">
    </div>

    <div class="flex gap-2">
        <button type="submit" class="btn-secondary">{{ __('Cari') }}</button>
        @if($search || $selectedMemberId || $dateFrom || $dateTo)
            <a href="{{ route('consignments.index', $transactionView ? ['view' => 'transactions'] : []) }}" class="btn-ghost" title="{{ __('Reset Filter') }}">{{ __('Reset') }}</a>
        @endif
    </div>
</form>
