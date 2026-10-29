<?php

namespace Tests\Feature;

use App\Exceptions\IllegalReturnStatusException;
use App\Exceptions\InsufficientStockException;
use App\Models\Consignment;
use App\Models\ConsignmentDetail;
use App\Models\DailySale;
use App\Models\DailySaleDetail;
use App\Models\Lapak;
use App\Models\Member;
use App\Models\MemberDailyEarning;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\ProductReturnDetail;
use App\Models\PromoRule;
use App\Models\Role;
use App\Models\User;
use App\Models\UserLapak;
use App\Services\ReturnService;
use App\Services\StockService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase6ProductReturnTest extends TestCase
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
    protected Consignment $consignmentA;
    protected Consignment $consignmentB;
    protected ConsignmentDetail $consignmentDetailA1;
    protected ConsignmentDetail $consignmentDetailB1;

    protected ReturnService $returnService;
    protected StockService $stockService;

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

        // 2. Members & Users
        $this->memberA = Member::create([
            'member_code' => 'MBR-SITI-01',
            'name' => 'Dapur Ibu Siti',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        $this->memberB = Member::create([
            'member_code' => 'MBR-BUDI-02',
            'name' => 'Kue Kering Mas Budi',
            'phone' => '081234567891',
            'is_active' => true,
        ]);

        $this->ownerUser = User::create([
            'name' => 'Owner Utama',
            'email' => 'owner@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->ownerRole->id,
            'is_active' => true,
        ]);

        $this->adminBaseUser = User::create([
            'name' => 'Admin Gudang Base',
            'email' => 'base@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->adminBaseRole->id,
            'is_active' => true,
        ]);

        $this->adminLapakUserA = User::create([
            'name' => 'Kasir Lapak Sudirman',
            'email' => 'kasir.sudirman@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->adminLapakRole->id,
            'is_active' => true,
        ]);

        $this->adminLapakUserB = User::create([
            'name' => 'Kasir Lapak Thamrin',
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

        // Assignment: Admin A di Lapak Sudirman
        UserLapak::create([
            'user_id' => $this->adminLapakUserA->id,
            'lapak_id' => $this->lapakA->id,
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => null,
            'is_active' => true,
        ]);

        // Assignment: Admin B di Lapak Thamrin
        UserLapak::create([
            'user_id' => $this->adminLapakUserB->id,
            'lapak_id' => $this->lapakB->id,
            'start_date' => now()->subDays(10)->toDateString(),
            'end_date' => null,
            'is_active' => true,
        ]);

        // 3. Products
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

        // 4. Consignments & Details
        $this->consignmentA = Consignment::create([
            'consignment_number' => 'CSG-20261028-0001',
            'consignment_date' => now()->toDateString(),
            'member_id' => $this->memberA->id,
            'received_by_user_id' => $this->adminBaseUser->id,
        ]);

        $this->consignmentDetailA1 = ConsignmentDetail::create([
            'consignment_id' => $this->consignmentA->id,
            'product_id' => $this->productA1->id,
            'lapak_id' => $this->lapakA->id,
            'quantity' => 30,
            'member_price_snapshot' => 20000.00,
            'owner_fee_snapshot' => 5000.00,
            'selling_price_snapshot' => 25000.00,
        ]);

        $this->consignmentB = Consignment::create([
            'consignment_number' => 'CSG-20261028-0002',
            'consignment_date' => now()->toDateString(),
            'member_id' => $this->memberB->id,
            'received_by_user_id' => $this->adminBaseUser->id,
        ]);

        $this->consignmentDetailB1 = ConsignmentDetail::create([
            'consignment_id' => $this->consignmentB->id,
            'product_id' => $this->productB1->id,
            'lapak_id' => $this->lapakB->id,
            'quantity' => 25,
            'member_price_snapshot' => 25000.00,
            'owner_fee_snapshot' => 5000.00,
            'selling_price_snapshot' => 30000.00,
        ]);

        $this->stockService = app(StockService::class);
        $this->returnService = app(ReturnService::class);
    }

    // =========================================================================
    // KELOMPOK 1: PENGAJUAN RETUR (1 - 9)
    // =========================================================================

    public function test_01_admin_lapak_can_create_return_for_own_assigned_lapak(): void
    {
        $response = $this->actingAs($this->adminLapakUserA)->post(route('returns.store'), [
            'lapak_id' => $this->lapakA->id,
            'return_date' => now()->toDateString(),
            'notes' => 'Pengajuan retur barang sisa batch 1',
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'quantity' => 5,
                    'reason' => 'Kemasan sedikit penyok',
                ],
            ],
        ]);

        $productReturn = ProductReturn::first();
        $this->assertNotNull($productReturn);
        $response->assertRedirect(route('returns.show', $productReturn));

        $this->assertEquals($this->lapakA->id, $productReturn->lapak_id);
        $this->assertEquals($this->adminLapakUserA->id, $productReturn->recorded_by_user_id);
        $this->assertEquals(ProductReturn::STATUS_DIAJUKAN_LAPAK, $productReturn->status);
        $this->assertCount(1, $productReturn->details);
        $this->assertEquals(5, $productReturn->details->first()->quantity);
        $this->assertEquals('Kemasan sedikit penyok', $productReturn->details->first()->reason);
    }

    public function test_02_admin_lapak_cannot_create_return_for_unassigned_lapak(): void
    {
        $response = $this->actingAs($this->adminLapakUserA)->post(route('returns.store'), [
            'lapak_id' => $this->lapakB->id, // Lapak Thamrin (not assigned to Admin A)
            'return_date' => now()->toDateString(),
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailB1->id,
                    'quantity' => 5,
                    'reason' => 'Uji coba retur lapak lain',
                ],
            ],
        ]);

        $response->assertSessionHasErrors();
        $this->assertDatabaseCount('returns', 0);
    }

    public function test_03_guest_cannot_access_return_endpoints(): void
    {
        $this->get(route('returns.index'))->assertRedirect(route('login'));
        $this->get(route('returns.create'))->assertRedirect(route('login'));
        $this->post(route('returns.store'), [])->assertRedirect(route('login'));
    }

    public function test_04_member_cannot_create_operational_return(): void
    {
        $this->actingAs($this->memberUserA)->get(route('returns.create'))->assertForbidden();

        $response = $this->actingAs($this->memberUserA)->post(route('returns.store'), [
            'lapak_id' => $this->lapakA->id,
            'return_date' => now()->toDateString(),
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'quantity' => 2,
                    'reason' => 'Member mencoba retur',
                ],
            ],
        ]);

        $response->assertForbidden();
        $this->assertDatabaseCount('returns', 0);
    }

    public function test_05_return_quantity_zero_or_negative_rejected(): void
    {
        $responseZero = $this->actingAs($this->adminLapakUserA)->post(route('returns.store'), [
            'lapak_id' => $this->lapakA->id,
            'return_date' => now()->toDateString(),
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'quantity' => 0,
                    'reason' => 'Kuantitas 0',
                ],
            ],
        ]);
        $responseZero->assertSessionHasErrors('items.0.quantity');

        $responseNeg = $this->actingAs($this->adminLapakUserA)->post(route('returns.store'), [
            'lapak_id' => $this->lapakA->id,
            'return_date' => now()->toDateString(),
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'quantity' => -5,
                    'reason' => 'Kuantitas negatif',
                ],
            ],
        ]);
        $responseNeg->assertSessionHasErrors('items.0.quantity');
        $this->assertDatabaseCount('returns', 0);
    }

    public function test_06_return_quantity_decimal_or_invalid_format_rejected(): void
    {
        $response = $this->actingAs($this->adminLapakUserA)->post(route('returns.store'), [
            'lapak_id' => $this->lapakA->id,
            'return_date' => now()->toDateString(),
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'quantity' => 3.75,
                    'reason' => 'Kuantitas desimal',
                ],
            ],
        ]);
        $response->assertSessionHasErrors('items.0.quantity');
        $this->assertDatabaseCount('returns', 0);
    }

    public function test_07_return_quantity_exceeding_available_stock_rejected(): void
    {
        // Total stok = 30 unit. Coba retur 35 unit.
        $response = $this->actingAs($this->adminLapakUserA)->post(route('returns.store'), [
            'lapak_id' => $this->lapakA->id,
            'return_date' => now()->toDateString(),
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'quantity' => 35,
                    'reason' => 'Melebihi kuantitas konsinyasi',
                ],
            ],
        ]);

        $response->assertSessionHasErrors(['stock_error']);
        $this->assertDatabaseCount('returns', 0);
    }

    public function test_08_consignment_detail_mismatched_lapak_rejected(): void
    {
        // Detail B1 ada di Lapak B, tapi form mengajukan untuk Lapak A
        $response = $this->actingAs($this->adminLapakUserA)->post(route('returns.store'), [
            'lapak_id' => $this->lapakA->id,
            'return_date' => now()->toDateString(),
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailB1->id,
                    'quantity' => 2,
                    'reason' => 'Salah ID barang konsinyasi',
                ],
            ],
        ]);

        $response->assertSessionHasErrors();
        $this->assertDatabaseCount('returns', 0);
    }

    public function test_09_inconsistent_consignment_integrity_rejected(): void
    {
        // Simulasikan produk konsinyasi mengarah ke produk milik member lain (inkonsisten)
        $this->consignmentDetailA1->update(['product_id' => $this->productB1->id]);

        $response = $this->actingAs($this->adminLapakUserA)->post(route('returns.store'), [
            'lapak_id' => $this->lapakA->id,
            'return_date' => now()->toDateString(),
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'quantity' => 2,
                    'reason' => 'Integritas produk member berbeda',
                ],
            ],
        ]);

        $response->assertSessionHasErrors();
        $this->assertDatabaseCount('returns', 0);
    }

    // =========================================================================
    // KELOMPOK 2: TRANSISI STATUS & FINITE STATE MACHINE (10 - 18)
    // =========================================================================

    public function test_10_transition_diajukan_lapak_to_diterima_base_succeeds(): void
    {
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 5, 'reason' => 'Retur'],
        ]);

        $response = $this->actingAs($this->adminBaseUser)->post(route('returns.receive', $ret));
        $response->assertRedirect(route('returns.show', $ret));

        $this->assertEquals(ProductReturn::STATUS_DITERIMA_BASE, $ret->fresh()->status);
        $this->assertStringContainsString('DITERIMA_BASE', $ret->fresh()->notes);
    }

    public function test_11_transition_diajukan_lapak_to_dibatalkan_succeeds(): void
    {
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 5, 'reason' => 'Retur'],
        ]);

        $response = $this->actingAs($this->adminLapakUserA)->post(route('returns.cancel', $ret), [
            'reason' => 'Barang ternyata laku di menit akhir',
        ]);
        $response->assertRedirect(route('returns.show', $ret));

        $this->assertEquals(ProductReturn::STATUS_DIBATALKAN, $ret->fresh()->status);
        $this->assertStringContainsString('Barang ternyata laku', $ret->fresh()->notes);
    }

    public function test_12_transition_diterima_base_to_selesai_succeeds(): void
    {
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 5, 'reason' => 'Retur'],
        ]);

        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_DITERIMA_BASE, 'Diterima', $this->adminBaseUser);

        $response = $this->actingAs($this->adminBaseUser)->post(route('returns.complete', $ret));
        $response->assertRedirect(route('returns.show', $ret));

        $this->assertEquals(ProductReturn::STATUS_SELESAI, $ret->fresh()->status);
        $this->assertStringContainsString('SELESAI', $ret->fresh()->notes);
    }

    public function test_13_transition_diterima_base_to_dibatalkan_rejected(): void
    {
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 5, 'reason' => 'Retur'],
        ]);

        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_DITERIMA_BASE, 'Diterima', $this->adminBaseUser);

        // Percobaan membatalkan retur yang sudah DITERIMA_BASE ditolak oleh Policy (403)
        $response = $this->actingAs($this->adminBaseUser)->post(route('returns.cancel', $ret));
        $response->assertForbidden();

        // Verifikasi juga di service level bahwa melempar IllegalReturnStatusException
        $this->expectException(IllegalReturnStatusException::class);
        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_DIBATALKAN, 'Paksa batalkan');
    }

    public function test_14_transition_selesai_to_any_status_rejected(): void
    {
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 5, 'reason' => 'Retur'],
        ]);

        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_DITERIMA_BASE, 'Diterima', $this->adminBaseUser);
        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_SELESAI, 'Selesai', $this->adminBaseUser);

        $this->expectException(IllegalReturnStatusException::class);
        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_DIBATALKAN, 'Coba batalkan');
    }

    public function test_15_transition_dibatalkan_to_any_status_rejected(): void
    {
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 5, 'reason' => 'Retur'],
        ]);

        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_DIBATALKAN, 'Batal', $this->adminLapakUserA);

        $this->expectException(IllegalReturnStatusException::class);
        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_DITERIMA_BASE, 'Coba terima');
    }

    public function test_16_concurrent_or_duplicate_receive_requests_handled_safely(): void
    {
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 5, 'reason' => 'Retur'],
        ]);

        // Request penerimaan pertama
        $res1 = $this->actingAs($this->adminBaseUser)->post(route('returns.receive', $ret));
        $res1->assertRedirect();
        $this->assertEquals(ProductReturn::STATUS_DITERIMA_BASE, $ret->fresh()->status);

        // Request penerimaan kedua (duplikat) langsung ditolak oleh policy karena status sudah bukan DIAJUKAN_LAPAK
        $res2 = $this->actingAs($this->adminBaseUser)->post(route('returns.receive', $ret));
        $res2->assertForbidden();
    }

    public function test_17_repeated_transition_requests_are_rejected_or_idempotent(): void
    {
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 5, 'reason' => 'Retur'],
        ]);

        $this->actingAs($this->adminLapakUserA)->post(route('returns.cancel', $ret));
        $this->assertEquals(ProductReturn::STATUS_DIBATALKAN, $ret->fresh()->status);

        // Cancel kedua kali ditolak
        $res2 = $this->actingAs($this->adminLapakUserA)->post(route('returns.cancel', $ret));
        $res2->assertForbidden();
    }

    public function test_18_failed_return_creation_rolls_back_completely(): void
    {
        // Buat detail item konsinyasi kedua di Lapak A
        $detailA2 = ConsignmentDetail::create([
            'consignment_id' => $this->consignmentA->id,
            'product_id' => $this->productA1->id,
            'lapak_id' => $this->lapakA->id,
            'quantity' => 10,
            'member_price_snapshot' => 20000.00,
            'owner_fee_snapshot' => 5000.00,
            'selling_price_snapshot' => 25000.00,
        ]);

        $initialReturns = ProductReturn::count();
        $initialDetails = ProductReturnDetail::count();

        try {
            // Item 1 valid (5 unit dari 30), tapi Item 2 melebihi stok (50 unit dari 10)
            $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
                ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 5, 'reason' => 'Retur 1'],
                ['consignment_detail_id' => $detailA2->id, 'quantity' => 50, 'reason' => 'Retur 2 berlebih'],
            ]);
            $this->fail('Seharusnya melempar InsufficientStockException');
        } catch (InsufficientStockException $e) {
            // Berhasil tertangkap
        }

        // Pastikan tidak ada record parsial yang tersimpan
        $this->assertEquals($initialReturns, ProductReturn::count());
        $this->assertEquals($initialDetails, ProductReturnDetail::count());
    }

    // =========================================================================
    // KELOMPOK 3: PERHITUNGAN STOK (19 - 26)
    // =========================================================================

    public function test_19_active_return_reduces_available_stock(): void
    {
        // Awalnya stok 30
        $this->assertEquals(30, $this->stockService->getAvailableStock($this->consignmentDetailA1));

        // Retur 8 unit diajukan
        $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 8, 'reason' => 'Sisa'],
        ]);

        // Stok berkurang menjadi 30 - 8 = 22
        $this->assertEquals(22, $this->stockService->getAvailableStock($this->consignmentDetailA1));
    }

    public function test_20_return_status_diterima_base_maintains_single_stock_deduction(): void
    {
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 8, 'reason' => 'Sisa'],
        ]);

        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_DITERIMA_BASE, 'Diterima', $this->adminBaseUser);

        // Tetap terpotong 8 unit (stok = 22), tidak berkurang ganda!
        $this->assertEquals(22, $this->stockService->getAvailableStock($this->consignmentDetailA1));
    }

    public function test_21_return_status_selesai_maintains_single_stock_deduction(): void
    {
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 8, 'reason' => 'Sisa'],
        ]);

        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_DITERIMA_BASE, 'Diterima', $this->adminBaseUser);
        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_SELESAI, 'Selesai', $this->adminBaseUser);

        // Tetap 22 unit
        $this->assertEquals(22, $this->stockService->getAvailableStock($this->consignmentDetailA1));
    }

    public function test_22_cancelled_return_restores_available_stock(): void
    {
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 8, 'reason' => 'Sisa'],
        ]);
        $this->assertEquals(22, $this->stockService->getAvailableStock($this->consignmentDetailA1));

        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_DIBATALKAN, 'Dibatalkan', $this->adminLapakUserA);

        // Stok kembali utuh 30 unit secara dinamis!
        $this->assertEquals(30, $this->stockService->getAvailableStock($this->consignmentDetailA1));
    }

    public function test_23_status_changes_do_not_cause_double_deduction(): void
    {
        $this->assertEquals(30, $this->stockService->getAvailableStock($this->consignmentDetailA1));

        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 10, 'reason' => 'Retur'],
        ]);
        $this->assertEquals(20, $this->stockService->getAvailableStock($this->consignmentDetailA1));

        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_DITERIMA_BASE, 'Diterima Base', $this->adminBaseUser);
        $this->assertEquals(20, $this->stockService->getAvailableStock($this->consignmentDetailA1));

        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_SELESAI, 'Selesai', $this->adminBaseUser);
        $this->assertEquals(20, $this->stockService->getAvailableStock($this->consignmentDetailA1));
    }

    public function test_24_cannot_return_more_than_remaining_stock_after_sales(): void
    {
        // Catat penjualan 22 unit dari 30 unit stok
        $dailySale = DailySale::create([
            'sale_date' => now()->toDateString(),
            'lapak_id' => $this->lapakA->id,
            'recorded_by_user_id' => $this->adminLapakUserA->id,
        ]);

        DailySaleDetail::create([
            'daily_sales_id' => $dailySale->id,
            'consignment_detail_id' => $this->consignmentDetailA1->id,
            'normal_qty' => 22,
            'promo_qty' => 0,
            'normal_member_price_snapshot' => 20000.00,
            'normal_owner_fee_snapshot' => 5000.00,
            'normal_selling_price_snapshot' => 25000.00,
            'promo_member_price_snapshot' => 0.00,
            'promo_owner_fee_snapshot' => 0.00,
            'promo_selling_price_snapshot' => 0.00,
        ]);

        // Sisa stok yang masih dapat diretur = 30 - 22 = 8 unit
        $this->assertEquals(8, $this->stockService->getAvailableStock($this->consignmentDetailA1));

        // Coba retur 9 unit -> Harus gagal
        $this->expectException(InsufficientStockException::class);
        $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 9, 'reason' => 'Melebihi sisa'],
        ]);
    }

    public function test_25_sales_normal_and_promo_combined_with_returns_calculate_exact_stock(): void
    {
        // 30 unit total
        // Penjualan: 10 normal, 5 promo = 15 terjual
        $dailySale = DailySale::create([
            'sale_date' => now()->toDateString(),
            'lapak_id' => $this->lapakA->id,
            'recorded_by_user_id' => $this->adminLapakUserA->id,
        ]);

        DailySaleDetail::create([
            'daily_sales_id' => $dailySale->id,
            'consignment_detail_id' => $this->consignmentDetailA1->id,
            'normal_qty' => 10,
            'promo_qty' => 5,
            'normal_member_price_snapshot' => 20000.00,
            'normal_owner_fee_snapshot' => 5000.00,
            'normal_selling_price_snapshot' => 25000.00,
            'promo_member_price_snapshot' => 18000.00,
            'promo_owner_fee_snapshot' => 4500.00,
            'promo_selling_price_snapshot' => 22500.00,
        ]);

        // Retur 1: 4 unit DIAJUKAN_LAPAK
        $ret1 = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 4, 'reason' => 'Retur 1'],
        ]);

        // Retur 2: 3 unit DITERIMA_BASE
        $ret2 = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 3, 'reason' => 'Retur 2'],
        ]);
        $this->returnService->updateStatus($ret2->id, ProductReturn::STATUS_DITERIMA_BASE, 'Diterima', $this->adminBaseUser);

        // Retur 3: 2 unit DIBATALKAN (tidak boleh mengurangi stok!)
        $ret3 = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 2, 'reason' => 'Retur 3'],
        ]);
        $this->returnService->updateStatus($ret3->id, ProductReturn::STATUS_DIBATALKAN, 'Batal', $this->adminLapakUserA);

        // Sisa stok = 30 - 10 (normal) - 5 (promo) - 4 (retur1) - 3 (retur2) = 8 unit
        $this->assertEquals(8, $this->stockService->getAvailableStock($this->consignmentDetailA1));
    }

    public function test_26_concurrency_stock_safety_between_sales_and_returns(): void
    {
        // 30 unit total
        // Retur 25 unit
        $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 25, 'reason' => 'Retur mayoritas'],
        ]);

        // Sisa tinggal 5 unit. Percobaan retur lagi sebesar 6 unit harus gagal
        $this->expectException(InsufficientStockException::class);
        $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 6, 'reason' => 'Melebihi sisa 5'],
        ]);
    }

    // =========================================================================
    // KELOMPOK 4: HISTORIS & AUTHORIZATION (27 - 33)
    // =========================================================================

    public function test_27_returns_do_not_delete_or_mutate_daily_sale_details(): void
    {
        $dailySale = DailySale::create([
            'sale_date' => now()->toDateString(),
            'lapak_id' => $this->lapakA->id,
            'recorded_by_user_id' => $this->adminLapakUserA->id,
        ]);

        $saleDetail = DailySaleDetail::create([
            'daily_sales_id' => $dailySale->id,
            'consignment_detail_id' => $this->consignmentDetailA1->id,
            'normal_qty' => 10,
            'promo_qty' => 0,
            'normal_member_price_snapshot' => 20000.00,
            'normal_owner_fee_snapshot' => 5000.00,
            'normal_selling_price_snapshot' => 25000.00,
            'promo_member_price_snapshot' => 0.00,
            'promo_owner_fee_snapshot' => 0.00,
            'promo_selling_price_snapshot' => 0.00,
        ]);

        // Ajukan retur sisa stok
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 5, 'reason' => 'Retur'],
        ]);
        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_DITERIMA_BASE, 'Diterima', $this->adminBaseUser);
        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_SELESAI, 'Selesai', $this->adminBaseUser);

        // Pastikan catatan penjualan harian sama sekali tidak tersentuh atau termutasi
        $this->assertDatabaseHas('daily_sales_details', [
            'id' => $saleDetail->id,
            'normal_qty' => 10,
            'promo_qty' => 0,
        ]);
        $this->assertEquals(1, DailySale::count());
        $this->assertEquals(1, DailySaleDetail::count());
    }

    public function test_28_daily_sale_price_snapshots_remain_intact_after_return(): void
    {
        $dailySale = DailySale::create([
            'sale_date' => now()->toDateString(),
            'lapak_id' => $this->lapakA->id,
            'recorded_by_user_id' => $this->adminLapakUserA->id,
        ]);

        $saleDetail = DailySaleDetail::create([
            'daily_sales_id' => $dailySale->id,
            'consignment_detail_id' => $this->consignmentDetailA1->id,
            'normal_qty' => 5,
            'promo_qty' => 0,
            'normal_member_price_snapshot' => 20000.00,
            'normal_owner_fee_snapshot' => 5000.00,
            'normal_selling_price_snapshot' => 25000.00,
            'promo_member_price_snapshot' => 0.00,
            'promo_owner_fee_snapshot' => 0.00,
            'promo_selling_price_snapshot' => 0.00,
        ]);

        // Retur diajukan
        $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 10, 'reason' => 'Retur'],
        ]);

        $freshSaleDetail = $saleDetail->fresh();
        $this->assertEquals('25000.00', $freshSaleDetail->normal_selling_price_snapshot);
        $this->assertEquals('20000.00', $freshSaleDetail->normal_member_price_snapshot);
        $this->assertEquals('5000.00', $freshSaleDetail->normal_owner_fee_snapshot);
    }

    public function test_29_paid_earnings_remain_immutable_after_returns(): void
    {
        $dailySale = DailySale::create([
            'sale_date' => now()->toDateString(),
            'lapak_id' => $this->lapakA->id,
            'recorded_by_user_id' => $this->adminLapakUserA->id,
        ]);

        $earning = MemberDailyEarning::create([
            'member_id' => $this->memberA->id,
            'daily_sales_id' => $dailySale->id,
            'shipping_tariff_id' => null,
            'total_qty' => 10,
            'gross_earning' => 200000.00,
            'shipping_fee' => 0.00,
            'net_earning' => 200000.00,
            'payment_status' => MemberDailyEarning::STATUS_SUDAH_DIBAYAR,
            'calculated_at' => now(),
        ]);

        // Proses retur
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 5, 'reason' => 'Retur'],
        ]);
        $this->returnService->updateStatus($ret->id, ProductReturn::STATUS_DITERIMA_BASE, 'Diterima', $this->adminBaseUser);

        $freshEarning = $earning->fresh();
        $this->assertEquals(MemberDailyEarning::STATUS_SUDAH_DIBAYAR, $freshEarning->payment_status);
        $this->assertEquals('200000.00', $freshEarning->net_earning);
    }

    public function test_30_member_cannot_view_returns_of_other_members(): void
    {
        // Retur untuk produk milik Member A di Lapak A
        $retA = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 5, 'reason' => 'Retur'],
        ]);

        // Member A berhak melihat detail retur produk miliknya
        $this->actingAs($this->memberUserA)->get(route('returns.show', $retA))->assertOk();

        // Member B TIDAK BERHAK melihat retur milik Member A (Anti-IDOR)
        $this->actingAs($this->memberUserB)->get(route('returns.show', $retA))->assertForbidden();
    }

    public function test_31_admin_lapak_cannot_view_returns_of_other_lapaks(): void
    {
        // Retur di Lapak B
        $retB = $this->returnService->createReturn($this->lapakB->id, $this->adminLapakUserB, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailB1->id, 'quantity' => 5, 'reason' => 'Retur Lapak B'],
        ]);

        // Admin Lapak A (hanya bertugas di Lapak A) mencoba akses retur Lapak B -> 403 Forbidden
        $this->actingAs($this->adminLapakUserA)->get(route('returns.show', $retB))->assertForbidden();

        // Admin Lapak B dapat melihatnya
        $this->actingAs($this->adminLapakUserB)->get(route('returns.show', $retB))->assertOk();
    }

    public function test_32_id_manipulation_blocked_by_policies(): void
    {
        // Member mencoba memanggil endpoint receive, cancel, atau complete dengan manipulasi ID
        $ret = $this->returnService->createReturn($this->lapakA->id, $this->adminLapakUserA, now()->toDateString(), [
            ['consignment_detail_id' => $this->consignmentDetailA1->id, 'quantity' => 5, 'reason' => 'Retur'],
        ]);

        $this->actingAs($this->memberUserA)->post(route('returns.receive', $ret))->assertForbidden();
        $this->actingAs($this->memberUserA)->post(route('returns.cancel', $ret))->assertForbidden();
        $this->actingAs($this->memberUserA)->post(route('returns.complete', $ret))->assertForbidden();
    }

    public function test_33_unauthorized_user_cannot_spoof_recorder_or_status(): void
    {
        // Admin Lapak A mencoba inject payload status=SELESAI dan recorded_by_user_id=1
        $response = $this->actingAs($this->adminLapakUserA)->post(route('returns.store'), [
            'lapak_id' => $this->lapakA->id,
            'return_date' => now()->toDateString(),
            'status' => ProductReturn::STATUS_SELESAI,
            'recorded_by_user_id' => 9999,
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetailA1->id,
                    'quantity' => 2,
                    'reason' => 'Retur spoofing attempt',
                ],
            ],
        ]);

        $ret = ProductReturn::first();
        $this->assertNotNull($ret);
        // Status HARUS DIAJUKAN_LAPAK dan recorded_by_user_id HARUS ID pengguna yang login
        $this->assertEquals(ProductReturn::STATUS_DIAJUKAN_LAPAK, $ret->status);
        $this->assertEquals($this->adminLapakUserA->id, $ret->recorded_by_user_id);
    }
}
