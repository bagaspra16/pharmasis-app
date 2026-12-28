<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class ProductionReleaseCheckTest extends TestCase
{
    public function test_local_and_mixed_payment_config_fail_closed_without_database_inspection(): void
    {
        config(['app.env'=>'local','app.debug'=>true,'pharmasis_billing.payment.mode'=>'sandbox','pharmasis_billing.payment.midtrans.enabled'=>true,'pharmasis_billing.purchases_enabled'=>true]);
        DB::shouldReceive('selectOne')->never();
        $this->artisan('pharmasis:release-check',['--phase'=>'pre'])
            ->expectsOutputToContain('FAIL APP_ENV is production')
            ->expectsOutputToContain('FAIL Payment gateway stub only')
            ->expectsOutputToContain('FAIL Billing purchases disabled')
            ->expectsOutputToContain('STOP: release preconditions not satisfied')
            ->assertExitCode(1);
    }

    public function test_unknown_phase_is_rejected(): void
    {
        $this->artisan('pharmasis:release-check',['--phase'=>'invalid'])->expectsOutputToContain('Invalid phase')->assertExitCode(1);
    }
}
