<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Contract\Messaging;
use App\Services\NotificationService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind Firebase Messaging
        $this->app->singleton(Messaging::class, function ($app) {
            $factory = (new Factory)->withServiceAccount(config_path('service_key.json'));
            return $factory->createMessaging();
        });

        // Bind NotificationService
        $this->app->singleton(NotificationService::class, function ($app) {
            return new NotificationService($app->make(Messaging::class));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
