<?php

namespace App\Services;

use App\Exceptions\OutOfTariffRangeException;
use App\Models\Lapak;
use App\Models\ShippingTariff;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class ShippingService
{
    public const MAX_ALLOWED_QTY = 110;

    /**
     * Menghitung ongkir untuk member pada lapak tertentu berdasarkan kuantitas total.
     *
     * @return array{tariff_id: int|null, fee: float}
     * @throws OutOfTariffRangeException
     * @throws InvalidArgumentException
     */
    public function calculateFee(Lapak $lapak, int $totalQty, CarbonInterface|string|null $transactionDate = null): array
    {
        // Aturan: Lapak tanpa ongkir atau kuantitas <= 0 selalu menghasilkan ongkir Rp0.
        if (! $lapak->use_shipping || $totalQty <= 0) {
            return [
                'tariff_id' => null,
                'fee' => 0.0,
            ];
        }

        // Aturan: Tarif ongkir di atas 110 pcs ditolak tanpa membuat tarif baru.
        if ($totalQty > self::MAX_ALLOWED_QTY) {
            throw new OutOfTariffRangeException($totalQty, self::MAX_ALLOWED_QTY);
        }

        // Hanya cari tier yang is_active = true
        $query = ShippingTariff::where('is_active', true)
            ->where('min_qty', '<=', $totalQty)
            ->where('max_qty', '>=', $totalQty);

        if ($transactionDate !== null) {
            $date = is_string($transactionDate) ? \Carbon\Carbon::parse($transactionDate)->toDateString() : $transactionDate->toDateString();
            $query->where(function ($q) use ($date) {
                $q->whereNull('start_date')->orWhere('start_date', '<=', $date);
            })->where(function ($q) use ($date) {
                $q->whereNull('end_date')->orWhere('end_date', '>=', $date);
            });
        }

        $matchingTariffs = $query->get();

        if ($matchingTariffs->isEmpty()) {
            // Jangan pernah mengambil tarif nonaktif sebagai fallback
            throw new OutOfTariffRangeException($totalQty, self::MAX_ALLOWED_QTY);
        }

        if ($matchingTariffs->count() > 1) {
            throw new InvalidArgumentException(
                "Konfigurasi tarif ongkir ambigu: ditemukan {$matchingTariffs->count()} tarif aktif yang cocok untuk kuantitas {$totalQty} pcs."
            );
        }

        $tariff = $matchingTariffs->first();

        return [
            'tariff_id' => $tariff->id,
            'fee' => (float) $tariff->shipping_fee,
        ];
    }
}
