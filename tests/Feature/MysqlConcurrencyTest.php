<?php

namespace Tests\Feature;

use App\Models\Consignment;
use App\Models\ConsignmentDetail;
use App\Models\DailySale;
use App\Models\DailySaleDetail;
use App\Models\Lapak;
use App\Models\Member;
use App\Models\MemberDailyEarning;
use App\Models\Payment;
use App\Models\PaymentDetail;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\StockService;
use Database\Seeders\RoleSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MysqlConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (DB::connection()->getDriverName() !== 'mysql') {
            $this->markTestSkipped('Pengujian konkurensi memerlukan lingkungan MySQL InnoDB nyata.');
        }

        // Pastikan hanya berjalan di database testing terisolasi
        $currentDb = DB::connection()->getDatabaseName();
        if ($currentDb !== 'capstone_umkm_testing') {
            $this->markTestSkipped("Pengujian konkurensi hanya diizinkan pada database 'capstone_umkm_testing', bukan '{$currentDb}'.");
        }

        (new RoleSeeder())->run();
    }

    /**
     * Skenario Overselling:
     * - Stok tersedia: 20 pcs.
     * - Dua proses secara bersamaan mencoba mencatat penjualan 15 pcs dari alokasi konsinyasi yang sama.
     * - Ekspektasi: satu transaksi berhasil, transaksi lainnya gagal setelah membaca stok terkini.
     * - Stok akhir harus 5 pcs dan tidak boleh negatif.
     */
    public function test_mysql_concurrency_prevents_overselling(): void
    {
        // 1. Setup data terisolasi
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        DailySaleDetail::truncate();
        DailySale::truncate();
        ConsignmentDetail::truncate();
        Consignment::truncate();
        Product::truncate();
        Lapak::truncate();
        Member::truncate();
        User::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $adminLapakRole = Role::where('name', Role::ADMIN_LAPAK)->firstOrFail();
        $user = User::create([
            'name' => 'Admin Lapak Test',
            'email' => 'lapak.concurrency@test.com',
            'password' => bcrypt('secret'),
            'role_id' => $adminLapakRole->id,
        ]);

        $member = Member::create([
            'member_code' => 'MBR-CONC-01',
            'name' => 'Member Concurrency',
            'phone' => '08123456789',
            'is_active' => true,
        ]);

        $product = Product::create([
            'product_code' => 'PRD-CONC-01',
            'product_name' => 'Keripik Pisang Crispy',
            'member_id' => $member->id,
            'member_price' => 10000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        $lapak = Lapak::create([
            'lapak_name' => 'Lapak Concurrency',
            'has_shipping' => true,
            'is_active' => true,
        ]);

        $consignment = Consignment::create([
            'consignment_number' => 'CSG-CONC-001',
            'consignment_date' => '2026-10-28',
            'member_id' => $member->id,
            'received_by_user_id' => $user->id,
            'status' => 'DITERIMA',
        ]);

        $detail = ConsignmentDetail::create([
            'consignment_id' => $consignment->id,
            'product_id' => $product->id,
            'lapak_id' => $lapak->id,
            'quantity' => 20, // 20 pcs tersedia
            'member_price_snapshot' => 10000,
            'owner_fee_snapshot' => 2000,
            'selling_price_snapshot' => 12000,
        ]);

        $sale1 = DailySale::create([
            'sale_date' => '2026-10-27',
            'lapak_id' => $lapak->id,
            'recorded_by_user_id' => $user->id,
        ]);

        $sale2 = DailySale::create([
            'sale_date' => '2026-10-28',
            'lapak_id' => $lapak->id,
            'recorded_by_user_id' => $user->id,
        ]);

        $stockService = new StockService();
        $this->assertSame(20, $stockService->getAvailableStock($detail));

        // 2. Siapkan file barrier sinkronisasi
        $tmpDir = sys_get_temp_dir();
        $barrierFile = $tmpDir . '/barrier_oversell_' . uniqid() . '.go';
        $ready1 = $tmpDir . "/concurrency_worker_1.ready";
        $ready2 = $tmpDir . "/concurrency_worker_2.ready";

        @unlink($barrierFile);
        @unlink($ready1);
        @unlink($ready2);

        $workerScript = base_path('tests/Feature/ConcurrencyWorkers/oversell_worker.php');

        // Worker 1: DailySale 1, Detail ID, 15 pcs
        $cmd1 = 'php "' . $workerScript . '" 1 ' . $sale1->id . ' ' . $detail->id . ' 15 "' . $barrierFile . '"';
        // Worker 2: DailySale 2, Detail ID, 15 pcs
        $cmd2 = 'php "' . $workerScript . '" 2 ' . $sale2->id . ' ' . $detail->id . ' 15 "' . $barrierFile . '"';

        $desc = [
            0 => ["pipe", "r"],
            1 => ["pipe", "w"],
            2 => ["pipe", "w"]
        ];

        $proc1 = proc_open($cmd1, $desc, $pipes1);
        $proc2 = proc_open($cmd2, $desc, $pipes2);

        $this->assertIsResource($proc1);
        $this->assertIsResource($proc2);

        // Tunggu kedua worker siap
        $timeout = 15.0;
        $start = microtime(true);
        while (!file_exists($ready1) || !file_exists($ready2)) {
            usleep(1000);
            if (microtime(true) - $start > $timeout) {
                $this->fail("Timeout menunggu kesiapan kedua worker proses kompetisi.");
            }
        }

        // Lepaskan sinyal start secara serentak
        file_put_contents($barrierFile, time());

        // Ambil output & exit code
        $out1 = trim((string) stream_get_contents($pipes1[1]));
        fclose($pipes1[0]); fclose($pipes1[1]); fclose($pipes1[2]);
        $exit1 = proc_close($proc1);

        $out2 = trim((string) stream_get_contents($pipes2[1]));
        fclose($pipes2[0]); fclose($pipes2[1]); fclose($pipes2[2]);
        $exit2 = proc_close($proc2);

        @unlink($barrierFile);
        @unlink($ready1);
        @unlink($ready2);

        $json1 = json_decode($out1, true);
        $json2 = json_decode($out2, true);

        // Verifikasi hasil: Tepat 1 proses berhasil (exit 0) dan 1 proses gagal (exit 2)
        $statuses = [$json1['status'] ?? 'UNKNOWN', $json2['status'] ?? 'UNKNOWN'];
        $exitCodes = [$exit1, $exit2];

        $this->assertContains('SUCCESS', $statuses, "Harus ada tepat satu proses yang berhasil.");
        $this->assertContains('INSUFFICIENT_STOCK', $statuses, "Proses kedua harus gagal karena stok tidak mencukupi.");
        $this->assertContains(0, $exitCodes);
        $this->assertContains(2, $exitCodes);

        // Verifikasi kondisi akhir database di MySQL
        $finalStock = $stockService->getAvailableStock($detail->fresh());
        $this->assertSame(5, $finalStock, "Stok akhir harus tepat 5 pcs (20 - 15 = 5).");
        $this->assertGreaterThanOrEqual(0, $finalStock, "Stok tidak boleh negatif.");
        $this->assertSame(1, DailySaleDetail::where('consignment_detail_id', $detail->id)->count(), "Hanya boleh ada 1 transaksi penjualan tercatat.");
    }

    /**
     * Skenario Double Payment:
     * - Satu earning berstatus BELUM_DIBAYAR.
     * - Dua proses secara bersamaan mencoba membayar earning yang sama.
     * - Ekspektasi: hanya satu pembayaran berhasil.
     * - Tidak boleh ada pembayaran ganda atau perubahan status yang tidak konsisten.
     */
    public function test_mysql_concurrency_prevents_double_payment(): void
    {
        // 1. Setup data terisolasi
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        PaymentDetail::truncate();
        Payment::truncate();
        MemberDailyEarning::truncate();
        DailySaleDetail::truncate();
        DailySale::truncate();
        ConsignmentDetail::truncate();
        Consignment::truncate();
        Product::truncate();
        Lapak::truncate();
        Member::truncate();
        User::truncate();
        DB::statement('SET FOREIGN_KEY_CHECKS=1');

        $adminBaseRole = Role::where('name', Role::ADMIN_BASE)->firstOrFail();
        $user = User::create([
            'name' => 'Admin Base Concurrency',
            'email' => 'base.concurrency@test.com',
            'password' => bcrypt('secret'),
            'role_id' => $adminBaseRole->id,
        ]);

        $member = Member::create([
            'member_code' => 'MBR-PAY-01',
            'name' => 'Member Pay Concurrency',
            'phone' => '08123456780',
            'is_active' => true,
        ]);

        $lapak = Lapak::create([
            'lapak_name' => 'Lapak Pay',
            'has_shipping' => true,
            'is_active' => true,
        ]);

        $sale = DailySale::create([
            'sale_date' => '2026-10-28',
            'lapak_id' => $lapak->id,
            'recorded_by_user_id' => $user->id,
        ]);

        $earning = MemberDailyEarning::create([
            'member_id' => $member->id,
            'daily_sales_id' => $sale->id,
            'total_qty' => 20,
            'gross_earning' => 200000.00,
            'shipping_fee' => 15000.00,
            'net_earning' => 185000.00,
            'calculated_at' => now(),
            'payment_status' => MemberDailyEarning::STATUS_BELUM_DIBAYAR,
        ]);

        $this->assertSame(MemberDailyEarning::STATUS_BELUM_DIBAYAR, $earning->payment_status);

        // 2. Siapkan file barrier
        $tmpDir = sys_get_temp_dir();
        $barrierFile = $tmpDir . '/barrier_pay_' . uniqid() . '.go';
        $ready1 = $tmpDir . "/concurrency_pay_worker_1.ready";
        $ready2 = $tmpDir . "/concurrency_pay_worker_2.ready";

        @unlink($barrierFile);
        @unlink($ready1);
        @unlink($ready2);

        $workerScript = base_path('tests/Feature/ConcurrencyWorkers/double_payment_worker.php');

        $cmd1 = 'php "' . $workerScript . '" 1 ' . $user->id . ' ' . $member->id . ' ' . $earning->id . ' "' . $barrierFile . '"';
        $cmd2 = 'php "' . $workerScript . '" 2 ' . $user->id . ' ' . $member->id . ' ' . $earning->id . ' "' . $barrierFile . '"';

        $desc = [
            0 => ["pipe", "r"],
            1 => ["pipe", "w"],
            2 => ["pipe", "w"]
        ];

        $proc1 = proc_open($cmd1, $desc, $pipes1);
        $proc2 = proc_open($cmd2, $desc, $pipes2);

        $this->assertIsResource($proc1);
        $this->assertIsResource($proc2);

        // Tunggu kedua worker siap
        $timeout = 15.0;
        $start = microtime(true);
        while (!file_exists($ready1) || !file_exists($ready2)) {
            usleep(1000);
            if (microtime(true) - $start > $timeout) {
                $this->fail("Timeout menunggu kesiapan kedua worker pembayaran.");
            }
        }

        // Lepaskan sinyal start
        file_put_contents($barrierFile, time());

        // Ambil output & exit code
        $out1 = trim((string) stream_get_contents($pipes1[1]));
        fclose($pipes1[0]); fclose($pipes1[1]); fclose($pipes1[2]);
        $exit1 = proc_close($proc1);

        $out2 = trim((string) stream_get_contents($pipes2[1]));
        fclose($pipes2[0]); fclose($pipes2[1]); fclose($pipes2[2]);
        $exit2 = proc_close($proc2);

        @unlink($barrierFile);
        @unlink($ready1);
        @unlink($ready2);

        $json1 = json_decode($out1, true);
        $json2 = json_decode($out2, true);

        // Verifikasi: Tepat 1 berhasil dan 1 gagal karena sudah dibayar
        $statuses = [$json1['status'] ?? 'UNKNOWN', $json2['status'] ?? 'UNKNOWN'];
        $exitCodes = [$exit1, $exit2];

        $this->assertContains('SUCCESS', $statuses, "Harus ada tepat satu pembayaran yang berhasil.");
        $this->assertContains('ALREADY_PAID', $statuses, "Pembayaran kedua harus ditolak karena earning sudah dibayar.");
        $this->assertContains(0, $exitCodes);
        $this->assertContains(2, $exitCodes);

        // Verifikasi database MySQL
        $this->assertSame(1, Payment::count(), "Tepat 1 record payment yang boleh dibuat.");
        $this->assertSame(1, PaymentDetail::where('member_daily_earning_id', $earning->id)->count(), "Tepat 1 payment detail untuk earning terkait.");
        $this->assertSame(MemberDailyEarning::STATUS_SUDAH_DIBAYAR, $earning->fresh()->payment_status, "Status earning harus menjadi SUDAH_DIBAYAR.");
        $this->assertEquals(185000.00, (float) Payment::first()->total_amount, "Total amount payment harus sama dengan net earning.");
    }

    protected function tearDown(): void
    {
        if (DB::connection()->getDriverName() === 'mysql' && DB::connection()->getDatabaseName() === 'capstone_umkm_testing') {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
            PaymentDetail::truncate();
            Payment::truncate();
            MemberDailyEarning::truncate();
            DailySaleDetail::truncate();
            DailySale::truncate();
            ConsignmentDetail::truncate();
            Consignment::truncate();
            Product::truncate();
            Lapak::truncate();
            Member::truncate();
            User::truncate();
            DB::statement('SET FOREIGN_KEY_CHECKS=1');
        }

        parent::tearDown();
    }
}
