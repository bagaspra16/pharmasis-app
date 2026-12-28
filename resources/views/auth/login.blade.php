@extends('layouts.auth')

@section('title', __('auth_ui.sign_in_title'))
@section('auth_title_key', 'sign_in_title')

@php
    $emailMode = $errors->hasAny(['email', 'password']) || old('email') !== null;
@endphp

@section('content')
    <header class="mb-6">
        @include('auth.partials.heading', ['text' => __('auth_ui.sign_in_heading'), 'i18nKey' => 'sign_in_heading'])
        <p class="mt-1.5 text-sm text-ink-600 leading-relaxed" data-auth-i18n="sign_in_subtitle">{{ __('auth_ui.sign_in_subtitle') }}</p>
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
                <span data-auth-i18n="continue_with_email">{{ __('auth_ui.continue_with_email') }}</span>
            </button>
        </div>

        {{-- View 2: Email sign-in form (mutually exclusive) --}}
        <div id="email-auth-panel" data-auth-panel="email" class="auth-panel {{ $emailMode ? 'is-active' : '' }}" @if (!$emailMode) hidden inert @endif>
            <div class="mb-4">
                <button type="button" data-auth-switch-to="google" aria-controls="google-auth-panel" class="auth-back-link">
                    <svg class="w-3.5 h-3.5 shrink-0 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span data-auth-i18n="back_to_google">{{ __('auth_ui.back_to_google') }}</span>
                </button>
            </div>

            <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="email" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="email_label">{{ __('auth_ui.email_label') }}</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                        inputmode="email" @if ($errors->has('email')) aria-invalid="true" @endif
                        class="auth-input" />
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2 mb-1.5">
                        <label for="password" class="block text-xs font-semibold text-ink-800" data-auth-i18n="password_label">{{ __('auth_ui.password_label') }}</label>
                        <a href="{{ route('password.request') }}" data-auth-i18n="forgot_password"
                            class="text-xs font-medium text-primary-deep hover:underline rounded">
                            {{ __('auth_ui.forgot_password') }}
                        </a>
                    </div>
                    @include('auth.partials.password-input', ['id' => 'password', 'name' => 'password', 'autocomplete' => 'current-password'])
                </div>

                <label class="inline-flex items-center gap-2 text-xs text-ink-600 cursor-pointer select-none pt-0.5">
                    <input type="checkbox" name="remember" class="w-4 h-4 rounded border-slate-300 accent-[#1f6d70]" />
                    <span data-auth-i18n="remember_me">{{ __('auth_ui.remember_me') }}</span>
                </label>

                <button type="submit" class="auth-btn-primary mt-1" data-auth-i18n="sign_in_submit">{{ __('auth_ui.sign_in_submit') }}</button>
            </form>
        </div>
    </div>

    <p class="mt-6 text-center text-sm text-ink-600">
        <span data-auth-i18n="new_here">{{ __('auth_ui.new_here') }}</span>
        <a href="{{ route('register') }}" data-auth-i18n="create_account_link"
            class="font-semibold text-primary-deep hover:underline ms-1">{{ __('auth_ui.create_account_link') }}</a>
    </p>
@endsection
