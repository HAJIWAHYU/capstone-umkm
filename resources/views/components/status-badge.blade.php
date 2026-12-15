{{--
    Badge status. Menerima kode status dari database (mis. BELUM_DIBAYAR) atau boolean-like string.
    <x-status-badge :status="$earning->payment_status" />
--}}
@props(['status'])

@php
    $normalized = strtoupper(trim((string) $status));

    [$variant, $label] = match ($normalized) {
        'SUDAH_DIBAYAR' => ['badge-success', 'Sudah Dibayar'],
        'LUNAS', 'PAID' => ['badge-success', 'Lunas'],
        'SELESAI', 'COMPLETED' => ['badge-success', 'Selesai'],
        'APPROVED' => ['badge-success', 'Disetujui'],
        'AKTIF', 'ACTIVE' => ['badge-success', 'Aktif'],
        'BELUM_DIBAYAR', 'UNPAID' => ['badge-warning', 'Belum Dibayar'],
        'PENDING', 'MENUNGGU' => ['badge-warning', 'Menunggu'],
        'DIAJUKAN_LAPAK' => ['badge-warning', 'Diajukan Lapak'],
        'DITERIMA_BASE' => ['badge-info', 'Diterima Base'],
        'BATAL', 'CANCELLED', 'DIBATALKAN' => ['badge-danger', 'Dibatalkan'],
        'REJECTED', 'DITOLAK' => ['badge-danger', 'Ditolak'],
        'NONAKTIF', 'INACTIVE' => ['badge-neutral', 'Nonaktif'],
        default => ['badge-neutral', ucwords(strtolower(str_replace('_', ' ', (string) $status)))],
    };

    $dot = [
        'badge-success' => 'bg-emerald-500',
        'badge-warning' => 'bg-amber-500',
        'badge-info' => 'bg-sky-500',
        'badge-danger' => 'bg-rose-500',
        'badge-neutral' => 'bg-gray-400',
    ][$variant];
@endphp

<span {{ $attributes->merge(['class' => $variant]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>
    {{ $label }}
</span>
