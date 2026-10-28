<?php

namespace Database\Seeders;

use App\Models\ShippingTariff;
use Illuminate\Database\Seeder;

class ShippingTariffSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tariffs = [
            ['min_qty' => 1, 'max_qty' => 10, 'shipping_fee' => 5000.00],
            ['min_qty' => 11, 'max_qty' => 20, 'shipping_fee' => 10000.00],
            ['min_qty' => 21, 'max_qty' => 50, 'shipping_fee' => 15000.00],
            ['min_qty' => 51, 'max_qty' => 80, 'shipping_fee' => 20000.00],
            ['min_qty' => 81, 'max_qty' => 110, 'shipping_fee' => 30000.00],
        ];

        foreach ($tariffs as $tariff) {
            ShippingTariff::updateOrCreate(
                [
                    'min_qty' => $tariff['min_qty'],
                    'max_qty' => $tariff['max_qty'],
                ],
                [
                    'shipping_fee' => $tariff['shipping_fee'],
                ]
            );
        }
    }
}
