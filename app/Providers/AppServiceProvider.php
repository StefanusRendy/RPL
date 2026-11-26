<?php

namespace App\Providers;

use App\Models\Charger;
use App\Models\ChargingSession;
use App\Models\Payment;
use App\Models\SystemSetting;
use App\Models\Tariff;
use App\Observers\OperationalAuditObserver;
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
        Charger::observe(OperationalAuditObserver::class);
        ChargingSession::observe(OperationalAuditObserver::class);
        Tariff::observe(OperationalAuditObserver::class);
        Payment::observe(OperationalAuditObserver::class);

        View::composer('admin.*', function ($view): void {
            $view->with('systemSettings', SystemSetting::values());
        });
    }
}
