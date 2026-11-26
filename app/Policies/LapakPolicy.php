<?php

namespace App\Policies;

use App\Models\Lapak;
use App\Models\User;

class LapakPolicy
{
    /**
     * Menentukan apakah user dapat melihat daftar seluruh lapak.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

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

    /**
     * Menentukan apakah user dapat menambah lapak baru.
     */
    public function create(User $user): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah user dapat memperbarui data lapak.
     */
    public function update(User $user, Lapak $lapak): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah user dapat menghapus atau menonaktifkan lapak.
     */
    public function delete(User $user, Lapak $lapak): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah user dapat menambah/mengatur akun admin lapak.
     */
    public function manageAdmins(User $user, Lapak $lapak): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }
}
