<?php

namespace Sudip\SmsGateway;

use Illuminate\Support\ServiceProvider;

class SmsGatewayServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/sms-gateway.php', 'sms-gateway');

        $this->app->singleton(SmsManager::class);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/sms-gateway.php' => config_path('sms-gateway.php'),
        ], 'sms-gateway-config');
    }
}
