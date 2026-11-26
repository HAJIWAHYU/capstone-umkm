<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'role_id',
        'member_id',
        'name',
        'email',
        'password',
        'is_active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function userLapaks(): HasMany
    {
        return $this->hasMany(UserLapak::class);
    }

    public function lapaks(): BelongsToMany
    {
        return $this->belongsToMany(Lapak::class, 'user_lapaks')
            ->withPivot(['id', 'start_date', 'end_date', 'is_active'])
            ->withTimestamps();
    }

    public function isOwner(): bool
    {
        return $this->role?->name === Role::OWNER;
    }

    public function isAdminBase(): bool
    {
        return $this->role?->name === Role::ADMIN_BASE;
    }

    public function isAdminLapak(): bool
    {
        return $this->role?->name === Role::ADMIN_LAPAK;
    }

    public function isMember(): bool
    {
        return $this->role?->name === Role::MEMBER;
    }

    public function hasRole(string|array $roles): bool
    {
        if (is_string($roles)) {
            return $this->role?->name === $roles;
        }

        return in_array($this->role?->name, $roles, true);
    }

    /**
     * Memeriksa apakah user (khususnya ADMIN_LAPAK) memiliki penugasan lapak yang aktif pada tanggal tertentu.
     */
    public function hasActiveLapakAssignment(int|Lapak $lapak, CarbonInterface|string|null $date = null): bool
    {
        if (! $this->isAdminLapak()) {
            return false;
        }

        $lapakId = $lapak instanceof Lapak ? $lapak->id : $lapak;
        $checkDate = $date !== null
            ? (is_string($date) ? Carbon::parse($date)->toDateString() : $date->toDateString())
            : Carbon::today()->toDateString();

        return $this->userLapaks()
            ->where('lapak_id', $lapakId)
            ->where('is_active', true)
            ->whereDate('start_date', '<=', $checkDate)
            ->where(function ($query) use ($checkDate) {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $checkDate);
            })
            ->exists();
    }

    /**
     * Mengambil daftar penugasan lapak aktif untuk user ini pada tanggal tertentu.
     */
    public function getActiveAssignedLapaks(CarbonInterface|string|null $date = null)
    {
        $checkDate = $date !== null
            ? (is_string($date) ? Carbon::parse($date)->toDateString() : $date->toDateString())
            : Carbon::today()->toDateString();

        return $this->lapaks()
            ->where('user_lapaks.is_active', true)
            ->whereDate('user_lapaks.start_date', '<=', $checkDate)
            ->where(function ($query) use ($checkDate) {
                $query->whereNull('user_lapaks.end_date')
                    ->orWhereDate('user_lapaks.end_date', '>=', $checkDate);
            });
    }

    /**
     * Mengambil daftar lapak aktif yang ditugaskan kepada Admin Lapak ini
     * dan diizinkan mencatat barang masuk (konsinyasi) secara langsung.
     */
    public function getDirectConsignmentLapaks(CarbonInterface|string|null $date = null)
    {
        return $this->getActiveAssignedLapaks($date)
            ->where('lapaks.is_active', true)
            ->where('lapaks.allow_direct_consignment', true);
    }

    /**
     * Memeriksa apakah Admin Lapak ini memiliki penugasan aktif pada minimal 1 lapak
     * yang menerima barang masuk secara langsung (mis. Lapak Megaasri).
     */
    public function canRecordDirectConsignment(CarbonInterface|string|null $date = null): bool
    {
        if (! $this->isAdminLapak()) {
            return false;
        }

        return $this->getDirectConsignmentLapaks($date)->exists();
    }
}
