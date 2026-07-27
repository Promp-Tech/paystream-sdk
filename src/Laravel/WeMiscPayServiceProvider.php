<?php

namespace WeMiscPay\Sdk\Laravel;

use Illuminate\Support\ServiceProvider;
use WeMiscPay\Sdk\WeMiscPayClient;
use WeMiscPay\Sdk\WeMiscPayDashboardClient;

class WeMiscPayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/wemisc-pay.php', 'wemisc-pay');

        $this->app->singleton(WeMiscPayClient::class, function () {
            return new WeMiscPayClient(
                apiToken: (string) config('wemisc-pay.api_token'),
                baseUrl: (string) config('wemisc-pay.base_url'),
            );
        });

        // scoped(), not singleton(): this client holds a logged-in user's
        // token as mutable state, so under Octane/queue workers (where the
        // container can outlive a single request) it must be rebuilt fresh
        // per request rather than leaking one user's session into another's.
        $this->app->scoped(WeMiscPayDashboardClient::class, function () {
            return new WeMiscPayDashboardClient(
                baseUrl: (string) config('wemisc-pay.dashboard_base_url'),
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/wemisc-pay.php' => config_path('wemisc-pay.php'),
        ], 'wemisc-pay-config');
    }
}
