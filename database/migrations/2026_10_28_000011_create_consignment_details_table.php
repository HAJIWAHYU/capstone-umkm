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
        Schema::create('consignment_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consignment_id')->constrained('consignments')->onDelete('cascade');
            $table->foreignId('product_id')->constrained('products')->onDelete('restrict');
            $table->foreignId('lapak_id')->constrained('lapaks')->onDelete('restrict');
            $table->unsignedInteger('quantity');
            $table->decimal('member_price_snapshot', 12, 2);
            $table->decimal('owner_fee_snapshot', 12, 2);
            $table->decimal('selling_price_snapshot', 12, 2);
            $table->timestamps();

            $table->index(['consignment_id', 'product_id', 'lapak_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('consignment_details');
    }
};
