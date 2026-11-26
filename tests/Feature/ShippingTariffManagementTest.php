<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\ShippingTariff;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingTariffManagementTest extends TestCase
{
    use RefreshDatabase;

    protected Role $ownerRole;
    protected Role $adminBaseRole;
    protected Role $adminLapakRole;
    protected Role $memberRole;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $this->ownerRole = Role::where('name', Role::OWNER)->firstOrFail();
        $this->adminBaseRole = Role::where('name', Role::ADMIN_BASE)->firstOrFail();
        $this->adminLapakRole = Role::where('name', Role::ADMIN_LAPAK)->firstOrFail();
        $this->memberRole = Role::where('name', Role::MEMBER)->firstOrFail();
    }

    public function test_owner_and_admin_base_can_manage_shipping_tariffs(): void
    {
        $owner = User::factory()->create(['role_id' => $this->ownerRole->id, 'is_active' => true]);
        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);

        $this->actingAs($owner)->get(route('shipping-tariffs.index'))
            ->assertOk()
            ->assertSee('Aturan Ongkir Lapak');

        // Tambah tarif 1-10 pcs
        $this->actingAs($owner)->post(route('shipping-tariffs.store'), [
            'min_qty' => 1,
            'max_qty' => 10,
            'shipping_fee' => 5000,
            'is_active' => '1',
        ])->assertRedirect(route('shipping-tariffs.index'));

        $tariff = ShippingTariff::firstOrFail();
        $this->assertEquals(5000.0, (float) $tariff->shipping_fee);

        // Admin Base memperbarui nominal tarif
        $this->actingAs($adminBase)->put(route('shipping-tariffs.update', $tariff), [
            'min_qty' => 1,
            'max_qty' => 15,
            'shipping_fee' => 6000,
            'is_active' => '1',
        ])->assertRedirect(route('shipping-tariffs.index'));

        $tariff->refresh();
        $this->assertSame(15, $tariff->max_qty);
        $this->assertEquals(6000.0, (float) $tariff->shipping_fee);

        // Hapus tarif yang belum dipakai
        $this->actingAs($owner)->delete(route('shipping-tariffs.destroy', $tariff))
            ->assertRedirect(route('shipping-tariffs.index'));

        $this->assertDatabaseMissing('shipping_tariffs', ['id' => $tariff->id]);
    }

    public function test_overlapping_active_shipping_tariffs_are_rejected(): void
    {
        $owner = User::factory()->create(['role_id' => $this->ownerRole->id, 'is_active' => true]);

        ShippingTariff::create([
            'min_qty' => 1,
            'max_qty' => 10,
            'shipping_fee' => 5000,
            'is_active' => true,
        ]);

        // Rentang 5-20 bertabrakan dengan 1-10
        $this->actingAs($owner)->post(route('shipping-tariffs.store'), [
            'min_qty' => 5,
            'max_qty' => 20,
            'shipping_fee' => 10000,
            'is_active' => '1',
        ])->assertSessionHasErrors('min_qty');

        $this->assertDatabaseCount('shipping_tariffs', 1);
    }

    public function test_admin_lapak_and_member_cannot_access_shipping_tariffs(): void
    {
        $adminLapak = User::factory()->create(['role_id' => $this->adminLapakRole->id, 'is_active' => true]);
        $member = User::factory()->create(['role_id' => $this->memberRole->id, 'is_active' => true]);
        $tariff = ShippingTariff::create([
            'min_qty' => 1,
            'max_qty' => 10,
            'shipping_fee' => 5000,
            'is_active' => true,
        ]);

        foreach ([$adminLapak, $member] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)->get(route('shipping-tariffs.index'))->assertForbidden();
            $this->actingAs($unauthorizedUser)->post(route('shipping-tariffs.store'), [
                'min_qty' => 11,
                'max_qty' => 20,
                'shipping_fee' => 10000,
            ])->assertForbidden();
            $this->actingAs($unauthorizedUser)->put(route('shipping-tariffs.update', $tariff), [
                'min_qty' => 1,
                'max_qty' => 10,
                'shipping_fee' => 9999,
            ])->assertForbidden();
            $this->actingAs($unauthorizedUser)->delete(route('shipping-tariffs.destroy', $tariff))->assertForbidden();
        }
    }
}
