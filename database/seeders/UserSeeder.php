<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $ownerRole = Role::where('name', Role::OWNER)->first();
        $adminBaseRole = Role::where('name', Role::ADMIN_BASE)->first();
        $adminLapakRole = Role::where('name', Role::ADMIN_LAPAK)->first();
        $memberRole = Role::where('name', Role::MEMBER)->first();

        // 1. Buat sample member
        $sampleMember = Member::firstOrCreate(
            ['member_code' => 'MBR-001'],
            [
                'name' => 'Dapur Berkah Sari',
                'phone' => '081234567890',
                'address' => 'Jl. Merdeka No. 10, Jakarta',
                'is_active' => true,
            ]
        );

        $accounts = [
            [
                'name' => 'Owner UMKM',
                'email' => 'owner@umkm.test',
                'role_id' => $ownerRole?->id,
                'member_id' => null,
            ],
            [
                'name' => 'Admin Base Pusat',
                'email' => 'adminbase@umkm.test',
                'role_id' => $adminBaseRole?->id,
                'member_id' => null,
            ],
            [
                'name' => 'Admin Lapak Utama',
                'email' => 'adminlapak@umkm.test',
                'role_id' => $adminLapakRole?->id,
                'member_id' => null,
            ],
            [
                'name' => 'Member Dapur Berkah',
                'email' => 'member@umkm.test',
                'role_id' => $memberRole?->id,
                'member_id' => $sampleMember->id,
            ],
        ];

        $envPassword = env('SEEDER_INITIAL_PASSWORD');

        foreach ($accounts as $account) {
            $existingUser = User::where('email', $account['email'])->first();

            if ($existingUser) {
                // Idempotent: Jangan ubah password akun yang sudah ada
                continue;
            }

            // Keamanan: Gunakan SEEDER_INITIAL_PASSWORD dari env jika ada,
            // atau buat password acak kriptografis yang hanya dicetak sekali di terminal saat dibuat.
            $passwordToUse = $envPassword;
            $isRandom = false;

            if (empty($passwordToUse)) {
                $passwordToUse = Str::password(16, true, true, false);
                $isRandom = true;
            }

            User::create([
                'name' => $account['name'],
                'email' => $account['email'],
                'password' => Hash::make($passwordToUse),
                'role_id' => $account['role_id'],
                'member_id' => $account['member_id'],
                'is_active' => true,
                'email_verified_at' => now(),
            ]);

            if ($isRandom) {
                $this->command?->warn("[SECURITY] Akun baru '{$account['email']}' dibuat dengan password acak: {$passwordToUse}");
            } else {
                $this->command?->info("Akun baru '{$account['email']}' dibuat menggunakan SEEDER_INITIAL_PASSWORD.");
            }
        }
    }
}
