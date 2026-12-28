@extends('layouts.auth')

@section('title', __('auth_ui.verify_title'))
@section('auth_title_key', 'verify_title')

@section('content')
    <header class="mb-6">
        <h1 class="font-display text-[2rem] leading-[1.12] text-ink-900" data-auth-i18n="verify_heading">{{ __('auth_ui.verify_heading') }}</h1>
        <p class="mt-1.5 text-sm text-ink-600 leading-relaxed" data-auth-i18n="verify_subtitle">{{ __('auth_ui.verify_subtitle') }}</p>
    </header>

    @include('auth.partials.alerts')

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="auth-btn-primary" data-auth-i18n="verify_resend">{{ __('auth_ui.verify_resend') }}</button>
    </form>

    <div class="mt-6 flex items-center justify-between gap-4 text-sm">
        <a href="{{ route('account.show') }}" data-auth-i18n="back_to_account" class="font-medium text-primary-deep hover:underline">{{ __('auth_ui.back_to_account') }}</a>
        <form data-logout-confirm method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" data-auth-i18n="sign_out" class="font-medium text-ink-600 hover:text-ink-900 hover:underline">{{ __('auth_ui.sign_out') }}</button>
        </form>
    </div>
@endsection
