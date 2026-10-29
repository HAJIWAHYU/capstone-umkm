<?php

namespace App\Providers;

use App\Models\Consignment;
use App\Models\DailySale;
use App\Models\Lapak;
use App\Models\Member;
use App\Models\MemberDailyEarning;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Policies\ConsignmentPolicy;
use App\Policies\DailySalePolicy;
use App\Policies\LapakPolicy;
use App\Policies\MemberDailyEarningPolicy;
use App\Policies\MemberPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\ProductPolicy;
use App\Policies\ProductReturnPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Consignment::class, ConsignmentPolicy::class);
        Gate::policy(DailySale::class, DailySalePolicy::class);
        Gate::policy(Lapak::class, LapakPolicy::class);
        Gate::policy(Member::class, MemberPolicy::class);
        Gate::policy(MemberDailyEarning::class, MemberDailyEarningPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(ProductReturn::class, ProductReturnPolicy::class);
    }
}
