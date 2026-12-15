<?php

namespace Tests\Feature;

use App\Models\Consignment;
use App\Models\Lapak;
use App\Models\Member;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Models\UserLapak;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectLapakConsignmentTest extends TestCase
{
    use RefreshDatabase;

    protected Role $ownerRole;
    protected Role $adminBaseRole;
    protected Role $adminLapakRole;
    protected Lapak $lapakMegaasri;
    protected Lapak $lapakPusatCabang;
    protected Member $member;
    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->ownerRole = Role::where('name', Role::OWNER)->firstOrFail();
        $this->adminBaseRole = Role::where('name', Role::ADMIN_BASE)->firstOrFail();
        $this->adminLapakRole = Role::where('name', Role::ADMIN_LAPAK)->firstOrFail();

        $this->lapakMegaasri = Lapak::create([
            'lapak_name' => 'Lapak Megaasri',
            'address' => 'Perumahan Megaasri',
            'use_shipping' => false,
            'allow_direct_consignment' => true,
            'is_active' => true,
        ]);

        $this->lapakPusatCabang = Lapak::create([
            'lapak_name' => 'Lapak Sudirman',
            'address' => 'Jl. Sudirman',
            'use_shipping' => true,
            'allow_direct_consignment' => false,
            'is_active' => true,
        ]);

        $this->member = Member::create([
            'member_code' => 'MBR-001',
            'name' => 'Dapur Ibu Siti',
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'member_id' => $this->member->id,
            'product_code' => 'PRD-001',
            'product_name' => 'Risoles Mayo',
            'member_price' => 3000,
            'default_owner_fee' => 1000,
            'is_active' => true,
        ]);
    }

    public function test_admin_lapak_megaasri_can_record_and_view_direct_consignment(): void
    {
        $adminMegaasri = User::factory()->create([
            'role_id' => $this->adminLapakRole->id,
            'name' => 'Kasir Megaasri',
            'is_active' => true,
        ]);

        UserLapak::create([
            'user_id' => $adminMegaasri->id,
            'lapak_id' => $this->lapakMegaasri->id,
            'start_date' => now()->toDateString(),
            'is_active' => true,
        ]);

        // Melihat menu Barang Masuk di dashboard dan hanya Lapak Megaasri di dropdown create
        $this->actingAs($adminMegaasri)->get(route('admin-lapak.dashboard'))
            ->assertOk()
            ->assertSee('Lapak Megaasri')
            ->assertSee('Perumahan Megaasri')
            ->assertSee('Bebas Ongkir')
            ->assertSee('Seterusnya')
            ->assertSee('href="'.route('lapaks.show', $this->lapakMegaasri).'"', false)
            ->assertSee('Barang Masuk');

        $this->actingAs($adminMegaasri)->get(route('consignments.create'))
            ->assertOk()
            ->assertSee('Lapak Megaasri')
            ->assertDontSee('Lapak Sudirman');

        // Mencatat barang masuk untuk Lapak Megaasri
        $response = $this->actingAs($adminMegaasri)->post(route('consignments.store'), [
            'member_id' => $this->member->id,
            'consignment_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'lapak_id' => $this->lapakMegaasri->id,
                    'quantity' => 25,
                ],
            ],
        ]);

        $consignment = Consignment::first();
        $this->assertNotNull($consignment);
        $this->assertSame($adminMegaasri->id, $consignment->received_by_user_id);
        $response->assertRedirect(route('consignments.show', $consignment));

        $this->actingAs($adminMegaasri)->get(route('consignments.show', $consignment))
            ->assertOk()
            ->assertSee('Lapak Megaasri');
    }

    public function test_admin_lapak_megaasri_cannot_submit_consignment_for_other_lapak(): void
    {
        $adminMegaasri = User::factory()->create([
            'role_id' => $this->adminLapakRole->id,
            'is_active' => true,
        ]);

        UserLapak::create([
            'user_id' => $adminMegaasri->id,
            'lapak_id' => $this->lapakMegaasri->id,
            'start_date' => now()->toDateString(),
            'is_active' => true,
        ]);

        $this->actingAs($adminMegaasri)->post(route('consignments.store'), [
            'member_id' => $this->member->id,
            'consignment_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'lapak_id' => $this->lapakPusatCabang->id,
                    'quantity' => 10,
                ],
            ],
        ])->assertSessionHasErrors('error');

        $this->assertDatabaseCount('consignments', 0);
    }

    public function test_admin_lapak_on_regular_lapak_is_still_forbidden_from_consignments(): void
    {
        $adminRegular = User::factory()->create([
            'role_id' => $this->adminLapakRole->id,
            'is_active' => true,
        ]);

        UserLapak::create([
            'user_id' => $adminRegular->id,
            'lapak_id' => $this->lapakPusatCabang->id,
            'start_date' => now()->toDateString(),
            'is_active' => true,
        ]);

        $this->actingAs($adminRegular)->get(route('admin-lapak.dashboard'))
            ->assertOk()
            ->assertSee('Lapak Sudirman')
            ->assertSee('Ada Ongkir')
            ->assertDontSee('Barang Masuk');

        $this->actingAs($adminRegular)->get(route('consignments.index'))->assertForbidden();
        $this->actingAs($adminRegular)->get(route('consignments.create'))->assertForbidden();
        $this->actingAs($adminRegular)->post(route('consignments.store'), [
            'member_id' => $this->member->id,
            'consignment_date' => now()->toDateString(),
            'items' => [
                [
                    'product_id' => $this->product->id,
                    'lapak_id' => $this->lapakPusatCabang->id,
                    'quantity' => 10,
                ],
            ],
        ])->assertForbidden();
    }

    public function test_owner_can_toggle_direct_consignment_setting_on_lapak(): void
    {
        $owner = User::factory()->create(['role_id' => $this->ownerRole->id, 'is_active' => true]);

        $this->actingAs($owner)->put(route('lapaks.update', $this->lapakPusatCabang), [
            'lapak_name' => $this->lapakPusatCabang->lapak_name,
            'address' => $this->lapakPusatCabang->address,
            'use_shipping' => '1',
            'allow_direct_consignment' => '1',
            'is_active' => '1',
        ])->assertRedirect(route('lapaks.show', $this->lapakPusatCabang));

        $this->assertTrue($this->lapakPusatCabang->fresh()->allow_direct_consignment);
    }
}
