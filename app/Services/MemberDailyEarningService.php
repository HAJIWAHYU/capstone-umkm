<?php

namespace App\Services;

use App\Exceptions\ImmutableEarningException;
use App\Exceptions\OutOfTariffRangeException;
use App\Models\DailySale;
use App\Models\DailySaleDetail;
use App\Models\Member;
use App\Models\MemberDailyEarning;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class MemberDailyEarningService
{
    public function __construct(
        protected ShippingService $shippingService
    ) {}

    /**
     * Menghitung dan menyimpan / memperbarui data pendapatan harian member untuk sebuah DailySale secara atomik dan idempotent.
     *
     * @param  DailySale|int  $dailySale
     * @return Collection<int, MemberDailyEarning>
     *
     * @throws InvalidArgumentException
     * @throws OutOfTariffRangeException
     * @throws ImmutableEarningException
     */
    public function generateAndStoreForDailySale(DailySale|int $dailySale): Collection
    {
        $saleId = $dailySale instanceof DailySale ? $dailySale->id : $dailySale;

        return DB::transaction(function () use ($saleId) {
            // 1. Kunci baris header DailySale untuk serialisasi proses generate bersamaan
            $sale = DailySale::with([
                'lapak',
                'details.consignmentDetail.product.member',
            ])
                ->where('id', $saleId)
                ->lockForUpdate()
                ->first();

            if (! $sale) {
                throw new InvalidArgumentException("Transaksi penjualan harian dengan ID #{$saleId} tidak ditemukan.");
            }

            // 2. Periksa apakah sudah ada earning untuk sale ini yang statusnya SUDAH_DIBAYAR
            $existingEarnings = MemberDailyEarning::where('daily_sales_id', $sale->id)
                ->lockForUpdate()
                ->get()
                ->keyBy('member_id');

            foreach ($existingEarnings as $existing) {
                if ($existing->payment_status === MemberDailyEarning::STATUS_SUDAH_DIBAYAR) {
                    $memberName = $existing->member?->name ?? "ID #{$existing->member_id}";
                    throw new InvalidArgumentException(
                        "Pendapatan harian untuk member '{$memberName}' pada transaksi penjualan ini sudah dibayar (SUDAH_DIBAYAR) dan tidak dapat dihitung ulang atau dimodifikasi."
                    );
                }
            }

            // 3. Kelompokkan detail penjualan berdasarkan member_id
            $detailsByMember = $sale->details->groupBy(function (DailySaleDetail $detail) {
                return $detail->consignmentDetail?->product?->member_id;
            });

            $storedEarnings = new Collection();

            // 4. Hitung dan simpan untuk setiap member yang memiliki penjualan pada transaksi ini
            foreach ($detailsByMember as $memberId => $memberDetails) {
                if (! $memberId) {
                    continue;
                }

                $member = Member::find($memberId);
                $memberName = $member?->name ?? "Member #{$memberId}";

                // Validasi & Hitung kuantitas
                $normalQty = (int) $memberDetails->sum('normal_qty');
                $promoQty = (int) $memberDetails->sum('promo_qty');
                $totalQty = $normalQty + $promoQty;

                // Hitung pendapatan kotor member menggunakan snapshot harga member (bukan master harga terkini dan bukan fee owner)
                $grossEarning = 0.0;
                foreach ($memberDetails as $d) {
                    $itemNormalGross = (int) $d->normal_qty * (float) $d->normal_member_price_snapshot;
                    $itemPromoGross = (int) $d->promo_qty * (float) $d->promo_member_price_snapshot;
                    $grossEarning += ($itemNormalGross + $itemPromoGross);
                }
                $grossEarning = round($grossEarning, 2);

                // Hitung ongkir per member berdasarkan konfigurasi lapak dan kuantitas total penjualan member ini
                try {
                    $shippingResult = $this->shippingService->calculateFee(
                        $sale->lapak,
                        $totalQty,
                        $sale->sale_date
                    );
                } catch (OutOfTariffRangeException $e) {
                    throw new InvalidArgumentException(
                        "Total kuantitas penjualan member '{$memberName}' ({$totalQty} pcs) melebihi batas tarif ongkir maksimal (" . ShippingService::MAX_ALLOWED_QTY . " pcs). Proses perhitungan pendapatan dihentikan.",
                        0,
                        $e
                    );
                }

                $shippingFee = round((float) $shippingResult['fee'], 2);
                $tariffId = $shippingResult['tariff_id'];

                // Hitung pendapatan bersih member: net_earning = gross_earning - shipping_fee
                $netEarning = round($grossEarning - $shippingFee, 2);

                /** @var MemberDailyEarning|null $existing */
                $existing = $existingEarnings->get($memberId);

                if ($existing) {
                    // Update idempotent untuk earning yang belum dibayar
                    $existing->update([
                        'shipping_tariff_id' => $tariffId,
                        'total_qty' => $totalQty,
                        'gross_earning' => $grossEarning,
                        'shipping_fee' => $shippingFee,
                        'net_earning' => $netEarning,
                        'calculated_at' => now(),
                    ]);
                    $storedEarnings->push($existing->fresh(['member', 'dailySale.lapak', 'shippingTariff']));
                } else {
                    $newEarning = MemberDailyEarning::create([
                        'daily_sales_id' => $sale->id,
                        'member_id' => $memberId,
                        'shipping_tariff_id' => $tariffId,
                        'total_qty' => $totalQty,
                        'gross_earning' => $grossEarning,
                        'shipping_fee' => $shippingFee,
                        'net_earning' => $netEarning,
                        'payment_status' => MemberDailyEarning::STATUS_BELUM_DIBAYAR,
                        'calculated_at' => now(),
                    ]);
                    $storedEarnings->push($newEarning->load(['member', 'dailySale.lapak', 'shippingTariff']));
                }
            }

            return $storedEarnings;
        });
    }

    /**
     * Menghitung dan menyimpan pendapatan harian untuk lapak dan tanggal tertentu.
     */
    public function generateForDateAndLapak(CarbonInterface|string $saleDate, int $lapakId): Collection
    {
        $dateStr = is_string($saleDate) ? Carbon::parse($saleDate)->toDateString() : $saleDate->toDateString();

        $dailySale = DailySale::where('lapak_id', $lapakId)
            ->whereDate('sale_date', $dateStr)
            ->first();

        if (! $dailySale) {
            throw new InvalidArgumentException(
                "Rekap penjualan untuk lapak ID #{$lapakId} pada tanggal {$dateStr} tidak ditemukan."
            );
        }

        return $this->generateAndStoreForDailySale($dailySale);
    }

    /**
     * Menghitung ulang satu data pendapatan member harian secara spesifik.
     */
    public function recalculateSingleEarning(MemberDailyEarning $earning): MemberDailyEarning
    {
        return DB::transaction(function () use ($earning) {
            $lockedEarning = MemberDailyEarning::where('id', $earning->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedEarning->payment_status === MemberDailyEarning::STATUS_SUDAH_DIBAYAR) {
                throw new InvalidArgumentException(
                    "Pendapatan harian #{$lockedEarning->id} sudah dibayar (SUDAH_DIBAYAR) dan tidak dapat dihitung ulang."
                );
            }

            $dailySale = DailySale::with([
                'lapak',
                'details.consignmentDetail.product',
            ])->findOrFail($lockedEarning->daily_sales_id);

            // Filter hanya detail untuk member ini
            $memberDetails = $dailySale->details->filter(function (DailySaleDetail $d) use ($lockedEarning) {
                return (int) $d->consignmentDetail?->product?->member_id === (int) $lockedEarning->member_id;
            });

            $normalQty = (int) $memberDetails->sum('normal_qty');
            $promoQty = (int) $memberDetails->sum('promo_qty');
            $totalQty = $normalQty + $promoQty;

            $grossEarning = 0.0;
            foreach ($memberDetails as $d) {
                $grossEarning += ((int) $d->normal_qty * (float) $d->normal_member_price_snapshot)
                    + ((int) $d->promo_qty * (float) $d->promo_member_price_snapshot);
            }
            $grossEarning = round($grossEarning, 2);

            $member = Member::find($lockedEarning->member_id);
            $memberName = $member?->name ?? "Member #{$lockedEarning->member_id}";

            try {
                $shippingResult = $this->shippingService->calculateFee(
                    $dailySale->lapak,
                    $totalQty,
                    $dailySale->sale_date
                );
            } catch (OutOfTariffRangeException $e) {
                throw new InvalidArgumentException(
                    "Total kuantitas penjualan member '{$memberName}' ({$totalQty} pcs) melebihi batas tarif ongkir maksimal (" . ShippingService::MAX_ALLOWED_QTY . " pcs). Proses perhitungan pendapatan dihentikan.",
                    0,
                    $e
                );
            }

            $shippingFee = round((float) $shippingResult['fee'], 2);
            $tariffId = $shippingResult['tariff_id'];
            $netEarning = round($grossEarning - $shippingFee, 2);

            $lockedEarning->update([
                'shipping_tariff_id' => $tariffId,
                'total_qty' => $totalQty,
                'gross_earning' => $grossEarning,
                'shipping_fee' => $shippingFee,
                'net_earning' => $netEarning,
                'calculated_at' => now(),
            ]);

            return $lockedEarning->fresh(['member', 'dailySale.lapak', 'shippingTariff']);
        });
    }
}
