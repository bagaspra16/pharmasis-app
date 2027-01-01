<?php

namespace Tests\Feature;

use App\Services\UiTranslationService;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class Phase2PublicPricingTest extends TestCase
{
    use DatabaseTransactions;
    public function test_public_pricing_is_in_requested_order_and_cannot_sell_on_production(): void
    {
        config([
            'pharmasis_billing.payment.mode' => 'stub',
            'pharmasis_billing.payment.midtrans.enabled' => false,
        ]);
        $html = $this->get('/?lang=id')->assertOk()->getContent();
        $integrity = strpos($html, 'id="section-goals"');
        $start = strpos($html, 'id="section-pricing"');
        $navigation = strpos($html, 'id="section-cta"');
        $this->assertIsInt($integrity);
        $this->assertIsInt($start);
        $this->assertIsInt($navigation);
        $this->assertTrue($integrity < $start && $start < $navigation);
        $pricing = substr($html, $start, $navigation - $start);
        foreach (['free','plus','plus_max'] as $plan) {
            $this->assertStringContainsString('data-pricing-plan="'.$plan.'"', $pricing);
        }
        $this->assertStringNotContainsString('data-pricing-plan="guest"', $pricing);
        foreach (['Rp 0','Rp 19.000','Rp 29.000','Harga uji Sandbox','Belum tersedia untuk dibeli'] as $label) {
            $this->assertStringContainsString($label, $pricing);
        }
        $this->assertSame(3, substr_count($pricing, 'data-pricing-compare-open'));
        $this->assertSame(1, substr_count($pricing, '<dialog id="ph-price-compare-dialog"'));
        $this->assertStringNotContainsString('<dialog open', $pricing);
        $this->assertStringContainsString('data-pricing-compare-close', $pricing);
        $this->assertStringContainsString('Bandingkan paket', $pricing);
        $this->assertStringContainsString('Rp 950', $pricing);
        $this->assertStringContainsString('Rp 725', $pricing);
        $this->assertStringContainsString('data-pricing-scroll-top', $pricing);
        $this->assertStringContainsString('href="'.route('register').'"', $pricing);
        $this->assertStringNotContainsString('/account/billing/sandbox', $pricing);
    }

    public function test_production_does_not_expose_sandbox_prices_or_checkout_links(): void
    {
        $this->app->instance('env','production');
        config(['app.env'=>'production','pharmasis_billing.payment.mode'=>'sandbox','pharmasis_billing.payment.midtrans.enabled'=>true,'pharmasis_billing.payment.midtrans.server_key'=>'SB-synthetic','pharmasis_billing.payment.midtrans.client_key'=>'SB-Mid-client-synthetic','pharmasis_billing.payment.midtrans.signature_secret_key'=>'synthetic','pharmasis_billing.sandbox_packages.plus.amount_minor'=>12345,'pharmasis_billing.sandbox_packages.plus_max.amount_minor'=>67890,'pharmasis_billing.enforcement_enabled'=>false]);
        try {
            $html=$this->get('/?lang=id')->assertOk()->getContent();
            $pricing=substr($html,strpos($html,'id="section-pricing"'),strpos($html,'id="section-cta"')-strpos($html,'id="section-pricing"'));
            $this->assertStringContainsString('Rp 19.000',$pricing);
            $this->assertStringContainsString('Rp 29.000',$pricing);
            $this->assertStringContainsString('Paket berbayar',$pricing);
            $this->assertStringNotContainsString('Tarif rencana',$pricing);
            $this->assertStringContainsString('Paket Gratis: 5 penggunaan AI',$pricing);
            $this->assertStringNotContainsString('/account/billing/live?plan=',$pricing);
            $this->assertStringNotContainsString('Rp 950',$pricing);
            $this->assertStringNotContainsString('Rp 725',$pricing);
            $this->assertStringNotContainsString('Harga uji Sandbox',$pricing);
            $this->assertStringNotContainsString('Rp 12.345',$pricing);
            $this->assertStringNotContainsString('Rp 67.890',$pricing);
            $this->assertStringNotContainsString('/account/billing/sandbox?plan=',$pricing);
        } finally {
            $this->app->instance('env','testing');
            config(['app.env'=>'testing']);
        }
    }

    public function test_every_pricing_locale_has_the_full_translation_catalog(): void
    {
        $all = app(UiTranslationService::class)->all();
        $keys = array_keys(array_filter($all['en'], static fn (string $key): bool => str_starts_with($key, 'pricing_'), ARRAY_FILTER_USE_KEY));
        $this->assertGreaterThanOrEqual(20, count($keys));
        foreach (config('pharmasis_identity.locales') as $lang) {
            foreach ($keys as $key) {
                $this->assertNotEmpty($all[$lang][$key] ?? null, "$lang:$key");
            }
            $html = $this->withUnencryptedCookie('pharmasis_lang', $lang)->get(route('home'))->assertOk()->getContent();
            $start = strpos($html, 'id="section-pricing"');
            $end = strpos($html, 'id="section-cta"');
            $pricing = substr($html, $start, $end - $start);
            foreach (['pricing_title','pricing_guest_suffix','pricing_credit_suffix','pricing_preview_notice'] as $key) {
                $this->assertStringContainsString(e($all[$lang][$key]), $pricing, "$lang:$key");
            }
        }
    }

    public function test_sandbox_pricing_preserves_the_selected_plan_for_guests_and_authenticated_patients(): void
    {
        config([
            'pharmasis_billing.payment.mode' => 'sandbox',
            'pharmasis_billing.payment.midtrans.enabled' => true,
            'pharmasis_billing.payment.midtrans.is_production' => false,
            'pharmasis_billing.payment.midtrans.server_key' => 'SB-SYNTHETIC',
            'pharmasis_billing.payment.midtrans.client_key' => 'synthetic',
            'pharmasis_billing.payment.midtrans.signature_secret_key' => 'synthetic',
        ]);
        $plus = route('account.billing.sandbox', ['plan' => 'plus']);
        $max = route('account.billing.sandbox', ['plan' => 'plus_max']);
        $this->get('/?lang=id')->assertOk()->assertSee($plus)->assertSee($max);
        $this->get($max)->assertRedirect(route('login'))->assertSessionHas('url.intended', $max);

        $patient = User::factory()->create();
        $this->actingAs($patient)->get('/?lang=id')->assertOk()->assertSee($plus)->assertSee($max);
        $this->get($plus)->assertOk()->assertSee('plus');
        $this->get($max)->assertOk()->assertSee('plus_max');
        $admin = User::factory()->superAdmin()->create();
        $html = $this->actingAs($admin)->get('/?lang=id')->assertOk()->getContent();
        $pricing = substr($html, strpos($html, 'id="section-pricing"'), strpos($html, 'id="section-cta"') - strpos($html, 'id="section-pricing"'));
        $this->assertStringNotContainsString('/account/billing/sandbox?plan=', $pricing);
    }
}
