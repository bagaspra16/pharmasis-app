@extends($user->isSuperAdmin() ? 'layouts.admin' : 'layouts.personal')
@section('title', __('billing.sandbox_title'))
@push('head')
<style>
.sbx{max-width:1090px;margin:0 auto;width:100%;color:#153f35;display:grid;gap:20px}
.sbx h1{font-family:'Instrument Serif',Georgia,serif;font-size:clamp(2.4rem,5vw,3.8rem);font-weight:400;letter-spacing:-.035em;line-height:1.02;margin:0}
.sbx p{line-height:1.6}
.sbx-intro{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:12px;padding:4px 0}
.sbx-intro p{font-size:.9rem;margin-top:9px;color:#54766a;max-width:42rem}
.sbx.admin .sbx-intro,.sbx.admin .sbx-intro p,.sbx.admin .sbx-back{color:white}
.sbx-back{display:inline-flex;gap:7px;font-size:.8rem;font-weight:600;color:#286753;align-items:center;text-decoration:none;justify-self:start;min-height:36px}
.sbx-back svg{width:16px;height:16px}
[dir=rtl] .sbx-back svg,[dir=rtl] .sbx-btn svg{transform:scaleX(-1)}
.sbx-back:focus-visible,.sbx-link:focus-visible{outline:2px solid #19785c;outline-offset:4px;border-radius:3px}
.sbx-badge{display:inline-flex;align-items:center;gap:6px;border-radius:99px;background:#fff7e5;color:#80591d;border:1px solid #dfcda7;padding:6px 12px;font-size:.65rem;font-weight:700;letter-spacing:.08em;white-space:nowrap;margin-bottom:10px}
.sbx-badge:before{content:"";height:7px;width:7px;flex:none;background:#b88732;border-radius:100%}
.sbx-grid{display:grid;grid-template-columns:minmax(0,.9fr) minmax(0,1.1fr);gap:20px;align-items:stretch}
.sbx-card{border:1px solid rgba(255,255,255,.95);background:linear-gradient(146deg,rgba(255,255,255,.92),rgba(236,248,240,.78));border-radius:24px;padding:clamp(18px,2.8vw,30px);display:grid;align-content:start;gap:16px;min-width:0;box-shadow:0 16px 42px rgba(29,77,54,.075),inset 0 1px 0 rgba(255,255,255,.95);backdrop-filter:blur(12px);-webkit-backdrop-filter:blur(12px)}
.sbx-card h2,.sbx-card legend{font-size:1.05rem;font-weight:650;color:#224e3e;margin:0;line-height:1.35}
.sbx-summary{position:relative;overflow:hidden;isolation:isolate;background:radial-gradient(ellipse at 95% 5%,rgba(93,197,164,.35),transparent 50%),linear-gradient(145deg,#f5fffa,#dcefe3 76%);border:1px solid #d1e5d7}
.sbx-summary::before{content:"";position:absolute;inset:0;pointer-events:none;z-index:-1;opacity:.3;background:repeating-linear-gradient(125deg,transparent 0,transparent 39px,rgba(83,155,128,.12) 40px,transparent 41px)}
.sbx-product{display:flex;align-items:center;gap:12px;min-width:0}
.sbx-product img{width:45px;height:45px;object-fit:contain;border:1px solid rgba(255,255,255,.9);background:#fff9;border-radius:15px;padding:5px}
.sbx-brand{display:block;color:#2a7760;font-size:.71rem;font-weight:650;letter-spacing:.09em;text-transform:uppercase}
.sbx-product h2{font-size:1.25rem;font-weight:650;color:#215945}
.sbx-price{font-size:clamp(2.25rem,4vw,3.3rem);font-weight:650;letter-spacing:-.055em;line-height:1.1;color:#164d3a;display:block;overflow-wrap:anywhere}
.sbx-price-row{padding:21px 0 18px;border-block:1px solid rgba(51,116,89,.18)}
.sbx-muted{color:#54766a;font-size:.82rem}
.sbx-summary-credit{display:inline-flex;align-items:center;gap:6px;color:#235f4b;font-size:.82rem;font-weight:650;margin-top:12px}
.sbx-summary-credit svg{width:18px;height:18px;color:#2a8b6c;flex:none}
.sbx-options{display:grid;gap:10px;border:0;margin:0;padding:0;min-width:0}
.sbx-options legend{margin-bottom:12px}
.sbx-option{position:relative;display:grid;grid-template-columns:66px minmax(0,1fr) 20px;align-items:center;gap:12px;cursor:pointer;padding:13px 14px;border:1px solid #d8e8dd;background:#fff9;border-radius:16px;transition:border-color .2s,background .2s,box-shadow .2s;min-width:0}
.sbx-option:hover{border-color:#89bba4;background:#f5fbf6}
.sbx-option:has(input:checked){background:#eef8f2;border-color:#2f8c6a;box-shadow:0 0 0 1px #2f8c6a}
.sbx-option:focus-within{outline:2px solid #276c57;outline-offset:3px}
.sbx-method-icon{width:66px;height:43px;border:1px solid #e0ebe1;background:white;border-radius:11px;display:grid;place-items:center;overflow:hidden;min-width:0}
.sbx-method-icon svg{width:26px;height:26px;color:#287960}
.sbx-method-icon img{display:block;width:60px;height:29px;object-fit:contain}
.sbx-option input{accent-color:#267a5a;width:18px;height:18px;flex:none;margin:0;cursor:pointer}
.sbx-option strong{display:block;font-size:.94rem;font-weight:650;color:#214e3e;line-height:1.35;overflow-wrap:anywhere}
.sbx-option .sbx-method-desc{display:block;font-size:.73rem;color:#5f786c;margin-top:3px;line-height:1.5;overflow-wrap:anywhere}
.sbx-brand-logos{display:flex;align-items:center;flex-wrap:wrap;gap:5px;margin-top:8px}
.sbx-brand-logos img{width:43px;height:25px;object-fit:contain;padding:3px;background:#fff;border:1px solid #e2ebe3;border-radius:5px}
.sbx-brand-logos img.sbx-wide-logo{width:52px}
.sbx-btn{display:inline-flex;align-items:center;justify-content:center;gap:10px;border:0;border-radius:999px;background:#19765a;color:white;min-height:50px;padding:12px 18px;font-weight:650;font-size:.88rem;cursor:pointer;transition:background .2s;text-align:center}
.sbx-btn svg{width:19px;height:19px;flex:none}
.sbx-btn:hover{background:#115e48}.sbx-btn:focus-visible{outline:2px solid #1f6a51;outline-offset:3px}
.sbx-btn:disabled{opacity:.7;cursor:wait}
.sbx-secondary{color:#215a46;background:#edf6ef;min-height:38px;font-size:.79rem}
.sbx-secondary:hover{background:#e1f0e4;color:#214b3b}
.sbx-note{padding:12px 14px;border-radius:14px;background:#f4faf6;color:#446757;font-size:.82rem;border:1px solid #d8e8de;line-height:1.5;overflow-wrap:anywhere}
.sbx-note--safe{display:flex;gap:9px;align-items:flex-start}
.sbx-note--safe svg{width:19px;height:19px;flex:none;color:#2a8564;margin-top:1px}
.sbx-provider{display:flex;align-items:flex-start;gap:8px;border-top:1px solid #dce9df;padding-top:2px}
.sbx-provider svg{width:16px;height:16px;color:#59856f;flex:none;margin-top:3px}
.sbx-order{display:grid;grid-template-columns:minmax(0,1fr) auto auto;gap:10px;align-items:center;border-bottom:1px solid #e1ebe4;padding:9px 0;min-width:0}
.sbx-order code{font-size:.72rem;overflow-wrap:anywhere}
.sbx-status{font-size:.75rem;font-weight:650;background:#e6f2e9;color:#235d47;border-radius:99px;padding:6px 10px;text-transform:capitalize;white-space:normal}
.sbx-warning{padding:12px 14px;border-radius:14px;background:#fff5e7;color:#7a4f28;font-size:.84rem;border:1px solid #f0d8b7;overflow-wrap:anywhere}
.sbx-link{font-size:.8rem;color:#1b664e;text-decoration:underline;text-underline-offset:3px;font-weight:650}
.sbx-live[hidden],.sbx-hosted[hidden]{display:none!important}
@media(max-width:740px){
    .sbx{gap:14px}.sbx-grid{grid-template-columns:1fr;gap:14px}
    .sbx-card{padding:18px;gap:14px;border-radius:19px}
    .sbx-price-row{padding:16px 0}
    .sbx-option{grid-template-columns:54px minmax(0,1fr) 18px;padding:11px;gap:9px}
    .sbx-method-icon{width:54px;height:39px}
    .sbx-method-icon img{width:48px}
    .sbx-order{grid-template-columns:minmax(0,1fr) auto}
    .sbx-order form{grid-column:1/-1;text-align:end}
}
@media(prefers-reduced-motion:reduce){.sbx *{transition:none!important}}
</style>
@if(!empty($sandboxClientKey))
    <script src="https://app.sandbox.midtrans.com/snap/snap.js" data-client-key="{{ $sandboxClientKey }}" defer></script>
@endif
@endpush
@section('content')
@php
    $amount = 'Rp ' . number_format($package['amount_minor'],0,',','.');
    $isDemoUpgrade = $demoUpgradeEnabled ?? false;
    $sandboxCopy = [
        'opening' => __('billing.sandbox_opening'),
        'checking' => __('billing.sandbox_check'),
        'pending' => __('billing.sandbox_pending_notice'),
        'error' => __('billing.sandbox_error'),
        'checked' => __('billing.sandbox_checked'),
    ];
@endphp
<div class="sbx {{ $user->isSuperAdmin() ? 'admin' : '' }}">
    <a class="sbx-back" href="{{ route($user->isSuperAdmin()?'admin.billing.index':'account.billing') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>{{ __('billing.title') }}</a>
    <header class="sbx-intro">
        <div><span class="sbx-badge">MIDTRANS · SANDBOX</span><h1>{{ __('billing.sandbox_title') }}</h1><p>{{ __('billing.sandbox_description') }}</p></div>
    </header>
    @if(session('sandbox_error'))<div class="sbx-warning" role="alert">{{ __('billing.sandbox_error') }}</div>@endif
    @if(session('sandbox_checked'))<div class="sbx-note" role="status">{{ __('billing.sandbox_checked') }}</div>@endif
    @if(session('sandbox_activated'))
        <div class="sbx-note" role="status">{{ __('billing.sandbox_activated') }} <a class="sbx-link" href="{{ route('account.billing') }}">{{ __('billing.title') }}</a></div>
    @endif
    <div class="sbx-grid">
        <section class="sbx-card sbx-summary" aria-label="Pharmasis {{ $selected === 'plus_max' ? 'Plus Max' : 'Plus' }}">
            <div class="sbx-product">
                <img src="{{ asset('images/pharmasis-emblem-share.png') }}" alt="" width="45" height="45">
                <div><span class="sbx-brand">Pharmasis</span><h2>{{ $selected === 'plus_max' ? 'Plus Max' : 'Plus' }}</h2></div>
            </div>
            <div class="sbx-price-row">
                <p class="sbx-muted">{{ __('billing.sandbox_amount') }}</p>
                <strong class="sbx-price" dir="ltr">{{ $amount }}</strong>
                <div class="sbx-summary-credit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round" aria-hidden="true"><path d="m12 2 2.7 7 7.3 3-7.3 3L12 22l-2.7-7L2 12l7.3-3L12 2Z"/></svg>{{ number_format($package['credits']) }} {{ __('billing.unit_label') }} · {{ __('billing.sandbox_period') }}</div>
            </div>
            <div class="sbx-note sbx-note--safe"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-3.5 8-10V5l-8-3-8 3v7c0 6.5 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/></svg><span>{{ $isDemoUpgrade ? __('billing.sandbox_demo_note') : __('billing.sandbox_no_charge') }}</span></div>
            <p class="sbx-muted">{{ __('billing.sandbox_provider_note') }}</p>
        </section>
        <form action="{{ route('account.billing.sandbox.create') }}" method="POST" class="sbx-card" target="_blank" id="sbx-checkout">
            @csrf
            <input type="hidden" name="package" value="{{ $selected }}">
            <fieldset class="sbx-options">
                <legend>{{ __('billing.sandbox_methods') }}</legend>
                <label class="sbx-option">
                    <span class="sbx-method-icon"><img src="{{ asset('images/payment-methods/qris.png') }}" alt="" width="43" height="29"></span>
                    <span><strong>QRIS</strong><span class="sbx-method-desc">{{ __('billing.sandbox_method_qris') }}</span></span>
                    <input type="radio" name="method" value="qris" checked required>
                </label>
                <label class="sbx-option">
                    <span class="sbx-method-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m3 8.5 9-5 9 5V11H3zm1 12h16M5 19h14M6 11v8m6-8v8m6-8v8"/></svg></span>
                    <span><strong>{{ __('billing.sandbox_method_bank') }}</strong><span class="sbx-method-desc">{{ __('billing.sandbox_virtual_account') }}</span>
                        <span class="sbx-brand-logos">
                            <img src="{{ asset('images/payment-methods/bca.png') }}" alt="BCA" width="35" height="21">
                            <img src="{{ asset('images/payment-methods/bni.png') }}" alt="BNI" width="35" height="21">
                            <img src="{{ asset('images/payment-methods/bri.png') }}" alt="BRI" width="35" height="21">
                            <img src="{{ asset('images/payment-methods/mandiri.png') }}" alt="Mandiri" width="44" height="21" class="sbx-wide-logo">
                            <img src="{{ asset('images/payment-methods/permata_bank.png') }}" alt="Permata Bank" width="44" height="21" class="sbx-wide-logo">
                        </span>
                    </span>
                    <input type="radio" name="method" value="bank" required>
                </label>
                <label class="sbx-option">
                    <span class="sbx-method-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="3"/><path d="M2.5 10h19M6.5 15h4.5"/></svg></span>
                    <span><strong>{{ __('billing.sandbox_method_card') }}</strong><span class="sbx-method-desc">{{ __('billing.sandbox_test_card') }}</span>
                        <span class="sbx-brand-logos">
                            <img src="{{ asset('images/payment-methods/visa.png') }}" alt="Visa" width="35" height="21">
                            <img src="{{ asset('images/payment-methods/mastercard.png') }}" alt="Mastercard" width="35" height="21">
                        </span>
                    </span>
                    <input type="radio" name="method" value="card" required>
                </label>
            </fieldset>
            <p class="sbx-muted">{{ __('billing.sandbox_logos_note') }}</p>
            <button class="sbx-btn" type="submit" id="sbx-continue"><span>{{ __('billing.sandbox_continue') }}</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-7-7 7 7-7 7"/></svg></button>
            <div id="sbx-live" class="sbx-note sbx-live" role="status" aria-live="polite" hidden></div>
            <a id="sbx-hosted" class="sbx-link sbx-hosted" target="_blank" rel="noopener noreferrer" hidden>{{ __('billing.sandbox_continue') }}</a>
            <p class="sbx-muted sbx-provider"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg><span>{{ !empty($sandboxClientKey) ? __('billing.sandbox_popup_note') : __('billing.sandbox_new_tab') }}</span></p>
        </form>
    </div>
    <section class="sbx-card">
        <h2>{{ __('billing.sandbox_orders') }}</h2>
        <p class="sbx-muted">{{ __('billing.sandbox_status_note') }}</p>
        @forelse($orders as $order)
            <div class="sbx-order"><div><code>{{ $order->merchant_order_id }}</code><span class="sbx-muted"> · Rp {{ number_format($order->amount_minor,0,',','.') }}</span><div class="sbx-muted">{{ $order->created_at->locale(app()->getLocale())->translatedFormat('d M Y, H:i') }}</div></div><span class="sbx-status">{{ __('billing.sandbox_status_'.$order->status) }}</span>
                <form method="POST" action="{{ route('account.billing.sandbox.status',['order'=>$order->public_id]) }}">@csrf<button class="sbx-btn sbx-secondary" type="submit">{{ __('billing.sandbox_check') }}</button></form>
            </div>
        @empty<p class="sbx-muted">{{ __('billing.sandbox_empty') }}</p>@endforelse
    </section>
</div>
@endsection
@push('scripts')
@if(!empty($sandboxClientKey))
<script>
(() => {
    const form = document.getElementById('sbx-checkout');
    if (!form) return;
    const submit = document.getElementById('sbx-continue');
    const status = document.getElementById('sbx-live');
    const fallback = document.getElementById('sbx-hosted');
    const copy = @js($sandboxCopy);
    const csrf = form.querySelector('input[name="_token"]').value;
    const show = (message) => { status.textContent = message; status.hidden = false; };
    const sameStatusUrl = (value) => {
        try {
            const url = new URL(value, window.location.origin);
            const base = new URL(form.action).pathname.replace(/\/$/, '');
            return url.origin === window.location.origin && url.pathname.startsWith(base + '/') && url.pathname.endsWith('/status') ? url.href : null;
        } catch (_) { return null; }
    };
    const hostedUrl = (value) => {
        try {
            const url = new URL(value);
            return url.protocol === 'https:' && url.hostname === 'app.sandbox.midtrans.com' && url.port === '' && url.username === '' && url.password === '' && url.pathname.startsWith('/snap/') ? url.href : null;
        } catch (_) { return null; }
    };
    let creating = false;
    form.addEventListener('submit', async (event) => {
        // Without Snap.js, let the existing, CSRF-protected form redirect to hosted Sandbox.
        if (!window.snap || typeof window.snap.pay !== 'function') return;
        event.preventDefault();
        if (creating) return;
        creating = true; submit.disabled = true; submit.setAttribute('aria-busy', 'true');
        fallback.hidden = true; show(copy.opening);
        const release = () => { creating = false; submit.disabled = false; submit.removeAttribute('aria-busy'); };
        let hosted = null;
        try {
            const response = await fetch(form.action, {
                method: 'POST', credentials: 'same-origin',
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf},
                body: new FormData(form),
            });
            if (!response.ok) throw new Error('checkout');
            const data = await response.json();
            const checkUrl = sameStatusUrl(data.status_url);
            hosted = hostedUrl(data.redirect_url);
            if (!checkUrl || typeof data.snap_token !== 'string' || !data.snap_token) throw new Error('payload');

            let verifying = false, reloadAfterCheck = false;
            const verify = async (closed = false) => {
                reloadAfterCheck = reloadAfterCheck || closed;
                if (verifying) return;
                verifying = true;
                show(copy.checking);
                try {
                    const response = await fetch(checkUrl, {
                        method: 'POST', credentials: 'same-origin',
                        headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf},
                    });
                    if (!response.ok) throw new Error('status');
                    const result = await response.json();
                    // Never activate based on a Snap callback or trust the callback transaction result.
                    const terminal = ['paid','failed','expired','canceled','refunded','chargeback'].includes(result.status);
                    if (terminal || result.activated === true || reloadAfterCheck) {
                        window.location.reload();
                    } else {
                        show(copy.pending);
                    }
                } catch (_) {
                    show(copy.error);
                    if (reloadAfterCheck) release();
                } finally {
                    verifying = false;
                }
            };
            window.snap.pay(data.snap_token, {
                onSuccess: () => verify(),
                onPending: () => verify(),
                onError: () => verify(true),
                onClose: () => verify(true),
            });
        } catch (_) {
            show(copy.error); release();
            // An order may already exist if the SDK failed. Do not create a second one.
            if (hosted) { fallback.href = hosted; fallback.hidden = false; }
        }
    });
})();
</script>
@endif
@endpush
