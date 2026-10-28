<?php

namespace App\Services;

use App\Exceptions\OutOfTariffRangeException;
use App\Models\Lapak;
use App\Models\ShippingTariff;

class ShippingService
{
    public const MAX_ALLOWED_QTY = 110;

    /**
     * Menghitung ongkir untuk member pada lapak tertentu berdasarkan kuantitas total.
     *
     * @return array{tariff_id: int|null, fee: float}
     * @throws OutOfTariffRangeException
     */
    public function calculateFee(Lapak $lapak, int $totalQty): array
    {
        // Aturan 7: Lapak tanpa ongkir harus selalu menghasilkan ongkir Rp0.
        if (! $lapak->use_shipping || $totalQty <= 0) {
            return [
                'tariff_id' => null,
                'fee' => 0.0,
            ];
        }

        // Aturan 7: Tarif ongkir di atas 110 pcs ditolak tanpa membuat tarif baru.
        if ($totalQty > self::MAX_ALLOWED_QTY) {
            throw new OutOfTariffRangeException($totalQty, self::MAX_ALLOWED_QTY);
        }

        $tariff = ShippingTariff::where('min_qty', '<=', $totalQty)
            ->where('max_qty', '>=', $totalQty)
            ->first();

        if (! $tariff) {
            throw new OutOfTariffRangeException($totalQty, self::MAX_ALLOWED_QTY);
        }

        return [
            'tariff_id' => $tariff->id,
            'fee' => (float) $tariff->shipping_fee,
        ];
    }
}
