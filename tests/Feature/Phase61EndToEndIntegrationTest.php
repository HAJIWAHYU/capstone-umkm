<?php

namespace Tests\Feature;

use App\Exceptions\IllegalReturnStatusException;
use App\Exceptions\ImmutableEarningException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidPaymentException;
use App\Models\Consignment;
use App\Models\ConsignmentDetail;
use App\Models\DailySale;
use App\Models\DailySaleDetail;
use App\Models\Lapak;
use App\Models\Member;
use App\Models\MemberDailyEarning;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\PromoRule;
use App\Models\Role;
use App\Models\ShippingTariff;
use App\Models\User;
use App\Models\UserLapak;
use App\Services\ConsignmentService;
use App\Services\DailySaleService;
use App\Services\MemberDailyEarningService;
use App\Services\PaymentService;
use App\Services\ReturnService;
use App\Services\StockService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase61EndToEndIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected Role $ownerRole;
    protected Role $adminBaseRole;
    protected Role $adminLapakRole;
    protected Role $memberRole;

    protected User $ownerUser;
    protected User $adminBaseUser;
    protected User $adminLapakUserA;
    protected User $adminLapakUserB;
    protected User $memberUserA;
    protected User $memberUserB;

    protected Member $memberA;
    protected Member $memberB;
    protected Lapak $lapakA;
    protected Lapak $lapakB;
    protected Product $productA1;
    protected Product $productB1;
    protected PromoRule $promoRule;

    protected ConsignmentService $consignmentService;
    protected DailySaleService $dailySaleService;
    protected MemberDailyEarningService $earningService;
    protected ReturnService $returnService;
    protected PaymentService $paymentService;
    protected StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();

        (new RoleSeeder())->run();

        $this->ownerRole = Role::where('name', Role::OWNER)->firstOrFail();
        $this->adminBaseRole = Role::where('name', Role::ADMIN_BASE)->firstOrFail();
        $this->adminLapakRole = Role::where('name', Role::ADMIN_LAPAK)->firstOrFail();
        $this->memberRole = Role::where('name', Role::MEMBER)->firstOrFail();

        // 1. Lapak Setup: Lapak A with shipping, Lapak B without shipping
        $this->lapakA = Lapak::create([
            'lapak_name' => 'Lapak Sudirman Central',
            'address' => 'Jl. Sudirman Kav 1',
            'use_shipping' => true,
            'is_active' => true,
        ]);

        $this->lapakB = Lapak::create([
            'lapak_name' => 'Lapak Thamrin Express',
            'address' => 'Jl. Thamrin No 5',
            'use_shipping' => false,
            'is_active' => true,
        ]);

        // 2. Shipping Tariffs Setup
        ShippingTariff::create(['min_qty' => 1, 'max_qty' => 10, 'shipping_fee' => 5000.00, 'is_active' => true]);
        ShippingTariff::create(['min_qty' => 11, 'max_qty' => 20, 'shipping_fee' => 10000.00, 'is_active' => true]);
        ShippingTariff::create(['min_qty' => 21, 'max_qty' => 50, 'shipping_fee' => 15000.00, 'is_active' => true]);
        ShippingTariff::create(['min_qty' => 51, 'max_qty' => 80, 'shipping_fee' => 20000.00, 'is_active' => true]);
        ShippingTariff::create(['min_qty' => 81, 'max_qty' => 110, 'shipping_fee' => 30000.00, 'is_active' => true]);

        // 3. Members & Users
        $this->memberA = Member::create([
            'member_code' => 'MBR-SITI-01',
            'name' => 'Dapur Ibu Siti',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        $this->memberB = Member::create([
            'member_code' => 'MBR-BUDI-02',
            'name' => 'Camilan Mas Budi',
            'phone' => '081234567891',
            'is_active' => true,
        ]);

        $this->ownerUser = User::create([
            'name' => 'Pak Owner',
            'email' => 'owner@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->ownerRole->id,
            'is_active' => true,
        ]);

        $this->adminBaseUser = User::create([
            'name' => 'Staf Gudang Base',
            'email' => 'base@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->adminBaseRole->id,
            'is_active' => true,
        ]);

        $this->adminLapakUserA = User::create([
            'name' => 'Kasir Sudirman',
            'email' => 'kasir.sudirman@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->adminLapakRole->id,
            'is_active' => true,
        ]);

        $this->adminLapakUserB = User::create([
            'name' => 'Kasir Thamrin',
            'email' => 'kasir.thamrin@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->adminLapakRole->id,
            'is_active' => true,
        ]);

        $this->memberUserA = User::create([
            'name' => 'Ibu Siti Akun',
            'email' => 'siti@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->memberRole->id,
            'member_id' => $this->memberA->id,
            'is_active' => true,
        ]);

        $this->memberUserB = User::create([
            'name' => 'Mas Budi Akun',
            'email' => 'budi@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->memberRole->id,
            'member_id' => $this->memberB->id,
            'is_active' => true,
        ]);

        // Lapak Assignments
        UserLapak::create([
            'user_id' => $this->adminLapakUserA->id,
            'lapak_id' => $this->lapakA->id,
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => null,
            'is_active' => true,
        ]);

        UserLapak::create([
            'user_id' => $this->adminLapakUserB->id,
            'lapak_id' => $this->lapakB->id,
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => null,
            'is_active' => true,
        ]);

        // 4. Products
        $this->productA1 = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-KST-01',
            'product_name' => 'Kue Kastengel Spesial',
            'member_price' => 20000.00,
            'default_owner_fee' => 5000.00,
            'is_active' => true,
        ]);

        $this->productB1 = Product::create([
            'member_id' => $this->memberB->id,
            'product_code' => 'PRD-NSR-02',
            'product_name' => 'Nastar Nanas Keju',
            'member_price' => 25000.00,
            'default_owner_fee' => 5000.00,
            'is_active' => true,
        ]);

        // 5. Active Promo Rule
        $this->promoRule = PromoRule::create([
            'rule_name' => 'Promo Gajian Heboh',
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'member_reduction' => 2000.00,
            'owner_fee_reduction' => 500.00,
            'is_active' => true,
        ]);

        $this->consignmentService = app(ConsignmentService::class);
        $this->dailySaleService = app(DailySaleService::class);
        $this->earningService = app(MemberDailyEarningService::class);
        $this->returnService = app(ReturnService::class);
        $this->paymentService = app(PaymentService::class);
        $this->stockService = app(StockService::class);
    }

    public function test_daily_balances_and_owner_fee_follow_transaction_dates(): void
    {
        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();
        $lot = $this->consignmentService->recordConsignment($this->adminBaseUser, [
            'member_id' => $this->memberA->id,
            'consignment_date' => $yesterday,
            'items' => [['product_id' => $this->productA1->id, 'lapak_id' => $this->lapakA->id, 'quantity' => 50]],
        ])->details->first();
        $sell = fn ($date, $normal, $promo) => $this->dailySaleService->recordDailySale($this->adminLapakUserA, [
            'lapak_id' => $this->lapakA->id, 'sale_date' => $date,
            'items' => [[
                'consignment_detail_id' => $lot->id, 'normal_qty' => $normal, 'promo_qty' => $promo,
                'promo_rule_id' => $promo ? $this->promoRule->id : null,
            ]],
        ]);
        $first = $sell($yesterday, 15, 0);
        $last = $sell($today, 2, 0);
        $sell($yesterday, 0, 5);
        $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, $yesterday, [
            ['consignment_detail_id' => $lot->id, 'quantity' => 8],
        ]);
        $this->assertDatabaseHas('daily_sales_details', [
            'daily_sales_id' => $first->id, 'stock_after_normal' => 35, 'stock_after_promo' => 30,
        ]);
        $this->assertDatabaseHas('daily_sales_details', [
            'daily_sales_id' => $last->id, 'stock_after_normal' => 20, 'stock_after_promo' => 20,
        ]);
        $page = $this->actingAs($this->memberUserA)->get(route('daily-sales.show', $first))
            ->assertOk()->assertSee('Sisa setelah promo');
        $row = $page->viewData('balances')->first();
        $this->assertSame([50, 35, 30, 8, 22], array_values(array_diff_key($row, ['product' => true])));
        $this->get(route('daily-sales.index'))->assertOk()->assertSee('Sisa setelah normal');
        $owner = $this->actingAs($this->ownerUser)->get(route('owner.dashboard', ['period' => '7d']))->assertOk();
        $this->assertEquals(107500, $owner->viewData('kpis')['total_owner_fee']);
        $this->assertEquals(107500, array_sum($owner->viewData('charts')['trend']['owner_fees']));
    }

    /**
     * Skenario 1: Complete End-to-End Happy Path
     * Alur: Member -> Titipan Konsinyasi -> Penjualan (Normal + Promo) -> Stock Check ->
     *       Kalkulasi Pendapatan & Ongkir -> Pengajuan, Penerimaan & Penyelesaian Retur ->
     *       Pembayaran Penuh -> Immutability Audit.
     */
    public function test_complete_end_to_end_lifecycle_happy_path(): void
    {
        $today = now()->toDateString();

        // 1. Admin Base mencatat titipan konsinyasi 50 pcs untuk Ibu Siti di Lapak Sudirman
        $consignment = $this->consignmentService->recordConsignment($this->adminBaseUser, [
            'member_id' => $this->memberA->id,
            'consignment_date' => $today,
            'items' => [
                [
                    'product_id' => $this->productA1->id,
                    'lapak_id' => $this->lapakA->id,
                    'quantity' => 50,
                ],
            ],
        ]);

        $consignmentDetail = $consignment->details->first();
        $this->assertEquals(50, $this->stockService->getAvailableStock($consignmentDetail));
        $this->assertEquals('20000.00', $consignmentDetail->member_price_snapshot);
        $this->assertEquals('5000.00', $consignmentDetail->owner_fee_snapshot);
        $this->assertEquals('25000.00', $consignmentDetail->selling_price_snapshot);

        // 2. Admin Lapak Sudirman mencatat penjualan harian:
        //    - 15 normal @ Rp25.000 (member Rp20.000, fee Rp5.000)
        //    - 5 promo   @ Rp22.500 (member Rp18.000, fee Rp4.500)
        $dailySale = $this->dailySaleService->recordDailySale($this->adminLapakUserA, [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => $today,
            'items' => [
                [
                    'consignment_detail_id' => $consignmentDetail->id,
                    'normal_qty' => 15,
                    'promo_qty' => 5,
                    'promo_rule_id' => $this->promoRule->id,
                ],
            ],
        ]);

        // Verifikasi pengurangan stok dinamis: 50 - 20 = 30
        $this->assertEquals(30, $this->stockService->getAvailableStock($consignmentDetail));
        $saleDetail = $dailySale->details->first();
        $this->assertEquals(15, $saleDetail->normal_qty);
        $this->assertEquals(5, $saleDetail->promo_qty);
        $this->assertEquals('20000.00', $saleDetail->normal_member_price_snapshot);
        $this->assertEquals('18000.00', $saleDetail->promo_member_price_snapshot);

        // 3. Kalkulasi Pendapatan Harian Member & Ongkir:
        //    - Gross: (15 * 20.000) + (5 * 18.000) = 300.000 + 90.000 = Rp390.000
        //    - Total Qty: 20 pcs
        //    - Ongkir Lapak A (use_shipping = true) tier 11-20 pcs = Rp10.000
        //    - Net: Rp390.000 - Rp10.000 = Rp380.000
        $earnings = $this->earningService->generateAndStoreForDailySale($dailySale);
        $this->assertCount(1, $earnings);

        $earning = $earnings->first();
        $this->assertEquals(20, $earning->total_qty);
        $this->assertEquals('390000.00', $earning->gross_earning);
        $this->assertEquals('10000.00', $earning->shipping_fee);
        $this->assertEquals('380000.00', $earning->net_earning);
        $this->assertEquals(MemberDailyEarning::STATUS_BELUM_DIBAYAR, $earning->payment_status);

        // 4. Karyawan mencatat retur untuk 8 pcs barang sisa/rusak
        $productReturn = $this->returnService->createReturn(
            $this->lapakA->id,
            $this->adminLapakUserA,
            $today,
            [
                [
                    'consignment_detail_id' => $consignmentDetail->id,
                    'quantity' => 8,
                    'reason' => 'Barang mendekati tanggal kedaluwarsa',
                ],
            ]
        );

        $this->assertEquals(ProductReturn::STATUS_SELESAI, $productReturn->status);
        $this->assertEquals(22, $this->stockService->getAvailableStock($consignmentDetail));

        // Verifikasi: Penjualan harian dan snapshot tidak berubah sama sekali akibat retur
        $freshSaleDetail = $saleDetail->fresh();
        $this->assertEquals(15, $freshSaleDetail->normal_qty);
        $this->assertEquals(5, $freshSaleDetail->promo_qty);
        $this->assertEquals('20000.00', $freshSaleDetail->normal_member_price_snapshot);
        $this->assertEquals('18000.00', $freshSaleDetail->promo_member_price_snapshot);

        // 5. Admin Base mencatat pembayaran penuh atas pendapatan Ibu Siti
        $payment = $this->paymentService->processPayment(
            $this->adminBaseUser->id,
            $this->memberA->id,
            [$earning->id],
            $today,
            'TRANSFER',
            'Transfer via BCA Virtual Account'
        );

        $this->assertNotNull($payment);
        $this->assertEquals('380000.00', $payment->total_amount);
        $this->assertEquals(MemberDailyEarning::STATUS_SUDAH_DIBAYAR, $earning->fresh()->payment_status);
        $this->assertDatabaseHas('payment_details', [
            'payment_id' => $payment->id,
            'member_daily_earning_id' => $earning->id,
            'amount_paid' => '380000.00',
        ]);

        // 6. Immutability Verification:
        //    a. Earning yang sudah dibayar tidak bisa dimutasi secara langsung
        try {
            $earning->fresh()->update(['net_earning' => 500000.00]);
            $this->fail('Seharusnya melempar ImmutableEarningException');
        } catch (ImmutableEarningException $e) {
            // Berhasil dicegah oleh model lifecycle hook
        }

        //    b. Earning yang sudah dibayar tidak bisa dihitung ulang (recalculate)
        $this->expectException(\InvalidArgumentException::class);
        $this->earningService->recalculateSingleEarning($earning->fresh());
    }

    /**
     * Skenario 2: Interaksi Pembatalan Retur dan Pemulihan Stok untuk Penjualan Baru
     */
    public function test_cancelled_return_restores_stock_allowing_subsequent_sales(): void
    {
        $today = now()->toDateString();

        // Titipan 20 pcs
        $consignment = $this->consignmentService->recordConsignment($this->adminBaseUser, [
            'member_id' => $this->memberA->id,
            'items' => [
                ['product_id' => $this->productA1->id, 'lapak_id' => $this->lapakA->id, 'quantity' => 20],
            ],
        ]);
        $detail = $consignment->details->first();

        // Jual 15 pcs
        $this->dailySaleService->recordDailySale($this->adminLapakUserA, [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => $today,
            'items' => [
                ['consignment_detail_id' => $detail->id, 'normal_qty' => 15, 'promo_qty' => 0],
            ],
        ]);

        // Sisa stok = 5
        $this->assertEquals(5, $this->stockService->getAvailableStock($detail));

        // Retur dari alur lama yang masih memungkinkan pembatalan.
        $retur = ProductReturn::create([
            'return_number' => 'RET-LAMA',
            'return_date' => $today,
            'lapak_id' => $this->lapakA->id,
            'recorded_by_user_id' => $this->adminLapakUserA->id,
            'status' => ProductReturn::STATUS_DIAJUKAN_LAPAK,
        ]);
        $retur->details()->create([
            'consignment_detail_id' => $detail->id,
            'quantity' => 5,
            'reason' => 'Sisa produk',
        ]);

        // Sisa stok sekarang 0
        $this->assertEquals(0, $this->stockService->getAvailableStock($detail));

        // Percobaan retur lagi atau penjualan pada hari berikutnya akan gagal karena stok 0
        try {
            $this->dailySaleService->recordDailySale($this->adminLapakUserA, [
                'lapak_id' => $this->lapakA->id,
                'sale_date' => now()->addDay()->toDateString(),
                'items' => [
                    ['consignment_detail_id' => $detail->id, 'normal_qty' => 1, 'promo_qty' => 0],
                ],
            ]);
            $this->fail('Seharusnya gagal karena stok 0');
        } catch (InsufficientStockException $e) {
            // Berhasil tertangkap
        }

        // Batalkan retur
        $this->returnService->updateStatus(
            $retur->id,
            ProductReturn::STATUS_DIBATALKAN,
            'Pembeli borongan datang, retur dibatalkan',
            $this->adminLapakUserA
        );

        // Stok kembali utuh 5 pcs secara dinamis
        $this->assertEquals(5, $this->stockService->getAvailableStock($detail));

        // Sekarang penjualan pada hari berikutnya berhasil mencatat 5 pcs sisa tersebut!
        $nextDaySale = $this->dailySaleService->recordDailySale($this->adminLapakUserA, [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => now()->addDay()->toDateString(),
            'items' => [
                ['consignment_detail_id' => $detail->id, 'normal_qty' => 5, 'promo_qty' => 0],
            ],
        ]);

        $this->assertNotNull($nextDaySale);
        $this->assertEquals(0, $this->stockService->getAvailableStock($detail));
    }

    /**
     * Skenario 3: Isolasi Lapak Tanpa Ongkir (use_shipping = false)
     */
    public function test_lapak_without_shipping_has_zero_shipping_fee_regardless_of_qty(): void
    {
        $today = now()->toDateString();

        // Titipan di Lapak Thamrin (use_shipping = false)
        $consignment = $this->consignmentService->recordConsignment($this->adminBaseUser, [
            'member_id' => $this->memberB->id,
            'items' => [
                ['product_id' => $this->productB1->id, 'lapak_id' => $this->lapakB->id, 'quantity' => 70],
            ],
        ]);
        $detail = $consignment->details->first();

        // Jual 60 pcs
        $sale = $this->dailySaleService->recordDailySale($this->adminLapakUserB, [
            'lapak_id' => $this->lapakB->id,
            'sale_date' => $today,
            'items' => [
                ['consignment_detail_id' => $detail->id, 'normal_qty' => 60, 'promo_qty' => 0],
            ],
        ]);

        $earnings = $this->earningService->generateAndStoreForDailySale($sale);
        $earning = $earnings->first();

        // 60 pcs normal @ Rp25.000 = Rp1.500.000 gross
        $this->assertEquals('1500000.00', $earning->gross_earning);
        // Karena Lapak B use_shipping = false, ongkir HARUS 0.00 dan net = gross
        $this->assertEquals('0.00', $earning->shipping_fee);
        $this->assertNull($earning->shipping_tariff_id);
        $this->assertEquals('1500000.00', $earning->net_earning);
    }

    /**
     * Skenario 4: Pembayaran Batch Atomik, Pencegahan Pembayaran Lintas-Member & Double Payment
     */
    public function test_payment_service_prevents_cross_member_and_double_payment(): void
    {
        $today = now()->toDateString();

        // 1. Buat earning untuk Member A
        $csgA = $this->consignmentService->recordConsignment($this->adminBaseUser, [
            'member_id' => $this->memberA->id,
            'items' => [['product_id' => $this->productA1->id, 'lapak_id' => $this->lapakB->id, 'quantity' => 10]],
        ]);
        $saleA = $this->dailySaleService->recordDailySale($this->adminLapakUserB, [
            'lapak_id' => $this->lapakB->id,
            'sale_date' => $today,
            'items' => [['consignment_detail_id' => $csgA->details->first()->id, 'normal_qty' => 5, 'promo_qty' => 0]],
        ]);
        $earningA = $this->earningService->generateAndStoreForDailySale($saleA)->first();

        // 2. Buat earning untuk Member B
        $csgB = $this->consignmentService->recordConsignment($this->adminBaseUser, [
            'member_id' => $this->memberB->id,
            'items' => [['product_id' => $this->productB1->id, 'lapak_id' => $this->lapakA->id, 'quantity' => 10]],
        ]);
        $saleB = $this->dailySaleService->recordDailySale($this->adminLapakUserA, [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => $today,
            'items' => [['consignment_detail_id' => $csgB->details->first()->id, 'normal_qty' => 5, 'promo_qty' => 0]],
        ]);
        $earningB = $this->earningService->generateAndStoreForDailySale($saleB)->first();

        // Coba bayar earning A dan earning B sekaligus atas nama Member A -> Harus ditolak (cross-member)
        try {
            $this->paymentService->processPayment(
                $this->ownerUser->id,
                $this->memberA->id,
                [$earningA->id, $earningB->id],
                $today
            );
            $this->fail('Seharusnya melempar InvalidPaymentException karena lintas-member');
        } catch (InvalidPaymentException $e) {
            $this->assertStringContainsString('bukan milik member', $e->getMessage());
        }

        // Bayar earning A secara sah
        $payA = $this->paymentService->processPayment(
            $this->ownerUser->id,
            $this->memberA->id,
            [$earningA->id],
            $today
        );
        $this->assertEquals(MemberDailyEarning::STATUS_SUDAH_DIBAYAR, $earningA->fresh()->payment_status);

        // Coba bayar earning A untuk kedua kalinya -> Harus ditolak (double payment)
        $this->expectException(InvalidPaymentException::class);
        $this->paymentService->processPayment(
            $this->ownerUser->id,
            $this->memberA->id,
            [$earningA->id],
            $today
        );
    }

    /**
     * Skenario 5: Integritas Harga Historis Kebal Terhadap Modifikasi Master Data
     */
    public function test_historical_price_snapshots_immune_to_master_product_or_promo_mutations(): void
    {
        $today = now()->toDateString();

        // 1. Titipan dengan harga member Rp20.000, fee Rp5.000
        $consignment = $this->consignmentService->recordConsignment($this->adminBaseUser, [
            'member_id' => $this->memberA->id,
            'items' => [['product_id' => $this->productA1->id, 'lapak_id' => $this->lapakB->id, 'quantity' => 20]],
        ]);
        $detail = $consignment->details->first();

        // 2. Jual normal 10 pcs
        $sale = $this->dailySaleService->recordDailySale($this->adminLapakUserB, [
            'lapak_id' => $this->lapakB->id,
            'sale_date' => $today,
            'items' => [['consignment_detail_id' => $detail->id, 'normal_qty' => 10, 'promo_qty' => 0]],
        ]);

        // 3. Generate earning
        $earning = $this->earningService->generateAndStoreForDailySale($sale)->first();
        $this->assertEquals('200000.00', $earning->gross_earning);

        // 4. Modifikasi master product drastis (harga dinaikkan jadi Rp50.000)
        $this->productA1->update([
            'member_price' => 50000.00,
            'default_owner_fee' => 10000.00,
        ]);

        // Verifikasi: Consignment snapshot tetap Rp20.000
        $this->assertEquals('20000.00', $detail->fresh()->member_price_snapshot);
        // Verifikasi: Daily sale detail snapshot tetap Rp20.000
        $this->assertEquals('20000.00', $sale->details->first()->fresh()->normal_member_price_snapshot);
        // Verifikasi: Recalculate earning tetap menghasilkan Rp200.000 (tidak melonjak jadi Rp500.000)
        $recalculated = $this->earningService->recalculateSingleEarning($earning);
        $this->assertEquals('200000.00', $recalculated->gross_earning);
    }

    /**
     * Skenario 6: Server-Side Authorization & Anti-IDOR Lintas Role
     */
    public function test_end_to_end_cross_role_authorization_and_anti_idor(): void
    {
        $today = now()->toDateString();

        // Titipan untuk Member A di Lapak A
        $csgA = $this->consignmentService->recordConsignment($this->adminBaseUser, [
            'member_id' => $this->memberA->id,
            'items' => [['product_id' => $this->productA1->id, 'lapak_id' => $this->lapakA->id, 'quantity' => 15]],
        ]);
        $detailA = $csgA->details->first();

        $saleA = $this->dailySaleService->recordDailySale($this->adminLapakUserA, [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => $today,
            'items' => [['consignment_detail_id' => $detailA->id, 'normal_qty' => 5, 'promo_qty' => 0]],
        ]);
        $earningA = $this->earningService->generateAndStoreForDailySale($saleA)->first();

        $retA = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, $today, [
            ['consignment_detail_id' => $detailA->id, 'quantity' => 3, 'reason' => 'Retur A'],
        ]);

        // 1. Kasir Lapak B (tidak ditugaskan di Lapak A) mencoba akses halaman/data Lapak A -> 403 Forbidden
        $this->actingAs($this->adminLapakUserB)->get(route('daily-sales.show', $saleA))->assertForbidden();
        $this->actingAs($this->adminLapakUserB)->get(route('returns.show', $retA))->assertForbidden();
        $this->actingAs($this->adminLapakUserB)->get(route('lapaks.show', $this->lapakA))->assertForbidden();

        // 2. Mitra Member B mencoba mengintip transaksi/retur/earning milik Member A -> 403 Forbidden
        $this->actingAs($this->memberUserB)->get(route('member-daily-earnings.show', $earningA))->assertForbidden();
        $this->actingAs($this->memberUserB)->get(route('returns.show', $retA))->assertForbidden();

        // 3. Mitra Member A dapat melihat datanya sendiri dengan sah
        $this->actingAs($this->memberUserA)->get(route('member-daily-earnings.show', $earningA))->assertOk();
        $this->actingAs($this->memberUserA)->get(route('returns.show', $retA))->assertOk();

        // 4. Mitra Member dilarang keras mengakses endpoint manipulasi status atau submit retur operasional
        $this->actingAs($this->memberUserA)->post(route('returns.receive', $retA))->assertForbidden();
        $this->actingAs($this->memberUserA)->post(route('returns.complete', $retA))->assertForbidden();
        $this->actingAs($this->memberUserA)->get(route('returns.create'))->assertForbidden();
    }
}
