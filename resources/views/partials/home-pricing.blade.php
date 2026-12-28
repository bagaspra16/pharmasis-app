@push('head')
<style>
    /* Glass pricing, adapted for the Pharmasis palette and native Blade layout.
       No external backdrop assets; cards and actions remain readable without JS. */
    .ph-pricing-stage { position: relative; color: #0c3430; }
    .ph-pricing-header { max-width: 42rem; margin: 0 auto 2.25rem; text-align: center; }
    .ph-pricing-kicker { display: block; color: #0b7568; font-size: .7rem; font-weight: 700; letter-spacing: .17em; text-transform: uppercase; margin-bottom: .6rem; }
    .ph-pricing-title { font-size: clamp(2rem, 4.6vw, 3.55rem); line-height: 1.05; margin: 0 0 .85rem; color: #123c37; }
    .ph-pricing-subtitle { color: #526b64; font-size: .9rem; line-height: 1.65; margin: 0 auto; max-width: 36rem; }
    .ph-pricing-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: clamp(.7rem, 1.6vw, 1.25rem); align-items: stretch; }
    .ph-price-card {
        position: relative;
        isolation: isolate;
        display: flex;
        flex-direction: column;
        min-width: 0;
        border-radius: 1.35rem;
        padding: clamp(1.1rem, 2.3vw, 1.9rem);
        border: 1px solid rgba(255, 255, 255, .95);
        background: radial-gradient(ellipse at 5% 0%, rgba(158, 231, 205, .24), transparent 55%), linear-gradient(147deg, rgba(255,255,255,.78), rgba(230,249,240,.36));
        box-shadow: 0 14px 43px rgba(13, 86, 72, .10), inset 0 1px 0 rgba(255, 255, 255, .95);
        backdrop-filter: blur(16px);
        -webkit-backdrop-filter: blur(16px);
    }
    .ph-price-card--featured {
        border-color: rgba(32, 155, 128, .40);
        background: radial-gradient(ellipse at 90% 10%, rgba(100,220,181,.35), transparent 58%), linear-gradient(150deg, rgba(238,255,246,.78), rgba(189,239,219,.57));
        box-shadow: 0 20px 48px rgba(13, 113, 91, .17), inset 0 1px 0 rgba(255, 255, 255, .95);
    }
    .ph-price-card--preview { background: radial-gradient(ellipse at 95% 0%,rgba(163,224,213,.25),transparent 55%),linear-gradient(150deg, rgba(255,255,255,.84), rgba(229,246,241,.46)); }
    .ph-price-card__heading { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .55rem; margin-bottom: 1.25rem; }
    .ph-price-card__name { color: #123c37; font-size: 1.05rem; line-height: 1.25; font-weight: 700; overflow-wrap: anywhere; }
    .ph-price-card__badge { font-size: .64rem; font-weight: 700; color: #22695a; border: 1px solid rgba(18,134,110,.24); border-radius: 999px; padding: .25rem .55rem; text-align: center; line-height: 1.45; }
    .ph-price-card--featured .ph-price-card__badge { color: #063a2f; background: #b8f1d7; border-color: #b8f1d7; }
    .ph-price-card__price { text-align: start; font-size: clamp(1.7rem, 3.1vw, 2.7rem); line-height: 1.12; letter-spacing: -.04em; font-weight: 650; color: #123c37; margin-bottom: .38rem; overflow-wrap: anywhere; }
    .ph-price-card--preview .ph-price-card__price { text-align: start; font-size: clamp(1.7rem, 3.1vw, 2.7rem); }
    .ph-price-card__period { font-size: .76rem; color: #507269; margin-bottom: 1.3rem; line-height: 1.5; }
    .ph-price-card__features { border-top: 1px solid rgba(18,134,110,.17); padding-top: 1.25rem; display: grid; gap: .9rem; list-style: none; margin: 0 0 1.5rem; font-size: .84rem; line-height: 1.55; color: #284d45; }
    .ph-price-card__features li { display: flex; align-items: flex-start; gap: .62rem; min-width: 0; }
    .ph-price-card__features li > span { overflow-wrap: anywhere; }
    .ph-price-card__features svg { color: #12866e; flex: 0 0 1rem; width: 1rem; height: 1rem; margin-top: .17rem; }
    .ph-price-card__action { margin-top: auto; }
    .ph-price-cta, .ph-price-disabled { min-height: 3rem; width: 100%; padding: .7rem 1rem; display: flex; align-items: center; justify-content: center; gap: .65rem; border-radius: 999px; text-align: center; font-size: .84rem; font-weight: 700; line-height: 1.25; }
    .ph-price-cta { color: #215e50; border: 1px solid rgba(22, 139, 111, .25); background: rgba(255,255,255,.54); text-decoration: none; }
    .ph-price-cta:hover { background: rgba(218,250,232,.85); color: #104e40; }
    .ph-price-cta:focus-visible { outline: 3px solid #12866e; outline-offset: 3px; }
    .ph-price-card--featured .ph-price-cta { color: #f4fffa; background: #11785f; border-color: #11785f; }
    .ph-price-card--featured .ph-price-cta:hover { color: #fff; background: #0a5a48; }
    .ph-price-disabled { color: #59786e; border: 1px dashed rgba(18,134,110,.25); background: rgba(255,255,255,.44); }
    .ph-price-cta svg { flex: 0 0 1rem; width: 1rem; height: 1rem; }
    [dir="rtl"] .ph-price-card__price { text-align: right; }
    [dir="rtl"] .ph-price-cta svg { transform: scaleX(-1); }
    .ph-pricing-guest { display:flex; align-items:center; justify-content:center; flex-wrap:wrap; gap:.6rem; text-align:center; margin:1.45rem auto 0; color:#526b64; font-size:.85rem; }
    .ph-pricing-guest a { font-weight:700; color:#0b7568; text-decoration:underline; text-underline-offset:3px; }
    .ph-pricing-note { max-width: 47rem; color: #526b64; line-height: 1.6; margin: 1.6rem auto 0; text-align: center; font-size: .78rem; }
    .ph-pricing-note strong { display: block; color: #28695a; margin-bottom: .25rem; font-size: .8rem; }
    @media (max-width: 767px) {
        .ph-pricing-grid { grid-template-columns: 1fr; }
        .ph-pricing-header { margin-bottom: 1.45rem; }
        .ph-price-card { padding: 1.25rem; }
        .ph-price-card__heading { margin-bottom: .8rem; }
        .ph-price-card__period { margin-bottom: .85rem; }
        .ph-price-card__features { gap: .7rem; padding-top: .85rem; margin-bottom: 1.1rem; }
    }
    @media (prefers-reduced-motion: no-preference) and (hover: hover) and (pointer: fine) {
        .ph-price-card { transition: transform .28s cubic-bezier(.2,.75,.3,1), border-color .2s, box-shadow .28s; }
        .ph-price-card:hover, .ph-price-card:focus-within { transform: translateY(-4px); border-color: rgba(43, 167, 132,.42); box-shadow: 0 22px 44px rgba(13,86,72,.14); }
        .ph-price-cta { transition: background-color .2s, color .2s; }
    }
</style>
@endpush

<section id="section-pricing" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20" aria-labelledby="pricing-title">
    <div class="ph-pricing-stage">
        <header class="ph-pricing-header">
            <span class="ph-pricing-kicker" data-i18n="pricing_kicker">Plans and pricing</span>
            <h2 id="pricing-title" class="display-roman ph-pricing-title" data-i18n="pricing_title">Healthcare information for everyone</h2>
            <p class="ph-pricing-subtitle" data-i18n="pricing_subtitle">Explore the essentials at no cost and choose the access level that fits your needs.</p>
        </header>

        @php
            $liveReady=app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->canStartCheckout();
            $productionPreview = app()->environment('production') && !$liveReady;
            $meteringAvailable = !$productionPreview || \App\Services\Billing\SalesControlService::meteringEnabled();
            $guestTrialAvailable = !$productionPreview || \App\Services\Billing\SalesControlService::guestEnabled();
            $sandboxReady = app(\App\Services\Billing\Gateways\MidtransSnapSandboxAdapter::class)->isSandboxConfigured();
            $canTestCheckout = $sandboxReady && auth()->check() && !auth()->user()->isSuperAdmin();
            $currentPricingPlan = auth()->check() ? app(\App\Services\Billing\EntitlementService::class)->resolveEffectivePlan(auth()->user())?->code : null;
            $packages = config(app()->environment('production')?'pharmasis_billing.live_packages':'pharmasis_billing.sandbox_packages', []);
            $freeAllowance = (int) (collect(config('pharmasis_billing.plans', []))->firstWhere('code', 'free')['monthly_credit_allowance'] ?? 5);
            $guestAllowance = (int) config('pharmasis_billing.guest_trial_allowance', 3);
            $plusPrice = (int) data_get($packages, 'plus.amount_minor', 19000);
            $maxPrice = (int) data_get($packages, 'plus_max.amount_minor', 29000);
            $plusCredits = (int) data_get($packages, 'plus.credits', 20);
            $maxCredits = (int) data_get($packages, 'plus_max.credits', 40);
            $formatPrice = static function(int $amount): string {
                if (app()->getLocale() === 'id') return 'Rp ' . number_format($amount, 0, ',', '.');
                $separator = match(app()->getLocale()) {
                    'de', 'es', 'pt' => '.',
                    'fr', 'ru' => ' ',
                    default => ',',
                };
                return 'IDR ' . number_format($amount, 0, '.', $separator);
            };
        @endphp
        <div class="ph-pricing-grid">
            <article class="ph-price-card" data-pricing-plan="free">
                <div class="ph-price-card__heading">
                    <h3 class="ph-price-card__name" data-i18n="pricing_free_plan">Free account</h3>
                    <span class="ph-price-card__badge" data-i18n="pricing_zero">Free</span>
                </div>
                <p class="ph-price-card__price" dir="ltr">{{ $formatPrice(0) }}</p>
                <p class="ph-price-card__period" data-i18n="pricing_monthly_allowance">30-day access period</p>
                <ul class="ph-price-card__features">
                    @if($meteringAvailable || $productionPreview)
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>@if(!$meteringAvailable){{ __('billing.planned_free_allowance',['count'=>$freeAllowance]) }}@else<strong>{{ $freeAllowance }}</strong> <span data-i18n="pricing_use_suffix">optional AI uses every 30 days</span>@endif</span></li>
                    @endif
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_essentials">Essential medicine and safety information</span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_account_features">Personal dashboard and usage tracking</span></li>
                </ul>
                <div class="ph-price-card__action">
                    @if(auth()->check())
                        @if($currentPricingPlan==='free')<span class="ph-price-disabled" data-pricing-active data-i18n="pricing_current">Current plan</span>@else<span class="ph-price-disabled" data-i18n="pricing_included">Included in your plan</span>@endif
                    @else
                    <a href="{{ auth()->check() ? route('account.billing') : route('register') }}" class="ph-price-cta"><span data-i18n="{{ auth()->check() ? 'pricing_view_plan' : 'pricing_register' }}">{{ auth()->check() ? 'View your plan' : 'Create a free account' }}</span><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
                    @endif
                </div>
            </article>
            <article class="ph-price-card ph-price-card--featured" data-pricing-plan="plus">
                <div class="ph-price-card__heading">
                    <h3 class="ph-price-card__name">Pharmasis Plus</h3>
                    @if($liveReady)<span class="ph-price-card__badge">{{ __('billing.live_price_badge') }}</span>@elseif($productionPreview)<span class="ph-price-card__badge">{{ __('billing.package_rate') }}</span>@else<span class="ph-price-card__badge" data-i18n="{{ $productionPreview ? 'pricing_not_for_sale' : 'pricing_test_price' }}">{{ $productionPreview ? 'Not yet available for purchase' : 'Sandbox test price' }}</span>@endif
                </div>
                <p class="ph-price-card__price" dir="ltr">{{ $formatPrice($plusPrice) }}</p>
                <p class="ph-price-card__period" data-i18n="pricing_monthly_allowance">30-day access period</p>
                <ul class="ph-price-card__features">
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><strong>{{ $plusCredits }}</strong> <span data-i18n="pricing_credit_suffix">optional AI credits every 30 days</span></span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_essentials">Essential medicine and safety information</span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_account_features">Personal dashboard and usage tracking</span></li>
                </ul>
                <div class="ph-price-card__action">
                    @if(in_array($currentPricingPlan,['sandbox_plus','plus'],true))
                        <span class="ph-price-disabled" data-pricing-active data-i18n="pricing_current">Current plan</span>
                    @elseif(auth()->check() && !auth()->user()->isSuperAdmin() && !\App\Services\Billing\EntitlementService::canSelectSandboxPackage($currentPricingPlan,'plus'))
                        <span class="ph-price-disabled" data-i18n="pricing_included">Included in your plan</span>
                    @elseif($liveReady && (!auth()->check() || app(\App\Services\Billing\LivePaymentService::class)->canSelect(auth()->user(),'plus')))
                        <a href="{{ route('account.billing.live', ['plan' => 'plus']) }}" class="ph-price-cta"><span>{{ __('billing.live_buy') }}</span><span aria-hidden="true"> →</span></a>
                    @elseif($canTestCheckout)
                        <a href="{{ route('account.billing.sandbox', ['plan' => 'plus']) }}" class="ph-price-cta"><span data-i18n="pricing_sandbox">Try Sandbox checkout</span><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
                    @elseif($sandboxReady && !auth()->check())
                        <a href="{{ route('account.billing.sandbox', ['plan' => 'plus']) }}" class="ph-price-cta"><span data-i18n="pricing_sign_in_test">Sign in to test checkout</span><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
                    @else
                        <span class="ph-price-disabled" data-i18n="pricing_not_for_sale">Not yet available for purchase</span>
                    @endif
                </div>
            </article>
            <article class="ph-price-card ph-price-card--preview" data-pricing-plan="plus_max">
                <div class="ph-price-card__heading">
                    <h3 class="ph-price-card__name">Pharmasis Plus Max</h3>
                    @if($liveReady)<span class="ph-price-card__badge">{{ __('billing.live_price_badge') }}</span>@elseif($productionPreview)<span class="ph-price-card__badge">{{ __('billing.package_rate') }}</span>@else<span class="ph-price-card__badge" data-i18n="{{ $productionPreview ? 'pricing_not_for_sale' : 'pricing_test_price' }}">{{ $productionPreview ? 'Not yet available for purchase' : 'Sandbox test price' }}</span>@endif
                </div>
                <p class="ph-price-card__price" dir="ltr">{{ $formatPrice($maxPrice) }}</p>
                <p class="ph-price-card__period" data-i18n="pricing_monthly_allowance">30-day access period</p>
                <ul class="ph-price-card__features">
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><strong>{{ $maxCredits }}</strong> <span data-i18n="pricing_credit_suffix">optional AI credits every 30 days</span></span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_essentials">Essential medicine and safety information</span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_account_features">Personal dashboard and usage tracking</span></li>
                </ul>
                <div class="ph-price-card__action">
                    @if(in_array($currentPricingPlan,['sandbox_plus_max','plus_max'],true))
                        <span class="ph-price-disabled" data-pricing-active data-i18n="pricing_current">Current plan</span>
                    @elseif(auth()->check() && !auth()->user()->isSuperAdmin() && !\App\Services\Billing\EntitlementService::canSelectSandboxPackage($currentPricingPlan,'plus_max'))
                        <span class="ph-price-disabled" data-i18n="pricing_included">Included in your plan</span>
                    @elseif($liveReady && (!auth()->check() || app(\App\Services\Billing\LivePaymentService::class)->canSelect(auth()->user(),'plus_max')))
                        <a href="{{ route('account.billing.live', ['plan' => 'plus_max']) }}" class="ph-price-cta"><span>{{ __('billing.live_buy') }}</span><span aria-hidden="true"> →</span></a>
                    @elseif($canTestCheckout)
                        <a href="{{ route('account.billing.sandbox', ['plan' => 'plus_max']) }}" class="ph-price-cta"><span data-i18n="{{ in_array($currentPricingPlan,['sandbox_plus','plus'],true) ? 'pricing_upgrade' : 'pricing_sandbox' }}">{{ in_array($currentPricingPlan,['sandbox_plus','plus'],true) ? 'Upgrade to Plus Max' : 'Try Sandbox checkout' }}</span><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
                    @elseif($sandboxReady && !auth()->check())
                        <a href="{{ route('account.billing.sandbox', ['plan' => 'plus_max']) }}" class="ph-price-cta"><span data-i18n="pricing_sign_in_test">Sign in to test checkout</span><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
                    @else
                        <span class="ph-price-disabled" data-i18n="pricing_not_for_sale">Not yet available for purchase</span>
                    @endif
                </div>
            </article>
        </div>
        @if($guestTrialAvailable)
        <div class="ph-pricing-guest">
            <span><strong>{{ $guestAllowance }}</strong> <span data-i18n="pricing_guest_suffix">optional AI trial uses without an account. Create a free account to continue.</span></span>
            <a href="#mc-intake-shell" data-i18n="pricing_try">Explore Pharmasis</a>
        </div>
        @else
            <div class="ph-pricing-guest"><a href="#mc-intake-shell" data-i18n="pricing_try">Explore Pharmasis</a></div>
        @endif
        <p class="ph-pricing-note">
            <strong data-i18n="pricing_safety">Essential healthcare and emergency guidance remain free.</strong>
            @if($liveReady)<span>{{ __('billing.live_no_auto') }}</span>@elseif($productionPreview)<span>{{ __('billing.planned_payment_notice') }}</span>@else<span data-i18n="{{ $productionPreview ? 'pricing_not_for_sale' : 'pricing_preview_notice' }}">{{ $productionPreview ? 'Not yet available for purchase' : 'Paid plan pricing is for Sandbox testing only. No real payment or plan activation.' }}</span>@endif
        </p>
    </div>
</section>
