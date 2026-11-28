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
        // ClinicalInputAnalyzer is a pure deterministic PHP class — no external deps.
        $this->app->singleton(\App\Services\Intake\ClinicalInputAnalyzer::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production') || env('FORCE_HTTPS', false) || str_starts_with(config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Sinkronisasi otomatis environment keys jika ada versi baru
        \App\Services\EnvSyncService::checkAndSync();
    }
}
