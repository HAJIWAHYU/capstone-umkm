<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_id',
        'product_code',
        'product_name',
        'member_price',
        'default_owner_fee',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'member_price' => 'decimal:2',
            'default_owner_fee' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function consignmentDetails(): HasMany
    {
        return $this->hasMany(ConsignmentDetail::class);
    }

    /**
     * Normal selling price calculation (BR-03)
     */
    public function getNormalSellingPriceAttribute(): float
    {
        return (float) $this->member_price + (float) $this->default_owner_fee;
    }
}
