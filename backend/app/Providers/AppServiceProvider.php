<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use App\Policies\ReportPolicy;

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
        date_default_timezone_set(config('app.timezone', 'UTC'));
        Gate::define('vendor-report', [ReportPolicy::class, 'vendorReport']);
        Gate::define('admin-report', [ReportPolicy::class, 'adminReport']);
        Gate::define('report-export', [ReportPolicy::class, 'export']);
    }
}
