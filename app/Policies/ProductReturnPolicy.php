<?php

namespace App\Policies;

use App\Models\ProductReturn;
use App\Models\Role;
use App\Models\User;

class ProductReturnPolicy
{
    /**
     * Menentukan apakah pengguna dapat melihat daftar retur barang.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner() || $user->isAdminBase() || $user->isAdminLapak() || $user->isMember();
    }

    /**
     * Menentukan apakah pengguna dapat melihat detail suatu retur barang tertentu.
     * Menerapkan Anti-IDOR:
     * - Member HANYA dapat melihat retur yang memuat produk miliknya sendiri.
     * - Admin Lapak HANYA dapat melihat retur dari lapak yang aktif ditugaskan kepadanya.
     * - Owner dan Admin Base dapat melihat seluruh data.
     */
    public function view(User $user, ProductReturn $return): bool
    {
        if ($user->isOwner() || $user->isAdminBase()) {
            return true;
        }

        if ($user->isMember()) {
            return $return->details()
                ->whereHas('consignmentDetail.product', function ($q) use ($user) {
                    $q->where('member_id', $user->member_id);
                })
                ->exists();
        }

        if ($user->isAdminLapak()) {
            return $user->hasActiveLapakAssignment($return->lapak_id, $return->return_date);
        }

        return false;
    }

    /**
     * Menentukan apakah pengguna dapat membuat/mengajukan retur barang.
     * Member dilarang keras mengajukan retur operasional.
     */
    public function create(User $user): bool
    {
        return $user->isAdminLapak() || $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah pengguna dapat menerima barang retur di Gudang Base.
     * Hanya Owner dan Admin Base yang berwenang. Status awal harus DIAJUKAN_LAPAK.
     */
    public function receive(User $user, ProductReturn $return): bool
    {
        if (! in_array($user->role?->name, [Role::OWNER, Role::ADMIN_BASE], true)) {
            return false;
        }

        return $return->status === ProductReturn::STATUS_DIAJUKAN_LAPAK;
    }

    /**
     * Menentukan apakah pengguna dapat membatalkan pengajuan retur.
     * Hanya retur yang masih berstatus DIAJUKAN_LAPAK yang dapat dibatalkan.
     * Retur yang sudah DITERIMA_BASE atau SELESAI dilarang dibatalkan.
     */
    public function cancel(User $user, ProductReturn $return): bool
    {
        if ($return->status !== ProductReturn::STATUS_DIAJUKAN_LAPAK) {
            return false;
        }

        if ($user->isOwner() || $user->isAdminBase()) {
            return true;
        }

        if ($user->isAdminLapak()) {
            return $user->hasActiveLapakAssignment($return->lapak_id, $return->return_date);
        }

        return false;
    }

    /**
     * Menentukan apakah pengguna dapat menyelesaikan retur barang.
     * Hanya Owner dan Admin Base yang berwenang. Status awal harus DITERIMA_BASE.
     */
    public function complete(User $user, ProductReturn $return): bool
    {
        if (! in_array($user->role?->name, [Role::OWNER, Role::ADMIN_BASE], true)) {
            return false;
        }

        return $return->status === ProductReturn::STATUS_DITERIMA_BASE;
    }
}
