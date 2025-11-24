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
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        //
    }
}
