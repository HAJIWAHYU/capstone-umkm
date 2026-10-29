<?php

namespace App\Policies;

use App\Models\MemberDailyEarning;
use App\Models\User;

class MemberDailyEarningPolicy
{
    /**
     * Menentukan apakah pengguna dapat melihat daftar pendapatan harian member.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner() || $user->isAdminBase() || $user->isAdminLapak() || $user->isMember();
    }

    /**
     * Menentukan apakah pengguna dapat melihat rincian suatu pendapatan harian member tertentu.
     * Menerapkan Anti-IDOR:
     * - Member HANYA dapat melihat pendapatannya sendiri.
     * - Admin Lapak HANYA dapat melihat pendapatan pada lapak yang aktif ditugaskan kepadanya untuk tanggal transaksi.
     * - Owner dan Admin Base dapat melihat seluruh data.
     */
    public function view(User $user, MemberDailyEarning $earning): bool
    {
        if ($user->isOwner() || $user->isAdminBase()) {
            return true;
        }

        if ($user->isMember()) {
            return (int) $user->member_id === (int) $earning->member_id;
        }

        if ($user->isAdminLapak()) {
            $earning->loadMissing('dailySale');
            if (! $earning->dailySale) {
                return false;
            }

            return $user->hasActiveLapakAssignment(
                $earning->dailySale->lapak_id,
                $earning->dailySale->sale_date
            );
        }

        return false;
    }

    /**
     * Menentukan apakah pengguna dapat memicu proses generate pendapatan harian.
     */
    public function create(User $user): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah pengguna dapat memicu proses generate / hitung ulang.
     */
    public function generate(User $user): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah pengguna dapat memperbarui / menghitung ulang data pendapatan.
     * Earning yang sudah berstatus SUDAH_DIBAYAR TIDAK BOLEH diubah oleh siapapun.
     */
    public function update(User $user, MemberDailyEarning $earning): bool
    {
        if ($earning->payment_status === MemberDailyEarning::STATUS_SUDAH_DIBAYAR) {
            return false;
        }

        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah pengguna dapat menghapus data pendapatan.
     * Earning yang sudah dibayar tidak boleh dihapus.
     */
    public function delete(User $user, MemberDailyEarning $earning): bool
    {
        if ($earning->payment_status === MemberDailyEarning::STATUS_SUDAH_DIBAYAR) {
            return false;
        }

        return $user->isOwner();
    }
}
