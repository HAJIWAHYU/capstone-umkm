<?php

namespace Tests\Feature;

use App\Exceptions\ImmutableEarningException;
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

class Phase7SettlementAndPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected Role $ownerRole;
    protected Role $adminBaseRole;
    protected Role $adminLapakRole;
    protected Role $memberRole;

    protected User $ownerUser;
    protected User $adminBaseUser;
    protected User $adminLapakUser;
    protected User $memberUserA;
    protected User $memberUserB;

    protected Member $memberA;
    protected Member $memberB;
    protected Lapak $lapakA;
    protected Lapak $lapakB;
    protected Product $productA;
    protected Product $productB;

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
            'lapak_name' => 'Lapak Sudirman',
            'address' => 'Jl. Sudirman 1',
            'use_shipping' => true,
            'is_active' => true,
        ]);

        $this->lapakB = Lapak::create([
            'lapak_name' => 'Lapak Thamrin',
            'address' => 'Jl. Thamrin 2',
            'use_shipping' => false,
            'is_active' => true,
        ]);

        // 2. Shipping Tariffs Setup (1-110 pcs)
        ShippingTariff::create(['min_qty' => 1, 'max_qty' => 10, 'shipping_fee' => 5000.00, 'is_active' => true]);
        ShippingTariff::create(['min_qty' => 11, 'max_qty' => 20, 'shipping_fee' => 10000.00, 'is_active' => true]);
        ShippingTariff::create(['min_qty' => 21, 'max_qty' => 50, 'shipping_fee' => 15000.00, 'is_active' => true]);
        ShippingTariff::create(['min_qty' => 51, 'max_qty' => 80, 'shipping_fee' => 20000.00, 'is_active' => true]);
        ShippingTariff::create(['min_qty' => 81, 'max_qty' => 110, 'shipping_fee' => 30000.00, 'is_active' => true]);

        // 3. Members
        $this->memberA = Member::create([
            'member_code' => 'MBR-SITI',
            'name' => 'Ibu Siti',
            'phone' => '081200000001',
            'is_active' => true,
        ]);

        $this->memberB = Member::create([
            'member_code' => 'MBR-BUDI',
            'name' => 'Pak Budi',
            'phone' => '081200000002',
            'is_active' => true,
        ]);

        // 4. Products
        $this->productA = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-KRIPIK-SITI',
            'product_name' => 'Keripik Tempe Siti',
            'member_price' => 10000.00,
            'default_owner_fee' => 2000.00,
            'is_active' => true,
        ]);

        $this->productB = Product::create([
            'member_id' => $this->memberB->id,
            'product_code' => 'PRD-KACANG-BUDI',
            'product_name' => 'Kacang Bawang Budi',
            'member_price' => 15000.00,
            'default_owner_fee' => 3000.00,
            'is_active' => true,
        ]);

        // 5. Users
        $this->ownerUser = User::create([
            'name' => 'Owner Utama',
            'email' => 'owner@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->ownerRole->id,
            'is_active' => true,
        ]);

        $this->adminBaseUser = User::create([
            'name' => 'Admin Base Pusat',
            'email' => 'base@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->adminBaseRole->id,
            'is_active' => true,
        ]);

        $this->adminLapakUser = User::create([
            'name' => 'Admin Lapak Sudirman',
            'email' => 'lapak@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->adminLapakRole->id,
            'is_active' => true,
        ]);

        $this->memberUserA = User::create([
            'name' => 'User Ibu Siti',
            'email' => 'siti@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->memberRole->id,
            'member_id' => $this->memberA->id,
            'is_active' => true,
        ]);

        $this->memberUserB = User::create([
            'name' => 'User Pak Budi',
            'email' => 'budi@umkm.test',
            'password' => bcrypt('password'),
            'role_id' => $this->memberRole->id,
            'member_id' => $this->memberB->id,
            'is_active' => true,
        ]);

        // Lapak assignments
        UserLapak::create([
            'user_id' => $this->adminLapakUser->id,
            'lapak_id' => $this->lapakA->id,
            'start_date' => '2026-10-25',
            'end_date' => null,
            'is_active' => true,
        ]);

        UserLapak::create([
            'user_id' => $this->adminLapakUser->id,
            'lapak_id' => $this->lapakB->id,
            'start_date' => '2026-10-25',
            'end_date' => null,
            'is_active' => true,
        ]);

        // Services
        $this->consignmentService = app(ConsignmentService::class);
        $this->dailySaleService = app(DailySaleService::class);
        $this->earningService = app(MemberDailyEarningService::class);
        $this->returnService = app(ReturnService::class);
        $this->paymentService = app(PaymentService::class);
        $this->stockService = app(StockService::class);
    }

    /**
     * Helper untuk membuat consignment, penjualan harian, dan kalkulasi earning
     */
    protected function createEarningForMember(
        Member $member,
        Product $product,
        Lapak $lapak,
        int $qty,
        string $saleDate = '2026-10-25'
    ): array {
        // 1. Catat titipan konsinyasi
        $consignment = $this->consignmentService->recordConsignment($this->adminBaseUser, [
            'member_id' => $member->id,
            'consignment_date' => $saleDate,
            'items' => [
                [
                    'product_id' => $product->id,
                    'lapak_id' => $lapak->id,
                    'quantity' => $qty + 30,
                ],
            ],
        ]);

        $consignmentDetail = $consignment->details->first();

        // 2. Catat penjualan harian
        $dailySale = $this->dailySaleService->recordDailySale($this->adminLapakUser, [
            'lapak_id' => $lapak->id,
            'sale_date' => $saleDate,
            'items' => [
                [
                    'consignment_detail_id' => $consignmentDetail->id,
                    'normal_qty' => $qty,
                    'promo_qty' => 0,
                ],
            ],
        ]);

        // 3. Generate earning
        $earnings = $this->earningService->generateAndStoreForDailySale($dailySale);
        $earning = $earnings->firstWhere('member_id', $member->id);

        return [$earning, $consignmentDetail, $dailySale];
    }

    /**
     * 1. OWNER dapat melihat earning siap dibayar.
     */
    public function test_owner_can_view_settlements_list(): void
    {
        [$earning] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakA, 10);

        $response = $this->actingAs($this->ownerUser)->get(route('settlements.index'));

        $response->assertOk();
        $response->assertSee('Settlement — Tagihan Siap Dicairkan');
        $response->assertSee($this->memberA->name);
        $response->assertDontSee('Bayar Sekaligus (Batch)');
        $response->assertDontSee('Cairkan Tagihan Ini');
        $this->get(route('payments.create'))->assertForbidden();
        $this->post(route('payments.store'), [
            'member_id' => $this->memberA->id,
            'earning_ids' => [$earning->id],
            'payment_date' => now()->toDateString(),
            'payment_method' => 'TRANSFER',
        ])->assertForbidden();
        $response->assertSee('Rp' . number_format((float) $earning->net_earning, 0, ',', '.'));
    }

    /**
     * 2. ADMIN_BASE dapat menjalankan workflow pembayaran sesuai policy.
     */
    public function test_admin_base_can_run_payment_workflow(): void
    {
        [$earning] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakA, 10);

        // Akses halaman create
        $createResponse = $this->actingAs($this->adminBaseUser)
            ->get(route('payments.create', ['member_id' => $this->memberA->id]));
        $createResponse->assertOk();
        $createResponse->assertSee($this->memberA->name);

        // Submit pembayaran
        $storeResponse = $this->actingAs($this->adminBaseUser)->post(route('payments.store'), [
            'member_id' => $this->memberA->id,
            'earning_ids' => [$earning->id],
            'payment_date' => now()->toDateString(),
            'payment_method' => 'TRANSFER',
            'notes' => 'Pencairan oleh Admin Base',
        ]);

        $storeResponse->assertRedirect();
        $payment = Payment::latest('id')->first();
        $this->assertNotNull($payment);
        $this->assertEquals((float) $earning->net_earning, (float) $payment->total_amount);
        $this->assertEquals(MemberDailyEarning::STATUS_SUDAH_DIBAYAR, $earning->fresh()->payment_status);
    }

    /**
     * 3. ADMIN_LAPAK dan MEMBER tidak dapat memproses pembayaran.
     */
    public function test_admin_lapak_and_member_cannot_process_payment(): void
    {
        [$earning] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakA, 10);

        $payload = [
            'member_id' => $this->memberA->id,
            'earning_ids' => [$earning->id],
            'payment_date' => now()->toDateString(),
            'payment_method' => 'TRANSFER',
        ];

        // Admin Lapak Forbidden
        $this->actingAs($this->adminLapakUser)->get(route('settlements.index'))->assertForbidden();
        $this->actingAs($this->adminLapakUser)->get(route('payments.create'))->assertForbidden();
        $this->actingAs($this->adminLapakUser)->post(route('payments.store'), $payload)->assertForbidden();

        // Member Forbidden
        $this->actingAs($this->memberUserA)->get(route('settlements.index'))->assertForbidden();
        $this->actingAs($this->memberUserA)->get(route('payments.create'))->assertForbidden();
        $this->actingAs($this->memberUserA)->post(route('payments.store'), $payload)->assertForbidden();
    }

    /**
     * 4. Pembayaran penuh atas satu earning berhasil.
     */
    public function test_full_payment_of_single_earning_succeeds(): void
    {
        // 10 pcs Siti @ base 10.000 = 100.000. Ongkir Lapak A 10 pcs = 5.000. Net = 95.000
        [$earning] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakA, 10);

        $response = $this->actingAs($this->adminBaseUser)->post(route('payments.store'), [
            'member_id' => $this->memberA->id,
            'earning_ids' => [$earning->id],
            'payment_date' => '2026-10-26',
            'payment_method' => 'TRANSFER',
            'notes' => 'Pelunasan Siti',
        ]);

        $response->assertRedirect();
        $payment = Payment::where('member_id', $this->memberA->id)->firstOrFail();
        $this->assertEquals(95000.00, (float) $payment->total_amount);
        $this->assertCount(1, $payment->details);
        $this->assertEquals(95000.00, (float) $payment->details->first()->amount_paid);
        $this->assertEquals(MemberDailyEarning::STATUS_SUDAH_DIBAYAR, $earning->fresh()->payment_status);
    }

    /**
     * 5. Pembayaran batch atas beberapa earning anggota yang sama berhasil.
     */
    public function test_batch_payment_of_multiple_earnings_for_same_member_succeeds(): void
    {
        // Earning 1: 10 pcs Siti di Lapak A = 95.000
        [$earning1] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakA, 10, '2026-10-25');

        // Earning 2: 5 pcs Siti di Lapak B (tanpa ongkir) = 5 * 10.000 = 50.000
        [$earning2] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakB, 5, '2026-10-26');

        $response = $this->actingAs($this->adminBaseUser)->post(route('payments.store'), [
            'member_id' => $this->memberA->id,
            'earning_ids' => [$earning1->id, $earning2->id],
            'payment_date' => '2026-10-27',
            'payment_method' => 'TUNAI',
            'notes' => 'Batch settlement 2 rekap',
        ]);

        $response->assertRedirect();
        $payment = Payment::where('member_id', $this->memberA->id)->firstOrFail();
        // Total = 95.000 + 50.000 = 145.000
        $this->assertEquals(145000.00, (float) $payment->total_amount);
        $this->assertCount(2, $payment->details);
        $this->assertEquals(MemberDailyEarning::STATUS_SUDAH_DIBAYAR, $earning1->fresh()->payment_status);
        $this->assertEquals(MemberDailyEarning::STATUS_SUDAH_DIBAYAR, $earning2->fresh()->payment_status);
    }

    /**
     * 6. Pembayaran lintas anggota ditolak.
     */
    public function test_cross_member_batch_payment_is_rejected(): void
    {
        [$earningA] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakA, 10, '2026-10-25');
        [$earningB] = $this->createEarningForMember($this->memberB, $this->productB, $this->lapakA, 10, '2026-10-26');

        // Coba bayar earning A dan earning B sekaligus dalam satu transaksi member A
        $response = $this->actingAs($this->adminBaseUser)->post(route('payments.store'), [
            'member_id' => $this->memberA->id,
            'earning_ids' => [$earningA->id, $earningB->id],
            'payment_date' => now()->toDateString(),
            'payment_method' => 'TRANSFER',
        ]);

        $response->assertSessionHasErrors('error');
        $this->assertEquals(0, Payment::count());
        $this->assertEquals(0, PaymentDetail::count());
        $this->assertEquals(MemberDailyEarning::STATUS_BELUM_DIBAYAR, $earningA->fresh()->payment_status);
        $this->assertEquals(MemberDailyEarning::STATUS_BELUM_DIBAYAR, $earningB->fresh()->payment_status);
    }

    /**
     * 7. Earning yang sudah dibayar tidak dapat dibayar lagi.
     */
    public function test_already_paid_earning_cannot_be_paid_again(): void
    {
        [$earning] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakA, 10);

        // Pembayaran pertama berhasil
        $this->actingAs($this->adminBaseUser)->post(route('payments.store'), [
            'member_id' => $this->memberA->id,
            'earning_ids' => [$earning->id],
            'payment_date' => now()->toDateString(),
            'payment_method' => 'TRANSFER',
        ]);

        $this->assertEquals(1, Payment::count());

        // Pembayaran kedua untuk earning yang sama harus ditolak
        $response = $this->actingAs($this->adminBaseUser)->post(route('payments.store'), [
            'member_id' => $this->memberA->id,
            'earning_ids' => [$earning->id],
            'payment_date' => now()->toDateString(),
            'payment_method' => 'TRANSFER',
        ]);

        $response->assertSessionHasErrors('error');
        $this->assertEquals(1, Payment::count());
        $this->assertEquals(1, PaymentDetail::count());
    }

    /**
     * 8. Manipulasi nominal di request tidak mengubah total pembayaran yang diproses.
     */
    public function test_amount_manipulation_in_request_is_ignored_by_server(): void
    {
        [$earning] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakA, 10);
        $expectedNet = (float) $earning->net_earning;

        // Kirim manipulasi payload jahat seperti total_amount = Rp 1.000 atau Rp 999.999.999
        $response = $this->actingAs($this->adminBaseUser)->post(route('payments.store'), [
            'member_id' => $this->memberA->id,
            'earning_ids' => [$earning->id],
            'total_amount' => 1000.00,
            'amount_paid' => 1000.00,
            'payment_date' => now()->toDateString(),
            'payment_method' => 'TRANSFER',
        ]);

        $response->assertRedirect();
        $payment = Payment::where('member_id', $this->memberA->id)->firstOrFail();
        // Server tetap menghitung total sesuai nilai sah di database (expectedNet)
        $this->assertEquals($expectedNet, (float) $payment->total_amount);
        $this->assertEquals($expectedNet, (float) $payment->details->first()->amount_paid);
    }

    /**
     * 9. Request dengan ID earning duplikat atau earning yang tidak valid ditangani dengan aman.
     */
    public function test_duplicate_earning_ids_handled_safely_without_inflating_total(): void
    {
        [$earning] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakA, 10);
        $expectedNet = (float) $earning->net_earning;

        // Request mengirim ID yang sama dua kali: [id, id]
        $response = $this->actingAs($this->adminBaseUser)->post(route('payments.store'), [
            'member_id' => $this->memberA->id,
            'earning_ids' => [$earning->id, $earning->id],
            'payment_date' => now()->toDateString(),
            'payment_method' => 'TRANSFER',
        ]);

        $response->assertRedirect();
        $payment = Payment::where('member_id', $this->memberA->id)->firstOrFail();
        // Total harus tetap setara 1 kali earning, tidak double
        $this->assertEquals($expectedNet, (float) $payment->total_amount);
        $this->assertCount(1, $payment->details);
    }

    /**
     * 10. Kegagalan pada salah satu bagian transaksi tidak meninggalkan header, detail, atau status earning yang setengah tersimpan.
     */
    public function test_payment_failure_rolls_back_atomically(): void
    {
        [$earningValid] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakA, 10);

        // Gabungkan earning valid dengan ID fiktif yang tidak ada
        $response = $this->actingAs($this->adminBaseUser)->post(route('payments.store'), [
            'member_id' => $this->memberA->id,
            'earning_ids' => [$earningValid->id, 999999],
            'payment_date' => now()->toDateString(),
            'payment_method' => 'TRANSFER',
        ]);

        // Validasi form request akan menolak exists:member_daily_earnings,id
        $response->assertSessionHasErrors('earning_ids.1');
        $this->assertEquals(0, Payment::count());
        $this->assertEquals(0, PaymentDetail::count());
        $this->assertEquals(MemberDailyEarning::STATUS_BELUM_DIBAYAR, $earningValid->fresh()->payment_status);
    }

    /**
     * 11. IDOR pada halaman detail dan bukti pembayaran ditolak.
     */
    public function test_idor_protection_on_payment_detail_and_receipt(): void
    {
        [$earningA] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakA, 10);
        $paymentA = $this->paymentService->processPayment(
            $this->adminBaseUser->id,
            $this->memberA->id,
            [$earningA->id],
            now()->toDateString()
        );

        // Member B mengakses pembayaran milik Member A -> 403 Forbidden
        $this->actingAs($this->memberUserB)->get(route('payments.show', $paymentA))->assertForbidden();
        $this->actingAs($this->memberUserB)->get(route('payments.print', $paymentA))->assertForbidden();

        // Member A mengakses pembayarannya sendiri -> 200 OK
        $this->actingAs($this->memberUserA)->get(route('payments.show', $paymentA))->assertOk();
        $this->actingAs($this->memberUserA)->get(route('payments.print', $paymentA))->assertOk();

        // Owner & Admin Base dapat mengakses -> 200 OK
        $this->actingAs($this->ownerUser)->get(route('payments.show', $paymentA))->assertOk();
        $this->actingAs($this->adminBaseUser)->get(route('payments.print', $paymentA))->assertOk();
    }

    /**
     * 12. Barang retur rusak tidak menimbulkan penalti atau potongan earning.
     */
    public function test_damaged_returned_goods_incur_no_penalty_or_earning_deduction(): void
    {
        // 1. Konsinyasi & Penjualan 10 pcs
        [$earning, $consignmentDetail] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakA, 10);

        $initialNetEarning = (float) $earning->net_earning;
        $this->assertEquals(95000.00, $initialNetEarning); // 10*10.000 - 5.000 ongkir

        // 2. Retur 5 pcs barang rusak dari Lapak A
        $productReturn = $this->returnService->createReturn(
            $this->lapakA->id,
            $this->adminLapakUser,
            '2026-10-26',
            [
                [
                    'consignment_detail_id' => $consignmentDetail->id,
                    'quantity' => 5,
                    'reason' => 'Barang cacat kemasan pecah',
                ],
            ]
        );

        $this->assertSame(ProductReturn::STATUS_SELESAI, $productReturn->status);

        // 4. Pastikan earning tetap utuh dan tidak ada pemotongan/penalti pada member
        $earningFresh = $earning->fresh();
        $this->assertEquals($initialNetEarning, (float) $earningFresh->net_earning);

        // 5. Pembayaran mencairkan nilai utuh tanpa penalti
        $payment = $this->paymentService->processPayment(
            $this->adminBaseUser->id,
            $this->memberA->id,
            [$earningFresh->id],
            now()->toDateString()
        );
        $this->assertEquals(95000.00, (float) $payment->total_amount);
    }

    /**
     * 13. Batas ongkir di atas 110 pcs tetap ditolak dengan aman tanpa membuat earning parsial.
     */
    public function test_shipping_above_110_pcs_is_safely_rejected_without_partial_earning(): void
    {
        // Konsinyasi 150 pcs
        $consignment = $this->consignmentService->recordConsignment($this->adminBaseUser, [
            'member_id' => $this->memberA->id,
            'consignment_date' => '2026-10-25',
            'items' => [
                [
                    'product_id' => $this->productA->id,
                    'lapak_id' => $this->lapakA->id,
                    'quantity' => 150,
                ],
            ],
        ]);
        $consignmentDetail = $consignment->details->first();

        // Penjualan 120 pcs di Lapak A (Lapak A menggunakan shipping)
        $dailySale = $this->dailySaleService->recordDailySale($this->adminLapakUser, [
            'lapak_id' => $this->lapakA->id,
            'sale_date' => '2026-10-25',
            'items' => [
                [
                    'consignment_detail_id' => $consignmentDetail->id,
                    'normal_qty' => 120,
                    'promo_qty' => 0,
                ],
            ],
        ]);

        // Perhitungan ongkir dan earning harus gagal dengan InvalidArgumentException (wrapping OutOfTariffRangeException)
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('melebihi batas tarif ongkir maksimal');
        $this->earningService->generateAndStoreForDailySale($dailySale);

        // Verifikasi tidak ada earning parsial tersimpan
        $this->assertEquals(0, MemberDailyEarning::where('daily_sales_id', $dailySale->id)->count());
    }

    /**
     * 14. Histori pembayaran dan earning tetap konsisten setelah pembayaran.
     */
    public function test_payment_and_earning_history_remains_consistent_and_immutable(): void
    {
        [$earning] = $this->createEarningForMember($this->memberA, $this->productA, $this->lapakA, 10);

        $payment = $this->paymentService->processPayment(
            $this->adminBaseUser->id,
            $this->memberA->id,
            [$earning->id],
            '2026-10-26'
        );

        // 1. Cek konsistensi total
        $this->assertEquals(
            (float) $payment->total_amount,
            (float) PaymentDetail::where('payment_id', $payment->id)->sum('amount_paid')
        );

        // 2. Cek integritas relasi
        $this->assertEquals($this->memberA->id, $payment->member_id);
        $this->assertEquals($this->adminBaseUser->id, $payment->processed_by_user_id);
        $this->assertEquals(MemberDailyEarning::STATUS_SUDAH_DIBAYAR, $earning->fresh()->payment_status);

        // 3. Earning yang sudah dibayar tidak boleh diubah (Immutable)
        $this->expectException(ImmutableEarningException::class);
        $earning->fresh()->update([
            'net_earning' => 50000.00,
        ]);
    }
}
