@extends('layouts.auth')

@section('title', __('auth_ui.reauth_title'))
@section('auth_title_key', 'reauth_title')

@section('content')
    <header class="mb-6">
        <p class="text-[11px] font-semibold uppercase tracking-[0.14em] text-amber-800 mb-1.5" data-auth-i18n="reauth_kicker">{{ __('auth_ui.reauth_kicker') }}</p>
        <h1 class="font-display text-[2rem] leading-[1.12] text-ink-900" data-auth-i18n="reauth_heading">{{ __('auth_ui.reauth_heading') }}</h1>
        <p class="mt-1.5 text-sm text-ink-600 leading-relaxed" data-auth-i18n="reauth_subtitle">{{ __('auth_ui.reauth_subtitle') }}</p>
    </header>

    @include('auth.partials.alerts')

    <form method="POST" action="{{ route('auth.reauth.confirm') }}" class="space-y-4">
        @csrf
        <div>
            <label for="password" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="password_label">{{ __('auth_ui.password_label') }}</label>
            @include('auth.partials.password-input', ['id' => 'password', 'name' => 'password', 'autocomplete' => 'current-password'])
        </div>

        <button type="submit" class="auth-btn-primary" data-auth-i18n="reauth_submit">{{ __('auth_ui.reauth_submit') }}</button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-600">
        <a href="{{ route('account.show') }}" data-auth-i18n="back_to_account" class="font-medium text-primary-deep hover:underline">{{ __('auth_ui.back_to_account') }}</a>
    </p>
@endsection
