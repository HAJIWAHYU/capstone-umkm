<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('daily_sales', function (Blueprint $table) {
            $table->id();
            $table->date('sale_date')->index();
            $table->foreignId('lapak_id')->constrained('lapaks')->onDelete('restrict');
            $table->foreignId('recorded_by_user_id')->constrained('users')->onDelete('restrict');
            $table->text('notes')->nullable();
            $table->timestamps();

            // Aturan Bisnis: Satu lapak hanya memiliki satu rekap penjualan untuk satu tanggal
            $table->unique(['sale_date', 'lapak_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_sales');
    }
};
