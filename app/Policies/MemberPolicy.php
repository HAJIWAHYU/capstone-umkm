<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
    /**
     * Menentukan apakah user dapat melihat daftar seluruh member.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah user dapat melihat data/transparansi member tertentu.
     */
    public function view(User $user, Member $member): bool
    {
        // OWNER dan ADMIN_BASE dapat melihat data seluruh member
        if ($user->isOwner() || $user->isAdminBase()) {
            return true;
        }

        // MEMBER hanya boleh melihat data miliknya sendiri (anti-IDOR)
        if ($user->isMember()) {
            return $user->member_id !== null && (int) $user->member_id === (int) $member->id;
        }

        // ADMIN_LAPAK tidak memiliki hak akses data personal member
        return false;
    }

    /**
     * Menentukan apakah user dapat membuat data member baru.
     */
    public function create(User $user): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah user dapat memperbarui data member.
     */
    public function update(User $user, Member $member): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah user dapat menghapus atau menonaktifkan data member.
     */
    public function delete(User $user, Member $member): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }
}
