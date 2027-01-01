{{-- Expected input feedback, not a billing or system failure. --}}
@once
<style>
.mc-feedback-enter{transition:opacity 180ms ease-out,transform 180ms ease-out}
.mc-feedback-leave{transition:opacity 160ms ease-in,transform 160ms ease-in}
.mc-feedback-hidden{opacity:0;transform:translateY(-4px)}
.mc-feedback-shown{opacity:1;transform:translateY(0)}
@media(prefers-reduced-motion:reduce){.mc-feedback-enter,.mc-feedback-leave{transition:none!important}.mc-feedback-hidden,.mc-feedback-shown{transform:none}}
</style>
@endonce
<section id="mc-{{ $feedbackPlacement }}-input-feedback" tabindex="-1" role="status" aria-live="polite"
    x-show="inputFeedbackVisible && inputFeedback && !quotaNotice && !screening && !analyzing && !replanning && !securityChecking && !transcribing && !perspectiveSwitching && phase {{ $feedbackPlacement === 'report' ? '===' : '!==' }} 'result' && phase !== 'emergency'"
    x-transition:enter="mc-feedback-enter" x-transition:enter-start="mc-feedback-hidden" x-transition:enter-end="mc-feedback-shown"
    x-transition:leave="mc-feedback-leave" x-transition:leave-start="mc-feedback-shown" x-transition:leave-end="mc-feedback-hidden"
    @mouseenter="pauseInputFeedbackDismissal()" @mouseleave="scheduleInputFeedbackDismissal()"
    @focusin="pauseInputFeedbackDismissal()" @focusout="if (!$el.contains($event.relatedTarget)) scheduleInputFeedbackDismissal()"
    x-cloak class="mc-quota-notice mc-input-feedback">
    <header class="mc-quota-notice__head">
        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.5 2.5 0 1 1 4 2c-1.1.8-1.5 1.1-1.5 2.5m0 3v.1"/></svg>
        <h3 x-text="inputFeedback?.title"></h3>
    </header>
    <div class="mc-quota-notice__body">
        <p x-text="inputFeedback?.message" class="mc-quota-notice__message"></p>
        <button type="button" x-show="phase === 'intake'" @click="$refs.symptomTextarea?.focus()" class="mc-quota-notice__action" x-text="inputFeedback?.action"></button>
    </div>
</section>
