{{-- The server is authoritative. This notice is disclosed only on a structured HTTP 402. --}}
@once
<style>
.mc-quota-notice{width:100%;max-width:36rem;margin:1rem auto;border:1px solid #dce6e6;background:#fff;border-radius:10px;text-align:start;color:#364e54;font:400 .875rem/1.55 'Geist',system-ui,sans-serif;overflow:hidden}
.mc-quota-notice:focus{outline:none}
.mc-quota-notice__head{display:flex;align-items:center;gap:.6rem;padding:.85rem 1rem;border-bottom:1px solid #e5eded}
.mc-quota-notice__head svg{flex:none;width:1.25rem;height:1.25rem;color:#53777d}
.mc-quota-notice__head h3{font:400 1.55rem/1.15 'Instrument Serif',Georgia,serif;color:#17454b;letter-spacing:-.015em;margin:0}
.mc-quota-notice:lang(ar) .mc-quota-notice__head h3,.mc-quota-notice:lang(ja) .mc-quota-notice__head h3,.mc-quota-notice:lang(zh) .mc-quota-notice__head h3,.mc-quota-notice:lang(ko) .mc-quota-notice__head h3{font:600 1.125rem/1.35 'Geist',system-ui,sans-serif}
.mc-quota-notice__body{padding:1rem}
.mc-quota-notice__message{margin:0;overflow-wrap:anywhere}
.mc-quota-notice__balance{display:flex;align-items:center;justify-content:space-between;gap:.75rem;border-bottom:1px solid #e5eded;padding:.65rem 0;margin:.25rem 0;color:#536971;font-size:.8rem}
.mc-quota-notice__balance strong{color:#193f48;font-weight:650;font-variant-numeric:tabular-nums}
.mc-quota-notice__safety{margin:.65rem 0 0;font-size:.75rem;color:#536971}
.mc-quota-notice__action{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:.6rem 1rem;margin-top:.75rem;border:1px solid #1e625f;border-radius:7px;background:#1e625f;color:white;font-size:.85rem;font-weight:600;text-decoration:none}
.mc-quota-notice__action:hover{background:#164c49}
.mc-quota-notice__action:focus-visible{outline:2px solid #1e625f;outline-offset:3px}
</style>
@endonce
<section id="mc-{{ $quotaPlacement }}-quota-notice" data-ai-quota-notice
    x-show="quotaNotice && !screening && !analyzing && !replanning && !securityChecking && !transcribing && !perspectiveSwitching && phase {{ $quotaPlacement === 'report' ? '===' : '!==' }} 'result' && phase !== 'emergency'"
    x-cloak tabindex="-1" role="status" aria-live="polite"
    class="mc-quota-notice">
    <header class="mc-quota-notice__head">
        <svg aria-hidden="true"  viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round">
            <circle cx="12" cy="12" r="9"/><path d="M9 9v6m6-6v6"/>
        </svg>
        <h3 >{{ __('billing.outcome_denied_quota') }}</h3>
    </header>
    <div class="mc-quota-notice__body">
        <p x-show="quotaNotice?.message" x-text="quotaNotice?.message" class="mc-quota-notice__message"></p>
        <p x-show="!quotaNotice?.message && quotaNotice?.guest" class="mc-quota-notice__message">{{ __('billing.guest_trial_exhausted') }}</p>
        <p x-show="!quotaNotice?.message && !quotaNotice?.guest" class="mc-quota-notice__message">{{ __('billing.quota_exhausted_message') }}</p>
        <div x-show="quotaNotice?.available !== null && quotaNotice?.available !== undefined" class="mc-quota-notice__balance">
            <span >{{ __('billing.credits_remaining') }}</span>
            <strong  x-text="quotaNotice?.available"></strong>
        </div>
        <p x-show="quotaNotice?.guest" class="mc-quota-notice__safety">{{ __('billing.home_essential_free') }}</p>
        <div >
            @auth
                <a href="{{ route('account.billing') }}" class="mc-quota-notice__action">{{ __('billing.strip_cta') }}</a>
            @else
                <a href="{{ route('register') }}" class="mc-quota-notice__action">{{ __('billing.home_register') }}</a>
            @endauth
        </div>
    </div>
</section>
