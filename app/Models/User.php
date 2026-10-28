<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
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
}
