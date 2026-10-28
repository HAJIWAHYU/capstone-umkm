<?php

namespace Tests\Feature;

use App\Exceptions\IllegalReturnStatusException;
use App\Exceptions\ImmutableEarningException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\InvalidPaymentException;
use App\Exceptions\OutOfTariffRangeException;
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
use App\Models\ProductReturn;
use App\Models\ProductReturnDetail;
use App\Models\PromoRule;
use App\Models\Role;
use App\Models\ShippingTariff;
use App\Models\User;
use App\Services\PaymentService;
use App\Services\PricingService;
use App\Services\ReturnService;
use App\Services\ShippingService;
use App\Services\StockService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class DatabaseSchemaAndIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Seed master roles, tariffs, promos, and initial users
        $this->seed(DatabaseSeeder::class);
    }

    // 1. users.member_id nullable unique: multiple nulls allowed for non-members
    public function test_users_member_id_nullable_unique_allows_multiple_nulls_for_non_members(): void
    {
        $roleAdmin = Role::where('name', Role::ADMIN_BASE)->first();

        $user1 = User::create([
            'name' => 'Admin 1',
            'email' => 'admin1@test.com',
            'password' => bcrypt('secret'),
            'role_id' => $roleAdmin->id,
            'member_id' => null,
            'is_active' => true,
        ]);

        $user2 = User::create([
            'name' => 'Admin 2',
            'email' => 'admin2@test.com',
            'password' => bcrypt('secret'),
            'role_id' => $roleAdmin->id,
            'member_id' => null,
            'is_active' => true,
        ]);

        $this->assertDatabaseHas('users', ['id' => $user1->id, 'member_id' => null]);
        $this->assertDatabaseHas('users', ['id' => $user2->id, 'member_id' => null]);
    }

    // 2. users.member_id unique: duplicate member_id is rejected
    public function test_users_member_id_unique_prevents_duplicate_member_account(): void
    {
        $roleMember = Role::where('name', Role::MEMBER)->first();
        $member = Member::create([
            'member_code' => 'MBR-999',
            'name' => 'Member Test',
            'phone' => '0812999999',
            'address' => 'Jakarta',
            'is_active' => true,
        ]);

        User::create([
            'name' => 'Member User 1',
            'email' => 'mbr1@test.com',
            'password' => bcrypt('secret'),
            'role_id' => $roleMember->id,
            'member_id' => $member->id,
            'is_active' => true,
        ]);

        $this->expectException(QueryException::class);

        User::create([
            'name' => 'Member User 2',
            'email' => 'mbr2@test.com',
            'password' => bcrypt('secret'),
            'role_id' => $roleMember->id,
            'member_id' => $member->id,
            'is_active' => true,
        ]);
    }

    // 3. Public registration automatically sets role MEMBER and ignores privileged role inputs
    public function test_public_registration_cannot_assign_privileged_roles(): void
    {
        $ownerRole = Role::where('name', Role::OWNER)->first();

        $response = $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'attacker@test.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'role_id' => $ownerRole->id,
            'role' => 'OWNER',
        ]);

        $user = User::where('email', 'attacker@test.com')->first();
        $this->assertNotNull($user);
        $this->assertEquals(Role::MEMBER, $user->role->name);
        $this->assertNotEquals(Role::OWNER, $user->role->name);
    }

    // 4. Roles table contains all 4 required roles
    public function test_roles_table_contains_all_four_required_roles(): void
    {
        $roles = Role::pluck('name')->toArray();

        $this->assertContains(Role::OWNER, $roles);
        $this->assertContains(Role::ADMIN_BASE, $roles);
        $this->assertContains(Role::ADMIN_LAPAK, $roles);
        $this->assertContains(Role::MEMBER, $roles);
    }

    // 5. User role helper methods
    public function test_user_has_role_helper_methods(): void
    {
        $ownerRole = Role::where('name', Role::OWNER)->first();
        $ownerUser = User::make(['role_id' => $ownerRole->id]);
        $ownerUser->setRelation('role', $ownerRole);

        $this->assertTrue($ownerUser->isOwner());
        $this->assertFalse($ownerUser->isAdminBase());
        $this->assertFalse($ownerUser->isAdminLapak());
        $this->assertFalse($ownerUser->isMember());
        $this->assertTrue($ownerUser->hasRole(Role::OWNER));
        $this->assertTrue($ownerUser->hasRole([Role::OWNER, Role::ADMIN_BASE]));
    }

    // 6. Products belong to Member
    public function test_products_belong_to_member_and_enforces_relation(): void
    {
        $member = Member::first();
        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-001',
            'product_name' => 'Keripik Tempe',
            'member_price' => 13000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        $this->assertEquals($member->id, $product->member->id);
        $this->assertCount(1, $member->products);
        $this->assertEquals(15000.0, $product->normal_selling_price);
    }

    // 7. daily_sales unique per lapak and sale_date
    public function test_daily_sales_unique_per_lapak_and_date(): void
    {
        $lapak = Lapak::create(['lapak_name' => 'Lapak Barat', 'use_shipping' => true, 'is_active' => true]);
        $user = User::first();

        DailySale::create([
            'sale_date' => '2026-10-28',
            'lapak_id' => $lapak->id,
            'recorded_by_user_id' => $user->id,
        ]);

        $this->expectException(QueryException::class);

        DailySale::create([
            'sale_date' => '2026-10-28',
            'lapak_id' => $lapak->id,
            'recorded_by_user_id' => $user->id,
        ]);
    }

    // 8. daily_sales_detail unique per (daily_sales_id, consignment_detail_id)
    public function test_daily_sales_detail_unique_per_consignment_detail(): void
    {
        $member = Member::first();
        $lapak = Lapak::create(['lapak_name' => 'Lapak Timur', 'use_shipping' => true, 'is_active' => true]);
        $user = User::first();

        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-002',
            'product_name' => 'Keripik Singkong',
            'member_price' => 10000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        $consignment = Consignment::create([
            'consignment_number' => 'CSG-001',
            'member_id' => $member->id,
            'consignment_date' => '2026-10-28',
            'received_by_user_id' => $user->id,
        ]);

        $consignmentDetail = ConsignmentDetail::create([
            'consignment_id' => $consignment->id,
            'product_id' => $product->id,
            'lapak_id' => $lapak->id,
            'quantity' => 50,
            'member_price_snapshot' => 10000,
            'owner_fee_snapshot' => 2000,
            'selling_price_snapshot' => 12000,
        ]);

        $dailySale = DailySale::create([
            'sale_date' => '2026-10-28',
            'lapak_id' => $lapak->id,
            'recorded_by_user_id' => $user->id,
        ]);

        DailySaleDetail::create([
            'daily_sales_id' => $dailySale->id,
            'consignment_detail_id' => $consignmentDetail->id,
            'normal_qty' => 10,
            'promo_qty' => 0,
            'normal_member_price_snapshot' => 10000,
            'normal_owner_fee_snapshot' => 2000,
            'normal_selling_price_snapshot' => 12000,
            'promo_member_price_snapshot' => 0,
            'promo_owner_fee_snapshot' => 0,
            'promo_selling_price_snapshot' => 0,
        ]);

        $this->expectException(QueryException::class);

        // Duplikat alokasi consignment_detail_id pada penjualan harian yang sama harus ditolak
        DailySaleDetail::create([
            'daily_sales_id' => $dailySale->id,
            'consignment_detail_id' => $consignmentDetail->id,
            'normal_qty' => 5,
            'promo_qty' => 0,
            'normal_member_price_snapshot' => 10000,
            'normal_owner_fee_snapshot' => 2000,
            'normal_selling_price_snapshot' => 12000,
            'promo_member_price_snapshot' => 0,
            'promo_owner_fee_snapshot' => 0,
            'promo_selling_price_snapshot' => 0,
        ]);
    }

    // 9. Shipping tariff exact match for all 5 tiers
    public function test_shipping_tariff_exact_match_for_all_tiers(): void
    {
        $lapak = Lapak::create(['lapak_name' => 'Lapak Ongkir', 'use_shipping' => true, 'is_active' => true]);
        $service = new ShippingService();

        $this->assertEquals(5000.0, $service->calculateFee($lapak, 5)['fee']);
        $this->assertEquals(5000.0, $service->calculateFee($lapak, 10)['fee']);
        $this->assertEquals(10000.0, $service->calculateFee($lapak, 15)['fee']);
        $this->assertEquals(15000.0, $service->calculateFee($lapak, 30)['fee']);
        $this->assertEquals(20000.0, $service->calculateFee($lapak, 75)['fee']);
        $this->assertEquals(30000.0, $service->calculateFee($lapak, 110)['fee']);
    }

    // 10. Shipping tariff rejects > 110 pcs without creating new tariff
    public function test_shipping_tariff_rejects_greater_than_110_pcs_without_creating_new_tariff(): void
    {
        $lapak = Lapak::create(['lapak_name' => 'Lapak Ongkir 2', 'use_shipping' => true, 'is_active' => true]);
        $service = new ShippingService();

        $initialTariffCount = ShippingTariff::count();

        $this->expectException(OutOfTariffRangeException::class);

        try {
            $service->calculateFee($lapak, 111);
        } finally {
            $this->assertEquals($initialTariffCount, ShippingTariff::count());
        }
    }

    // 11. Shipping tariff is Rp0 for lapak with use_shipping = false
    public function test_shipping_tariff_zero_for_non_shipping_lapak(): void
    {
        $lapak = Lapak::create(['lapak_name' => 'Lapak Non-Ongkir', 'use_shipping' => false, 'is_active' => true]);
        $service = new ShippingService();

        $result = $service->calculateFee($lapak, 80);
        $this->assertEquals(0.0, $result['fee']);
        $this->assertNull($result['tariff_id']);
    }

    // Helper: Buat setup consignment dasar untuk pengujian stok & retur
    protected function createSampleConsignment(int $qty = 50): array
    {
        $member = Member::first();
        $lapak = Lapak::create(['lapak_name' => 'Lapak Sample ' . uniqid(), 'use_shipping' => true, 'is_active' => true]);
        $user = User::first();

        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-' . uniqid(),
            'product_name' => 'Kue Kering',
            'member_price' => 17000,
            'default_owner_fee' => 3000,
            'is_active' => true,
        ]);

        $consignment = Consignment::create([
            'consignment_number' => 'CSG-' . uniqid(),
            'member_id' => $member->id,
            'consignment_date' => '2026-10-28',
            'received_by_user_id' => $user->id,
        ]);

        $detail = ConsignmentDetail::create([
            'consignment_id' => $consignment->id,
            'product_id' => $product->id,
            'lapak_id' => $lapak->id,
            'quantity' => $qty,
            'member_price_snapshot' => $product->member_price,
            'owner_fee_snapshot' => $product->default_owner_fee,
            'selling_price_snapshot' => $product->normal_selling_price,
        ]);

        return compact('member', 'lapak', 'user', 'product', 'consignment', 'detail');
    }

    // 12. Stock calculation formula: quantity_in - sold - active returns
    public function test_stock_service_calculates_available_stock_with_sales_and_returns(): void
    {
        $setup = $this->createSampleConsignment(50);
        $detail = $setup['detail'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        // Terjual 15 (10 normal, 5 promo)
        $dailySale = DailySale::create([
            'sale_date' => '2026-10-28',
            'lapak_id' => $lapak->id,
            'recorded_by_user_id' => $user->id,
        ]);

        DailySaleDetail::create([
            'daily_sales_id' => $dailySale->id,
            'consignment_detail_id' => $detail->id,
            'normal_qty' => 10,
            'promo_qty' => 5,
            'normal_member_price_snapshot' => 17000,
            'normal_owner_fee_snapshot' => 3000,
            'normal_selling_price_snapshot' => 20000,
            'promo_member_price_snapshot' => 16000,
            'promo_owner_fee_snapshot' => 2000,
            'promo_selling_price_snapshot' => 18000,
        ]);

        $stockService = new StockService();
        $this->assertEquals(35, $stockService->getAvailableStock($detail));
    }

    // 13. Available stock decreases when return status is DIAJUKAN_LAPAK
    public function test_stock_available_decreases_when_return_is_diajukan(): void
    {
        $setup = $this->createSampleConsignment(50);
        $detail = $setup['detail'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $ret = ProductReturn::create([
            'return_number' => 'RET-001',
            'return_date' => '2026-10-28',
            'lapak_id' => $lapak->id,
            'recorded_by_user_id' => $user->id,
            'status' => ProductReturn::STATUS_DIAJUKAN_LAPAK,
        ]);

        ProductReturnDetail::create([
            'return_id' => $ret->id,
            'consignment_detail_id' => $detail->id,
            'quantity' => 10,
            'reason' => 'Rusak',
        ]);

        $stockService = new StockService();
        $this->assertEquals(40, $stockService->getAvailableStock($detail));
    }

    // 14. Stock restored when return is DIBATALKAN
    public function test_stock_available_restored_when_return_is_dibatalkan(): void
    {
        $setup = $this->createSampleConsignment(50);
        $detail = $setup['detail'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $ret = ProductReturn::create([
            'return_number' => 'RET-002',
            'return_date' => '2026-10-28',
            'lapak_id' => $lapak->id,
            'recorded_by_user_id' => $user->id,
            'status' => ProductReturn::STATUS_DIAJUKAN_LAPAK,
        ]);

        ProductReturnDetail::create([
            'return_id' => $ret->id,
            'consignment_detail_id' => $detail->id,
            'quantity' => 10,
            'reason' => 'Salah catat',
        ]);

        $stockService = new StockService();
        $this->assertEquals(40, $stockService->getAvailableStock($detail));

        // Batalkan retur
        $ret->update(['status' => ProductReturn::STATUS_DIBATALKAN]);
        $this->assertEquals(50, $stockService->getAvailableStock($detail));
    }

    // 15. Stock service throws exception when selling more than available stock
    public function test_stock_service_throws_exception_when_selling_more_than_available(): void
    {
        $setup = $this->createSampleConsignment(20);
        $detail = $setup['detail'];

        $stockService = new StockService();

        $this->expectException(InsufficientStockException::class);
        $stockService->assertStockAvailable($detail, 25);
    }

    // 16. Stock service throws exception when returning more than available stock
    public function test_stock_service_throws_exception_when_returning_more_than_available(): void
    {
        $setup = $this->createSampleConsignment(20);
        $detail = $setup['detail'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $returnService = new ReturnService(new StockService());

        $this->expectException(InsufficientStockException::class);

        $returnService->createReturn(
            $lapak->id,
            $user->id,
            '2026-10-28',
            [
                ['consignment_detail_id' => $detail->id, 'quantity' => 25, 'reason' => 'Basi'],
            ]
        );
    }

    // 17. Stock service validates lapak and product-member integrity
    public function test_stock_service_validates_lapak_and_product_member_integrity(): void
    {
        $setup = $this->createSampleConsignment(20);
        $detail = $setup['detail'];

        $stockService = new StockService();

        // Target lapak salah
        $this->expectException(InvalidArgumentException::class);
        $stockService->validateConsignmentIntegrity($detail, 999999);
    }

    // 18. Return state machine: DIAJUKAN_LAPAK -> DITERIMA_BASE is allowed
    public function test_return_service_allows_diajukan_to_diterima_base(): void
    {
        $setup = $this->createSampleConsignment(20);
        $detail = $setup['detail'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $returnService = new ReturnService(new StockService());
        $ret = $returnService->createReturn(
            $lapak->id,
            $user->id,
            '2026-10-28',
            [['consignment_detail_id' => $detail->id, 'quantity' => 5, 'reason' => 'Kadaluarsa']]
        );

        $updated = $returnService->updateStatus($ret->id, ProductReturn::STATUS_DITERIMA_BASE);
        $this->assertEquals(ProductReturn::STATUS_DITERIMA_BASE, $updated->status);
    }

    // 19. Return state machine: DIAJUKAN_LAPAK -> DIBATALKAN is allowed
    public function test_return_service_allows_diajukan_to_dibatalkan(): void
    {
        $setup = $this->createSampleConsignment(20);
        $detail = $setup['detail'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $returnService = new ReturnService(new StockService());
        $ret = $returnService->createReturn(
            $lapak->id,
            $user->id,
            '2026-10-28',
            [['consignment_detail_id' => $detail->id, 'quantity' => 5, 'reason' => 'Salah input']]
        );

        $updated = $returnService->updateStatus($ret->id, ProductReturn::STATUS_DIBATALKAN);
        $this->assertEquals(ProductReturn::STATUS_DIBATALKAN, $updated->status);
    }

    // 20. Return state machine: DITERIMA_BASE -> SELESAI is allowed
    public function test_return_service_allows_diterima_base_to_selesai(): void
    {
        $setup = $this->createSampleConsignment(20);
        $detail = $setup['detail'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $returnService = new ReturnService(new StockService());
        $ret = $returnService->createReturn(
            $lapak->id,
            $user->id,
            '2026-10-28',
            [['consignment_detail_id' => $detail->id, 'quantity' => 5, 'reason' => 'Rusak']]
        );

        $returnService->updateStatus($ret->id, ProductReturn::STATUS_DITERIMA_BASE);
        $finished = $returnService->updateStatus($ret->id, ProductReturn::STATUS_SELESAI);

        $this->assertEquals(ProductReturn::STATUS_SELESAI, $finished->status);
    }

    // 21. Return state machine: DITERIMA_BASE -> DIBATALKAN is strictly forbidden
    public function test_return_service_rejects_diterima_base_to_dibatalkan(): void
    {
        $setup = $this->createSampleConsignment(20);
        $detail = $setup['detail'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $returnService = new ReturnService(new StockService());
        $ret = $returnService->createReturn(
            $lapak->id,
            $user->id,
            '2026-10-28',
            [['consignment_detail_id' => $detail->id, 'quantity' => 5, 'reason' => 'Rusak']]
        );

        $returnService->updateStatus($ret->id, ProductReturn::STATUS_DITERIMA_BASE);

        $this->expectException(IllegalReturnStatusException::class);
        $returnService->updateStatus($ret->id, ProductReturn::STATUS_DIBATALKAN);
    }

    // 22. Return state machine: SELESAI cannot transition further
    public function test_return_service_rejects_transition_from_terminal_states(): void
    {
        $setup = $this->createSampleConsignment(20);
        $detail = $setup['detail'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $returnService = new ReturnService(new StockService());
        $ret = $returnService->createReturn(
            $lapak->id,
            $user->id,
            '2026-10-28',
            [['consignment_detail_id' => $detail->id, 'quantity' => 5, 'reason' => 'Rusak']]
        );

        $returnService->updateStatus($ret->id, ProductReturn::STATUS_DITERIMA_BASE);
        $returnService->updateStatus($ret->id, ProductReturn::STATUS_SELESAI);

        $this->expectException(IllegalReturnStatusException::class);
        $returnService->updateStatus($ret->id, ProductReturn::STATUS_DIBATALKAN);
    }

    // 23. Pricing service: calculate promo price based on reductions
    public function test_pricing_service_calculates_promo_price_with_reductions(): void
    {
        $member = Member::first();
        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-PRM-1',
            'product_name' => 'Produk Promo 1',
            'member_price' => 13000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        $rule = PromoRule::create([
            'rule_name' => 'Diskon 2000 Total',
            'member_reduction' => 1000.00,
            'owner_fee_reduction' => 1000.00,
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'is_active' => true,
        ]);

        $pricingService = new PricingService();
        $promoPrice = $pricingService->calculatePromoPrice($product, $rule, '2026-10-28');

        // Normal Rp15.000 (member 13000 + fee 2000) - (1000 + 1000) = Rp13.000
        $this->assertEquals($product->normal_selling_price - 2000.00, $promoPrice);
    }

    // 24. Pricing service: calculate promo breakdown for member and lapak
    public function test_pricing_service_calculates_promo_breakdown(): void
    {
        $member = Member::first();
        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-PRM-2',
            'product_name' => 'Produk Promo 2',
            'member_price' => 13000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        $rule = PromoRule::create([
            'rule_name' => 'Bagi Beban Diskon',
            'member_reduction' => 1000.00,
            'owner_fee_reduction' => 1000.00,
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'is_active' => true,
        ]);

        $pricingService = new PricingService();
        $breakdown = $pricingService->calculatePromoBreakdown($product, $rule);

        $this->assertEquals(13000.00, $breakdown['normal_member_price_snapshot']);
        $this->assertEquals(2000.00, $breakdown['normal_owner_fee_snapshot']);
        $this->assertEquals(15000.00, $breakdown['normal_selling_price_snapshot']);
        $this->assertEquals(12000.00, $breakdown['promo_member_price_snapshot']);
        $this->assertEquals(1000.00, $breakdown['promo_owner_fee_snapshot']);
        $this->assertEquals(13000.00, $breakdown['promo_selling_price_snapshot']);
    }

    // 25. Pricing service: calculate daily sale snapshot with normal & promo
    public function test_pricing_service_calculates_daily_sale_detail_snapshot(): void
    {
        $member = Member::first();
        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-PRM-3',
            'product_name' => 'Produk Promo 3',
            'member_price' => 13000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        $rule = PromoRule::create([
            'rule_name' => 'Bagi Beban Diskon',
            'member_reduction' => 1000.00,
            'owner_fee_reduction' => 1000.00,
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'is_active' => true,
        ]);

        $pricingService = new PricingService();

        // 10 normal, 5 promo
        $detail = $pricingService->calculateDailySaleDetail($product, 10, 5, $rule);

        // Member: 10 * 13000 + 5 * 12000 = 130000 + 60000 = 190000
        // Lapak: 10 * 2000 + 5 * 1000 = 20000 + 5000 = 25000
        $this->assertEquals(190000.00, $detail['subtotal_member']);
        $this->assertEquals(25000.00, $detail['subtotal_lapak']);
    }

    // 26. Pricing service rejects promo outside date range or inactive
    public function test_pricing_service_rejects_promo_outside_date_range_or_inactive(): void
    {
        $member = Member::first();
        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-PRM-4',
            'product_name' => 'Produk Promo 4',
            'member_price' => 13000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        $rule = PromoRule::create([
            'rule_name' => 'Promo Expired',
            'member_reduction' => 1000.00,
            'owner_fee_reduction' => 1000.00,
            'start_date' => '2026-01-01',
            'end_date' => '2026-05-01',
            'is_active' => true,
        ]);

        $pricingService = new PricingService();

        $this->expectException(InvalidArgumentException::class);
        $pricingService->calculatePromoPrice($product, $rule, '2026-10-28');
    }

    // 27. Pricing service rejects negative price
    public function test_pricing_service_rejects_negative_price(): void
    {
        $member = Member::first();
        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-ERR-NEG',
            'product_name' => 'Produk Negatif',
            'member_price' => -5000,
            'default_owner_fee' => 1000,
            'is_active' => true,
        ]);

        $pricingService = new PricingService();

        $this->expectException(InvalidArgumentException::class);
        $pricingService->calculateDailySaleDetail($product, 5, 0);
    }

    // 28. member_daily_earnings unique per (member_id, daily_sales_id)
    public function test_member_daily_earning_unique_per_member_and_daily_sale(): void
    {
        $setup = $this->createSampleConsignment(30);
        $member = $setup['member'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $dailySale = DailySale::create([
            'sale_date' => '2026-10-28',
            'lapak_id' => $lapak->id,
            'recorded_by_user_id' => $user->id,
        ]);

        MemberDailyEarning::create([
            'member_id' => $member->id,
            'daily_sales_id' => $dailySale->id,
            'shipping_tariff_id' => null,
            'total_qty' => 10,
            'gross_earning' => 100000,
            'shipping_fee' => 0,
            'net_earning' => 100000,
            'payment_status' => MemberDailyEarning::STATUS_BELUM_DIBAYAR,
            'calculated_at' => now(),
        ]);

        $this->expectException(QueryException::class);

        MemberDailyEarning::create([
            'member_id' => $member->id,
            'daily_sales_id' => $dailySale->id,
            'shipping_tariff_id' => null,
            'total_qty' => 10,
            'gross_earning' => 100000,
            'shipping_fee' => 0,
            'net_earning' => 100000,
            'payment_status' => MemberDailyEarning::STATUS_BELUM_DIBAYAR,
            'calculated_at' => now(),
        ]);
    }

    // 29. Payment service processes batch payment atomically
    public function test_payment_service_processes_batch_payment_atomically(): void
    {
        $setup = $this->createSampleConsignment(30);
        $member = $setup['member'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $ds1 = DailySale::create(['sale_date' => '2026-10-27', 'lapak_id' => $lapak->id, 'recorded_by_user_id' => $user->id]);
        $ds2 = DailySale::create(['sale_date' => '2026-10-28', 'lapak_id' => $lapak->id, 'recorded_by_user_id' => $user->id]);

        $e1 = MemberDailyEarning::create([
            'member_id' => $member->id,
            'daily_sales_id' => $ds1->id,
            'total_qty' => 10,
            'gross_earning' => 150000,
            'shipping_fee' => 5000,
            'net_earning' => 145000,
            'payment_status' => MemberDailyEarning::STATUS_BELUM_DIBAYAR,
            'calculated_at' => now(),
        ]);

        $e2 = MemberDailyEarning::create([
            'member_id' => $member->id,
            'daily_sales_id' => $ds2->id,
            'total_qty' => 20,
            'gross_earning' => 250000,
            'shipping_fee' => 10000,
            'net_earning' => 240000,
            'payment_status' => MemberDailyEarning::STATUS_BELUM_DIBAYAR,
            'calculated_at' => now(),
        ]);

        $paymentService = new PaymentService();
        $payment = $paymentService->processPayment(
            $user->id,
            $member->id,
            [$e1->id, $e2->id],
            '2026-10-28',
            'TRANSFER',
            'Pembayaran tuntas 2 hari'
        );

        $this->assertEquals(385000.0, (float) $payment->total_amount);
        $this->assertEquals(MemberDailyEarning::STATUS_SUDAH_DIBAYAR, $e1->fresh()->payment_status);
        $this->assertEquals(MemberDailyEarning::STATUS_SUDAH_DIBAYAR, $e2->fresh()->payment_status);
        $this->assertCount(2, $payment->details);
    }

    // 30. Payment service rejects empty or non-existent earnings
    public function test_payment_service_rejects_empty_or_nonexistent_earnings(): void
    {
        $member = Member::first();
        $user = User::first();
        $paymentService = new PaymentService();

        $this->expectException(InvalidPaymentException::class);
        $paymentService->processPayment($user->id, $member->id, [], '2026-10-28');
    }

    // 31. Payment service rejects cross-member earnings
    public function test_payment_service_rejects_cross_member_earnings(): void
    {
        $setup = $this->createSampleConsignment(30);
        $member1 = $setup['member'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $member2 = Member::create([
            'member_code' => 'MBR-998',
            'name' => 'Member Lain',
            'phone' => '0812999998',
            'address' => 'Bandung',
            'is_active' => true,
        ]);

        $ds = DailySale::create(['sale_date' => '2026-10-28', 'lapak_id' => $lapak->id, 'recorded_by_user_id' => $user->id]);

        $e1 = MemberDailyEarning::create([
            'member_id' => $member1->id,
            'daily_sales_id' => $ds->id,
            'total_qty' => 10,
            'gross_earning' => 100000,
            'shipping_fee' => 0,
            'net_earning' => 100000,
            'payment_status' => MemberDailyEarning::STATUS_BELUM_DIBAYAR,
            'calculated_at' => now(),
        ]);

        $paymentService = new PaymentService();

        // Mencoba bayar earning milik member1 dengan target akun member2
        $this->expectException(InvalidPaymentException::class);
        $paymentService->processPayment($user->id, $member2->id, [$e1->id], '2026-10-28');
    }

    // 32. Payment service rejects already paid earnings
    public function test_payment_service_rejects_already_paid_earnings(): void
    {
        $setup = $this->createSampleConsignment(30);
        $member = $setup['member'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $ds = DailySale::create(['sale_date' => '2026-10-28', 'lapak_id' => $lapak->id, 'recorded_by_user_id' => $user->id]);

        $earning = MemberDailyEarning::create([
            'member_id' => $member->id,
            'daily_sales_id' => $ds->id,
            'total_qty' => 10,
            'gross_earning' => 100000,
            'shipping_fee' => 0,
            'net_earning' => 100000,
            'payment_status' => MemberDailyEarning::STATUS_SUDAH_DIBAYAR,
            'calculated_at' => now(),
        ]);

        $paymentService = new PaymentService();

        $this->expectException(InvalidPaymentException::class);
        $paymentService->processPayment($user->id, $member->id, [$earning->id], '2026-10-28');
    }

    // 33. payment_details unique constraint on member_daily_earning_id
    public function test_payment_detail_unique_constraint_prevents_double_payment(): void
    {
        $setup = $this->createSampleConsignment(30);
        $member = $setup['member'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $ds = DailySale::create(['sale_date' => '2026-10-28', 'lapak_id' => $lapak->id, 'recorded_by_user_id' => $user->id]);

        $earning = MemberDailyEarning::create([
            'member_id' => $member->id,
            'daily_sales_id' => $ds->id,
            'total_qty' => 10,
            'gross_earning' => 100000,
            'shipping_fee' => 0,
            'net_earning' => 100000,
            'payment_status' => MemberDailyEarning::STATUS_BELUM_DIBAYAR,
            'calculated_at' => now(),
        ]);

        $payment1 = Payment::create([
            'payment_number' => 'PAY-001',
            'payment_date' => '2026-10-28',
            'member_id' => $member->id,
            'processed_by_user_id' => $user->id,
            'total_amount' => 100000,
            'payment_method' => 'TRANSFER',
        ]);

        PaymentDetail::create([
            'payment_id' => $payment1->id,
            'member_daily_earning_id' => $earning->id,
            'amount_paid' => 100000,
        ]);

        $payment2 = Payment::create([
            'payment_number' => 'PAY-002',
            'payment_date' => '2026-10-28',
            'member_id' => $member->id,
            'processed_by_user_id' => $user->id,
            'total_amount' => 100000,
            'payment_method' => 'TRANSFER',
        ]);

        $this->expectException(QueryException::class);

        // Harus gagal di tingkat database karena unique('member_daily_earning_id')
        PaymentDetail::create([
            'payment_id' => $payment2->id,
            'member_daily_earning_id' => $earning->id,
            'amount_paid' => 100000,
        ]);
    }

    // 34. Seeder is idempotent and runs cleanly multiple times
    public function test_seeder_is_idempotent_and_creates_all_initial_data(): void
    {
        $initialRolesCount = Role::count();
        $initialTariffsCount = ShippingTariff::count();
        $initialUsersCount = User::count();

        // Jalankan seeder kedua kali
        $this->seed(DatabaseSeeder::class);

        $this->assertEquals($initialRolesCount, Role::count());
        $this->assertEquals($initialTariffsCount, ShippingTariff::count());
        $this->assertEquals($initialUsersCount, User::count());
    }

    // 35. Bagian A: Paid earning cannot be modified (throws ImmutableEarningException)
    public function test_paid_earning_cannot_be_modified_or_updated(): void
    {
        $setup = $this->createSampleConsignment(30);
        $member = $setup['member'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $ds = DailySale::create(['sale_date' => '2026-10-28', 'lapak_id' => $lapak->id, 'recorded_by_user_id' => $user->id]);
        $earning = MemberDailyEarning::create([
            'member_id' => $member->id,
            'daily_sales_id' => $ds->id,
            'total_qty' => 10,
            'gross_earning' => 100000,
            'shipping_fee' => 0,
            'net_earning' => 100000,
            'payment_status' => MemberDailyEarning::STATUS_SUDAH_DIBAYAR,
            'calculated_at' => now(),
        ]);

        $this->expectException(ImmutableEarningException::class);
        $earning->update(['net_earning' => 50000.00]);
    }

    // 36. Bagian A: Paid earning cannot be deleted
    public function test_paid_earning_cannot_be_deleted(): void
    {
        $setup = $this->createSampleConsignment(30);
        $member = $setup['member'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $ds = DailySale::create(['sale_date' => '2026-10-28', 'lapak_id' => $lapak->id, 'recorded_by_user_id' => $user->id]);
        $earning = MemberDailyEarning::create([
            'member_id' => $member->id,
            'daily_sales_id' => $ds->id,
            'total_qty' => 10,
            'gross_earning' => 100000,
            'shipping_fee' => 0,
            'net_earning' => 100000,
            'payment_status' => MemberDailyEarning::STATUS_SUDAH_DIBAYAR,
            'calculated_at' => now(),
        ]);

        $this->expectException(ImmutableEarningException::class);
        $earning->delete();
    }

    // 37. Bagian A: Unpaid earning can legitimately transition to paid
    public function test_unpaid_earning_can_transition_to_paid_without_exception(): void
    {
        $setup = $this->createSampleConsignment(30);
        $member = $setup['member'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $ds = DailySale::create(['sale_date' => '2026-10-28', 'lapak_id' => $lapak->id, 'recorded_by_user_id' => $user->id]);
        $earning = MemberDailyEarning::create([
            'member_id' => $member->id,
            'daily_sales_id' => $ds->id,
            'total_qty' => 10,
            'gross_earning' => 100000,
            'shipping_fee' => 0,
            'net_earning' => 100000,
            'payment_status' => MemberDailyEarning::STATUS_BELUM_DIBAYAR,
            'calculated_at' => now(),
        ]);

        $earning->update(['payment_status' => MemberDailyEarning::STATUS_SUDAH_DIBAYAR]);
        $this->assertEquals(MemberDailyEarning::STATUS_SUDAH_DIBAYAR, $earning->fresh()->payment_status);
    }

    // 38. Bagian B: Pricing service rejects zero member price
    public function test_pricing_service_rejects_zero_member_price(): void
    {
        $member = Member::first();
        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-ZERO-MBR',
            'product_name' => 'Produk Nol',
            'member_price' => 0.00,
            'default_owner_fee' => 2000.00,
            'is_active' => true,
        ]);

        $pricingService = new PricingService();

        $this->expectException(InvalidArgumentException::class);
        $pricingService->calculateDailySaleDetail($product, 5, 0);
    }

    // 39. Bagian B: Pricing service rejects negative owner fee
    public function test_pricing_service_rejects_negative_owner_fee(): void
    {
        $member = Member::first();
        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-NEG-FEE',
            'product_name' => 'Produk Fee Negatif',
            'member_price' => 15000.00,
            'default_owner_fee' => -1000.00,
            'is_active' => true,
        ]);

        $pricingService = new PricingService();

        $this->expectException(InvalidArgumentException::class);
        $pricingService->calculateDailySaleDetail($product, 5, 0);
    }

    // 40. Bagian B: Zero promo qty produces null promo_rule_id and zero promo snapshots
    public function test_pricing_service_zero_promo_qty_produces_null_rule_and_zero_snapshots(): void
    {
        $member = Member::first();
        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-ZERO-PRM-QTY',
            'product_name' => 'Produk Tanpa Promo',
            'member_price' => 12000.00,
            'default_owner_fee' => 2000.00,
            'is_active' => true,
        ]);

        $pricingService = new PricingService();
        $detail = $pricingService->calculateDailySaleDetail($product, 10, 0);

        $this->assertNull($detail['promo_rule_id']);
        $this->assertEquals(0.00, $detail['promo_member_price_snapshot']);
        $this->assertEquals(0.00, $detail['promo_owner_fee_snapshot']);
        $this->assertEquals(0.00, $detail['promo_selling_price_snapshot']);
        $this->assertEquals(120000.00, $detail['subtotal_member']);
        $this->assertEquals(20000.00, $detail['subtotal_lapak']);
    }

    // 41. Bagian B: Positive promo qty requires promo rule
    public function test_pricing_service_positive_promo_qty_requires_active_promo_rule(): void
    {
        $member = Member::first();
        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-REQ-PRM-RULE',
            'product_name' => 'Produk Butuh Rule',
            'member_price' => 12000.00,
            'default_owner_fee' => 2000.00,
            'is_active' => true,
        ]);

        $pricingService = new PricingService();

        $this->expectException(InvalidArgumentException::class);
        $pricingService->calculateDailySaleDetail($product, 5, 5, null);
    }

    // 42. Bagian B: Positive promo qty rejects inactive promo rule
    public function test_pricing_service_positive_promo_qty_rejects_inactive_promo_rule(): void
    {
        $member = Member::first();
        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-INACTIVE-PRM',
            'product_name' => 'Produk Promo Nonaktif',
            'member_price' => 12000.00,
            'default_owner_fee' => 2000.00,
            'is_active' => true,
        ]);

        $rule = PromoRule::create([
            'rule_name' => 'Promo Mati',
            'member_reduction' => 500,
            'owner_fee_reduction' => 500,
            'start_date' => '2026-01-01',
            'end_date' => '2026-12-31',
            'is_active' => false,
        ]);

        $pricingService = new PricingService();

        $this->expectException(InvalidArgumentException::class);
        $pricingService->calculateDailySaleDetail($product, 5, 5, $rule);
    }

    // 43. Bagian B: Positive promo qty rejects out-of-date promo rule
    public function test_pricing_service_positive_promo_qty_rejects_out_of_date_promo(): void
    {
        $member = Member::first();
        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-OUTOFDATE-PRM',
            'product_name' => 'Produk Promo Lewat Waktu',
            'member_price' => 12000.00,
            'default_owner_fee' => 2000.00,
            'is_active' => true,
        ]);

        $rule = PromoRule::create([
            'rule_name' => 'Promo Kadaluarsa',
            'member_reduction' => 500,
            'owner_fee_reduction' => 500,
            'start_date' => '2026-01-01',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);

        $pricingService = new PricingService();

        $this->expectException(InvalidArgumentException::class);
        $pricingService->calculateDailySaleDetail($product, 5, 5, $rule, '2026-10-28');
    }

    // 44. Bagian C: Shipping service ignores inactive tariffs
    public function test_shipping_service_ignores_inactive_tariffs(): void
    {
        // Nonaktifkan semua tarif 1-10
        ShippingTariff::where('min_qty', 1)->where('max_qty', 10)->update(['is_active' => false]);

        $lapak = Lapak::create(['lapak_name' => 'Lapak Ongkir Uji', 'use_shipping' => true, 'is_active' => true]);
        $service = new ShippingService();

        // Tidak boleh mengambil tarif nonaktif sebagai fallback
        $this->expectException(OutOfTariffRangeException::class);
        $service->calculateFee($lapak, 5);
    }

    // 45. Bagian C: Shipping service detects and rejects ambiguous overlapping active tariffs
    public function test_shipping_service_detects_and_rejects_ambiguous_overlapping_active_tariffs(): void
    {
        // Buat tarif kedua yang bertabrakan dengan tier 1-10
        ShippingTariff::create([
            'min_qty' => 1,
            'max_qty' => 10,
            'shipping_fee' => 7500.00,
            'is_active' => true,
        ]);

        $lapak = Lapak::create(['lapak_name' => 'Lapak Ongkir Ambigu', 'use_shipping' => true, 'is_active' => true]);
        $service = new ShippingService();

        $this->expectException(InvalidArgumentException::class);
        $service->calculateFee($lapak, 5);
    }

    // 46. Bagian C: Shipping service respects tariff effective date range
    public function test_shipping_service_respects_tariff_effective_date_range(): void
    {
        // Update tarif 1-10 menjadi berlaku hanya di masa depan
        ShippingTariff::where('min_qty', 1)->where('max_qty', 10)->update([
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-30',
            'is_active' => true,
        ]);

        $lapak = Lapak::create(['lapak_name' => 'Lapak Ongkir Tanggal', 'use_shipping' => true, 'is_active' => true]);
        $service = new ShippingService();

        // Transaksi tanggal 2026-10-28 harus menolak karena di luar tanggal berlaku
        $this->expectException(OutOfTariffRangeException::class);
        $service->calculateFee($lapak, 5, '2026-10-28');
    }

    // 47. Bagian D: Batch payment rolls back completely on midway failure
    public function test_payment_batch_rolls_back_completely_on_midway_failure(): void
    {
        $setup = $this->createSampleConsignment(50);
        $member = $setup['member'];
        $lapak = $setup['lapak'];
        $user = $setup['user'];

        $ds1 = DailySale::create(['sale_date' => '2026-10-26', 'lapak_id' => $lapak->id, 'recorded_by_user_id' => $user->id]);
        $ds2 = DailySale::create(['sale_date' => '2026-10-27', 'lapak_id' => $lapak->id, 'recorded_by_user_id' => $user->id]);
        $ds3 = DailySale::create(['sale_date' => '2026-10-28', 'lapak_id' => $lapak->id, 'recorded_by_user_id' => $user->id]);

        $e1 = MemberDailyEarning::create([
            'member_id' => $member->id,
            'daily_sales_id' => $ds1->id,
            'total_qty' => 10,
            'gross_earning' => 100000,
            'shipping_fee' => 0,
            'net_earning' => 100000,
            'payment_status' => MemberDailyEarning::STATUS_BELUM_DIBAYAR,
            'calculated_at' => now(),
        ]);

        $e2 = MemberDailyEarning::create([
            'member_id' => $member->id,
            'daily_sales_id' => $ds2->id,
            'total_qty' => 10,
            'gross_earning' => 100000,
            'shipping_fee' => 0,
            'net_earning' => 100000,
            // Buat e2 SUDAH_DIBAYAR agar memicu validasi error di loop PaymentService
            'payment_status' => MemberDailyEarning::STATUS_SUDAH_DIBAYAR,
            'calculated_at' => now(),
        ]);

        $e3 = MemberDailyEarning::create([
            'member_id' => $member->id,
            'daily_sales_id' => $ds3->id,
            'total_qty' => 10,
            'gross_earning' => 100000,
            'shipping_fee' => 0,
            'net_earning' => 100000,
            'payment_status' => MemberDailyEarning::STATUS_BELUM_DIBAYAR,
            'calculated_at' => now(),
        ]);

        $initialPaymentCount = Payment::count();
        $initialPaymentDetailCount = PaymentDetail::count();

        $paymentService = new PaymentService();

        try {
            $paymentService->processPayment($user->id, $member->id, [$e1->id, $e2->id, $e3->id], '2026-10-28');
            $this->fail("Eksekusi batch seharusnya gagal karena e2 sudah berstatus SUDAH_DIBAYAR.");
        } catch (InvalidPaymentException $e) {
            // Verifikasi rollback penuh secara deterministik:
            // 1. Tidak ada header pembayaran yang dibuat
            $this->assertEquals($initialPaymentCount, Payment::count());
            // 2. Tidak ada detail pembayaran yang tersimpan
            $this->assertEquals($initialPaymentDetailCount, PaymentDetail::count());
            // 3. Status e1 dan e3 tetap BELUM_DIBAYAR (tidak ada mutasi parsial)
            $this->assertEquals(MemberDailyEarning::STATUS_BELUM_DIBAYAR, $e1->fresh()->payment_status);
            $this->assertEquals(MemberDailyEarning::STATUS_BELUM_DIBAYAR, $e3->fresh()->payment_status);
        }
    }
}
