<?php

namespace Tests\Feature;

use App\Models\Lapak;
use App\Models\Role;
use App\Models\User;
use App\Models\UserLapak;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LapakManagementTest extends TestCase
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

    public function test_admin_base_can_view_lapaks_index_and_create_lapak_with_admin_account(): void
    {
        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);

        $this->actingAs($adminBase)->get(route('lapaks.index'))
            ->assertOk()
            ->assertSee('Data Lapak')
            ->assertSee('Tambah Lapak');

        $this->actingAs($adminBase)->get(route('lapaks.create'))
            ->assertOk()
            ->assertSee('Sekalian buat akun Karyawan baru');

        $response = $this->actingAs($adminBase)->post(route('lapaks.store'), [
            'lapak_name' => 'Lapak Pasar Baru',
            'address' => 'Jl. Merdeka No. 10',
            'use_shipping' => '1',
            'is_active' => '1',
            'create_admin' => '1',
            'admin_name' => 'Rina Kasir',
            'admin_email' => 'rina.lapak@umkm.test',
            'admin_password' => 'password123',
            'admin_password_confirmation' => 'password123',
            'start_date' => now()->toDateString(),
        ]);

        $lapak = Lapak::where('lapak_name', 'Lapak Pasar Baru')->first();
        $this->assertNotNull($lapak);
        $this->assertTrue($lapak->use_shipping);
        $this->assertTrue($lapak->is_active);

        $response->assertRedirect(route('lapaks.show', $lapak));

        $adminUser = User::where('email', 'rina.lapak@umkm.test')->first();
        $this->assertNotNull($adminUser);
        $this->assertTrue($adminUser->isAdminLapak());
        $this->assertTrue($adminUser->hasActiveLapakAssignment($lapak));

        // Admin lapak yang baru dibuat dapat langsung mengakses halaman lapaknya
        $this->actingAs($adminUser)->get(route('lapaks.show', $lapak))
            ->assertOk()
            ->assertSee('Lapak Pasar Baru');
    }

    public function test_admin_base_can_create_lapak_without_admin_then_assign_admins_later(): void
    {
        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);
        $existingAdmin = User::factory()->create([
            'role_id' => $this->adminLapakRole->id,
            'name' => 'Budi Kasir',
            'is_active' => true,
        ]);

        $this->actingAs($adminBase)->post(route('lapaks.store'), [
            'lapak_name' => 'Lapak Alun-Alun',
            'address' => 'Depan Alun-Alun Kota',
            'use_shipping' => '0',
            'is_active' => '1',
        ])->assertRedirect();

        $lapak = Lapak::where('lapak_name', 'Lapak Alun-Alun')->firstOrFail();
        $this->assertCount(0, $lapak->userLapaks);

        // Tugaskan admin yang sudah ada
        $this->actingAs($adminBase)->post(route('lapaks.admins.store', $lapak), [
            'mode' => 'existing',
            'user_id' => $existingAdmin->id,
            'start_date' => now()->toDateString(),
        ])->assertRedirect(route('lapaks.show', $lapak));

        $this->assertTrue($existingAdmin->fresh()->hasActiveLapakAssignment($lapak));

        // Tambah akun admin baru di halaman detail lapak
        $this->actingAs($adminBase)->post(route('lapaks.admins.store', $lapak), [
            'mode' => 'new',
            'name' => 'Sari Kasir',
            'email' => 'sari.kasir@umkm.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'start_date' => now()->toDateString(),
        ])->assertRedirect(route('lapaks.show', $lapak));

        $newAdmin = User::where('email', 'sari.kasir@umkm.test')->firstOrFail();
        $this->assertTrue($newAdmin->hasActiveLapakAssignment($lapak));

        // Toggle nonaktifkan penugasan admin
        $assignment = UserLapak::where('lapak_id', $lapak->id)->where('user_id', $newAdmin->id)->firstOrFail();
        $this->actingAs($adminBase)->patch(route('lapaks.admins.toggle', [$lapak, $assignment]))
            ->assertRedirect(route('lapaks.show', $lapak));

        $this->assertFalse($assignment->fresh()->is_active);
        $this->assertFalse($newAdmin->fresh()->hasActiveLapakAssignment($lapak));
    }

    public function test_assigning_non_admin_lapak_user_is_rejected(): void
    {
        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);
        $memberUser = User::factory()->create(['role_id' => $this->memberRole->id, 'is_active' => true]);
        $lapak = Lapak::create(['lapak_name' => 'Lapak Timur', 'is_active' => true]);

        $this->actingAs($adminBase)->post(route('lapaks.admins.store', $lapak), [
            'mode' => 'existing',
            'user_id' => $memberUser->id,
            'start_date' => now()->toDateString(),
        ])->assertSessionHasErrors('user_id');
    }

    public function test_admin_base_can_update_and_delete_unused_lapak(): void
    {
        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);
        $lapak = Lapak::create(['lapak_name' => 'Lapak Lama', 'use_shipping' => false, 'is_active' => true]);

        $this->actingAs($adminBase)->put(route('lapaks.update', $lapak), [
            'lapak_name' => 'Lapak Baru',
            'address' => 'Jl. Baru No. 2',
            'use_shipping' => '1',
            'is_active' => '1',
        ])->assertRedirect(route('lapaks.show', $lapak));

        $lapak->refresh();
        $this->assertSame('Lapak Baru', $lapak->lapak_name);
        $this->assertTrue($lapak->use_shipping);

        $this->actingAs($adminBase)->delete(route('lapaks.destroy', $lapak))
            ->assertRedirect(route('lapaks.index'));

        $this->assertDatabaseMissing('lapaks', ['id' => $lapak->id]);
    }

    public function test_admin_lapak_and_member_cannot_manage_lapaks(): void
    {
        $adminLapak = User::factory()->create(['role_id' => $this->adminLapakRole->id, 'is_active' => true]);
        $member = User::factory()->create(['role_id' => $this->memberRole->id, 'is_active' => true]);
        $lapak = Lapak::create(['lapak_name' => 'Lapak Pusat', 'is_active' => true]);

        foreach ([$adminLapak, $member] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)->get(route('lapaks.index'))->assertForbidden();
            $this->actingAs($unauthorizedUser)->get(route('lapaks.create'))->assertForbidden();
            $this->actingAs($unauthorizedUser)->post(route('lapaks.store'), ['lapak_name' => 'X'])->assertForbidden();
            $this->actingAs($unauthorizedUser)->get(route('lapaks.edit', $lapak))->assertForbidden();
            $this->actingAs($unauthorizedUser)->put(route('lapaks.update', $lapak), ['lapak_name' => 'Y'])->assertForbidden();
            $this->actingAs($unauthorizedUser)->delete(route('lapaks.destroy', $lapak))->assertForbidden();
            $this->actingAs($unauthorizedUser)->post(route('lapaks.admins.store', $lapak), [
                'mode' => 'new',
                'name' => 'Hack',
                'email' => 'hack@umkm.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'start_date' => now()->toDateString(),
            ])->assertForbidden();
        }
    }

    public function test_admin_base_can_reset_assigned_admin_lapak_password(): void
    {
        $owner = User::factory()->create(['role_id' => $this->ownerRole->id, 'is_active' => true]);
        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);
        $adminLapak = User::factory()->create(['role_id' => $this->adminLapakRole->id, 'is_active' => true]);
        $lapak = Lapak::create(['lapak_name' => 'Lapak Barat', 'is_active' => true]);

        UserLapak::create([
            'user_id' => $adminLapak->id,
            'lapak_id' => $lapak->id,
            'start_date' => now()->toDateString(),
            'is_active' => true,
        ]);

        $this->actingAs($adminBase)->patch(route('lapaks.admins.password', [$lapak, $adminLapak]), [
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])->assertRedirect(route('lapaks.show', $lapak));

        $this->assertTrue(Hash::check('sandibaru123', $adminLapak->fresh()->password));

        // Tidak boleh mengubah sandi owner melalui endpoint admin lapak
        $this->actingAs($adminBase)->patch(route('lapaks.admins.password', [$lapak, $owner]), [
            'password' => 'sandibaru123',
            'password_confirmation' => 'sandibaru123',
        ])->assertNotFound();

        // Admin lapak tidak boleh mengakses endpoint reset sandi
        $this->actingAs($adminLapak)->patch(route('lapaks.admins.password', [$lapak, $adminLapak]), [
            'password' => 'sandibaru456',
            'password_confirmation' => 'sandibaru456',
        ])->assertForbidden();
    }
}
