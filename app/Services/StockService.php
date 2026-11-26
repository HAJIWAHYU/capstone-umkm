<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\ConsignmentDetail;
use App\Models\ProductReturn;
use InvalidArgumentException;

class StockService
{
    /**
     * Menghitung total kuantitas retur aktif (tidak dibatalkan) untuk satu alokasi konsinyasi.
     */
    public function getReturnedQuantity(ConsignmentDetail $detail): int
    {
        return (int) $detail->returnDetails()
            ->whereHas('productReturn', function ($query) {
                $query->where('status', '!=', ProductReturn::STATUS_DIBATALKAN);
            })
            ->sum('quantity');
    }

    /**
     * Menghitung sisa stok yang tersedia pada satu alokasi konsinyasi lapak.
     * Formula invariant:
     *   stok_tersedia = quantity_in - (total_penjualan_normal + total_penjualan_promo + total_retur_aktif)
     */
    public function getAvailableStock(ConsignmentDetail $detail): int
    {
        $soldQty = (int) $detail->dailySalesDetails()
            ->selectRaw('COALESCE(SUM(normal_qty + promo_qty), 0) as total_sold')
            ->value('total_sold');

        $returnedQty = $this->getReturnedQuantity($detail);

        $available = $detail->quantity - ($soldQty + $returnedQty);

        return max(0, $available);
    }

    /**
     * Memastikan stok mencukupi untuk jumlah yang diminta.
     *
     * @throws InsufficientStockException
     */
    public function assertStockAvailable(ConsignmentDetail $detail, int $requestedQty): void
    {
        if ($requestedQty < 0) {
            throw new InvalidArgumentException("Jumlah kuantitas tidak boleh negatif.");
        }

        $availableStock = $this->getAvailableStock($detail);

        if ($requestedQty > $availableStock) {
            $productName = $detail->product?->product_name ?? "ID #{$detail->product_id}";
            throw new InsufficientStockException($requestedQty, $availableStock, $productName);
        }
    }

    /**
     * Memvalidasi integritas relasi:
     * 1. Lapak transaksi harus sesuai dengan lapak consignment_detail.
     * 2. Kepemilikan produk harus sesuai dengan member pada konsinyasi.
     *
     * @throws InvalidArgumentException
     */
    public function validateConsignmentIntegrity(ConsignmentDetail $detail, int $targetLapakId): void
    {
        if ($detail->lapak_id !== $targetLapakId) {
            throw new InvalidArgumentException(
                "Lapak alokasi konsinyasi (#{$detail->lapak_id}) tidak sesuai dengan lapak transaksi (#{$targetLapakId})."
            );
        }

        $consignment = $detail->consignment;
        $product = $detail->product;

        if ($consignment && $product && $consignment->member_id !== $product->member_id) {
            throw new InvalidArgumentException(
                "Integritas data dilanggar: Produk (#{$product->id}) bukan milik member konsinyasi (#{$consignment->member_id})."
            );
        }
    }
}
