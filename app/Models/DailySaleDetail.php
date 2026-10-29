<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailySaleDetail extends Model
{
    use HasFactory;

    protected $table = 'daily_sales_details';

    protected $fillable = [
        'daily_sales_id',
        'consignment_detail_id',
        'promo_rule_id',
        'normal_qty',
        'promo_qty',
        'normal_member_price_snapshot',
        'normal_owner_fee_snapshot',
        'normal_selling_price_snapshot',
        'promo_member_price_snapshot',
        'promo_owner_fee_snapshot',
        'promo_selling_price_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'normal_qty' => 'integer',
            'promo_qty' => 'integer',
            'normal_member_price_snapshot' => 'decimal:2',
            'normal_owner_fee_snapshot' => 'decimal:2',
            'normal_selling_price_snapshot' => 'decimal:2',
            'promo_member_price_snapshot' => 'decimal:2',
            'promo_owner_fee_snapshot' => 'decimal:2',
            'promo_selling_price_snapshot' => 'decimal:2',
        ];
    }

    public function dailySale(): BelongsTo
    {
        return $this->belongsTo(DailySale::class, 'daily_sales_id');
    }

    public function consignmentDetail(): BelongsTo
    {
        return $this->belongsTo(ConsignmentDetail::class);
    }

    public function promoRule(): BelongsTo
    {
        return $this->belongsTo(PromoRule::class);
    }

    public function getTotalQuantityAttribute(): int
    {
        return (int) $this->normal_qty + (int) $this->promo_qty;
    }

    public function getTotalSellingPriceAttribute(): float
    {
        $normal = $this->normal_qty * (float) $this->normal_selling_price_snapshot;
        $promo = $this->promo_qty * (float) $this->promo_selling_price_snapshot;

        return round($normal + $promo, 2);
    }

    public function getTotalMemberPriceAttribute(): float
    {
        $normal = $this->normal_qty * (float) $this->normal_member_price_snapshot;
        $promo = $this->promo_qty * (float) $this->promo_member_price_snapshot;

        return round($normal + $promo, 2);
    }

    public function getTotalOwnerFeeAttribute(): float
    {
        $normal = $this->normal_qty * (float) $this->normal_owner_fee_snapshot;
        $promo = $this->promo_qty * (float) $this->promo_owner_fee_snapshot;

        return round($normal + $promo, 2);
    }
}
