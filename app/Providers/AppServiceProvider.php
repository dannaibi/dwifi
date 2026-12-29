<?php

namespace App\Providers;

use App\Contracts\PaymentProviderInterface;
use App\Contracts\RouterAdapterInterface;
use App\Services\Mikrotik\MikrotikService;
use App\Services\Payments\PaystackService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(RouterAdapterInterface::class, MikrotikService::class);
        $this->app->bind(PaymentProviderInterface::class, PaystackService::class);
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Alert badge counts for the admin layout (cached 30s inside AlertService)
        \Illuminate\Support\Facades\View::composer(['layouts.admin', 'layouts.partials.sidebar-nav'], function ($view) {
            try {
                $view->with('alertCounts', app(\App\Services\AlertService::class)->counts());
            } catch (\Throwable $e) {
                $view->with('alertCounts', ['total' => 0, 'critical' => 0]);
            }
        });
    }
}
