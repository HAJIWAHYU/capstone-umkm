<?php

namespace Tests\Feature;

use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class MemberAccountApprovalTest extends TestCase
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

    public function test_admin_base_can_approve_and_link_member_account_to_existing_member(): void
    {
        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);
        $memberRecord = Member::create([
            'member_code' => 'MBR-010',
            'name' => 'Dapur Ibu Ani',
            'phone' => '08123456789',
            'is_active' => true,
        ]);
        $registeredUser = User::factory()->create([
            'role_id' => $this->memberRole->id,
            'member_id' => null,
            'name' => 'Ibu Ani',
            'email' => 'ani@umkm.test',
            'is_active' => true,
        ]);

        $this->actingAs($adminBase)->get(route('member-accounts.index'))
            ->assertOk()
            ->assertSee('Persetujuan Akun Member')
            ->assertSee('Ibu Ani')
            ->assertSee('Menunggu Persetujuan');

        $this->actingAs($adminBase)->post(route('member-accounts.approve', $registeredUser), [
            'mode' => 'existing',
            'member_id' => $memberRecord->id,
        ])->assertRedirect(route('member-accounts.index'));

        $this->assertSame($memberRecord->id, $registeredUser->fresh()->member_id);

        // Member sekarang melihat data keanggotaannya di dashboard
        $this->actingAs($registeredUser->fresh())->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee('MBR-010')
            ->assertSee('Dapur Ibu Ani');
    }

    public function test_admin_base_can_approve_by_creating_new_member_record_and_toggle_or_unlink(): void
    {
        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);
        $registeredUser = User::factory()->create([
            'role_id' => $this->memberRole->id,
            'member_id' => null,
            'name' => 'Pak Joko',
            'email' => 'joko@umkm.test',
            'is_active' => true,
        ]);

        $this->actingAs($adminBase)->post(route('member-accounts.approve', $registeredUser), [
            'mode' => 'new',
            'member_code' => 'MBR-099',
            'member_name' => 'Keripik Pak Joko',
            'phone' => '081299998888',
            'address' => 'Jl. Melati No. 5',
        ])->assertRedirect(route('member-accounts.index'));

        $registeredUser->refresh();
        $this->assertNotNull($registeredUser->member_id);
        $this->assertSame('MBR-099', $registeredUser->member->member_code);
        $this->assertSame('Keripik Pak Joko', $registeredUser->member->name);

        // Lepas tautan
        $this->actingAs($adminBase)->post(route('member-accounts.unlink', $registeredUser))
            ->assertRedirect(route('member-accounts.index'));
        $this->assertNull($registeredUser->fresh()->member_id);

        // Nonaktifkan akun
        $this->actingAs($adminBase)->patch(route('member-accounts.toggle-active', $registeredUser))
            ->assertRedirect(route('member-accounts.index'));
        $this->assertFalse($registeredUser->fresh()->is_active);
    }

    public function test_cannot_link_member_record_already_owned_by_another_account(): void
    {
        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);
        $memberRecord = Member::create(['member_code' => 'MBR-020', 'name' => 'Mitra A', 'is_active' => true]);

        User::factory()->create([
            'role_id' => $this->memberRole->id,
            'member_id' => $memberRecord->id,
            'is_active' => true,
        ]);
        $secondUser = User::factory()->create([
            'role_id' => $this->memberRole->id,
            'member_id' => null,
            'is_active' => true,
        ]);

        $this->actingAs($adminBase)->post(route('member-accounts.approve', $secondUser), [
            'mode' => 'existing',
            'member_id' => $memberRecord->id,
        ])->assertSessionHasErrors('member_id');

        $this->assertNull($secondUser->fresh()->member_id);
    }

    public function test_admin_lapak_and_member_cannot_access_member_account_approval(): void
    {
        $adminLapak = User::factory()->create(['role_id' => $this->adminLapakRole->id, 'is_active' => true]);
        $member = User::factory()->create(['role_id' => $this->memberRole->id, 'is_active' => true]);
        $targetUser = User::factory()->create(['role_id' => $this->memberRole->id, 'member_id' => null, 'is_active' => true]);

        foreach ([$adminLapak, $member] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)->get(route('member-accounts.index'))->assertForbidden();
            $this->actingAs($unauthorizedUser)->post(route('member-accounts.approve', $targetUser), [
                'mode' => 'new',
                'member_code' => 'MBR-777',
                'member_name' => 'Unauthorized',
            ])->assertForbidden();
            $this->actingAs($unauthorizedUser)->post(route('member-accounts.unlink', $targetUser))->assertForbidden();
            $this->actingAs($unauthorizedUser)->patch(route('member-accounts.toggle-active', $targetUser))->assertForbidden();
            $this->actingAs($unauthorizedUser)->patch(route('member-accounts.password', $targetUser), [
                'password' => 'sandibaru123',
                'password_confirmation' => 'sandibaru123',
            ])->assertForbidden();
        }
    }

    public function test_admin_base_can_reset_member_password_only(): void
    {
        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);
        $owner = User::factory()->create(['role_id' => $this->ownerRole->id, 'is_active' => true]);
        $memberUser = User::factory()->create(['role_id' => $this->memberRole->id, 'is_active' => true]);

        $this->actingAs($adminBase)->patch(route('member-accounts.password', $memberUser), [
            'password' => 'memberbaru99',
            'password_confirmation' => 'memberbaru99',
        ])->assertRedirect(route('member-accounts.index'));

        $this->assertTrue(Hash::check('memberbaru99', $memberUser->fresh()->password));

        // Reset sandi dari halaman detail anggota (members.show)
        $memberRecord = Member::create(['member_code' => 'MBR-088', 'name' => 'Mitra Detail', 'is_active' => true]);
        $memberUser->update(['member_id' => $memberRecord->id]);

        $this->actingAs($adminBase)->get(route('members.show', $memberRecord))
            ->assertOk()
            ->assertSee('Akun Login Member')
            ->assertSee('Ubah Kata Sandi Member');

        $this->actingAs($adminBase)->patch(route('member-accounts.password', $memberUser), [
            'redirect_to' => 'member',
            'password' => 'daridetail99',
            'password_confirmation' => 'daridetail99',
        ])->assertRedirect(route('members.show', $memberRecord));

        $this->assertTrue(Hash::check('daridetail99', $memberUser->fresh()->password));

        // Tidak boleh mengubah sandi owner melalui endpoint member
        $this->actingAs($adminBase)->patch(route('member-accounts.password', $owner), [
            'password' => 'memberbaru99',
            'password_confirmation' => 'memberbaru99',
        ])->assertNotFound();
    }

    public function test_member_self_registration_auto_creates_pending_member_and_admin_base_approves_in_one_click(): void
    {
        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);

        $this->post('/register', [
            'name' => 'Dapur Ibu Lina',
            'phone' => '081234500011',
            'address' => 'Jl. Anggrek No. 7',
            'email' => 'lina@umkm.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/dashboard');

        $user = User::where('email', 'lina@umkm.test')->with('member')->firstOrFail();
        $this->assertNotNull($user->member);
        $this->assertStringStartsWith('MBR-', $user->member->member_code);
        $this->assertSame('081234500011', $user->member->phone);
        $this->assertSame('Jl. Anggrek No. 7', $user->member->address);
        $this->assertFalse($user->member->is_active);

        // Di halaman Anggota, mitra muncul sebagai menunggu persetujuan
        $this->actingAs($adminBase)->get(route('members.index'))
            ->assertOk()
            ->assertSee('Dapur Ibu Lina')
            ->assertSee('Menunggu Persetujuan');

        // 1 klik Setujui dari halaman Anggota
        $this->actingAs($adminBase)->post(route('members.approve', $user->member))
            ->assertRedirect(route('members.index'));

        $this->assertTrue($user->member->fresh()->is_active);
    }

    public function test_admin_backup_member_creation_auto_generates_code_and_optional_account(): void
    {
        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);

        $this->actingAs($adminBase)->post(route('members.store'), [
            'name' => 'Kue Ibu Yanti',
            'phone' => '081355556666',
            'address' => 'Jl. Mawar No. 9',
            'is_active' => '1',
            'create_account' => '1',
            'email' => 'yanti@umkm.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect(route('members.index'));

        $member = Member::where('name', 'Kue Ibu Yanti')->with('user')->firstOrFail();
        $this->assertStringStartsWith('MBR-', $member->member_code);
        $this->assertNotNull($member->user);
        $this->assertSame('yanti@umkm.test', $member->user->email);
        $this->assertTrue($member->user->isMember());
    }
}
