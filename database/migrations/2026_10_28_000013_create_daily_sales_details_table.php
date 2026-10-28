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
        Schema::create('daily_sales_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('daily_sales_id')->constrained('daily_sales')->onDelete('cascade');
            $table->foreignId('consignment_detail_id')->constrained('consignment_details')->onDelete('restrict');
            $table->foreignId('promo_rule_id')->nullable()->constrained('promo_rules')->onDelete('restrict');
            $table->unsignedInteger('normal_qty')->default(0);
            $table->unsignedInteger('promo_qty')->default(0);
            $table->decimal('normal_member_price_snapshot', 12, 2);
            $table->decimal('normal_owner_fee_snapshot', 12, 2);
            $table->decimal('normal_selling_price_snapshot', 12, 2);
            $table->decimal('promo_member_price_snapshot', 12, 2)->default(0.00);
            $table->decimal('promo_owner_fee_snapshot', 12, 2)->default(0.00);
            $table->decimal('promo_selling_price_snapshot', 12, 2)->default(0.00);
            $table->timestamps();

            // Constraint Penting: 1 consignment_detail hanya boleh direkap 1 kali per daily_sale
            $table->unique(['daily_sales_id', 'consignment_detail_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('daily_sales_details');
    }
};
