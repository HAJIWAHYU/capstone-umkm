<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'display_name',
        'description',
    ];

    public const OWNER = 'OWNER';
    public const ADMIN_BASE = 'ADMIN_BASE';
    public const ADMIN_LAPAK = 'ADMIN_LAPAK';
    public const MEMBER = 'MEMBER';

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
