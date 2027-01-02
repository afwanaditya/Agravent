<?php

namespace App\Providers;

use App\View\Composers\LoginComposer;
use App\View\Composers\PortalHomeComposer;
use App\View\Composers\StaffDashboardComposer;
use Illuminate\Support\Facades\View;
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
        View::composer('portal.index', PortalHomeComposer::class);
        View::composer('auth.login', LoginComposer::class);
        View::composer('dashboard.staf-dinas', StaffDashboardComposer::class);
    }
}
