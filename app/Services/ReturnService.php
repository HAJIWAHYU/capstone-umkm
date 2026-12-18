<?php

namespace App\Services;

use App\Exceptions\IllegalReturnStatusException;
use App\Models\ConsignmentDetail;
use App\Models\Lapak;
use App\Models\ProductReturn;
use App\Models\ProductReturnDetail;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ReturnService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * Mencatat retur selesai secara atomik dan memeriksa ketersediaan stok.
     *
     * @param  int  $lapakId
     * @param  User|int  $user  Petugas pencatat (Karyawan atau Admin Base)
     * @param  string  $returnDate
     * @param  array<int, array{consignment_detail_id: int, quantity: int, reason: string}>  $items
     * @param  string|null  $notes
     * @return ProductReturn
     *
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     * @throws \App\Exceptions\InsufficientStockException
     */
    public function createReturn(
        int $lapakId,
        User|int $user,
        string $returnDate,
        array $items,
        ?string $notes = null
    ): ProductReturn {
        $userId = $user instanceof User ? $user->id : (int) $user;
        $returnDateStr = Carbon::parse($returnDate)->toDateString();

        // 1. Validasi Otorisasi Pengguna jika instance User diberikan
        if ($user instanceof User) {
            if ($user->isMember()) {
                throw new AuthorizationException('Mitra Member tidak memiliki wewenang untuk mencatat retur barang.');
            }

            if ($user->isAdminLapak()) {
                if (! $user->hasActiveLapakAssignment($lapakId, $returnDateStr)) {
                    throw new AuthorizationException(
                        "Anda tidak memiliki penugasan aktif pada lapak ini untuk tanggal {$returnDateStr}."
                    );
                }
            } elseif (! $user->isAdminBase()) {
                throw new AuthorizationException('Peran Anda tidak diizinkan untuk mencatat retur barang.');
            }
        }

        // 2. Validasi Lapak
        $lapak = Lapak::find($lapakId);
        if (! $lapak) {
            throw new InvalidArgumentException("Lapak dengan ID #{$lapakId} tidak ditemukan.");
        }

        if (! $lapak->is_active) {
            throw new InvalidArgumentException("Lapak '{$lapak->lapak_name}' sedang berstatus nonaktif.");
        }

        // 3. Validasi Daftar Barang Retur
        if (empty($items) || ! is_array($items)) {
            throw new InvalidArgumentException("Daftar barang retur tidak boleh kosong.");
        }

        // Cegah duplikasi consignment_detail_id dalam satu retur.
        $detailIds = array_column($items, 'consignment_detail_id');
        if (count($detailIds) !== count(array_unique($detailIds))) {
            throw new InvalidArgumentException("Terdapat duplikasi barang konsinyasi dalam satu formulir retur.");
        }

        // Validasi format kuantitas untuk setiap item
        foreach ($items as $index => $item) {
            $itemNum = $index + 1;
            $qty = $item['quantity'] ?? null;

            if ($qty === null || ! is_numeric($qty) || (int) $qty != $qty || (int) $qty <= 0) {
                throw new InvalidArgumentException("Kuantitas retur untuk item #{$itemNum} harus berupa bilangan bulat positif.");
            }
        }

        // Urutkan item berdasarkan consignment_detail_id ASC untuk mencegah deadlock saat multi-item concurrent locking
        $sortedItems = collect($items)
            ->sortBy('consignment_detail_id')
            ->values()
            ->all();

        // 4. Eksekusi Transaksi Database Atomik dengan Row-Level Locking
        return DB::transaction(function () use ($lapak, $userId, $returnDateStr, $sortedItems, $notes) {
            $returnNumber = 'RET-' . date('Ymd', strtotime($returnDateStr)) . '-' . strtoupper(Str::random(6));

            $productReturn = ProductReturn::create([
                'return_number' => $returnNumber,
                'return_date' => $returnDateStr,
                'lapak_id' => $lapak->id,
                'recorded_by_user_id' => $userId,
                'status' => ProductReturn::STATUS_SELESAI,
                'notes' => $notes,
            ]);

            foreach ($sortedItems as $index => $item) {
                $detailId = (int) $item['consignment_detail_id'];
                $quantity = (int) $item['quantity'];
                $itemIndex = $index + 1;

                // Kunci baris detail konsinyasi dengan lockForUpdate()
                /** @var ConsignmentDetail|null $consignmentDetail */
                $consignmentDetail = ConsignmentDetail::where('id', $detailId)
                    ->lockForUpdate()
                    ->first();

                if (! $consignmentDetail) {
                    throw new InvalidArgumentException("Detail konsinyasi pada item #{$itemIndex} (ID #{$detailId}) tidak ditemukan.");
                }

                // Lapak alokasi konsinyasi harus sama dengan lapak retur.
                if ((int) $consignmentDetail->lapak_id !== (int) $lapak->id) {
                    throw new InvalidArgumentException(
                        "Lapak alokasi konsinyasi (#{$consignmentDetail->lapak_id}) tidak sesuai dengan lapak transaksi (#{$lapak->id})."
                    );
                }

                // Validasi integritas produk dan kepemilikan member
                $this->stockService->validateConsignmentIntegrity($consignmentDetail, $lapak->id);
                if ($consignmentDetail->consignment->consignment_date->toDateString() > $returnDateStr) {
                    throw new InvalidArgumentException('Tanggal transaksi mendahului tanggal titipan.');
                }

                // Validasi kecukupan sisa stok yang tersedia (setelah lock)
                $this->stockService->assertStockAvailable($consignmentDetail, $quantity);

                ProductReturnDetail::create([
                    'return_id' => $productReturn->id,
                    'consignment_detail_id' => $consignmentDetail->id,
                    'quantity' => $quantity,
                    'reason' => $item['reason'] ?? 'Produk tidak terjual/rusak',
                ]);

                $this->stockService->rebuildSaleBalances($detailId, $consignmentDetail->quantity);
            }

            return $productReturn->load([
                'lapak',
                'recordedBy',
                'details.consignmentDetail.product.member',
            ]);
        });
    }

    /**
     * Menangani perubahan status untuk retur lama yang masih dalam proses.
     *
     * Transisi yang sah:
     * - DIAJUKAN_LAPAK -> DITERIMA_BASE
     * - DIAJUKAN_LAPAK -> DIBATALKAN
     * - DITERIMA_BASE  -> SELESAI
     *
     * Transisi ILEGAL (contoh: DITERIMA_BASE -> DIBATALKAN, SELESAI -> *, DIBATALKAN -> *) ditolak.
     *
     * @throws IllegalReturnStatusException
     * @throws AuthorizationException
     */
    public function updateStatus(
        int $returnId,
        string $targetStatus,
        ?string $notes = null,
        ?User $user = null
    ): ProductReturn {
        return DB::transaction(function () use ($returnId, $targetStatus, $notes, $user) {
            /** @var ProductReturn|null $return */
            $return = ProductReturn::where('id', $returnId)->lockForUpdate()->firstOrFail();

            $currentStatus = $return->status;

            // 1. Otorisasi peran pengguna jika instance User disertakan
            if ($user !== null) {
                if (! $user->isAdminBase() && ! $user->isAdminLapak()) {
                    throw new AuthorizationException('Anda tidak berwenang mengubah status retur operasional.');
                }

                if (in_array($targetStatus, [ProductReturn::STATUS_DITERIMA_BASE, ProductReturn::STATUS_SELESAI], true)) {
                    if (! $user->isAdminBase()) {
                        throw new AuthorizationException('Hanya Admin Base yang berwenang menerima dan menyelesaikan retur.');
                    }
                } elseif ($targetStatus === ProductReturn::STATUS_DIBATALKAN) {
                    if ($user->isAdminLapak() && ! $user->hasActiveLapakAssignment($return->lapak_id, $return->return_date)) {
                        throw new AuthorizationException('Anda tidak memiliki wewenang pada lapak ini untuk membatalkan retur.');
                    }
                }
            }

            // 2. Validasi Finite State Machine
            $allowed = match ($currentStatus) {
                ProductReturn::STATUS_DIAJUKAN_LAPAK => in_array($targetStatus, [
                    ProductReturn::STATUS_DITERIMA_BASE,
                    ProductReturn::STATUS_DIBATALKAN,
                ], true),
                ProductReturn::STATUS_DITERIMA_BASE => in_array($targetStatus, [
                    ProductReturn::STATUS_SELESAI,
                ], true),
                default => false,
            };

            if (! $allowed) {
                throw new IllegalReturnStatusException($currentStatus, $targetStatus);
            }

            $updateData = ['status' => $targetStatus];

            if ($notes !== null && trim($notes) !== '') {
                $prefix = now()->format('Y-m-d H:i') . ' [' . $targetStatus . ']';
                $existingNotes = $return->notes ? $return->notes . "\n" : '';
                $updateData['notes'] = $existingNotes . $prefix . ' ' . trim($notes);
            }

            $return->update($updateData);
            if ($targetStatus === ProductReturn::STATUS_DIBATALKAN) {
                $lots = ConsignmentDetail::whereIn('id', $return->details()->select('consignment_detail_id'))
                    ->orderBy('id')->lockForUpdate()->get();
                foreach ($lots as $lot) {
                    $this->stockService->rebuildSaleBalances($lot->id, $lot->quantity);
                }
            }

            return $return->fresh([
                'lapak',
                'recordedBy',
                'details.consignmentDetail.product.member',
            ]);
        });
    }

    /**
     * Mengambil alokasi barang konsinyasi yang memiliki stok tersedia untuk retur.
     *
     * @param  int  $lapakId
     * @return \Illuminate\Support\Collection<int, ConsignmentDetail>
     */
    public function getAvailableConsignmentsForLapak(int $lapakId, ?string $date = null)
    {
        $details = ConsignmentDetail::with(['product.member', 'consignment'])
            ->where('lapak_id', $lapakId)
            ->when($date, fn ($q) => $q->whereHas('consignment', fn ($c) => $c->whereDate('consignment_date', '<=', $date)))
            ->get();

        return $details->map(function ($detail) {
            $available = $this->stockService->getAvailableStock($detail);
            $detail->available_stock = $available;
            return $detail;
        })->filter(function ($detail) {
            return $detail->available_stock > 0;
        })->values();
    }
}
