@extends('layouts.auth')
@section('title', __('auth_ui.account_clinician_verification'))
@section('auth_title_key','account_clinician_verification')
@section('auth_width','credential-width')
@push('head')
<style>
.credential-width{max-width:840px}
.credential-heading{margin-bottom:18px}.credential-heading h1{font-size:clamp(1.6rem,3vw,2.35rem);font-weight:650;letter-spacing:-.035em;line-height:1.15;color:#173d32}.credential-heading p{font-size:.86rem;color:#527066;line-height:1.55;margin-top:8px}
.credential-status{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap;border:1px solid #d3e5d9;background:#edf6ed;padding:12px 14px;border-radius:12px;margin-bottom:16px;font-size:.83rem}
.credential-status strong{color:#1b6247}.credential-status p{margin-top:4px;color:#496c5b;font-size:.76rem}
.credential-section{border:0;border-top:1px solid #e0e9e3;margin:0;padding:16px 0;min-width:0}.credential-section h2{font-size:1rem;font-weight:650;color:#245a46;margin-bottom:11px;display:flex;align-items:center;gap:8px}.credential-step{font-size:.73rem;font-weight:650;border-radius:8px;background:#e5f2e9;color:#2b7252;padding:3px 7px}
.credential-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px}.credential-field{min-width:0;display:flex;flex-direction:column;gap:5px}.credential-field.full{grid-column:1/-1}.credential-field label{color:#345847;font-size:.79rem;font-weight:600}.credential-field input,.credential-field select{min-width:0;width:100%;min-height:44px;padding:9px 11px;border:1px solid #cadbd0;background:#fff;color:#24483b;border-radius:10px;font-size:.88rem}.credential-field input:focus,.credential-field select:focus{outline:2px solid #4e9679;outline-offset:2px}
.credential-check{display:flex;align-items:center;gap:10px;font-size:.8rem;color:#416857;padding:10px 0}.credential-check input{width:18px;height:18px;accent-color:#2d7457;flex:none}
.credential-note{font-size:.78rem;color:#537265;line-height:1.5;margin:0 0 12px}
.credential-actions{display:flex;gap:10px;flex-wrap:wrap;margin-top:8px}.credential-actions>*{flex:1;min-width:140px}.credential-history{border-top:1px solid #e0e9e3;margin-top:20px;padding-top:15px}.credential-history h2{font-size:1rem;font-weight:650;color:#245a46}.credential-history li{padding:9px 0;border-bottom:1px solid #e4ede6;font-size:.78rem;color:#496b5c;overflow-wrap:anywhere}
.credential-test{background:#fff4e0;border:1px solid #ead8af;border-radius:10px;padding:10px;margin:8px 0;color:#79551e}
@media(max-width:600px){.credential-grid{grid-template-columns:1fr;gap:10px}.credential-actions{flex-direction:column}.credential-actions>*{width:100%}.credential-field input,.credential-field select{font-size:16px}.credential-status{align-items:start}}
</style>
@endpush
@section('content')
<div class="credential-heading">
    <h1>{{ __('auth_ui.account_clinician_verification') }}</h1>
    <p>{{ __('auth_ui.onboarding_verification_notice') }} {{ __('clinician_application.manual_review') }}</p>
</div>
@if(session('status'))<div class="credential-status" role="status">{{ session('status') }}</div>@endif
@if($errors->any())<div class="rounded-xl bg-rose-50 border border-rose-200 p-3 text-sm text-rose-800" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
@if($profile)
<div class="credential-status">
    <div><strong>{{ __('auth_ui.account_status_'.$profile->verification_status) }}</strong>@if($profile->is_synthetic)<span class="credential-step">{{ __('clinician_application.synthetic_short') }}</span>@endif
    @if($profile->status_reason)<p>{{ $profile->status_reason }}</p>@endif</div>
    @if($user->isVerifiedClinician())<a class="auth-back-link" href="{{ route('clinician.workspace') }}">{{ __('clinician_application.workspace') }} →</a>@endif
</div>
@endif
<form method="POST" action="{{ route('clinician.apply.store') }}">
@csrf
<div class="credential-section">
<h2><span class="credential-step">01</span>{{ __('clinician_application.identity') }}</h2>
<div class="credential-grid">
<div class="credential-field full"><label for="legal_name">{{ __('clinician_application.legal_name') }}</label><input id="legal_name" name="legal_name" type="text" required maxlength="255" value="{{ old('legal_name',$profile->legal_name??$user->name) }}"></div>
<div class="credential-field"><label for="jurisdiction">{{ __('auth_ui.admin_jurisdiction') }}</label><select id="jurisdiction" name="jurisdiction" required>@foreach($jurisdictions as $code=>$cfg)<option value="{{ $code }}" @selected(old('jurisdiction',$profile->jurisdiction??'ID')===$code)>{{ $cfg['label'] }}@if(!($cfg['enabled']??false)) · {{ __('clinician_application.jurisdiction_pending') }}@endif</option>@endforeach</select></div>
<div class="credential-field"><label for="profession">{{ __('auth_ui.admin_profession') }}</label><select id="profession" name="profession" required>@foreach($professions as $key=>$label)<option value="{{ $key }}" @selected(old('profession',$profile->profession??'doctor')===$key)>{{ __('clinician_application.profession_'.$key) }}</option>@endforeach</select></div>
<div class="credential-field full"><label for="specialization">{{ __('clinician_application.specialization') }}</label><input id="specialization" name="specialization" type="text" maxlength="120" value="{{ old('specialization',$profile->specialization??'') }}"></div>
</div>
</div>
<div class="credential-section">
<h2><span class="credential-step">02</span>{{ __('clinician_application.registration') }}</h2>
<p class="credential-note">{{ __('clinician_application.reference_note') }}</p>
<div class="credential-grid">
<div class="credential-field"><label for="str_number">{{ __('clinician_application.str_number') }}</label><input id="str_number" name="str_number" type="text" maxlength="100" value="{{ old('str_number',$profile->str_number??'') }}"></div>
<div class="credential-field"><label for="str_reference">{{ __('clinician_application.str_reference') }}</label><input id="str_reference" name="str_reference" type="text" maxlength="255" value="{{ old('str_reference',$profile->str_reference??'') }}"></div>
<label class="credential-check"><input id="str_is_lifetime" name="str_is_lifetime" type="checkbox" value="1" @checked(old('str_is_lifetime',$profile->str_is_lifetime??false))>{{ __('clinician_application.str_lifetime') }}</label>
<div class="credential-field"><label for="str_expires_at">{{ __('clinician_application.str_expiry') }}</label><input id="str_expires_at" name="str_expires_at" type="date" value="{{ old('str_expires_at',optional($profile?->str_expires_at)->toDateString()) }}"></div>
</div>
</div>
<div class="credential-section">
<h2><span class="credential-step">03</span>{{ __('clinician_application.practice') }}</h2>
<div class="credential-grid">
<div class="credential-field"><label for="sip_number">{{ __('clinician_application.sip_number') }}</label><input id="sip_number" name="sip_number" type="text" maxlength="100" value="{{ old('sip_number',$profile->sip_number??'') }}"></div>
<div class="credential-field"><label for="sip_expires_at">{{ __('clinician_application.sip_expiry') }}</label><input id="sip_expires_at" name="sip_expires_at" type="date" value="{{ old('sip_expires_at',optional($profile?->sip_expires_at)->toDateString()) }}"></div>
<div class="credential-field full"><label for="sip_reference">{{ __('clinician_application.sip_reference') }}</label><input id="sip_reference" name="sip_reference" type="text" maxlength="255" value="{{ old('sip_reference',$profile->sip_reference??'') }}"></div>
<div class="credential-field"><label for="sip_practice_location">{{ __('clinician_application.practice_location') }}</label><input id="sip_practice_location" name="sip_practice_location" type="text" maxlength="255" value="{{ old('sip_practice_location',$profile->sip_practice_location??'') }}"></div>
<div class="credential-field"><label for="sip_scope">{{ __('clinician_application.practice_scope') }}</label><input id="sip_scope" name="sip_scope" type="text" maxlength="255" value="{{ old('sip_scope',$profile->sip_scope??'') }}"></div>
<div class="credential-field"><label for="institution_name">{{ __('clinician_application.institution') }}</label><input id="institution_name" name="institution_name" type="text" maxlength="255" value="{{ old('institution_name',$profile->institution_name??'') }}"></div>
<div class="credential-field"><label for="institution_confirmation_ref">{{ __('clinician_application.institution_ref') }}</label><input id="institution_confirmation_ref" name="institution_confirmation_ref" type="text" maxlength="255" value="{{ old('institution_confirmation_ref',$profile->institution_confirmation_ref??'') }}"></div>
</div>
</div>
@if(app()->environment(['local','testing']))
<label class="credential-check credential-test"><input name="is_synthetic" type="checkbox" value="1" @checked(old('is_synthetic',$profile->is_synthetic??false))>{{ __('clinician_application.synthetic_note') }}</label>
@endif
<p class="credential-note">{{ __('clinician_application.submit_notice') }}</p>
<div class="credential-actions">
<button type="submit" name="action" value="submit" class="auth-btn-primary">{{ __('clinician_application.submit') }}</button>
<button type="submit" name="action" value="draft" class="auth-btn-secondary">{{ __('clinician_application.draft') }}</button>
</div>
@if(auth()->user()->isPatient() && !auth()->user()->isVerifiedClinician())<p class="mt-4 text-center"><a href="{{ route('onboarding.show') }}" class="auth-back-link">{{ __('auth_ui.onboarding_return_to_selection') }}</a></p>@endif
<p class="mt-4 text-center"><a href="{{ route('account.show') }}" class="auth-back-link">{{ __('clinician_application.back') }}</a></p>
</form>
@if($profile && $profile->verifications->isNotEmpty())
<section class="credential-history"><h2>{{ __('clinician_application.history') }}</h2>
<ul>@foreach($profile->verifications as $entry)
<li><strong>{{ $entry->previous_status ? __('auth_ui.account_status_'.$entry->previous_status) : __('clinician_application.new') }} → {{ __('auth_ui.account_status_'.$entry->new_status) }}</strong> · <time>{{ $entry->created_at?->translatedFormat('d M Y H:i') }}</time><br>{{ config('pharmasis_identity.verification_sources.'.$entry->verification_source, __('clinician_application.manual_review')) }}@if($entry->decision_reason)<p>{{ $entry->decision_reason }}</p>@endif</li>
@endforeach</ul></section>
@endif
@endsection
