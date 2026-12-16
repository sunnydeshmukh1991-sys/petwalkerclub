<?php

namespace App\Providers;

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
        // Keep JSON money values clean (116.82, not 116.81999999999999) on hosts with an old php.ini.
        ini_set('serialize_precision', '-1');

        // Backup for hosts where cron isn't set up yet.
        if (! $this->app->runningInConsole() && ! $this->app->runningUnitTests()) \App\Http\Controllers\CronController::fallback();
    }
}
