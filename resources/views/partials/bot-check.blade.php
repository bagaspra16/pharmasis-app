{{-- When the server asks for a browser check, solve it and repeat the request.
     Wraps fetch so existing callers need no change. --}}
@if (config('botguard.mode') !== 'off')
<script>
(() => {
    const texts = {!! \Illuminate\Support\Js::from(['en' => trans('botguard', [], 'en'), 'id' => trans('botguard', [], 'id')]) !!};
    const t = () => texts[window.PharmasisI18n && window.PharmasisI18n.getLanguage() === 'id' ? 'id' : 'en'];
    const realFetch = window.fetch.bind(window);
    let running = null;
    let rateLimitedUntil = 0;
    let lastPreflightKind = null;
    const cooldownSeconds = () => Math.max(0, Math.ceil((rateLimitedUntil - Date.now()) / 1000));
    const rememberRateLimit = response => {
        if (response?.status !== 429) return;
        // Only the server-provided Retry-After controls this browser-side wait.
        // Never clear server counters or submit automatically when the wait expires.
        const header = response.headers?.get('Retry-After');
        if (!header) return;
        const numeric = /^\d+$/.test(header.trim());
        const delay = numeric ? Number(header) * 1000 : Date.parse(header) - Date.now();
        if (Number.isFinite(delay) && delay > 0) rateLimitedUntil = Math.max(rateLimitedUntil, Date.now() + delay);
    };

    const el = (tag, text, css) => {
        const node = document.createElement(tag);
        if (text) node.textContent = text;
        if (css) node.style.cssText = css;
        return node;
    };

    function zeroBits(bytes) {
        let bits = 0;
        for (const byte of bytes) {
            if (byte === 0) { bits += 8; continue; }
            return bits + Math.clz32(byte) - 24;
        }
        return bits;
    }

    async function solve(challenge, stopped) {
        if (!window.crypto || !window.crypto.subtle) return null;
        const encoder = new TextEncoder();
        for (let n = 0; n < 4000000 && !stopped(); n += 256) {
            const batch = Array.from({ length: 256 }, (_, i) =>
                crypto.subtle.digest('SHA-256', encoder.encode(challenge.nonce + ':' + (n + i))));
            const found = (await Promise.all(batch)).findIndex(d => zeroBits(new Uint8Array(d)) >= challenge.bits);
            if (found >= 0) return String(n + found);
        }
        return null;
    }

    let turnstileScript;
    const loadTurnstile = () => {
        if (typeof window.turnstile?.render === 'function') return Promise.resolve(window.turnstile);
        if (!turnstileScript) {
            turnstileScript = new Promise((resolve, reject) => {
                const script = document.createElement('script');
                let settled = false;
                const done = (ok) => {
                    if (settled) return;
                    settled = true;
                    clearTimeout(timer);
                    if (ok && typeof window.turnstile?.render === 'function') resolve(window.turnstile);
                    else { script.remove(); turnstileScript = null; reject(new Error('unavailable')); }
                };
                const timer = setTimeout(() => done(false), 15000);
                window.pharmasisTurnstileReady = () => done(true);
                script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=pharmasisTurnstileReady';
                script.async = true;
                script.onload = () => { if (typeof window.turnstile?.render === 'function') done(true); };
                script.onerror = () => done(false);
                document.head.appendChild(script);
            });
        }
        return turnstileScript;
    };

    // The managed widget is the only interactive control in the intake form.
    function askInlineTurnstile(challenge, validate, mount) {
        const previousFocus = document.activeElement;
        const group = el('div', '', 'width:100%;max-width:300px;flex:none;margin-inline-start:auto;text-align:start;');
        group.setAttribute('role', 'group');
        group.setAttribute('aria-label', 'Cloudflare Turnstile');
        const status = el('p', t().loading_widget, 'font-size:12px;line-height:1.4;color:#475569;margin:0 0 4px;');
        status.setAttribute('role', 'status');
        const widget = el('div', '', 'width:100%;min-height:65px;display:flex;justify-content:flex-end;');
        group.append(status, widget);
        mount.appendChild(group);
        return new Promise(resolve => {
            let finished = false, validating = false, widgetId, timer, feedback;
            const finish = ok => {
                if (finished) return;
                finished = true;
                clearTimeout(timer);
                clearTimeout(feedback);
                if (widgetId !== undefined) window.turnstile?.remove(widgetId);
                group.remove();
                if (previousFocus?.isConnected) previousFocus.focus({preventScroll:true});
                resolve(ok);
            };
            const fail = () => {
                if (finished) return;
                clearTimeout(timer);
                validating = false;
                status.textContent = t().widget_unavailable;
                status.style.color = '#9a3412';
                clearTimeout(feedback);
                feedback = setTimeout(() => finish(false), 1500);
            };
            const verified = async token => {
                if (finished || validating) return;
                validating = true;
                clearTimeout(timer);
                status.textContent = t().confirming;
                timer = setTimeout(fail, 12000);
                try {
                    const ok = await validate({turnstile_token:token});
                    if (finished || !validating) return;
                    if (!ok) return fail();
                    clearTimeout(timer);
                    status.textContent = t().verified;
                    status.style.color = '#0f766e';
                    feedback = setTimeout(() => finish(true), 900);
                } catch (_) { fail(); }
            };
            group.addEventListener('keydown', e => { if (e.key === 'Escape') finish(false); });
            timer = setTimeout(fail, 110000);
            if (!challenge.site_key) return fail();
            loadTurnstile().then(turnstile => {
                if (finished) return;
                widgetId = turnstile.render(widget, {
                    sitekey: challenge.site_key, action:'pharmasis_check', cData:challenge.id,
                    language:window.PharmasisI18n?.getLanguage() === 'id' ? 'id' : 'auto',
                    theme:'light', size: widget.clientWidth < 300 ? 'compact' : 'normal', 'response-field':false,
                    callback:verified,
                    'error-callback':() => { if (!validating) fail(); },
                    'expired-callback':() => { if (!validating) fail(); },
                });
                if (!validating) status.textContent = '';
            }).catch(fail);
        });
    }

    /* A visible, user-initiated browser check. Never run a challenge until chosen. */
    function ask(challenge, validate, mount = null) {
        if (mount && challenge.provider === 'turnstile') return askInlineTurnstile(challenge, validate, mount);
        const previousFocus = document.activeElement;
        const box = el('div', '', mount ? 'width:100%;max-width:390px;color:#0f172a;font-size:13px;text-align:start;padding:6px 0;' : 'position:fixed;right:16px;top:88px;width:calc(100% - 32px);max-width:390px;z-index:2147483647;background:#fff;color:#0f172a;border:1px solid #cbd5e1;border-radius:16px;padding:16px;box-shadow:0 12px 40px rgba(15,23,42,.16);font-size:14px');
        box.setAttribute('role', mount ? 'group' : 'dialog');
        box.setAttribute('aria-label', t().title);
        const title = el('p', t().title, 'margin:0 0 6px;font-weight:700;font-size:15px');
        const status = el('p', t().description, 'margin:0 0 12px;line-height:1.5;color:#475569');
        status.setAttribute('role', 'status');
        const emergency = el('p', t().emergency, 'margin:0 0 12px;font-size:12px;line-height:1.5;font-weight:600;color:#991b1b');
        const buttons = el('div', '', 'display:flex;gap:8px;flex-wrap:wrap');
        const button = (label, primary = false) => {
            const b = el('button', label, 'min-height:44px;padding:0 14px;border-radius:10px;border:1px solid ' + (primary ? '#0f766e;background:#0f766e;color:white' : '#cbd5e1;background:white;color:#334155') + ';font-weight:600');
            b.type = 'button';
            buttons.appendChild(b);
            return b;
        };
        box.append(title, status, emergency, buttons);
        (mount || document.body).appendChild(box);

        return new Promise(resolve => {
            let finished = false;
            let solving = false;
            let submitting = false;
            let timer;
            let successTimer;
            let widgetId;
            const finish = result => {
                if (finished) return;
                finished = true;
                clearTimeout(timer);
                clearTimeout(successTimer);
                if (widgetId !== undefined) window.turnstile?.remove(widgetId);
                box.remove();
                if (previousFocus && previousFocus.isConnected) previousFocus.focus({preventScroll:true});
                resolve(result);
            };
            const submitResult = async result => {
                if (finished || submitting) return;
                submitting = true;
                solving = false;
                clearTimeout(timer);
                status.textContent = t().confirming;
                for (const control of box.querySelectorAll('button, input')) control.disabled = true;
                cancel.disabled = false;
                timer = setTimeout(() => {
                    if (finished) return;
                    submitting = false;
                    status.textContent = t().check_failed;
                    cancel.disabled = false;
                    cancel.textContent = t().close;
                }, 15000);
                try {
                    const accepted = await validate(result);
                    if (finished || !submitting) return;
                    clearTimeout(timer);
                    if (accepted) {
                        title.textContent = t().verified;
                        status.textContent = t().continuing;
                        status.style.color = '#0f766e';
                        cancel.disabled = true;
                        successTimer = setTimeout(() => finish(true), 1200);
                    } else {
                        submitting = false;
                        status.textContent = t().check_failed;
                        cancel.textContent = t().close;
                        cancel.disabled = false;
                    }
                } catch (_) {
                    if (finished || !submitting) return;
                    clearTimeout(timer);
                    submitting = false;
                    status.textContent = t().check_failed;
                    cancel.textContent = t().close;
                    cancel.disabled = false;
                }
            };
            const showQuestion = () => {
                if (finished || submitting || box.querySelector('input')) return;
                solving = false;
                verifyButton.remove();
                other?.remove();
                status.textContent = challenge.question;
                const form = el('form', '', 'display:flex;gap:8px;margin-bottom:8px');
                const input = el('input', '', 'flex:1;min-width:0;min-height:44px;border:1px solid #64748b;border-radius:8px;padding:0 12px');
                input.inputMode = 'numeric';
                input.required = true;
                input.pattern = '[0-9]+';
                input.setAttribute('aria-label', t().answer + '. ' + challenge.question);
                const submit = el('button', t().submit, 'min-height:44px;padding:0 12px;border-radius:10px;border:0;background:#0f766e;color:#fff;font-weight:600');
                submit.type = 'submit';
                form.append(input, submit);
                form.addEventListener('submit', e => { e.preventDefault(); submitResult({ answer: input.value }); });
                box.insertBefore(form, buttons);
                input.focus();
            };
            const verifyButton = button(t().verify, true);
            const other = challenge.question ? button(t().use_question) : null;
            const cancel = button(t().cancel);
            const fail = () => {
                solving = false;
                if (finished) return;
                if (challenge.question) return showQuestion();
                status.textContent = t().check_failed;
                verifyButton.disabled = false;
                verifyButton.textContent = t().verify;
            };
            verifyButton.addEventListener('click', async () => {
                if (solving || submitting || finished) return;
                solving = true;
                verifyButton.disabled = true;
                if (challenge.provider === 'turnstile') {
                    status.textContent = t().loading_widget;
                    if (!challenge.site_key) {
                        status.textContent = t().widget_unavailable;
                        solving = false;
                        return;
                    }
                    const mount = el('div', '', 'width:100%;margin:0 0 12px;min-height:65px');
                    box.insertBefore(mount, buttons);
                    try {
                        const turnstile = await loadTurnstile();
                        if (finished) return;
                        widgetId = turnstile.render(mount, {
                            sitekey: challenge.site_key, action: 'pharmasis_check', cData: challenge.id,
                            language: window.PharmasisI18n?.getLanguage() === 'id' ? 'id' : 'auto',
                            theme: 'light', size: 'flexible', 'response-field': false,
                            callback: token => submitResult({turnstile_token: token}),
                            'error-callback': () => { if (!finished && !submitting) status.textContent = t().widget_unavailable; },
                            'expired-callback': () => { if (!finished && !submitting) status.textContent = t().widget_expired; },
                        });
                        status.textContent = t().widget_prompt;
                    } catch (_) {
                        if (!finished) status.textContent = t().widget_unavailable;
                    }
                    return;
                }
                status.textContent = t().checking;
                try {
                    const solution = await solve(challenge, () => finished || !solving);
                    if (!solving || finished) return;
                    if (solution !== null) await submitResult({ solution }); else fail();
                } catch (_) { fail(); }
            });
            other?.addEventListener('click', showQuestion);
            box.addEventListener('keydown', e => { if (e.key === 'Escape') finish(null); });
            cancel.addEventListener('click', () => finish(null));
            timer = setTimeout(() => finish(null), 115000);
            verifyButton.focus({preventScroll:true});
        });
    }

    async function verify(challenge, mount = null) {
        return ask(challenge, async result => {
            const response = await realFetch('/bot/verify', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json', 'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                },
                body: JSON.stringify({ id: challenge.id, ...result }),
            });
            return response.ok;
        }, mount);
    }

    window.PharmasisBotGuard = {
        async preflight(mount) {
            // A legitimate Retry-After response is not a verification challenge.
            // Repeated clicks while the server's window is active must not send requests.
            if (cooldownSeconds() > 0) { lastPreflightKind = 'rate_limit'; return false; }
            lastPreflightKind = null;
            try {
                const response = await realFetch('/bot/preflight', {
                    method: 'POST',
                    headers: {'Accept':'application/json', 'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content},
                });
                if (response.ok) return true;
                const data = await response.json().catch(() => ({}));
                if (response.status === 429 && data.bot_challenge) {
                    const ok = !!(await verify(data.bot_challenge, mount));
                    if (!ok) lastPreflightKind = 'verification';
                    return ok;
                }
                rememberRateLimit(response);
                lastPreflightKind = response.status === 429 ? 'rate_limit' : 'request_error';
                return false;
            } catch (_) { lastPreflightKind = 'request_error'; return false; }
        },
        verifyInline: (challenge, mount) => verify(challenge, mount),
        fallback: () => t().preflight_failed,
        cooldownSeconds,
        observeRateLimit: rememberRateLimit,
        notice: () => cooldownSeconds() > 0 || lastPreflightKind === 'rate_limit'
            ? {kind:'rate_limit',title:t().preflight_limit_title,message:t().preflight_limit_wait.replace(':seconds', String(cooldownSeconds())),safety:t().preflight_safety}
            : lastPreflightKind === 'request_error' ? {security:false, message:null}
            : {kind:'verification',title:t().preflight_title,message:t().preflight_summary,safety:t().preflight_safety},
    };

    window.fetch = async (input, init) => {
        const response = await realFetch(input, init);
        const url = new URL(typeof input === 'string' ? input : input.url, location.href);
        if (response.status !== 429 || url.origin !== location.origin) return response;

        const data = await response.clone().json().catch(() => null);
        if (!data || !data.bot_challenge) {
            if (url.pathname.startsWith('/medicheck/')) rememberRateLimit(response);
            return response;
        }
        if (url.pathname === "/medicheck/route" || url.pathname === "/medicheck/transcribe") return response;

        // One check at a time: other blocked requests wait for it, then retry.
        if (!running) running = verify(data.bot_challenge).catch(() => false).finally(() => { running = null; });
        return (await running) ? realFetch(input, init) : response;
    };

})();
</script>
@endif
