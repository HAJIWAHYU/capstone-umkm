<?php

namespace App\Policies;

use App\Models\DailySale;
use App\Models\User;

class DailySalePolicy
{
    /**
     * Menentukan apakah user dapat melihat daftar rekap penjualan harian.
     */
    public function viewAny(User $user): bool
    {
        // OWNER, ADMIN_BASE, ADMIN_LAPAK, dan MEMBER dapat melihat (dengan scoping masing-masing)
        return $user->isOwner() || $user->isAdminBase() || $user->isAdminLapak() || $user->isMember();
    }

    /**
     * Menentukan apakah user dapat melihat detail rekap penjualan harian tertentu.
     */
    public function view(User $user, DailySale $dailySale): bool
    {
        if ($user->isOwner() || $user->isAdminBase()) {
            return true;
        }

        // ADMIN_LAPAK hanya boleh mengakses jika memiliki assignment pada lapak tersebut
        if ($user->isAdminLapak()) {
            return $user->userLapaks()->where('lapak_id', $dailySale->lapak_id)->exists();
        }

        // MEMBER hanya boleh melihat jika terdapat produk titipan miliknya pada transaksi ini
        if ($user->isMember() && $user->member_id) {
            return $dailySale->details()
                ->whereHas('consignmentDetail.product', function ($q) use ($user) {
                    $q->where('member_id', $user->member_id);
                })
                ->exists();
        }

        return false;
    }

    /**
     * Menentukan apakah user dapat membuat/mencatat rekap penjualan harian.
     */
    public function create(User $user): bool
    {
        // OWNER, ADMIN_BASE, dan ADMIN_LAPAK berhak mencatat penjualan (MEMBER dilarang keras)
        return $user->isOwner() || $user->isAdminBase() || $user->isAdminLapak();
    }

    /**
     * Menentukan apakah user dapat mengubah rekap penjualan.
     */
    public function update(User $user, DailySale $dailySale): bool
    {
        return $user->isOwner();
    }

    /**
     * Menentukan apakah user dapat menghapus rekap penjualan.
     */
    public function delete(User $user, DailySale $dailySale): bool
    {
        return $user->isOwner();
    }
}
