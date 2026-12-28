@extends('layouts.auth')

@section('title', __('auth_ui.register_title'))
@section('auth_title_key', 'register_title')

@php
    $localeMeta = config('pharmasis_identity.locale_meta', []);
    $emailMode = $errors->hasAny(['name', 'email', 'password', 'password_confirmation', 'preferred_locale'])
        || old('name') !== null
        || old('email') !== null;
    $selectedLocale = old('preferred_locale', app()->getLocale());
@endphp

@section('content')
    <header class="mb-6">
        @include('auth.partials.heading', ['text' => __('auth_ui.register_heading'), 'i18nKey' => 'register_heading'])
        <p class="mt-1.5 text-sm text-ink-600 leading-relaxed" data-auth-i18n="register_subtitle">{{ __('auth_ui.register_subtitle') }}</p>
    </header>

    @include('auth.partials.alerts')

    <div data-auth-switcher data-initial-mode="{{ $emailMode ? 'email' : 'google' }}" data-mode="{{ $emailMode ? 'email' : 'google' }}" class="auth-switcher">
        {{-- View 1: Google-first --}}
        <div id="google-auth-panel" data-auth-panel="google" class="auth-panel {{ $emailMode ? '' : 'is-active' }}" @if ($emailMode) hidden inert @endif>
            @include('auth.partials.google-button', ['googleEnabled' => $googleEnabled])

            <div class="relative my-5 flex items-center" aria-hidden="true">
                <div class="flex-1 border-t border-slate-200/90"></div>
                <span data-auth-i18n="or_divider" class="px-3 text-[11px] font-medium uppercase tracking-[0.08em] text-ink-500">{{ __('auth_ui.or_divider') }}</span>
                <div class="flex-1 border-t border-slate-200/90"></div>
            </div>

            <button type="button" data-auth-switch-to="email" aria-controls="email-auth-panel" class="auth-btn-secondary">
                <svg class="w-4 h-4 shrink-0 text-primary-deep" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="14" rx="2.5" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="m4 7 8 6 8-6" />
                </svg>
                <span data-auth-i18n="register_with_email">{{ __('auth_ui.register_with_email') }}</span>
            </button>
        </div>

        {{-- View 2: Manual registration form (mutually exclusive) --}}
        <div id="email-auth-panel" data-auth-panel="email" class="auth-panel {{ $emailMode ? 'is-active' : '' }}" @if (!$emailMode) hidden inert @endif>
            <div class="mb-4">
                <button type="button" data-auth-switch-to="google" aria-controls="google-auth-panel" class="auth-back-link">
                    <svg class="w-3.5 h-3.5 shrink-0 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span data-auth-i18n="back_to_google">{{ __('auth_ui.back_to_google') }}</span>
                </button>
            </div>

            <form method="POST" action="{{ route('register.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="name" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="name_label">{{ __('auth_ui.name_label') }}</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="name"
                        @if ($errors->has('name')) aria-invalid="true" @endif
                        class="auth-input" />
                </div>

                <div>
                    <label for="email" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="email_label">{{ __('auth_ui.email_label') }}</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                        inputmode="email" @if ($errors->has('email')) aria-invalid="true" @endif
                        class="auth-input" />
                </div>

                <div>
                    <label for="password" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="password_new_label">{{ __('auth_ui.password_new_label') }}</label>
                    @include('auth.partials.password-input', ['id' => 'password', 'name' => 'password', 'autocomplete' => 'new-password', 'describedBy' => 'password-hint'])
                    <p id="password-hint" data-auth-i18n="password_hint" class="mt-1 text-[11px] text-ink-500">{{ __('auth_ui.password_hint') }}</p>
                </div>

                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="password_confirm_label">{{ __('auth_ui.password_confirm_label') }}</label>
                    @include('auth.partials.password-input', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'autocomplete' => 'new-password'])
                </div>

                <div>
                    <label for="preferred_locale" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="language_label">{{ __('auth_ui.language_label') }}</label>
                    <select id="preferred_locale" name="preferred_locale" data-auth-locale-select class="auth-input bg-white">
                        @foreach ($localeMeta as $code => $meta)
                            <option value="{{ $code }}" @selected($selectedLocale === $code)>{{ $meta['native'] }}</option>
                        @endforeach
                    </select>
                </div>

                <button type="submit" class="auth-btn-primary mt-1" data-auth-i18n="register_submit">{{ __('auth_ui.register_submit') }}</button>
            </form>
        </div>
    </div>

    <p class="mt-6 text-center text-sm text-ink-600">
        <span data-auth-i18n="have_account">{{ __('auth_ui.have_account') }}</span>
        <a href="{{ route('login') }}" data-auth-i18n="sign_in_link"
            class="font-semibold text-primary-deep hover:underline ms-1">{{ __('auth_ui.sign_in_link') }}</a>
    </p>
@endsection
