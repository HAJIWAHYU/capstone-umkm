<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\ConsignmentDetail;
use App\Models\DailySale;
use App\Models\DailySaleDetail;
use App\Models\Lapak;
use App\Models\PromoRule;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DailySaleService
{
    public function __construct(
        protected StockService $stockService,
        protected PricingService $pricingService
    ) {}

    /**
     * Mencatat penjualan harian lapak secara atomik dengan validasi stok, harga, promo, dan locking.
     *
     * @param  User  $user  Karyawan atau Admin Base
     * @param  array{
     *     lapak_id: int,
     *     sale_date: string,
     *     notes?: string|null,
     *     items: array<int, array{
     *         consignment_detail_id: int,
     *         normal_qty: int,
     *         promo_qty?: int,
     *         promo_rule_id?: int|null
     *     }>
     * } $data
     * @return DailySale
     *
     * @throws AuthorizationException
     * @throws InvalidArgumentException
     * @throws InsufficientStockException
     */
    public function recordDailySale(User $user, array $data): DailySale
    {
        $lapakId = (int) ($data['lapak_id'] ?? 0);
        $saleDate = Carbon::parse($data['sale_date'] ?? now())->toDateString();

        // 1. Otorisasi Akses Pengguna & Validasi Assignment Lapak
        if ($user->isMember()) {
            throw new AuthorizationException('Mitra Member tidak memiliki wewenang untuk mencatat transaksi penjualan harian.');
        }

        if ($user->isAdminLapak()) {
            if (! $user->hasActiveLapakAssignment($lapakId, $saleDate)) {
                throw new AuthorizationException(
                    "Anda tidak memiliki penugasan aktif pada lapak ini untuk tanggal {$saleDate}."
                );
            }
        } elseif (! $user->isAdminBase()) {
            throw new AuthorizationException('Peran Anda tidak diizinkan untuk mencatat penjualan.');
        }

        // 2. Validasi Lapak
        $lapak = Lapak::find($lapakId);
        if (! $lapak) {
            throw new InvalidArgumentException("Lapak dengan ID #{$lapakId} tidak ditemukan.");
        }

        if (! $lapak->is_active) {
            throw new InvalidArgumentException("Lapak '{$lapak->lapak_name}' sedang berstatus nonaktif.");
        }

        // 3. Validasi Daftar Item Penjualan
        if (empty($data['items']) || ! is_array($data['items'])) {
            throw new InvalidArgumentException('Daftar barang terjual tidak boleh kosong.');
        }

        // Cegah duplikasi consignment_detail_id dalam satu transaksi
        $detailIds = array_column($data['items'], 'consignment_detail_id');
        if (count($detailIds) !== count(array_unique($detailIds))) {
            throw new InvalidArgumentException('Terdapat duplikasi barang konsinyasi dalam satu formulir penjualan harian.');
        }

        // Urutkan item berdasarkan consignment_detail_id ASC untuk mencegah deadlock saat multi-item concurrency lock
        $sortedItems = collect($data['items'])
            ->sortBy('consignment_detail_id')
            ->values()
            ->all();

        // 4. Eksekusi Database Transaction dengan Row-Level Locking
        return DB::transaction(function () use ($user, $lapak, $saleDate, $data, $sortedItems) {
            // Cek apakah sudah ada rekap penjualan untuk lapak & tanggal ini (maksimal 3x input per hari)
            $existing = DailySale::where('lapak_id', $lapak->id)
                ->whereDate('sale_date', $saleDate)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $hasPaidEarning = $existing->memberDailyEarnings()
                    ->where('payment_status', \App\Models\MemberDailyEarning::STATUS_SUDAH_DIBAYAR)
                    ->exists();

                if ($hasPaidEarning) {
                    throw new InvalidArgumentException(
                        "Rekap penjualan untuk lapak '{$lapak->lapak_name}' pada tanggal {$saleDate} sudah dibayarkan kepada mitra sehingga tidak dapat ditambah lagi."
                    );
                }

                if ((int) $existing->submission_count >= DailySale::MAX_SUBMISSIONS_PER_DAY) {
                    throw new InvalidArgumentException(
                        "Batas maksimal pencatatan penjualan (" . DailySale::MAX_SUBMISSIONS_PER_DAY . "x per hari) untuk lapak '{$lapak->lapak_name}' pada tanggal {$saleDate} sudah tercapai."
                    );
                }

                $mergedNotes = trim(implode(' | ', array_filter([
                    $existing->notes,
                    $data['notes'] ?? null,
                ])));

                $existing->update([
                    'submission_count' => ((int) $existing->submission_count) + 1,
                    'notes' => $mergedNotes !== '' ? $mergedNotes : null,
                ]);

                $dailySale = $existing;
            } else {
                // Buat Header Rekap Penjualan Harian (input ke-1)
                $dailySale = DailySale::create([
                    'sale_date' => $saleDate,
                    'lapak_id' => $lapak->id,
                    'recorded_by_user_id' => $user->id,
                    'notes' => $data['notes'] ?? null,
                    'submission_count' => 1,
                ]);
            }

            // Proses setiap item secara atomik
            foreach ($sortedItems as $index => $item) {
                $detailId = (int) $item['consignment_detail_id'];
                $itemIndex = $index + 1;

                // Kunci baris detail konsinyasi dengan lockForUpdate()
                $consignmentDetail = ConsignmentDetail::where('id', $detailId)
                    ->lockForUpdate()
                    ->first();

                if (! $consignmentDetail) {
                    throw new InvalidArgumentException("Detail konsinyasi pada item #{$itemIndex} (ID #{$detailId}) tidak ditemukan.");
                }

                // Invariant: Lapak alokasi konsinyasi harus sama persis dengan lapak penjualan
                if ((int) $consignmentDetail->lapak_id !== (int) $lapak->id) {
                    throw new InvalidArgumentException(
                        "Pelanggaran alokasi lapak: Barang '{$consignmentDetail->product?->product_name}' dialokasikan untuk lapak #{$consignmentDetail->lapak_id}, bukan lapak transaksi #{$lapak->id}."
                    );
                }

                // Validasi integritas produk dan member
                $this->stockService->validateConsignmentIntegrity($consignmentDetail, $lapak->id);
                if ($consignmentDetail->consignment->consignment_date->toDateString() > $saleDate) {
                    throw new InvalidArgumentException('Tanggal transaksi mendahului tanggal titipan.');
                }

                // Validasi Kuantitas
                $normalQty = (int) ($item['normal_qty'] ?? 0);
                $promoQty = (int) ($item['promo_qty'] ?? 0);

                if ($normalQty < 0 || $promoQty < 0) {
                    throw new InvalidArgumentException("Kuantitas penjualan untuk item #{$itemIndex} tidak boleh negatif.");
                }

                $totalQty = $normalQty + $promoQty;
                if ($totalQty <= 0) {
                    throw new InvalidArgumentException("Total kuantitas terjual untuk barang '{$consignmentDetail->product?->product_name}' minimal 1 unit.");
                }

                // Validasi ketersediaan stok konsinyasi terkini (setelah lock)
                $this->stockService->assertStockAvailable($consignmentDetail, $totalQty);

                // Validasi Aturan Promo jika ada kuantitas promo
                $promoRule = null;
                if ($promoQty > 0) {
                    if (empty($item['promo_rule_id'])) {
                        throw new InvalidArgumentException(
                            "Aturan promo wajib dipilih untuk barang '{$consignmentDetail->product?->product_name}' karena terdapat kuantitas promo."
                        );
                    }

                    $promoRule = PromoRule::find($item['promo_rule_id']);
                    if (! $promoRule) {
                        throw new InvalidArgumentException("Aturan promo #{$item['promo_rule_id']} tidak ditemukan.");
                    }
                }

                $memberReductionOverride = (array_key_exists('promo_member_reduction', $item)
                    && $item['promo_member_reduction'] !== null
                    && $item['promo_member_reduction'] !== '')
                    ? (float) $item['promo_member_reduction']
                    : null;

                // Kalkulasi snapshot harga dan bagi hasil secara server-side via PricingService
                $pricing = $this->pricingService->calculateDailySaleDetail(
                    $consignmentDetail->product,
                    $normalQty,
                    $promoQty,
                    $promoRule,
                    $saleDate,
                    $memberReductionOverride
                );

                // Simpan atau gabungkan ke baris detail penjualan harian yang sudah ada pada hari yang sama
                $existingDetail = DailySaleDetail::where('daily_sales_id', $dailySale->id)
                    ->where('consignment_detail_id', $consignmentDetail->id)
                    ->lockForUpdate()
                    ->first();

                if ($existingDetail) {
                    $updatePayload = [
                        'normal_qty' => (int) $existingDetail->normal_qty + $pricing['normal_qty'],
                        'promo_qty' => (int) $existingDetail->promo_qty + $pricing['promo_qty'],
                    ];

                    if ($pricing['promo_qty'] > 0) {
                        if (
                            (int) $existingDetail->promo_qty > 0
                            && (
                                (float) $existingDetail->promo_member_price_snapshot !== (float) $pricing['promo_member_price_snapshot']
                                || (float) $existingDetail->promo_owner_fee_snapshot !== (float) $pricing['promo_owner_fee_snapshot']
                            )
                        ) {
                            throw new InvalidArgumentException(
                                "Produk '{$consignmentDetail->product?->product_name}' sudah tercatat promo hari ini dengan harga Rp" . number_format((float) $existingDetail->promo_selling_price_snapshot, 0, ',', '.') . ". Gunakan nominal potongan yang sama."
                            );
                        }

                        $updatePayload['promo_rule_id'] = $pricing['promo_rule_id'];
                        $updatePayload['promo_member_price_snapshot'] = $pricing['promo_member_price_snapshot'];
                        $updatePayload['promo_owner_fee_snapshot'] = $pricing['promo_owner_fee_snapshot'];
                        $updatePayload['promo_selling_price_snapshot'] = $pricing['promo_selling_price_snapshot'];
                    }

                    $existingDetail->update($updatePayload);
                } else {
                    DailySaleDetail::create([
                        'daily_sales_id' => $dailySale->id,
                        'consignment_detail_id' => $consignmentDetail->id,
                        'promo_rule_id' => $pricing['promo_rule_id'],
                        'normal_qty' => $pricing['normal_qty'],
                        'promo_qty' => $pricing['promo_qty'],
                        'normal_member_price_snapshot' => $pricing['normal_member_price_snapshot'],
                        'normal_owner_fee_snapshot' => $pricing['normal_owner_fee_snapshot'],
                        'normal_selling_price_snapshot' => $pricing['normal_selling_price_snapshot'],
                        'promo_member_price_snapshot' => $pricing['promo_member_price_snapshot'],
                        'promo_owner_fee_snapshot' => $pricing['promo_owner_fee_snapshot'],
                        'promo_selling_price_snapshot' => $pricing['promo_selling_price_snapshot'],
                    ]);
                }

                $this->stockService->rebuildSaleBalances($detailId, $consignmentDetail->quantity);
            }

            // Jika pendapatan harian (belum dibayar) sudah pernah digenerate hari ini, hitung ulang otomatis agar sinkron
            if ($dailySale->memberDailyEarnings()->exists()) {
                app(MemberDailyEarningService::class)->generateAndStoreForDailySale($dailySale);
            }

            return $dailySale->load([
                'lapak',
                'recordedByUser',
                'details.consignmentDetail.product.member',
                'details.promoRule',
            ]);
        });
    }

    /**
     * Mengambil daftar alokasi barang konsinyasi yang tersedia di lapak tertentu dengan stok > 0.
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

    /**
     * Mengambil aturan promo yang aktif dan berlaku pada tanggal tertentu.
     */
    public function getActivePromoRulesForDate(CarbonInterface|string $date): Collection
    {
        $checkDate = is_string($date) ? Carbon::parse($date)->toDateString() : $date->toDateString();

        return PromoRule::where('is_active', true)
            ->whereDate('start_date', '<=', $checkDate)
            ->where(function ($query) use ($checkDate) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $checkDate);
            })
            ->orderBy('rule_name')
            ->get();
    }
}
