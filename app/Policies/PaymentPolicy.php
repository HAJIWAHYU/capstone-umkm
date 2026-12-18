<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    /**
     * Menentukan apakah pengguna dapat melihat daftar riwayat pembayaran.
     * Owner & Admin Base dapat melihat seluruh data.
     * Member dapat melihat riwayat pembayaran miliknya sendiri.
     * Admin Lapak dilarang mengakses modul pembayaran.
     */
    public function viewAny(User $user): bool
    {
        return $user->isOwner() || $user->isAdminBase() || $user->isMember();
    }

    /**
     * Menentukan apakah pengguna dapat melihat rincian pembayaran tertentu.
     * Menerapkan Anti-IDOR:
     * - Owner dan Admin Base dapat melihat seluruh pembayaran.
     * - Member HANYA dapat melihat bukti pembayaran milik dirinya sendiri.
     * - Admin Lapak dilarang mengakses pembayaran.
     */
    public function view(User $user, Payment $payment): bool
    {
        if ($user->isOwner() || $user->isAdminBase()) {
            return true;
        }

        if ($user->isMember()) {
            return (int) $user->member_id === (int) $payment->member_id;
        }

        return false;
    }

    /**
     * Menentukan apakah pengguna dapat memproses pembayaran bagi hasil baru.
     * Hanya Admin Base yang berwenang mencatat pembayaran.
     */
    public function create(User $user): bool
    {
        return $user->isAdminBase();
    }

    public function viewSettlements(User $user): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah pengguna dapat mencetak bukti pembayaran.
     * Mengikuti aturan hak akses view (Owner, Base, atau Member pemilik).
     */
    public function print(User $user, Payment $payment): bool
    {
        return $this->view($user, $payment);
    }
}
