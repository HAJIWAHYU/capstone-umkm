<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ConsignmentDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'consignment_id',
        'product_id',
        'lapak_id',
        'quantity',
        'member_price_snapshot',
        'owner_fee_snapshot',
        'selling_price_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'member_price_snapshot' => 'decimal:2',
            'owner_fee_snapshot' => 'decimal:2',
            'selling_price_snapshot' => 'decimal:2',
        ];
    }

    public function consignment(): BelongsTo
    {
        return $this->belongsTo(Consignment::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function lapak(): BelongsTo
    {
        return $this->belongsTo(Lapak::class);
    }

    public function dailySalesDetails(): HasMany
    {
        return $this->hasMany(DailySaleDetail::class, 'consignment_detail_id');
    }

    public function returnDetails(): HasMany
    {
        return $this->hasMany(ProductReturnDetail::class, 'consignment_detail_id');
    }
}
