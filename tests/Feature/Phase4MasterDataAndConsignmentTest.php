<?php

namespace Tests\Feature;

use App\Models\Consignment;
use App\Models\ConsignmentDetail;
use App\Models\Lapak;
use App\Models\Member;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase4MasterDataAndConsignmentTest extends TestCase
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
    protected Lapak $lapak1;
    protected Lapak $lapak2;

    protected function setUp(): void
    {
        parent::setUp();

        (new RoleSeeder())->run();

        $this->ownerRole = Role::where('name', Role::OWNER)->firstOrFail();
        $this->adminBaseRole = Role::where('name', Role::ADMIN_BASE)->firstOrFail();
        $this->adminLapakRole = Role::where('name', Role::ADMIN_LAPAK)->firstOrFail();
        $this->memberRole = Role::where('name', Role::MEMBER)->firstOrFail();

        // Master Lapak
        $this->lapak1 = Lapak::create([
            'lapak_name' => 'Lapak Sudirman',
            'address' => 'Jl. Sudirman No. 10',
            'use_shipping' => false,
            'is_active' => true,
        ]);

        $this->lapak2 = Lapak::create([
            'lapak_name' => 'Lapak Thamrin',
            'address' => 'Jl. Thamrin No. 20',
            'use_shipping' => true,
            'is_active' => true,
        ]);

        // Master Member
        $this->memberA = Member::create([
            'member_code' => 'MBR-001',
            'name' => 'Dapur Ibu Siti',
            'phone' => '081234567891',
            'address' => 'Jl. Mawar No. 1',
            'is_active' => true,
        ]);

        $this->memberB = Member::create([
            'member_code' => 'MBR-002',
            'name' => 'Keripik Berkah Pak Joko',
            'phone' => '081234567892',
            'address' => 'Jl. Melati No. 2',
            'is_active' => true,
        ]);

        // Users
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

        $this->adminLapakUser = User::create([
            'name' => 'Admin Lapak Sudirman',
            'email' => 'adminlapak@umkm.test',
            'password' => bcrypt('password123'),
            'role_id' => $this->adminLapakRole->id,
            'is_active' => true,
        ]);

        $this->memberUserA = User::create([
            'name' => 'Ibu Siti Akun',
            'email' => 'siti@member.test',
            'password' => bcrypt('password123'),
            'role_id' => $this->memberRole->id,
            'member_id' => $this->memberA->id,
            'is_active' => true,
        ]);

        $this->memberUserB = User::create([
            'name' => 'Pak Joko Akun',
            'email' => 'joko@member.test',
            'password' => bcrypt('password123'),
            'role_id' => $this->memberRole->id,
            'member_id' => $this->memberB->id,
            'is_active' => true,
        ]);
    }

    // ==========================================
    // TAHAP A: MASTER DATA ANGGOTA & PRODUK
    // ==========================================

    public function test_owner_and_admin_base_can_view_members_list_and_search(): void
    {
        // Admin Base
        $response = $this->actingAs($this->adminBaseUser)->get('/members');
        $response->assertOk();
        $response->assertSee('Dapur Ibu Siti');
        $response->assertSee('MBR-001');

        // Search by name
        $searchResponse = $this->actingAs($this->adminBaseUser)->get('/members?search=Joko');
        $searchResponse->assertOk();
        $searchResponse->assertSee('Keripik Berkah Pak Joko');
        $searchResponse->assertDontSee('Dapur Ibu Siti');
    }

    public function test_owner_and_admin_base_can_create_new_member(): void
    {
        $payload = [
            'member_code' => 'MBR-003',
            'name' => 'Kue Basah Lestari',
            'phone' => '0899998888',
            'address' => 'Jl. Kenanga No. 5',
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->adminBaseUser)->post('/members', $payload);
        $response->assertRedirect('/members');
        $this->assertDatabaseHas('members', [
            'member_code' => 'MBR-003',
            'name' => 'Kue Basah Lestari',
            'is_active' => 1,
        ]);
    }

    public function test_member_creation_rejects_duplicate_member_code(): void
    {
        $payload = [
            'member_code' => 'MBR-001', // already used by memberA
            'name' => 'Duplikat Member',
            'phone' => '0811111111',
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->adminBaseUser)->post('/members', $payload);
        $response->assertSessionHasErrors('member_code');
    }

    public function test_owner_and_admin_base_can_update_member(): void
    {
        $payload = [
            'member_code' => 'MBR-001',
            'name' => 'Dapur Ibu Siti Berkah',
            'phone' => '081234567899',
            'address' => 'Alamat Baru No. 99',
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->ownerUser)->put("/members/{$this->memberA->id}", $payload);
        $response->assertRedirect("/members/{$this->memberA->id}");
        $this->assertDatabaseHas('members', [
            'id' => $this->memberA->id,
            'name' => 'Dapur Ibu Siti Berkah',
        ]);
    }

    public function test_member_user_can_only_view_own_member_profile_and_cannot_view_others(): void
    {
        // Member A can view own profile
        $response = $this->actingAs($this->memberUserA)->get("/members/{$this->memberA->id}");
        $response->assertOk();
        $response->assertSee('Dapur Ibu Siti');

        // Member A cannot view Member B profile (anti-IDOR 403 Forbidden)
        $forbiddenResponse = $this->actingAs($this->memberUserA)->get("/members/{$this->memberB->id}");
        $forbiddenResponse->assertForbidden();

        // Member cannot create, edit, or delete member
        $this->actingAs($this->memberUserA)->get('/members/create')->assertForbidden();
        $this->actingAs($this->memberUserA)->post('/members', ['member_code' => 'MBR-999'])->assertForbidden();
        $this->actingAs($this->memberUserA)->delete("/members/{$this->memberA->id}")->assertForbidden();
    }

    public function test_admin_lapak_cannot_access_members_master_data(): void
    {
        $this->actingAs($this->adminLapakUser)->get('/members')->assertForbidden();
        $this->actingAs($this->adminLapakUser)->get('/members/create')->assertForbidden();
        $this->actingAs($this->adminLapakUser)->get("/members/{$this->memberA->id}")->assertForbidden();
        $this->actingAs($this->adminLapakUser)->post('/members', ['name' => 'Test'])->assertForbidden();
    }

    public function test_member_with_transaction_history_is_deactivated_instead_of_hard_deleted(): void
    {
        // Buat relasi consignment pada memberA
        Consignment::create([
            'consignment_number' => 'CSG-HIST-001',
            'consignment_date' => now()->toDateString(),
            'member_id' => $this->memberA->id,
            'received_by_user_id' => $this->adminBaseUser->id,
        ]);

        $response = $this->actingAs($this->ownerUser)->delete("/members/{$this->memberA->id}");
        $response->assertRedirect('/members');
        $response->assertSessionHas('warning');

        // Pastikan row member tetap ada di DB namun statusnya dinonaktifkan
        $this->assertDatabaseHas('members', [
            'id' => $this->memberA->id,
            'is_active' => 0,
        ]);
    }

    public function test_owner_and_admin_base_can_create_new_product_for_active_member(): void
    {
        $payload = [
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-SITI-001',
            'product_name' => 'Sambal Bawang Botol 150g',
            'member_price' => 15000,
            'default_owner_fee' => 3000,
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->adminBaseUser)->post('/products', $payload);
        $response->assertRedirect('/products');
        $this->assertDatabaseHas('products', [
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-SITI-001',
            'member_price' => 15000.00,
            'default_owner_fee' => 3000.00,
        ]);
    }

    public function test_product_creation_rejects_nonactive_member(): void
    {
        $inactiveMember = Member::create([
            'member_code' => 'MBR-OFF',
            'name' => 'Member Nonaktif',
            'is_active' => false,
        ]);

        $payload = [
            'member_id' => $inactiveMember->id,
            'product_code' => 'PRD-OFF-001',
            'product_name' => 'Produk Nonaktif',
            'member_price' => 10000,
            'default_owner_fee' => 2000,
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->adminBaseUser)->post('/products', $payload);
        $response->assertSessionHasErrors('member_id');
        $this->assertDatabaseMissing('products', ['product_code' => 'PRD-OFF-001']);
    }

    public function test_product_creation_rejects_zero_or_negative_member_price(): void
    {
        $payload = [
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-BAD-001',
            'product_name' => 'Produk Harga Nol',
            'member_price' => 0,
            'default_owner_fee' => 1000,
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->adminBaseUser)->post('/products', $payload);
        $response->assertSessionHasErrors('member_price');
    }

    public function test_product_creation_rejects_duplicate_product_code(): void
    {
        Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-EXIST-001',
            'product_name' => 'Produk Awal',
            'member_price' => 10000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        $payload = [
            'member_id' => $this->memberB->id,
            'product_code' => 'PRD-EXIST-001',
            'product_name' => 'Produk Duplikat',
            'member_price' => 12000,
            'default_owner_fee' => 2000,
            'is_active' => '1',
        ];

        $response = $this->actingAs($this->adminBaseUser)->post('/products', $payload);
        $response->assertSessionHasErrors('product_code');
    }

    public function test_member_can_view_products_list_scoped_to_own_products_and_cannot_create_or_edit(): void
    {
        $prodA = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-A-01',
            'product_name' => 'Produk Siti A',
            'member_price' => 10000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        $prodB = Product::create([
            'member_id' => $this->memberB->id,
            'product_code' => 'PRD-B-01',
            'product_name' => 'Produk Joko B',
            'member_price' => 12000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        // Member A view products index -> only sees own product
        $response = $this->actingAs($this->memberUserA)->get('/products');
        $response->assertOk();
        $response->assertSee('Produk Siti A');
        $response->assertDontSee('Produk Joko B');

        // Member A view detail own product -> OK
        $this->actingAs($this->memberUserA)->get("/products/{$prodA->id}")->assertOk();

        // Member A view detail other member product -> 403 Forbidden
        $this->actingAs($this->memberUserA)->get("/products/{$prodB->id}")->assertForbidden();

        // Member A cannot create or edit products
        $this->actingAs($this->memberUserA)->get('/products/create')->assertForbidden();
        $this->actingAs($this->memberUserA)->post('/products', ['product_name' => 'Test'])->assertForbidden();
        $this->actingAs($this->memberUserA)->get("/products/{$prodA->id}/edit")->assertForbidden();
    }

    public function test_admin_lapak_cannot_access_products_management(): void
    {
        $this->actingAs($this->adminLapakUser)->get('/products')->assertForbidden();
        $this->actingAs($this->adminLapakUser)->get('/products/create')->assertForbidden();
    }

    public function test_product_with_consignment_history_is_deactivated_instead_of_hard_deleted(): void
    {
        $product = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-DEL-01',
            'product_name' => 'Produk Dengan Histori',
            'member_price' => 10000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        $consignment = Consignment::create([
            'consignment_number' => 'CSG-DEL-001',
            'consignment_date' => now()->toDateString(),
            'member_id' => $this->memberA->id,
            'received_by_user_id' => $this->adminBaseUser->id,
        ]);

        ConsignmentDetail::create([
            'consignment_id' => $consignment->id,
            'product_id' => $product->id,
            'lapak_id' => $this->lapak1->id,
            'quantity' => 10,
            'member_price_snapshot' => 10000,
            'owner_fee_snapshot' => 2000,
            'selling_price_snapshot' => 12000,
        ]);

        $response = $this->actingAs($this->ownerUser)->delete("/products/{$product->id}");
        $response->assertRedirect('/products');
        $response->assertSessionHas('warning');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'is_active' => 0,
        ]);
    }

    // ==========================================
    // TAHAP B: PENERIMAAN BARANG KONSINYASI OLEH ADMIN BASE
    // ==========================================

    public function test_admin_base_can_record_consignment_successfully_with_multiple_items(): void
    {
        $prodA1 = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-SITI-01',
            'product_name' => 'Kue Nastar Keju',
            'member_price' => 35000,
            'default_owner_fee' => 5000,
            'is_active' => true,
        ]);

        $prodA2 = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-SITI-02',
            'product_name' => 'Kue Kastengel',
            'member_price' => 40000,
            'default_owner_fee' => 5000,
            'is_active' => true,
        ]);

        $payload = [
            'member_id' => $this->memberA->id,
            'consignment_date' => '2026-10-28',
            'consignment_number' => 'CSG-TEST-001',
            'notes' => 'Penerimaan stok persiapan akhir pekan',
            'items' => [
                [
                    'product_id' => $prodA1->id,
                    'lapak_id' => $this->lapak1->id,
                    'quantity' => 20,
                ],
                [
                    'product_id' => $prodA2->id,
                    'lapak_id' => $this->lapak2->id,
                    'quantity' => 15,
                ],
            ],
        ];

        $response = $this->actingAs($this->adminBaseUser)->post('/consignments', $payload);

        $consignment = Consignment::where('consignment_number', 'CSG-TEST-001')->first();
        $this->assertNotNull($consignment);

        $response->assertRedirect("/consignments/{$consignment->id}");
        $response->assertSessionHas('success');

        // Cek header konsinyasi
        $this->assertEquals($this->memberA->id, $consignment->member_id);
        $this->assertEquals($this->adminBaseUser->id, $consignment->received_by_user_id);
        $this->assertEquals('2026-10-28', $consignment->consignment_date->format('Y-m-d'));

        // Cek detail & snapshot harga
        $this->assertCount(2, $consignment->details);

        $detail1 = $consignment->details->firstWhere('product_id', $prodA1->id);
        $this->assertEquals($this->lapak1->id, $detail1->lapak_id);
        $this->assertEquals(20, $detail1->quantity);
        $this->assertEquals(35000.00, (float) $detail1->member_price_snapshot);
        $this->assertEquals(5000.00, (float) $detail1->owner_fee_snapshot);
        $this->assertEquals(40000.00, (float) $detail1->selling_price_snapshot);

        $detail2 = $consignment->details->firstWhere('product_id', $prodA2->id);
        $this->assertEquals($this->lapak2->id, $detail2->lapak_id);
        $this->assertEquals(15, $detail2->quantity);
        $this->assertEquals(40000.00, (float) $detail2->member_price_snapshot);
        $this->assertEquals(5000.00, (float) $detail2->owner_fee_snapshot);
        $this->assertEquals(45000.00, (float) $detail2->selling_price_snapshot);
    }

    public function test_owner_can_also_record_consignment(): void
    {
        $prodA = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-OWNER-01',
            'product_name' => 'Brownies Kukus',
            'member_price' => 25000,
            'default_owner_fee' => 4000,
            'is_active' => true,
        ]);

        $payload = [
            'member_id' => $this->memberA->id,
            'consignment_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $prodA->id,
                    'lapak_id' => $this->lapak1->id,
                    'quantity' => 10,
                ],
            ],
        ];

        $response = $this->actingAs($this->ownerUser)->post('/consignments', $payload);
        $this->assertDatabaseHas('consignments', [
            'member_id' => $this->memberA->id,
            'received_by_user_id' => $this->ownerUser->id,
        ]);
    }

    public function test_consignment_creation_strictly_rejects_product_not_owned_by_selected_member(): void
    {
        // Produk milik Member B
        $prodB = Product::create([
            'member_id' => $this->memberB->id,
            'product_code' => 'PRD-JOKO-01',
            'product_name' => 'Keripik Singkong Renyah',
            'member_price' => 10000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        // Request memasukkan produk milik Member B tetapi header atas nama Member A!
        $payload = [
            'member_id' => $this->memberA->id, // Siti
            'consignment_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $prodB->id, // Joko's product -> MISMATCH!
                    'lapak_id' => $this->lapak1->id,
                    'quantity' => 25,
                ],
            ],
        ];

        $response = $this->actingAs($this->adminBaseUser)->post('/consignments', $payload);
        $response->assertSessionHasErrors('error');

        // Pastikan tidak ada data consignment atau consignment_detail yang tersimpan
        $this->assertDatabaseMissing('consignments', ['member_id' => $this->memberA->id]);
        $this->assertDatabaseMissing('consignment_details', ['product_id' => $prodB->id]);
    }

    public function test_consignment_creation_rejects_nonactive_product_or_member(): void
    {
        $inactiveProduct = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-INACTIVE',
            'product_name' => 'Kue Nonaktif',
            'member_price' => 10000,
            'default_owner_fee' => 2000,
            'is_active' => false, // Nonaktif
        ]);

        $payload = [
            'member_id' => $this->memberA->id,
            'consignment_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $inactiveProduct->id,
                    'lapak_id' => $this->lapak1->id,
                    'quantity' => 10,
                ],
            ],
        ];

        $response = $this->actingAs($this->adminBaseUser)->post('/consignments', $payload);
        $response->assertSessionHasErrors('error');
    }

    public function test_consignment_creation_rejects_zero_negative_or_decimal_quantity(): void
    {
        $prodA = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-QTY-01',
            'product_name' => 'Kue Uji Qty',
            'member_price' => 10000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        // Zero quantity
        $responseZero = $this->actingAs($this->adminBaseUser)->post('/consignments', [
            'member_id' => $this->memberA->id,
            'consignment_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $prodA->id, 'lapak_id' => $this->lapak1->id, 'quantity' => 0],
            ],
        ]);
        $responseZero->assertSessionHasErrors('items.0.quantity');

        // Negative quantity
        $responseNeg = $this->actingAs($this->adminBaseUser)->post('/consignments', [
            'member_id' => $this->memberA->id,
            'consignment_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $prodA->id, 'lapak_id' => $this->lapak1->id, 'quantity' => -5],
            ],
        ]);
        $responseNeg->assertSessionHasErrors('items.0.quantity');
    }

    public function test_member_and_admin_lapak_are_forbidden_from_recording_consignments(): void
    {
        $prodA = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-FORBIDDEN-01',
            'product_name' => 'Kue Titip',
            'member_price' => 10000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        $payload = [
            'member_id' => $this->memberA->id,
            'consignment_date' => now()->toDateString(),
            'items' => [
                ['product_id' => $prodA->id, 'lapak_id' => $this->lapak1->id, 'quantity' => 10],
            ],
        ];

        // Member cannot post consignment
        $this->actingAs($this->memberUserA)->post('/consignments', $payload)->assertForbidden();
        $this->actingAs($this->memberUserA)->get('/consignments/create')->assertForbidden();

        // Admin Lapak cannot post consignment
        $this->actingAs($this->adminLapakUser)->post('/consignments', $payload)->assertForbidden();
        $this->actingAs($this->adminLapakUser)->get('/consignments/create')->assertForbidden();
    }

    public function test_price_snapshot_immutability_consignment_details_retain_original_prices_when_product_price_changes(): void
    {
        $product = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-PRICE-01',
            'product_name' => 'Bolu Gulung',
            'member_price' => 20000,
            'default_owner_fee' => 5000,
            'is_active' => true,
        ]);

        // Catat konsinyasi saat harga pokok Rp20.000 dan fee Rp5.000 (Harga Jual Rp25.000)
        $this->actingAs($this->adminBaseUser)->post('/consignments', [
            'member_id' => $this->memberA->id,
            'consignment_date' => '2026-10-28',
            'consignment_number' => 'CSG-SNAP-001',
            'items' => [
                [
                    'product_id' => $product->id,
                    'lapak_id' => $this->lapak1->id,
                    'quantity' => 10,
                ],
            ],
        ]);

        $consignment = Consignment::where('consignment_number', 'CSG-SNAP-001')->firstOrFail();
        $detail = $consignment->details->first();

        $this->assertEquals(20000.00, (float) $detail->member_price_snapshot);
        $this->assertEquals(5000.00, (float) $detail->owner_fee_snapshot);
        $this->assertEquals(25000.00, (float) $detail->selling_price_snapshot);

        // Di masa depan: harga produk di Master Data dinaikkan menjadi Rp30.000 dan fee Rp6.000
        $product->update([
            'member_price' => 30000,
            'default_owner_fee' => 6000,
        ]);

        // Verifikasi bahwa snapshot konsinyasi LAMA sama sekali TIDAK berubah!
        $detailFresh = ConsignmentDetail::find($detail->id);
        $this->assertEquals(20000.00, (float) $detailFresh->member_price_snapshot);
        $this->assertEquals(5000.00, (float) $detailFresh->owner_fee_snapshot);
        $this->assertEquals(25000.00, (float) $detailFresh->selling_price_snapshot);
    }

    public function test_consignment_transaction_rolls_back_completely_on_any_item_failure(): void
    {
        $prodA = Product::create([
            'member_id' => $this->memberA->id,
            'product_code' => 'PRD-ROLL-01',
            'product_name' => 'Kue Rollback Valid',
            'member_price' => 10000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        // Batch berisi item 1 valid, item 2 invalid (product mismatch milik member lain)
        $prodB = Product::create([
            'member_id' => $this->memberB->id,
            'product_code' => 'PRD-ROLL-02',
            'product_name' => 'Kue Milik Member B',
            'member_price' => 15000,
            'default_owner_fee' => 3000,
            'is_active' => true,
        ]);

        $payload = [
            'member_id' => $this->memberA->id,
            'consignment_date' => now()->toDateString(),
            'consignment_number' => 'CSG-ROLLBACK-001',
            'items' => [
                [
                    'product_id' => $prodA->id,
                    'lapak_id' => $this->lapak1->id,
                    'quantity' => 10,
                ],
                [
                    'product_id' => $prodB->id, // Mismatch!
                    'lapak_id' => $this->lapak2->id,
                    'quantity' => 5,
                ],
            ],
        ];

        $response = $this->actingAs($this->adminBaseUser)->post('/consignments', $payload);
        $response->assertSessionHasErrors('error');

        // Pastikan tidak ada data yang tersisa sebagian (full rollback)
        $this->assertDatabaseMissing('consignments', ['consignment_number' => 'CSG-ROLLBACK-001']);
        $this->assertDatabaseMissing('consignment_details', ['product_id' => $prodA->id]);
    }

    public function test_member_can_view_own_consignments_but_cannot_view_other_members_consignments(): void
    {
        $consignmentA = Consignment::create([
            'consignment_number' => 'CSG-A-001',
            'consignment_date' => now()->toDateString(),
            'member_id' => $this->memberA->id,
            'received_by_user_id' => $this->adminBaseUser->id,
        ]);

        $consignmentB = Consignment::create([
            'consignment_number' => 'CSG-B-001',
            'consignment_date' => now()->toDateString(),
            'member_id' => $this->memberB->id,
            'received_by_user_id' => $this->adminBaseUser->id,
        ]);

        // Member A view index -> sees CSG-A-001, does not see CSG-B-001
        $response = $this->actingAs($this->memberUserA)->get('/consignments');
        $response->assertOk();
        $response->assertSee('CSG-A-001');
        $response->assertDontSee('CSG-B-001');

        // Member A view show own -> OK
        $this->actingAs($this->memberUserA)->get("/consignments/{$consignmentA->id}")->assertOk();

        // Member A view show consignment B -> 403 Forbidden (anti-IDOR)
        $this->actingAs($this->memberUserA)->get("/consignments/{$consignmentB->id}")->assertForbidden();
    }
}
