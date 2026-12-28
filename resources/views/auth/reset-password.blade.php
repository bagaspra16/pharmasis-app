@extends('layouts.auth')

@section('title', __('auth_ui.reset_title'))
@section('auth_title_key', 'reset_title')

@section('content')
    <header class="mb-6">
        <h1 class="font-display text-[2rem] leading-[1.12] text-ink-900" data-auth-i18n="reset_heading">{{ __('auth_ui.reset_heading') }}</h1>
        <p class="mt-1.5 text-sm text-ink-600 leading-relaxed" data-auth-i18n="reset_subtitle">{{ __('auth_ui.reset_subtitle') }}</p>
    </header>

    @include('auth.partials.alerts')

    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}" />

        <div>
            <label for="email" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="email_label">{{ __('auth_ui.email_label') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email', $email) }}" required autocomplete="email"
                inputmode="email" @if ($errors->has('email')) aria-invalid="true" @endif
                class="auth-input" />
        </div>

        <div>
            <label for="password" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="password_new_label">{{ __('auth_ui.password_new_label') }}</label>
            @include('auth.partials.password-input', ['id' => 'password', 'name' => 'password', 'autocomplete' => 'new-password', 'describedBy' => 'reset-password-hint'])
            <p id="reset-password-hint" data-auth-i18n="password_hint" class="mt-1 text-[11px] text-ink-500">{{ __('auth_ui.password_hint') }}</p>
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="password_confirm_label">{{ __('auth_ui.password_confirm_label') }}</label>
            @include('auth.partials.password-input', ['id' => 'password_confirmation', 'name' => 'password_confirmation', 'autocomplete' => 'new-password'])
        </div>

        <button type="submit" class="auth-btn-primary" data-auth-i18n="reset_submit">{{ __('auth_ui.reset_submit') }}</button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-600">
        <a href="{{ route('login') }}" data-auth-i18n="back_to_sign_in" class="font-semibold text-primary-deep hover:underline">{{ __('auth_ui.back_to_sign_in') }}</a>
    </p>
@endsection
