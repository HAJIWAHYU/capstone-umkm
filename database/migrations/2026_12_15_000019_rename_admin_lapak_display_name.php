<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')
            ->where('name', 'ADMIN_LAPAK')
            ->where('display_name', 'Admin Lapak / Kasir')
            ->update(['display_name' => 'Karyawan']);
    }

    public function down(): void
    {
        DB::table('roles')
            ->where('name', 'ADMIN_LAPAK')
            ->where('display_name', 'Karyawan')
            ->update(['display_name' => 'Admin Lapak / Kasir']);
    }
};
