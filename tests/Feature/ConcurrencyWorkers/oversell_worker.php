<?php

require __DIR__ . '/../../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Exceptions\InsufficientStockException;
use App\Models\ConsignmentDetail;
use App\Models\DailySaleDetail;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;

config([
    'database.default' => 'mysql',
    'database.connections.mysql.database' => 'capstone_umkm_testing',
]);
DB::purge('mysql');

$workerId = $argv[1] ?? '1';
$dailySaleId = (int) ($argv[2] ?? 1);
$detailId = (int) ($argv[3] ?? 1);
$qty = (int) ($argv[4] ?? 15);
$barrierFile = $argv[5] ?? sys_get_temp_dir() . '/concurrency_barrier.go';
$readyFile = dirname($barrierFile) . "/concurrency_worker_{$workerId}.ready";

// Signal ready
file_put_contents($readyFile, time());

// Wait for barrier
$timeout = 15.0;
$start = microtime(true);
while (!file_exists($barrierFile)) {
    usleep(1000);
    if (microtime(true) - $start > $timeout) {
        echo json_encode(['worker' => $workerId, 'status' => 'TIMEOUT_BARRIER']) . PHP_EOL;
        exit(1);
    }
}

$stockService = new StockService();

try {
    DB::transaction(function () use ($dailySaleId, $detailId, $qty, $stockService, $workerId) {
        $detail = ConsignmentDetail::where('id', $detailId)->lockForUpdate()->firstOrFail();

        $stockService->assertStockAvailable($detail, $qty);

        DailySaleDetail::create([
            'daily_sales_id' => $dailySaleId,
            'consignment_detail_id' => $detail->id,
            'normal_qty' => $qty,
            'promo_qty' => 0,
            'normal_member_price_snapshot' => $detail->member_price_snapshot,
            'normal_owner_fee_snapshot' => $detail->owner_fee_snapshot,
            'normal_selling_price_snapshot' => $detail->selling_price_snapshot,
            'promo_rule_id' => null,
            'promo_member_price_snapshot' => 0,
            'promo_owner_fee_snapshot' => 0,
            'promo_selling_price_snapshot' => 0,
            'subtotal_member_price' => $detail->member_price_snapshot * $qty,
            'subtotal_owner_fee' => $detail->owner_fee_snapshot * $qty,
            'subtotal_selling_price' => $detail->selling_price_snapshot * $qty,
        ]);
    });

    echo json_encode(['worker' => $workerId, 'status' => 'SUCCESS', 'sold' => $qty]) . PHP_EOL;
    exit(0);
} catch (InsufficientStockException $e) {
    echo json_encode(['worker' => $workerId, 'status' => 'INSUFFICIENT_STOCK', 'message' => $e->getMessage()]) . PHP_EOL;
    exit(2);
} catch (Throwable $e) {
    echo json_encode(['worker' => $workerId, 'status' => 'ERROR', 'class' => get_class($e), 'message' => $e->getMessage()]) . PHP_EOL;
    exit(3);
}
