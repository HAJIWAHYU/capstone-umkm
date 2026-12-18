<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\ConsignmentDetail;
use App\Models\ProductReturn;
use App\Models\DailySale;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockService
{
    /** Rebuild a lot in business-date order, including later sales after a backdated entry. */
    public function rebuildSaleBalances(int $batchId, int $quantity): void
    {
        $sales = DB::table('daily_sales_details as d')
            ->join('daily_sales as s', 's.id', '=', 'd.daily_sales_id')
            ->where('d.consignment_detail_id', $batchId)
            ->orderBy('s.sale_date')->orderBy('d.id')
            ->get(['d.*', 's.sale_date']);

        if ($sales->isEmpty()) {
            return;
        }

        $returns = DB::table('return_details as d')
            ->join('returns as r', 'r.id', '=', 'd.return_id')
            ->where('d.consignment_detail_id', $batchId)
            ->where('r.status', '!=', ProductReturn::STATUS_DIBATALKAN)
            ->orderBy('r.return_date')->get(['r.return_date', 'd.quantity']);

        // Retur pada tanggal yang sama diproses setelah tahap promo.
        $i = 0;
        foreach ($sales as $sale) {
            while (isset($returns[$i]) && substr($returns[$i]->return_date, 0, 10) < substr($sale->sale_date, 0, 10)) {
                $quantity -= $returns[$i++]->quantity;
            }

            $normal = $quantity - $sale->normal_qty;
            $quantity = $normal - $sale->promo_qty;
            if ($sale->stock_after_normal === null || $sale->stock_after_promo === null
                || (int) $sale->stock_after_normal !== $normal || (int) $sale->stock_after_promo !== $quantity) {
                DB::table('daily_sales_details')->where('id', $sale->id)->update([
                    'stock_after_normal' => $normal,
                    'stock_after_promo' => $quantity,
                ]);
            }
        }
    }

    /** One row per product, including lots with no sales on the selected date. */
    public function dailyBalances(DailySale $sale, ?int $memberId): Collection
    {
        $date = $sale->sale_date->toDateString();
        $batches = ConsignmentDetail::query()
            ->select('consignment_details.*')
            ->where('lapak_id', $sale->lapak_id)
            ->whereHas('consignment', fn ($q) => $q->whereDate('consignment_date', '<=', $date))
            ->when($memberId !== null, fn ($q) => $q->whereHas('product', fn ($p) => $p->where('member_id', $memberId)))
            ->with('product:id,product_name,product_code')
            ->withSum(['dailySalesDetails as sold_before' => fn ($q) => $q->whereHas('dailySale',
                fn ($s) => $s->whereDate('sale_date', '<', $date))], DB::raw('normal_qty + promo_qty'))
            ->withSum(['returnDetails as returned_before' => fn ($q) => $q->whereHas('productReturn',
                fn ($r) => $r->where('status', '!=', ProductReturn::STATUS_DIBATALKAN)->whereDate('return_date', '<', $date))], 'quantity')
            ->withSum(['returnDetails as returned_today' => fn ($q) => $q->whereHas('productReturn',
                fn ($r) => $r->where('status', '!=', ProductReturn::STATUS_DIBATALKAN)->whereDate('return_date', $date))], 'quantity')
            ->get();

        $details = $sale->details->keyBy('consignment_detail_id');

        return $batches->groupBy('product_id')->map(function ($lots) use ($details) {
            $start = $normal = $promo = $returned = 0;
            foreach ($lots as $lot) {
                $line = $details->get($lot->id);
                $available = $lot->quantity - $lot->sold_before - $lot->returned_before;
                $start += $available;
                $afterNormal = $line?->stock_after_normal ?? ($available - (int) $line?->normal_qty);
                $normal += $afterNormal;
                $promo += $line?->stock_after_promo ?? ($afterNormal - (int) $line?->promo_qty);
                $returned += (int) $lot->returned_today;
            }

            return [
                'product' => $lots->first()->product,
                'start' => $start,
                'normal' => $normal,
                'promo' => $promo,
                'returned' => $returned,
                'end' => $promo - $returned,
            ];
        })->filter(fn ($row) => $row['start'] > 0);
    }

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
