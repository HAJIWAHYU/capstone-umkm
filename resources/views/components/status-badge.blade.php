{{--
    Badge status. Menerima kode status dari database (mis. BELUM_DIBAYAR) atau boolean-like string.
    <x-status-badge :status="$earning->payment_status" />
--}}
@props(['status'])

@php
    $normalized = strtoupper(trim((string) $status));

    [$variant, $label] = match ($normalized) {
        'SUDAH_DIBAYAR' => ['success', 'Sudah Dibayar'],
        'LUNAS', 'PAID' => ['success', 'Lunas'],
        'SELESAI', 'COMPLETED' => ['success', 'Selesai'],
        'APPROVED' => ['success', 'Disetujui'],
        'AKTIF', 'ACTIVE' => ['success', 'Aktif'],
        'BELUM_DIBAYAR', 'UNPAID' => ['warning', 'Belum Dibayar'],
        'PENDING', 'MENUNGGU' => ['warning', 'Menunggu'],
        'DIAJUKAN_LAPAK' => ['warning', 'Diajukan Lapak'],
        'DITERIMA_BASE' => ['info', 'Diterima Base'],
        'BATAL', 'CANCELLED', 'DIBATALKAN' => ['danger', 'Dibatalkan'],
        'REJECTED', 'DITOLAK' => ['danger', 'Ditolak'],
        'NONAKTIF', 'INACTIVE' => ['neutral', 'Nonaktif'],
        default => ['neutral', ucwords(strtolower(str_replace('_', ' ', (string) $status)))],
    };

    $dot = [
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'info' => 'bg-sky-500',
        'danger' => 'bg-rose-500',
        'neutral' => 'bg-gray-400',
    ][$variant];
@endphp

<span {{ $attributes->merge(['class' => 'badge-' . $variant]) }}>
    <span class="h-1.5 w-1.5 rounded-full {{ $dot }}"></span>
    {{ $label }}
</span>
