<?php

namespace App\Providers;

use App\Models\Lapak;
use App\Models\Member;
use App\Policies\LapakPolicy;
use App\Policies\MemberPolicy;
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
        Gate::policy(Lapak::class, LapakPolicy::class);
        Gate::policy(Member::class, MemberPolicy::class);
    }
}
