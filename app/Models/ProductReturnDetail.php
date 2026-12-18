<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductReturnDetail extends Model
{
    use HasFactory;

    protected $table = 'return_details';

    protected $fillable = [
        'return_id',
        'consignment_detail_id',
        'quantity',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
        ];
    }

    public function scopeForMember(Builder $query, int $memberId): Builder
    {
        return $query->whereHas('consignmentDetail.product', fn (Builder $product) => $product->where('member_id', $memberId));
    }

    public function productReturn(): BelongsTo
    {
        return $this->belongsTo(ProductReturn::class, 'return_id');
    }

    public function consignmentDetail(): BelongsTo
    {
        return $this->belongsTo(ConsignmentDetail::class, 'consignment_detail_id');
    }
}
