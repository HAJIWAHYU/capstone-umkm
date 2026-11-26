<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('lapaks', function (Blueprint $table) {
            $table->boolean('allow_direct_consignment')
                ->default(false)
                ->after('use_shipping')
                ->index();
        });

        // Aktifkan otomatis untuk Lapak Megaasri yang sudah ada di database
        DB::table('lapaks')
            ->whereRaw('LOWER(lapak_name) LIKE ? OR LOWER(lapak_name) LIKE ?', ['%megaasri%', '%mega asri%'])
            ->update(['allow_direct_consignment' => true]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('lapaks', function (Blueprint $table) {
            $table->dropColumn('allow_direct_consignment');
        });
    }
};
