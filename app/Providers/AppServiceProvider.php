<?php

namespace App\Providers;

use App\Auth\PortalUserProvider;
use App\Database\Connectors\TimeoutMySqlConnector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind('db.connector.mysql', TimeoutMySqlConnector::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('portal', function ($app, array $config): PortalUserProvider {
            return new PortalUserProvider($app['hash'], $config['model']);
        });
    }
}
