@push('head')
<style>
    .ph-pricing-stage{position:relative;color:#173d32}
    .ph-pricing-header{max-width:42rem;margin:0 auto 2.25rem;text-align:center}
    .ph-pricing-kicker{display:block;color:#276c57;font-size:.74rem;font-weight:650;letter-spacing:.08em;text-transform:uppercase;margin-bottom:.6rem}
    .ph-pricing-title{font-size:clamp(2rem,4.6vw,3.55rem);line-height:1.05;margin:0 0 .85rem;color:#123c37}
    .ph-pricing-subtitle{color:#526b64;font-size:.94rem;line-height:1.65;margin:0 auto;max-width:36rem}
    .ph-pricing-grid{
        display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:clamp(.9rem,1.8vw,1.4rem);align-items:stretch;
        position:relative;
    }
    .ph-price-card{
        position:relative;isolation:isolate;display:flex;flex-direction:column;min-width:0;
        border-radius:25px;padding:clamp(1.3rem,2.5vw,1.95rem);
        /* Neutral glass: no painted backdrop, only the optical finish on each card. */
        border:1px solid rgba(92,138,141,.40);
        background:linear-gradient(145deg,rgba(255,255,255,.62) 0%,rgba(255,255,255,.19) 29%,rgba(255,255,255,.08) 63%,rgba(255,255,255,.31) 100%);
        box-shadow:0 26px 48px -20px rgba(26,71,75,.25),0 6px 12px -4px rgba(26,71,75,.11),inset 0 0 0 2px rgba(255,255,255,.90),inset 2px 3px 6px rgba(255,255,255,.98),inset -3px -5px 10px rgba(77,124,130,.09);
        -webkit-backdrop-filter:blur(22px) saturate(110%);backdrop-filter:blur(22px) saturate(110%);
    }
    .ph-price-card::before{
        content:"";position:absolute;inset:3px;z-index:-1;pointer-events:none;border-radius:21px;
        background:linear-gradient(155deg,rgba(255,255,255,.76) 0%,rgba(255,255,255,.06) 17%,transparent 40%,rgba(255,255,255,.12) 76%,rgba(255,255,255,.55) 100%);
    }
    .ph-price-card--featured{
        border-color:#29999d;
        box-shadow:0 30px 54px -21px rgba(20,92,93,.34),0 6px 13px -3px rgba(26,71,75,.12),0 0 0 1px rgba(41,153,157,.22),inset 0 0 0 2px rgba(255,255,255,.98),inset 0 0 0 3px rgba(41,153,157,.18),inset 2px 3px 6px #fff,inset -3px -5px 10px rgba(77,124,130,.09);
    }
    @supports not ((backdrop-filter:blur(1px)) or (-webkit-backdrop-filter:blur(1px))){
        .ph-price-card{background:linear-gradient(155deg,#fff,#f5f9fa 60%,#fff)}
    }

    .ph-price-card__heading{display:grid;gap:.38rem;margin-bottom:.72rem}
    .ph-price-card__name{color:#173d32;font-size:1.24rem;line-height:1.25;font-weight:620;letter-spacing:-.025em;overflow-wrap:anywhere}
    .ph-price-card--featured .ph-price-card__name{color:#125c50}
    .ph-price-card__badge-row{display:flex;align-items:center;flex-wrap:wrap;justify-content:space-between;gap:.35rem;min-height:1.65rem}
    .ph-price-card__badge{font-size:.71rem;font-weight:550;color:#41635a;line-height:1.45;min-height:1em}
    .ph-price-entry{display:inline-flex;padding:.18rem .48rem;border-radius:999px;border:1px solid #b5d7d5;background:rgba(255,255,255,.75);color:#176765;font-size:.66rem;font-weight:650;line-height:1.35}
    .ph-price-card__purpose{color:#526b64;font-size:.87rem;line-height:1.5;margin:0 0 1.3rem;min-height:3em}
    .ph-price-card__price{text-align:start;font-size:clamp(1.95rem,3.35vw,2.95rem);line-height:1.13;letter-spacing:-.05em;font-weight:600;color:#173d32;margin:0 0 .4rem;overflow-wrap:anywhere}
    .ph-price-card--featured .ph-price-card__price{color:#125c50}
    .ph-price-card__period{font-size:.79rem;color:#526b64;margin:0 0 1.25rem;line-height:1.45}
    .ph-price-card__features{border-top:1px solid rgba(70,130,114,.2);padding-top:1.1rem;display:grid;gap:.85rem;list-style:none;margin:0 0 1.5rem;font-size:.86rem;line-height:1.5;color:#284d45}
    .ph-price-card__features li{display:flex;align-items:flex-start;gap:.65rem;min-width:0}
    .ph-price-card__features li>span{overflow-wrap:anywhere}
    .ph-price-card__features svg{color:#276c57;flex:0 0 1rem;width:1rem;height:1rem;margin-top:.17rem}
    .ph-price-card__action{margin-top:auto}
    .ph-price-cta,.ph-price-disabled{min-height:2.9rem;width:100%;padding:.7rem 1rem;display:flex;align-items:center;justify-content:center;gap:.55rem;border-radius:11px;text-align:center;font-size:.84rem;font-weight:650;line-height:1.25}
    .ph-price-cta{color:#215e50;border:1px solid #bbd7cd;background:rgba(255,255,255,.57);text-decoration:none}
    .ph-price-cta:hover{background:#f0f7f2;color:#104e40}
    .ph-price-cta:focus-visible,.ph-price-compare-link:focus-visible,.ph-price-dialog-close:focus-visible{outline:2px solid #276c57;outline-offset:3px}
    .ph-price-card--featured .ph-price-cta{color:#fff;background:linear-gradient(140deg,#246c59,#318574);border-color:#246c59;box-shadow:0 6px 14px rgba(28,96,78,.16)}
    .ph-price-card--featured .ph-price-cta:hover{background:#1e5947}
    .ph-price-disabled{color:#536d64;border:1px solid #d5e3dd;background:rgba(245,252,248,.63)}
    .ph-price-cta svg{flex:0 0 1rem;width:1rem;height:1rem}
    [dir="rtl"] .ph-price-cta svg{transform:scaleX(-1)}
    .ph-price-compare-link{display:flex;align-items:center;justify-content:center;width:100%;min-height:44px;margin-top:.3rem;border:0;background:transparent;color:#276c57;font-size:.83rem;font-weight:600;cursor:pointer;text-align:center;text-decoration:underline;text-decoration-thickness:1px;text-underline-offset:3px}
    .ph-price-compare-link:hover{color:#104e40;text-decoration-thickness:1.5px}
    .ph-price-cta{cursor:pointer}
    .ph-price-compare{
        position:fixed;inset:0;margin:auto;width:min(94vw,920px);max-width:calc(100% - 24px);height:fit-content;max-height:calc(100dvh - 36px);
        padding:0;box-sizing:border-box;overflow:auto;border:1px solid rgba(255,255,255,.9);border-radius:25px;
        background:linear-gradient(145deg,rgba(255,255,255,.97),rgba(246,249,249,.93));
        -webkit-backdrop-filter:blur(25px) saturate(105%);backdrop-filter:blur(25px) saturate(105%);
        color:#173d32;font:inherit;box-shadow:0 30px 88px rgba(17,61,51,.27),inset 0 1px 0 #fff;text-align:start;
    }
    .ph-price-compare:not([open]){display:none}
    .ph-price-compare::backdrop{background:rgba(18,48,42,.42);-webkit-backdrop-filter:blur(5px);backdrop-filter:blur(5px)}
    .ph-price-compare[data-fallback]{position:relative;inset:auto;margin:1.5rem auto;width:100%;max-height:none}
    .ph-price-compare__head{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1.4rem 1.75rem 1.15rem;border-bottom:1px solid rgba(113,157,142,.2)}
    .ph-price-compare h2{font:400 clamp(1.8rem,3.2vw,2.35rem)/1.12 'Instrument Serif',Georgia,serif;margin:0;letter-spacing:-.025em}
    .ph-price-dialog-close{display:inline-flex;align-items:center;justify-content:center;gap:.45rem;min-height:44px;padding:.5rem .75rem;border:1px solid #c8ded5;border-radius:9px;background:rgba(255,255,255,.68);color:#31574b;font-size:.8rem;font-weight:600;cursor:pointer;flex:none}
    .ph-price-dialog-close svg{width:1rem;height:1rem}
    .ph-price-dialog-close:hover{background:#f0f7f3}
    .ph-price-compare__scroll{width:100%;overflow-x:auto;margin:0;scrollbar-width:thin;scrollbar-color:rgba(74,131,120,.36) transparent}
    .ph-price-compare__scroll:focus-visible{outline:2px solid #276c57;outline-offset:-3px}
    .ph-price-compare table{width:100%;border-collapse:collapse;font-size:.84rem;line-height:1.45;min-width:560px;table-layout:fixed}
    .ph-price-compare th,.ph-price-compare td{padding:.75rem .9rem;border-bottom:1px solid rgba(114,153,140,.21);text-align:center;vertical-align:middle}
    .ph-price-compare th:first-child{text-align:start;padding-inline-start:1.75rem}
    .ph-price-compare thead th:first-child{width:40%}
    .ph-price-compare thead th:not(:first-child){width:20%}
    .ph-price-compare thead th{color:#173d32;font-size:.8rem;font-weight:650;background:rgba(240,245,245,.85)}
    .ph-price-compare thead th:nth-child(3){color:#125c50}
    .ph-price-compare tbody th{font-weight:550;width:40%;color:#314d44}
    .ph-price-compare td{color:#275f4e;width:20%;min-width:95px}
    .ph-price-compare tbody tr:last-child td,.ph-price-compare tbody tr:last-child th{border-bottom:0}
    .ph-price-compare__caption{color:#526b64;font-size:.78rem;line-height:1.55;margin:0;padding:1rem 1.75rem 1.25rem;border-top:1px solid rgba(113,157,142,.2)}
    .ph-pricing-guest{display:flex;align-items:center;justify-content:center;flex-wrap:wrap;gap:.6rem;text-align:center;margin:1.45rem auto 0;color:#526b64;font-size:.85rem}
    .ph-pricing-guest a{font-weight:650;color:#276c57;text-decoration:underline;text-underline-offset:3px}
    .ph-pricing-note{max-width:47rem;color:#526b64;line-height:1.6;margin:1.6rem auto 0;text-align:center;font-size:.78rem}
    .ph-pricing-note strong{display:block;color:#28695a;margin-bottom:.25rem;font-size:.8rem}
    @media(max-width:900px){.ph-price-card__purpose{min-height:4.5em}}
    @media(max-width:767px){
        .ph-pricing-grid{grid-template-columns:1fr;gap:.85rem}
        .ph-pricing-header{margin-bottom:1.45rem}.ph-price-card{padding:1.25rem}
        .ph-price-card__purpose{min-height:0;margin-bottom:.9rem}.ph-price-card__period{margin-bottom:.85rem}
        .ph-price-card__features{gap:.7rem;padding-top:.85rem;margin-bottom:1.1rem}
        .ph-price-compare{max-height:calc(100dvh - 24px);border-radius:14px}
        .ph-price-compare__head,.ph-price-compare__caption{padding:.9rem 1rem}
        .ph-price-compare th:first-child{padding-inline-start:1rem}
        .ph-price-compare th,.ph-price-compare td{padding:.75rem .65rem}
    }
    @media(prefers-reduced-motion:no-preference){
        .ph-price-card,.ph-price-cta,.ph-price-compare-link,.ph-price-dialog-close{transition:background-color .18s,color .18s,border-color .18s,box-shadow .18s,transform .18s}
        .ph-price-card:focus-within{border-color:#82b4b2;box-shadow:0 26px 42px -17px rgba(21,43,48,.23),0 5px 13px rgba(33,54,60,.06),inset 0 0 0 2px rgba(255,255,255,.76),inset 0 2px 4px #fff,inset 0 -5px 11px rgba(98,125,131,.075)}
        @media(hover:hover) and (pointer:fine){
            .ph-price-card:hover{transform:translateY(-3px);border-color:#82b4b2;box-shadow:0 26px 42px -17px rgba(21,43,48,.23),0 5px 13px rgba(33,54,60,.06),inset 0 0 0 2px rgba(255,255,255,.76),inset 0 2px 4px #fff,inset 0 -5px 11px rgba(98,125,131,.075)}
            .ph-price-cta:hover{transform:translateY(-1px);box-shadow:0 4px 12px rgba(20,65,62,.13)}
            .ph-price-cta:active,.ph-price-compare-link:active,.ph-price-dialog-close:active{transform:scale(.985)}
        }
        .ph-price-card--featured:focus-within{border-color:#27888b;box-shadow:0 26px 44px -17px rgba(21,68,67,.26),0 0 0 1px rgba(59,156,156,.2),inset 0 0 0 2px #fff,inset 0 0 0 3px rgba(59,156,156,.15)}
        @media(hover:hover) and (pointer:fine){
            .ph-price-card--featured:hover{border-color:#27888b;box-shadow:0 26px 44px -17px rgba(21,68,67,.26),0 0 0 1px rgba(59,156,156,.2),inset 0 0 0 2px #fff,inset 0 0 0 3px rgba(59,156,156,.15)}
        }
        .ph-price-compare[open]{animation:ph-price-dialog-enter 180ms ease-out}
        @keyframes ph-price-dialog-enter{from{opacity:.4;transform:translateY(5px)}to{opacity:1;transform:translateY(0)}}
    }
</style>
@endpush

<section id="section-pricing" class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20" aria-labelledby="pricing-title">
    <div class="ph-pricing-stage">
        <header class="ph-pricing-header ph-section-heading">
            <span class="ph-pricing-kicker ph-section-kicker" data-i18n="pricing_kicker">Plans and pricing</span>
            <h2 id="pricing-title" class="display-roman ph-pricing-title ph-section-title" data-i18n="pricing_title">Healthcare information for everyone</h2>
            <p class="ph-pricing-subtitle ph-section-deck" data-i18n="pricing_subtitle">Explore the essentials at no cost and choose the access level that fits your needs.</p>
        </header>

        @php
            $isProduction = app()->environment('production');
            $liveReady = $isProduction && app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->canStartCheckout();
            $productionPreview = $isProduction && !$liveReady;
            $meteringAvailable = !$productionPreview || \App\Services\Billing\SalesControlService::meteringEnabled();
            $guestTrialAvailable = !$productionPreview || \App\Services\Billing\SalesControlService::guestEnabled();
            $sandboxReady = !$isProduction && app(\App\Services\Billing\Gateways\MidtransSnapSandboxAdapter::class)->isSandboxConfigured();
            $canTestCheckout = $sandboxReady && auth()->check() && !auth()->user()->isSuperAdmin();
            $currentPricingPlan = auth()->check() ? app(\App\Services\Billing\EntitlementService::class)->resolveEffectivePlan(auth()->user())?->code : null;
            $packages = config($isProduction ? 'pharmasis_billing.live_packages' : 'pharmasis_billing.sandbox_packages', []);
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
                    <div class="ph-price-card__badge-row"><span class="ph-price-card__badge" data-i18n="pricing_zero">Free</span></div>
                </div>
                <p class="ph-price-card__purpose" data-i18n="pricing_for_free">Health questions, medicine information and visit preparation when you need them.</p>
                <p class="ph-price-card__price" dir="ltr">{{ $formatPrice(0) }}</p>
                <p class="ph-price-card__period" data-i18n="pricing_monthly_allowance">30-day access period</p>
                <ul class="ph-price-card__features">
                    @if($meteringAvailable || $productionPreview)
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span>@if(!$meteringAvailable){{ __('billing.planned_free_allowance',['count'=>$freeAllowance]) }}@else<strong>{{ $freeAllowance }}</strong> <span data-i18n="pricing_use_suffix">optional AI uses every 30 days</span>@endif</span></li>
                    @endif
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_essentials">Essential medicine and safety information</span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_account_features">Personal dashboard and usage tracking</span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_reports">MediCheck, MediFacts and MediCombo reports using credits</span></li>
                </ul>
                <div class="ph-price-card__action">
                    @if(auth()->check())
                        @if($currentPricingPlan==='free')<span class="ph-price-disabled" data-pricing-active data-i18n="pricing_current">Current plan</span>@else<span class="ph-price-disabled" data-i18n="pricing_included">Included in your plan</span>@endif
                    @else
                    <a href="{{ auth()->check() ? route('account.billing') : route('register') }}" class="ph-price-cta"><span data-i18n="{{ auth()->check() ? 'pricing_view_plan' : 'pricing_register' }}">{{ auth()->check() ? 'View your plan' : 'Create a free account' }}</span><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg></a>
                    @endif
                    <button type="button" data-pricing-compare-open aria-haspopup="dialog" aria-controls="ph-price-compare-dialog" class="ph-price-compare-link" data-i18n="pricing_compare_open">Compare plans</button>
                </div>
            </article>
            <article class="ph-price-card ph-price-card--featured" data-pricing-plan="plus">
                <div class="ph-price-card__heading">
                    <h3 class="ph-price-card__name">Pharmasis Plus</h3>
                    <div class="ph-price-card__badge-row">
                    @if($liveReady)<span class="ph-price-card__badge">{{ __('billing.live_price_badge') }}</span>@elseif($productionPreview)<span class="ph-price-card__badge">{{ __('billing.package_rate') }}</span>@else<span class="ph-price-card__badge" data-i18n="pricing_test_price">Sandbox test price</span>@endif
                        @if(!$productionPreview && $plusPrice < $maxPrice)
                            <span class="ph-price-entry" data-i18n="pricing_plus_entry">Recommended</span>
                        @endif
                    </div>
                </div>
                <p class="ph-price-card__purpose" data-i18n="pricing_for_plus">More room for everyday health questions and visit preparation.</p>
                <p class="ph-price-card__price" dir="ltr">{{ $formatPrice($plusPrice) }}</p>
                <p class="ph-price-card__period" data-i18n="pricing_monthly_allowance">30-day access period</p>
                <ul class="ph-price-card__features">
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><strong>{{ $plusCredits }}</strong> <span data-i18n="pricing_credit_suffix">optional AI credits every 30 days</span></span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_essentials">Essential medicine and safety information</span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_account_features">Personal dashboard and usage tracking</span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_reports">MediCheck, MediFacts and MediCombo reports using credits</span></li>
                    @if(!$productionPreview)
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_shared_credits">One shared credit balance across supported AI tools</span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_carryover">Unused Free credits carry over once when upgrading</span></li>
                    @endif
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
                    <button type="button" data-pricing-compare-open aria-haspopup="dialog" aria-controls="ph-price-compare-dialog" class="ph-price-compare-link" data-i18n="pricing_compare_open">Compare plans</button>
                </div>
            </article>
            <article class="ph-price-card ph-price-card--preview" data-pricing-plan="plus_max">
                <div class="ph-price-card__heading">
                    <h3 class="ph-price-card__name">Pharmasis Plus Max</h3>
                    <div class="ph-price-card__badge-row">
                    @if($liveReady)<span class="ph-price-card__badge">{{ __('billing.live_price_badge') }}</span>@elseif($productionPreview)<span class="ph-price-card__badge">{{ __('billing.package_rate') }}</span>@else<span class="ph-price-card__badge" data-i18n="pricing_test_price">Sandbox test price</span>@endif
                    @if(!$productionPreview)<span class="ph-price-entry" data-i18n="pricing_max_entry">Maximum usage</span>@endif
                    </div>
                </div>
                <p class="ph-price-card__purpose" data-i18n="pricing_for_max">More room for frequent medicine questions and consultation preparation.</p>
                <p class="ph-price-card__price" dir="ltr">{{ $formatPrice($maxPrice) }}</p>
                <p class="ph-price-card__period" data-i18n="pricing_monthly_allowance">30-day access period</p>
                <ul class="ph-price-card__features">
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><strong>{{ $maxCredits }}</strong> <span data-i18n="pricing_credit_suffix">optional AI credits every 30 days</span></span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_essentials">Essential medicine and safety information</span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_account_features">Personal dashboard and usage tracking</span></li>
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_reports">MediCheck, MediFacts and MediCombo reports using credits</span></li>
                    @if(!$productionPreview)
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_shared_credits">One shared credit balance across supported AI tools</span></li>
                    @if($plusCredits > 0 && $maxCredits > 0 && ($maxPrice / $maxCredits) < ($plusPrice / $plusCredits))
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span><span data-i18n="pricing_compare_cost">Price per included credit</span>: <strong dir="ltr">{{ $formatPrice((int) round($maxPrice / $maxCredits)) }}</strong></span></li>
                    @endif
                    <li><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="m4 10 4 4 8-8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg><span data-i18n="pricing_carryover">Unused Free credits carry over once when upgrading</span></li>
                    @endif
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
                    <button type="button" data-pricing-compare-open aria-haspopup="dialog" aria-controls="ph-price-compare-dialog" class="ph-price-compare-link" data-i18n="pricing_compare_open">Compare plans</button>
                </div>
            </article>
        </div>
        <dialog id="ph-price-compare-dialog" class="ph-price-compare" aria-labelledby="pricing-compare-title" aria-describedby="pricing-compare-caption">
            <div class="ph-price-compare__head">
                <h2 id="pricing-compare-title" data-i18n="pricing_compare_title">Compare access at a glance</h2>
                <button type="button" data-pricing-compare-close autofocus class="ph-price-dialog-close"><span data-i18n="pricing_compare_close">Close</span><svg viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></button>
            </div>
            <div class="ph-price-compare__scroll" role="region" tabindex="0" aria-labelledby="pricing-compare-title">
                <table aria-describedby="pricing-compare-caption">
                    <thead><tr><th scope="col" data-i18n="pricing_compare_feature">Feature</th><th scope="col" data-i18n="pricing_zero">Free</th><th scope="col">Plus</th><th scope="col">Plus Max</th></tr></thead>
                    <tbody>
                        <tr><th scope="row" data-i18n="pricing_compare_credits">AI allowance per 30 days</th><td>@if($meteringAvailable)<strong>{{ $freeAllowance }}</strong>@else{{ __('billing.planned_free_allowance',['count'=>$freeAllowance]) }}@endif</td>
                            <td><strong>{{ $plusCredits }}</strong></td><td><strong>{{ $maxCredits }}</strong></td>
                        </tr>
                        <tr><th scope="row" data-i18n="pricing_essentials">Essential medicine and safety information</th>@foreach(range(1,3) as $i)<td data-i18n="pricing_compare_included">Included</td>@endforeach</tr>
                        <tr><th scope="row" data-i18n="pricing_account_features">Personal dashboard and usage tracking</th>@foreach(range(1,3) as $i)<td data-i18n="pricing_compare_included">Included</td>@endforeach</tr>
                        @if(!$productionPreview)
                        <tr><th scope="row" data-i18n="pricing_reports">MediCheck, MediFacts and MediCombo reports using credits</th>@foreach(range(1,3) as $i)<td data-i18n="pricing_compare_included">Included</td>@endforeach</tr>
                        <tr><th scope="row" data-i18n="pricing_compare_carryover">Unused Free balance at upgrade</th><td data-i18n="pricing_compare_na">Not applicable</td><td colspan="2" data-i18n="pricing_carryover">Unused Free credits carry over once when upgrading</td></tr>
                        @if($plusCredits > 0 && $maxCredits > 0)
                        <tr><th scope="row" data-i18n="pricing_compare_cost">Price per included credit</th><td>{{ $formatPrice(0) }}</td><td>{{ $formatPrice((int) round($plusPrice / $plusCredits)) }}</td><td>{{ $formatPrice((int) round($maxPrice / $maxCredits)) }}</td></tr>
                        @endif
                        @endif
                    </tbody>
                </table>
            </div>
            <p id="pricing-compare-caption" class="ph-price-compare__caption" data-i18n="pricing_compare_caption">AI access is subject to available credits and role permissions. Essential guidance stays free on every plan.</p>
        </dialog>
        @if($guestTrialAvailable)
        <div class="ph-pricing-guest">
            <span><strong>{{ $guestAllowance }}</strong> <span data-i18n="pricing_guest_suffix">optional AI trial uses without an account. Create a free account to continue.</span></span>
            <a href="#" data-pricing-scroll-top data-i18n="pricing_try">Explore Pharmasis</a>
        </div>
        @else
            <div class="ph-pricing-guest"><a href="#" data-pricing-scroll-top data-i18n="pricing_try">Explore Pharmasis</a></div>
        @endif
        <p class="ph-pricing-note">
            <strong data-i18n="pricing_safety">Essential healthcare and emergency guidance remain free.</strong>
            @if($liveReady)<span>{{ __('billing.live_no_auto') }}</span>@elseif($productionPreview)<span>{{ __('billing.planned_payment_notice') }}</span>@else<span data-i18n="pricing_preview_notice">Paid plan pricing is for Sandbox testing only. No real payment or plan activation.</span>@endif
        </p>
    </div>
</section>

@push('scripts')
<script src="{{ asset('js/pharmasis-pricing-compare.js') }}?v={{ filemtime(public_path('js/pharmasis-pricing-compare.js')) }}" defer></script>
@endpush
