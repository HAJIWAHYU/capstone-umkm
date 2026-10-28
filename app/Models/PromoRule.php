<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PromoRule extends Model
{
    use HasFactory;

    protected $fillable = [
        'rule_name',
        'member_reduction',
        'owner_fee_reduction',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'member_reduction' => 'decimal:2',
            'owner_fee_reduction' => 'decimal:2',
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function dailySaleDetails(): HasMany
    {
        return $this->hasMany(DailySaleDetail::class);
    }
}
