<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Member extends Model
{
    use HasFactory;

    protected $fillable = [
        'member_code',
        'name',
        'phone',
        'address',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * Menghasilkan kode mitra unik berikutnya secara otomatis (mis. MBR-001).
     */
    public static function generateNextCode(): string
    {
        $nextNumber = ((int) static::max('id')) + 1;

        do {
            $code = 'MBR-' . str_pad((string) $nextNumber, 3, '0', STR_PAD_LEFT);
            $nextNumber++;
        } while (static::where('member_code', $code)->exists());

        return $code;
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function consignments(): HasMany
    {
        return $this->hasMany(Consignment::class);
    }

    public function memberDailyEarnings(): HasMany
    {
        return $this->hasMany(MemberDailyEarning::class);
    }

    public function dailyEarnings(): HasMany
    {
        return $this->memberDailyEarnings();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
