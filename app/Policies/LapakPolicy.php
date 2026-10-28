<?php

namespace App\Policies;

use App\Models\Lapak;
use App\Models\User;

class LapakPolicy
{
    /**
     * Menentukan apakah user dapat melihat dan mengakses operasional lapak tertentu.
     */
    public function view(User $user, Lapak $lapak): bool
    {
        // OWNER dan ADMIN_BASE memiliki hak akses ke seluruh lapak
        if ($user->isOwner() || $user->isAdminBase()) {
            return true;
        }

        // ADMIN_LAPAK hanya boleh mengakses jika memiliki penugasan aktif pada lapak tersebut
        if ($user->isAdminLapak()) {
            return $user->hasActiveLapakAssignment($lapak);
        }

        // MEMBER tidak memiliki hak akses operasional lapak
        return false;
    }
}
