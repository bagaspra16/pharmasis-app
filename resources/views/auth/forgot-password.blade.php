@extends('layouts.auth')

@section('title', __('auth_ui.forgot_title'))
@section('auth_title_key', 'forgot_title')

@section('content')
    <header class="mb-6">
        <h1 class="font-display text-[2rem] leading-[1.12] text-ink-900" data-auth-i18n="forgot_heading">{{ __('auth_ui.forgot_heading') }}</h1>
        <p class="mt-1.5 text-sm text-ink-600 leading-relaxed" data-auth-i18n="forgot_subtitle">{{ __('auth_ui.forgot_subtitle') }}</p>
    </header>

    @include('auth.partials.alerts')

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf
        <div>
            <label for="email" class="block text-xs font-semibold text-ink-800 mb-1.5" data-auth-i18n="email_label">{{ __('auth_ui.email_label') }}</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                inputmode="email" @if ($errors->has('email')) aria-invalid="true" @endif
                class="auth-input" />
        </div>

        <button type="submit" class="auth-btn-primary" data-auth-i18n="forgot_submit">{{ __('auth_ui.forgot_submit') }}</button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-600">
        <a href="{{ route('login') }}" data-auth-i18n="back_to_sign_in" class="font-semibold text-primary-deep hover:underline">{{ __('auth_ui.back_to_sign_in') }}</a>
    </p>
@endsection
