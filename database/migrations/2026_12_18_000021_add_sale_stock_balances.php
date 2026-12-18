<?php

use App\Services\StockService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('daily_sales_details', function (Blueprint $table) {
            $table->unsignedInteger('stock_after_normal')->nullable();
            $table->unsignedInteger('stock_after_promo')->nullable();
        });

        $stock = app(StockService::class);
        DB::table('consignment_details')->select('id', 'quantity')
            ->whereExists(fn ($q) => $q->from('daily_sales_details')
                ->whereColumn('consignment_detail_id', 'consignment_details.id'))
            ->eachById(function ($lot) use ($stock) {
                $stock->rebuildSaleBalances($lot->id, $lot->quantity);
            });
    }

    public function down(): void
    {
        Schema::table('daily_sales_details', function (Blueprint $table) {
            $table->dropColumn(['stock_after_normal', 'stock_after_promo']);
        });
    }
};
