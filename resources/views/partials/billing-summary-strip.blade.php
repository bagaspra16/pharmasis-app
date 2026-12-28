@php
    $stripUser=auth()->user();
    $stripSummary=$stripUser && app(\App\Services\Billing\CreditLedgerService::class)->demoSandboxAllowed($stripUser) ? app(\App\Services\Billing\BillingOverviewService::class)->userSummary($stripUser) : null;
    $stripPlus=$stripSummary && str_starts_with($stripSummary['plan']['code'],'sandbox_');
    $stripLive=$stripUser && !$stripUser->isSuperAdmin() && $stripUser->isActive() && \App\Services\Billing\SalesControlService::meteringEnabled() ? app(\App\Services\Billing\BillingOverviewService::class)->userSummary($stripUser):null;
@endphp
<div class="pb-strip" style="display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;padding:12px 16px;margin-top:12px;background:{{ $stripPlus ? '#e2f5e9' : '#f4f9f5' }};border:1px solid {{ $stripPlus ? '#9ecdb2' : '#d5e5d8' }};border-radius:12px">
    <div style="min-width:0">
        <strong style="font-size:.9rem;color:#1d523e">{{ __('billing.nav_label') }} @if($stripPlus) · {{ __($stripSummary['plan']['name_key']) }}@endif</strong>
        <p style="font-size:.79rem;color:#4f6d60;margin:2px 0 0;line-height:1.4">@if($stripPlus){{ __('billing.credits_remaining') }}: {{ number_format($stripSummary['credits']['available']) }} / {{ number_format($stripSummary['credits']['period_capacity']) }} · SANDBOX @elseif($stripLive){{ __('billing.credits_remaining') }}: {{ number_format($stripLive['credits']['available']) }} / {{ number_format($stripLive['credits']['period_capacity']) }} · {{ __($stripLive['plan']['name_key']) }} @elseif(app()->environment('production')){{ __('billing.service_pending_title') }} — {{ __('billing.payment_unavailable') }}@else{{ __('billing.pilot_notice_title') }} — {{ __('billing.mode_'.(\App\Services\Billing\SalesControlService::meteringEnabled()?'enforced':((bool)config('pharmasis_billing.shadow_mode_enabled',true)?'shadow':'off'))) }}@endif</p>
    </div>
    <a href="{{ route('account.billing') }}" style="display:inline-flex;align-items:center;justify-content:center;min-height:40px;padding:8px 14px;border-radius:10px;border:1px solid #c3dccb;background:#fff;color:#236149;font-size:.82rem;font-weight:600;text-decoration:none">{{ __('billing.strip_cta') }}</a>
</div>
