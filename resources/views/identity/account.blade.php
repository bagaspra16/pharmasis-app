@extends($user->isSuperAdmin() ? 'layouts.admin' : 'layouts.auth')
@section('title', __('auth_ui.nav_account'))
@section('auth_title_key', 'nav_account')
@section('auth_width', 'max-w-[660px]')

@push('head')
<style>
    .account-tabs { display:flex; gap:.25rem; padding:.25rem; border:1px solid #dce8e7; background:#f2f8f7; border-radius:.8rem; }
    .account-tab { flex:1; min-width:0; padding:.65rem .4rem; min-height:44px; text-align:center; font-size:.82rem; font-weight:600; color:#62777c; border-radius:.6rem; transition:background 160ms ease,color 160ms ease; }
    .account-tab[aria-selected="true"] { background:#fff; color:#1f6d70; box-shadow:0 1px 4px rgba(11,31,36,.10); }
    .account-row { display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; padding:.8rem 0; border-bottom:1px solid #e6eeee; min-width:0; }
    .account-row dt { color:#536970; font-size:.8rem; flex:0 1 42%; }
    .account-row dd { color:#16323a; font-weight:500; font-size:.82rem; text-align:end; min-width:0; overflow-wrap:anywhere; }
    .account-section { padding:1.1rem 0; border-bottom:1px solid #e6eeee; }
    .account-section:last-child { border-bottom:0; padding-bottom:0; }
    .account-chip { display:inline-block; padding:.2rem .55rem; background:#eef7f5; color:#206f68; border-radius:99px; font-size:.72rem; font-weight:600; }
    .account-action { display:inline-flex; align-items:center; gap:.4rem; min-height:44px; font-size:.82rem; font-weight:600; color:#1f6d70; text-decoration:none; border-radius:.55rem; padding:.4rem .15rem; }
    .account-action:hover { text-decoration:underline; }
    .account-locale-form { display:grid; grid-template-columns:minmax(0,1fr) auto; gap:.5rem; align-items:end; }
    .account-locale-form .auth-btn-secondary { width:auto; padding-inline:1rem; min-width:78px; }
    .account-locale-form[data-autosave-ready] .account-manual-save { display:none; }
    .account-locale-form[data-autosave-ready] { grid-template-columns:minmax(0,1fr); }
    [data-account-tabs] { display:none; }
    html[data-account-enhanced] [data-account-tabs] { display:flex; }
    html[data-account-enhanced] [data-account-panel][data-inactive] { display:none; }
    @media (prefers-reduced-motion: reduce) { .account-tab { transition:none; } }
</style>
<script>
    document.documentElement.setAttribute('data-account-enhanced','');
    window.pharmasisAccountFailOpen = setTimeout(() => document.documentElement.removeAttribute('data-account-enhanced'),2500);
</script>
@endpush

@section('content')
@php
    $roleKey = match($user->role) {
        \App\Models\User::ROLE_SUPER_ADMIN => 'account_admin_role',
        \App\Models\User::ROLE_CLINICIAN => 'account_clinician_role',
        default => 'account_patient_role',
    };
    $statusKey = $user->isActive() ? 'account_active' : 'account_suspended_status';
    $flashMap = [
        'Language preference updated.' => 'account_language_saved',
        'Preferences saved.' => 'account_preferences_saved',
        'Onboarding skipped. You can update preferences anytime.' => 'account_onboarding_skipped',
        'Google account linked securely.' => 'account_google_linked',
        'Google account unlinked.' => 'account_google_unlinked',
    ];
@endphp
<div class="{{ $user->isSuperAdmin() ? 'admin-settings-shell' : '' }}">
<div class="flex items-start justify-between gap-3 mb-5">
    <div class="min-w-0">
        <h1 class="font-display text-[2.1rem] sm:text-[2.5rem] leading-tight text-ink-900" data-auth-brand-heading="account_heading">@foreach(explode('Pharmasis', __('auth_ui.account_heading')) as $index=>$part)@if($index > 0)<span class="text-primary-deep">Pharmasis</span>@endif{{ $part }}@endforeach</h1>
        <p class="text-sm font-semibold text-ink-800 mt-2 break-words">{{ $user->name }}</p>
        <span class="account-chip mt-2" data-auth-i18n="{{ $roleKey }}">{{ __('auth_ui.'.$roleKey) }}</span>
    </div>
    @unless($user->isSuperAdmin())
    <form data-logout-confirm method="POST" action="{{ route('logout') }}" class="shrink-0">
        @csrf
        <button type="submit" class="auth-back-link min-h-11 text-xs px-1" data-auth-i18n="sign_out">{{ __('auth_ui.sign_out') }}</button>
    </form>
    @endunless
</div>

@if(session('status'))
    @php $flashKey = session('status_key') ?: ($flashMap[session('status')] ?? null); @endphp
    <p class="text-sm text-primary-deep mb-4" role="status" @if($flashKey) data-auth-i18n="{{ $flashKey }}" @endif>{{ $flashKey ? __('auth_ui.'.$flashKey) : session('status') }}</p>
@endif
@if ($errors->any())
    <div class="mb-4 rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800" role="alert">
        @foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach
    </div>
@endif
<div class="account-tabs" @if($user->isSuperAdmin()) style="display:none" @endif data-account-tabs role="tablist" aria-label="{{ __('auth_ui.nav_account') }}" data-auth-i18n-aria="nav_account">
    <button id="account-tab-identity" type="button" role="tab" aria-controls="account-panel-identity" aria-selected="true" class="account-tab" data-account-tab="identity" data-auth-i18n="account_identity">{{ __('auth_ui.account_identity') }}</button>
    <button id="account-tab-access" type="button" role="tab" aria-controls="account-panel-access" aria-selected="false" tabindex="-1" class="account-tab" data-account-tab="access" data-auth-i18n="account_access">{{ __('auth_ui.account_access') }}</button>
</div>
<div data-account-window>
    <section id="account-panel-identity" role="tabpanel" aria-labelledby="account-tab-identity" data-account-panel="identity">
        <dl>
            <div class="account-row">
                <dt data-auth-i18n="email_label">{{ __('auth_ui.email_label') }}</dt>
                <dd dir="ltr">{{ $user->email }}</dd>
            </div>
            <div class="account-row">
                <dt data-auth-i18n="account_email_verification">{{ __('auth_ui.account_email_verification') }}</dt>
                <dd>@if ($user->hasVerifiedEmail())
                    <span class="account-chip" data-auth-i18n="account_verified">{{ __('auth_ui.account_verified') }}</span>
                @else
                    <a href="{{ route('verification.notice') }}" class="text-amber-800 underline" data-auth-i18n="account_unverified">{{ __('auth_ui.account_unverified') }}</a>
                @endif</dd>
            </div>
            <div class="account-row">
                <dt data-auth-i18n="account_status">{{ __('auth_ui.account_status') }}</dt>
                <dd data-auth-i18n="{{ $statusKey }}">{{ __('auth_ui.'.$statusKey) }}</dd>
            </div>
        </dl>
        <div class="account-section">
            <form method="POST" action="{{ route('account.locale') }}" class="account-locale-form" data-account-locale-form>
                @csrf
                <div class="min-w-0">
                    <label for="preferred_locale" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="language_label">{{ __('auth_ui.language_label') }}</label>
                    <select id="preferred_locale" name="preferred_locale" class="auth-input bg-white" data-auth-locale-select required>
                        @foreach (config('pharmasis_identity.locale_meta', []) as $code => $meta)
                            <option value="{{ $code }}" @selected($user->preferred_locale === $code)>{{ $meta['native'] }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="auth-btn-secondary account-manual-save" data-auth-i18n="account_save">{{ __('auth_ui.account_save') }}</button>
            </form>
            <p data-account-locale-feedback aria-live="polite" role="status" class="text-xs text-primary-deep mt-2 min-h-[1rem]"></p>
        </div>
        <div class="account-section">
            <h2 class="text-sm font-semibold text-ink-900 mb-2" data-auth-i18n="account_google">{{ __('auth_ui.account_google') }}</h2>
            @if ($googleIdentity)
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="min-w-0">
                        <span class="account-chip" data-auth-i18n="account_linked">{{ __('auth_ui.account_linked') }}</span>
                        <p class="text-xs text-ink-600 mt-1 break-all" dir="ltr">{{ $googleIdentity->provider_email }}</p>
                    </div>
                    <form method="POST" action="{{ route('auth.google.disconnect') }}">
                        @csrf
                        <button type="submit" class="account-action text-rose-700" data-auth-i18n="account_disconnect">{{ __('auth_ui.account_disconnect') }}</button>
                    </form>
                </div>
            @elseif ($user->role === \App\Models\User::ROLE_SUPER_ADMIN)
                <p class="text-sm text-ink-600 leading-relaxed" data-auth-i18n="account_admin_password">{{ __('auth_ui.account_admin_password') }}</p>
            @elseif ($googleEnabled)
                <a href="{{ route('auth.google.redirect') }}" class="account-action" data-auth-i18n="account_link_google">{{ __('auth_ui.account_link_google') }}</a>
            @else
                <p class="text-sm text-ink-600" data-auth-i18n="google_not_configured">{{ __('auth_ui.google_not_configured') }}</p>
            @endif
        </div>
    </section>
    <section @if($user->isSuperAdmin()) style="display:none" @endif id="account-panel-access" role="tabpanel" aria-labelledby="account-tab-access" data-account-panel="access" data-inactive>
        @if ($user->isSuperAdmin())
            <div class="account-section">
                <h2 class="text-base font-semibold text-ink-900 mb-1" data-auth-i18n="account_admin_governance">{{ __('auth_ui.account_admin_governance') }}</h2>
                <p class="text-sm text-ink-600 leading-relaxed mb-4" data-auth-i18n="account_admin_desc">{{ __('auth_ui.account_admin_desc') }}</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    <a href="{{ route('admin.verifications.index') }}" class="auth-btn-primary text-center px-3" data-auth-i18n="account_verification_queue">{{ __('auth_ui.account_verification_queue') }}</a>
                    <a href="{{ route('admin.users.index') }}" class="auth-btn-secondary text-center px-3" data-auth-i18n="account_users">{{ __('auth_ui.account_users') }}</a>
                </div>
            </div>
        @else
            <div class="account-section">
                <h2 class="text-base font-semibold text-ink-900 mb-2" data-auth-i18n="account_clinician_verification">{{ __('auth_ui.account_clinician_verification') }}</h2>
                @if ($user->clinicianProfile)
                    @php
                        $currentStatus = $user->clinicianProfile->verification_status;
                        if ($currentStatus === 'verified' && !$user->clinicianProfile->isCurrentlyVerified()) $currentStatus = 'expired';
                        $verificationState = 'account_status_'.$currentStatus;
                    @endphp
                    <span class="account-chip" data-auth-i18n="{{ $verificationState }}">{{ __('auth_ui.'.$verificationState) }}</span>
                    @if($user->clinicianProfile->is_synthetic)<span class="ms-1 text-xs text-amber-800" data-auth-i18n="account_synthetic">{{ __('auth_ui.account_synthetic') }}</span>@endif
                    @if($user->clinicianProfile->status_reason)
                        <p class="text-xs text-ink-500 mt-3" data-auth-i18n="account_notes">{{ __('auth_ui.account_notes') }}</p>
                        <p class="text-sm text-ink-600 mt-1 break-words">{{ $user->clinicianProfile->status_reason }}</p>
                    @endif
                    <div class="grid grid-cols-1 gap-2 mt-4">
                        <a href="{{ route('clinician.apply.show') }}" class="auth-btn-secondary" data-auth-i18n="account_view_application">{{ __('auth_ui.account_view_application') }}</a>
                        @if ($user->isVerifiedClinician())
                        <a href="{{ route('clinician.workspace') }}" class="auth-btn-primary" data-auth-i18n="account_open_workspace">{{ __('auth_ui.account_open_workspace') }}</a>
                        @endif
                    </div>
                @else
                    <p class="text-sm text-ink-600 leading-relaxed mb-4" data-auth-i18n="account_clinician_desc">{{ __('auth_ui.account_clinician_desc') }}</p>
                    <a href="{{ route('clinician.apply.show') }}" class="auth-btn-secondary" data-auth-i18n="account_apply_clinician">{{ __('auth_ui.account_apply_clinician') }}</a>
                @endif
            </div>
        @endif
    </section>
</div>
</div>
@push('scripts')
<script>
(() => {
    const root = document.documentElement;
    const tabs = Array.from(document.querySelectorAll('[data-account-tab]'));
    const panels = Array.from(document.querySelectorAll('[data-account-panel]'));
    if (!tabs.length || !panels.length) return;
    const reduced = matchMedia('(prefers-reduced-motion: reduce)');
    const container = document.querySelector('[data-account-window]');
    let animation;
    function show(name, animate=true) {
        const before = container.getBoundingClientRect().height;
        animation?.cancel();
        tabs.forEach(tab => {
            const active = tab.dataset.accountTab === name;
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.tabIndex = active ? 0 : -1;
        });
        panels.forEach(panel => {
            const active = panel.dataset.accountPanel === name;
            panel.toggleAttribute('data-inactive', !active);
            panel.inert = !active;
            panel.setAttribute('aria-hidden', active ? 'false' : 'true');
        });
        const incoming = panels.find(panel => panel.dataset.accountPanel === name);
        const after = container.getBoundingClientRect().height;
        if (animate && !reduced.matches && typeof container.animate === 'function') {
            animation = container.animate([{height:before+'px'},{height:after+'px'}], {duration:220,easing:'cubic-bezier(.22,1,.36,1)'});
            incoming?.animate([{opacity:0,transform:'translateY(5px)'},{opacity:1,transform:'translateY(0)'}], {duration:220,easing:'cubic-bezier(.22,1,.36,1)'});
        }
    }
    tabs.forEach((tab,index) => {
        tab.addEventListener('click', () => show(tab.dataset.accountTab));
        tab.addEventListener('keydown', event => {
            if (!['ArrowLeft','ArrowRight','Home','End'].includes(event.key)) return;
            event.preventDefault();
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length-1 : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
            tabs[next].focus(); show(tabs[next].dataset.accountTab);
        });
    });
    show('identity',false);
    clearTimeout(window.pharmasisAccountFailOpen);

    const form = document.querySelector('[data-account-locale-form]');
    const select = form?.querySelector('select');
    const feedback = document.querySelector('[data-account-locale-feedback]');
    if (!form || !select || !feedback || !window.fetch) return;
    let saved = select.value, reverting = false, busy = false;
    function say(key) {
        feedback.dataset.authI18n = key;
        feedback.textContent = window.__PHARMASIS_AUTH_I18N__?.[root.lang]?.[key] || window.__PHARMASIS_AUTH_I18N__?.en?.[key] || '';
    }
    async function save() {
        if (reverting || busy || select.value === saved) return;
        busy = true;
        const requested = select.value;
        // FormData must be captured before disabling the control.
        const body = new FormData(form);
        select.disabled = true; say('account_saving');
        try {
            const response = await fetch(form.action,{method:'POST',body,credentials:'same-origin',headers:{'Accept':'application/json','X-Requested-With':'XMLHttpRequest'}});
            const data = await response.json();
            if (!response.ok || !data.success || data.locale !== requested) throw new Error('not saved');
            saved = requested; say('account_language_saved');
        } catch (_) {
            reverting = true;
            select.value = saved;
            select.dispatchEvent(new Event('change',{bubbles:true}));
            say('account_language_error');
            reverting = false;
        } finally {
            select.disabled = false;
            busy = false;
        }
    }
    form.setAttribute('data-autosave-ready','');
    select.addEventListener('change',save);
    form.addEventListener('submit',event=>{event.preventDefault();save();});
})();
</script>
@endpush
@endsection
