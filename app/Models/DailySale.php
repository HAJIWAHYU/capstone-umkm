<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailySale extends Model
{
    use HasFactory;

    protected $fillable = [
        'sale_date',
        'lapak_id',
        'recorded_by_user_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
        ];
    }

    public function lapak(): BelongsTo
    {
        return $this->belongsTo(Lapak::class);
    }

    public function recordedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(DailySaleDetail::class);
    }

    public function memberDailyEarnings(): HasMany
    {
        return $this->hasMany(MemberDailyEarning::class);
    }
}
