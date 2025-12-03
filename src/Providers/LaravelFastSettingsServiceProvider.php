<?php

namespace Dipesh79\LaravelFastSettings\Providers;

use Dipesh79\LaravelFastSettings\LaravelFastSettingsManager;
use Illuminate\Support\ServiceProvider;

class LaravelFastSettingsServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        $this->app->singleton('laravel-fast-settings', function () {
            return new LaravelFastSettingsManager();
        });

        $this->mergeConfigFrom(__DIR__ . '/../config/laravel-fast-settings.php','laravel-fast-settings');
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__ . '/../config/laravel-fast-settings.php' => config_path('laravel-fast-settings.php'),
        ], 'config');
    }
}
