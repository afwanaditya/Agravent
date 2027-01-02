<?php

namespace App\Providers;

use App\View\Composers\CalendarComposer;
use App\View\Composers\EventListComposer;
use App\View\Composers\LoginComposer;
use App\View\Composers\PermitDetailComposer;
use App\View\Composers\PermitListComposer;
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
        View::composer('event.index', EventListComposer::class);
        View::composer('kalender.index', CalendarComposer::class);
        View::composer('izin.antrean', PermitListComposer::class);
        View::composer('izin.show', PermitDetailComposer::class);
        View::composer('dashboard.staf-dinas', StaffDashboardComposer::class);
    }
}
