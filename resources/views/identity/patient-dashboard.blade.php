@extends('layouts.personal')
@section('title', __('patient_dashboard.title'))
@push('head')
<style>
.patient-dashboard{--pd-ink:#173e34;--pd-muted:#536f63;--pd-accent:#28765b;--pd-line:#dcece2;max-width:1480px;margin:0 auto;padding:12px 0 0;color:var(--pd-ink);min-width:0}
.patient-dashboard *{box-sizing:border-box}
.pd-top{display:flex;justify-content:space-between;align-items:flex-end;gap:18px;margin-bottom:19px;flex-wrap:wrap}
.pd-top h1{font-size:clamp(1.9rem,3vw,2.7rem);font-weight:650;line-height:1.16;letter-spacing:-.035em;margin:0;overflow-wrap:anywhere}
.pd-eyebrow{font-size:.79rem;font-weight:600;color:var(--pd-accent);margin:0 0 5px}
.pd-sub{font-size:.92rem;line-height:1.5;color:var(--pd-muted);margin:7px 0 0}
.pd-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:15px;align-items:stretch}
.pd-card{border:1px solid var(--pd-line);border-radius:18px;background:#fff;min-width:0;padding:19px;display:flex;flex-direction:column;gap:13px;box-shadow:0 3px 12px rgba(23,62,52,.035)}
.pd-card h2{font-size:1.11rem;line-height:1.38;font-weight:650;margin:0}
.pd-card p{font-size:.86rem;line-height:1.5;margin:0;color:var(--pd-muted)}
.pd-hero{grid-column:span 7;background:radial-gradient(ellipse at 92% 12%,rgba(131,197,157,.27),transparent 46%),#e8f4eb;border-color:#d2e8d8;min-height:243px;justify-content:center;position:relative;overflow:hidden}
.pd-hero h2{font-size:clamp(1.6rem,2.5vw,2.25rem);font-weight:650;letter-spacing:-.035em;line-height:1.18;max-width:32ch}
.pd-hero p{max-width:53ch}
.pd-cta{display:inline-flex;align-items:center;justify-content:center;gap:9px;border:1px solid #2b715c;background:#2b715c;color:#fff;font-size:.88rem;font-weight:600;text-decoration:none;padding:10px 16px;border-radius:11px;min-height:44px;align-self:flex-start;transition:background .15s ease}
.pd-cta:hover{background:#215a49}
.pd-secondary{background:transparent;color:var(--pd-accent);border-color:#c6dfd0}
.pd-secondary:hover{background:#eaf4ee}
.pd-metric-card{grid-column:span 5;justify-content:space-between}
.pd-metrics{display:grid;grid-template-columns:1fr 1fr;gap:13px}
.pd-stat{border-radius:13px;background:#f3f8f4;padding:15px;min-width:0}
.pd-stat strong{display:block;font-size:2.15rem;font-weight:650;line-height:1.2;letter-spacing:-.04em;font-variant-numeric:tabular-nums}
.pd-stat span{font-size:.8rem;color:#536f63;display:block;margin-top:6px;line-height:1.45}
.pd-scope{display:flex;align-items:flex-start;gap:7px;color:var(--pd-muted);font-size:.75rem;line-height:1.5}
.pd-scope svg{flex:none;margin-top:2px;color:#32765a}
.pd-chart-card{grid-column:span 8}
.pd-type-card{grid-column:span 4;justify-content:space-between}
.pd-chart-header{display:flex;justify-content:space-between;gap:12px;align-items:baseline;flex-wrap:wrap}
.pd-chip{display:inline-flex;font-size:.73rem;font-weight:600;padding:5px 9px;border-radius:7px;color:#37634f;background:#edf6ef}
.pd-chart{height:142px;display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:7px;border-bottom:1px solid #dbe9de;padding:5px 4px 0;background:repeating-linear-gradient(to top,transparent 0,transparent 34px,#edf4ef 35px,#edf4ef 36px)}
.pd-chart-col{display:flex;flex-direction:column;align-items:center;justify-content:flex-end;gap:5px;min-width:0}
.pd-bar{height:var(--pd-bar);min-height:4px;max-height:110px;width:min(58%,37px);background:#368769;border-radius:7px 7px 2px 2px}
.pd-bar[data-empty=true]{background:#d5e5d9}
.pd-chart-count{font-size:.77rem;font-weight:600;line-height:1.15;color:#315a45;overflow-wrap:anywhere}
.pd-chart-labels{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:7px;text-align:center;padding:0 4px;font-size:.7rem;color:#526c61}
.pd-types{display:grid;gap:14px}
.pd-type{display:grid;gap:6px}
.pd-type-head{display:flex;justify-content:space-between;font-size:.82rem;color:#294e40;align-items:baseline;gap:8px}
.pd-type-head strong{font-weight:650;font-variant-numeric:tabular-nums}
.pd-progress{height:8px;background:#e9f0ea;border-radius:9px;overflow:hidden}
.pd-progress span{display:block;height:100%;width:var(--pd-progress);border-radius:9px;background:var(--pd-color)}
.pd-tool{grid-column:span 4;text-decoration:none;color:var(--pd-ink);justify-content:space-between;transition:border-color .16s,background .16s}
.pd-tool:hover{border-color:#9ec3ac;background:#fbfefb}
.pd-icon{width:38px;height:38px;display:grid;place-items:center;border-radius:10px;color:#2b7256;background:#ebf5ed;flex:none}
.pd-tool-head{display:flex;align-items:center;gap:10px}
.pd-tool-footer{display:flex;align-items:center;gap:5px;color:var(--pd-accent);font-size:.8rem;font-weight:600;margin-top:3px}
.patient-dashboard:dir(rtl) .pd-tool-footer svg,.patient-dashboard:dir(rtl) .pd-cta svg{transform:rotate(180deg)}
.pd-safety{display:flex;align-items:flex-start;gap:10px;font-size:.82rem;line-height:1.55;padding:13px 15px;background:#f6f8f5;border:1px solid #e1e9e1;border-radius:12px;color:#52675b;margin-top:15px}
.pd-safety svg{flex:none;color:#42735d;margin-top:2px}
.pd-clinician{grid-column:1/-1;flex-direction:row;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
.patient-dashboard a:focus-visible{outline:3px solid #548d73;outline-offset:3px}
@media(min-width:1101px){.patient-dashboard{padding-top:5px}.pd-top{margin-bottom:13px}.pd-top h1{font-size:clamp(1.9rem,2.7vw,2.45rem)}.pd-grid{gap:12px}.pd-card{padding:15px;gap:10px}.pd-hero{min-height:208px}.pd-hero h2{font-size:clamp(1.65rem,2.15vw,2rem);max-width:43ch}.pd-hero p{max-width:70ch}.pd-chart{height:114px}.pd-bar{max-height:92px}.pd-stat{padding:12px}.pd-type-card{gap:9px}.pd-types{gap:9px}.pd-tool{gap:9px}.pd-icon{width:34px;height:34px}.pd-safety{margin-top:12px;padding:10px 12px}}
@media(min-width:1101px) and (max-height:790px){.pd-card{padding:12px;gap:8px}.pd-hero{min-height:175px}.pd-hero h2{font-size:1.65rem}.pd-top h1{font-size:1.85rem}.pd-top{margin-bottom:10px}.pd-chart{height:90px}.pd-bar{max-height:70px}.pd-card p{font-size:.8rem}.pd-stat strong{font-size:1.7rem}.pd-stat{padding:10px}.pd-icon{width:31px;height:31px}.pd-types{gap:7px}.pd-safety{margin-top:10px;padding:8px 10px}}
@media(max-width:1100px){.patient-dashboard{padding:8px 0 0}.pd-grid{gap:12px}.pd-card{padding:16px}.pd-hero{min-height:220px}.pd-chart{height:122px}.pd-bar{max-height:92px}}
@media(max-width:767px){.patient-dashboard{padding:8px 0 0}.pd-grid{grid-template-columns:minmax(0,1fr);gap:12px}.pd-grid>*{grid-column:auto}.pd-top{margin-bottom:14px}.pd-hero{min-height:0;padding:18px 16px;gap:12px}.pd-cta{min-height:44px}.pd-metric-card{gap:12px}.pd-stat{padding:12px}.pd-stat strong{font-size:1.8rem}.pd-chart{height:128px}.pd-bar{max-height:94px}.pd-chart-labels{font-size:.72rem;gap:3px}.pd-chart-card{gap:11px}.pd-tool{min-height:128px}}
@media(prefers-reduced-motion:reduce){.patient-dashboard *{transition:none!important}}
</style>
@endpush

@section('content')
@php
    $total = max(0,(int)($overview['total'] ?? 0));
    $recent = max(0,(int)($overview['recent_count'] ?? 0));
    $daily = $overview['daily'] ?? [];
    $maximum = max(1, collect($daily)->max('count') ?? 0);
    $types = $overview['types'] ?? [];
    $kindSpecs = ['medi_check'=>['MediCheck','#368769'], 'medi_facts'=>['MediFacts','#77aa8f'], 'medi_combo'=>['MediCombo','#a7bf8d']];
    $kindTotal = max(1,array_sum(array_map('intval', $types)));
@endphp
<div class="patient-dashboard" aria-labelledby="patient-dashboard-title">
    <div class="pd-top">
        <div>
            <p class="pd-eyebrow">{{ __('patient_dashboard.label') }}</p>
            <h1 id="patient-dashboard-title">{{ __('patient_dashboard.greeting', ['name'=>$user->name ?: __('auth_ui.account_patient_role')]) }}</h1>
            <p class="pd-sub">{{ __('patient_dashboard.subtitle') }}</p>
        </div>
        <a class="pd-cta pd-secondary" href="{{ route('account.settings') }}">{{ __('patient_dashboard.settings') }}</a>
    </div>

    @if($user->isPatient())
        @php $profileComplete = !empty($healthPersonalization) && ($healthPersonalization->preferences['profile_complete']??false); @endphp
        <div class="pd-health-profile" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:13px 16px;margin-bottom:12px;background:#e6f2e8;border:1px solid #d4e6d8;border-radius:12px">
            <div><strong style="font-size:.92rem;color:#275e46">{{ __('patient_personalization.title') }}</strong><p style="font-size:.8rem;color:#4f725c;margin:3px 0 0">{{ $profileComplete ? __('patient_personalization.profile_saved') : __('patient_personalization.profile_missing') }}</p></div>
            <a class="pd-cta pd-secondary" href="{{ route('patient.preferences.show') }}">{{ $profileComplete ? __('patient_personalization.manage') : __('patient_personalization.complete') }}</a>
        </div>
    @endif
    <div class="pd-grid">
        <section class="pd-card pd-hero">
            <span class="pd-eyebrow">{{ __('patient_dashboard.start_label') }}</span>
            <h2>{{ __('patient_dashboard.hero_title') }}</h2>
            <p>{{ __('patient_dashboard.hero_desc') }}</p>
            <a class="pd-cta" href="{{ route('home') }}">{{ __('patient_dashboard.ask') }} <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></a>
        </section>
        <section class="pd-card pd-metric-card">
            <div>
                <h2>{{ __('patient_dashboard.activity_title') }}</h2>
                <p>{{ __('patient_dashboard.activity_desc') }}</p>
            </div>
            <div class="pd-metrics">
                <div class="pd-stat"><strong>{{ number_format($total) }}</strong><span>{{ __('patient_dashboard.completed') }}</span></div>
                <div class="pd-stat"><strong>{{ number_format($recent) }}</strong><span>{{ __('patient_dashboard.last_week') }}</span></div>
            </div>
            <div class="pd-scope">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 018 0v3"/></svg>
                <span>{{ __('patient_dashboard.session_scope') }}</span>
            </div>
        </section>
        <section class="pd-card pd-chart-card">
            <div class="pd-chart-header">
                <h2>{{ __('patient_dashboard.activity_chart') }}</h2><span class="pd-chip">{{ __('patient_dashboard.seven_days') }}</span>
            </div>
            <p>{{ $total ? __('patient_dashboard.chart_desc') : __('patient_dashboard.empty_activity') }}</p>
            <div class="pd-chart" aria-label="{{ __('patient_dashboard.activity_chart') }}">
                @foreach($daily as $point)
                    @php $count=max(0,(int)($point['count'] ?? 0)); @endphp
                    <div class="pd-chart-col" aria-label="{{ $point['date'] }}: {{ $count }}">
                        <span class="pd-chart-count">{{ number_format($count) }}</span>
                        <span class="pd-bar" style="--pd-bar:{{ $count ? max(5,($count/$maximum)*108) : 4 }}px" data-empty="{{ $count ? 'false' : 'true' }}" aria-hidden="true"></span>
                    </div>
                @endforeach
            </div>
            <div class="pd-chart-labels" aria-hidden="true">
                @foreach($daily as $point)<span>{{ \Illuminate\Support\Carbon::parse($point['date'])->locale(app()->getLocale())->translatedFormat('D') }}</span>@endforeach
            </div>
        </section>
        <section class="pd-card pd-type-card">
            <div>
                <h2>{{ __('patient_dashboard.tools_used') }}</h2>
                <p>{{ __('patient_dashboard.tools_desc') }}</p>
            </div>
            <div class="pd-types">
                @foreach($kindSpecs as $key => [$label,$color])
                    @php $value=max(0,(int)($types[$key] ?? 0)); @endphp
                    <div class="pd-type">
                        <div class="pd-type-head"><span>{{ $label }}</span><strong>{{ number_format($value) }}</strong></div>
                        <div class="pd-progress" aria-hidden="true"><span style="--pd-progress:{{ min(100,$value/$kindTotal*100) }}%;--pd-color:{{ $color }}"></span></div>
                    </div>
                @endforeach
            </div>
            <p>{{ __('patient_dashboard.type_note') }}</p>
        </section>

        <a class="pd-card pd-tool" href="{{ route('home') }}">
            <div class="pd-tool-head"><span class="pd-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16v13H9l-5 4V4zM8 9h8m-4-4v8"/></svg></span><h2>{{ __('patient_dashboard.health_questions') }}</h2></div>
            <p>{{ __('patient_dashboard.health_questions_desc') }}</p>
            <span class="pd-tool-footer">{{ __('patient_dashboard.open_tool') }} <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
        </a>
        <a class="pd-card pd-tool" href="{{ route('drugs.search') }}">
            <div class="pd-tool-head"><span class="pd-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 19 14-14a4.24 4.24 0 00-6-6L-1 13a4.24 4.24 0 006 6z" transform="translate(3 3) scale(.8)"/><path d="m9 9 6 6"/></svg></span><h2>{{ __('patient_dashboard.medicines') }}</h2></div>
            <p>{{ __('patient_dashboard.medicines_desc') }}</p>
            <span class="pd-tool-footer">{{ __('patient_dashboard.open_tool') }} <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
        </a>
        <a class="pd-card pd-tool" href="{{ route('facilities.index') }}">
            <div class="pd-tool-head"><span class="pd-icon"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 9c0 6-8 12-8 12S4 15 4 9a8 8 0 1116 0z"/><path d="M12 6v6m-3-3h6"/></svg></span><h2>{{ __('patient_dashboard.facilities') }}</h2></div>
            <p>{{ __('patient_dashboard.facilities_desc') }}</p>
            <span class="pd-tool-footer">{{ __('patient_dashboard.open_tool') }} <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg></span>
        </a>
        @if($profile || $user->onboarding_intent === 'clinician')
            <section class="pd-card pd-clinician">
                <div><h2>{{ __('auth_ui.account_clinician_verification') }}</h2><p>{{ __('patient_dashboard.clinician_notice') }}</p>
                    @if($profile)<span class="pd-chip">{{ __('auth_ui.account_status_'.$profile->verification_status) }}</span>@endif
                </div>
                <a class="pd-cta pd-secondary" href="{{ route('clinician.apply.show') }}">{{ $profile ? __('auth_ui.account_view_application') : __('auth_ui.account_apply_clinician') }}</a>
            </section>
        @endif
    </div>
    @include('partials.billing-summary-strip')
    <div class="pd-safety">
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg>
        <span>{{ __('patient_dashboard.safety') }}</span>
    </div>
</div>
@endsection
