<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailySale extends Model
{
    use HasFactory;

    public const MAX_SUBMISSIONS_PER_DAY = 3;

    protected $fillable = [
        'sale_date',
        'lapak_id',
        'recorded_by_user_id',
        'notes',
        'submission_count',
    ];

    protected function casts(): array
    {
        return [
            'sale_date' => 'date',
            'submission_count' => 'integer',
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
        return $this->hasMany(DailySaleDetail::class, 'daily_sales_id');
    }

    public function memberDailyEarnings(): HasMany
    {
        return $this->hasMany(MemberDailyEarning::class, 'daily_sales_id');
    }

    public function getTotalQuantityAttribute(): int
    {
        return (int) $this->details->sum('total_quantity');
    }

    public function getTotalSellingAmountAttribute(): float
    {
        return (float) $this->details->sum('total_selling_price');
    }

    public function getTotalMemberAmountAttribute(): float
    {
        return (float) $this->details->sum('total_member_price');
    }

    public function getTotalOwnerFeeAmountAttribute(): float
    {
        return (float) $this->details->sum('total_owner_fee');
    }
}
