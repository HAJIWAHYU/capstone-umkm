<?php

namespace Tests\Feature;

use App\Models\Consignment;
use App\Models\ConsignmentDetail;
use App\Models\DailySaleDetail;
use App\Models\Lapak;
use App\Models\Member;
use App\Models\Product;
use App\Models\PromoRule;
use App\Models\Role;
use App\Models\User;
use App\Models\UserLapak;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlexibleMemberPromoTest extends TestCase
{
    use RefreshDatabase;

    protected User $adminLapak;
    protected Lapak $lapak;
    protected ConsignmentDetail $consignmentDetail;
    protected PromoRule $promoRule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);

        $ownerRole = Role::where('name', Role::OWNER)->firstOrFail();
        $adminLapakRole = Role::where('name', Role::ADMIN_LAPAK)->firstOrFail();

        $owner = User::factory()->create(['role_id' => $ownerRole->id, 'is_active' => true]);
        $this->adminLapak = User::factory()->create(['role_id' => $adminLapakRole->id, 'is_active' => true]);

        $this->lapak = Lapak::create([
            'lapak_name' => 'Lapak Promo Test',
            'use_shipping' => false,
            'is_active' => true,
        ]);

        UserLapak::create([
            'user_id' => $this->adminLapak->id,
            'lapak_id' => $this->lapak->id,
            'start_date' => now()->subDays(5)->toDateString(),
            'is_active' => true,
        ]);

        $member = Member::create([
            'member_code' => 'MBR-PRM',
            'name' => 'Mitra Promo',
            'is_active' => true,
        ]);

        $product = Product::create([
            'member_id' => $member->id,
            'product_code' => 'PRD-PRM',
            'product_name' => 'Kue Sus',
            'member_price' => 10000,
            'default_owner_fee' => 2000,
            'is_active' => true,
        ]);

        $consignment = Consignment::create([
            'consignment_number' => 'CSG-PRM-001',
            'consignment_date' => now()->toDateString(),
            'member_id' => $member->id,
            'received_by_user_id' => $owner->id,
        ]);

        $this->consignmentDetail = ConsignmentDetail::create([
            'consignment_id' => $consignment->id,
            'product_id' => $product->id,
            'lapak_id' => $this->lapak->id,
            'quantity' => 50,
            'member_price_snapshot' => 10000,
            'owner_fee_snapshot' => 2000,
            'selling_price_snapshot' => 12000,
        ]);

        $this->promoRule = PromoRule::create([
            'rule_name' => 'Promo Jumat Berkah',
            'member_reduction' => 1000,
            'owner_fee_reduction' => 1000,
            'start_date' => now()->subDays(5)->toDateString(),
            'end_date' => now()->addDays(5)->toDateString(),
            'is_active' => true,
        ]);
    }

    public function test_promo_with_zero_member_reduction_still_reduces_umkm_fee_by_1000(): void
    {
        $this->actingAs($this->adminLapak)->post(route('daily-sales.store'), [
            'lapak_id' => $this->lapak->id,
            'sale_date' => now()->toDateString(),
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetail->id,
                    'normal_qty' => 2,
                    'promo_qty' => 3,
                    'promo_rule_id' => $this->promoRule->id,
                    'promo_member_reduction' => 0,
                ],
            ],
        ])->assertRedirect();

        $detail = DailySaleDetail::firstOrFail();
        $this->assertEquals(10000.0, (float) $detail->promo_member_price_snapshot);
        $this->assertEquals(1000.0, (float) $detail->promo_owner_fee_snapshot);
        $this->assertEquals(11000.0, (float) $detail->promo_selling_price_snapshot);
    }

    public function test_promo_with_custom_member_reduction_calculates_exact_snapshots(): void
    {
        $this->actingAs($this->adminLapak)->post(route('daily-sales.store'), [
            'lapak_id' => $this->lapak->id,
            'sale_date' => now()->toDateString(),
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetail->id,
                    'normal_qty' => 0,
                    'promo_qty' => 5,
                    'promo_rule_id' => $this->promoRule->id,
                    'promo_member_reduction' => 1500,
                ],
            ],
        ])->assertRedirect();

        $detail = DailySaleDetail::firstOrFail();
        $this->assertEquals(8500.0, (float) $detail->promo_member_price_snapshot);
        $this->assertEquals(1000.0, (float) $detail->promo_owner_fee_snapshot);
        $this->assertEquals(9500.0, (float) $detail->promo_selling_price_snapshot);
    }

    public function test_promo_member_reduction_cannot_be_negative_or_exceed_member_price(): void
    {
        // Negatif ditolak oleh FormRequest
        $this->actingAs($this->adminLapak)->post(route('daily-sales.store'), [
            'lapak_id' => $this->lapak->id,
            'sale_date' => now()->toDateString(),
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetail->id,
                    'normal_qty' => 0,
                    'promo_qty' => 2,
                    'promo_rule_id' => $this->promoRule->id,
                    'promo_member_reduction' => -500,
                ],
            ],
        ])->assertSessionHasErrors('items.0.promo_member_reduction');

        // Sama dengan harga pokok member ditolak oleh PricingService
        $this->actingAs($this->adminLapak)->post(route('daily-sales.store'), [
            'lapak_id' => $this->lapak->id,
            'sale_date' => now()->toDateString(),
            'items' => [
                [
                    'consignment_detail_id' => $this->consignmentDetail->id,
                    'normal_qty' => 0,
                    'promo_qty' => 2,
                    'promo_rule_id' => $this->promoRule->id,
                    'promo_member_reduction' => 10000,
                ],
            ],
        ])->assertSessionHasErrors('error');

        $this->assertDatabaseCount('daily_sales', 0);
    }
}
