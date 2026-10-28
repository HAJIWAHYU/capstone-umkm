<?php

namespace App\Policies;

use App\Models\Member;
use App\Models\User;

class MemberPolicy
{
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
}
