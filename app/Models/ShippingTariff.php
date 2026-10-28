<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShippingTariff extends Model
{
    use HasFactory;

    protected $fillable = [
        'min_qty',
        'max_qty',
        'shipping_fee',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'min_qty' => 'integer',
            'max_qty' => 'integer',
            'shipping_fee' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function memberDailyEarnings(): HasMany
    {
        return $this->hasMany(MemberDailyEarning::class);
    }
}
