@props(['title', 'description' => null, 'rows', 'unit' => 'pcs'])

@php
    $maximum = max(1, (float) $rows->max('value'));
@endphp

<x-card :title="$title" :description="$description">
    @if ($rows->isEmpty())
        <p class="text-sm text-gray-600">{{ __('Belum ada data untuk filter ini.') }}</p>
    @else
        <ul role="list" class="max-h-96 space-y-3 overflow-y-auto pr-1"
            @if ($rows->count() > 6) tabindex="0" aria-label="{{ $title }}" @endif>
            @foreach ($rows as $row)
                @php
                    $amount = number_format(data_get($row, 'value'), 0, ',', '.');
                    $percentage = round(100 * data_get($row, 'value') / $maximum, 1);
                @endphp
                <li class="grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-x-3 gap-y-1.5">
                    <span class="break-words text-sm font-medium text-gray-900">
                        {{ data_get($row, 'label') }}
                        @if ($note = data_get($row, 'note'))
                            <span class="text-xs font-normal text-gray-600">{{ $note }}</span>
                        @endif
                    </span>
                    <span class="text-right text-sm font-semibold tabular-nums text-gray-900">
                        {{ $unit === 'Rp' ? 'Rp '.$amount : $amount.' '.$unit }}
                    </span>
                    <div aria-hidden="true" class="col-span-2 h-1.5 overflow-hidden rounded-full bg-brand-50">
                        <div class="h-full rounded-full bg-brand-600" style="width: {{ $percentage }}%"></div>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
</x-card>
