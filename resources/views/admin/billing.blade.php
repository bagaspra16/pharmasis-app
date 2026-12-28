@extends('layouts.admin')
@section('title', __('billing.admin_title'))
@push('head')
<style>
.billing-analytics{align-items:start}
.billing-analytics .admin-analytics-panel{display:flex;flex-direction:column;gap:7px;min-width:0}
.billing-insights,.billing-operations{display:grid;gap:12px;min-width:0;align-content:start}
.billing-insights{grid-column:span 8;container-type:inline-size}
.billing-operations{grid-column:span 4}
.billing-summary-grid{display:grid;grid-template-columns:minmax(0,1fr);gap:12px;align-items:stretch}
@container (min-width:420px){.billing-summary-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
.billing-summary-card{min-height:0;height:100%}
.billing-summary-header{display:flex;justify-content:space-between;align-items:flex-start;gap:8px;}
.billing-summary-header>div:first-child{min-width:0;overflow-wrap:anywhere}
.billing-summary-card .billing-big{font-size:1.7rem;flex:none;text-align:end;font-variant-numeric:tabular-nums}
.billing-summary-card .billing-chart{flex:none;align-content:start;gap:0;margin:0}
.billing-summary-card .billing-chart-row{padding:7px 0;border-top:1px solid #edf2ee;gap:4px 8px;line-height:1.4}
.billing-summary-card .billing-chart-row:first-child{border-top:0}
.billing-summary-card .billing-chart-row[data-zero=true] .billing-track{display:none}
.billing-summary-card .billing-track{height:5px}
.billing-summary-card .billing-chart-row>span{overflow-wrap:anywhere}
.billing-summary-card .billing-chart-row strong{font-variant-numeric:tabular-nums;color:#205b46}
@media(max-width:1100px){.billing-insights{grid-column:span 7}.billing-operations{grid-column:span 5}}
@media(max-width:767px){.billing-insights,.billing-operations{grid-column:1/-1}.billing-summary-card .billing-big{font-size:1.55rem}}

.billing-chart{display:grid;gap:10px;margin-block:7px;flex:1;align-content:center}
.billing-chart-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:5px 10px;align-items:center;font-size:.78rem}
.billing-track{grid-column:1/-1;height:8px;background:#e8f0ea;border-radius:99px;overflow:hidden}
.billing-track span{display:block;height:100%;border-radius:99px;background:#438f73;transition:width .3s}
.billing-analytics [hidden]{display:none!important}.billing-chart-row:nth-child(even) .billing-track span{background:#86b7a0}
.billing-big{font-size:2rem;font-weight:650;line-height:1.15;color:#205b46;letter-spacing:-.045em;text-align:center}
.billing-mini{display:grid;grid-template-columns:1fr 1fr;gap:8px;align-items:stretch;margin-top:6px}
.billing-mini>div{background:#f0f7f2;border-radius:11px;padding:10px;text-align:center;display:grid;gap:4px;font-size:.73rem;color:#587668}
.billing-mini strong{font-size:1.55rem;font-weight:650;color:#205b46}
.billing-daily{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;align-items:end;min-width:0;padding:4px 0}
.billing-day{display:grid;grid-template-rows:auto 55px auto;gap:4px;text-align:center;color:#587668;min-width:0}
.billing-day strong{font-size:.78rem;font-weight:650;color:#205b46}
.billing-day small{font-size:.66rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.billing-day-track{background:#edf4ed;border-radius:5px;display:flex;align-items:end;overflow:hidden}
.billing-day-track span{display:block;width:100%;height:var(--height);background:#438f73;border-radius:5px;transition:height .35s ease}
.billing-feature-split{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:14px;align-items:center;flex:1}
@media(max-width:600px){.billing-feature-split{grid-template-columns:1fr}.billing-daily{gap:4px}}
@media(prefers-reduced-motion:reduce){.billing-day-track span{transition:none}}
.billing-empty{display:grid;place-content:center;text-align:center;flex:1;min-height:100px;gap:5px;color:#647b70;font-size:.77rem}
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
    $primaryPlanCodes = app()->environment('production') ? ['free','plus','plus_max'] : ['free','premium'];
    $displayPlanCodes = array_values(array_unique(array_merge($primaryPlanCodes, app()->environment('production') ? ['premium'] : [])));
    $fmtDate = fn (?string $iso) => $iso
        ? \Illuminate\Support\Carbon::parse($iso)->locale(app()->getLocale())->translatedFormat('d M Y, H:i:s T')
        : '—';
    $featureLabel = fn (string $key) => __("billing.feature_{$key}") !== "billing.feature_{$key}"
        ? __("billing.feature_{$key}")
        : $key;
@endphp
<div class="admin-overview-heading" style="color:#fff;margin-bottom:10px;border:0;background:transparent;box-shadow:none;padding:0">
    <h1 class="admin-title">{{ __('billing.admin_title') }}</h1>
    <p class="admin-subtitle">{{ __('billing.admin_subtitle') }}</p><p class="admin-subtitle">{{ __('billing.plan_admin_internal') }} · {{ __('billing.plan_internal_note') }}</p>
</div>
<div class="admin-live-strip" style="border:0;background:transparent;box-shadow:none;padding:0">
    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 bg-emerald-200 rounded-full" id="ab-dot"></span><span id="ab-state" aria-live="polite">{{ __('billing.poll_live') }}</span></span>
    <span>{{ __('billing.updated_at') }}: <time id="ab-updated" datetime="{{ $snapshot['updated_at'] }}">{{ $fmtDate($snapshot['updated_at']) }}</time></span>
    <span class="admin-feature-note">{{ __('billing.mode_label') }}: <strong>{{ __('billing.mode_'.$snapshot['mode']) }}</strong></span>
</div>
<dl class="admin-kpis" style="border-radius:14px;padding:0">
    <div class="admin-kpi"><dt>{{ __('billing.admin_kpi_accounts') }}</dt><dd data-ab-num="accounts">{{ number_format($credits['accounts']) }}</dd></div>
    <div class="admin-kpi"><dt>{{ __('billing.admin_kpi_available') }}</dt><dd data-ab-num="available">{{ number_format($credits['available']) }}</dd></div>
    <div class="admin-kpi"><dt>{{ __('billing.admin_kpi_reserved') }}</dt><dd data-ab-num="reserved">{{ number_format($credits['reserved']) }}</dd></div>
    <div class="admin-kpi"><dt>{{ __('billing.admin_kpi_consumed') }}</dt><dd data-ab-num="consumed">{{ number_format($credits['lifetime_consumed']) }}</dd></div>
</dl>

<div class="admin-analytics-grid billing-analytics" style="border:0;background:transparent;box-shadow:none;padding:0">
    <div class="billing-insights">
        <div class="billing-summary-grid">
    <section class="admin-panel admin-analytics-panel billing-summary-card">
        <div class="billing-summary-header"><div>
            <h2 class="admin-panel-title">{{ __('billing.admin_subscriptions') }}</h2>
            <p class="admin-panel-subtitle">{{ app()->environment('production') ? __('billing.mode_'.$snapshot['mode']) : __('billing.pilot_notice_title') }}</p>
        </div><div class="billing-big" data-billing-sub-total>{{ number_format($subs['total']) }}</div></div>
        <div class="billing-chart" data-chart="subscriptions">
            @foreach($displayPlanCodes as $code)
                @php $count=(int)($subs['by_plan'][$code]??0); @endphp
                <div class="billing-chart-row" data-chart-key="{{ $code }}" data-zero="{{ $count===0?'true':'false' }}" @if(!$count && !in_array($code,$primaryPlanCodes)) hidden @endif><span>{{ __('billing.plan_'.$code) }}</span><strong>{{ number_format($count) }}</strong><div class="billing-track" aria-hidden="true"><span style="width:{{ $subs['total']?min(100,$count/$subs['total']*100):0 }}%"></span></div></div>
            @endforeach
        </div>
    </section>

    <section class="admin-panel admin-analytics-panel billing-summary-card">
        <div class="billing-summary-header"><div><h2 class="admin-panel-title">{{ __('billing.admin_outcomes_7d') }}</h2></div>
        <div class="billing-big" data-billing-event-total>{{ number_format($usage['total_events']) }}</div></div>
        <div class="billing-chart" data-chart="outcomes">
            @foreach(['completed','failed','shadow_recorded','essential_free','bypassed_admin','denied_quota','allowed','canceled','released'] as $outcome)
                @php $count=(int)($usage['by_outcome'][$outcome]??0); @endphp
                <div class="billing-chart-row" data-chart-key="{{ $outcome }}" data-zero="{{ $count===0?'true':'false' }}" @if($count===0 && !in_array($outcome,['completed','failed','shadow_recorded'])) hidden @endif><span>{{ __('billing.outcome_'.$outcome) }}</span><strong>{{ number_format($count) }}</strong><div class="billing-track" aria-hidden="true"><span style="width:{{ $usage['total_events']?min(100,$count/$usage['total_events']*100):0 }}%"></span></div></div>
            @endforeach
        </div>
    </section>

        </div>
    <section class="admin-panel admin-analytics-panel">
        <h2 class="admin-panel-title">{{ __('billing.admin_usage_7d') }}</h2>
        <div class="billing-feature-split">@include('partials.billing-daily-chart',['days'=>$usage['daily']])<div class="billing-chart" data-chart="features">
            @foreach(config('pharmasis_billing.features',[]) as $key=>$def)
                @php $row=collect($usage['by_feature'])->firstWhere('feature_key',$key); $count=(int)($row['events']??0); @endphp
                <div class="billing-chart-row" data-chart-key="{{ $key }}" @if(!$count) hidden @endif><span>{{ $featureLabel($key) }}</span><strong>{{ number_format($count) }}</strong><div class="billing-track" aria-hidden="true"><span style="width:{{ $usage['total_events']?min(100,$count/$usage['total_events']*100):0 }}%"></span></div></div>
            @endforeach
            <div class="billing-empty" data-billing-empty @if($usage['total_events']) hidden @endif><span class="billing-big">0</span>{{ __('billing.empty_usage') }}</div>
        </div></div>
    </section>

    <section class="admin-panel admin-analytics-panel" data-billing-reconciliation>
        <h2 class="admin-panel-title">{{ __('billing.reconciliation') }} · {{ __('billing.service_status') }}</h2>
        <div class="grid gap-2 sm:grid-cols-3 mt-3 text-sm"><div>{{ __('billing.reconciliation_discrepancies') }}: <strong data-ab-discrepancies>{{ number_format($snapshot['reconciliation']['discrepancies']) }}</strong></div><div>{{ __('billing.mode_label') }}: <strong>{{ __('billing.mode_'.$snapshot['mode']) }}</strong></div><div>{{ __('billing.admin_payment_stub') }}: <strong>{{ strtoupper($snapshot['payment_mode']) }}</strong></div></div>
        <div class="mt-3 grid gap-2 sm:grid-cols-3 text-sm">@foreach($snapshot['ledger_by_type'] as $type=>$row)<div class="rounded-lg border border-slate-200 p-2">{{ __('billing.entry_'.$type) }}: <strong>{{ number_format($row['entries']) }}</strong> · {{ number_format($row['units']) }} {{ __('billing.unit_label') }}</div>@endforeach</div>
    </section>
    </div>
    <div class="billing-operations">
    <section class="admin-panel admin-analytics-panel">
        <h2 class="admin-panel-title">{{ __('billing.admin_payment_stub') }}</h2>
        @if(app(\App\Services\Billing\Gateways\MidtransSnapSandboxAdapter::class)->isSandboxConfigured())
<p class="admin-panel-subtitle">{{ __('billing.sandbox_description') }}</p>
<a class="admin-inline-link" href="{{ route('account.billing.sandbox') }}">{{ __('billing.sandbox_title') }} →</a>
@elseif(app()->environment('production'))<p class="admin-panel-subtitle">{{ __($sales['enabled']?'billing.sales_on':'billing.payment_unavailable') }}</p>@else<p class="admin-panel-subtitle">{{ __('billing.admin_payment_stub_body') }}</p>@endif
        <div class="text-xs text-slate-700 font-semibold">{{ strtoupper($snapshot['payment_provider']) }} · {{ app()->environment('production') ? __($sales['enabled']?'billing.sales_on':'billing.sales_off') : strtoupper($snapshot['payment_mode']) }}</div>
        @if(app()->environment('production'))
        <div class="mt-3 rounded-lg border border-slate-200 p-3 text-sm" data-billing-sales-control>
            <p class="font-semibold">{{ __('billing.sales_control') }}</p>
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
        </div>
        @endif
        <div class="billing-mini">
            <div><strong data-billing-orders>{{ number_format(array_sum($snapshot['payment_orders'])) }}</strong><span>{{ __('billing.payment_orders_label') }}</span></div>
            <div><strong data-billing-webhooks>{{ number_format(array_sum($snapshot['webhook_events'])) }}</strong><span>{{ __('billing.payment_notifications_label') }}</span></div>
        </div>
        <p class="mt-3 rounded-lg bg-amber-50 p-2.5 text-xs text-amber-900">{{ __('billing.admin_dual_control_note') }}</p>
    </section>

    <section class="admin-panel admin-analytics-panel">
        <h2 class="admin-panel-title">{{ __('billing.admin_cost_estimates') }}</h2>
        @if(empty($snapshot['estimated_cost']))
            <p class="mt-3 text-sm text-slate-600">{{ __('billing.admin_cost_unconfigured') }}</p>
        @else
            <div class="mt-3 grid gap-2 text-sm">
                @foreach($snapshot['estimated_cost'] as $c)
                    <div class="flex items-center justify-between border-b border-slate-100 pb-1.5">
                        <span>{{ $c['currency'] }} ({{ number_format($c['events']) }})</span>
                        <strong>{{ number_format($c['total_minor']) }}</strong>
                    </div>
                @endforeach
            </div>
        @endif
        <p class="mt-3 text-xs text-slate-600">{{ __('billing.pilot_notice_body') }}</p>
    </section>
    </div>
    <section class="admin-panel admin-analytics-panel" style="grid-column:1/-1" data-billing-plan-matrix><details class="billing-section-details">
        <summary>{{ __('billing.feature_access') }}</summary>
        <div class="grid gap-3 sm:grid-cols-2 mt-3">@foreach($snapshot['plan_matrix'] as $plan)<div class="rounded-xl border border-slate-200 p-3"><strong>{{ __('billing.plan_'.$plan['code']) }} · v{{ $plan['version'] }} · {{ $plan['allowance'] }} {{ __('billing.unit_label') }}</strong><div class="grid gap-2 mt-3 text-sm">@foreach($plan['features'] as $feature)<div class="flex justify-between gap-3 border-b border-slate-100 pb-1"><span>{{ __(config('pharmasis_billing.features.'.$feature['key'].'.label_key','billing.feature_'.$feature['key'])) }}</span><span>{{ $feature['enabled']?($feature['cost']?number_format($feature['cost']):__('billing.feature_free')):__('billing.feature_unavailable') }}</span></div>@endforeach</div></div>@endforeach</div>
    </details></section>
    @if(app()->environment(['local','testing']))<section class="admin-panel admin-analytics-panel" style="grid-column:1/-1" data-billing-drafts>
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
    async function refresh(){
        if(document.hidden||!window.fetch)return;
        try{
            const res=await fetch(url,{credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
            if(!res.ok)throw new Error('http');
            const d=await res.json();
            const set=(k,v)=>{const el=document.querySelector(`[data-ab-num="${k}"]`);if(el)el.textContent=Number(v||0).toLocaleString();};
            set('accounts',d.credits?.accounts);set('available',d.credits?.available);set('reserved',d.credits?.reserved);set('consumed',d.credits?.lifetime_consumed);
            const fmt=n=>Number(n||0).toLocaleString();
            const put=(selector,value)=>{const el=document.querySelector(selector);if(el)el.textContent=fmt(value);};
            const chart=(name,values,total,keep=[])=>{
                document.querySelectorAll('[data-chart="'+name+'"] [data-chart-key]').forEach(row=>{
                    const key=row.dataset.chartKey,n=Number(values?.[key]||0);
                    row.hidden=!n&&!keep.includes(key);
                    row.dataset.zero=String(n===0);
                    row.querySelector('strong').textContent=fmt(n);
                    row.querySelector('.billing-track span').style.width=(total?Math.max(0,Math.min(100,n/total*100)):0)+'%';
                });
            };
            put('[data-billing-sub-total]',d.subscriptions?.total);
            put('[data-billing-event-total]',d.usage_7d?.total_events);
            chart('subscriptions',d.subscriptions?.by_plan,Number(d.subscriptions?.total||0),@js($primaryPlanCodes));
            chart('outcomes',d.usage_7d?.by_outcome,Number(d.usage_7d?.total_events||0),['completed','failed','shadow_recorded']);
            chart('features',Object.fromEntries((d.usage_7d?.by_feature||[]).map(r=>[r.feature_key,r.events])),Number(d.usage_7d?.total_events||0));
            const days=d.usage_7d?.daily;
            if(Array.isArray(days)&&days.length===7){const max=Math.max(1,...days.map(day=>Number(day.count||0)));document.querySelectorAll('[data-billing-daily] .billing-day').forEach((el,i)=>{const day=days[i];el.dataset.billingDay=day.date;el.querySelector('strong').textContent=fmt(day.count);el.querySelector('small').textContent=day.label;el.querySelector('.billing-day-track span').style.setProperty('--height',(Number(day.count||0)/max*100)+'%');});}
            const empty=document.querySelector('[data-billing-empty]');if(empty)empty.hidden=Number(d.usage_7d?.total_events||0)>0;
            const sum=o=>Object.values(o||{}).reduce((a,b)=>a+Number(b||0),0);
            put('[data-billing-orders]',sum(d.payment_orders));put('[data-billing-webhooks]',sum(d.webhook_events));
            const rec=document.querySelector('[data-ab-discrepancies]');if(rec&&d.reconciliation)rec.textContent=Number(d.reconciliation.discrepancies).toLocaleString();
            if(updated&&d.updated_at){updated.dateTime=d.updated_at;updated.textContent=new Date(d.updated_at).toLocaleString();}
            if(state)state.textContent=live;if(dot)dot.className='h-2 w-2 bg-emerald-200 rounded-full';
        }catch(_){
            if(state)state.textContent=stale;if(dot)dot.className='h-2 w-2 bg-amber-300 rounded-full';
        }
    }
    setInterval(refresh,15000);
})();
</script>
@endpush
