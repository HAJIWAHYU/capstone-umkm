<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\User;

class ProductPolicy
{
    /**
     * Menentukan apakah user dapat melihat daftar katalog produk master.
     */
    public function viewAny(User $user): bool
    {
        // OWNER, ADMIN_BASE, dan MEMBER dapat melihat (ADMIN_LAPAK tidak memiliki hak akses master data)
        return $user->isOwner() || $user->isAdminBase() || $user->isMember();
    }

    /**
     * Menentukan apakah user dapat melihat detail produk tertentu.
     */
    public function view(User $user, Product $product): bool
    {
        if ($user->isOwner() || $user->isAdminBase()) {
            return true;
        }

        // MEMBER hanya dapat melihat produk miliknya sendiri
        if ($user->isMember()) {
            return $user->member_id !== null && (int) $user->member_id === (int) $product->member_id;
        }

        return false;
    }

    /**
     * Menentukan apakah user dapat mendaftarkan produk baru.
     */
    public function create(User $user): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah user dapat memperbarui data produk.
     */
    public function update(User $user, Product $product): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }

    /**
     * Menentukan apakah user dapat menghapus atau menonaktifkan produk.
     */
    public function delete(User $user, Product $product): bool
    {
        return $user->isOwner() || $user->isAdminBase();
    }
}
