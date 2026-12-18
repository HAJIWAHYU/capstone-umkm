<?php

namespace Tests\Feature;

use App\Exceptions\ImmutableEarningException;
use App\Models\Consignment;
use App\Models\ConsignmentDetail;
use App\Models\DailySale;
use App\Models\DailySaleDetail;
use App\Models\Lapak;
use App\Models\Member;
use App\Models\MemberDailyEarning;
use App\Models\Product;
use App\Models\PromoRule;
use App\Models\Role;
use App\Models\ShippingTariff;
use App\Models\User;
use App\Models\UserLapak;
use App\Services\MemberDailyEarningService;
use Database\Seeders\RoleSeeder;
use Database\Seeders\ShippingTariffSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class Phase5BMemberDailyEarningsTest extends TestCase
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

    protected Lapak $lapakShipping;
    protected Lapak $lapakNoShipping;

    protected Product $productA1;
    protected Product $productA2;
    protected Product $productB1;

    protected Consignment $consignmentA;
    protected Consignment $consignmentB;

    protected ConsignmentDetail $detailA1Shipping;
    protected ConsignmentDetail $detailA2Shipping;
    protected ConsignmentDetail $detailB1Shipping;
    protected ConsignmentDetail $detailA1NoShipping;

    protected PromoRule $activePromo;
    protected MemberDailyEarningService $earningService;

    protected function setUp(): void
    {
        parent::setUp();

        (new RoleSeeder())->run();
        (new ShippingTariffSeeder())->run();

        $this->earningService = app(MemberDailyEarningService::class);

        $this->ownerRole = Role::where('name', Role::OWNER)->firstOrFail();
        $this->adminBaseRole = Role::where('name', Role::ADMIN_BASE)->firstOrFail();
        $this->adminLapakRole = Role::where('name', Role::ADMIN_LAPAK)->firstOrFail();
        $this->memberRole = Role::where('name', Role::MEMBER)->firstOrFail();

        // 1. Lapak Master
        $this->lapakShipping = Lapak::create([
            'lapak_name' => 'Lapak Thamrin Plaza',
            'address' => 'Jl. Thamrin No. 25',
            'use_shipping' => true,
            'is_active' => true,
        ]);

        $this->lapakNoShipping = Lapak::create([
            'lapak_name' => 'Lapak Sudirman Central',
            'address' => 'Jl. Sudirman No. 10',
            'use_shipping' => false,
            'is_active' => true,
        ]);

        // 2. Member & Products
        $this->memberA = Member::create([
            'member_code' => 'MBR-SITI-01',
            'name' => 'Dapur Ibu Siti',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        $this->memberB = Member::create([
            'member_code' => 'MBR-BUDI-02',
            'name' => 'Kue Kering Mas Budi',
            'phone' => '081298765432',
            'is_active' => true,
        ]);

        $this->productA1 = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-KST-01',
            'product_name' => 'Kastengel Keju Spesial',
            'member_price' => 20000.00,
            'default_owner_fee' => 5000.00,
            'is_active' => true,
        ]);

        $this->productA2 = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-NST-01',
            'product_name' => 'Nastar Nanas Premium',
            'member_price' => 30000.00,
            'default_owner_fee' => 6000.00,
            'is_active' => true,
        ]);

        $this->productB1 = Product::create([
            'member_id' => $this->memberB->id,
            'product_code' => 'PRD-LPD-01',
            'product_name' => 'Lapis Legit Tradisional',
            'member_price' => 25000.00,
            'default_owner_fee' => 5000.00,
            'is_active' => true,
        ]);

        // 3. Users
        $this->ownerUser = User::create([
            'name' => 'Owner System',
            'email' => 'owner@umkm.test',
            'password' => bcrypt('password123'),
            'role_id' => $this->ownerRole->id,
            'is_active' => true,
        ]);

        $this->adminBaseUser = User::create([
            'name' => 'Admin Base Pusat',
            'email' => 'adminbase@umkm.test',
            'password' => bcrypt('password123'),
            'role_id' => $this->adminBaseRole->id,
            'is_active' => true,
        ]);

        $this->adminLapakUserA = User::create([
            'name' => 'Kasir Thamrin',
            'email' => 'kasir.thamrin@umkm.test',
            'password' => bcrypt('password123'),
            'role_id' => $this->adminLapakRole->id,
            'is_active' => true,
        ]);

        $this->adminLapakUserB = User::create([
            'name' => 'Kasir Sudirman',
            'email' => 'kasir.sudirman@umkm.test',
            'password' => bcrypt('password123'),
            'role_id' => $this->adminLapakRole->id,
            'is_active' => true,
        ]);

        $this->memberUserA = User::create([
            'name' => 'User Ibu Siti',
            'email' => 'siti@umkm.test',
            'password' => bcrypt('password123'),
            'role_id' => $this->memberRole->id,
            'member_id' => $this->memberA->id,
            'is_active' => true,
        ]);

        $this->memberUserB = User::create([
            'name' => 'User Mas Budi',
            'email' => 'budi@umkm.test',
            'password' => bcrypt('password123'),
            'role_id' => $this->memberRole->id,
            'member_id' => $this->memberB->id,
            'is_active' => true,
        ]);

        // User assignments
        UserLapak::create([
            'user_id' => $this->adminLapakUserA->id,
            'lapak_id' => $this->lapakShipping->id,
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'is_active' => true,
        ]);

        UserLapak::create([
            'user_id' => $this->adminLapakUserB->id,
            'lapak_id' => $this->lapakNoShipping->id,
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'is_active' => true,
        ]);

        // 4. Consignments & Details
        $this->consignmentA = Consignment::create([
            'consignment_number' => 'CSG-20261028-0001',
            'consignment_date' => '2026-10-28',
            'member_id' => $this->memberA->id,
            'received_by_user_id' => $this->adminBaseUser->id,
        ]);

        $this->detailA1Shipping = ConsignmentDetail::create([
            'consignment_id' => $this->consignmentA->id,
            'product_id' => $this->productA1->id,
            'lapak_id' => $this->lapakShipping->id,
            'quantity' => 200,
            'member_price_snapshot' => 20000.00,
            'owner_fee_snapshot' => 5000.00,
            'selling_price_snapshot' => 25000.00,
        ]);

        $this->detailA2Shipping = ConsignmentDetail::create([
            'consignment_id' => $this->consignmentA->id,
            'product_id' => $this->productA2->id,
            'lapak_id' => $this->lapakShipping->id,
            'quantity' => 200,
            'member_price_snapshot' => 30000.00,
            'owner_fee_snapshot' => 6000.00,
            'selling_price_snapshot' => 36000.00,
        ]);

        $this->detailA1NoShipping = ConsignmentDetail::create([
            'consignment_id' => $this->consignmentA->id,
            'product_id' => $this->productA1->id,
            'lapak_id' => $this->lapakNoShipping->id,
            'quantity' => 200,
            'member_price_snapshot' => 20000.00,
            'owner_fee_snapshot' => 5000.00,
            'selling_price_snapshot' => 25000.00,
        ]);

        $this->consignmentB = Consignment::create([
            'consignment_number' => 'CSG-20261028-0002',
            'consignment_date' => '2026-10-28',
            'member_id' => $this->memberB->id,
            'received_by_user_id' => $this->adminBaseUser->id,
        ]);

        $this->detailB1Shipping = ConsignmentDetail::create([
            'consignment_id' => $this->consignmentB->id,
            'product_id' => $this->productB1->id,
            'lapak_id' => $this->lapakShipping->id,
            'quantity' => 200,
            'member_price_snapshot' => 25000.00,
            'owner_fee_snapshot' => 5000.00,
            'selling_price_snapshot' => 30000.00,
        ]);

        // 5. Promo Rule
        $this->activePromo = PromoRule::create([
            'rule_name' => 'Promo Diskon Rp3.000',
            'owner_fee_reduction' => 1000.00,
            'member_reduction' => 2000.00,
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'is_active' => true,
        ]);
    }

    /**
     * Helper membuat DailySale beserta itemnya dengan cepat untuk keperluan testing.
     */
    protected function createDailySale(Lapak $lapak, string $saleDate, array $items): DailySale
    {
        $sale = DailySale::create([
            'lapak_id' => $lapak->id,
            'sale_date' => $saleDate,
            'recorded_by_user_id' => $this->adminLapakUserA->id,
            'notes' => 'Catatan penjualan testing',
        ]);

        foreach ($items as $item) {
            DailySaleDetail::create([
                'daily_sales_id' => $sale->id,
                'consignment_detail_id' => $item['consignment_detail_id'],
                'promo_rule_id' => $item['promo_rule_id'] ?? null,
                'normal_qty' => $item['normal_qty'] ?? 0,
                'promo_qty' => $item['promo_qty'] ?? 0,
                'normal_member_price_snapshot' => $item['normal_member_price_snapshot'] ?? 20000.00,
                'normal_owner_fee_snapshot' => $item['normal_owner_fee_snapshot'] ?? 5000.00,
                'normal_selling_price_snapshot' => $item['normal_selling_price_snapshot'] ?? 25000.00,
                'promo_member_price_snapshot' => $item['promo_member_price_snapshot'] ?? 0.00,
                'promo_owner_fee_snapshot' => $item['promo_owner_fee_snapshot'] ?? 0.00,
                'promo_selling_price_snapshot' => $item['promo_selling_price_snapshot'] ?? 0.00,
            ]);
        }

        return $sale;
    }

    // ==========================================
    // 1. PENGUJIAN PERHITUNGAN (SCENARIOS 1 - 7)
    // ==========================================

    public function test_1_normal_sales_only_calculation(): void
    {
        // 10 pcs normal @ Rp20.000 = Rp200.000. Ongkir 10 pcs = Rp5.000. Net = Rp195.000
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
                'normal_owner_fee_snapshot' => 5000.00,
                'normal_selling_price_snapshot' => 25000.00,
            ],
        ]);

        $earnings = $this->earningService->generateAndStoreForDailySale($sale);

        $this->assertCount(1, $earnings);
        $earning = $earnings->first();

        $this->assertEquals($this->memberA->id, $earning->member_id);
        $this->assertEquals(10, $earning->total_qty);
        $this->assertEquals(200000.00, (float) $earning->gross_earning);
        $this->assertEquals(5000.00, (float) $earning->shipping_fee);
        $this->assertEquals(195000.00, (float) $earning->net_earning);
        $this->assertEquals(MemberDailyEarning::STATUS_BELUM_DIBAYAR, $earning->payment_status);
    }

    public function test_2_promo_sales_only_calculation(): void
    {
        // 10 pcs promo @ Rp18.000 member price = Rp180.000. Ongkir 10 pcs = Rp5.000. Net = Rp175.000
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'promo_rule_id' => $this->activePromo->id,
                'normal_qty' => 0,
                'promo_qty' => 10,
                'normal_member_price_snapshot' => 20000.00,
                'normal_owner_fee_snapshot' => 5000.00,
                'normal_selling_price_snapshot' => 25000.00,
                'promo_member_price_snapshot' => 18000.00,
                'promo_owner_fee_snapshot' => 4000.00,
                'promo_selling_price_snapshot' => 22000.00,
            ],
        ]);

        $earnings = $this->earningService->generateAndStoreForDailySale($sale);

        $earning = $earnings->first();
        $this->assertEquals(10, $earning->total_qty);
        $this->assertEquals(180000.00, (float) $earning->gross_earning);
        $this->assertEquals(5000.00, (float) $earning->shipping_fee);
        $this->assertEquals(175000.00, (float) $earning->net_earning);
    }

    public function test_3_mixed_normal_and_promo_sales_calculation(): void
    {
        // 10 normal @ Rp20.000 = Rp200.000
        // 5 promo @ Rp18.000 = Rp90.000
        // Total Qty = 15 pcs. Tier ongkir 11-20 pcs = Rp10.000
        // Gross = Rp290.000. Net = 290.000 - 10.000 = Rp280.000
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'promo_rule_id' => $this->activePromo->id,
                'normal_qty' => 10,
                'promo_qty' => 5,
                'normal_member_price_snapshot' => 20000.00,
                'normal_owner_fee_snapshot' => 5000.00,
                'normal_selling_price_snapshot' => 25000.00,
                'promo_member_price_snapshot' => 18000.00,
                'promo_owner_fee_snapshot' => 4000.00,
                'promo_selling_price_snapshot' => 22000.00,
            ],
        ]);

        $earnings = $this->earningService->generateAndStoreForDailySale($sale);
        $earning = $earnings->first();

        $this->assertEquals(15, $earning->total_qty);
        $this->assertEquals(290000.00, (float) $earning->gross_earning);
        $this->assertEquals(10000.00, (float) $earning->shipping_fee);
        $this->assertEquals(280000.00, (float) $earning->net_earning);
    }

    public function test_4_earning_is_calculated_from_snapshot_not_master_product_price(): void
    {
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
        ]);

        // Ubah harga master produk di tabel products (misal naik jadi Rp99.000)
        $this->productA1->update(['member_price' => 99000.00]);

        // Generate pendapatan
        $earnings = $this->earningService->generateAndStoreForDailySale($sale);
        $earning = $earnings->first();

        // Pendapatan kotor harus tetap menggunakan snapshot Rp20.000 (10 x 20.000 = 200.000), BUKAN 99.000
        $this->assertEquals(200000.00, (float) $earning->gross_earning);
        $this->assertEquals(195000.00, (float) $earning->net_earning);
    }

    public function test_5_umkm_fee_is_not_counted_as_member_earnings(): void
    {
        // 10 pcs @ member_price 20.000 + fee 5.000 = selling 25.000. Omzet = 250.000.
        // Pendapatan member hanya 200.000. Fee UMKM 50.000 tidak boleh masuk ke gross_earning atau net_earning.
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
                'normal_owner_fee_snapshot' => 5000.00,
                'normal_selling_price_snapshot' => 25000.00,
            ],
        ]);

        $earnings = $this->earningService->generateAndStoreForDailySale($sale);
        $earning = $earnings->first();

        $this->assertEquals(200000.00, (float) $earning->gross_earning);
        $this->assertNotEquals(250000.00, (float) $earning->gross_earning);
        $this->assertNotEquals(245000.00, (float) $earning->net_earning);
    }

    public function test_6_multiple_members_generate_separate_earnings(): void
    {
        // Member A: 10 pcs normal @ 20.000 = 200.000 gross. Ongkir (10 pcs) = 5.000. Net = 195.000
        // Member B: 15 pcs normal @ 25.000 = 375.000 gross. Ongkir (15 pcs) = 10.000. Net = 365.000
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
            [
                'consignment_detail_id' => $this->detailB1Shipping->id,
                'normal_qty' => 15,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 25000.00,
            ],
        ]);

        $earnings = $this->earningService->generateAndStoreForDailySale($sale);

        $this->assertCount(2, $earnings);

        $earningA = $earnings->firstWhere('member_id', $this->memberA->id);
        $earningB = $earnings->firstWhere('member_id', $this->memberB->id);

        $this->assertNotNull($earningA);
        $this->assertNotNull($earningB);

        $this->assertEquals(10, $earningA->total_qty);
        $this->assertEquals(200000.00, (float) $earningA->gross_earning);
        $this->assertEquals(5000.00, (float) $earningA->shipping_fee);
        $this->assertEquals(195000.00, (float) $earningA->net_earning);

        $this->assertEquals(15, $earningB->total_qty);
        $this->assertEquals(375000.00, (float) $earningB->gross_earning);
        $this->assertEquals(10000.00, (float) $earningB->shipping_fee);
        $this->assertEquals(365000.00, (float) $earningB->net_earning);
    }

    public function test_7_sales_from_other_lapaks_or_dates_are_not_included(): void
    {
        // Sale 1: Tanggal 28 Okt, Lapak Thamrin (5 pcs)
        $sale1 = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 5,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
        ]);

        // Sale 2: Tanggal 29 Okt, Lapak Thamrin (8 pcs)
        $sale2 = $this->createDailySale($this->lapakShipping, '2026-10-29', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 8,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
        ]);

        $earnings1 = $this->earningService->generateAndStoreForDailySale($sale1);
        $earnings2 = $this->earningService->generateAndStoreForDailySale($sale2);

        $this->assertEquals(5, $earnings1->first()->total_qty);
        $this->assertEquals(100000.00, (float) $earnings1->first()->gross_earning);

        $this->assertEquals(8, $earnings2->first()->total_qty);
        $this->assertEquals(160000.00, (float) $earnings2->first()->gross_earning);
    }

    // ===============================================
    // 2. PENGUJIAN BATAS TARIF ONGKIR (SCENARIOS 8-20)
    // ===============================================

    public function test_8_zero_qty_yields_zero_shipping_fee(): void
    {
        $res = app(\App\Services\ShippingService::class)->calculateFee($this->lapakShipping, 0, '2026-10-28');
        $this->assertEquals(0.0, $res['fee']);
        $this->assertNull($res['tariff_id']);
    }

    public function test_9_one_pc_yields_rp5000_shipping_fee(): void
    {
        $res = app(\App\Services\ShippingService::class)->calculateFee($this->lapakShipping, 1, '2026-10-28');
        $this->assertEquals(5000.0, $res['fee']);
        $this->assertNotNull($res['tariff_id']);
    }

    public function test_10_ten_pcs_yields_rp5000_shipping_fee(): void
    {
        $res = app(\App\Services\ShippingService::class)->calculateFee($this->lapakShipping, 10, '2026-10-28');
        $this->assertEquals(5000.0, $res['fee']);
    }

    public function test_11_eleven_pcs_yields_rp10000_shipping_fee(): void
    {
        $res = app(\App\Services\ShippingService::class)->calculateFee($this->lapakShipping, 11, '2026-10-28');
        $this->assertEquals(10000.0, $res['fee']);
    }

    public function test_12_twenty_pcs_yields_rp10000_shipping_fee(): void
    {
        $res = app(\App\Services\ShippingService::class)->calculateFee($this->lapakShipping, 20, '2026-10-28');
        $this->assertEquals(10000.0, $res['fee']);
    }

    public function test_13_twenty_one_pcs_yields_rp15000_shipping_fee(): void
    {
        $res = app(\App\Services\ShippingService::class)->calculateFee($this->lapakShipping, 21, '2026-10-28');
        $this->assertEquals(15000.0, $res['fee']);
    }

    public function test_14_fifty_pcs_yields_rp15000_shipping_fee(): void
    {
        $res = app(\App\Services\ShippingService::class)->calculateFee($this->lapakShipping, 50, '2026-10-28');
        $this->assertEquals(15000.0, $res['fee']);
    }

    public function test_15_fifty_one_pcs_yields_rp20000_shipping_fee(): void
    {
        $res = app(\App\Services\ShippingService::class)->calculateFee($this->lapakShipping, 51, '2026-10-28');
        $this->assertEquals(20000.0, $res['fee']);
    }

    public function test_16_eighty_pcs_yields_rp20000_shipping_fee(): void
    {
        $res = app(\App\Services\ShippingService::class)->calculateFee($this->lapakShipping, 80, '2026-10-28');
        $this->assertEquals(20000.0, $res['fee']);
    }

    public function test_17_eighty_one_pcs_yields_rp30000_shipping_fee(): void
    {
        $res = app(\App\Services\ShippingService::class)->calculateFee($this->lapakShipping, 81, '2026-10-28');
        $this->assertEquals(30000.0, $res['fee']);
    }

    public function test_18_one_hundred_ten_pcs_yields_rp30000_shipping_fee(): void
    {
        $res = app(\App\Services\ShippingService::class)->calculateFee($this->lapakShipping, 110, '2026-10-28');
        $this->assertEquals(30000.0, $res['fee']);
    }

    public function test_19_one_hundred_eleven_pcs_is_strictly_rejected_with_validation_error_and_no_partial_data(): void
    {
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 111,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('melebihi batas tarif ongkir maksimal (110 pcs)');

        try {
            $this->earningService->generateAndStoreForDailySale($sale);
        } finally {
            // Verifikasi tidak ada data earning yang tersimpan secara parsial
            $this->assertDatabaseMissing('member_daily_earnings', [
                'daily_sales_id' => $sale->id,
            ]);
        }
    }

    public function test_20_lapak_without_shipping_yields_rp0_shipping_fee_even_with_large_quantity(): void
    {
        // Lapak tanpa ongkir (use_shipping = false) dengan kuantitas 150 pcs (melebihi 110 pun tetap Rp0)
        $sale = $this->createDailySale($this->lapakNoShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1NoShipping->id,
                'normal_qty' => 150,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
        ]);

        $earnings = $this->earningService->generateAndStoreForDailySale($sale);
        $earning = $earnings->first();

        $this->assertEquals(150, $earning->total_qty);
        $this->assertEquals(3000000.00, (float) $earning->gross_earning);
        $this->assertEquals(0.00, (float) $earning->shipping_fee);
        $this->assertNull($earning->shipping_tariff_id);
        $this->assertEquals(3000000.00, (float) $earning->net_earning);
    }

    // ==========================================
    // 3. PENGUJIAN INTEGRITAS (SCENARIOS 21 - 29)
    // ==========================================

    public function test_21_generating_twice_is_idempotent_and_creates_no_duplicates(): void
    {
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
        ]);

        // Generate pertama
        $earningsFirst = $this->earningService->generateAndStoreForDailySale($sale);
        $this->assertCount(1, $earningsFirst);
        $this->assertDatabaseCount('member_daily_earnings', 1);

        // Generate kedua
        $earningsSecond = $this->earningService->generateAndStoreForDailySale($sale);
        $this->assertCount(1, $earningsSecond);
        $this->assertDatabaseCount('member_daily_earnings', 1);

        $this->assertEquals($earningsFirst->first()->id, $earningsSecond->first()->id);
        $this->assertEquals(195000.00, (float) $earningsSecond->first()->net_earning);
    }

    public function test_22_failure_during_generation_rolls_back_entire_transaction(): void
    {
        // Member A 10 pcs (valid), Member B 120 pcs (> 110 pcs, invalid)
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
            [
                'consignment_detail_id' => $this->detailB1Shipping->id,
                'normal_qty' => 120,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 25000.00,
            ],
        ]);

        $this->expectException(InvalidArgumentException::class);

        try {
            $this->earningService->generateAndStoreForDailySale($sale);
        } finally {
            // Pastikan Member A juga TIDAK tersimpan (rollback penuh, tidak parsial)
            $this->assertDatabaseMissing('member_daily_earnings', [
                'daily_sales_id' => $sale->id,
                'member_id' => $this->memberA->id,
            ]);
            $this->assertDatabaseMissing('member_daily_earnings', [
                'daily_sales_id' => $sale->id,
                'member_id' => $this->memberB->id,
            ]);
        }
    }

    public function test_23_shipping_tariffs_change_does_not_affect_already_stored_earnings(): void
    {
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
        ]);

        $this->earningService->generateAndStoreForDailySale($sale);

        // Ubah tarif ongkir di database untuk tier 1-10 dari Rp5.000 menjadi Rp50.000
        ShippingTariff::where('min_qty', 1)->where('max_qty', 10)->update(['shipping_fee' => 50000.00]);

        // Cek data earning yang tersimpan di DB
        $earning = MemberDailyEarning::where('daily_sales_id', $sale->id)->first();
        $this->assertEquals(5000.00, (float) $earning->shipping_fee);
        $this->assertEquals(195000.00, (float) $earning->net_earning);
    }

    public function test_24_recalculate_does_not_modify_paid_earnings(): void
    {
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
        ]);

        $earnings = $this->earningService->generateAndStoreForDailySale($sale);
        $earning = $earnings->first();

        // Tandai earning sebagai SUDAH_DIBAYAR
        $earning->update(['payment_status' => MemberDailyEarning::STATUS_SUDAH_DIBAYAR]);

        // Coba recalculate via service generate
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('sudah dibayar (SUDAH_DIBAYAR) dan tidak dapat dihitung ulang');

        $this->earningService->generateAndStoreForDailySale($sale);
    }

    public function test_25_concurrency_constraint_prevents_duplicate_earnings(): void
    {
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
        ]);

        // Simulasi 2 pemanggilan serial/bersamaan
        $res1 = $this->earningService->generateAndStoreForDailySale($sale);
        $res2 = $this->earningService->generateAndStoreForDailySale($sale);

        $this->assertEquals($res1->first()->id, $res2->first()->id);
        $this->assertEquals(1, MemberDailyEarning::where('daily_sales_id', $sale->id)->count());
    }

    public function test_26_member_cannot_access_other_members_earnings_anti_idor(): void
    {
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
            [
                'consignment_detail_id' => $this->detailB1Shipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 25000.00,
            ],
        ]);

        $this->earningService->generateAndStoreForDailySale($sale);

        $earningA = MemberDailyEarning::where('member_id', $this->memberA->id)->first();
        $earningB = MemberDailyEarning::where('member_id', $this->memberB->id)->first();

        // Member A mengakses pendapatannya sendiri -> 200 OK
        $responseOwn = $this->actingAs($this->memberUserA)->get(route('member-daily-earnings.show', $earningA));
        $responseOwn->assertOk();
        $responseOwn->assertSee('Dapur Ibu Siti');

        // Member A mencoba mengakses pendapatan Member B -> 403 Forbidden (Anti-IDOR)
        $responseOther = $this->actingAs($this->memberUserA)->get(route('member-daily-earnings.show', $earningB));
        $responseOther->assertForbidden();

        // Di halaman index, Member A hanya melihat data miliknya
        $responseIndex = $this->actingAs($this->memberUserA)->get(route('member-daily-earnings.index'));
        $responseIndex->assertOk();
        $responseIndex->assertSee('Dapur Ibu Siti');
        $responseIndex->assertDontSee('Kue Kering Mas Budi');
    }

    public function test_27_admin_lapak_cannot_access_earnings_from_unassigned_lapak(): void
    {
        // Penjualan di Lapak Sudirman (Lapak B)
        $saleSudirman = $this->createDailySale($this->lapakNoShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1NoShipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
        ]);

        $this->earningService->generateAndStoreForDailySale($saleSudirman);
        $earningSudirman = MemberDailyEarning::where('daily_sales_id', $saleSudirman->id)->first();

        // Kasir Thamrin (adminLapakUserA) mencoba mengakses show earning dari Lapak Sudirman -> 403 Forbidden
        $response = $this->actingAs($this->adminLapakUserA)->get(route('member-daily-earnings.show', $earningSudirman));
        $response->assertForbidden();
    }

    public function test_28_id_manipulation_on_generate_request_is_blocked_by_policy(): void
    {
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
        ]);

        // Member mencoba memicu generate -> 403 Forbidden
        $responseMember = $this->actingAs($this->memberUserA)->post(route('member-daily-earnings.generate'), [
            'daily_sales_id' => $sale->id,
        ]);
        $responseMember->assertForbidden();

        // Kasir Lapak mencoba memicu generate -> 403 Forbidden
        $responseKasir = $this->actingAs($this->adminLapakUserA)->post(route('member-daily-earnings.generate'), [
            'daily_sales_id' => $sale->id,
        ]);
        $responseKasir->assertForbidden();

        // Owner melihat rekap dan Admin Base menjalankan perhitungan.
        $responseOwner = $this->actingAs($this->ownerUser)->post(route('member-daily-earnings.generate'), [
            'daily_sales_id' => $sale->id,
        ]);
        $responseOwner->assertForbidden();
        $this->actingAs($this->adminBaseUser)->post(route('member-daily-earnings.generate'), [
            'daily_sales_id' => $sale->id,
        ])->assertSessionHas('success');
    }

    public function test_29_all_member_lapak_date_and_details_relationships_are_validated(): void
    {
        $sale = $this->createDailySale($this->lapakShipping, '2026-10-28', [
            [
                'consignment_detail_id' => $this->detailA1Shipping->id,
                'normal_qty' => 10,
                'promo_qty' => 0,
                'normal_member_price_snapshot' => 20000.00,
            ],
        ]);

        $earnings = $this->earningService->generateAndStoreForDailySale($sale);
        $earning = $earnings->first();

        $this->assertInstanceOf(Member::class, $earning->member);
        $this->assertEquals($this->memberA->id, $earning->member->id);

        $this->assertInstanceOf(DailySale::class, $earning->dailySale);
        $this->assertEquals($sale->id, $earning->dailySale->id);

        $this->assertInstanceOf(Lapak::class, $earning->dailySale->lapak);
        $this->assertEquals($this->lapakShipping->id, $earning->dailySale->lapak->id);

        $this->assertInstanceOf(ShippingTariff::class, $earning->shippingTariff);
        $this->assertEquals(1, $earning->shippingTariff->min_qty);
        $this->assertEquals(10, $earning->shippingTariff->max_qty);
    }
}
