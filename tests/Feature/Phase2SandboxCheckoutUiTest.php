<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Phase2SandboxCheckoutUiTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config([
            'pharmasis_billing.payment.mode'=>'sandbox',
            'pharmasis_billing.payment.midtrans.enabled'=>true,
            'pharmasis_billing.payment.midtrans.is_production'=>false,
            'pharmasis_billing.payment.midtrans.server_key'=>'SB-synthetic-only',
            'pharmasis_billing.payment.midtrans.client_key'=>'SB-Mid-client-fixture',
            'pharmasis_billing.payment.midtrans.signature_secret_key'=>'synthetic-signature',
        ]);
    }

    public function test_checkout_ui_uses_official_local_logos_and_sandbox_only_popup(): void
    {
        $patient = User::factory()->create();
        $url = route('account.billing.sandbox', ['plan'=>'plus']);
        $this->actingAs($patient)->get($url)->assertOk()
            ->assertSee('payment-methods/qris.png')
            ->assertSee('payment-methods/bca.png')
            ->assertSee('payment-methods/visa.png')
            ->assertSee('payment-methods/mastercard.png')
            ->assertSee('https://app.sandbox.midtrans.com/snap/snap.js')
            ->assertSee('SB-Mid-client-fixture')
            ->assertSee('onSuccess: () => verify()', false)
            ->assertSee('onPending: () => verify()', false)
            ->assertDontSee('SB-synthetic-only')
            ->assertDontSee('synthetic-signature');
        config(['pharmasis_billing.payment.midtrans.client_key'=>'production-like-client-key']);
        $this->get($url)->assertOk()->assertDontSee('https://app.sandbox.midtrans.com/snap/snap.js')
            ->assertDontSee('production-like-client-key')
            ->assertSee('id="sbx-checkout"', false)->assertSee('target="_blank"', false);
        Http::assertNothingSent();
    }

    public function test_checkout_ui_locale_labels_are_available_without_fallback(): void
    {
        foreach (config('pharmasis_identity.locales') as $locale) {
            foreach (['sandbox_period','sandbox_virtual_account','sandbox_logos_note','sandbox_popup_note','sandbox_opening','sandbox_pending_notice'] as $key) {
                $this->assertTrue(app('translator')->hasForLocale('billing.'.$key, $locale), $locale.':'.$key);
            }
        }
    }
}
