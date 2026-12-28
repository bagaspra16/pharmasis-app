@extends('layouts.auth')
@section('title', __('auth_ui.onboarding_title'))
@section('auth_title_key', 'onboarding_title')
@section('auth_width', 'onboarding-width')

@push('head')
<style>
    .onboarding-width{max-width:620px}
    /* Onboarding lives directly on the background, unlike login/register. */
    #auth-main>.auth-surface{background:transparent;border:0;box-shadow:none;backdrop-filter:none;-webkit-backdrop-filter:none;padding:0 8px}
    #auth-main>.auth-surface + p{margin-top:18px}
    [data-onboarding-step]{min-width:0}
    .onboarding-welcome{max-width:560px;margin:0 auto 26px;text-align:center}
    .onboarding-welcome h1{font-size:clamp(2.25rem,5vw,3.5rem);line-height:1.04;letter-spacing:-.045em}
    .onboarding-welcome p{font-size:1rem;line-height:1.55;max-width:510px;margin:12px auto 0}
    .onboarding-progress{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:0 0 24px}
    .onboarding-progress li{min-width:0;font-size:.79rem;color:#637d71;font-weight:500}
    .onboarding-progress li::before{content:"";display:block;height:3px;border-radius:10px;background:#d4e6dc;margin-bottom:.55rem;transition:background 200ms ease}
    .onboarding-progress li[aria-current="step"]{color:#236953;font-weight:650}
    .onboarding-progress li[aria-current="step"]::before,.onboarding-progress li[data-complete]::before{background:#34886d}
    .onboarding-step-heading{font-size:1.4rem;line-height:1.25;font-weight:650;letter-spacing:-.025em;color:#183d31;margin-bottom:6px}
    .onboarding-options{border:0;padding:0;margin:19px 0 0;border-top:1px solid #d3e2d9}
    .onboarding-option{position:relative;display:flex;gap:14px;align-items:center;padding:19px 5px;border:0;border-bottom:1px solid #d3e2d9;background:transparent;cursor:pointer;transition:color 180ms ease,border-color 180ms ease,transform 180ms ease}
    .onboarding-option:hover{color:#1f7659;border-bottom-color:#8ebca5}
    .onboarding-option:has(input:checked){border-bottom:2px solid #38886a;color:#1e6048;padding-bottom:18px}
    .onboarding-option:has(input:focus-visible){outline:2px solid #2f8b6b;outline-offset:4px;border-radius:6px}
    .onboarding-option-icon{display:grid;place-items:center;width:42px;height:42px;flex:none;color:#548a73}
    .onboarding-option:has(input:checked) .onboarding-option-icon{color:#267354}
    .onboarding-option-icon svg{width:32px;height:32px}
    .onboarding-option-text{flex:1;min-width:0}
    .onboarding-option-title{display:block;font-size:1.03rem;line-height:1.3;font-weight:650;color:#234334}
    .onboarding-option-description{display:block;font-size:.88rem;line-height:1.5;color:#4d6e5d;margin-top:4px}
    .onboarding-option input{accent-color:#237c68;width:1.32rem;height:1.32rem;flex:none;margin:0}
    .onboarding-option:active{transform:translateX(2px)}
    .onboarding-notice{font-size:.77rem;line-height:1.55;color:#507061;margin-top:14px;padding-inline-start:10px;border-inline-start:2px solid #75a88f}
    .onboarding-width{max-width:560px}
    #auth-main>.auth-surface + p{display:none}
    .onboarding-welcome{display:none}
    .onboarding-option-icon{display:none!important}
    .onboarding-progress li span{font-size:.7rem}
    .onboarding-options{gap:20px}
    .onboarding-option-icon{width:72px;height:72px}
    .onboarding-option-icon svg{width:55px;height:55px}
    html[data-onboarding-step]:not([data-onboarding-step="1"]) .onboarding-welcome{display:none}
    .onboarding-progress li{font-size:.72rem}.onboarding-progress li[hidden]{display:none!important}
    .onboarding-progress{display:flex;gap:8px}.onboarding-progress li{flex:1}
    .onboarding-progress li span{position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap}
    .onboarding-step-heading{font-size:clamp(1.55rem,3.5vw,2.3rem);letter-spacing:-.035em;line-height:1.13;text-align:center}
    .onboarding-step-sub{text-align:center;color:#567267;font-size:.88rem;line-height:1.5;margin:9px auto 18px;max-width:480px}
    .onboarding-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:22px;border:0;margin:20px 0 14px}
    .onboarding-option{display:flex;flex-direction:column;justify-content:center;align-items:center;text-align:center;border:0;border-bottom:2px solid transparent;padding:12px 4px 16px;gap:14px;min-width:0}
    .onboarding-option:has(input:checked){border-bottom-color:#38886a;padding:12px 4px 16px}
    .onboarding-option-icon{width:100px;height:100px;display:grid;place-items:center;transition:transform .28s ease,color .2s ease}
    .onboarding-option-icon svg{width:82px;height:82px;stroke-width:1.05}
    .onboarding-option:has(input:checked) .onboarding-option-icon{transform:translateY(-4px) scale(1.04)}
    .onboarding-option-text{flex:none}.onboarding-option-title{font-size:1.12rem}
    .onboarding-option-description{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
    .onboarding-notice{text-align:center;border:0;padding:0;font-size:.76rem;max-width:480px;margin:14px auto}
    .health-consent{display:flex;align-items:start;gap:10px;font-size:.82rem;line-height:1.5;color:#3d6955;padding:10px 0;cursor:pointer}
    .health-consent input,.health-goal-option input{width:19px;height:19px;accent-color:#2c795b;flex:none;margin-top:2px}
    .health-preference-field{display:flex;flex-direction:column;gap:6px;margin:13px 0;min-width:0}
    .health-preference-field label{font-size:.83rem;font-weight:600;color:#345d48}
    .health-preference-field textarea{min-height:70px;resize:vertical;line-height:1.55}
    .health-goal-options{display:flex;flex-direction:column;gap:0;margin:12px 0}
    .health-goal-option{display:flex;gap:9px;align-items:center;border-bottom:1px solid #cbdfd1;padding:12px 3px;color:#345d48;font-size:.9rem;cursor:pointer;min-width:0}
    .health-goal-option:has(input:checked){border-color:#38886a;color:#1b6549;font-weight:600}
    .health-goal-option span{overflow-wrap:anywhere}
    .onboarding-save-overlay{position:fixed;inset:0;z-index:100;background:#eef8f1e8;backdrop-filter:blur(7px);display:grid;place-items:center;padding:24px;text-align:center;color:#1f674e}
    .onboarding-save-overlay[hidden]{display:none!important}
    .onboarding-save-overlay strong{display:block;font-size:1.5rem;margin-top:15px;letter-spacing:-.025em}
    .onboarding-save-overlay p{font-size:.9rem;color:#577769;margin-top:6px}
    .onboarding-spinner{width:46px;height:46px;margin:auto;border:3px solid #c8e2d1;border-top-color:#398b69;border-radius:50%;animation:onboardingSpin .85s linear infinite}
    @keyframes onboardingSpin{to{transform:rotate(360deg)}}
    @media(prefers-reduced-motion:reduce){.onboarding-spinner{animation:none}.onboarding-option-icon{transition:none}}
    @media(max-width:600px){.onboarding-options{gap:13px}.onboarding-option-icon{width:76px;height:76px}.onboarding-option-icon svg{width:62px;height:62px}.onboarding-option-title{font-size:1rem}.onboarding-option{gap:10px}.health-goal-options{grid-template-columns:1fr}.onboarding-step-heading{font-size:1.65rem}.health-preference-field textarea,.health-preference-field input{font-size:16px}}
    .onboarding-fields .auth-input{background:rgba(255,255,255,.83);min-height:50px;font-size:1rem}
    .onboarding-fields label{font-size:.84rem}
    @media(max-width:600px){#auth-main>.auth-surface{padding:0 2px}.onboarding-welcome{margin-bottom:21px}.onboarding-option{padding:15px 1px;gap:9px}.onboarding-option:has(input:checked){padding-bottom:14px}.onboarding-option-icon{width:34px;height:34px}.onboarding-option-icon svg{width:27px;height:27px}.onboarding-option-description{font-size:.81rem}.onboarding-step-heading{font-size:1.25rem}.onboarding-welcome p{font-size:.9rem}}
    .onboarding-width{max-width:500px}
    .onboarding-progress{gap:6px;max-width:310px;margin:0 auto 30px}
    .onboarding-progress li::before{height:3px;margin:0}
    .onboarding-step-heading{font-family:'Instrument Serif',Georgia,serif;font-weight:400;font-size:clamp(2rem,5vw,3rem);line-height:1.08;letter-spacing:-.025em;margin:0 0 18px}
    .onboarding-step-sub{font-size:.84rem;line-height:1.45;margin:0 auto 12px}
    .onboarding-options{display:flex;flex-direction:column;gap:7px;margin:14px 0;border:0}
    .onboarding-option{display:flex;flex-direction:row;justify-content:space-between;text-align:start;align-items:center;padding:13px 6px;border:0;border-bottom:1px solid #d7e7dc;border-radius:0;gap:12px}
    .onboarding-option:has(input:checked){padding:13px 6px;border:0;border-bottom:2px solid #38886a}
    .onboarding-option-title{font-size:1.05rem;line-height:1.35}
    .onboarding-option input{width:19px;height:19px}
    .onboarding-notice{font-size:.73rem;margin:12px auto 0}
    .onboarding-fields .auth-input{min-height:46px}
    .onboarding-progress li[hidden],[data-onboarding-loading][hidden],[data-base-skip][hidden],[data-clinician-notice][hidden]{display:none!important}
    .health-preference-field textarea{box-sizing:border-box;display:block;width:100%;background:#ffffffd9;border:1px solid #b9d4c4;border-radius:12px;padding:13px 14px;min-height:100px;box-shadow:none;font-size:1rem;line-height:1.55;resize:vertical;transition:border-color .18s,box-shadow .18s}
    .health-preference-field input[type=number]{box-sizing:border-box;display:block;width:100%;min-height:50px;background:#ffffffd9;border:1px solid #b9d4c4;border-radius:12px;padding:12px 14px;box-shadow:none;font-size:1rem;appearance:textfield;-moz-appearance:textfield;transition:border-color .18s,box-shadow .18s}
    .health-preference-field input[type=number]::-webkit-inner-spin-button,.health-preference-field input[type=number]::-webkit-outer-spin-button{-webkit-appearance:none;margin:0}
    .health-preference-field textarea:focus{outline:none;border-color:#2d795b;box-shadow:0 0 0 3px #2d795b20}
    .health-preference-field input[type=number]:focus{outline:none;border-color:#2d795b;box-shadow:0 0 0 3px #2d795b20}
    [data-onboarding-step="5"] .health-preference-field textarea{min-height:132px}
    @media(max-width:600px){.health-preference-field textarea{font-size:16px}}
    .health-consent{font-size:.78rem}
    .health-goal-option{font-size:.94rem}
    .onboarding-fields #name{box-sizing:border-box;display:block;width:100%;min-height:50px;background:#ffffffd9;border:1px solid #b9d4c4;border-radius:12px;padding:12px 14px;box-shadow:none;font-size:1rem;transition:border-color .18s,box-shadow .18s}
    .onboarding-fields #name:focus{outline:none;border-color:#2d795b;box-shadow:0 0 0 3px #2d795b20}
    .auth-stage:has([data-onboarding-form]) > div:first-of-type + div > a:last-child{display:none}
    /* Visual choice cards: the entire surface is a native, keyboard-accessible label. */
    [data-onboarding-step="2"] .onboarding-options,[data-onboarding-step="4"] .health-goal-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;margin:18px 0 12px}
    [data-onboarding-step="2"] .onboarding-option,[data-onboarding-step="4"] .health-goal-option{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;text-align:center;min-width:0;min-height:142px;padding:18px 12px;border:1px solid #dce8e0;border-radius:16px;background:#ffffffb8;color:#345d48;cursor:pointer;transition:background .18s ease,border-color .18s ease,transform .18s ease}
    [data-onboarding-step="2"] .onboarding-option:hover,[data-onboarding-step="4"] .health-goal-option:hover{background:#f5fbf7;border-color:#a9cfb7}
    [data-onboarding-step="2"] .onboarding-option:has(input:checked),[data-onboarding-step="4"] .health-goal-option:has(input:checked){padding:18px 12px;border:1px solid #9bc6ab;background:#e2f1e8;color:#1c6347;transform:none;font-weight:600}
    [data-onboarding-step="2"] .onboarding-option:has(input:focus-visible),[data-onboarding-step="4"] .health-goal-option:has(input:focus-visible){outline:2px solid #267354;outline-offset:3px}
    [data-onboarding-step="2"] .onboarding-option input,[data-onboarding-step="4"] .health-goal-option input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer;z-index:1}
    [data-onboarding-step="2"] .onboarding-option:has(input:checked)::after,[data-onboarding-step="4"] .health-goal-option:has(input:checked)::after{content:"";position:absolute;inset-block-start:14px;inset-inline-end:14px;width:11px;height:6px;border-inline-start:2px solid #267354;border-bottom:2px solid #267354;transform:rotate(-45deg);pointer-events:none}
    [dir="rtl"] [data-onboarding-step="2"] .onboarding-option:has(input:checked)::after,[dir="rtl"] [data-onboarding-step="4"] .health-goal-option:has(input:checked)::after{border-inline-start:0;border-left:2px solid #267354}
    [data-onboarding-step="2"] .onboarding-option-icon{display:grid!important;width:68px;height:68px}
    [data-onboarding-step="2"] .onboarding-option-icon svg{width:56px;height:56px}
    [data-onboarding-step="2"] .onboarding-option-title{font-size:1rem;overflow-wrap:anywhere}
    [data-onboarding-step="4"] .health-goal-option{min-height:112px;padding:15px 10px;gap:9px}
    [data-onboarding-step="4"] .health-goal-option:has(input:checked){padding:15px 10px}
    [data-onboarding-step="4"] .health-goal-icon{width:42px;height:42px;color:#3b8064;transition:transform .2s}
    [data-onboarding-step="4"] .health-goal-option:has(input:checked) .health-goal-icon{transform:translateY(-2px)}
    @media(max-width:600px){[data-onboarding-step="2"] .onboarding-options,[data-onboarding-step="4"] .health-goal-options{gap:9px}[data-onboarding-step="2"] .onboarding-option{min-height:128px;padding:14px 8px}[data-onboarding-step="2"] .onboarding-option:has(input:checked){padding:14px 8px}[data-onboarding-step="2"] .onboarding-option-icon{width:56px;height:56px}[data-onboarding-step="2"] .onboarding-option-icon svg{width:48px;height:48px}[data-onboarding-step="4"] .health-goal-option{min-height:105px;font-size:.85rem}}
    @media(prefers-reduced-motion:reduce){[data-onboarding-step="2"] .onboarding-option,[data-onboarding-step="4"] .health-goal-option,[data-onboarding-step="4"] .health-goal-icon{transition:none}}
    .onboarding-confirm{width:min(420px,calc(100% - 32px));margin:auto;padding:24px;border:1px solid #d5e8db;border-radius:18px;background:#f9fcfa;color:#234334;box-shadow:0 18px 70px #23433426;max-height:calc(100dvh - 32px);overflow:auto}
    .onboarding-confirm::backdrop{background:#183d3155;backdrop-filter:blur(3px)}
    .onboarding-confirm h2{font-size:1.25rem;font-weight:650;line-height:1.3;margin:0 0 8px}
    .onboarding-confirm p{font-size:.9rem;line-height:1.5;color:#507061;margin:0 0 20px}
    .onboarding-confirm-actions{display:grid;gap:9px}
    .onboarding-confirm-actions button{white-space:normal}
    .onboarding-window { overflow: visible; }
    .onboarding-js-only { display: none; }
    html[data-onboarding-ui] .onboarding-js-only { display: inline-flex; }
    html[data-onboarding-ui] [data-onboarding-step][data-inactive] { display: none; }
    html[data-onboarding-ui] [data-onboarding-actions][data-inactive] { display: none; }
    html[data-onboarding-ui] [data-onboarding-fallback] { display: none; }
    @media(prefers-reduced-motion: reduce) {
        .onboarding-progress li::before, .onboarding-option { transition: none; }
    }
</style>
<script>
    document.documentElement.setAttribute('data-onboarding-ui', '');
    window.pharmasisOnboardingFailOpen = setTimeout(() => document.documentElement.removeAttribute('data-onboarding-ui'), 2500);
</script>
@endpush

@section('content')
@php
    $intent = old('onboarding_intent', $user->onboarding_intent ?? 'patient');
    $healthEligible=$user->isPatient();
    $initialStep = ($errors->has('onboarding_intent') || $errors->has('clinician_confirmation')) && !$errors->has('name') && !$errors->has('preferred_locale') ? 2 : 1;
@endphp
<h1 class="sr-only" data-auth-i18n="onboarding_title">{{ __('auth_ui.onboarding_title') }}</h1>
<ol class="onboarding-progress" aria-label="{{ __('auth_ui.onboarding_title') }}" data-auth-i18n-aria="onboarding_title">
    <li data-onboarding-indicator="1" @if($initialStep === 1) aria-current="step" @else data-complete @endif><span data-auth-i18n="onboarding_profile">{{ __('auth_ui.onboarding_profile') }}</span></li>
    <li data-onboarding-indicator="2" @if($initialStep === 2) aria-current="step" @endif><span data-auth-i18n="onboarding_usage">{{ __('auth_ui.onboarding_usage') }}</span></li>
    @if($healthEligible)
      @foreach([3=>'age_step',4=>'goals_step',5=>'condition_step',6=>'medication_step'] as $step=>$key)<li data-onboarding-indicator="{{ $step }}" data-patient-only @if($intent==='clinician') hidden @endif><span data-health-i18n="{{ $key }}">{{ __('patient_personalization.'.$key) }}</span></li>@endforeach
    @endif
</ol>
@if ($errors->any())
    <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800" role="alert">
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif

<form method="POST" action="{{ route('onboarding.store') }}" data-onboarding-form data-step="{{ $initialStep }}" data-health-eligible="{{ $healthEligible?'true':'false' }}" data-verified-clinician="{{ $user->isVerifiedClinician()?'true':'false' }}">
    @csrf
    <input type="hidden" name="clinician_confirmation" value="0" data-clinician-confirmation>
    <input type="hidden" name="health_completion" value="0" data-health-completion>
    <div class="onboarding-window" data-onboarding-window>
        <section data-onboarding-step="1" @if($initialStep !== 1) data-inactive @endif class="onboarding-fields space-y-4" aria-labelledby="onboarding-profile-title">
            <h2 id="onboarding-profile-title" tabindex="-1" class="onboarding-step-heading outline-none" data-auth-i18n="onboarding_name_help">{{ __('auth_ui.onboarding_name_help') }}</h2>
            <div>
                <label for="name" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="onboarding_name">{{ __('auth_ui.onboarding_name') }}</label>
                <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" maxlength="255" autocomplete="name" class="auth-input" aria-describedby="onboarding-name-help" @if($errors->has('name')) aria-invalid="true" @endif>
                <span id="onboarding-name-help" class="sr-only" data-auth-i18n="onboarding_name_help">{{ __('auth_ui.onboarding_name_help') }}</span>
            </div>
            <div>
                <label for="preferred_locale" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="language_label">{{ __('auth_ui.language_label') }}</label>
                <select id="preferred_locale" name="preferred_locale" data-auth-locale-select class="auth-input bg-white" aria-describedby="onboarding-language-help" required>
                    @foreach (config('pharmasis_identity.locale_meta', []) as $code => $meta)
                        <option value="{{ $code }}" @selected(old('preferred_locale', $user->preferred_locale) === $code)>{{ $meta['native'] }}</option>
                    @endforeach
                </select>
                <p id="onboarding-language-help" class="mt-1.5 text-xs text-ink-500" data-auth-i18n="onboarding_language_help">{{ __('auth_ui.onboarding_language_help') }}</p>
            </div>
        </section>
        <section data-onboarding-step="2" @if($initialStep !== 2) data-inactive @endif class="space-y-3" aria-labelledby="onboarding-usage-title">
            <div>
                <h2 id="onboarding-usage-title" tabindex="-1" class="onboarding-step-heading outline-none" data-auth-i18n="onboarding_usage_heading">{{ __('auth_ui.onboarding_usage_heading') }}</h2>
                <p class="sr-only" data-auth-i18n="onboarding_usage_help">{{ __('auth_ui.onboarding_usage_help') }}</p>
            </div>
            <fieldset class="onboarding-options">
                <legend class="sr-only" data-auth-i18n="onboarding_usage_heading">{{ __('auth_ui.onboarding_usage_heading') }}</legend>
                <label class="onboarding-option">
                    <span class="onboarding-option-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 8.5c0 4.7-8.8 9.9-8.8 9.9S3.2 13.2 3.2 8.5a4.3 4.3 0 0 1 8.8-.8 4.3 4.3 0 0 1 8.8.8Z"/><path d="M5 12h4l1.3-2.4 2.1 4.3 1.5-2H19"/></svg></span>
                    <span class="onboarding-option-text">
                        <span class="onboarding-option-title" data-auth-i18n="onboarding_patient">{{ __('auth_ui.onboarding_patient') }}</span>
                        <span class="onboarding-option-description" data-auth-i18n="onboarding_patient_desc">{{ __('auth_ui.onboarding_patient_desc') }}</span>
                    </span>
                    <input type="radio" name="onboarding_intent" value="patient" @checked($intent !== 'clinician') required>
                </label>
                <label class="onboarding-option">
                    <span class="onboarding-option-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 3v5a5 5 0 0 0 10 0V3M3 3h4m6 0h4M10 13v3a4 4 0 0 0 8 0v-3"/><circle cx="18" cy="10.5" r="2.5"/></svg></span>
                    <span class="onboarding-option-text">
                        <span class="onboarding-option-title" data-auth-i18n="onboarding_clinician">{{ __('auth_ui.onboarding_clinician') }}</span>
                        <span class="onboarding-option-description" data-auth-i18n="onboarding_clinician_desc">{{ __('auth_ui.onboarding_clinician_desc') }}</span>
                    </span>
                    <input type="radio" name="onboarding_intent" value="clinician" @checked($intent === 'clinician') required>
                </label>
            </fieldset>
            @if(!$user->isVerifiedClinician())<noscript><label class="health-consent"><input type="checkbox" name="clinician_confirmation" value="1">{{ __('auth_ui.onboarding_confirm_clinician_title') }}</label></noscript>@endif
            <p class="onboarding-notice" data-clinician-notice @if($intent!=='clinician') hidden @endif data-auth-i18n="onboarding_verification_notice">{{ __('auth_ui.onboarding_verification_notice') }}</p>
        </section>
        @if($healthEligible)
        <section data-onboarding-step="3" data-inactive aria-labelledby="health-age-title">
            <h2 id="health-age-title" tabindex="-1" class="onboarding-step-heading outline-none" data-health-i18n="age_question">{{ __('patient_personalization.age_question') }}</h2>
            <p class="onboarding-step-sub" data-health-i18n="privacy">{{ __('patient_personalization.privacy') }}</p>
            <label class="health-consent"><input type="checkbox" name="health_consent" value="1" id="health_consent"><span data-health-i18n="consent">{{ __('patient_personalization.consent') }}</span></label>
            @include('identity.partials.health-preference-fields',['section'=>'age','preferences'=>[]])
        </section>
        <section data-onboarding-step="4" data-inactive aria-labelledby="health-goals-title">
            <h2 id="health-goals-title" tabindex="-1" class="onboarding-step-heading outline-none" data-health-i18n="goals_question">{{ __('patient_personalization.goals_question') }}</h2>
            <p class="onboarding-step-sub" data-health-i18n="multi">{{ __('patient_personalization.multi') }}</p>
            @include('identity.partials.health-preference-fields',['section'=>'goals','preferences'=>[]])
        </section>
        <section data-onboarding-step="5" data-inactive aria-labelledby="health-condition-title">
            <h2 id="health-condition-title" tabindex="-1" class="onboarding-step-heading outline-none" data-health-i18n="conditions_question">{{ __('patient_personalization.conditions_question') }}</h2>
            <p class="onboarding-step-sub" data-health-i18n="optional">{{ __('patient_personalization.optional') }}</p>
            @include('identity.partials.health-preference-fields',['section'=>'conditions','preferences'=>[]])
        </section>
        <section data-onboarding-step="6" data-inactive aria-labelledby="health-medication-title">
            <h2 id="health-medication-title" tabindex="-1" class="onboarding-step-heading outline-none" data-health-i18n="medications_question">{{ __('patient_personalization.medications_question') }}</h2>
            <p class="onboarding-step-sub" data-health-i18n="optional">{{ __('patient_personalization.optional') }}</p>
            @include('identity.partials.health-preference-fields',['section'=>'medications','preferences'=>[]])
        </section>
        @endif
    </div>
    <div data-onboarding-actions="1" @if($initialStep !== 1) data-inactive @endif class="mt-6">
        <button type="button" class="auth-btn-primary onboarding-js-only" data-onboarding-next data-auth-i18n="onboarding_continue">{{ __('auth_ui.onboarding_continue') }}</button>
    </div>
    <div data-onboarding-actions="2" @if($initialStep !== 2) data-inactive @endif class="mt-6 flex items-center gap-3">
        <button type="button" data-onboarding-back="1" class="auth-btn-secondary onboarding-js-only !w-auto px-4" aria-label="{{ __('auth_ui.onboarding_back') }}"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg><span class="sr-only" data-auth-i18n="onboarding_back">{{ __('auth_ui.onboarding_back') }}</span></button>
        <button type="submit" class="auth-btn-primary" data-onboarding-submit data-auth-i18n="{{ $intent === 'clinician' ? 'onboarding_verify_continue' : 'onboarding_finish' }}">{{ __($intent === 'clinician' ? 'auth_ui.onboarding_verify_continue' : 'auth_ui.onboarding_finish') }}</button>
    </div>
    @if($healthEligible)
        @foreach([3,4,5,6] as $step)
        <div data-onboarding-actions="{{ $step }}" data-inactive class="mt-6 flex items-center gap-3">
            <button type="button" data-onboarding-back="{{ $step-1 }}" class="auth-btn-secondary onboarding-js-only !w-auto px-4" aria-label="{{ __('auth_ui.onboarding_back') }}"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m6-6-6 6 6 6"/></svg><span class="sr-only" data-auth-i18n="onboarding_back">{{ __('auth_ui.onboarding_back') }}</span></button>
            <button type="submit" class="auth-btn-primary" @if($step===3) data-health-age-next @endif data-health-i18n="{{ $step===6?'finish':'continue' }}">{{ __('patient_personalization.'.($step===6?'finish':'continue')) }}</button>
        </div>
        @endforeach
    @endif
</form>
<dialog class="onboarding-confirm" data-clinician-dialog aria-labelledby="clinician-confirm-title" aria-describedby="clinician-confirm-description">
    <h2 id="clinician-confirm-title" data-auth-i18n="onboarding_confirm_clinician_title">{{ __('auth_ui.onboarding_confirm_clinician_title') }}</h2>
    <p id="clinician-confirm-description" data-auth-i18n="onboarding_verification_notice">{{ __('auth_ui.onboarding_verification_notice') }}</p>
    <div class="onboarding-confirm-actions">
        <button type="button" class="auth-btn-primary" data-clinician-confirm data-auth-i18n="onboarding_confirm_clinician_yes">{{ __('auth_ui.onboarding_confirm_clinician_yes') }}</button>
        <button type="button" class="auth-btn-secondary" data-clinician-cancel data-auth-i18n="onboarding_confirm_clinician_no" autofocus>{{ __('auth_ui.onboarding_confirm_clinician_no') }}</button>
    </div>
</dialog>
<div class="onboarding-save-overlay" data-onboarding-loading hidden role="status" aria-live="polite"><div><div class="onboarding-spinner" aria-hidden="true"></div><strong data-health-i18n="saving">{{ __('patient_personalization.saving') }}</strong><p data-health-i18n="saving_note">{{ __('patient_personalization.saving_note') }}</p></div></div>
<form method="POST" action="{{ route('onboarding.skip') }}" class="mt-4 text-center" data-base-skip>
    @csrf
    <button type="submit" class="auth-back-link text-xs min-h-11 px-3" data-auth-i18n="onboarding_skip">{{ __('auth_ui.onboarding_skip') }}</button>
</form>

@push('scripts')
@php $healthTranslations=[];foreach(config('pharmasis_identity.locales') as $lc)$healthTranslations[$lc]=trans('patient_personalization',[],$lc); @endphp
<script>
(() => {
    const form=document.querySelector('[data-onboarding-form]');if(!form)return;
    const root=document.documentElement,windowEl=form.querySelector('[data-onboarding-window]'),submit=form.querySelector('[data-onboarding-submit]'),loading=document.querySelector('[data-onboarding-loading]');
    const dicts=@json($healthTranslations),reduced=matchMedia('(prefers-reduced-motion: reduce)'),consent=form.querySelector('#health_consent');
    const eligible=form.dataset.healthEligible==='true',verified=form.dataset.verifiedClinician==='true';
    let current=Number(form.dataset.step)||1,animation,submitting=false,skipHealth=false;
    const selection=()=>form.querySelector('input[name="onboarding_intent"]:checked')?.value;
    const patientPath=()=>eligible&&selection()==='patient';
    const healthDict=()=>dicts[root.lang]||dicts.en||{};
    function translateHealth(){document.querySelectorAll('[data-health-i18n]').forEach(node=>{const label=healthDict()[node.dataset.healthI18n];if(label)node.textContent=label;});}
    function updateSubmit(){
        const key=patientPath()?'onboarding_continue':selection()==='clinician'&&!verified?'onboarding_verify_continue':'onboarding_finish';
        const notice=form.querySelector('[data-clinician-notice]');if(notice)notice.hidden=selection()!=='clinician';
        submit.dataset.authI18n=key;
        const translations=window.__PHARMASIS_AUTH_I18N__?.[root.lang];if(translations?.[key])submit.textContent=translations[key];
        const consentEnabled=patientPath()&&!!consent?.checked;
        if(consent)consent.disabled=!patientPath();
        form.querySelectorAll('[data-health-input]').forEach(input=>input.disabled=!consentEnabled);
        const ageNext=form.querySelector('[data-health-age-next]');if(ageNext){ageNext.disabled=!consentEnabled;ageNext.dataset.healthI18n='continue';ageNext.textContent=healthDict().continue||ageNext.textContent;}
        document.querySelectorAll('[data-patient-only]').forEach(node=>node.hidden=!patientPath());
    }
    function show(step,animate=true){
        const before=windowEl.getBoundingClientRect().height;if(animation)animation.cancel();current=step;form.dataset.step=String(step);root.dataset.onboardingStep=String(step);
        form.querySelectorAll('[data-onboarding-step]').forEach(panel=>{const active=Number(panel.dataset.onboardingStep)===step;panel.toggleAttribute('data-inactive',!active);panel.inert=!active;panel.setAttribute('aria-hidden',String(!active));});
        form.querySelectorAll('[data-onboarding-actions]').forEach(action=>action.toggleAttribute('data-inactive',Number(action.dataset.onboardingActions)!==step));
        document.querySelectorAll('[data-onboarding-indicator]').forEach(indicator=>{const n=Number(indicator.dataset.onboardingIndicator);indicator.toggleAttribute('data-complete',n<step);if(n===step)indicator.setAttribute('aria-current','step');else indicator.removeAttribute('aria-current');});
        
        const incoming=form.querySelector('[data-onboarding-step="'+step+'"]');
        if(animate&&incoming){const after=windowEl.getBoundingClientRect().height;if(!reduced.matches&&typeof windowEl.animate==='function'){animation=windowEl.animate([{height:before+'px'},{height:after+'px'}],{duration:320,easing:'cubic-bezier(.22,1,.36,1)'});incoming.animate([{opacity:0,transform:'translateY(12px)'},{opacity:1,transform:'translateY(0)'}],{duration:300,easing:'cubic-bezier(.22,1,.36,1)'});}incoming.querySelector('h2')?.focus({preventScroll:true});}
        updateSubmit();
    }
    form.querySelector('[data-onboarding-next]').addEventListener('click',()=>{const fields=Array.from(form.querySelectorAll('[data-onboarding-step="1"] input,[data-onboarding-step="1"] select'));if(fields.every(field=>field.reportValidity()))show(2);});
    form.querySelectorAll('[data-onboarding-back]').forEach(btn=>btn.addEventListener('click',()=>show(Number(btn.dataset.onboardingBack)||1)));
    const clinicianDialog=document.querySelector('[data-clinician-dialog]'), clinicianConfirmation=form.querySelector('[data-clinician-confirmation]');
    function choosePatient(){clinicianConfirmation.value='0';form.querySelector('[name="onboarding_intent"][value="patient"]').checked=true;updateSubmit();if(clinicianDialog.open)clinicianDialog.close();form.querySelector('[name="onboarding_intent"][value="patient"]').focus({preventScroll:true});}
    clinicianDialog.querySelector('[data-clinician-cancel]').addEventListener('click',choosePatient);
    clinicianDialog.addEventListener('cancel',event=>{event.preventDefault();choosePatient();});
    clinicianDialog.querySelector('[data-clinician-confirm]').addEventListener('click',()=>{clinicianConfirmation.value='1';clinicianDialog.close();form.requestSubmit(submit);});
    form.addEventListener('change',event=>{if(event.target.name==='onboarding_intent')clinicianConfirmation.value='0';updateSubmit();});
    document.querySelector('[data-base-skip]')?.addEventListener('submit',event=>{if(current>=3){event.preventDefault();skipHealth=true;form.requestSubmit();}else presentLoading();});
    function presentLoading(){if(submitting)return;submitting=true;loading.hidden=false;form.setAttribute('aria-busy','true');}
    form.addEventListener('submit',event=>{
        if(submitting){event.preventDefault();return;}
        if(current===1){event.preventDefault();show(2);return;}
        if(current===2&&selection()==='clinician'&&!verified&&clinicianConfirmation.value!=='1'){event.preventDefault();if(!clinicianDialog.open)clinicianDialog.showModal();return;}
        if(current===2&&patientPath()){event.preventDefault();show(3);return;}
        if(current>=3&&current<6&&consent?.checked&&!skipHealth){event.preventDefault();show(current+1);return;}
        const completion=form.querySelector('[data-health-completion]');if(completion)completion.value=current===6&&!skipHealth?'1':'0';
        presentLoading();
    });
    window.addEventListener('pageshow',()=>{submitting=false;loading.hidden=true;form.removeAttribute('aria-busy');});
    window.addEventListener('pharmasis:languageChanged',()=>{translateHealth();updateSubmit();});
    translateHealth();show(current,false);clearTimeout(window.pharmasisOnboardingFailOpen);
})();
</script>
@endpush
@endsection
