<?php

namespace App\Policies;

use App\Models\Consignment;
use App\Models\User;

class ConsignmentPolicy
{
    /**
     * Menentukan apakah user dapat melihat daftar penerimaan konsinyasi.
     */
    public function viewAny(User $user): bool
    {
        // OWNER, ADMIN_BASE, dan MEMBER dapat melihat (MEMBER diskop ke miliknya sendiri)
        return $user->isOwner() || $user->isAdminBase() || $user->isMember();
    }

    /**
     * Menentukan apakah user dapat melihat detail penerimaan konsinyasi tertentu.
     */
    public function view(User $user, Consignment $consignment): bool
    {
        if ($user->isOwner() || $user->isAdminBase()) {
            return true;
        }

        if ($user->isMember()) {
            return $user->member_id !== null && (int) $user->member_id === (int) $consignment->member_id;
        }

        return false;
    }

    /**
     * Menentukan apakah user dapat mencatat penerimaan konsinyasi baru.
     */
    public function create(User $user): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah user dapat memperbarui penerimaan konsinyasi.
     */
    public function update(User $user, Consignment $consignment): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah user dapat menghapus batch penerimaan konsinyasi.
     */
    public function delete(User $user, Consignment $consignment): bool
    {
        return $user->isOwner();
    }
}
