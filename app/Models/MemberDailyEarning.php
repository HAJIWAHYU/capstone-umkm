<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class MemberDailyEarning extends Model
{
    use HasFactory;

    protected $table = 'member_daily_earnings';

    public const STATUS_BELUM_DIBAYAR = 'BELUM_DIBAYAR';
    public const STATUS_SUDAH_DIBAYAR = 'SUDAH_DIBAYAR';

    protected $fillable = [
        'member_id',
        'daily_sales_id',
        'shipping_tariff_id',
        'total_qty',
        'gross_earning',
        'shipping_fee',
        'net_earning',
        'payment_status',
        'calculated_at',
    ];

    protected function casts(): array
    {
        return [
            'total_qty' => 'integer',
            'gross_earning' => 'decimal:2',
            'shipping_fee' => 'decimal:2',
            'net_earning' => 'decimal:2',
            'calculated_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function dailySale(): BelongsTo
    {
        return $this->belongsTo(DailySale::class, 'daily_sales_id');
    }

    public function shippingTariff(): BelongsTo
    {
        return $this->belongsTo(ShippingTariff::class);
    }

    public function paymentDetail(): HasOne
    {
        return $this->hasOne(PaymentDetail::class, 'member_daily_earning_id');
    }
}
