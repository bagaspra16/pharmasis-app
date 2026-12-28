@extends('layouts.admin')
@section('title', __('admin_settings.settings'))
@push('head')
<style>
.admin-settings-grid{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:12px;align-items:stretch;}
.admin-settings-card{grid-column:span 4;border:1px solid #dce9e5;border-radius:18px;background:rgba(255,255,255,.96);padding:16px;min-width:0;display:flex;flex-direction:column;gap:12px}
.admin-settings-card.wide{grid-column:span 6}
.admin-settings-card h2{font-size:.94rem;font-weight:650;color:#183e36;margin:0}
.admin-settings-card p{font-size:.78rem;line-height:1.4;color:#526861;margin:0}
.admin-settings-heading{display:flex;justify-content:space-between;gap:16px;align-items:start;margin-bottom:14px}
.admin-settings-heading h1{font-size:clamp(1.75rem,3vw,2.4rem);font-weight:550;line-height:1.15;letter-spacing:-.04em;color:#fff;margin:0}
.admin-settings-heading p{font-size:.87rem;color:#e8f7ee;margin:.2rem 0 0}
.admin-content:not(.admin-overview-content)>div.admin-settings-heading,.admin-content:not(.admin-overview-content)>div.admin-settings-grid{padding:0;border:0;border-radius:0;background:transparent;box-shadow:none}
.admin-settings-list{display:flex;flex-direction:column;gap:8px;margin:0}
.admin-settings-list div{display:flex;justify-content:space-between;gap:12px;align-items:center;padding-bottom:8px;border-bottom:1px solid #e7eeeb}
.admin-settings-list dt{color:#526861;font-size:.76rem;flex:1}
.admin-settings-list dd{font-size:.8rem;font-weight:600;color:#183e36;text-align:end;margin:0;overflow-wrap:anywhere;max-width:70%}
.admin-settings-badge{border-radius:8px;background:#e6f3ec;color:#226049;padding:4px 8px;font-size:.72rem;font-weight:600;display:inline-block}
.admin-settings-badge.warning{background:#fff2da;color:#815414}
.admin-settings-field{display:flex;flex-direction:column;gap:4px;min-width:0}
.admin-settings-field label{color:#304b42;font-size:.75rem;font-weight:600}
.admin-settings-field input,.admin-settings-field select{border:1px solid #cdded6;border-radius:9px;padding:9px 10px;font-size:.82rem;background:#fff;color:#183e36;width:100%;min-width:0}
.admin-settings-field input:focus-visible,.admin-settings-field select:focus-visible{outline:2px solid #478773;outline-offset:2px}
.admin-settings-form{display:flex;flex-direction:column;gap:10px}
.admin-settings-password-row{display:grid;grid-template-columns:1fr 1fr;gap:8px}
.admin-settings-submit{border:1px solid #316e59;border-radius:9px;padding:9px 14px;font-size:.8rem;font-weight:600;background:#316e59;color:white;align-self:start;min-height:42px}
.admin-settings-submit.secondary{background:#fff;color:#75523a;border-color:#ddcdbb}
.admin-settings-form[data-autosave-ready] .account-manual-save{display:none}
.admin-settings-status{font-size:.8rem;color:#24624c;min-height:1rem}
.admin-settings-links{margin-top:auto;display:flex;gap:8px;flex-wrap:wrap}
.admin-settings-links a{font-size:.78rem;border:1px solid #cdded6;border-radius:9px;padding:8px 10px;color:#245c48;background:#fff}

.admin-settings-card-head{display:flex;align-items:center;gap:9px;min-width:0}
.admin-settings-icon{width:34px;height:34px;flex:none;display:grid;place-items:center;background:#edf6ef;color:#2c7058;border-radius:9px}
.admin-settings-card h2{font-size:1.02rem;font-weight:650;line-height:1.35}
.admin-settings-card p{font-size:.83rem;line-height:1.5}
.admin-settings-identity-name{font-size:1.04rem;font-weight:650;color:#183e36;overflow-wrap:anywhere}
.admin-settings-list dt,.admin-settings-field label{font-size:.8rem}
.admin-settings-list dd{font-size:.84rem}
.admin-settings-field input,.admin-settings-field select{min-height:42px;font-size:.88rem}
.admin-settings-access-list{display:grid;gap:0;margin:0}
.admin-settings-access-list div{display:flex;align-items:center;justify-content:space-between;gap:8px;border-bottom:1px solid #e6eee8;padding:8px 0}
.admin-settings-access-list dt{font-size:.8rem;color:#3c5c4e;min-width:0}
.admin-settings-access-list dd{margin:0;text-align:end}
.admin-settings-badge.neutral{color:#52665e;background:#edf1ee}
.admin-settings-inline-note{display:flex;align-items:start;gap:7px;color:#346e55!important}.admin-settings-inline-note svg{flex:none;margin-top:2px}
.admin-settings-info{display:flex;align-items:center;flex-wrap:wrap;gap:7px 10px;border:1px solid #e0ebe3;border-radius:10px;background:#f1f7f2;padding:9px 11px;color:#355848;font-size:.77rem}
.admin-settings-info strong{font-weight:700;color:#245943}.admin-settings-info span{font-size:.76rem}
.admin-settings-live-dot{flex:none;display:inline-block;height:8px;width:8px;background:#3c9674;border-radius:50%}
.admin-settings-submit{font-size:.85rem}.admin-settings-links a{font-size:.8rem}
.admin-settings-links a:hover{background:#eef7f0}
.admin-settings-status:empty{display:none}

@media(min-width:1100px) and (max-height:790px){
.admin-settings-heading h1{font-size:1.8rem}
.admin-settings-grid{gap:8px}
.admin-settings-card{padding:12px;gap:8px}.admin-settings-icon{width:30px;height:30px}.admin-settings-info{padding:6px 9px}
.admin-settings-heading{margin-bottom:8px}
.admin-settings-list{gap:4px}
.admin-settings-list div{padding-bottom:5px}
.admin-settings-form{gap:6px}
}
@media(max-width:1050px){.admin-settings-card{grid-column:span 6}}
@media(max-width:650px){.admin-settings-grid{display:flex;flex-direction:column}.admin-settings-password-row{grid-template-columns:1fr}.admin-settings-heading{align-items:start}.admin-settings-field input,.admin-settings-field select{font-size:1rem}.admin-settings-submit{min-height:44px;width:100%}}
</style>
@endpush
@section('content')
<div class="admin-settings-heading">
    <div>
        <h1 data-admin-settings-i18n="settings">{{ __('admin_settings.settings') }}</h1>
        <p data-admin-settings-i18n="description">{{ __('admin_settings.description') }}</p>
    </div>
    <span class="admin-settings-badge" data-auth-i18n="account_admin_role">{{ __('auth_ui.account_admin_role') }}</span>
</div>
@if(session('admin_settings_status'))
<p role="status" class="admin-settings-status mb-3" data-admin-settings-i18n="{{ session('admin_settings_status') }}">{{ __('admin_settings.'.session('admin_settings_status')) }}</p>
@endif
@if($errors->any())
<div class="mb-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
@endif
<div class="admin-settings-grid">
    <section class="admin-settings-card" data-account-panel="identity">
        <div class="admin-settings-card-head"><span class="admin-settings-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2 M16 8a4 4 0 1 1-8 0 4 4 0 0 1 8 0"/></svg></span><h2 data-auth-i18n="account_identity">{{ __('auth_ui.account_identity') }}</h2></div>
        <p data-admin-settings-i18n="identity_note">{{ __('admin_settings.identity_note') }}</p>
        <strong class="admin-settings-identity-name">{{ $user->name }}</strong>
        <dl class="admin-settings-list">
            <div><dt data-auth-i18n="email_label">{{ __('auth_ui.email_label') }}</dt><dd dir="ltr">{{ $user->email }}</dd></div>
            <div><dt data-auth-i18n="account_email_verification">{{ __('auth_ui.account_email_verification') }}</dt><dd class="admin-settings-badge {{ $user->hasVerifiedEmail()?'':'warning' }}" data-auth-i18n="{{ $user->hasVerifiedEmail()?'account_verified':'account_unverified' }}">{{ __($user->hasVerifiedEmail()?'auth_ui.account_verified':'auth_ui.account_unverified') }}</dd></div>
            <div><dt data-auth-i18n="account_status">{{ __('auth_ui.account_status') }}</dt><dd data-auth-i18n="account_active">{{ __('auth_ui.account_active') }}</dd></div>
        </dl>
    </section>
    <section class="admin-settings-card">
        <div class="admin-settings-card-head"><span class="admin-settings-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h16M8 3v6M16 9v6M8 15v6"/></svg></span><h2 data-admin-settings-i18n="preferences">{{ __('admin_settings.preferences') }}</h2></div>
        <p data-admin-settings-i18n="preferences_note">{{ __('admin_settings.preferences_note') }}</p>
        <form class="admin-settings-form" method="POST" action="{{ route('account.locale') }}" data-account-locale-form>
            @csrf
            <div class="admin-settings-field">
                <label for="preferred_locale" data-auth-i18n="language_label">{{ __('auth_ui.language_label') }}</label>
                <select id="preferred_locale" name="preferred_locale" data-auth-locale-select required>
                    @foreach(config('pharmasis_identity.locale_meta',[]) as $code=>$meta)
                    <option value="{{ $code }}" @selected(($user->preferred_locale ?? app()->getLocale())===$code)>{{ $meta['native'] }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="admin-settings-submit account-manual-save" data-auth-i18n="account_save">{{ __('auth_ui.account_save') }}</button>
        </form>
        <p class="admin-settings-inline-note"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg><span data-admin-settings-i18n="language_note">{{ __('admin_settings.language_note') }}</span></p>
        <p data-account-locale-feedback role="status" aria-live="polite" class="admin-settings-status"></p>
    </section>
    <section class="admin-settings-card" data-account-panel="access">
        <div class="admin-settings-card-head"><span class="admin-settings-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z M9 12l2 2 4-4"/></svg></span><h2 data-auth-i18n="account_access">{{ __('auth_ui.account_access') }}</h2></div>
        <p data-admin-settings-i18n="access_note">{{ __('admin_settings.access_note') }}</p>
        <dl class="admin-settings-access-list">
            <div><dt data-admin-settings-i18n="google_label">{{ __('admin_settings.google_label') }}</dt><dd><span class="admin-settings-badge neutral" data-admin-settings-i18n="google_disabled">{{ __('admin_settings.google_disabled') }}</span></dd></div>
            <div><dt data-admin-settings-i18n="mfa_label">{{ __('admin_settings.mfa_label') }}</dt><dd><span class="admin-settings-badge warning" data-admin-settings-i18n="not_available">{{ __('admin_settings.not_available') }}</span></dd></div>
        </dl>
        <div class="admin-settings-links">
            <a href="{{ route('admin.users.index') }}" data-auth-i18n="account_users">{{ __('auth_ui.account_users') }}</a>
            <a href="{{ route('admin.verifications.index') }}" data-auth-i18n="account_verification_queue">{{ __('auth_ui.account_verification_queue') }}</a>
        </div>
    </section>
    <section class="admin-settings-card wide">
        <div class="admin-settings-card-head"><span class="admin-settings-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 14a4 4 0 1 0 7.8 1H22v-4h-3V8h-4v4h-3.2A4 4 0 0 0 4 14Z"/></svg></span><h2 data-admin-settings-i18n="password_change">{{ __('admin_settings.password_change') }}</h2></div>
        <p data-admin-settings-i18n="password_note">{{ __('admin_settings.password_note') }}</p><div class="admin-settings-info"><strong data-admin-settings-i18n="password_rule">{{ __('admin_settings.password_rule') }}</strong><span data-admin-settings-i18n="password_effect">{{ __('admin_settings.password_effect') }}</span></div>
        <form class="admin-settings-form" method="POST" action="{{ route('account.settings.password') }}">
            @csrf
            <div class="admin-settings-field"><label for="settings-current-password" data-admin-settings-i18n="current_password">{{ __('admin_settings.current_password') }}</label><input id="settings-current-password" type="password" name="current_password" autocomplete="current-password" required maxlength="255"></div>
            <div class="admin-settings-password-row">
                <div class="admin-settings-field"><label for="settings-new-password" data-admin-settings-i18n="new_password">{{ __('admin_settings.new_password') }}</label><input id="settings-new-password" type="password" name="password" autocomplete="new-password" required minlength="12" maxlength="72"></div>
                <div class="admin-settings-field"><label for="settings-confirm-password" data-auth-i18n="password_confirm_label">{{ __('auth_ui.password_confirm_label') }}</label><input id="settings-confirm-password" type="password" name="password_confirmation" autocomplete="new-password" required minlength="12" maxlength="72"></div>
            </div>
            <button type="submit" class="admin-settings-submit" data-admin-settings-i18n="password_change">{{ __('admin_settings.password_change') }}</button>
        </form>
    </section>
    <section class="admin-settings-card wide">
        <div class="admin-settings-card-head"><span class="admin-settings-icon" aria-hidden="true"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 4h18v12H3z M8 20h8m-4-4v4"/></svg></span><h2 data-admin-settings-i18n="sessions">{{ __('admin_settings.sessions') }}</h2></div>
        <p data-admin-settings-i18n="sessions_note">{{ __('admin_settings.sessions_note') }}</p><div class="admin-settings-info session-info"><span class="admin-settings-live-dot" aria-hidden="true"></span><strong data-admin-settings-i18n="session_active">{{ __('admin_settings.session_active') }}</strong><span data-admin-settings-i18n="session_keep">{{ __('admin_settings.session_keep') }}</span></div>
        <form class="admin-settings-form" method="POST" action="{{ route('account.settings.sessions') }}">
            @csrf
            <div class="admin-settings-field"><label for="sessions-password" data-admin-settings-i18n="current_password">{{ __('admin_settings.current_password') }}</label><input id="sessions-password" type="password" name="current_password" autocomplete="current-password" required maxlength="255"></div>
            <button type="submit" class="admin-settings-submit secondary" data-admin-settings-i18n="sessions_revoke">{{ __('admin_settings.sessions_revoke') }}</button>
        </form>
    </section>
</div>
@push('scripts')
@php $settingsI18n=[];foreach(array_keys(config('pharmasis_identity.locale_meta',[])) as $locale) $settingsI18n[$locale]=trans('admin_settings',[],$locale); @endphp
<script>
(() => {
 const dict = @json($settingsI18n);
 const form = document.querySelector('[data-account-locale-form]');
 const select = form?.querySelector('select'), feedback = document.querySelector('[data-account-locale-feedback]');
 if(!form || !select || !feedback || !window.fetch) return;
 window.addEventListener('pharmasis:languageChanged',event=>{
  const labels=dict[event.detail.lang]||dict.en||{};
  document.querySelectorAll('[data-admin-settings-i18n]').forEach(node=>{ const label=labels[node.dataset.adminSettingsI18n]; if(label) node.textContent=label; });
  if(labels.settings) document.title=labels.settings+' | Pharmasis';
 });
 let saved=select.value,busy=false,reverting=false;
 function say(key){feedback.dataset.authI18n=key;feedback.textContent=window.__PHARMASIS_AUTH_I18N__?.[document.documentElement.lang]?.[key]||'';}
 async function save(){
  if(reverting||busy||select.value===saved)return;
  busy=true;const requested=select.value,body=new FormData(form);select.disabled=true;say('account_saving');
  try{
   const response=await fetch(form.action,{method:'POST',body,credentials:'same-origin',headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}});
   const data=await response.json();if(!response.ok||!data.success||data.locale!==requested)throw new Error('not saved');
   saved=requested;say('account_language_saved');
  }catch(_){reverting=true;select.value=saved;select.dispatchEvent(new Event('change',{bubbles:true}));say('account_language_error');reverting=false;}
  finally{select.disabled=false;busy=false;}
 }
 form.setAttribute('data-autosave-ready','');
 select.addEventListener('change',save);form.addEventListener('submit',event=>{event.preventDefault();save();});
})();
</script>
@endpush
@endsection
