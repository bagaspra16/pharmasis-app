@extends('layouts.admin')
@section('title', __('billing.admin_title'))
@push('head')
<style>
.billing-analytics{gap:9px!important;align-items:start!important}
.billing-analytics .admin-analytics-panel{display:flex;flex-direction:column;gap:5px;min-width:0;padding:11px 13px;align-self:stretch;border-radius:13px;box-shadow:none}
.billing-analytics .billing-detail-panel{padding:10px 13px;align-self:start}
.billing-analytics .billing-panel-wide{grid-column:span 5}
.billing-analytics .billing-guide-panel{grid-column:span 4}
.billing-analytics .billing-guest-panel{grid-column:span 3}
.billing-analytics .billing-detail-panel{grid-column:span 4}
.billing-guide-indicators{display:grid;grid-template-columns:1fr 1fr;gap:6px 12px}
.billing-guide-indicators>div{display:grid;gap:2px;border-bottom:1px solid #e4ede8;padding:3px 0;font-size:.68rem;color:#536e67}
.billing-guide-indicators strong{font-size:1.08rem;line-height:1.2;color:#205b46;letter-spacing:-.02em}
.billing-guest-summary{display:grid;gap:6px;font-size:.74rem}
.billing-guest-summary>div{display:flex;justify-content:space-between;gap:6px}
.billing-detail-panel:has(details[open]){grid-column:1/-1}
.billing-reporting-note{font-size:.69rem;color:#607b70;line-height:1.4}
.billing-analytics .billing-chart-compact{grid-template-columns:1fr 1fr;gap:6px 12px}
.billing-analytics .billing-chart-compact .billing-chart-row{font-size:.68rem}
.billing-analytics .billing-chart-compact .billing-track{height:4px}
@media(min-width:768px) and (max-width:1099px){.billing-analytics>.billing-panel-wide,.billing-analytics>.billing-guide-panel,.billing-analytics>.billing-guest-panel{grid-column:span 4}}
@media(max-width:767px){.billing-analytics .billing-chart-compact{grid-template-columns:1fr}.billing-guide-indicators{gap:10px}}

.billing-chart{display:grid;gap:5px;margin-block:3px;flex:1;align-content:center}
.billing-chart-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:5px 10px;align-items:center;font-size:.78rem}
.billing-track{grid-column:1/-1;height:8px;background:#e8f0ea;border-radius:99px;overflow:hidden}
.billing-track span{display:block;height:100%;border-radius:99px;background:#438f73;transition:width .3s}
.billing-analytics [hidden]{display:none!important}.billing-chart-row:nth-child(even) .billing-track span{background:#86b7a0}
.billing-big{font-size:1.65rem;font-weight:650;line-height:1.15;color:#205b46;letter-spacing:-.045em;text-align:center}
.billing-mini{display:grid;grid-template-columns:1fr 1fr;gap:8px;align-items:stretch;margin-top:6px}
.billing-mini>div{background:#f5f8f6;border-radius:8px;padding:6px;text-align:center;display:grid;gap:4px;font-size:.73rem;color:#587668}
.billing-mini strong{font-size:1.55rem;font-weight:650;color:#205b46}
.billing-daily{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;align-items:end;min-width:0;padding:4px 0}
.billing-day{display:grid;grid-template-rows:auto 46px auto;gap:4px;text-align:center;color:#587668;min-width:0}
.billing-day strong{font-size:.78rem;font-weight:650;color:#205b46}
.billing-day small{font-size:.66rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.billing-day-track{background:#edf4ed;border-radius:5px;display:flex;align-items:end;overflow:hidden}
.billing-day-track span{display:block;width:100%;height:var(--height);background:#438f73;border-radius:5px;transition:height .35s ease}
.billing-feature-split{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px;align-items:center;flex:1}
@media(max-width:600px){.billing-feature-split{grid-template-columns:1fr}.billing-daily{gap:4px}}
@media(prefers-reduced-motion:reduce){.billing-day-track span{transition:none}}
.billing-empty{display:grid;place-content:center;text-align:center;flex:1;min-height:35px;gap:5px;color:#647b70;font-size:.77rem}
.billing-section-details>summary{cursor:pointer;font-size:.93rem;font-weight:650;color:#183e35}
.billing-section-details[open]>summary{margin-bottom:12px}
@media(max-width:767px){.billing-analytics>section{grid-column:1/-1!important}.billing-mini{grid-template-columns:1fr 1fr}}
@media(prefers-reduced-motion:reduce){.billing-track span{transition:none}}
</style>
@endpush
@section('content')
@php
    $credits = $snapshot['credits'];
    $usage = $snapshot['usage_7d'];
    $subs = $snapshot['subscriptions'];
    $guests = $snapshot['guest_usage'];
    $guide = collect($usage['by_feature'])->firstWhere('feature_key', 'ai_humanize_drug') ?? [];
    $primaryPlanCodes = app()->environment('production') ? ['free','plus','plus_max'] : ['free','premium'];
    $planCodes = collect($primaryPlanCodes)->merge(collect($snapshot['plan_matrix'])->pluck('code'))->merge(array_keys($subs['by_plan']))->unique()->values();
    $planName = fn($code) => __('billing.plan_'.$code) !== 'billing.plan_'.$code ? __('billing.plan_'.$code) : (__('billing.'.$code) !== 'billing.'.$code ? __('billing.'.$code) : str_replace('_', ' ', $code));
    $fmtDate = fn (?string $iso) => $iso
        ? \Illuminate\Support\Carbon::parse($iso)->setTimezone('Asia/Jakarta')->locale(app()->getLocale())->translatedFormat('d M Y, H:i T')
        : '—';
    $featureLabel = fn (string $key) => __("billing.feature_{$key}") !== "billing.feature_{$key}"
        ? __("billing.feature_{$key}")
        : $key;
@endphp
<div class="admin-overview-heading" style="color:#fff;margin-bottom:10px;border:0;background:transparent;box-shadow:none;padding:0">
    <h1 class="admin-title">{{ __('billing.admin_title') }}</h1>
    <p class="admin-subtitle">{{ __('billing.admin_subtitle') }}</p>
</div>
<div class="admin-live-strip" style="border:0;background:transparent;box-shadow:none;padding:0">
    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 bg-emerald-200 rounded-full" id="ab-dot"></span><span id="ab-state" aria-live="polite">{{ __('billing.poll_live') }}</span></span>
    <span>{{ __('billing.updated_at') }}: <time id="ab-updated" datetime="{{ $snapshot['updated_at'] }}">{{ $fmtDate($snapshot['updated_at']) }}</time></span>
    <span>{{ __('admin_analytics.period') }}: <strong data-billing-period>{{ $usage['period_label'] }}</strong></span>
    <span class="admin-feature-note">{{ __('billing.mode_label') }}: <strong>{{ __('billing.mode_'.$snapshot['mode']) }}</strong></span>
</div>
<dl class="admin-kpis" style="border-radius:14px;padding:0">
    <div class="admin-kpi"><dt>{{ __('billing.admin_kpi_accounts') }}</dt><dd data-ab-num="accounts">{{ number_format($credits['accounts']) }}</dd></div>
    <div class="admin-kpi"><dt>{{ __('billing.admin_kpi_available') }}</dt><dd data-ab-num="available">{{ number_format($credits['available']) }}</dd></div>
    <div class="admin-kpi"><dt>{{ __('billing.admin_kpi_reserved') }}</dt><dd data-ab-num="reserved">{{ number_format($credits['reserved']) }}</dd></div>
    <div class="admin-kpi"><dt>{{ __('billing.admin_kpi_consumed') }}</dt><dd data-ab-num="consumed">{{ number_format($credits['lifetime_consumed']) }}</dd></div>
</dl>

<div class="admin-analytics-grid billing-analytics" style="border:0;background:transparent;box-shadow:none;padding:0">
    <section class="admin-panel admin-analytics-panel analytics-medium">
        <h2 class="admin-panel-title">{{ __('billing.admin_subscriptions') }}</h2>
        <p class="admin-panel-subtitle">{{ app()->environment('production') ? __('billing.mode_'.$snapshot['mode']) : __('billing.pilot_notice_title') }}</p>
        <div class="billing-big" data-billing-sub-total>{{ number_format($subs['total']) }}</div>
        <div class="billing-chart" data-chart="subscriptions">
            @foreach($planCodes as $code)
                @php $count=(int)($subs['by_plan'][$code]??0); @endphp
                <div class="billing-chart-row" data-chart-key="{{ $code }}"><span>{{ $planName($code) }}</span><strong>{{ number_format($count) }}</strong><div class="billing-track" aria-hidden="true"><span style="width:{{ $subs['total']?min(100,$count/$subs['total']*100):0 }}%"></span></div></div>
            @endforeach
        </div>
    </section>

    <section class="admin-panel admin-analytics-panel analytics-medium">
        <h2 class="admin-panel-title">{{ __('billing.admin_outcomes_7d') }}</h2>

        <div class="billing-big" data-billing-event-total>{{ number_format($usage['total_events']) }}</div>
        <div class="billing-chart billing-chart-compact" data-chart="outcomes">
            @foreach(['completed','failed','shadow_recorded','essential_free','bypassed_admin','denied_quota','allowed','canceled','released'] as $outcome)
                @php $count=(int)($usage['by_outcome'][$outcome]??0); @endphp
                <div class="billing-chart-row" data-chart-key="{{ $outcome }}" @if($count===0 && !in_array($outcome,['completed','failed','shadow_recorded'])) hidden @endif><span>{{ __('billing.outcome_'.$outcome) }}</span><strong>{{ number_format($count) }}</strong><div class="billing-track" aria-hidden="true"><span style="width:{{ $usage['total_events']?min(100,$count/$usage['total_events']*100):0 }}%"></span></div></div>
            @endforeach
        </div>
    </section>

    <section class="admin-panel admin-analytics-panel analytics-medium">
        <h2 class="admin-panel-title">{{ __('billing.admin_payment_stub') }}</h2>
        @if(app(\App\Services\Billing\Gateways\MidtransSnapSandboxAdapter::class)->isSandboxConfigured())
<p class="admin-panel-subtitle">{{ __('billing.sandbox_description') }}</p>
<a class="admin-inline-link" href="{{ route('account.billing.sandbox') }}">{{ __('billing.sandbox_title') }} →</a>
@elseif(app()->environment('production'))<p class="admin-panel-subtitle">{{ __(($sales['enabled']??false)?'billing.sales_on':'billing.payment_unavailable') }}</p>@else<p class="admin-panel-subtitle">{{ __('billing.admin_payment_stub_body') }}</p>@endif
        <div class="text-xs text-slate-700 font-semibold">{{ strtoupper($snapshot['payment_provider']) }} · {{ app()->environment('production') ? __($sales['enabled']?'billing.sales_on':'billing.sales_off') : strtoupper($snapshot['payment_mode']) }}</div>
        @if(app()->environment('production'))
        <details class="billing-section-details text-sm" data-billing-sales-control @if($errors->has('sales') || session('sales_saved')) open @endif>
            <summary>{{ __('billing.sales_control') }}</summary>
            <p>{{ __('billing.'.$sales['reason']) }}</p>
            @if($errors->has('sales'))<p role="alert">{{ $errors->first('sales') }}</p>@endif
            @if(session('sales_saved'))<p role="status">{{ __('billing.sales_saved') }}</p>@endif
            @if($sales['available'] && $sales['deployment_ready'] && !$sales['attested'] && !$sales['switch_enabled'])
            <form method="post" action="{{ route('admin.billing.sales.attest') }}" class="mt-3 grid gap-2">@csrf
                <p>{{ __('billing.sales_attest_notice') }}</p>
                <p class="break-all">{{ url('/api/billing/midtrans/webhook') }}</p>
                <label><input type="checkbox" name="merchant_approved" value="1" required> {{ __('billing.sales_attest_merchant') }}</label>
                <label><input type="checkbox" name="webhook_verified" value="1" required> {{ __('billing.sales_attest_webhook') }}</label>
                <label>{{ __('billing.sales_password') }}<input class="block w-full rounded-lg border border-slate-300 px-3 py-2 mt-1" type="password" name="current_password" required maxlength="255" autocomplete="current-password"></label>
                <button type="submit" class="rounded-lg border border-slate-400 px-3 py-2 font-semibold">{{ __('billing.sales_attest_action') }}</button>
            </form>
            @endif
            @if($sales['available'] && ($sales['switch_enabled'] || ($sales['deployment_ready'] && $sales['attested'])))
            <form method="post" action="{{ route('admin.billing.sales') }}" class="mt-3 grid gap-2">@csrf
                <input type="hidden" name="enabled" value="{{ $sales['switch_enabled']?0:1 }}">
                <label>{{ __('billing.sales_password') }}<input class="block w-full rounded-lg border border-slate-300 px-3 py-2 mt-1" type="password" name="current_password" required maxlength="255" autocomplete="current-password"></label>
                <button type="submit" class="rounded-lg border border-slate-400 px-3 py-2 font-semibold">{{ __($sales['switch_enabled']?'billing.sales_disable':'billing.sales_enable') }}</button>
            </form>
            @endif
            <p class="mt-2 text-xs">{{ __('billing.sales_scope') }}</p>
        </details>
        @endif
        <div class="billing-mini">
            <div><strong data-billing-orders>{{ number_format(array_sum($snapshot['payment_orders'])) }}</strong><span>{{ __('billing.payment_orders_label') }}</span></div>
            <div><strong data-billing-webhooks>{{ number_format(array_sum($snapshot['webhook_events'])) }}</strong><span>{{ __('billing.payment_notifications_label') }}</span></div>
        </div>
        <p class="billing-reporting-note">{{ __('billing.admin_dual_control_note') }}</p>
    </section>

    <section class="admin-panel admin-analytics-panel billing-panel-wide">
        <h2 class="admin-panel-title">{{ __('billing.admin_usage_7d') }}</h2>
        @include('partials.billing-daily-chart',['days'=>$usage['daily']])
        <details class="billing-section-details"><summary>{{ __('admin_analytics.reports_title') }}</summary><div class="billing-chart" data-chart="features">
            @foreach(config('pharmasis_billing.features',[]) as $key=>$def)
                @php $row=collect($usage['by_feature'])->firstWhere('feature_key',$key); $count=(int)($row['events']??0); @endphp
                <div class="billing-chart-row" data-chart-key="{{ $key }}" @if(!$count) hidden @endif><span>{{ $key==='ai_humanize_drug' ? __('admin_analytics.guide_title') : $featureLabel($key) }}</span><strong>{{ number_format($count) }}</strong><div class="billing-track" aria-hidden="true"><span style="width:{{ $usage['total_events']?min(100,$count/$usage['total_events']*100):0 }}%"></span></div></div>
            @endforeach
            <p class="billing-reporting-note" data-billing-empty @if($usage['total_events']) hidden @endif>{{ __('billing.empty_usage') }}</p>
        </div></details>
        <div class="border-t border-slate-100 pt-2">
            <h3 class="admin-panel-title">{{ __('billing.admin_cost_estimates') }}</h3>
            <div data-billing-cost-list>
                @if(empty($snapshot['estimated_cost']))<p class="billing-reporting-note">{{ __('billing.admin_cost_unconfigured') }}</p>
                @else @foreach($snapshot['estimated_cost'] as $c)<div class="flex items-center justify-between text-xs py-1"><span>{{ $c['currency'] }} ({{ number_format($c['events']) }})</span><strong>{{ number_format($c['total_minor']) }}</strong></div>@endforeach @endif
            </div>
            <p class="billing-reporting-note">{{ __('admin_analytics.cost_period') }}</p>
        </div>
    </section>

    <section class="admin-panel admin-analytics-panel billing-guide-panel">
        <h2 class="admin-panel-title">{{ __('admin_analytics.guide_title') }}</h2>
        <div class="billing-guide-indicators">
            @foreach(['events'=>'guide_total','completed_events'=>'guide_completed','token_measured_events'=>'guide_tokens','noncharged_events'=>'guide_other','released_failed_events'=>'guide_released'] as $key=>$label)
            <div><span>{{ __('admin_analytics.'.$label) }}</span><strong data-guide-count="{{ $key }}">{{ number_format($guide[$key]??0) }}</strong></div>
            @endforeach
        </div>
        <details class="billing-section-details"><summary>{{ __('admin_analytics.guide_title') }} · {{ __('admin_analytics.reports_title') }}</summary><p class="billing-reporting-note">{{ __('admin_analytics.guide_explanation') }}</p><p class="billing-reporting-note mt-1">{{ __('admin_analytics.guide_estimate_note') }}</p></details>
    </section>

    <section class="admin-panel admin-analytics-panel billing-guest-panel">
        <div class="flex items-center justify-between gap-2"><h2 class="admin-panel-title">{{ __('admin_analytics.guest_title') }}</h2><a class="admin-inline-link" href="{{ route('admin.users.index',['guest'=>1]) }}#guest-browsers">{{ __('auth_ui.account_users') }} →</a></div>
        <div class="billing-big" data-guest-count="no_sign_in">{{ $guests['available']?number_format($guests['no_sign_in']):'—' }}</div>
        <p class="admin-panel-subtitle text-center">{{ __('admin_analytics.guest_no_sign_in') }}</p>
        <div class="billing-guest-summary">
            <div><span>{{ __('admin_analytics.guest_total') }}</span><strong data-guest-count="browsers">{{ $guests['available']?number_format($guests['browsers']):'—' }}</strong></div>
            <div><span>{{ __('admin_analytics.guest_signed_in') }}</span><strong data-guest-count="observed_sign_in">{{ $guests['available']?number_format($guests['observed_sign_in']):'—' }}</strong></div>
            <div><span>{{ __('admin_analytics.guest_actions') }}</span><strong data-guest-count="successful_actions">{{ $guests['available']?number_format($guests['successful_actions']):'—' }}</strong></div>
        </div>
        <p class="billing-reporting-note">{{ __('admin_analytics.guest_scope', ['days'=>$guests['window_days']]) }}</p>
        @unless($guests['tracking_enabled'])<p class="billing-reporting-note">{{ __('admin_analytics.guest_tracking_disabled') }}</p>@endunless
    </section>
    <section class="admin-panel admin-analytics-panel billing-detail-panel" data-billing-reconciliation>
        <details class="billing-section-details"><summary>{{ __('admin_analytics.billing_details') }} ( <strong data-ab-discrepancies>{{ number_format($snapshot['reconciliation']['discrepancies']) }}</strong> )</summary>
        <div class="grid gap-2 sm:grid-cols-3 mt-3 text-sm"><div>{{ __('billing.reconciliation_discrepancies') }}: <strong data-ab-discrepancies>{{ number_format($snapshot['reconciliation']['discrepancies']) }}</strong></div><div>{{ __('billing.mode_label') }}: <strong>{{ __('billing.mode_'.$snapshot['mode']) }}</strong></div><div>{{ __('billing.admin_payment_stub') }}: <strong>{{ strtoupper($snapshot['payment_mode']) }}</strong></div></div>
        <div class="mt-3 grid gap-2 sm:grid-cols-3 text-sm">@foreach($snapshot['ledger_by_type'] as $type=>$row)<div class="rounded-lg border border-slate-200 p-2">{{ __('billing.entry_'.$type) }}: <strong>{{ number_format($row['entries']) }}</strong> · {{ number_format($row['units']) }} {{ __('billing.unit_label') }}</div>@endforeach</div>
    </details></section>
    <section class="admin-panel admin-analytics-panel billing-detail-panel" data-billing-plan-matrix><details class="billing-section-details">
        <summary>{{ __('billing.feature_access') }}</summary>
        <p class="billing-reporting-note">{{ __('billing.plan_admin_internal') }}: {{ __('billing.plan_internal_note') }}</p>
        <div class="grid gap-3 sm:grid-cols-2 mt-3">@foreach($snapshot['plan_matrix'] as $plan)<div class="rounded-xl border border-slate-200 p-3"><strong>{{ __('billing.plan_'.$plan['code']) }} · v{{ $plan['version'] }} · {{ $plan['allowance'] }} {{ __('billing.unit_label') }}</strong><div class="grid gap-2 mt-3 text-sm">@foreach($plan['features'] as $feature)<div class="flex justify-between gap-3 border-b border-slate-100 pb-1"><span>{{ __(config('pharmasis_billing.features.'.$feature['key'].'.label_key','billing.feature_'.$feature['key'])) }}</span><span>{{ $feature['enabled']?($feature['cost']?number_format($feature['cost']):__('billing.feature_free')):__('billing.feature_unavailable') }}</span></div>@endforeach</div></div>@endforeach</div>
    </details></section>
    @if(app()->environment(['local','testing']))<section class="admin-panel admin-analytics-panel billing-detail-panel" data-billing-drafts>
        <details class="billing-section-details" @if($errors->any() || session('billing_draft_saved')) open @endif><summary>{{ __('billing.draft_title') }}</summary><p class="admin-panel-subtitle">{{ __('billing.draft_note') }}</p>
        @if(session('billing_draft_saved'))<p class="text-sm text-emerald-800 mt-2" role="status">{{ __('billing.draft_saved') }}</p>@endif
        @if($errors->any())<div class="bg-rose-50 rounded-lg p-3 mt-2 text-sm text-rose-800" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <form method="POST" action="{{ route('admin.billing.drafts') }}" class="grid gap-3 mt-3 text-sm">@csrf
            <div class="grid gap-3 sm:grid-cols-4"><label>{{ __('billing.plan_current') }}<select name="plan_code" class="auth-input mt-1" required><option value="free">{{ __('billing.plan_free') }}</option><option value="premium">{{ __('billing.plan_premium') }}</option></select></label><label>{{ __('billing.draft_allowance') }}<input class="auth-input mt-1" type="number" name="allowance" required min="0" max="100000" value="5"></label><label>{{ __('billing.draft_currency') }}<select class="auth-input mt-1" name="currency"><option>IDR</option><option>USD</option></select></label><label>{{ __('billing.draft_price_minor') }}<input class="auth-input mt-1" type="number" min="0" max="100000000" name="price_minor"></label></div>
            <div class="grid gap-2 sm:grid-cols-2">@foreach(config('pharmasis_billing.features',[]) as $key=>$def)@if(!empty($def['chargeable'])&&empty($def['essential_unpaywalled'])&&empty($def['requires_super_admin']))<div class="flex items-center justify-between gap-3 border border-slate-200 rounded-xl p-2"><label class="flex items-center gap-2"><input type="hidden" name="features[{{ $key }}][enabled]" value="0"><input type="checkbox" name="features[{{ $key }}][enabled]" value="1" checked>{{ __($def['label_key']) }}</label><label class="text-xs">{{ __('billing.feature_cost') }}<input class="auth-input" style="width:85px" name="features[{{ $key }}][cost]" type="number" min="1" max="1000" value="{{ $def['credit_cost'] }}" required></label></div>@endif @endforeach</div>
            <div class="flex flex-wrap items-end gap-3"><label>{{ __('admin_settings.current_password') }}<input class="auth-input mt-1" type="password" name="current_password" autocomplete="current-password" required maxlength="255"></label><button type="submit" class="auth-btn-primary" style="width:auto;padding-inline:18px">{{ __('billing.draft_save') }}</button></div>
        </form>
        <h3 class="text-sm font-semibold mt-4">{{ __('billing.draft_latest') }}</h3>@forelse($snapshot['drafts'] as $draft)<div class="border-b border-slate-100 py-2 text-sm">{{ __('billing.plan_'.$draft['code']) }} · v{{ $draft['version'] }} · {{ $draft['allowance'] }} {{ __('billing.unit_label') }} · {{ $draft['price_minor']===null?'—':($draft['currency'].' '.($draft['currency']==='USD'?number_format($draft['price_minor']/100,2):number_format($draft['price_minor']))) }}</div>@empty<p class="text-sm text-slate-600">{{ __('billing.draft_empty') }}</p>@endforelse
    </details></section>@endif
</div>
@endsection
@push('scripts')
<script>
(()=>{
    const url=@js(route('admin.billing.data'));
    const dot=document.getElementById('ab-dot'),state=document.getElementById('ab-state'),updated=document.getElementById('ab-updated');
    const live=@js(__('billing.poll_live')),stale=@js(__('billing.poll_stale'));
    const costUnavailable=@js(__('billing.admin_cost_unconfigured'));
    const locale=document.documentElement.lang;let busy=false;
    async function refresh(){
        if(document.hidden||!window.fetch||busy)return;busy=true;
        try{
            const res=await fetch(url,{credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
            if(!res.ok)throw new Error('http');
            const d=await res.json();
            const set=(k,v)=>{const el=document.querySelector(`[data-ab-num="${k}"]`);if(el)el.textContent=Number(v||0).toLocaleString();};
            set('accounts',d.credits?.accounts);set('available',d.credits?.available);set('reserved',d.credits?.reserved);set('consumed',d.credits?.lifetime_consumed);
            const fmt=n=>Number(n||0).toLocaleString(locale);
            const put=(selector,value)=>{const el=document.querySelector(selector);if(el)el.textContent=fmt(value);};
            const chart=(name,values,total,keep=[])=>{
                document.querySelectorAll('[data-chart="'+name+'"] [data-chart-key]').forEach(row=>{
                    const key=row.dataset.chartKey,n=Number(values?.[key]||0);
                    row.hidden=!n&&!keep.includes(key);
                    row.querySelector('strong').textContent=fmt(n);
                    row.querySelector('.billing-track span').style.width=(total?Math.max(0,Math.min(100,n/total*100)):0)+'%';
                });
            };
            put('[data-billing-sub-total]',d.subscriptions?.total);
            put('[data-billing-event-total]',d.usage_7d?.total_events);
            chart('subscriptions',d.subscriptions?.by_plan,Number(d.subscriptions?.total||0),@json($planCodes));
            chart('outcomes',d.usage_7d?.by_outcome,Number(d.usage_7d?.total_events||0),['completed','failed','shadow_recorded']);
            chart('features',Object.fromEntries((d.usage_7d?.by_feature||[]).map(r=>[r.feature_key,r.events])),Number(d.usage_7d?.total_events||0));
            const days=d.usage_7d?.daily;
            if(Array.isArray(days)&&days.length===7){const max=Math.max(1,...days.map(day=>Number(day.count||0)));document.querySelectorAll('[data-billing-daily] .billing-day').forEach((el,i)=>{const day=days[i];el.dataset.billingDay=day.date;el.querySelector('strong').textContent=fmt(day.count);el.querySelector('small').textContent=day.label;el.querySelector('.billing-day-track span').style.setProperty('--height',(Number(day.count||0)/max*100)+'%');});}
            const empty=document.querySelector('[data-billing-empty]');if(empty)empty.hidden=Number(d.usage_7d?.total_events||0)>0;
            const sum=o=>Object.values(o||{}).reduce((a,b)=>a+Number(b||0),0);
            put('[data-billing-orders]',sum(d.payment_orders));put('[data-billing-webhooks]',sum(d.webhook_events));
            document.querySelectorAll('[data-ab-discrepancies]').forEach(el=>el.textContent=fmt(d.reconciliation?.discrepancies));
            document.querySelectorAll('[data-guest-count]').forEach(el=>el.textContent=d.guest_usage?.available?fmt(d.guest_usage[el.dataset.guestCount]):'—');
            const guide=(d.usage_7d?.by_feature||[]).find(row=>row.feature_key==='ai_humanize_drug')||{};
            document.querySelectorAll('[data-guide-count]').forEach(el=>el.textContent=fmt(guide[el.dataset.guideCount]));
            const period=document.querySelector('[data-billing-period]');if(period&&d.usage_7d?.period_label)period.textContent=d.usage_7d.period_label;
            const costs=document.querySelector('[data-billing-cost-list]');
            if(costs){costs.replaceChildren();const entries=d.estimated_cost||[];
                if(!entries.length){const p=document.createElement('p');p.className='billing-reporting-note';p.textContent=costUnavailable;costs.append(p);}
                else for(const item of entries){const row=document.createElement('div');row.className='flex items-center justify-between text-xs py-1';const label=document.createElement('span');label.textContent=item.currency+' ('+fmt(item.events)+')';const amount=document.createElement('strong');amount.textContent=fmt(item.total_minor);row.append(label,amount);costs.append(row);}
            }
            if(updated&&d.updated_at){updated.dateTime=d.updated_at;updated.textContent=new Date(d.updated_at).toLocaleString(locale,{timeZone:'Asia/Jakarta',dateStyle:'medium',timeStyle:'short'})+' WIB';}
            if(state)state.textContent=live;if(dot)dot.className='h-2 w-2 bg-emerald-200 rounded-full';
        }catch(_){
            if(state)state.textContent=stale;if(dot)dot.className='h-2 w-2 bg-amber-300 rounded-full';
        }finally{busy=false;}
    }
    setInterval(refresh,15000);
})();
</script>
@endpush
