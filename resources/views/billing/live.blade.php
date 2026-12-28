@extends('layouts.personal')
@section('title', __('billing.live_checkout'))
@section('content')
<div style="max-width:760px;margin:auto;padding:28px 16px;display:grid;gap:20px;color:#234e3c">
    <a href="{{ route('account.billing') }}">{{ __('billing.title') }} ←</a>
    <section style="border:1px solid #dbe8df;border-radius:18px;background:white;padding:24px">
        <h1 style="font-size:1.7rem">{{ __('billing.live_checkout') }}</h1>
        <p>{{ __('billing.live_no_auto') }}</p>
        <p>{{ __('billing.live_provider') }}</p>
        @foreach($packages as $code=>$choice)
            <a href="{{ route('account.billing.live',['plan'=>$code]) }}" aria-current="{{ $code===$selected?'true':'false' }}" style="display:inline-block;padding:8px 12px;border:1px solid #bad9c8;border-radius:9px;margin:4px;color:#245f46">{{ __('billing.plan_'.$code) }}</a>
        @endforeach
        <h2>{{ __('billing.plan_'.$selected) }}</h2>
        <p style="font-size:1.55rem;font-weight:650">Rp {{ number_format($package['amount_minor'],0,',','.') }}</p>
        <p>{{ __('billing.plan_allowance_units',['count'=>$package['credits']]) }}</p>
        @if(session('live_error') || session('live_pending'))
            <p role="status">{{ __('billing.live_pending_review') }}</p>
        @endif
        @if(session('live_checked'))<p role="status">{{ __('billing.live_checked') }}</p>@endif
        @if($canSelect)
        <form method="POST" action="{{ route('account.billing.live.create') }}">
            @csrf
            <input type="hidden" name="package" value="{{ $selected }}">
            <button type="submit" style="padding:14px 20px;border:0;border-radius:12px;background:#246a51;color:white;font-weight:650">{{ __('billing.live_pay') }}</button>
        </form>
        @else<p>{{ __('billing.live_not_eligible') }}</p>@endif
    </section>
    <section style="border:1px solid #dbe8df;border-radius:18px;background:white;padding:24px">
        <h2>{{ __('billing.live_orders') }}</h2>
        @forelse($orders as $order)
            <article style="padding:14px 0;border-bottom:1px solid #dbe8df">
                <strong>{{ __('billing.plan_'.$order->plan->code) }}</strong> · Rp {{ number_format($order->amount_minor,0,',','.') }} · {{ $order->created_at->format('d M Y H:i') }}
                <p>{{ __('billing.live_status_'.$order->status) }} @if($order->activated_at) · {{ __('billing.plan_status_active') }} @endif</p>
                @if($order->review_reason)<p>{{ __('billing.live_pending_review') }}</p>@endif
                @if($order->checkout_url && $order->expires_at?->isFuture() && \App\Services\Billing\Gateways\MidtransSnapLiveAdapter::trustedCheckoutUrl($order->checkout_url) && in_array($order->status,['draft','pending'],true))
                    <a rel="noopener noreferrer" href="{{ $order->checkout_url }}">{{ __('billing.live_resume') }}</a>
                @endif
                <form method="POST" action="{{ route('account.billing.live.status',['order'=>$order->public_id]) }}">
                    @csrf
                    <button type="submit" style="padding:8px 12px;background:#edf5ef;border:1px solid #bad9c8;border-radius:8px">{{ __('billing.sandbox_check') }}</button>
                </form>
            </article>
        @empty<p>{{ __('billing.live_empty') }}</p>@endforelse
    </section>
    <p>{{ __('billing.home_essential_free') }}.</p>
</div>
@endsection
