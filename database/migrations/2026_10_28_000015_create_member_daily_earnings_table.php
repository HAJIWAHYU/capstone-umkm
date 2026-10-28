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
        Schema::create('member_daily_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->onDelete('restrict');
            $table->foreignId('daily_sales_id')->constrained('daily_sales')->onDelete('restrict');
            $table->foreignId('shipping_tariff_id')->nullable()->constrained('shipping_tariffs')->onDelete('restrict');
            $table->unsignedInteger('total_qty');
            $table->decimal('gross_earning', 14, 2);
            $table->decimal('shipping_fee', 12, 2)->default(0.00);
            $table->decimal('net_earning', 14, 2);
            $table->string('payment_status', 30)->default('BELUM_DIBAYAR')->index();
            $table->timestamp('calculated_at');
            $table->timestamps();

            // Constraint Penting: 1 member hanya punya 1 earning per daily_sales
            $table->unique(['member_id', 'daily_sales_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('member_daily_earnings');
    }
};
