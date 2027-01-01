@extends('layouts.admin')
@section('title', __('auth_ui.dashboard_title'))
@push('head')
<style>
@media(min-width:768px){.admin-guest-kpis{grid-template-columns:repeat(5,minmax(0,1fr))}.admin-guest-kpis .admin-kpi{padding-inline:12px}}
</style>
@endpush
@section('content')
<div class="admin-overview-heading flex flex-wrap items-start justify-between gap-2">
    <div>
        <h1 class="admin-title">{{ __('auth_ui.dashboard_title') }}</h1>
        <p class="admin-subtitle">{{ __('auth_ui.dashboard_intro') }}</p>
    </div>
    <button type="button" class="admin-assistant-launch" id="admin-ai-open" aria-controls="admin-ai-dialog" aria-expanded="false">
        <svg width="17" height="17" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.7" aria-hidden="true"><path d="M12 3v4m0 10v4M3 12h4m10 0h4M8 8l-3-3m11 11 3 3M16 8l3-3M8 16l-3 3"/><circle cx="12" cy="12" r="5"/></svg>
        {{ __('auth_ui.admin_ai_title') }}
    </button>
</div>
<div class="admin-live-strip">
    <span class="inline-flex items-center gap-1.5"><span class="h-2 w-2 bg-emerald-200 rounded-full" id="admin-update-dot"></span><span id="admin-refresh-state" aria-live="polite">{{ __('auth_ui.dashboard_live') }}</span></span>
    <span>{{ __('auth_ui.dashboard_updated') }}: <time id="admin-updated" datetime="{{ $snapshot['updated_at'] }}">{{ \Illuminate\Support\Carbon::parse($snapshot['updated_at'])->format('d M Y, H:i:s T') }}</time></span>
    <span class="admin-feature-note">{{ __('auth_ui.dashboard_feature_note') }}</span>
</div>
<dl class="admin-kpis admin-guest-kpis">
    @foreach(['total'=>'dashboard_total','active'=>'dashboard_active','verified'=>'dashboard_verified','pending'=>'dashboard_pending'] as $key=>$label)
        <div class="admin-kpi {{ $key === 'pending' ? 'admin-kpi-urgent' : '' }}">
            <dt>{{ __('auth_ui.'.$label) }}</dt>
            <dd data-dashboard-number="{{ $key }}">{{ number_format($snapshot[$key]) }}</dd>
        </div>
    @endforeach
    <div class="admin-kpi">
        <dt><a href="{{ route('admin.users.index') }}#guest-browsers" style="color:inherit;text-decoration:underline;text-underline-offset:3px">{{ __('admin_analytics.guest_no_sign_in') }}</a></dt>
        <dd data-guest-count="no_sign_in">{{ $snapshot['guest_usage']['available'] ? number_format($snapshot['guest_usage']['no_sign_in']) : '—' }}</dd>
        <span style="font-size:.65rem;color:#e6f4ed">{{ __('admin_analytics.guest_scope_short') }}</span>
        @unless($snapshot['guest_usage']['tracking_enabled'])<span style="font-size:.65rem;color:#e6f4ed">{{ __('admin_analytics.guest_tracking_disabled') }}</span>@endunless
    </div>
</dl>

<div class="admin-analytics-grid admin-dense-grid">
    <section class="admin-panel admin-analytics-panel analytics-wide">
        <div class="flex flex-wrap justify-between items-start gap-2 mb-3">
            <div><h2 class="admin-panel-title">{{ __('auth_ui.dashboard_new_accounts') }}</h2><p class="admin-panel-subtitle">{{ __('auth_ui.dashboard_last_week') }}</p></div>
            <span class="text-2xl font-semibold text-primary-deep tabular-nums" data-chart-total="registrations">{{ number_format(collect($snapshot['registrations'])->sum('count')) }}</span>
        </div>
        <div class="chart-fill admin-chart-group">@include('admin.partials.daily-chart',['rows'=>$snapshot['registrations'],'chartKey'=>'registrations','labelKey'=>'dashboard_new_accounts'])</div>
    </section>

    <section class="admin-panel admin-analytics-panel analytics-narrow">
        <div class="flex flex-wrap justify-between items-center gap-2"><h2 class="admin-panel-title">{{ __('auth_ui.dashboard_roles') }}</h2><a class="admin-inline-link" href="{{ route('admin.users.index') }}">{{ __('auth_ui.dashboard_manage_users') }} →</a></div>
        @php
            $roleA = $snapshot['total'] ? ($snapshot['roles']['patient']/$snapshot['total']*100) : 0;
            $roleB = $snapshot['total'] ? (($snapshot['roles']['patient']+$snapshot['roles']['clinician'])/$snapshot['total']*100) : 0;
        @endphp
        <div class="chart-fill admin-chart-ring-center"><div class="admin-role-ring" id="admin-role-ring" data-empty="{{ $snapshot['total'] ? 'false' : 'true' }}" style="--role-a:{{ $roleA }}%;--role-b:{{ $roleB }}%" aria-hidden="true">
            <div class="admin-role-ring-content"><strong class="text-2xl tabular-nums" data-dashboard-number="total">{{ number_format($snapshot['total']) }}</strong><span class="text-xs text-ink-600">{{ __('auth_ui.dashboard_total') }}</span></div>
        </div>
        </div>
        <div class="admin-role-legend">
            @foreach(['patient'=>'account_patient_role','clinician'=>'account_clinician_role','super_admin'=>'account_admin_role'] as $role=>$key)
                <div><span><i class="admin-role-dot role-{{ $role }}"></i>{{ __('auth_ui.'.$key) }}</span><strong data-role-count="{{ $role }}">{{ number_format($snapshot['roles'][$role]) }}</strong></div>
            @endforeach
            <div class="border-t border-slate-100 pt-2 mt-1"><span>{{ __('auth_ui.dashboard_suspended') }}</span><strong data-dashboard-number="suspended">{{ number_format($snapshot['suspended']) }}</strong></div>
        </div>
    </section>

    <section class="admin-panel admin-analytics-panel analytics-medium">
        <div>
            <h2 class="admin-panel-title">{{ __('auth_ui.dashboard_verification_breakdown') }}</h2>
            <p class="admin-panel-subtitle">{{ __('auth_ui.account_clinician_verification') }}</p>
        </div>
        @php $verificationTotal = max(1, array_sum($snapshot['verification_counts'])); @endphp
        <div class="chart-fill admin-chart-funnel">
        @foreach(['verified'=>'account_status_verified','pending'=>'account_status_pending','needs_information'=>'account_status_needs_information','draft'=>'account_status_draft','other'=>'dashboard_other'] as $status=>$key)
            <div class="admin-verification-row" data-status="{{ $status }}">
                <span>{{ __('auth_ui.'.$key) }}</span><strong data-verification-count="{{ $status }}">{{ number_format($snapshot['verification_counts'][$status]) }}</strong>
                <div class="admin-role-track" aria-hidden="true"><span data-verification-bar="{{ $status }}" style="width:{{ $snapshot['verification_counts'][$status]/$verificationTotal*100 }}%"></span></div>
            </div>
        @endforeach
        </div>
        <a class="admin-inline-link mt-3 inline-flex items-center" href="{{ route('admin.verifications.index') }}">{{ __('auth_ui.dashboard_review_all') }} →</a>
    </section>

    <section class="admin-panel admin-analytics-panel analytics-audit">
        <div class="flex flex-wrap justify-between items-start gap-2 mb-3">
            <div><h2 class="admin-panel-title">{{ __('auth_ui.dashboard_audit_volume') }}</h2><p class="admin-panel-subtitle">{{ __('auth_ui.dashboard_last_week') }}</p></div>
            <span class="text-2xl font-semibold text-primary-deep tabular-nums" data-chart-total="audit_daily">{{ number_format(collect($snapshot['audit_daily'])->sum('count')) }}</span>
        </div>
        @php
            $auditMax = max(1, collect($snapshot['audit_daily'])->max('count'));
            $auditPoints = collect($snapshot['audit_daily'])->values()->map(fn($day,$i)=>[50+$i*100, 102-($day['count']/$auditMax)*85, $day])->all();
            $auditPolyline = collect($auditPoints)->map(fn($point)=>$point[0].','.$point[1])->implode(' ');
        @endphp
        <div class="chart-fill admin-chart-group"><svg class="admin-line-chart" data-audit-line viewBox="0 0 700 110" preserveAspectRatio="none" role="img" aria-label="{{ __('auth_ui.dashboard_audit_volume') }}: {{ collect($snapshot['audit_daily'])->map(fn($day)=>$day['date'].': '.$day['count'])->implode(', ') }}">
            <polygon data-audit-area points="50,102 {{ $auditPolyline }} 650,102" fill="#d8ede3" />
            <polyline data-audit-path points="{{ $auditPolyline }}" stroke="#287c69" stroke-width="2.1" fill="none" stroke-linecap="round" stroke-linejoin="round" vector-effect="non-scaling-stroke"/>
            <g data-audit-dots>@foreach($auditPoints as $point)<circle cx="{{ $point[0] }}" cy="{{ $point[1] }}" r="3.3" fill="#287c69"><title>{{ $point[2]['date'] }}: {{ $point[2]['count'] }}</title></circle>@endforeach</g>
        </svg>
        <div class="admin-chart-labels" data-daily-labels="audit_daily">@foreach($snapshot['audit_daily'] as $day)<span>{{ \Illuminate\Support\Carbon::parse($day['date'])->translatedFormat('D') }}<strong class="block text-primary-deep mt-0.5">{{ $day['count'] }}</strong></span>@endforeach</div>
        </div>
        <div class="admin-outcomes">
            @foreach($snapshot['audit_outcomes'] as $outcome=>$count)
                <div>{{ __('auth_ui.dashboard_outcome_'.$outcome) }}<strong data-audit-outcome="{{ $outcome }}">{{ number_format($count) }}</strong></div>
            @endforeach
        </div>
    </section>
    <section class="admin-panel admin-analytics-panel analytics-recent">
        <div class="flex justify-between items-center gap-3 mb-2"><h2 class="admin-panel-title">{{ __('auth_ui.dashboard_activity') }}</h2></div>
        @php $auditTotal=max(1,array_sum($snapshot['audit_outcomes'])); @endphp
        <div class="chart-fill admin-chart-group"><div class="admin-segment-track" aria-hidden="true">@foreach($snapshot['audit_outcomes'] as $outcome=>$count)<span class="admin-outcome-{{ $outcome }}" data-outcome-segment="{{ $outcome }}" style="width:{{ $count/$auditTotal*100 }}%"></span>@endforeach</div>
        <div class="admin-role-legend mb-2">
            @foreach($snapshot['audit_outcomes'] as $outcome=>$count)
                <div><span><i class="admin-role-dot admin-outcome-{{ $outcome }}"></i>{{ __('auth_ui.dashboard_outcome_'.$outcome) }}</span><strong data-audit-outcome="{{ $outcome }}">{{ $count }}</strong></div>
            @endforeach
        </div>
        </div>
        <div id="admin-events" class="border-t border-slate-100">
            @forelse(collect($snapshot['events'])->take(2) as $event)
                <div class="admin-event">
                    <div><span class="font-medium">{{ __('auth_ui.'.$event['category']) }}</span><time class="text-xs text-ink-600" datetime="{{ $event['at'] }}">{{ $event['at'] ? \Illuminate\Support\Carbon::parse($event['at'])->format('d M, H:i T') : '—' }}</time></div>
                    <span class="admin-event-status" data-outcome="{{ $event['outcome'] }}">{{ __('auth_ui.dashboard_outcome_'.$event['outcome']) }}</span>
                </div>
            @empty
                <p class="text-sm text-ink-600 py-5">{{ __('auth_ui.dashboard_empty') }}</p>
            @endforelse
        </div>
    </section>
    <section class="admin-panel admin-analytics-panel analytics-medium">
        <h2 class="admin-panel-title">{{ __('auth_ui.dashboard_email_coverage') }}</h2>
        @php $emailPercent=$snapshot['total'] ? round($snapshot['email_verification']['verified']/$snapshot['total']*100) : 0; @endphp
        <div class="chart-fill">
            <div class="admin-gauge" id="admin-email-gauge" style="--gauge-value:{{ $emailPercent }}%">
                <span id="admin-email-percent" class="admin-gauge-value">{{ $emailPercent }}%</span>
            </div>
        </div>
        <div class="flex justify-between gap-2 mt-4 text-xs"><span>{{ __('auth_ui.account_verified') }}</span><strong data-email-count="verified">{{ $snapshot['email_verification']['verified'] }}</strong></div>
        <div class="flex justify-between gap-2 mt-2 text-xs"><span>{{ __('auth_ui.account_unverified') }}</span><strong data-email-count="unverified">{{ $snapshot['email_verification']['unverified'] }}</strong></div>
    </section>
    <section class="admin-panel admin-analytics-panel analytics-medium">
        <h2 class="admin-panel-title">{{ __('auth_ui.dashboard_queue_age') }}</h2>
        @php $agingTotal=max(1,array_sum($snapshot['queue_aging'])); @endphp
        <div class="chart-fill">
        <div class="admin-segment-track">@foreach($snapshot['queue_aging'] as $key=>$count)<span class="admin-age-{{ $key }}" data-age-segment="{{ $key }}" style="width:{{ $count/$agingTotal*100 }}%"></span>@endforeach</div>
        <div class="space-y-2">
            @foreach(['recent'=>'dashboard_queue_recent','week'=>'dashboard_queue_week','older'=>'dashboard_queue_older'] as $key=>$label)
                <div class="admin-verification-row">
                    <span>{{ __('auth_ui.'.$label) }}</span><strong data-aging-count="{{ $key }}">{{ $snapshot['queue_aging'][$key] }}</strong>
                </div>
            @endforeach
        </div></div>
    </section>
    <section class="admin-panel admin-analytics-panel analytics-medium">
        <h2 class="admin-panel-title">{{ __('auth_ui.dashboard_priority') }}</h2>
        <div class="chart-fill admin-priority-group">
            @foreach(['overdue_reviews'=>'dashboard_review_due','expiring_credentials'=>'dashboard_expiring','recent_denied_failed'=>'dashboard_denied_failed'] as $key=>$label)
                <div class="admin-signal">
                    <span class="text-ink-700">{{ __('auth_ui.'.$label) }}</span>
                    <strong data-priority-count="{{ $key }}" data-attention="{{ $snapshot['priorities'][$key] > 0 ? 'true' : 'false' }}" >{{ $snapshot['priorities'][$key] }}</strong>
                </div>
            @endforeach
        </div>
    </section>
</div>

@include('admin.partials.assistant')
@endsection
@push('scripts')
<script>
(() => {
    const endpoint = @json(route('admin.overview.data'));
    const dict = @json(trans('auth_ui', [], app()->getLocale()));
    const locale = document.documentElement.lang;
    const state = document.getElementById('admin-refresh-state');
    const dot = document.getElementById('admin-update-dot');
    const stamp = document.getElementById('admin-updated');
    const events = document.getElementById('admin-events');
    let busy = false;
    const format = value => Number(value || 0).toLocaleString(locale);
    const date = value => value ? new Date(value).toLocaleString(locale,{dateStyle:'medium',timeStyle:'medium'}) : '—';
    const eventDate = value => value ? new Date(value).toLocaleString(locale,{month:'short',day:'numeric',hour:'2-digit',minute:'2-digit'}) : '—';
    function setHealthy(ok) {
        state.textContent = dict[ok ? 'dashboard_live' : 'dashboard_stale'];
        dot.classList.toggle('bg-emerald-200',ok);dot.classList.toggle('bg-amber-300',!ok);
    }
    function paintDaily(key, rows, labelKey) {
        if (!Array.isArray(rows)) return;
        const chart=document.querySelector('[data-daily-chart="'+key+'"]'), labels=document.querySelector('[data-daily-labels="'+key+'"]');
        const total=document.querySelector('[data-chart-total="'+key+'"]');
        const maxCount=Math.max(1,...rows.map(day=>Number(day.count||0)));
        total.textContent=format(rows.reduce((sum,day)=>sum+Number(day.count||0),0));
        chart.setAttribute('aria-label',dict[labelKey]+': '+rows.map(day=>day.date+': '+day.count).join(', '));
        chart.replaceChildren();labels.replaceChildren();
        for(const day of rows){
            const col=document.createElement('div');col.className='admin-chart-col';
            const value=document.createElement('span');value.className='admin-chart-value';value.textContent=format(day.count);
            const bar=document.createElement('span');bar.className='admin-chart-bar';bar.style.height=Math.max(2,Number(day.count||0)/maxCount*85)+'px';
            col.append(value,bar);chart.append(col);
            const label=document.createElement('span');label.textContent=new Date(day.date+'T12:00:00').toLocaleDateString(locale,{weekday:'short'});labels.append(label);
        }
    }
    function paintAudit(rows) {
        if(!Array.isArray(rows) || !rows.length)return;
        const svg=document.querySelector('[data-audit-line]');
        const maximum=Math.max(1,...rows.map(day=>Number(day.count||0)));
        const points=rows.map((day,i)=>[50+i*100,102-Number(day.count||0)/maximum*85,day]);
        const line=points.map(p=>p[0]+','+p[1]).join(' ');
        svg.querySelector('[data-audit-path]').setAttribute('points',line);
        svg.querySelector('[data-audit-area]').setAttribute('points',points[0][0]+',102 '+line+' '+points[points.length-1][0]+',102');
        const dots=svg.querySelector('[data-audit-dots]');dots.replaceChildren();
        const labels=document.querySelector('[data-daily-labels="audit_daily"]');labels.replaceChildren();
        for(const [x,y,day] of points){
            const dot=document.createElementNS('http://www.w3.org/2000/svg','circle');
            dot.setAttribute('cx',x);dot.setAttribute('cy',y);dot.setAttribute('r','3.3');dot.setAttribute('fill','#287c69');
            const title=document.createElementNS('http://www.w3.org/2000/svg','title');title.textContent=day.date+': '+day.count;dot.append(title);dots.append(dot);
            const label=document.createElement('span');label.textContent=new Date(day.date+'T12:00:00').toLocaleDateString(locale,{weekday:'short'});
            const count=document.createElement('strong');count.className='block text-primary-deep mt-0.5';count.textContent=format(day.count);label.append(count);labels.append(label);
        }
        document.querySelector('[data-chart-total="audit_daily"]').textContent=format(rows.reduce((sum,day)=>sum+Number(day.count||0),0));
        svg.setAttribute('aria-label',dict.dashboard_audit_volume+': '+rows.map(day=>day.date+': '+day.count).join(', '));
    }
    function paint(data) {
        document.querySelectorAll('[data-dashboard-number]').forEach(el=>el.textContent=format(data[el.dataset.dashboardNumber]));
        document.querySelectorAll('[data-guest-count]').forEach(el => el.textContent = data.guest_usage?.available ? format(data.guest_usage[el.dataset.guestCount]) : '—');
        document.querySelectorAll('[data-role-count]').forEach(el=>el.textContent=format(data.roles?.[el.dataset.roleCount]));
        const ring=document.getElementById('admin-role-ring'), total=Number(data.total||0);
        ring.dataset.empty=String(total===0);
        ring.style.setProperty('--role-a',(total ? Number(data.roles?.patient||0)/total*100 : 0)+'%');
        ring.style.setProperty('--role-b',(total ? (Number(data.roles?.patient||0)+Number(data.roles?.clinician||0))/total*100 : 0)+'%');
        const verification=data.verification_counts || {};
        const verificationTotal=Math.max(1,Object.values(verification).reduce((sum,val)=>sum+Number(val||0),0));
        document.querySelectorAll('[data-verification-count]').forEach(el=>el.textContent=format(verification[el.dataset.verificationCount]));
        document.querySelectorAll('[data-verification-bar]').forEach(el=>el.style.width=(Number(verification[el.dataset.verificationBar]||0)/verificationTotal*100)+'%');
        document.querySelectorAll('[data-audit-outcome]').forEach(el=>el.textContent=format(data.audit_outcomes?.[el.dataset.auditOutcome]));
        const email=data.email_verification || {};
        const emailPercent=total ? Math.round(Number(email.verified || 0)/total*100) : 0;
        document.getElementById('admin-email-percent').textContent=format(emailPercent)+'%';
        document.getElementById('admin-email-gauge').style.setProperty('--gauge-value',emailPercent+'%');
        document.querySelectorAll('[data-email-count]').forEach(el=>el.textContent=format(email[el.dataset.emailCount]));
        const ages=data.queue_aging || {};
        const ageTotal=Math.max(1,Object.values(ages).reduce((sum,val)=>sum+Number(val||0),0));
        document.querySelectorAll('[data-aging-count]').forEach(el=>el.textContent=format(ages[el.dataset.agingCount]));
        document.querySelectorAll('[data-age-segment]').forEach(el=>el.style.width=(Number(ages[el.dataset.ageSegment]||0)/ageTotal*100)+'%');
        document.querySelectorAll('[data-priority-count]').forEach(el=>{const count=Number(data.priorities?.[el.dataset.priorityCount]||0);el.textContent=format(count);el.dataset.attention=String(count>0);});
        const outcomeTotal=Math.max(1,Object.values(data.audit_outcomes||{}).reduce((sum,val)=>sum+Number(val||0),0));
        document.querySelectorAll('[data-outcome-segment]').forEach(el=>el.style.width=(Number(data.audit_outcomes?.[el.dataset.outcomeSegment]||0)/outcomeTotal*100)+'%');
        paintDaily('registrations',data.registrations,'dashboard_new_accounts');
        paintAudit(data.audit_daily);
        stamp.dateTime=data.updated_at;stamp.textContent=date(data.updated_at);
        events.replaceChildren();
        if(!data.events?.length){const p=document.createElement('p');p.className='text-sm text-ink-600 py-5';p.textContent=dict.dashboard_empty;events.append(p);}
        else for(const item of data.events.slice(0,2)){
            const row=document.createElement('div');row.className='admin-event';
            const detail=document.createElement('div');
            const label=document.createElement('span');label.className='font-medium';label.textContent=dict[item.category] || dict.dashboard_event_admin;
            const time=document.createElement('time');time.className='text-xs text-ink-600';time.dateTime=item.at || '';time.textContent=eventDate(item.at);
            detail.append(label,time);
            const badge=document.createElement('span');badge.className='admin-event-status';badge.dataset.outcome=item.outcome;badge.textContent=dict['dashboard_outcome_'+item.outcome] || dict.dashboard_outcome_info;
            row.append(detail,badge);events.append(row);
        }
    }
    async function refresh(){
        if(busy || document.hidden)return;
        busy=true;
        const controller=new AbortController();const timer=setTimeout(()=>controller.abort(),8000);
        try{
            const res=await fetch(endpoint,{headers:{Accept:'application/json'},credentials:'same-origin',cache:'no-store',signal:controller.signal});
            if(!res.ok)throw new Error('unavailable');
            paint(await res.json());setHealthy(true);
        }catch(_){setHealthy(false);}
        finally{clearTimeout(timer);busy=false;}
    }
    refresh();
    setInterval(refresh,15000);
    document.addEventListener('visibilitychange',()=>{if(!document.hidden)refresh();});
    document.addEventListener('DOMContentLoaded',()=>{
        if(stamp.dateTime)stamp.textContent=date(stamp.dateTime);
        events.querySelectorAll('time[datetime]').forEach(time=>time.textContent=eventDate(time.dateTime));
    });
})();
</script>
@endpush
