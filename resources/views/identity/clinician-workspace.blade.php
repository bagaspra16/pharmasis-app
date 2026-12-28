@extends('layouts.personal')

@section('title', __('clinician_dashboard.title'))

@push('head')
<style>
.clinician-workspace{--cw-ink:#173c33;--cw-muted:#58736a;--cw-line:#e1eae4;--cw-accent:#2e765f;color:var(--cw-ink);display:grid;gap:16px;min-width:0}
.cw-hero{background:linear-gradient(120deg,#e4f1e9,#f5faf6);border:1px solid #d9e8de;border-radius:20px;padding:23px;display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:16px}
.cw-kicker{font-size:.76rem;font-weight:650;color:var(--cw-accent);margin:0 0 5px}
.cw-hero h1{font-size:clamp(1.65rem,3vw,2.35rem);font-weight:650;letter-spacing:-.045em;line-height:1.1;margin:0;overflow-wrap:anywhere}
.cw-subtitle{font-size:.89rem;color:var(--cw-muted);margin:8px 0 0;line-height:1.55;max-width:720px}
.cw-badge{display:inline-flex;align-items:center;gap:7px;padding:8px 11px;background:#fff;color:#275b45;border:1px solid #cfe4d4;border-radius:100px;font-size:.75rem;font-weight:650;text-align:center}
.cw-badge svg{width:16px;height:16px;flex-shrink:0}.cw-badge-wrap{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:7px}.cw-badge.synthetic{background:#fff4d9;border-color:#f1dca5;color:#705218}
.cw-label{font-size:.75rem;line-height:1.4;color:var(--cw-muted);font-weight:600}
.cw-grid{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(0,1fr);gap:14px}
.cw-card{border:1px solid var(--cw-line);background:rgba(255,255,255,.97);border-radius:18px;min-width:0;padding:18px}
.cw-card h2{font-size:1rem;font-weight:650;line-height:1.35;margin:0;letter-spacing:-.015em}.cw-card p{font-size:.82rem;line-height:1.53;color:var(--cw-muted);margin:6px 0 0}
.cw-card-header{display:flex;align-items:flex-start;justify-content:space-between;gap:10px;margin-bottom:13px}.cw-text-link{font-size:.77rem;font-weight:650;color:#25664f;text-underline-offset:3px;white-space:normal}
.cw-metrics{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));border:1px solid var(--cw-line);border-radius:12px;overflow:hidden;background:#f5f9f5}
.cw-metric{padding:12px 13px;min-width:0}.cw-metric+ .cw-metric{border-inline-start:1px solid var(--cw-line)}.cw-number{display:block;color:#225c47;font-size:1.65rem;font-weight:650;line-height:1.15;font-variant-numeric:tabular-nums;margin-top:3px}
.cw-chart{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:10px;align-items:end;margin-top:14px}
.cw-column{min-width:0;display:flex;align-items:center;flex-direction:column;gap:5px}.cw-chart-track{height:83px;width:100%;max-width:37px;border-radius:6px;background:#edf5ee;display:flex;flex-direction:column;justify-content:flex-end;overflow:hidden}.cw-chart-fill{display:block;background:#4c9a79;border-radius:6px 6px 2px 2px;width:100%;min-height:2px}.cw-column-count{font-size:.73rem;font-variant-numeric:tabular-nums;font-weight:650;color:#366b55}.cw-day{font-size:.69rem;color:var(--cw-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
.cw-breakdown{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:8px;margin-top:14px}.cw-breakdown-item{display:flex;justify-content:space-between;align-items:center;gap:6px;padding:8px 9px;border:1px solid var(--cw-line);border-radius:10px;font-size:.77rem}.cw-breakdown-item strong{font-variant-numeric:tabular-nums;font-size:.88rem}
.cw-empty{background:#f3f7f3;border-radius:9px;padding:8px 10px;font-size:.78rem!important;margin-top:10px!important}
.cw-dl{display:grid;gap:0;margin:0}.cw-dl div{display:flex;justify-content:space-between;align-items:start;gap:10px;padding:10px 0;border-bottom:1px solid var(--cw-line);min-width:0}.cw-dl div:last-child{border:0}.cw-dl dt{font-size:.78rem;color:var(--cw-muted);flex:1}.cw-dl dd{font-size:.82rem;font-weight:600;text-align:end;max-width:62%;margin:0;overflow-wrap:anywhere}
.cw-tools{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}.cw-tool{display:flex;flex-direction:column;gap:8px;min-width:0;text-decoration:none!important;border:1px solid var(--cw-line);border-radius:15px;padding:14px 16px;background:#fff;color:var(--cw-ink);transition:background .18s,border-color .18s}.cw-tool:hover{background:#f6faf6;border-color:#a9d1b7}.cw-tool:focus-visible,.cw-text-link:focus-visible{outline:2px solid #418b69;outline-offset:3px}.cw-tool-icon{display:grid;place-items:center;background:#e8f3eb;border-radius:10px;color:#2c6f53;width:35px;height:35px}.cw-tool-icon svg{width:20px;height:20px}.cw-tool strong{font-size:.89rem;line-height:1.35}.cw-tool span:not(.cw-tool-icon){font-size:.77rem;color:var(--cw-muted);line-height:1.4}
.cw-section-header{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0 0 9px}.cw-section-header h2{font-size:1rem;font-weight:650;margin:0}
.cw-safety{border:1px solid #d9e7dc;border-radius:12px;background:#edf5ee;padding:11px 14px;display:flex;align-items:flex-start;gap:10px}.cw-safety svg{width:20px;height:20px;flex:none;color:#397b57;margin-top:2px}.cw-safety p{font-size:.8rem;color:#355e49;line-height:1.5;margin:0}.cw-safety strong{font-weight:700}
@media(min-width:1050px) and (max-height:820px){.clinician-workspace{gap:10px}.cw-hero{padding:15px 18px}.cw-card{padding:13px 15px}.cw-card-header{margin-bottom:9px}.cw-chart{margin-top:8px}.cw-chart-track{height:62px}.cw-metric{padding:8px 10px}.cw-number{font-size:1.45rem}.cw-dl div{padding:7px 0}.cw-tool{padding:11px 13px}.cw-tools{gap:8px}}
@media(max-width:900px){.cw-grid{grid-template-columns:1fr}.cw-tools{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:540px){.clinician-workspace{gap:11px}.cw-hero{grid-template-columns:minmax(0,1fr);padding:16px;gap:11px}.cw-badge-wrap{justify-content:flex-start}.cw-card{padding:14px}.cw-tools{gap:8px}.cw-tool{padding:11px;gap:6px}.cw-tool strong{font-size:.82rem}.cw-tool span:not(.cw-tool-icon){font-size:.72rem}.cw-metrics{grid-template-columns:repeat(3,minmax(0,1fr))}.cw-metric{padding:8px}.cw-metric .cw-label{font-size:.67rem}.cw-number{font-size:1.35rem}.cw-chart{gap:5px}.cw-day{font-size:.62rem}.cw-chart-track{height:69px;max-width:25px}.cw-breakdown{gap:5px}.cw-breakdown-item{flex-direction:column;align-items:start;padding:7px;font-size:.68rem}.cw-dl dt,.cw-dl dd{font-size:.75rem}.cw-card-header{flex-wrap:wrap}}
@media(prefers-reduced-motion:reduce){.cw-tool{transition:none}}
</style>
@endpush

@section('content')
@php
    $daily = $overview['daily'] ?? [];
    $maxDaily = max([1, ...array_map(fn($row) => (int) ($row['count'] ?? 0), $daily)]);
    $types = $overview['types'] ?? [];
    $perspectives = $overview['perspectives'] ?? [];
    $formatDate = fn($date) => $date ? $date->locale(app()->getLocale())->translatedFormat('d M Y') : __('clinician_dashboard.not_set');
    $profession = __('clinician_dashboard.profession_' . $profile->profession);
    if ($profession === 'clinician_dashboard.profession_' . $profile->profession) $profession = config('pharmasis_identity.professions.' . $profile->profession, $profile->profession);
    $tools = [
        ['route' => 'home', 'label' => 'screening', 'icon' => 'M3 12h4l3-7 4 14 3-7h4'],
        ['route' => 'drugs.search', 'label' => 'drug_directory', 'icon' => 'M8 3h8v3h3v15H5V6h3z M9 11h6m-6 4h6'],
        ['route' => 'interactions.index', 'label' => 'interactions', 'icon' => 'M9 7 4 12l5 5m6-10 5 5-5 5M12 4v16'],
        ['route' => 'facilities.index', 'label' => 'facilities', 'icon' => 'M12 22s7-6 7-13a7 7 0 0 0-14 0c0 7 7 13 7 13Zm0-16v6m-3-3h6'],
        ['route' => 'account.settings', 'label' => 'settings', 'icon' => 'M4 6h16M4 12h16M4 18h16M8 3v6M16 9v6M8 15v6'],
        ['route' => 'clinician.apply.show', 'label' => 'credential', 'icon' => 'M5 3h14v18H5z M9 8h6m-6 4h6m-6 4h4'],
    ];
@endphp
<div class="clinician-workspace" data-clinician-dashboard>
    <header class="cw-hero">
        <div>
            <p class="cw-kicker">{{ __('clinician_dashboard.kicker') }}</p>
            <h1>{{ __('clinician_dashboard.title') }}</h1>
            <p class="cw-subtitle">{{ $profile->legal_name }} · {{ $profession }}@if($profile->specialization) · {{ $profile->specialization }}@endif<br>{{ __('clinician_dashboard.intro') }}</p>
        </div>
        <div class="cw-badge-wrap">
            <span class="cw-badge"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m12 2 8 4v6c0 6-8 10-8 10S4 18 4 12V6l8-4Z"/><path d="m8 12 3 3 5-6"/></svg>{{ __('clinician_dashboard.verified') }}</span>
            @if($profile->is_synthetic)<span class="cw-badge synthetic">{{ __('clinician_dashboard.synthetic') }}</span>@endif
        </div>
    </header>
    <div class="cw-grid">
        <section class="cw-card" aria-labelledby="cw-activity-heading">
            <div class="cw-card-header"><div><h2 id="cw-activity-heading">{{ __('clinician_dashboard.activity') }}</h2><p>{{ __('clinician_dashboard.activity_note') }}</p></div></div>
            <div class="cw-metrics">
                <div class="cw-metric"><span class="cw-label">{{ __('clinician_dashboard.records') }}</span><strong class="cw-number">{{ number_format((int)($overview['total'] ?? 0)) }}</strong></div>
                <div class="cw-metric"><span class="cw-label">{{ __('clinician_dashboard.clinical_view') }}</span><strong class="cw-number">{{ number_format((int)($perspectives['doctor'] ?? 0)) }}</strong></div>
                <div class="cw-metric"><span class="cw-label">{{ __('clinician_dashboard.patient_view') }}</span><strong class="cw-number">{{ number_format((int)($perspectives['patient'] ?? 0)) }}</strong></div>
            </div>
            @if(count($daily))
                <div class="cw-chart" role="img" aria-label="{{ __('clinician_dashboard.chart_label') }}">
                    @foreach($daily as $day)
                        @php $count=(int)($day['count'] ?? 0); $date=\Carbon\Carbon::parse($day['date'])->locale(app()->getLocale()); @endphp
                        <div class="cw-column" title="{{ $date->translatedFormat('d M Y') }} · {{ $count }}"><span class="cw-column-count">{{ $count }}</span><span class="cw-chart-track"><span class="cw-chart-fill" style="height:{{ $count ? max(3,round(100*$count/$maxDaily)) : 0 }}%;opacity:{{ $count ? 1 : 0 }}"></span></span><span class="cw-day">{{ $date->translatedFormat('D') }}</span></div>
                    @endforeach
                </div>
            @endif
            <div class="cw-breakdown">
                @foreach(['medi_check'=>'MediCheck','medi_facts'=>'MediFacts','medi_combo'=>'MediCombo'] as $key=>$label)
                    <div class="cw-breakdown-item"><span>{{ $label }}</span><strong>{{ number_format((int)($types[$key] ?? 0)) }}</strong></div>
                @endforeach
            </div>
            @if((int)($overview['total'] ?? 0)===0)<p class="cw-empty">{{ __('clinician_dashboard.empty') }}</p>@endif
        </section>
        <section class="cw-card" aria-labelledby="cw-credential-heading">
            <div class="cw-card-header"><div><h2 id="cw-credential-heading">{{ __('clinician_dashboard.credential_profile') }}</h2><p>{{ __('clinician_dashboard.credential_note') }}</p></div><a class="cw-text-link" href="{{ route('clinician.apply.show') }}">{{ __('clinician_dashboard.view_credentials') }}</a></div>
            <dl class="cw-dl">
                <div><dt>{{ __('clinician_dashboard.profession') }}</dt><dd>{{ $profession }}</dd></div>
                <div><dt>{{ __('clinician_dashboard.specialization') }}</dt><dd>{{ $profile->specialization ?: __('clinician_dashboard.not_set') }}</dd></div>
                <div><dt>{{ __('clinician_dashboard.jurisdiction') }}</dt><dd>{{ config('pharmasis_identity.jurisdictions.'.$profile->jurisdiction.'.label',$profile->jurisdiction) }}</dd></div>
                <div><dt>{{ __('clinician_dashboard.practice_scope') }}</dt><dd>{{ $profile->sip_scope ?: __('clinician_dashboard.not_set') }}</dd></div>
                <div><dt>{{ __('clinician_dashboard.review_due') }}</dt><dd>{{ $formatDate($profile->review_due_at) }}</dd></div>
                <div><dt>{{ __('clinician_dashboard.practice_expiry') }}</dt><dd>{{ $formatDate($profile->sip_expires_at) }}</dd></div>
                <div><dt>{{ __('clinician_dashboard.registration_expiry') }}</dt><dd>{{ $profile->str_is_lifetime ? __('clinician_dashboard.lifetime') : $formatDate($profile->str_expires_at) }}</dd></div>
            </dl>
        </section>
    </div>
    <section aria-labelledby="cw-tools-heading">
        <div class="cw-section-header"><h2 id="cw-tools-heading">{{ __('clinician_dashboard.tools') }}</h2></div>
        <div class="cw-tools">
            @foreach($tools as $tool)
                <a class="cw-tool" href="{{ route($tool['route']) }}"><span class="cw-tool-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $tool['icon'] }}"/></svg></span><strong>{{ __('clinician_dashboard.'.$tool['label']) }}</strong><span>{{ __('clinician_dashboard.'.$tool['label'].'_desc') }}</span></a>
            @endforeach
        </div>
    </section>
    @include('partials.billing-summary-strip')
    <aside class="cw-safety"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m12 2 8 4v6c0 6-8 10-8 10S4 18 4 12V6l8-4Z"/><path d="M12 8v5m0 3h.01"/></svg><p><strong>{{ __('clinician_dashboard.safety_title') }}</strong> {{ __('clinician_dashboard.safety_note') }}</p></aside>
</div>
@endsection
