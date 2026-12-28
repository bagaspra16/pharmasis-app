{{-- Production only exposes credit controls when real enforcement is active. --}}
@if(!app()->environment('production') || (auth()->check() ? \App\Services\Billing\SalesControlService::meteringEnabled() : \App\Services\Billing\SalesControlService::guestEnabled()))
@php
    $hbUser=auth()->user();
    $hbSummary=null;
    if($hbUser && $hbUser->isActive() && !$hbUser->isSuperAdmin()){
        try{$hbSummary=app(\App\Services\Billing\BillingOverviewService::class)->userSummary($hbUser);}catch(\Throwable $e){}
    }
    $hbAvailable=$hbSummary ? max(0,(int)$hbSummary['credits']['available']) : null;
    $hbCapacity=$hbSummary ? max(0,(int)($hbSummary['credits']['period_capacity']??$hbSummary['credits']['allowance']??0)) : 0;
    $hbCarryover=$hbSummary ? max(0,(int)($hbSummary['credits']['free_carryover']??0)) : 0;
    $hbPlan=$hbSummary['plan']['code']??'free';
    $hbPreview=$hbSummary && $hbSummary['mode']!=='enforced';
    $hbState=$hbAvailable===null?'normal':($hbAvailable===0?'empty':($hbAvailable<=max(1,(int)ceil($hbCapacity*.2))?'low':'normal'));
    $hbPercent=$hbCapacity>0?min(100,max(0,$hbAvailable/$hbCapacity*100)):0;
    $hbReset=$hbSummary && !empty($hbSummary['credits']['period_end']) ? \Illuminate\Support\Carbon::parse($hbSummary['credits']['period_end'])->locale(app()->getLocale())->translatedFormat('d M') : '';
    $hbHref=$hbState==='normal'||in_array($hbPlan,['sandbox_plus_max','plus_max'],true)?route('account.billing'):'#section-pricing';
    $hbUpgrade=$hbState==='normal'||in_array($hbPlan,['sandbox_plus_max','plus_max'],true)?__('billing.strip_cta'):__('billing.home_upgrade').(in_array($hbPlan,['sandbox_plus','plus'],true)?' · Plus Max':($hbPlan==='free'?' · Plus':''));
    $hbTrial=null;
    if(!$hbUser){try{$hbTrial=app(\App\Services\Billing\GuestTrialService::class)->remaining(request());}catch(\Throwable $e){}}
    $hbGuestPreview=!($hbTrial && $hbTrial['enabled']);
    $hbGuestCapacity=max(0,(int)($hbTrial['allowance']??config('pharmasis_billing.guest_trial_allowance',3)));
    $hbGuestAvailable=$hbGuestPreview?$hbGuestCapacity:max(0,(int)($hbTrial['remaining']??0));
    $hbGuestState=$hbGuestPreview?'normal':($hbGuestAvailable===0?'empty':($hbGuestAvailable<=max(1,(int)ceil($hbGuestCapacity*.2))?'low':'normal'));
    $hbGuestPercent=$hbGuestCapacity>0?min(100,max(0,$hbGuestAvailable/$hbGuestCapacity*100)):0;
@endphp
<style>
.ph-home-credit{--credit:#278264;--credit-soft:#edf8f1;--credit-border:#c8e2d2;display:block;flex:none;max-width:100%;min-width:0;text-align:start;line-height:1.25;margin:0;color:#255e48}
.ph-home-credit[data-credit-state=low]{--credit:#9c762a;--credit-soft:#fff8e8;--credit-border:#ead7a7;color:#805d22}
.ph-home-credit[data-credit-state=empty]{--credit:#a66b32;--credit-soft:#fff4e7;--credit-border:#ebcdaa;color:#845523}
.ph-home-credit__summary{list-style:none;display:flex;align-items:center;gap:7px;max-width:100%;min-height:38px;padding:5px 10px 5px 6px;border:1px solid var(--credit-border);border-radius:999px;background:linear-gradient(145deg,#fff,var(--credit-soft));box-shadow:0 2px 7px rgba(27,88,59,.045);color:inherit;cursor:pointer;white-space:nowrap;transition:background .18s,border-color .18s,box-shadow .18s}
.ph-home-credit__summary::-webkit-details-marker{display:none}
.ph-home-credit__summary:hover,.ph-home-credit[open] .ph-home-credit__summary{border-color:var(--credit);box-shadow:0 3px 12px rgba(27,88,59,.10)}
.ph-home-credit__summary:focus-visible,.ph-home-credit__action:focus-visible{outline:2px solid var(--credit);outline-offset:3px}
.ph-home-credit__icon{position:relative;flex:none;display:grid;place-items:center;width:25px;height:25px;border-radius:50%;background:conic-gradient(var(--credit) var(--credit-progress,100%),#e0ece4 0);color:var(--credit)}
.ph-home-credit__icon::before{content:"";position:absolute;inset:2px;border-radius:50%;background:#fff}
.ph-home-credit__icon svg{position:relative;width:15px;height:15px}
.ph-home-credit__title{display:flex;align-items:center;gap:4px;font-size:.76rem;font-weight:650;color:inherit;line-height:1;min-width:0;transform:translateY(.5px)}
.ph-home-credit__count{font-variant-numeric:tabular-nums;font-feature-settings:"tnum";font-size:.79rem;font-weight:750;white-space:nowrap}
.ph-home-credit__unit{font-size:.68rem;font-weight:500}
.ph-home-credit__preview{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip-path:inset(50%);white-space:nowrap}
.ph-home-credit__panel{box-sizing:border-box;position:absolute;z-index:65;inset-inline-start:0;inset-block-end:calc(100% + 9px);width:min(278px,calc(100vw - 52px));max-width:100%;border:1px solid #d3e6d8;border-radius:17px;padding:13px 14px;background:linear-gradient(146deg,#fff,#f4fbf6);box-shadow:0 10px 36px rgba(20,65,48,.17),inset 0 1px 0 #fff;color:#234f3e;white-space:normal;text-align:start}
.ph-home-credit__panel-heading{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:6px;margin-bottom:8px}
.ph-home-credit__plan{font-size:.83rem;font-weight:700;overflow-wrap:anywhere;line-height:1.35;color:#235e48}
.ph-home-credit__status{font-size:.69rem;font-weight:650;color:var(--credit);overflow-wrap:anywhere}
.ph-home-credit__meter{height:5px;border-radius:99px;background:#e2eee5;overflow:hidden;margin-bottom:9px}
.ph-home-credit__meter span{display:block;height:100%;width:var(--credit-progress,100%);background:var(--credit);border-radius:99px;transition:width .25s ease}
.ph-home-credit__rows{display:grid;gap:6px;margin:0 0 10px}
.ph-home-credit__row{display:flex;justify-content:space-between;align-items:baseline;gap:7px;font-size:.71rem;color:#5d7a6b;line-height:1.35}
.ph-home-credit__row dt{min-width:0;overflow-wrap:anywhere}
.ph-home-credit__row dd{margin:0;font-weight:650;color:#2c644c;text-align:end;flex-shrink:0}
.ph-home-credit__desc{font-size:.69rem;color:#627b6c;line-height:1.45;margin:0 0 5px}
.ph-home-credit__essential{display:flex;gap:5px;align-items:flex-start;margin:7px 0 11px;padding-top:8px;border-top:1px solid #e1eee4;color:#347558;font-size:.69rem;line-height:1.42}
.ph-home-credit__essential svg{width:13px;height:13px;flex:none;margin-top:2px}
.ph-home-credit__action{display:flex;align-items:center;justify-content:space-between;gap:5px;padding:7px 9px;border-radius:9px;background:#e7f4eb;color:#22684d;font-size:.71rem;font-weight:700;line-height:1.35;text-decoration:none}
.ph-home-credit__action:hover{background:#d9ecde;color:#1c563f}
.ph-home-credit[data-credit-state=empty] .ph-home-credit__action,.ph-home-credit[data-credit-state=low] .ph-home-credit__action{background:#f8eed9;color:#805a22}
.ph-home-credit [hidden]{display:none!important}
@media(max-width:480px){.ph-home-credit__summary{gap:5px;padding:4px 8px 4px 5px;min-height:36px}.ph-home-credit__icon{width:23px;height:23px}.ph-home-credit__count{font-size:.75rem}.ph-home-credit__unit{font-size:.64rem}.ph-home-credit__panel{inset-inline-start:0;width:min(260px,calc(100vw - 60px))}}
@media(prefers-reduced-motion:reduce){.ph-home-credit *{transition:none!important}}
</style>

@if($hbSummary)
<details class="ph-home-credit" data-home-credit data-credit-state="{{ $hbState }}" data-credit-url="{{ route('account.billing.data') }}" style="--credit-progress:{{ $hbPercent }}%">
    <summary class="ph-home-credit__summary">
        <span class="ph-home-credit__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="7" rx="6.5" ry="3"/><path d="M5.5 7v4.5c0 1.7 2.9 3 6.5 3s6.5-1.3 6.5-3V7M5.5 11.5V16c0 1.7 2.9 3 6.5 3s6.5-1.3 6.5-3v-4.5"/></svg></span>
        <span class="ph-home-credit__title"><span class="ph-home-credit__count" data-home-credit-count aria-live="polite">{{ number_format($hbAvailable) }} / {{ number_format($hbCapacity) }}</span> <span class="ph-home-credit__unit">{{ __('billing.unit_label') }}</span></span>
        <span class="ph-home-credit__preview" data-home-credit-preview @if(!$hbPreview) hidden @endif>{{ __('billing.home_preview_short') }}</span>
    </summary>
    <div class="ph-home-credit__panel">
        <div class="ph-home-credit__panel-heading">
            <strong class="ph-home-credit__plan" data-home-credit-plan>{{ __($hbSummary['plan']['name_key']) }}</strong>
            <span class="ph-home-credit__status" data-home-credit-message>{{ $hbState==='empty'?__('billing.home_credit_empty'):($hbState==='low'?__('billing.home_credit_low'):__('billing.credits_remaining')) }}</span>
        </div>
        <div class="ph-home-credit__meter" aria-hidden="true"><span></span></div>
        <dl class="ph-home-credit__rows">
            <div class="ph-home-credit__row" data-home-credit-reset-row @if(!$hbReset) hidden @endif><dt>{{ __('billing.period_end') }}</dt><dd data-home-credit-reset>{{ $hbReset }}</dd></div>
            <div class="ph-home-credit__row" data-home-credit-carryover-row @if(!$hbCarryover) hidden @endif><dt>{{ __('billing.sandbox_free_carryover') }}</dt><dd data-home-credit-carryover>+{{ number_format($hbCarryover) }}</dd></div>
        </dl>
        @if(!config('pharmasis_billing.rollover_unused_credits',false))<p class="ph-home-credit__desc">{{ __('billing.home_no_rollover') }}</p>@endif
        <p class="ph-home-credit__desc" data-home-credit-preview-note @if(!$hbPreview) hidden @endif>{{ __('billing.home_preview') }}</p>
        <p class="ph-home-credit__essential"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m8 12 3 3 5-5"/></svg>{{ __('billing.home_essential_free') }}</p>
        <a class="ph-home-credit__action" href="{{ $hbHref }}" data-home-credit-action><span data-home-credit-action-label>{{ $hbUpgrade }}</span> <span aria-hidden="true">→</span></a>
    </div>
</details>
<script>
(()=>{
    const el=document.querySelector('[data-home-credit]');
    if(!el||!window.fetch)return;
    const labels=@js(['remaining'=>__('billing.credits_remaining'),'low'=>__('billing.home_credit_low'),'empty'=>__('billing.home_credit_empty'),'locale'=>app()->getLocale(),'upgrade'=>__('billing.home_upgrade'),'view'=>__('billing.strip_cta'),'free'=>__('billing.plan_free'),'premium'=>__('billing.plan_premium'),'sandbox_plus'=>__('billing.sandbox_plan_plus'),'sandbox_plus_max'=>__('billing.sandbox_plan_plus_max'),'plus'=>__('billing.plan_plus'),'plus_max'=>__('billing.plan_plus_max')]);
    const billingUrl=@js(route('account.billing'));
    const q=s=>el.querySelector(s),format=n=>n.toLocaleString(labels.locale);
    let busy=false;
    async function update(){
        if(document.hidden||busy)return;busy=true;
        try{
            const res=await fetch(el.dataset.creditUrl,{credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});if(!res.ok)return;
            const d=await res.json(),n=Math.max(0,Number(d.credits?.available)),total=Math.max(0,Number(d.credits?.period_capacity??d.credits?.allowance));
            if(!Number.isFinite(n)||!Number.isFinite(total))return;
            const preview=d.mode!=='enforced',code=d.plan?.code||'free';
            const state=n===0?'empty':n<=Math.max(1,Math.ceil(total*.2))?'low':'normal';
            el.dataset.creditState=state;
            el.style.setProperty('--credit-progress',(total>0?Math.min(100,Math.max(0,n/total*100)):0)+'%');
            q('[data-home-credit-plan]').textContent=labels[code]||labels.free;
            q('[data-home-credit-count]').textContent=format(n)+' / '+format(total);
            q('[data-home-credit-message]').textContent=state==='normal'?labels.remaining:labels[state];
            q('[data-home-credit-preview]').hidden=preview===false;
            q('[data-home-credit-preview-note]').hidden=preview===false;
            const date=d.credits?.period_end?new Date(d.credits.period_end):null, reset=date&&!Number.isNaN(date.getTime())?date.toLocaleDateString(labels.locale,{day:'numeric',month:'short'}):'';
            q('[data-home-credit-reset]').textContent=reset;q('[data-home-credit-reset-row]').hidden=!reset;
            const carryover=Math.max(0,Number(d.credits?.free_carryover??0));
            q('[data-home-credit-carryover-row]').hidden=!Number.isFinite(carryover)||carryover<=0;
            q('[data-home-credit-carryover]').textContent=Number.isFinite(carryover)?'+'+format(carryover):'';
            const a=q('[data-home-credit-action]'),view=state==='normal'||['sandbox_plus_max','plus_max'].includes(code);
            a.href=view?billingUrl:'#section-pricing';
            q('[data-home-credit-action-label]').textContent=view?labels.view:labels.upgrade+(['sandbox_plus','plus'].includes(code)?' · Plus Max':code==='free'?' · Plus':'');
        }catch(_){}finally{busy=false;}
    }
    setInterval(update,30000);document.addEventListener('visibilitychange',update);window.addEventListener('pharmasis:usage-updated',update);
})();
</script>
@elseif($hbUser && $hbUser->isSuperAdmin())
<details class="ph-home-credit">
    <summary class="ph-home-credit__summary">
        <span class="ph-home-credit__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M12 12c-2.5-3-3.5-4-6-4a4 4 0 0 0 0 8c2.5 0 3.5-1 6-4s3.5-4 6-4a4 4 0 0 1 0 8c-2.5 0-3.5-1-6-4Z"/></svg></span>
        <span class="ph-home-credit__title"><span class="ph-home-credit__count">∞</span> <span class="ph-home-credit__unit">{{ __('billing.unit_label') }}</span></span>
    </summary>
    <div class="ph-home-credit__panel"><p class="ph-home-credit__plan">{{ __('billing.plan_admin_internal') }}</p><p class="ph-home-credit__essential">{{ __('billing.home_essential_free') }}</p><a class="ph-home-credit__action" href="{{ route('admin.billing.index') }}">{{ __('billing.strip_cta') }} <span aria-hidden="true">→</span></a></div>
</details>
@elseif(!$hbUser)
<details class="ph-home-credit" data-home-guest-credit data-credit-state="{{ $hbGuestState }}" style="--credit-progress:{{ $hbGuestPercent }}%">
    <summary class="ph-home-credit__summary">
        <span class="ph-home-credit__icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><ellipse cx="12" cy="7" rx="6.5" ry="3"/><path d="M5.5 7v4.5c0 1.7 2.9 3 6.5 3s6.5-1.3 6.5-3V7M5.5 11.5V16c0 1.7 2.9 3 6.5 3s6.5-1.3 6.5-3v-4.5"/></svg></span>
        <span class="ph-home-credit__title"><span class="ph-home-credit__count" data-home-guest-label aria-live="polite">{{ $hbGuestAvailable }} / {{ $hbGuestCapacity }}</span><span class="ph-home-credit__unit">{{ __('billing.home_trial_short') }}</span></span>
        <span class="ph-home-credit__preview" data-home-guest-preview @if(!$hbGuestPreview) hidden @endif>{{ __('billing.home_preview_short') }}</span>
    </summary>
    <div class="ph-home-credit__panel">
        <div class="ph-home-credit__panel-heading"><strong class="ph-home-credit__plan">{{ __('billing.home_guest_trials') }}</strong><span class="ph-home-credit__status" data-home-guest-message>{{ $hbGuestState==='empty'?__('billing.guest_trial_exhausted'):($hbGuestState==='low'?__('billing.home_credit_low'):__('billing.credits_remaining')) }}</span></div>
        <div class="ph-home-credit__meter" aria-hidden="true"><span></span></div>
        <p class="ph-home-credit__desc" data-home-guest-preview-note @if(!$hbGuestPreview) hidden @endif>{{ __('billing.home_preview') }}</p>
        <p class="ph-home-credit__essential"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m8 12 3 3 5-5"/></svg>{{ __('billing.home_essential_free') }}</p>
        <a class="ph-home-credit__action" href="{{ route('register') }}">{{ __('billing.home_register') }} <span aria-hidden="true">→</span></a>
    </div>
</details>
@if($hbTrial && $hbTrial['enabled'])
<script>
(()=>{
    const el=document.querySelector('[data-home-guest-credit]');if(!el)return;
    const url=@js(route('billing.trial.status')),labels=@js(['empty'=>__('billing.guest_trial_exhausted'),'low'=>__('billing.home_credit_low'),'remaining'=>__('billing.credits_remaining'),'locale'=>app()->getLocale()]);
    let busy=false;async function update(){
        if(document.hidden||busy)return;busy=true;
        try{
            const r=await fetch(url,{credentials:'same-origin',headers:{Accept:'application/json'}});if(!r.ok)return;
            const d=await r.json(),total=Math.max(0,Number(d.allowance)),preview=!d.enabled,n=preview?total:Math.max(0,Number(d.remaining));if(!Number.isFinite(n)||!Number.isFinite(total))return;
            const state=preview?'normal':n===0?'empty':n<=Math.max(1,Math.ceil(total*.2))?'low':'normal';
            el.dataset.creditState=state;el.style.setProperty('--credit-progress',(total>0?Math.min(100,n/total*100):0)+'%');
            el.querySelector('[data-home-guest-label]').textContent=n.toLocaleString(labels.locale)+' / '+total.toLocaleString(labels.locale);
            el.querySelector('[data-home-guest-message]').textContent=state==='normal'?labels.remaining:labels[state];
            el.querySelector('[data-home-guest-preview]').hidden=!preview;el.querySelector('[data-home-guest-preview-note]').hidden=!preview;
        }catch(_){}finally{busy=false;}
    }
    setInterval(update,30000);document.addEventListener('visibilitychange',update);window.addEventListener('pharmasis:usage-updated',update);
})();
</script>
@endif
@endif
<script>
(()=>{
    const details=document.querySelector('details.ph-home-credit');if(!details)return;
    const summary=details.querySelector('summary');
    document.addEventListener('pointerdown',event=>{if(details.open&&!details.contains(event.target))details.open=false;});
    document.addEventListener('keydown',event=>{if(event.key==='Escape'&&details.open){event.preventDefault();details.open=false;summary?.focus();}});
})();
</script>

@endif
