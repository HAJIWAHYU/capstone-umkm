<?php

namespace Tests\Feature;

use App\Models\Lapak;
use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use App\Models\UserLapak;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndAuthorizationPhase3Test extends TestCase
{
    use RefreshDatabase;

    protected Role $ownerRole;
    protected Role $adminBaseRole;
    protected Role $adminLapakRole;
    protected Role $memberRole;

    protected function setUp(): void
    {
        parent::setUp();

        (new RoleSeeder())->run();

        $this->ownerRole = Role::where('name', Role::OWNER)->firstOrFail();
        $this->adminBaseRole = Role::where('name', Role::ADMIN_BASE)->firstOrFail();
        $this->adminLapakRole = Role::where('name', Role::ADMIN_LAPAK)->firstOrFail();
        $this->memberRole = Role::where('name', Role::MEMBER)->firstOrFail();
    }

    /**
     * 1. Akses Guest: Pengguna yang belum terautentikasi diarahkan ke login.
     */
    public function test_guest_cannot_access_protected_dashboards_and_is_redirected_to_login(): void
    {
        $lapak = Lapak::create(['lapak_name' => 'Lapak Test', 'has_shipping' => true, 'is_active' => true]);
        $member = Member::create(['member_code' => 'MBR01', 'name' => 'Member Test', 'phone' => '08123', 'is_active' => true]);

        $protectedRoutes = [
            '/dashboard',
            '/owner/dashboard',
            '/admin-base/dashboard',
            '/admin-lapak/dashboard',
            '/member/dashboard',
            "/lapaks/{$lapak->id}",
            "/members/{$member->id}",
            '/profile',
        ];

        foreach ($protectedRoutes as $route) {
            $response = $this->get($route);
            $response->assertRedirect('/login');
        }
    }

    /**
     * 2. Redirect Setelah Login: Login mengarahkan pengguna ke dashboard sesuai role yang sah.
     */
    public function test_active_user_is_redirected_to_their_role_dashboard_after_login(): void
    {
        $rolesAndRoutes = [
            Role::OWNER => '/owner/dashboard',
            Role::ADMIN_BASE => '/admin-base/dashboard',
            Role::ADMIN_LAPAK => '/admin-lapak/dashboard',
            Role::MEMBER => '/member/dashboard',
        ];

        foreach ($rolesAndRoutes as $roleName => $expectedDashboard) {
            $role = Role::where('name', $roleName)->firstOrFail();
            $user = User::factory()->create([
                'role_id' => $role->id,
                'password' => bcrypt('password123'),
                'is_active' => true,
            ]);

            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'password123',
            ]);

            $this->assertAuthenticatedAs($user);
            $response->assertRedirect($expectedDashboard);

            // Bersihkan sesi untuk iterasi berikutnya
            $this->post('/logout');
            $this->assertGuest();
        }
    }

    /**
     * 3. Route Central /dashboard: Mengarahkan secara dinamis ke dashboard per role.
     */
    public function test_dashboard_central_route_dispatches_user_to_role_dashboard(): void
    {
        $owner = User::factory()->create(['role_id' => $this->ownerRole->id, 'is_active' => true]);
        $this->actingAs($owner)->get('/dashboard')->assertRedirect('/owner/dashboard');

        $member = User::factory()->create(['role_id' => $this->memberRole->id, 'is_active' => true]);
        $this->actingAs($member)->get('/dashboard')->assertRedirect('/member/dashboard');
    }

    /**
     * 4. Akun Non-Aktif: Ditolak oleh autentikasi server saat login.
     */
    public function test_inactive_user_cannot_login(): void
    {
        $inactiveUser = User::factory()->create([
            'role_id' => $this->memberRole->id,
            'password' => bcrypt('password123'),
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'email' => $inactiveUser->email,
            'password' => 'password123',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors(['email']);
        $this->assertStringContainsString('dinonaktifkan', session('errors')->first('email'));
    }

    /**
     * 5. Akun Non-Aktif dalam Sesi: Middleware role mengeluarkan sesi jika status menjadi nonaktif.
     */
    public function test_inactive_authenticated_session_is_terminated_by_role_middleware(): void
    {
        $user = User::factory()->create([
            'role_id' => $this->ownerRole->id,
            'is_active' => true,
        ]);

        // Login saat masih aktif
        $this->actingAs($user);
        $this->get('/owner/dashboard')->assertOk();

        // Nonaktifkan user di database
        $user->update(['is_active' => false]);

        // Request berikutnya harus ditolak dan sesi di-logout
        $response = $this->get('/owner/dashboard');
        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    /**
     * 6. Otorisasi Role: Middleware menolak akses role yang tidak berwenang dengan HTTP 403.
     */
    public function test_role_middleware_denies_unauthorized_roles_with_403(): void
    {
        $member = User::factory()->create(['role_id' => $this->memberRole->id, 'is_active' => true]);
        $adminLapak = User::factory()->create(['role_id' => $this->adminLapakRole->id, 'is_active' => true]);
        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);
        $owner = User::factory()->create(['role_id' => $this->ownerRole->id, 'is_active' => true]);

        // Member mencoba akses area Owner
        $this->actingAs($member)->get('/owner/dashboard')->assertStatus(403);

        // Admin Lapak mencoba akses area Admin Base
        $this->actingAs($adminLapak)->get('/admin-base/dashboard')->assertStatus(403);

        // Admin Base mencoba akses area Admin Lapak
        $this->actingAs($adminBase)->get('/admin-lapak/dashboard')->assertStatus(403);

        // Owner mencoba akses dashboard Member
        $this->actingAs($owner)->get('/member/dashboard')->assertStatus(403);
    }

    /**
     * 7. Otorisasi Lapak: ADMIN_LAPAK hanya boleh mengakses lapak yang aktif ditugaskan kepadanya.
     */
    public function test_admin_lapak_can_only_access_actively_assigned_lapak(): void
    {
        $adminLapak = User::factory()->create(['role_id' => $this->adminLapakRole->id, 'is_active' => true]);
        $lapakA = Lapak::create(['lapak_name' => 'Lapak A Ditugaskan', 'has_shipping' => true, 'is_active' => true]);
        $lapakB = Lapak::create(['lapak_name' => 'Lapak B Lain', 'has_shipping' => true, 'is_active' => true]);

        // Tugaskan Lapak A aktif
        UserLapak::create([
            'user_id' => $adminLapak->id,
            'lapak_id' => $lapakA->id,
            'start_date' => Carbon::today(),
            'end_date' => null,
            'is_active' => true,
        ]);

        // Lapak A sah -> 200 OK
        $this->actingAs($adminLapak)->get("/lapaks/{$lapakA->id}")->assertOk();

        // Lapak B tidak pernah ditugaskan -> 403 Forbidden
        $this->actingAs($adminLapak)->get("/lapaks/{$lapakB->id}")->assertStatus(403);
    }

    /**
     * 8. Batas Tanggal dan Status Assignment Lapak: Menguji edge cases start_date, end_date, dan is_active.
     */
    public function test_admin_lapak_assignment_date_boundaries_and_status(): void
    {
        $adminLapak = User::factory()->create(['role_id' => $this->adminLapakRole->id, 'is_active' => true]);
        $lapak = Lapak::create(['lapak_name' => 'Lapak Boundary', 'has_shipping' => true, 'is_active' => true]);

        // Skenario 8A: Penugasan tanggal masa depan (start_date = besok) -> DITOLAK
        $futureAssignment = UserLapak::create([
            'user_id' => $adminLapak->id,
            'lapak_id' => $lapak->id,
            'start_date' => Carbon::tomorrow(),
            'end_date' => null,
            'is_active' => true,
        ]);
        $this->assertFalse($adminLapak->hasActiveLapakAssignment($lapak));
        $this->actingAs($adminLapak)->get("/lapaks/{$lapak->id}")->assertStatus(403);

        // Skenario 8B: Penugasan sudah kedaluwarsa (end_date = kemarin) -> DITOLAK
        $futureAssignment->update([
            'start_date' => Carbon::yesterday()->subDays(5),
            'end_date' => Carbon::yesterday(),
            'is_active' => true,
        ]);
        $this->assertFalse($adminLapak->hasActiveLapakAssignment($lapak));
        $this->actingAs($adminLapak)->get("/lapaks/{$lapak->id}")->assertStatus(403);

        // Skenario 8C: Penugasan non-aktif (is_active = false) -> DITOLAK
        $futureAssignment->update([
            'start_date' => Carbon::yesterday(),
            'end_date' => Carbon::tomorrow(),
            'is_active' => false,
        ]);
        $this->assertFalse($adminLapak->hasActiveLapakAssignment($lapak));
        $this->actingAs($adminLapak)->get("/lapaks/{$lapak->id}")->assertStatus(403);

        // Skenario 8D: Penugasan tepat pada batas akhir hari ini (end_date = hari ini) -> DITERIMA (inklusif)
        $futureAssignment->update([
            'start_date' => Carbon::yesterday(),
            'end_date' => Carbon::today(),
            'is_active' => true,
        ]);
        $this->assertTrue($adminLapak->hasActiveLapakAssignment($lapak));
        $this->actingAs($adminLapak)->get("/lapaks/{$lapak->id}")->assertOk();
    }

    /**
     * 9. Anti-IDOR: MEMBER hanya dapat mengakses data miliknya sendiri.
     */
    public function test_member_can_only_access_own_data_and_cannot_manipulate_member_id(): void
    {
        $member1 = Member::create(['member_code' => 'MBR01', 'name' => 'Mitra Sari', 'phone' => '08111', 'is_active' => true]);
        $member2 = Member::create(['member_code' => 'MBR02', 'name' => 'Mitra Budi', 'phone' => '08222', 'is_active' => true]);

        $userMember1 = User::factory()->create([
            'role_id' => $this->memberRole->id,
            'member_id' => $member1->id,
            'is_active' => true,
        ]);

        // User Member 1 mengakses data miliknya sendiri -> 200 OK
        $this->actingAs($userMember1)->get("/members/{$member1->id}")->assertOk();

        // User Member 1 mencoba mengakses data Member 2 (IDOR) -> 403 Forbidden
        $this->actingAs($userMember1)->get("/members/{$member2->id}")->assertStatus(403);

        // Admin Lapak mencoba mengakses data member personal -> 403 Forbidden
        $adminLapak = User::factory()->create(['role_id' => $this->adminLapakRole->id, 'is_active' => true]);
        $this->actingAs($adminLapak)->get("/members/{$member1->id}")->assertStatus(403);

        // Owner dan Admin Base memiliki hak akses melihat member
        $owner = User::factory()->create(['role_id' => $this->ownerRole->id, 'is_active' => true]);
        $this->actingAs($owner)->get("/members/{$member1->id}")->assertOk();

        $adminBase = User::factory()->create(['role_id' => $this->adminBaseRole->id, 'is_active' => true]);
        $this->actingAs($adminBase)->get("/members/{$member1->id}")->assertOk();
    }

    /**
     * 10. Keamanan Registrasi Publik: Menolak spoofing role dan manipulasi member_id.
     */
    public function test_public_registration_strictly_creates_member_role_and_ignores_role_spoofing(): void
    {
        $response = $this->post('/register', [
            'name' => 'Calon Mitra',
            'email' => 'calon@mitra.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role_id' => $this->ownerRole->id, // Percobaan manipulasi role
            'role' => 'OWNER',
            'member_id' => 999, // Percobaan manipulasi member_id
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');

        $user = User::where('email', 'calon@mitra.test')->firstOrFail();

        // Role wajib MEMBER
        $this->assertSame($this->memberRole->id, $user->role_id);
        $this->assertTrue($user->isMember());
        $this->assertFalse($user->isOwner());

        // member_id otomatis terisi dengan Member baru (bukan 999 dari spoofing) dengan status menunggu persetujuan
        $this->assertNotNull($user->member_id);
        $this->assertNotSame(999, $user->member_id);
        $this->assertNotNull($user->member);
        $this->assertStringStartsWith('MBR-', $user->member->member_code);
        $this->assertFalse($user->member->is_active);
    }

    /**
     * 11. Navigasi Role: Layout menampilkan navigasi dan badge yang sesuai role.
     */
    public function test_navigation_displays_role_specific_links_and_badges(): void
    {
        $owner = User::factory()->create(['role_id' => $this->ownerRole->id, 'is_active' => true]);
        $response = $this->actingAs($owner)->get('/owner/dashboard');
        $response->assertOk();
        $response->assertSee('Dashboard Owner');
        $response->assertSee('OWNER');

        $employee = User::factory()->create(['role_id' => $this->adminLapakRole->id, 'is_active' => true]);
        $this->actingAs($employee)->get('/admin-lapak/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Karyawan')
            ->assertSee('Ruang Kerja Karyawan')
            ->assertDontSee('Admin Lapak')
            ->assertDontSee('ADMIN_LAPAK');
        $this->assertSame('Karyawan', $this->adminLapakRole->display_name);

        $member = User::factory()->create(['role_id' => $this->memberRole->id, 'is_active' => true]);
        $response = $this->actingAs($member)->get('/member/dashboard');
        $response->assertOk();
        $response->assertSee('Dashboard Mitra Member');
        $response->assertSee('MEMBER');
    }

    public function test_owner_can_monitor_data_but_cannot_change_business_records(): void
    {
        $owner = User::factory()->create(['role_id' => $this->ownerRole->id, 'is_active' => true]);
        $lapak = Lapak::create(['lapak_name' => 'Lapak Test', 'is_active' => true]);
        $member = Member::create(['member_code' => 'MBR-01', 'name' => 'Member Test', 'is_active' => true]);

        $this->actingAs($owner);

        $this->get(route('lapaks.show', $lapak))->assertOk()
            ->assertDontSee(route('lapaks.edit', $lapak));
        $this->get(route('members.show', $member))->assertOk()
            ->assertDontSee(route('members.edit', $member));

        $this->get(route('member-accounts.index'))->assertForbidden();
        $this->get(route('shipping-tariffs.index'))->assertForbidden();
        $this->post(route('members.store'))->assertForbidden();
        $this->post(route('products.store'))->assertForbidden();
        $this->post(route('lapaks.store'))->assertForbidden();
        $this->put(route('lapaks.update', $lapak))->assertForbidden();
        $this->delete(route('lapaks.destroy', $lapak))->assertForbidden();
        $this->post(route('members.approve', $member))->assertForbidden();
        $this->post(route('returns.store'))->assertForbidden();
    }

    public function test_owner_dashboard_sections_and_periods(): void
    {
        $owner = User::factory()->create(['role_id' => $this->ownerRole->id, 'is_active' => true]);
        $this->actingAs($owner)->get('/owner/dashboard?period=today')
            ->assertOk()->assertViewHas('days', 1)->assertSee('Perlu Diperhatikan')
            ->assertDontSee('Tarif Ongkir')->assertDontSee('Status Bagi Hasil Mitra');

        foreach (['finance' => 'Status Bagi Hasil Mitra', 'lapak' => 'Performa Penjualan per Lapak', 'products' => 'Peringkat Produk'] as $section => $heading) {
            $this->get("/owner/dashboard?section={$section}&period=7d")
                ->assertOk()->assertViewHas('days', 7)->assertSee($heading)->assertDontSee('Perlu Diperhatikan');
        }
    }

    /**
     * 12. Logout: Mengakhiri sesi secara aman dan mengarahkan ke /.
     */
    public function test_user_can_logout_and_session_is_invalidated(): void
    {
        $user = User::factory()->create(['role_id' => $this->memberRole->id, 'is_active' => true]);

        $this->actingAs($user);
        $this->assertAuthenticatedAs($user);

        $response = $this->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/');
    }
}
