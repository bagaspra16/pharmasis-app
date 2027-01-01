@extends('layouts.app')
@section('title', $drug->name)
@section('meta_description', 'Medicine reference for '.$drug->name)

@push('head')
<style>
.drug-reference{max-width:1152px;margin:auto;padding:104px 24px 64px;color:#233c3b;overflow-wrap:anywhere}
.drug-reference a{color:#155e55;text-underline-offset:3px}
.drug-reference a:hover{text-decoration:underline}
.drug-reference :focus-visible{outline:2px solid #16675b;outline-offset:4px}
.drug-reference [hidden]{display:none!important}
.drug-reference .ref-eyebrow{font-size:11px;font-weight:650;letter-spacing:.16em;text-transform:uppercase;color:#215d53}
.drug-reference .ref-title{font-family:"Instrument Serif",Georgia,serif;font-size:clamp(2.6rem,6vw,4.5rem);line-height:1.04;font-weight:400;margin:12px 0 16px;color:#173b37}
.drug-reference .ref-heading{font-family:"Instrument Serif",Georgia,serif;font-weight:400;font-size:1.8rem;line-height:1.15;color:#21443e}
.drug-reference .ref-breadcrumb{display:flex;gap:8px;flex-wrap:wrap;font-size:13px;margin-bottom:24px}
.drug-reference .ref-header{padding:0 0 26px;border-bottom:1px solid #dbe7e3;margin-bottom:28px}
.drug-reference .ref-meta{display:flex;gap:10px 24px;flex-wrap:wrap;font-size:14px;color:#526864}
.drug-reference .ref-actions{display:flex;flex-wrap:wrap;gap:14px;align-items:center;margin-top:22px}
.drug-reference .ref-control{border:1px solid #c7d8d2;border-radius:8px;padding:10px 14px;min-height:44px;background:#fff;color:#214a42;font-size:13px;font-weight:600}
.drug-reference .ref-control:hover{background:#f0f7f4}
.drug-reference .ref-control:disabled{opacity:.55}
.drug-reference .ref-note{border-inline-start:2px solid #bd9657;padding:10px 14px;background:#fbf9f2;color:#65542f;font-size:13px;line-height:1.6;margin-top:18px}
.drug-reference .ref-workspace{display:grid;grid-template-columns:minmax(0,1fr) minmax(230px,290px);gap:36px;align-items:start}
.drug-reference .ref-sheet{min-width:0;background:rgba(255,255,255,.86);border:1px solid #d9e7e1;border-radius:16px;box-shadow:0 12px 32px rgba(26,68,57,.035);overflow:hidden}
.drug-reference .ref-section{scroll-margin-top:92px}
.drug-reference .ref-section+.ref-section{border-top:1px solid #dfebe5}
.drug-reference summary{display:flex;align-items:center;justify-content:space-between;gap:12px;cursor:pointer;list-style:none;padding:20px 24px;min-height:60px}
.drug-reference summary::-webkit-details-marker{display:none}
.drug-reference summary:after{content:"";width:9px;height:9px;border-right:1.5px solid #48685f;border-bottom:1.5px solid #48685f;transform:rotate(45deg);flex:none;transition:transform .18s}
.drug-reference details[open]>summary:after{transform:rotate(225deg)}
.drug-reference summary:hover{background:#f6faf8}
.drug-reference .ref-body{padding:0 24px 24px}
.drug-reference .ref-status{font-size:12px;color:#526864;line-height:1.5}
.drug-reference .ref-text{font-size:15px;line-height:1.85;white-space:pre-wrap;color:#293f3a;overflow-wrap:anywhere}
.drug-reference .ref-ai-label{font-size:12px;font-weight:600;color:#215d53;margin-bottom:12px}
.drug-reference .ref-original{margin-top:12px}
.drug-reference .ref-original summary{padding:8px 0;min-height:44px;font-size:13px;color:#235d52;justify-content:flex-start}
.drug-reference .ref-sidebar{position:sticky;top:100px;min-width:0}
.drug-reference .ref-sidebar h2{margin:0 0 12px}
.drug-reference .ref-data div{display:grid;grid-template-columns:minmax(70px,1fr) minmax(0,1.4fr);gap:10px;padding:11px 0;border-bottom:1px solid #dfe9e5;font-size:13px;line-height:1.5}
.drug-reference .ref-data dt{color:#5c6e69}
.drug-reference .ref-data dd{margin:0;text-align:end;font-weight:500}
.drug-reference .ref-links{margin:24px 0 0;list-style:none;padding:0}
.drug-reference .ref-links a{display:block;padding:9px 0;font-size:14px}
.drug-reference .ref-check label{display:flex;gap:10px;align-items:flex-start;margin:12px 0;font-size:14px;line-height:1.7}
.drug-reference .ref-check input{margin-top:5px;accent-color:#186459}
.drug-reference .ref-chevron-link{font-size:13px;text-decoration:underline}
@media(max-width:900px){.drug-reference{padding:96px 18px 48px}.drug-reference .ref-workspace{grid-template-columns:minmax(0,1fr);gap:28px}.drug-reference .ref-sidebar{position:static}}
@media(max-width:480px){.drug-reference{padding:88px 16px 44px}.drug-reference summary{padding:17px 16px}.drug-reference .ref-heading{font-size:1.55rem}.drug-reference .ref-body{padding:0 16px 20px}.drug-reference .ref-text{font-size:14px;line-height:1.8}.drug-reference .ref-meta{gap:8px 14px}}
@media(prefers-reduced-motion:reduce){.drug-reference summary:after{transition:none}}
</style>
@endpush

@section('content')
@php
    $refCopy = config('pharmasis_drug_reference');
    $locale = app()->getLocale();
    $t = fn($key) => $refCopy[$locale][$key] ?? $refCopy['en'][$key];
    $node = fn($key) => '<span data-ref-copy="'.e($key).'">'.e($t($key)).'</span>';
    $sections = [
        'uses'=>[$t('uses'), \App\Models\Drug::cleanField($drug->uses)],
        'warnings'=>[$t('warnings'), \App\Models\Drug::cleanField($drug->warnings)],
        'dosage'=>[$t('dosage'), \App\Models\Drug::cleanField($drug->dosage)],
        'side_effects'=>[$t('side_effects'), \App\Models\Drug::cleanField($drug->side_effects)],
        'interactions'=>[$t('interactions'), \App\Models\Drug::cleanField($drug->interactions)],
    ];
    $sections = array_filter($sections, fn($s)=>trim((string)$s[1]) !== '');
    $beforeItems = \App\Models\Drug::cleanBeforeTaking($drug->before_taking);
    $labelDate = !empty($fdaMode) ? $drug->updated_at_label : null;
    $riskLevel = $drug->risk_level;
    $riskNames = ['minor'=>$t('minor'),'moderate'=>$t('moderate'),'major'=>$t('major'),'unknown'=>$t('unknown')];
    $payload = ['id'=>(string)$drug->id,'name'=>$drug->name,'sections'=>array_map(fn($s)=>$s[1],$sections)];
    if (count($beforeItems)) $payload['sections']['before_taking'] = array_values($beforeItems);
@endphp
<div class="drug-reference" id="drug-reference">
    <nav class="ref-breadcrumb" aria-label="{{ $t('contents') }}" data-ref-aria="contents">
        <a href="{{ route('home') }}">{!! $node('home') !!}</a><span aria-hidden="true">/</span>
        <a href="{{ route('drugs.search') }}">{!! $node('medicines') !!}</a><span aria-hidden="true">/</span><span aria-current="page">{{ $drug->name }}</span>
    </nav>
    <header class="ref-header">
        <p class="ref-eyebrow">{!! $node('eyebrow') !!}</p>
        <h1 class="ref-title">{{ $drug->name }}</h1>
        <div class="ref-meta">
            @if($drug->generic_name)<span>{!! $node('generic') !!}: <strong>{{ $drug->generic_name }}</strong></span>@endif
            @if($drug->drug_class)<a href="{{ route('drugs.search',['drug_class'=>$drug->drug_class]) }}">{{ $drug->drug_class }}</a>@endif
            @if($drug->translated)<span>{!! $node('translated') !!}</span>@endif
        </div>
        <div class="ref-actions">
            <button type="button" class="ref-control" data-ref-bookmark aria-pressed="false">{!! $node('bookmark') !!}</button>
            @if($drug->url)<a class="ref-chevron-link" href="{{ $drug->url }}" target="_blank" rel="noopener noreferrer">{!! $node('source') !!} ({{ $drug->source ?? '—' }}) ↗</a>@endif
            <span class="ref-status" data-ref-global-status role="status" aria-live="polite"></span>
            <button type="button" class="ref-chevron-link" data-ref-global-retry hidden>{!! $node('retry') !!}</button>
        </div>
        <p class="ref-note">
            @if(!empty($fdaMode)) {!! $node('fda') !!} @endif
            @if($labelDate)
                {!! $node('label_date') !!} {{ $labelDate }}.
                @if(\Illuminate\Support\Carbon::parse($labelDate)->lt(now()->subDays(config('evidence.stale_after_days.drug_label')))) <strong>{!! $node('outdated') !!}</strong> @endif
            @else {!! $node('date_unknown') !!} @endif
            {!! $node('ai_caution') !!}
        </p>
    </header>
    <div class="ref-workspace">
        <div class="ref-sheet">
            @foreach($sections as $key=>$section)
            <details class="ref-section" id="reference-{{ $key }}" data-ref-section="{{ $key }}" {{ $loop->first || $key==='warnings' ? 'open' : '' }}>
                <summary><h2 class="ref-heading">{!! $node($key) !!}</h2></summary>
                <div class="ref-body">
                    <div data-ref-ai hidden>
                        <p class="ref-ai-label">{!! $node('ai') !!} · {!! $node('educational') !!}</p>
                        <div class="ref-text" data-ref-ai-text></div>
                    </div>
                    <details class="ref-original" data-ref-original open>
                        <summary>{!! $node('original') !!}</summary>
                        <div class="ref-text" data-ref-source>{{ $section[1] }}</div>
                    </details>
                </div>
            </details>
            @endforeach
            @if(count($beforeItems))
            <details class="ref-section ref-check" id="reference-before" data-ref-section="before_taking">
                <summary><h2 class="ref-heading">{!! $node('before') !!}</h2></summary>
                <div class="ref-body">
                    <p class="ref-status">{!! $node('check_intro') !!}</p>
                    <p class="ref-ai-label" data-ref-check-ai hidden>{!! $node('ai') !!}</p>
                    @foreach($beforeItems as $index=>$item)<label><input type="checkbox" data-ref-check><span data-ref-check-text="{{ $index }}">{{ $item }}</span></label>@endforeach
                    <details class="ref-original" data-ref-check-original hidden><summary>{!! $node('check_original') !!}</summary><ul>@foreach($beforeItems as $item)<li class="ref-text">{{ $item }}</li>@endforeach</ul></details>
                    <p class="ref-note" data-ref-check-warning hidden role="status">{!! $node('check_warning') !!}</p>
                </div>
            </details>
            @endif
            @if(!$sections && !count($beforeItems))<p class="ref-body">{!! $node('unavailable') !!}</p>@endif
        </div>
        <aside class="ref-sidebar">
            <h2 class="ref-heading">{!! $node('summary') !!}</h2>
            <dl class="ref-data">
                <div><dt>{!! $node('risk') !!}</dt><dd>{!! $node(array_key_exists($riskLevel, $riskNames) ? $riskLevel : 'unknown') !!}</dd></div>
                <div><dt>{!! $node('class') !!}</dt><dd>@if($drug->drug_class){{ $drug->drug_class }}@else{!! $node('not_specified') !!}@endif</dd></div>
                <div><dt>{!! $node('generic_name') !!}</dt><dd>@if($drug->generic_name){{ $drug->generic_name }}@else{!! $node('not_specified') !!}@endif</dd></div>
                <div><dt>{!! $node('source_data') !!}</dt><dd>@if($drug->source){{ $drug->source }}@else{!! $node('unknown') !!}@endif</dd></div>
                @if($drug->updated_at && is_object($drug->updated_at) && method_exists($drug->updated_at,'format'))<div><dt>{!! $node('updated') !!}</dt><dd>{{ $drug->updated_at->format('M Y') }}</dd></div>@endif
            </dl>
            <nav aria-label="{{ $t('contents') }}" data-ref-aria="contents">
                <ul class="ref-links">
                    @foreach($sections as $key=>$section)<li><a href="#reference-{{ $key }}" data-ref-jump>{!! $node($key) !!}</a></li>@endforeach
                    @if(count($beforeItems))<li><a href="#reference-before" data-ref-jump>{!! $node('before') !!}</a></li>@endif
                </ul>
            </nav>
            <p class="ref-note"><strong>{!! $node('educational') !!}</strong> {!! $node('disclaimer') !!}</p>
        </aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
window.pharmasisDrugReference = {{ \Illuminate\Support\Js::from($payload) }};
window.pharmasisDrugReferenceCopy = {{ \Illuminate\Support\Js::from($refCopy) }};
</script>
<script defer src="{{ asset('js/pharmasis-drug-reference.js') }}?v={{ filemtime(public_path('js/pharmasis-drug-reference.js')) }}"></script>
@endpush
