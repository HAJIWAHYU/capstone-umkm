<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Lapak extends Model
{
    use HasFactory;

    protected $fillable = [
        'lapak_name',
        'address',
        'use_shipping',
        'allow_direct_consignment',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'use_shipping' => 'boolean',
            'allow_direct_consignment' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function userLapaks(): HasMany
    {
        return $this->hasMany(UserLapak::class);
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'user_lapaks')
            ->withPivot(['id', 'start_date', 'end_date', 'is_active'])
            ->withTimestamps();
    }

    public function consignmentDetails(): HasMany
    {
        return $this->hasMany(ConsignmentDetail::class);
    }

    public function dailySales(): HasMany
    {
        return $this->hasMany(DailySale::class);
    }

    public function productReturns(): HasMany
    {
        return $this->hasMany(ProductReturn::class);
    }
}
