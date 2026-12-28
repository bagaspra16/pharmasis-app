<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // Ordinary feature tests must never write billable/operational telemetry
        // to the developer database. Billing-specific tests explicitly opt in
        // inside their rollback-only DatabaseTransactions fixture.
        $app['config']->set([
            'pharmasis_billing.enforcement_enabled' => false,
            'pharmasis_billing.shadow_mode_enabled' => false,
            'pharmasis_billing.guest_trial_enabled' => false,
            'pharmasis_billing.purchases_enabled' => false,
            'pharmasis_billing.payment.mode' => 'stub',
            'pharmasis_billing.payment.midtrans.enabled' => false,
            'pharmasis_billing.payment.midtrans.is_production' => false,
        ]);

        return $app;
    }
}
