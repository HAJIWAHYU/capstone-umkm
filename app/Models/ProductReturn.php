<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductReturn extends Model
{
    use HasFactory;

    protected $table = 'returns';

    public const STATUS_DIAJUKAN_LAPAK = 'DIAJUKAN_LAPAK';
    public const STATUS_DITERIMA_BASE = 'DITERIMA_BASE';
    public const STATUS_SELESAI = 'SELESAI';
    public const STATUS_DIBATALKAN = 'DIBATALKAN';

    protected $fillable = [
        'return_number',
        'return_date',
        'lapak_id',
        'recorded_by_user_id',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'return_date' => 'date',
        ];
    }

    public function lapak(): BelongsTo
    {
        return $this->belongsTo(Lapak::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function details(): HasMany
    {
        return $this->hasMany(ProductReturnDetail::class, 'return_id');
    }
}
