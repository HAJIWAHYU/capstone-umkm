<?php

namespace App\Services;

use App\Models\Product;
use App\Models\PromoRule;
use Carbon\CarbonInterface;
use InvalidArgumentException;

class PricingService
{
    /**
     * Hitung harga jual promo berdasarkan aturan promo yang aktif.
     * Formula:
     *   harga_promo = harga_jual_normal - (potongan_member + potongan_owner_fee)
     */
    public function calculatePromoPrice(Product $product, PromoRule $rule, CarbonInterface|string $saleDate): float
    {
        $date = is_string($saleDate) ? \Carbon\Carbon::parse($saleDate) : $saleDate;

        if (! $rule->is_active) {
            throw new InvalidArgumentException("Aturan promo '{$rule->rule_name}' sedang non-aktif.");
        }

        if ($date->lt($rule->start_date) || ($rule->end_date && $date->gt($rule->end_date))) {
            throw new InvalidArgumentException("Aturan promo '{$rule->rule_name}' tidak berlaku pada tanggal {$date->toDateString()}.");
        }

        $normalPrice = (float) $product->normal_selling_price;
        $totalReduction = (float) $rule->member_reduction + (float) $rule->owner_fee_reduction;

        $promoPrice = max(0, $normalPrice - $totalReduction);

        return round($promoPrice, 2);
    }

    /**
     * Menghitung rincian harga promo, fee lapak, dan bagi hasil member dengan aturan promo.
     *
     * @return array{
     *     normal_member_price_snapshot: float,
     *     normal_owner_fee_snapshot: float,
     *     normal_selling_price_snapshot: float,
     *     promo_member_price_snapshot: float,
     *     promo_owner_fee_snapshot: float,
     *     promo_selling_price_snapshot: float
     * }
     */
    public function calculatePromoBreakdown(Product $product, PromoRule $rule, ?float $memberReductionOverride = null): array
    {
        $memberPrice = (float) $product->member_price;
        $ownerFee = (float) $product->default_owner_fee;
        $normalSellingPrice = $memberPrice + $ownerFee;

        $memberReduction = $memberReductionOverride !== null
            ? $memberReductionOverride
            : (float) $rule->member_reduction;

        if ($memberReduction < 0) {
            throw new InvalidArgumentException('Potongan promo member tidak boleh bernilai negatif.');
        }

        $promoOwnerFee = max(0, $ownerFee - (float) $rule->owner_fee_reduction);
        $promoMemberPrice = max(0, $memberPrice - $memberReduction);
        $promoSellingPrice = $promoMemberPrice + $promoOwnerFee;

        if ($promoMemberPrice <= 0) {
            throw new InvalidArgumentException(
                "Potongan promo member (Rp" . number_format($memberReduction, 0) . ") menyebabkan harga member menjadi Rp" . number_format($promoMemberPrice, 0) . " (harus > 0)."
            );
        }

        if ($promoSellingPrice <= 0) {
            throw new InvalidArgumentException("Hasil harga jual promo tidak boleh nol atau negatif.");
        }

        return [
            'normal_member_price_snapshot' => $memberPrice,
            'normal_owner_fee_snapshot' => $ownerFee,
            'normal_selling_price_snapshot' => $normalSellingPrice,
            'promo_member_price_snapshot' => $promoMemberPrice,
            'promo_owner_fee_snapshot' => $promoOwnerFee,
            'promo_selling_price_snapshot' => $promoSellingPrice,
        ];
    }

    /**
     * Menghitung rincian snapshot harga, fee lapak, dan bagi hasil member untuk detail penjualan harian.
     *
     * @return array{
     *     normal_qty: int,
     *     promo_qty: int,
     *     promo_rule_id: int|null,
     *     normal_member_price_snapshot: float,
     *     normal_owner_fee_snapshot: float,
     *     normal_selling_price_snapshot: float,
     *     promo_member_price_snapshot: float,
     *     promo_owner_fee_snapshot: float,
     *     promo_selling_price_snapshot: float,
     *     subtotal_member: float,
     *     subtotal_lapak: float
     * }
     */
    public function calculateDailySaleDetail(
        Product $product,
        int $normalQty,
        int $promoQty,
        ?PromoRule $promoRule = null,
        CarbonInterface|string|null $saleDate = null,
        ?float $memberReductionOverride = null
    ): array {
        if ($normalQty < 0 || $promoQty < 0) {
            throw new InvalidArgumentException("Kuantitas penjualan tidak boleh bernilai negatif.");
        }

        $normalMember = (float) $product->member_price;
        $normalFee = (float) $product->default_owner_fee;
        $normalSelling = $normalMember + $normalFee;

        // Aturan: normal_member_price > 0
        if ($normalMember <= 0) {
            throw new InvalidArgumentException("Harga produk member harus lebih besar dari nol.");
        }

        // Aturan: normal_owner_fee >= 0
        if ($normalFee < 0) {
            throw new InvalidArgumentException("Fee lapak/owner tidak boleh bernilai negatif.");
        }

        // Aturan: harga jual valid (> 0)
        if ($normalSelling <= 0) {
            throw new InvalidArgumentException("Harga jual normal produk harus lebih besar dari nol.");
        }

        // Penanganan promo
        if ($promoQty > 0) {
            if (! $promoRule) {
                throw new InvalidArgumentException("Aturan promo wajib disertakan jika kuantitas promo lebih dari nol.");
            }

            if (! $promoRule->is_active) {
                throw new InvalidArgumentException("Aturan promo '{$promoRule->rule_name}' sedang non-aktif.");
            }

            if ($saleDate !== null) {
                $date = is_string($saleDate) ? \Carbon\Carbon::parse($saleDate) : $saleDate;
                if ($date->lt($promoRule->start_date) || ($promoRule->end_date && $date->gt($promoRule->end_date))) {
                    throw new InvalidArgumentException("Aturan promo '{$promoRule->rule_name}' tidak berlaku pada tanggal {$date->toDateString()}.");
                }
            }

            $breakdown = $this->calculatePromoBreakdown($product, $promoRule, $memberReductionOverride);
            $promoRuleId = $promoRule->id;
            $promoMember = $breakdown['promo_member_price_snapshot'];
            $promoFee = $breakdown['promo_owner_fee_snapshot'];
            $promoSelling = $breakdown['promo_selling_price_snapshot'];
        } else {
            // Aturan Bagian B: Jika promo_qty == 0, promo_rule_id harus null dan seluruh snapshot promo harus 0.00
            $promoRuleId = null;
            $promoMember = 0.00;
            $promoFee = 0.00;
            $promoSelling = 0.00;
        }

        $subtotalMember = ($normalQty * $normalMember) + ($promoQty * $promoMember);
        $subtotalLapak = ($normalQty * $normalFee) + ($promoQty * $promoFee);

        return [
            'normal_qty' => $normalQty,
            'promo_qty' => $promoQty,
            'promo_rule_id' => $promoRuleId,
            'normal_member_price_snapshot' => $normalMember,
            'normal_owner_fee_snapshot' => $normalFee,
            'normal_selling_price_snapshot' => $normalSelling,
            'promo_member_price_snapshot' => $promoMember,
            'promo_owner_fee_snapshot' => $promoFee,
            'promo_selling_price_snapshot' => $promoSelling,
            'subtotal_member' => round($subtotalMember, 2),
            'subtotal_lapak' => round($subtotalLapak, 2),
        ];
    }
}
