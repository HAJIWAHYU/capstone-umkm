<?php

namespace Tests\Feature;

use App\Models\Consignment;
use App\Models\ConsignmentDetail;
use App\Models\DailySale;
use App\Models\DailySaleDetail;
use App\Models\Lapak;
use App\Models\Member;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\PromoRule;
use App\Models\Role;
use App\Models\User;
use App\Models\UserLapak;
use App\Services\StockService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase5DailySalesTest extends TestCase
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
    protected User $memberUser;

    protected Member $member;
    protected Lapak $lapakA;
    protected Lapak $lapakB;
    protected Product $product1;
    protected Product $product2;
    protected Consignment $consignment;
    protected ConsignmentDetail $consignmentDetailA1;
    protected ConsignmentDetail $consignmentDetailA2;
    protected ConsignmentDetail $consignmentDetailB1;
    protected PromoRule $activePromo;
    protected PromoRule $inactivePromo;
    protected PromoRule $expiredPromo;

    protected function setUp(): void
    {
        parent::setUp();

        (new RoleSeeder())->run();

        $this->ownerRole = Role::where('name', Role::OWNER)->firstOrFail();
        $this->adminBaseRole = Role::where('name', Role::ADMIN_BASE)->firstOrFail();
        $this->adminLapakRole = Role::where('name', Role::ADMIN_LAPAK)->firstOrFail();
        $this->memberRole = Role::where('name', Role::MEMBER)->firstOrFail();

        // 1. Lapak Master
        $this->lapakA = Lapak::create([
            'lapak_name' => 'Lapak Sudirman',
            'address' => 'Jl. Sudirman No. 10',
            'use_shipping' => false,
            'is_active' => true,
        ]);

        $this->lapakB = Lapak::create([
            'lapak_name' => 'Lapak Thamrin',
            'address' => 'Jl. Thamrin No. 20',
            'use_shipping' => true,
            'is_active' => true,
        ]);

        // 2. Member & Products
        $this->member = Member::create([
            'member_code' => 'MBR-SITI-01',
            'name' => 'Dapur Ibu Siti',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        $this->product1 = Product::create([
            'member_id' => $this->member->id,
            'product_code' => 'PRD-KST-01',
            'product_name' => 'Kue Kastengel Spesial',
            'member_price' => 20000.00,
            'default_owner_fee' => 5000.00,
            'is_active' => true,
        ]);

        $this->product2 = Product::create([
            'member_id' => $this->member->id,
            'product_code' => 'PRD-NST-01',
            'product_name' => 'Nastar Keju Premium',
            'member_price' => 30000.00,
            'default_owner_fee' => 6000.00,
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
            'name' => 'Kasir Lapak Sudirman',
            'email' => 'kasir.sudirman@umkm.test',
            'password' => bcrypt('password123'),
            'role_id' => $this->adminLapakRole->id,
            'is_active' => true,
        ]);

        $this->adminLapakUserB = User::create([
            'name' => 'Kasir Lapak Thamrin',
            'email' => 'kasir.thamrin@umkm.test',
            'password' => bcrypt('password123'),
            'role_id' => $this->adminLapakRole->id,
            'is_active' => true,
        ]);

        $this->memberUser = User::create([
            'name' => 'Akun Ibu Siti',
            'email' => 'siti@member.test',
            'password' => bcrypt('password123'),
            'role_id' => $this->memberRole->id,
            'member_id' => $this->member->id,
            'is_active' => true,
        ]);

        // 4. Lapak Assignments (UserLapak)
        // User A assigned to Lapak Sudirman for October 2026
        UserLapak::create([
            'user_id' => $this->adminLapakUserA->id,
            'lapak_id' => $this->lapakA->id,
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'is_active' => true,
        ]);

        // User B assigned to Lapak Thamrin
        UserLapak::create([
            'user_id' => $this->adminLapakUserB->id,
            'lapak_id' => $this->lapakB->id,
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'is_active' => true,
        ]);

        // 5. Consignments & Alokasi Stok
        $this->consignment = Consignment::create([
            'consignment_number' => 'CSG-TEST-20261028-001',
            'consignment_date' => '2026-10-28',
            'member_id' => $this->member->id,
            'received_by_user_id' => $this->adminBaseUser->id,
        ]);

        // Stok Product 1 di Lapak Sudirman = 20 pcs
        $this->consignmentDetailA1 = ConsignmentDetail::create([
            'consignment_id' => $this->consignment->id,
            'product_id' => $this->product1->id,
            'lapak_id' => $this->lapakA->id,
            'quantity' => 20,
            'member_price_snapshot' => 20000.00,
            'owner_fee_snapshot' => 5000.00,
            'selling_price_snapshot' => 25000.00,
        ]);

        // Stok Product 2 di Lapak Sudirman = 15 pcs
        $this->consignmentDetailA2 = ConsignmentDetail::create([
            'consignment_id' => $this->consignment->id,
            'product_id' => $this->product2->id,
            'lapak_id' => $this->lapakA->id,
            'quantity' => 15,
            'member_price_snapshot' => 30000.00,
            'owner_fee_snapshot' => 6000.00,
            'selling_price_snapshot' => 36000.00,
        ]);

        // Stok Product 1 di Lapak Thamrin = 10 pcs
        $this->consignmentDetailB1 = ConsignmentDetail::create([
            'consignment_id' => $this->consignment->id,
            'product_id' => $this->product1->id,
            'lapak_id' => $this->lapakB->id,
            'quantity' => 10,
            'member_price_snapshot' => 20000.00,
            'owner_fee_snapshot' => 5000.00,
            'selling_price_snapshot' => 25000.00,
        ]);

        // 6. Promo Rules
        $this->activePromo = PromoRule::create([
            'rule_name' => 'Promo Diskon Akhir Pekan',
            'member_reduction' => 2000.00,
            'owner_fee_reduction' => 1000.00,
            'start_date' => '2026-10-25',
            'end_date' => '2026-10-31',
            'is_active' => true,
        ]);

        $this->inactivePromo = PromoRule::create([
            'rule_name' => 'Promo Nonaktif',
            'member_reduction' => 1000.00,
            'owner_fee_reduction' => 500.00,
            'start_date' => '2026-10-01',
            'end_date' => '2026-10-31',
            'is_active' => false,
        ]);

        $this->expiredPromo = PromoRule::create([
            'rule_name' => 'Promo Kedaluwarsa',
            'member_reduction' => 2000.00,
            'owner_fee_reduction' => 1000.00,
            'start_date' => '2026-09-01',
            'end_date' => '2026-09-30',
            'is_active' => true,
        ]);
    }

    public function test_owner_sales_report_totals_include_normal_and_promo_sales_and_respect_filters(): void
    {
        $this->consignmentDetailA1->update(['quantity' => 60]);
        $this->activePromo->update(['end_date' => '2026-11-30']);

        foreach (range(1, 16) as $day) {
            $sale = DailySale::create([
                'lapak_id' => $this->lapakA->id,
                'sale_date' => sprintf('2026-11-%02d', $day),
                'recorded_by_user_id' => $this->adminLapakUserA->id,
            ]);
            $sale->details()->create([
                'consignment_detail_id' => $this->consignmentDetailA1->id,
                'normal_qty' => 2,
                'normal_member_price_snapshot' => 20000,
                'normal_owner_fee_snapshot' => 5000,
                'normal_selling_price_snapshot' => 25000,
                'promo_qty' => 1,
                'promo_rule_id' => $this->activePromo->id,
                'promo_member_price_snapshot' => 18000,
                'promo_owner_fee_snapshot' => 4000,
                'promo_selling_price_snapshot' => 22000,
            ]);
        }

        $this->actingAs($this->ownerUser)->get(route('daily-sales.index'))
            ->assertOk()
            ->assertSee('Laporan Penjualan')
            ->assertSee('Rp 1.152.000')
            ->assertViewHas('dailyTrend', fn ($trend) => $trend->count() === 14);

        $filter = ['lapak_id' => $this->lapakA->id, 'date_from' => '2026-11-16'];
        $this->get(route('daily-sales.index', $filter))
            ->assertOk()
            ->assertSee('Rp 72.000')
            ->assertSee('2 filter aktif')
            ->assertSee('Rincian Transaksi');
        $this->get(route('daily-sales.index', $filter + ['view' => 'transactions']))
            ->assertOk()
            ->assertSee('Ringkasan Laporan')
            ->assertSee('Pencatat');
    }

    public function test_owner_consignment_report_groups_received_units_by_lapak(): void
    {
        $this->actingAs($this->ownerUser)->get(route('consignments.index', ['member_id' => $this->member->id]))
            ->assertOk()
            ->assertSee('Distribusi Barang per Lapak')
            ->assertSee('45 pcs')
            ->assertSeeInOrder(['Lapak Sudirman', '35 pcs', 'Lapak Thamrin', '10 pcs']);

        $this->get(route('consignments.index', ['date_to' => '2026-10-27']))
            ->assertOk()
            ->assertSee('Belum ada data untuk filter ini.');
        $this->get(route('consignments.index', ['view' => 'transactions']))
            ->assertOk()
            ->assertSee($this->consignment->consignment_number);

        $this->actingAs($this->adminBaseUser)->get(route('consignments.index'))
            ->assertOk()
            ->assertSee('Terima Barang')
            ->assertDontSee('Distribusi Barang per Lapak');
    }

    public function test_owner_return_report_separates_cancellation_counts_from_returned_units(): void
    {
        $fixtures = [
            [ProductReturn::STATUS_DIAJUKAN_LAPAK, $this->consignmentDetailA1, 3],
            [ProductReturn::STATUS_DITERIMA_BASE, $this->consignmentDetailA2, 2],
            [ProductReturn::STATUS_SELESAI, $this->consignmentDetailB1, 1],
            [ProductReturn::STATUS_DIBATALKAN, $this->consignmentDetailB1, 8],
        ];

        foreach ($fixtures as $index => [$status, $detail, $quantity]) {
            $return = ProductReturn::create([
                'return_number' => 'RET-OWNER-'.($index + 1),
                'return_date' => '2026-10-29',
                'lapak_id' => $detail->lapak_id,
                'recorded_by_user_id' => $this->adminBaseUser->id,
                'status' => $status,
            ]);
            $return->details()->create([
                'consignment_detail_id' => $detail->id,
                'quantity' => $quantity,
                'reason' => 'Produk tidak terjual',
            ]);
        }

        $this->actingAs($this->ownerUser)->get(route('returns.index'))
            ->assertOk()
            ->assertViewHas('returnCount', fn ($count) => (int) $count === 4)
            ->assertViewHas('pendingCount', fn ($count) => (int) $count === 2)
            ->assertSee('6 pcs')
            ->assertSeeInOrder(['Produk dengan Retur Terbanyak', 'Kue Kastengel Spesial', '4 pcs', 'Nastar Keju Premium', '2 pcs'])
            ->assertSeeInOrder(['Lapak dengan Retur Terbanyak', 'Lapak Sudirman', '5 pcs', 'Lapak Thamrin', '1 pcs']);

        $this->get(route('returns.index', ['status' => ProductReturn::STATUS_DIBATALKAN]))
            ->assertOk()
            ->assertViewHas('quantity', 0);
        $this->get(route('returns.index', ['status' => ProductReturn::STATUS_DIAJUKAN_LAPAK, 'view' => 'transactions']))
            ->assertOk()
            ->assertSee('RET-OWNER-1')
            ->assertDontSee('RET-OWNER-4');
    }

    // ==========================================
    // 1. PENGUJIAN OTORISASI & ASSIGNMENT LAPAK
    // ==========================================

    public function test_guest_cannot_access_daily_sales_pages_and_is_redirected_to_login(): void
    {
        $this->get('/daily-sales')->assertRedirect('/login');
        $this->get('/daily-sales/create')->assertRedirect('/login');
        $this->post('/daily-sales', [])->assertRedirect('/login');
    }

    public function test_admin_lapak_can_access_daily_sales_index_and_create_for_actively_assigned_lapak(): void
    {
        // Kasir Lapak Sudirman
        $response = $this->actingAs($this->adminLapakUserA)->get('/daily-sales');
        $response->assertOk();
        $response->assertSee('Rekap Penjualan Harian Lapak');

        // Form create
        $createResponse = $this->actingAs($this->adminLapakUserA)->get('/daily-sales/create?lapak_id=' . $this->lapakA->id . '&sale_date=2026-10-28');
        $createResponse->assertOk();
        $createResponse->assertSee('Lapak Sudirman');
        $createResponse->assertSee('Kue Kastengel Spesial');
    }

    public function test_admin_lapak_cannot_record_sales_for_lapak_they_are_not_assigned_to(): void
    {
        // Kasir Lapak Sudirman mencoba mencatat penjualan untuk Lapak Thamrin (lapakB)
        $payload = [
            'lapak_id' => $this->lapakB->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailB1->id,
                    'normal_qty' => 5,
                    'promo_qty' => 0,
                ],
            ],
        ];

        $response = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', $payload);
        $response->assertSessionHasErrors('error');

        // Pastikan tidak ada data DailySale yang tersimpan
        $this->assertDatabaseMissing('daily_sales', [
            'lapak_id' => $this->lapakB->id,
            'recorded_by_user_id' => $this->adminLapakUserA->id,
        ]);
    }

    public function test_admin_lapak_with_inactive_assignment_is_rejected(): void
    {
        // Nonaktifkan assignment Kasir A
        UserLapak::where('user_id', $this->adminLapakUserA->id)->update(['is_active' => false]);

        $payload = [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 5,
                    'promo_qty' => 0,
                ],
            ],
        ];

        $response = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', $payload);
        $response->assertSessionHasErrors('error');
        $this->assertDatabaseMissing('daily_sales', ['lapak_id' => $this->lapakA->id]);
    }

    public function test_admin_lapak_with_date_outside_assignment_range_is_rejected(): void
    {
        // Tanggal di luar range Oktober 2026 (misal November 2026)
        $payload = [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-11-05',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 5,
                    'promo_qty' => 0,
                ],
            ],
        ];

        $response = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', $payload);
        $response->assertSessionHasErrors('error');
    }

    public function test_member_cannot_create_or_store_daily_sales(): void
    {
        // Member dilarang keras membuka form create penjualan (403 Forbidden)
        $this->actingAs($this->memberUser)->get('/daily-sales/create')->assertForbidden();

        // Member dilarang submit penjualan
        $payload = [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 5,
                ],
            ],
        ];
        $this->actingAs($this->memberUser)->post('/daily-sales', $payload)->assertForbidden();
    }

    public function test_admin_base_can_record_sales_across_lapaks_and_owner_can_view_them(): void
    {
        // Admin Base mencatat penjualan di Lapak Sudirman
        $payload = [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 3,
                    'promo_qty' => 0,
                ],
            ],
        ];

        $this->actingAs($this->ownerUser)->get('/daily-sales/create')->assertForbidden();
        $this->actingAs($this->ownerUser)->post('/daily-sales', $payload)->assertForbidden();

        $response = $this->actingAs($this->adminBaseUser)->post('/daily-sales', $payload);
        $dailySale = DailySale::where('lapak_id', $this->lapakA->id)->first();
        $this->assertNotNull($dailySale);
        $response->assertRedirect("/daily-sales/{$dailySale->id}");
        $this->actingAs($this->ownerUser)->get("/daily-sales/{$dailySale->id}")
            ->assertOk()->assertDontSee("Hitung / Perbarui Pendapatan Member");
    }

    // ==========================================
    // 2. PENGUJIAN VALIDASI BISNIS & SNAPSHOT HARGA
    // ==========================================

    public function test_normal_sales_recording_succeeds_with_correct_price_snapshots(): void
    {
        $payload = [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'notes' => 'Rekap penjualan normal shift pagi',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 8,
                    'promo_qty' => 0,
                ],
            ],
        ];

        $response = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', $payload);

        $dailySale = DailySale::where('lapak_id', $this->lapakA->id)->whereDate('sale_date', '2026-10-28')->first();
        $this->assertNotNull($dailySale);
        $response->assertRedirect("/daily-sales/{$dailySale->id}");

        $detail = $dailySale->details->first();
        $this->assertEquals(8, $detail->normal_qty);
        $this->assertEquals(0, $detail->promo_qty);
        $this->assertNull($detail->promo_rule_id);

        // Snapshot harga normal
        $this->assertEquals(20000.00, (float) $detail->normal_member_price_snapshot);
        $this->assertEquals(5000.00, (float) $detail->normal_owner_fee_snapshot);
        $this->assertEquals(25000.00, (float) $detail->normal_selling_price_snapshot);

        // Snapshot harga promo harus 0.00 jika promo_qty == 0
        $this->assertEquals(0.00, (float) $detail->promo_member_price_snapshot);
        $this->assertEquals(0.00, (float) $detail->promo_owner_fee_snapshot);
        $this->assertEquals(0.00, (float) $detail->promo_selling_price_snapshot);
    }

    public function test_promo_sales_recording_succeeds_when_promo_rule_is_active_and_effective(): void
    {
        // Promo: Potongan member Rp2.000, fee Rp1.000 (total diskon Rp3.000)
        // Product 1: Member Rp20.000, Fee Rp5.000, Jual Rp25.000
        // Promo: Member Rp18.000, Fee Rp4.000, Jual Rp22.000
        $payload = [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 5,
                    'promo_qty' => 3,
                    'promo_rule_id' => $this->activePromo->id,
                ],
            ],
        ];

        $response = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', $payload);

        $dailySale = DailySale::where('lapak_id', $this->lapakA->id)->firstOrFail();
        $detail = $dailySale->details->first();

        $this->assertEquals(5, $detail->normal_qty);
        $this->assertEquals(3, $detail->promo_qty);
        $this->assertEquals($this->activePromo->id, $detail->promo_rule_id);

        // Normal snapshot
        $this->assertEquals(20000.00, (float) $detail->normal_member_price_snapshot);
        $this->assertEquals(5000.00, (float) $detail->normal_owner_fee_snapshot);
        $this->assertEquals(25000.00, (float) $detail->normal_selling_price_snapshot);

        // Promo snapshot
        $this->assertEquals(18000.00, (float) $detail->promo_member_price_snapshot);
        $this->assertEquals(4000.00, (float) $detail->promo_owner_fee_snapshot);
        $this->assertEquals(22000.00, (float) $detail->promo_selling_price_snapshot);

        // Subtotal omzet: (5 * 25.000) + (3 * 22.000) = 125.000 + 66.000 = 191.000
        $this->assertEquals(191000.00, $detail->total_selling_price);
    }

    public function test_promo_sales_rejected_when_promo_rule_is_inactive_or_expired(): void
    {
        // 1. Inactive promo
        $responseInactive = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 0,
                    'promo_qty' => 2,
                    'promo_rule_id' => $this->inactivePromo->id,
                ],
            ],
        ]);
        $responseInactive->assertSessionHasErrors('error');

        // 2. Expired promo (Sept 2026, date is Oct 28 2026)
        $responseExpired = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 0,
                    'promo_qty' => 2,
                    'promo_rule_id' => $this->expiredPromo->id,
                ],
            ],
        ]);
        $responseExpired->assertSessionHasErrors('error');
    }

    public function test_sales_rejected_when_quantities_are_zero_negative_or_invalid(): void
    {
        // Total Qty is 0
        $responseZero = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                ['consignment_detail_id' => $this->consignmentDetailA1->id, 'normal_qty' => 0, 'promo_qty' => 0],
            ],
        ]);
        $responseZero->assertSessionHasErrors('items.0.normal_qty');

        // Negative Qty
        $responseNeg = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                ['consignment_detail_id' => $this->consignmentDetailA1->id, 'normal_qty' => -2, 'promo_qty' => 0],
            ],
        ]);
        $responseNeg->assertSessionHasErrors('items.0.normal_qty');
    }

    public function test_sales_exceeding_available_stock_is_rejected(): void
    {
        // Stok consignmentDetailA1 tersedia: 20 pcs. Coba jual 25 pcs!
        $payload = [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 25,
                    'promo_qty' => 0,
                ],
            ],
        ];

        $response = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', $payload);
        $response->assertSessionHasErrors('stock_error');

        // Masing-masing jumlah valid, tetapi total 21 melebihi stok 20.
        $payload['items'][0]['normal_qty'] = 15;
        $payload['items'][0]['promo_qty'] = 6;
        $payload['items'][0]['promo_rule_id'] = $this->activePromo->id;
        $this->post('/daily-sales', $payload)->assertSessionHasErrors('stock_error');

        $this->assertDatabaseMissing('daily_sales', ['lapak_id' => $this->lapakA->id]);
    }

    public function test_consignment_detail_allocated_to_different_lapak_is_strictly_rejected(): void
    {
        // consignmentDetailB1 dialokasikan untuk Lapak Thamrin (lapakB)
        // Kasir Lapak Sudirman (lapakA) mencoba memasukkannya pada rekap Lapak Sudirman!
        $payload = [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailB1->id, // Mismatch lapak!
                    'normal_qty' => 5,
                    'promo_qty' => 0,
                ],
            ],
        ];

        $response = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', $payload);
        $response->assertSessionHasErrors('error');
    }

    public function test_client_manipulated_prices_are_completely_ignored_and_calculated_server_side(): void
    {
        // Client mencoba menyuntikkan harga palsu Rp1 per unit
        $payload = [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 5,
                    'promo_qty' => 0,
                    'normal_selling_price_snapshot' => 1.00, // Spoofed!
                    'subtotal_selling_price' => 5.00,        // Spoofed!
                ],
            ],
        ];

        $response = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', $payload);

        $dailySale = DailySale::where('lapak_id', $this->lapakA->id)->firstOrFail();
        $detail = $dailySale->details->first();

        // Server harus mengabaikan input harga dari client dan menggunakan harga sah produk (Rp25.000)
        $this->assertEquals(25000.00, (float) $detail->normal_selling_price_snapshot);
        $this->assertEquals(125000.00, $detail->total_selling_price);
    }

    public function test_failed_item_rolls_back_entire_transaction_atomically(): void
    {
        // Item 1 valid (qty 5), Item 2 invalid (qty 999 melebihi stok yang ada 15)
        $payload = [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 5,
                    'promo_qty' => 0,
                ],
                [
                    'consignment_detail_id' => $this->consignmentDetailA2->id,
                    'normal_qty' => 999, // Exceeds stock!
                    'promo_qty' => 0,
                ],
            ],
        ];

        $response = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', $payload);
        $response->assertSessionHasErrors('stock_error');

        // Pastikan TIDAK ADA header daily_sales maupun detail item 1 yang tersimpan parsial
        $this->assertDatabaseMissing('daily_sales', ['lapak_id' => $this->lapakA->id]);
        $this->assertDatabaseMissing('daily_sales_details', ['consignment_detail_id' => $this->consignmentDetailA1->id]);
    }

    public function test_price_snapshot_immutability_daily_sales_retain_original_prices_when_master_price_changes(): void
    {
        // 1. Simpan penjualan harian
        $this->actingAs($this->adminLapakUserA)->post('/daily-sales', [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 5,
                    'promo_qty' => 0,
                ],
            ],
        ]);

        $dailySale = DailySale::where('lapak_id', $this->lapakA->id)->firstOrFail();
        $detail = $dailySale->details->first();
        $this->assertEquals(25000.00, (float) $detail->normal_selling_price_snapshot);

        // 2. Di masa depan: harga produk di Master Data dinaikkan menjadi Rp50.000
        $this->product1->update([
            'member_price' => 40000.00,
            'default_owner_fee' => 10000.00,
        ]);

        // 3. Verifikasi snapshot penjualan lama tetap tidak berubah!
        $detailFresh = DailySaleDetail::find($detail->id);
        $this->assertEquals(25000.00, (float) $detailFresh->normal_selling_price_snapshot);
        $this->assertEquals(20000.00, (float) $detailFresh->normal_member_price_snapshot);
        $this->assertEquals(5000.00, (float) $detailFresh->normal_owner_fee_snapshot);
    }

    public function test_sale_recording_diminishes_available_stock_without_double_decrementing(): void
    {
        $stockService = new StockService();

        // Stok awal: 20 pcs
        $this->assertSame(20, $stockService->getAvailableStock($this->consignmentDetailA1));

        // Jual 6 pcs (4 normal + 2 promo)
        $this->actingAs($this->adminLapakUserA)->post('/daily-sales', [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 4,
                    'promo_qty' => 2,
                    'promo_rule_id' => $this->activePromo->id,
                ],
            ],
        ]);

        // Stok baru harus tepat: 20 - 6 = 14 pcs
        $this->consignmentDetailA1->refresh();
        $this->assertSame(14, $stockService->getAvailableStock($this->consignmentDetailA1));

        // Pastikan consignment_details.quantity asli tetap 20 (tidak ada pengurangan ganda)
        $this->assertEquals(20, $this->consignmentDetailA1->quantity);
    }

    public function test_duplicate_submission_for_same_lapak_and_date_is_rejected(): void
    {
        // Submission 1 (penjualan normal pagi): Berhasil
        $this->actingAs($this->adminLapakUserA)->post('/daily-sales', [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                ['consignment_detail_id' => $this->consignmentDetailA1->id, 'normal_qty' => 2],
            ],
        ])->assertRedirect();

        // Submission 2 (penjualan promo sore, digabung ke rekap hari yang sama): Berhasil
        $this->actingAs($this->adminLapakUserA)->post('/daily-sales', [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'normal_qty' => 0,
                    'promo_qty' => 3,
                    'promo_rule_id' => $this->activePromo->id,
                    'promo_member_reduction' => 1000,
                ],
            ],
        ])->assertRedirect();

        // Submission 3 (penjualan susulan tutup toko): Berhasil
        $this->actingAs($this->adminLapakUserA)->post('/daily-sales', [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                ['consignment_detail_id' => $this->consignmentDetailA1->id, 'normal_qty' => 1],
            ],
        ])->assertRedirect();

        $dailySale = DailySale::where('lapak_id', $this->lapakA->id)->whereDate('sale_date', '2026-10-28')->firstOrFail();
        $this->assertEquals(3, $dailySale->submission_count);
        $detail = $dailySale->details()->where('consignment_detail_id', $this->consignmentDetailA1->id)->firstOrFail();
        $this->assertEquals(3, $detail->normal_qty); // 2 + 1
        $this->assertEquals(3, $detail->promo_qty);  // 3

        // Submission 4 (melebihi batas 3x per hari): Ditolak
        $responseExceeded = $this->actingAs($this->adminLapakUserA)->post('/daily-sales', [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-28',
            'items' => [
                ['consignment_detail_id' => $this->consignmentDetailA1->id, 'normal_qty' => 1],
            ],
        ]);

        $responseExceeded->assertSessionHasErrors('error');
        // Pastikan tetap hanya ada 1 record daily_sales untuk lapak & tanggal tersebut
        $this->assertEquals(1, DailySale::where('lapak_id', $this->lapakA->id)->whereDate('sale_date', '2026-10-28')->count());
    }

    public function test_member_can_view_daily_sales_containing_own_products_but_cannot_view_others(): void
    {
        // Penjualan Lapak A memuat produk milik Ibu Siti (memberUser)
        $dailySaleA = DailySale::create([
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-27',
            'recorded_by_user_id' => $this->adminLapakUserA->id,
        ]);
        DailySaleDetail::create([
            'daily_sales_id' => $dailySaleA->id,
            'consignment_detail_id' => $this->consignmentDetailA1->id, // Siti's product
            'normal_qty' => 5,
            'normal_member_price_snapshot' => 20000,
            'normal_owner_fee_snapshot' => 5000,
            'normal_selling_price_snapshot' => 25000,
            'promo_member_price_snapshot' => 0,
            'promo_owner_fee_snapshot' => 0,
            'promo_selling_price_snapshot' => 0,
        ]);

        // Penjualan Lapak B untuk produk member lain (Pak Budi)
        $otherMember = Member::create(['member_code' => 'MBR-BUDI', 'name' => 'Pak Budi', 'is_active' => true]);
        $otherProduct = Product::create([
            'member_id' => $otherMember->id,
            'product_code' => 'PRD-BUDI-01',
            'product_name' => 'Keripik Tempe Budi',
            'member_price' => 10000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);
        $consignmentBudi = Consignment::create([
            'consignment_number' => 'CSG-BUDI-001',
            'consignment_date' => '2026-10-28',
            'member_id' => $otherMember->id,
            'received_by_user_id' => $this->adminBaseUser->id,
        ]);
        $detailBudi = ConsignmentDetail::create([
            'consignment_id' => $consignmentBudi->id,
            'product_id' => $otherProduct->id,
            'lapak_id' => $this->lapakB->id,
            'quantity' => 10,
            'member_price_snapshot' => 10000,
            'owner_fee_snapshot' => 2000,
            'selling_price_snapshot' => 12000,
        ]);

        $dailySaleB = DailySale::create([
            'lapak_id' => $this->lapakB->id,
            'sale_date' => '2026-10-28',
            'recorded_by_user_id' => $this->adminLapakUserB->id,
        ]);
        DailySaleDetail::create([
            'daily_sales_id' => $dailySaleB->id,
            'consignment_detail_id' => $detailBudi->id,
            'normal_qty' => 4,
            'normal_member_price_snapshot' => 10000,
            'normal_owner_fee_snapshot' => 2000,
            'normal_selling_price_snapshot' => 12000,
            'promo_member_price_snapshot' => 0,
            'promo_owner_fee_snapshot' => 0,
            'promo_selling_price_snapshot' => 0,
        ]);

        // Member A view index: sees Lapak Sudirman (containing her product), does not see Lapak Thamrin (only Budi's)
        $response = $this->actingAs($this->memberUser)->get('/daily-sales');
        $response->assertOk();
        $response->assertSee('Lapak Sudirman');
        $response->assertDontSee('Lapak Thamrin');

        // Member A view show for Sale A: OK
        $this->actingAs($this->memberUser)->get("/daily-sales/{$dailySaleA->id}")->assertOk();

        // Member A view show for Sale B: 403 Forbidden (Anti-IDOR)
        $this->actingAs($this->memberUser)->get("/daily-sales/{$dailySaleB->id}")->assertForbidden();
    }

    public function test_admin_lapak_cannot_view_show_details_of_another_lapak_sales(): void
    {
        // Penjualan pada Lapak Thamrin (lapakB)
        $dailySaleB = DailySale::create([
            'lapak_id' => $this->lapakB->id,
            'sale_date' => '2026-10-28',
            'recorded_by_user_id' => $this->adminLapakUserB->id,
        ]);

        // Kasir Lapak Sudirman (adminLapakUserA) mencoba mengakses detail penjualan Lapak Thamrin via URL ID (Anti-IDOR)
        $this->actingAs($this->adminLapakUserA)->get("/daily-sales/{$dailySaleB->id}")->assertForbidden();
    }
}
