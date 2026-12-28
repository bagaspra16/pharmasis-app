@php
    $inputId = $id ?? 'password';
    $inputName = $name ?? 'password';
    $autocomplete = $autocomplete ?? 'current-password';
    $describedBy = $describedBy ?? null;
    $hasError = $errors->has($inputName);
@endphp

<div class="relative">
    <input id="{{ $inputId }}" name="{{ $inputName }}" type="password" required
        autocomplete="{{ $autocomplete }}"
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if ($hasError) aria-invalid="true" @endif
        class="auth-input pe-11" />
    <button type="button"
        data-password-toggle
        data-label-show="{{ __('auth_ui.show_password') }}"
        data-label-hide="{{ __('auth_ui.hide_password') }}"
        aria-controls="{{ $inputId }}"
        aria-label="{{ __('auth_ui.show_password') }}"
        aria-pressed="false"
        class="absolute inset-y-0 end-0 flex items-center justify-center w-11 text-ink-500 hover:text-ink-900 rounded-e-xl transition-colors">
        <svg data-eye-open class="w-[18px] h-[18px]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-6.75 9.75-6.75S21.75 12 21.75 12s-3.75 6.75-9.75 6.75S2.25 12 2.25 12z" />
            <circle cx="12" cy="12" r="3" />
        </svg>
        <svg data-eye-closed class="w-[18px] h-[18px] hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 10.6a2.5 2.5 0 003.5 3.5M6.6 6.6C4.2 8.2 2.25 12 2.25 12s3.75 6.75 9.75 6.75a9.9 9.9 0 004.3-1M9.9 5.3A9.6 9.6 0 0112 5.25c6 0 9.75 6.75 9.75 6.75a16.8 16.8 0 01-2.5 3.6" />
        </svg>
    </button>
</div>
