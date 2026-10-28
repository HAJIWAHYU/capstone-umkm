<?php

namespace Database\Seeders;

use App\Models\PromoRule;
use Illuminate\Database\Seeder;

class PromoRuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $promos = [
            [
                'rule_name' => 'Promo Bagi Hasil Standar (1k / 1k)',
                'member_reduction' => 1000.00,
                'owner_fee_reduction' => 1000.00,
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'is_active' => true,
            ],
            [
                'rule_name' => 'Promo Khusus Akhir Pekan (500 / 500)',
                'member_reduction' => 500.00,
                'owner_fee_reduction' => 500.00,
                'start_date' => '2026-01-01',
                'end_date' => '2026-12-31',
                'is_active' => true,
            ],
        ];

        foreach ($promos as $promo) {
            PromoRule::updateOrCreate(
                ['rule_name' => $promo['rule_name']],
                $promo
            );
        }
    }
}
