@extends('layouts.personal')
@section('title', __('patient_personalization.title'))
@push('head')
<style>
.profile-preferences{max-width:740px;margin:10px auto 0;color:#193e31}
.profile-preferences h1{font-size:clamp(1.7rem,4vw,2.5rem);line-height:1.15;letter-spacing:-.03em;font-weight:650}
.profile-preferences p{color:#537467;font-size:.88rem;line-height:1.5;margin:8px 0}
.profile-preferences .health-preference-field{display:flex;flex-direction:column;gap:6px;margin:17px 0}
.profile-preferences .health-preference-field label{font-size:.85rem;font-weight:650}
.profile-preferences input:not([type=checkbox]),.profile-preferences textarea{width:100%;min-width:0;box-sizing:border-box;background:white;border:1px solid #c9ddce;border-radius:10px;padding:10px 12px;font-size:1rem;color:#244d3a}
.profile-preferences textarea{resize:vertical}
.profile-preferences .health-goal-options{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
.profile-preferences .health-goal-option,.profile-consent{display:flex;align-items:start;gap:9px;font-size:.88rem;padding:10px 0;border-bottom:1px solid #deebe2}
.profile-preferences input[type=checkbox]{width:19px;height:19px;accent-color:#2d7758;flex:none}
.profile-preferences button{background:#286d51;color:#fff;border:1px solid #286d51;border-radius:10px;min-height:44px;padding:10px 16px;font-size:.9rem;font-weight:650;margin-top:15px}
.profile-preferences .delete-profile{background:transparent;color:#9a4540;border-color:#d8b4af}
.profile-preferences .profile-consent{margin-top:12px;line-height:1.45}
@media(max-width:600px){.profile-preferences .health-goal-options{grid-template-columns:1fr}.profile-preferences button{width:100%}}
</style>
@endpush
@section('content')
<div class="profile-preferences">
<h1>{{ __('patient_personalization.title') }}</h1>
<p>{{ __('patient_personalization.edit_intro') }}</p><p>{{ __('patient_personalization.privacy') }}</p>
@if($errors->any())<div role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
<form method="POST" action="{{ route('patient.preferences.store') }}">@csrf
<label class="profile-consent"><input type="checkbox" name="health_consent" value="1" required><span>{{ __('patient_personalization.consent') }}</span></label>
@include('identity.partials.health-preference-fields',['section'=>'all','preferences'=>$preferences])
<button type="submit">{{ __('patient_personalization.save') }}</button>
</form>
@if($personalization)<form method="POST" action="{{ route('patient.preferences.clear') }}" onsubmit="return confirm(@js(__('patient_personalization.clear_confirm')))">@csrf<input type="hidden" name="confirm" value="1"><button class="delete-profile" type="submit">{{ __('patient_personalization.clear') }}</button></form>@endif
</div>
@endsection
