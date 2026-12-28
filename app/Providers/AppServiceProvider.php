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
        $this->app->singleton(\App\Services\UiTranslationService::class);
        $this->app->singleton(\App\Services\Billing\PlanCatalogService::class);
        $this->app->singleton(\App\Services\Billing\EntitlementService::class);
        $this->app->singleton(\App\Services\Billing\CreditLedgerService::class);
        $this->app->scoped(\App\Services\Billing\UsageMeter::class);
        $this->app->scoped(\App\Services\Billing\UsageGuardService::class);
        $this->app->singleton(\App\Services\Billing\BillingOverviewService::class);
        $this->app->bind(
            \App\Services\Billing\Gateways\PaymentGatewayInterface::class,
            fn($app) => match(config('pharmasis_billing.payment.mode')) {
                'production' => $app->make(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class),
                'sandbox' => $app->make(\App\Services\Billing\Gateways\MidtransSnapSandboxAdapter::class),
                default => $app->make(\App\Services\Billing\Gateways\MidtransSnapStubAdapter::class),
            },
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production') || (bool) config('app.force_https', false) || str_starts_with((string) config('app.url'), 'https://')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
