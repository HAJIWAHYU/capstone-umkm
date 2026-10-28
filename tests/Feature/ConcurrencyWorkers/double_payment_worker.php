<?php

require __DIR__ . '/../../../vendor/autoload.php';
$app = require_once __DIR__ . '/../../../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Exceptions\InvalidPaymentException;
use App\Services\PaymentService;
use Illuminate\Support\Facades\DB;

config([
    'database.default' => 'mysql',
    'database.connections.mysql.database' => 'capstone_umkm_testing',
]);
DB::purge('mysql');

$workerId = $argv[1] ?? '1';
$userId = (int) ($argv[2] ?? 1);
$memberId = (int) ($argv[3] ?? 1);
$earningId = (int) ($argv[4] ?? 1);
$barrierFile = $argv[5] ?? sys_get_temp_dir() . '/concurrency_pay_barrier.go';
$readyFile = dirname($barrierFile) . "/concurrency_pay_worker_{$workerId}.ready";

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

$paymentService = new PaymentService();

try {
    $payment = $paymentService->processPayment(
        $userId,
        $memberId,
        [$earningId],
        '2026-10-28',
        'TRANSFER',
        "Concurrent payment worker {$workerId}"
    );

    echo json_encode([
        'worker' => $workerId,
        'status' => 'SUCCESS',
        'payment_id' => $payment->id,
        'payment_number' => $payment->payment_number,
        'amount' => (float) $payment->total_amount,
    ]) . PHP_EOL;
    exit(0);
} catch (InvalidPaymentException $e) {
    echo json_encode([
        'worker' => $workerId,
        'status' => 'ALREADY_PAID',
        'message' => $e->getMessage(),
    ]) . PHP_EOL;
    exit(2);
} catch (Throwable $e) {
    echo json_encode([
        'worker' => $workerId,
        'status' => 'ERROR',
        'class' => get_class($e),
        'message' => $e->getMessage(),
    ]) . PHP_EOL;
    exit(3);
}
