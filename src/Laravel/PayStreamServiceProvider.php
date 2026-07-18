<?php

namespace PayStream\Sdk\Laravel;

use Illuminate\Support\ServiceProvider;
use PayStream\Sdk\PayStreamClient;
use PayStream\Sdk\PayStreamDashboardClient;

class PayStreamServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__ . '/../../config/paystream.php', 'paystream');

        $this->app->singleton(PayStreamClient::class, function () {
            return new PayStreamClient(
                apiToken: (string) config('paystream.api_token'),
                baseUrl: (string) config('paystream.base_url'),
            );
        });

        // scoped(), not singleton(): this client holds a logged-in user's
        // token as mutable state, so under Octane/queue workers (where the
        // container can outlive a single request) it must be rebuilt fresh
        // per request rather than leaking one user's session into another's.
        $this->app->scoped(PayStreamDashboardClient::class, function () {
            return new PayStreamDashboardClient(
                baseUrl: (string) config('paystream.dashboard_base_url'),
            );
        });
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../../config/paystream.php' => config_path('paystream.php'),
        ], 'paystream-config');
    }
}
