<?php

namespace App\Services;

use App\Exceptions\IllegalReturnStatusException;
use App\Models\ConsignmentDetail;
use App\Models\ProductReturn;
use App\Models\ProductReturnDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ReturnService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * Membuat retur produk baru dari lapak secara atomik.
     *
     * @param array<int, array{consignment_detail_id: int, quantity: int, reason: string}> $items
     */
    public function createReturn(
        int $lapakId,
        int $userId,
        string $returnDate,
        array $items,
        ?string $notes = null
    ): ProductReturn {
        if (empty($items)) {
            throw new InvalidArgumentException("Daftar barang retur tidak boleh kosong.");
        }

        return DB::transaction(function () use ($lapakId, $userId, $returnDate, $items, $notes) {
            $returnNumber = 'RET-' . date('Ymd', strtotime($returnDate)) . '-' . strtoupper(Str::random(6));

            $productReturn = ProductReturn::create([
                'return_number' => $returnNumber,
                'return_date' => $returnDate,
                'lapak_id' => $lapakId,
                'recorded_by_user_id' => $userId,
                'status' => ProductReturn::STATUS_DIAJUKAN_LAPAK,
                'notes' => $notes,
            ]);

            foreach ($items as $item) {
                $detailId = $item['consignment_detail_id'];
                $quantity = (int) $item['quantity'];

                if ($quantity <= 0) {
                    throw new InvalidArgumentException("Kuantitas retur harus lebih besar dari 0.");
                }

                /** @var ConsignmentDetail|null $consignmentDetail */
                $consignmentDetail = ConsignmentDetail::where('id', $detailId)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Validasi integritas lapak dan kepemilikan produk
                $this->stockService->validateConsignmentIntegrity($consignmentDetail, $lapakId);

                // Validasi kecukupan sisa stok
                $this->stockService->assertStockAvailable($consignmentDetail, $quantity);

                ProductReturnDetail::create([
                    'return_id' => $productReturn->id,
                    'consignment_detail_id' => $consignmentDetail->id,
                    'quantity' => $quantity,
                    'reason' => $item['reason'] ?? 'Produk tidak terjual/rusak',
                ]);
            }

            return $productReturn->load('details');
        });
    }

    /**
     * Mengubah status retur sesuai finite state machine yang ketat.
     *
     * Transisi yang sah:
     * - DIAJUKAN_LAPAK -> DITERIMA_BASE
     * - DIAJUKAN_LAPAK -> DIBATALKAN
     * - DITERIMA_BASE  -> SELESAI
     *
     * Transisi ILEGAL (contoh: DITERIMA_BASE -> DIBATALKAN) ditolak.
     */
    public function updateStatus(int $returnId, string $targetStatus): ProductReturn
    {
        return DB::transaction(function () use ($returnId, $targetStatus) {
            /** @var ProductReturn $return */
            $return = ProductReturn::where('id', $returnId)->lockForUpdate()->firstOrFail();

            $currentStatus = $return->status;

            if ($currentStatus === $targetStatus) {
                return $return;
            }

            $allowed = match ($currentStatus) {
                ProductReturn::STATUS_DIAJUKAN_LAPAK => in_array($targetStatus, [
                    ProductReturn::STATUS_DITERIMA_BASE,
                    ProductReturn::STATUS_DIBATALKAN,
                ]),
                ProductReturn::STATUS_DITERIMA_BASE => in_array($targetStatus, [
                    ProductReturn::STATUS_SELESAI,
                ]),
                default => false,
            };

            if (! $allowed) {
                throw new IllegalReturnStatusException($currentStatus, $targetStatus);
            }

            $return->update(['status' => $targetStatus]);

            return $return;
        });
    }
}
