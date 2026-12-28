@extends('layouts.personal')
@section('title', __('billing.title'))
@push('head')
<style>
.pb-page{--pb-ink:#173c31;--pb-muted:#547267;--pb-accent:#276c57;--pb-line:#dce8df;color:var(--pb-ink);display:grid;gap:14px;min-width:0;max-width:1480px;margin:0 auto}
.pb-head{display:flex;justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap}
.pb-head h1{font-size:clamp(1.65rem,3vw,2.35rem);font-weight:650;letter-spacing:-.035em;line-height:1.15;margin:0}
.pb-head p{font-size:.88rem;color:var(--pb-muted);margin:6px 0 0;line-height:1.5;max-width:68ch}
.pb-live{display:flex;align-items:center;gap:8px;font-size:.76rem;color:var(--pb-muted);flex-wrap:wrap}
.pb-dot{width:8px;height:8px;border-radius:50%;background:#31876b;display:inline-block;flex:none}
.pb-dot[data-stale=true]{background:#c08b36}
.pb-notice{display:flex;align-items:flex-start;gap:10px;border:1px solid #d5e5d8;background:#eaf4ec;border-radius:14px;padding:12px 15px;font-size:.82rem;line-height:1.5;color:#2c5643}
.pb-notice svg{width:19px;height:19px;flex:none;margin-top:2px}
.pb-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:14px}
.pb-card{grid-column:span 6;border:1px solid var(--pb-line);border-radius:18px;background:#fff;padding:18px;min-width:0;display:flex;flex-direction:column;gap:12px;box-shadow:0 3px 12px rgba(23,62,52,.035)}
.pb-card.full{grid-column:1/-1}
.pb-card.pb-feature-card{grid-column:span 8}
.pb-card.pb-plans-card{grid-column:span 4}
.pb-plans-card .pb-plans{grid-template-columns:1fr}
.pb-feature-card .pb-feature-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
.billing-daily{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:8px;padding:8px;min-width:0}
.billing-day{display:grid;grid-template-rows:auto 65px auto;text-align:center;gap:5px;min-width:0;font-size:.72rem;color:#517567}
.billing-day strong{font-size:.78rem;color:#235d47}
.billing-day small{font-size:.68rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.billing-day-track{background:#edf4ed;border-radius:5px;display:flex;align-items:end;min-width:0;overflow:hidden}
.billing-day-track span{display:block;width:100%;height:var(--height);background:#478f73;border-radius:5px;transition:height .35s ease}
@media(max-width:860px){.pb-card.pb-feature-card,.pb-card.pb-plans-card{grid-column:1/-1}}
@media(max-width:480px){.pb-feature-card .pb-feature-grid{grid-template-columns:1fr}.billing-daily{gap:4px;padding:4px}}
@media(prefers-reduced-motion:reduce){.billing-day-track span{transition:none}}
.pb-card h2{font-size:1rem;font-weight:650;margin:0;line-height:1.35}
.pb-badge{display:inline-flex;align-items:center;padding:4px 9px;border-radius:999px;font-size:.72rem;font-weight:600;background:#e7f3ea;color:#245f47;line-height:1.3;max-width:100%}
.pb-badge.preview{background:#fdf3df;color:#876121}
.pb-badge.neutral{background:#edf2ee;color:#4a6158}
.pb-kpis{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.pb-stat{background:#f3f8f4;border-radius:12px;padding:12px 13px;min-width:0}
.pb-stat strong{display:block;font-size:1.75rem;font-weight:650;letter-spacing:-.04em;line-height:1.15;font-variant-numeric:tabular-nums;color:#1b523e}
.pb-stat span{display:block;font-size:.76rem;color:var(--pb-muted);margin-top:4px;line-height:1.4}
.pb-dl{display:grid;gap:0;margin:0}
.pb-dl div{display:flex;justify-content:space-between;align-items:center;gap:10px;padding:9px 0;border-bottom:1px solid #e7eee8;font-size:.82rem}
.pb-dl div:last-child{border-bottom:0}
.pb-dl dt{color:var(--pb-muted)}
.pb-dl dd{margin:0;font-weight:600;text-align:end;overflow-wrap:anywhere}
.pb-plans{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px}
.pb-plan{border:1px solid var(--pb-line);border-radius:14px;padding:14px;background:#fbfdfb;display:flex;flex-direction:column;gap:8px;min-width:0}
.pb-plan.is-current{border-color:#2c7b5d;background:#f0f8f2}
.pb-plan-head{display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap}
.pb-plan strong{font-size:.96rem}
.pb-plan p{margin:0;font-size:.8rem;color:var(--pb-muted);line-height:1.45}
.pb-table-wrap{overflow-x:auto;border:1px solid #e3ede6;border-radius:12px}
.pb-table{width:100%;border-collapse:collapse;font-size:.8rem;text-align:start;min-width:520px}
.pb-table th{background:#f3f8f4;color:#4f6b60;font-weight:600;font-size:.73rem;padding:9px 11px;text-align:start;white-space:nowrap}
.pb-table td{padding:9px 11px;border-top:1px solid #ebf1ec;vertical-align:middle}
.pb-empty{margin:0;background:#f4f8f5;border-radius:11px;padding:13px 14px;font-size:.82rem;color:var(--pb-muted);line-height:1.45}
.pb-safety{border:1px solid #dde8df;background:#f6f9f6;border-radius:12px;padding:11px 14px;font-size:.8rem;color:#4a6357;line-height:1.5}
.pb-credit-main{display:grid;grid-template-columns:minmax(145px,1fr) minmax(0,1fr);gap:20px;align-items:center;flex:1}
.pb-ring{position:relative;margin:auto;display:grid;place-items:center;width:min(100%,180px);aspect-ratio:1;border-radius:50%;background:conic-gradient(#238365 0 var(--remaining),#dfece3 var(--remaining) 100%);transition:background .2s}
.pb-ring::before{content:"";position:absolute;inset:13px;border-radius:50%;background:#fff}
.pb-ring-inner{z-index:1;display:grid;text-align:center;gap:2px;max-width:78%;line-height:1.1;overflow-wrap:anywhere}
.pb-ring-inner strong{font-size:clamp(2rem,4vw,2.85rem);letter-spacing:-.06em;font-weight:650;color:#18533e;font-variant-numeric:tabular-nums}
.pb-ring-inner span{font-size:.75rem;color:var(--pb-muted)}
.pb-credit-meta{display:grid;gap:10px}
.pb-credit-meta .pb-stat{padding:10px 12px}
.pb-credit-meta .pb-stat strong{font-size:1.45rem}
.pb-plus .pb-card--current{background:linear-gradient(140deg,#d8f2e4,#f5fcf7);border-color:#9fcdb4}.pb-plus .pb-current-name{color:#19583b}.pb-carryover{padding:9px 11px;background:#eaf5ed;border:1px solid #cce8d3;border-radius:10px;color:#285e42;font-size:.8rem}.pb-card--current{background:linear-gradient(140deg,#f0f8f2,#fff 74%)}
.pb-current-name{font-size:clamp(1.45rem,2.6vw,2rem);letter-spacing:-.04em;font-weight:650;color:#205c47}
.pb-feature-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px}
.pb-feature{display:flex;align-items:center;gap:10px;padding:11px;border:1px solid #e3ece5;border-radius:12px;min-width:0}
.pb-feature svg{width:17px;height:17px;flex:none;color:#2d7d60}
.pb-feature strong{display:block;font-size:.82rem;line-height:1.3}
.pb-feature small{display:block;font-size:.72rem;color:var(--pb-muted);margin-top:3px}
.pb-details summary{cursor:pointer;font-size:.9rem;font-weight:650;list-style:revert}
.pb-details[open] summary{margin-bottom:14px}
@media(max-width:860px){.pb-feature-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:480px){.pb-credit-main{grid-template-columns:1fr;gap:10px}.pb-credit-meta{grid-template-columns:1fr 1fr}.pb-feature-grid{grid-template-columns:1fr}.pb-ring{width:155px}.pb-plans{grid-template-columns:1fr}}
.pb-bar{height:8px;background:#e7efe9;border-radius:999px;overflow:hidden}
.pb-bar span{display:block;height:100%;background:#2d7d60;border-radius:999px;transition:width .25s ease}
@media(max-width:860px){.pb-card{grid-column:1/-1}}
@media(max-width:600px){
    .pb-card{padding:14px}
    .pb-kpis{grid-template-columns:1fr 1fr;gap:8px}
    .pb-stat{padding:10px}
    .pb-stat strong{font-size:1.45rem}
    .pb-table-wrap{border:0;border-radius:0;overflow:visible}
    .pb-table{min-width:0;display:block}
    .pb-table thead{position:absolute;clip:rect(0,0,0,0);width:1px;height:1px;overflow:hidden}
    .pb-table tbody,.pb-table tr{display:block}
    .pb-table tr{border:1px solid #dce8df;border-radius:11px;padding:8px 10px;margin-bottom:8px;background:#fff}
    .pb-table td{display:flex;justify-content:space-between;align-items:center;gap:8px;border:0;border-bottom:1px solid #eef3ef;padding:6px 0;text-align:end;min-width:0;overflow-wrap:anywhere}
    .pb-table td:last-child{border-bottom:0}
    .pb-table td::before{content:attr(data-label);font-size:.72rem;color:#547267;text-align:start;flex:0 0 42%}
}
@media(prefers-reduced-motion:reduce){.pb-bar span{transition:none}}
</style>
@endpush

@section('content')
@php
    $plan = $summary['plan'];
    $credits = $summary['credits'];
    $allowance = max(0, (int) ($credits['period_capacity'] ?? $credits['allowance'] ?? 0));
    $isPlus = !app()->environment('production') && str_starts_with($plan['code'],'sandbox_');
    $liveReady=app(\App\Services\Billing\Gateways\MidtransSnapLiveAdapter::class)->isLiveConfigured();
    $showCreditMeter = !app()->environment('production') || $summary['mode']==='enforced';
    $available = max(0, (int) ($credits['available'] ?? 0));
    $percent = $allowance > 0 ? min(100, (int) round(($available / $allowance) * 100)) : 0;
    $fmtDate = fn (?string $iso) => $iso
        ? \Illuminate\Support\Carbon::parse($iso)->locale(app()->getLocale())->translatedFormat('d M Y, H:i T')
        : __('billing.period_none');
    $featureLabel = fn (string $key) => __("billing.feature_{$key}") !== "billing.feature_{$key}"
        ? __("billing.feature_{$key}")
        : $key;
@endphp
<div class="pb-page {{ $isPlus ? 'pb-plus' : '' }}" data-account-billing data-poll-url="{{ route('account.billing.data') }}">
    <header class="pb-head">
        <div>
            <h1>{{ __('billing.title') }}</h1>
            <p>{{ __('billing.subtitle') }}</p>
        </div>
        <div class="pb-live">
            <span class="pb-dot" id="pb-dot" data-stale="false" aria-hidden="true"></span>
            <span id="pb-poll-state" aria-live="polite">{{ __('billing.poll_live') }}</span>
            <span>· {{ __('billing.updated_at') }}: <time id="pb-updated" datetime="{{ $summary['updated_at'] }}">{{ $fmtDate($summary['updated_at']) }}</time></span>
        </div>
    </header>
    @if($liveReady)<p><a href="{{ route('account.billing.live') }}">{{ __('billing.live_orders') }}</a> · {{ __('billing.live_no_auto') }}</p>@endif

    @if($summary['mode']!=='enforced' && !$summary['purchases_enabled'])<aside class="pb-notice" role="note">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/></svg>
        <div>@if(app()->environment('production'))<strong>{{ __('billing.service_pending_title') }}.</strong> {{ __('billing.service_pending_body') }}@elseif($isPlus)<strong>{{ __($plan['name_key']) }}.</strong> {{ __('billing.sandbox_demo_note') }}@else<strong>{{ __('billing.pilot_notice_title') }}.</strong> {{ __('billing.pilot_notice_body') }}@endif</div>
    </aside>@endif

    <div class="pb-grid">
        @if($showCreditMeter)
        <section class="pb-card" aria-labelledby="pb-credits-heading">
            <h2 id="pb-credits-heading">{{ __('billing.credits_remaining') }}</h2>
            <div class="pb-credit-main">
                <div class="pb-ring" data-pb-ring style="--remaining:{{ $percent }}%" role="img" aria-label="{{ __('billing.credits_remaining') }}: {{ $available }} / {{ $allowance }}">
                    <div class="pb-ring-inner"><strong data-pb-available>{{ number_format($available) }}</strong><span data-pb-allowance>/ {{ number_format($allowance) }} {{ __('billing.unit_label') }}</span></div>
                </div>
                <div class="pb-credit-meta">
                    <div class="pb-stat"><strong data-pb-reserved>{{ number_format((int) $credits['reserved']) }}</strong><span>{{ __('billing.credits_reserved') }}</span></div>
                    <div class="pb-stat"><strong data-pb-consumed>{{ number_format((int) $credits['lifetime_consumed']) }}</strong><span>{{ __('billing.credits_consumed') }}</span></div>
                    <div class="pb-stat"><strong data-pb-granted>{{ number_format((int) $credits['lifetime_granted']) }}</strong><span>{{ __('billing.credits_granted') }}</span></div>
                </div>
            </div>
            @if(!app()->environment('production') || $liveReady)<div class="pb-carryover" data-pb-carryover-wrap @if(!$credits['free_carryover']) hidden @endif><strong data-pb-base>{{ number_format($credits['allowance']) }}</strong> {{ __('billing.sandbox_package_credits') }} + <strong data-pb-carryover>{{ number_format($credits['free_carryover']) }}</strong> {{ __('billing.sandbox_free_carryover') }}</div>@endif
        </section>
        @endif
        <section class="pb-card pb-card--current"  aria-labelledby="pb-plan-heading">
            <h2 id="pb-plan-heading">{{ __('billing.plan_current') }}</h2>
            <div class="pb-current-name">{{ __($plan['name_key']) }}</div>
            @if($isPlus)<span class="pb-badge">SANDBOX · {{ __('billing.plan_status_active') }}</span>@endif
            <dl class="pb-dl">
                <div><dt>{{ __('billing.plan_status') }}</dt><dd><span class="pb-badge">{{ __('billing.plan_status_'.$plan['status']) }}</span></dd></div>
                @if($showCreditMeter)<div><dt>{{ __('billing.period_end') }}</dt><dd data-pb-period-end>{{ $fmtDate($credits['period_end']) }}</dd></div>@endif
                <div><dt>{{ __('billing.mode_label') }}</dt><dd data-pb-mode>{{ __('billing.mode_'.$summary['mode']) }}</dd></div>
            </dl>
        </section>
        @if(count($summary['preview_plans']) > 0)
        <section class="pb-card pb-feature-card" data-billing-feature-access>
            <h2>{{ __('billing.feature_access') }}</h2>
            <div class="pb-feature-grid">
                @foreach($summary['feature_access'] as $feature)
                    <div class="pb-feature">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">@if($feature['allowed'])<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>@else<rect x="6" y="10" width="12" height="10" rx="2"/><path d="M9 10V7a3 3 0 0 1 6 0v3"/>@endif</svg>
                        <div><strong>{{ __($feature['label_key']) }}</strong><small>{{ !$feature['allowed'] ? __('billing.feature_unavailable') : ($feature['chargeable'] && $showCreditMeter ? number_format($feature['credit_cost']).' '.__('billing.unit_label') : __('billing.feature_free')) }}</small></div>
                    </div>
                @endforeach
            </div>
        </section>
        <section class="pb-card pb-plans-card" aria-labelledby="pb-plans-heading">
            <h2 id="pb-plans-heading">{{ __($liveReady?'billing.live_plans':'billing.plans_comparison') }}</h2>
            <div class="pb-plans">
                @foreach($summary['preview_plans'] as $item)
                    <article class="pb-plan {{ $item['current'] ? 'is-current' : '' }}">
                        <div class="pb-plan-head">
                            <strong>{{ __($item['name_key']) }}</strong>
                            @if($item['current'])
                                <span class="pb-badge">{{ __('billing.plan_current') }}</span>
                            @elseif(!$item['is_purchasable'])
                                <span class="pb-badge preview">{{ __(app()->environment('production')?'billing.planned_rate':'billing.plan_preview_badge') }}</span>
                            @endif
                        </div>
                        @if($item['code']==='free' && !$showCreditMeter)
                            <p>{{ __('billing.planned_free_allowance',['count'=>$item['monthly_credit_allowance']]) }}</p><p>{{ __('billing.service_pending_body') }}</p>
                        @elseif($item['code']==='free')
                            <p style="font-size:1.55rem;font-weight:650;color:#235d47">{{ number_format($item['monthly_credit_allowance']) }} <span style="font-size:.85rem;font-weight:500">{{ __('billing.unit_label') }}</span></p>
                            <p>{{ __('billing.plan_allowance_units', ['count' => number_format($item['monthly_credit_allowance'])]) }}</p>
                        @elseif(app()->environment('production') && in_array($item['code'],['plus','plus_max'],true))
                            <p>Rp{{ number_format($item['price_minor'],0,',','.') }} · {{ __('billing.plan_allowance_units',['count'=>$item['monthly_credit_allowance']]) }}</p>
                            @if(app(\App\Services\Billing\LivePaymentService::class)->canSelect($user,$item['code']))
                            <a href="{{ route('account.billing.live',['plan'=>$item['code']]) }}" style="display:inline-flex;min-height:36px;align-items:center;border-radius:10px;background:#256c52;color:white;font-size:.75rem;font-weight:650;padding:7px 10px;text-decoration:none">{{ __('billing.live_buy') }}</a>
                            @else<p>{{ __('billing.payment_unavailable') }}</p>
                            @endif
                        @elseif(app()->environment('production'))
                            <p>{{ __('billing.plan_preview_badge') }}</p>
                        @else
                            @foreach(config('pharmasis_billing.sandbox_packages',[]) as $key=>$pkg)
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;padding:9px 0;border-bottom:1px solid #dce8df">
                                    <div><strong>{{ $key==='plus_max'?'Plus Max':'Plus' }}</strong> @if($plan['code']==='sandbox_'.$key)<span class="pb-badge">{{ __('billing.plan_current') }}</span>@endif<p>Rp{{ number_format($pkg['amount_minor'],0,',','.') }} · {{ __('billing.plan_allowance_units',['count'=>$pkg['credits']]) }}</p></div>
                                    @if(app(\App\Services\Billing\Gateways\MidtransSnapSandboxAdapter::class)->isSandboxConfigured() && \App\Services\Billing\EntitlementService::canSelectSandboxPackage($plan['code'],$key))
                                    <a href="{{ route('account.billing.sandbox',['plan'=>$key]) }}" style="display:inline-flex;min-height:36px;align-items:center;border-radius:10px;background:#256c52;color:white;font-size:.75rem;font-weight:650;padding:7px 10px;text-decoration:none">{{ in_array($plan['code'],['sandbox_plus','plus'],true) ? __('billing.home_upgrade') : __('billing.sandbox_continue') }}</a>
                                    @endif
                                </div>
                            @endforeach
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
        @endif

        <section class="pb-card full" aria-labelledby="pb-usage-heading">
            <h2 id="pb-usage-heading">{{ __('billing.admin_usage_7d') }}</h2>
            @include('partials.billing-daily-chart',['days'=>$summary['usage_daily']])
            <details class="pb-details"><summary>{{ __('billing.usage_history') }}</summary>
            @if(empty($summary['usage']))
                <p class="pb-empty">{{ __('billing.empty_usage') }}</p>
            @else
                <div class="pb-table-wrap">
                    <table class="pb-table">
                        <thead><tr>
                            <th>{{ __('billing.col_time') }}</th>
                            <th>{{ __('billing.col_feature') }}</th>
                            <th>{{ __('billing.col_units') }}</th>
                            <th>{{ __('billing.col_tokens') }}</th>
                            <th>{{ __('billing.col_outcome') }}</th>
                        </tr></thead>
                        <tbody>
                        @foreach($summary['usage'] as $row)
                            <tr>
                                <td data-label="{{ __('billing.col_time') }}">{{ $fmtDate($row['at']) }}</td>
                                <td data-label="{{ __('billing.col_feature') }}">{{ $featureLabel($row['feature_key']) }}</td>
                                <td data-label="{{ __('billing.col_units') }}">{{ number_format((int) $row['units']) }}</td>
                                <td data-label="{{ __('billing.col_tokens') }}">{{ $row['total_tokens'] !== null ? number_format((int) $row['total_tokens']) : '—' }}</td>
                                <td data-label="{{ __('billing.col_outcome') }}"><span class="pb-badge neutral">{{ __('billing.outcome_'.$row['outcome']) }}</span></td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </details></section>

        @if($showCreditMeter)
        <section class="pb-card full" aria-labelledby="pb-ledger-heading"><details class="pb-details">
            <summary id="pb-ledger-heading">{{ __('billing.ledger_history') }}</summary>
            @if(empty($summary['ledger']))
                <p class="pb-empty">{{ __('billing.empty_ledger') }}</p>
            @else
                <div class="pb-table-wrap">
                    <table class="pb-table">
                        <thead><tr>
                            <th>{{ __('billing.col_time') }}</th>
                            <th>{{ __('billing.col_type') }}</th>
                            <th>{{ __('billing.col_feature') }}</th>
                            <th>{{ __('billing.col_units') }}</th>
                            <th>{{ __('billing.col_balance') }}</th>
                        </tr></thead>
                        <tbody>
                        @foreach($summary['ledger'] as $row)
                            <tr>
                                <td data-label="{{ __('billing.col_time') }}">{{ $fmtDate($row['at']) }}</td>
                                <td data-label="{{ __('billing.col_type') }}">{{ __('billing.entry_'.$row['entry_type']) }}</td>
                                <td data-label="{{ __('billing.col_feature') }}">{{ $featureLabel($row['feature_key']) }}</td>
                                <td data-label="{{ __('billing.col_units') }}">{{ number_format((int) $row['units']) }}</td>
                                <td data-label="{{ __('billing.col_balance') }}">{{ number_format((int) $row['balance_after']) }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </details></section>
        @endif
    </div>

    <aside class="pb-safety">{{ __('billing.safety_note') }}</aside>
</div>
@endsection

@push('scripts')
<script>
(()=>{
    const root=document.querySelector('[data-account-billing]');
    if(!root||!window.fetch)return;
    const url=root.dataset.pollUrl,dot=document.getElementById('pb-dot'),state=document.getElementById('pb-poll-state'),updated=document.getElementById('pb-updated');
    const liveLabel=@js(__('billing.poll_live')),staleLabel=@js(__('billing.poll_stale'));
    function updateDaily(days){
        if(!Array.isArray(days)||days.length!==7)return;
        const chart=root.querySelector('[data-billing-daily]');if(!chart)return;
        const max=Math.max(1,...days.map(d=>Number(d.count||0)));
        chart.querySelectorAll('.billing-day').forEach((el,i)=>{const d=days[i];el.dataset.billingDay=d.date;el.querySelector('strong').textContent=Number(d.count||0).toLocaleString();el.querySelector('small').textContent=d.label;el.querySelector('.billing-day-track span').style.setProperty('--height',(Number(d.count||0)/max*100)+'%');});
    }
    async function refresh(){
        if(document.hidden)return;
        try{
            const res=await fetch(url,{credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
            if(!res.ok)throw new Error('http');
            const data=await res.json();
            const fmt=n=>Number(n||0).toLocaleString();
            const avail=root.querySelector('[data-pb-available]');if(avail)avail.textContent=fmt(data.credits?.available);
            const rsv=root.querySelector('[data-pb-reserved]');if(rsv)rsv.textContent=fmt(data.credits?.reserved);
            const cons=root.querySelector('[data-pb-consumed]');if(cons)cons.textContent=fmt(data.credits?.lifetime_consumed);
            const gr=root.querySelector('[data-pb-granted]');if(gr)gr.textContent=fmt(data.credits?.lifetime_granted);
            const ring=root.querySelector('[data-pb-ring]'),allowance=Number(data.credits?.period_capacity??data.credits?.allowance??0),available=Number(data.credits?.available||0);
            if(ring){ring.style.setProperty('--remaining',(allowance>0?Math.max(0,Math.min(100,Math.round(available/allowance*100))):0)+'%');ring.setAttribute('aria-label',@js(__('billing.credits_remaining'))+': '+fmt(available)+' / '+fmt(allowance));}
            const carry=root.querySelector('[data-pb-carryover]'),base=root.querySelector('[data-pb-base]'),wrap=root.querySelector('[data-pb-carryover-wrap]');
            if(carry)carry.textContent=fmt(data.credits?.free_carryover);if(base)base.textContent=fmt(data.credits?.allowance);
            if(wrap)wrap.hidden=!Number(data.credits?.free_carryover);
            updateDaily(data.usage_daily);
            const cap=root.querySelector('[data-pb-allowance]');if(cap)cap.textContent='/ '+fmt(allowance)+' '+@js(__('billing.unit_label'));
            if(updated&&data.updated_at){updated.dateTime=data.updated_at;updated.textContent=new Date(data.updated_at).toLocaleString();}
            if(dot)dot.dataset.stale='false';if(state)state.textContent=liveLabel;
        }catch(_){
            if(dot)dot.dataset.stale='true';if(state)state.textContent=staleLabel;
        }
    }
    setInterval(refresh,30000);
})();
</script>
@endpush
