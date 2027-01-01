{{-- A single viewport toast for transient input, validation, and verification feedback.
     Quota and emergency guidance are intentionally separate, persistent states. --}}
@once
<style>
.mc-request-feedback{position:fixed;z-index:70;inset-inline-end:max(20px,env(safe-area-inset-right));inset-block-start:max(88px,calc(env(safe-area-inset-top) + 70px));display:flex;align-items:flex-start;gap:12px;width:min(390px,calc(100vw - 40px));margin:0;padding:13px 15px;background:#fff;border:1px solid #dce6e6;border-radius:10px;box-shadow:0 12px 28px rgba(25,63,72,.13);color:#394f56;text-align:start;font:400 .875rem/1.5 'Geist',system-ui,sans-serif}
.mc-request-feedback__icon{width:20px;height:20px;flex:none;margin-top:2px;color:#53777d}
.mc-request-feedback__content{flex:1;min-width:0}
.mc-request-feedback__title{margin:0 0 3px;font-size:.875rem;font-weight:650;color:#193f48;line-height:1.35}
.mc-request-feedback__message{margin:0;font-size:.825rem;line-height:1.5;color:#536971;overflow-wrap:anywhere}
.mc-request-feedback__retry{display:inline-flex;align-items:center;min-height:44px;margin-top:5px;padding:0;color:#14645f;font:600 .8rem/1.4 'Geist',system-ui,sans-serif;text-decoration:underline;text-underline-offset:3px;background:none;border:0;cursor:pointer}
.mc-request-feedback__retry:focus-visible{outline:2px solid #1e625f;outline-offset:3px;border-radius:4px}
.mc-security-safety{max-width:36rem;margin:8px auto;color:#536971;text-align:start;font:400 .8rem/1.5 'Geist',system-ui,sans-serif}
.mc-feedback-enter{transition:opacity 180ms ease-out,transform 180ms ease-out}
.mc-feedback-leave{transition:opacity 160ms ease-in,transform 160ms ease-in}
.mc-feedback-hidden{opacity:0;transform:translateY(-7px)}
.mc-feedback-shown{opacity:1;transform:translateY(0)}
@media(max-width:480px){.mc-request-feedback{inset-inline-end:12px;inset-block-start:max(72px,calc(env(safe-area-inset-top) + 60px));width:calc(100vw - 24px);gap:9px;padding:11px 12px}}
@media(prefers-reduced-motion:reduce){.mc-feedback-enter,.mc-feedback-leave{transition:none!important}.mc-feedback-hidden,.mc-feedback-shown{transform:none}}
</style>
@endonce
<template x-teleport="body">
<section id="mc-transient-feedback" role="status" aria-live="polite" x-cloak
    x-show="(inputFeedbackVisible && !!inputFeedback || genericFeedbackVisible && (genericFeedbackSource === 'security' ? !!securityToastMessage : genericFeedbackSource === 'report' ? !!reportPerspectiveError : !!error)) && !quotaNotice && !screening && !analyzing && !replanning && !securityChecking && !transcribing && !perspectiveSwitching && phase !== 'emergency'"
    x-transition:enter="mc-feedback-enter" x-transition:enter-start="mc-feedback-hidden" x-transition:enter-end="mc-feedback-shown"
    x-transition:leave="mc-feedback-leave" x-transition:leave-start="mc-feedback-shown" x-transition:leave-end="mc-feedback-hidden"
    @mouseenter="pauseInputFeedbackDismissal(); pauseGenericFeedbackDismissal()" @mouseleave="scheduleInputFeedbackDismissal(); scheduleGenericFeedbackDismissal()"
    @focusin="pauseInputFeedbackDismissal(); pauseGenericFeedbackDismissal()" @focusout="if (!$el.contains($event.relatedTarget)) { scheduleInputFeedbackDismissal(); scheduleGenericFeedbackDismissal(); }"
    class="mc-request-feedback">
    <svg aria-hidden="true" class="mc-request-feedback__icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8v.1"/></svg>
    <div class="mc-request-feedback__content">
        <h3 class="mc-request-feedback__title" x-text="inputFeedbackVisible || (!genericFeedbackVisible && inputFeedback) ? inputFeedback?.title : genericFeedbackTitle || (genericFeedbackSource === 'report' ? reportLabel('fallback_title', 'Request not completed') : intakeLabel('fallback_title', 'Request not completed'))"></h3>
        <p class="mc-request-feedback__message" x-text="inputFeedbackVisible || (!genericFeedbackVisible && inputFeedback) ? inputFeedback?.message : genericFeedbackSource === 'security' ? (securityCooldownSeconds > 0 ? intakeLabel('fallback_rate_limit_wait', 'Try again in :seconds s.').replace(':seconds', String(securityCooldownSeconds)) : securityToastMessage) : genericFeedbackSource === 'report' ? reportPerspectiveError : error"></p>
        <p x-show="genericFeedbackSource === 'security' && securitySafetyNotice" class="mc-request-feedback__message" x-text="securitySafetyNotice"></p>
        <button x-show="inputFeedbackVisible && phase === 'intake'" type="button" @click="$refs.symptomTextarea?.focus()" class="mc-request-feedback__retry" x-text="inputFeedback?.action"></button>
        <button x-show="genericFeedbackVisible && !inputFeedbackVisible && ['intake','security'].includes(genericFeedbackSource) && typeof lastRetryFn === 'function' && securityCooldownSeconds === 0" type="button" @click="retryLastAction()" class="mc-request-feedback__retry" data-i18n="fallback_retry">Try again</button>
    </div>
</section>
</template>
