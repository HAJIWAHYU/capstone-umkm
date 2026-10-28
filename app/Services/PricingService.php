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
    public function calculatePromoBreakdown(Product $product, PromoRule $rule): array
    {
        $memberPrice = (float) $product->member_price;
        $ownerFee = (float) $product->default_owner_fee;
        $normalSellingPrice = $memberPrice + $ownerFee;

        $promoOwnerFee = max(0, $ownerFee - (float) $rule->owner_fee_reduction);
        $promoMemberPrice = max(0, $memberPrice - (float) $rule->member_reduction);
        $promoSellingPrice = $promoMemberPrice + $promoOwnerFee;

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
        ?PromoRule $promoRule = null
    ): array {
        if ($normalQty < 0 || $promoQty < 0) {
            throw new InvalidArgumentException("Kuantitas penjualan tidak boleh bernilai negatif.");
        }

        $normalMember = (float) $product->member_price;
        $normalFee = (float) $product->default_owner_fee;
        $normalSelling = $normalMember + $normalFee;

        if ($normalMember < 0 || $normalFee < 0) {
            throw new InvalidArgumentException("Harga atau fee produk tidak boleh bernilai negatif.");
        }

        $promoMember = $normalMember;
        $promoFee = $normalFee;
        $promoSelling = $normalSelling;

        if ($promoRule) {
            $breakdown = $this->calculatePromoBreakdown($product, $promoRule);
            $promoMember = $breakdown['promo_member_price_snapshot'];
            $promoFee = $breakdown['promo_owner_fee_snapshot'];
            $promoSelling = $breakdown['promo_selling_price_snapshot'];
        }

        $subtotalMember = ($normalQty * $normalMember) + ($promoQty * $promoMember);
        $subtotalLapak = ($normalQty * $normalFee) + ($promoQty * $promoFee);

        return [
            'normal_qty' => $normalQty,
            'promo_qty' => $promoQty,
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
