<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => Role::OWNER,
                'display_name' => 'Owner / Pemilik Usaha',
                'description' => 'Memiliki hak akses penuh laporan, monitoring, dan analisis operasional.',
            ],
            [
                'name' => Role::ADMIN_BASE,
                'display_name' => 'Admin Base / Pusat',
                'description' => 'Mengelola konsinyasi, master data, penerimaan retur, dan pembayaran member.',
            ],
            [
                'name' => Role::ADMIN_LAPAK,
                'display_name' => 'Admin Lapak / Kasir',
                'description' => 'Mencatat penjualan harian lapak dan pengajuan retur barang.',
            ],
            [
                'name' => Role::MEMBER,
                'display_name' => 'Member Titip Jual',
                'description' => 'Melihat transparansi penjualan produk, ongkir, pendapatan, dan status transfer.',
            ],
        ];

        foreach ($roles as $roleData) {
            Role::updateOrCreate(
                ['name' => $roleData['name']],
                [
                    'display_name' => $roleData['display_name'],
                    'description' => $roleData['description'],
                ]
            );
        }
    }
}
