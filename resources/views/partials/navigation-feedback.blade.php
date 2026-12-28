@php
    $__uiService = app(\App\Services\UiTranslationService::class);
    $__navLocale = app()->getLocale();
    $__loadingKeys = [
        'navigating' => 'loading_navigating',
        'signing_in' => 'loading_signing_in',
        'creating_account' => 'loading_creating_account',
        'saving' => 'loading_saving',
        'sending' => 'loading_sending',
        'searching' => 'loading_searching',
        'submitting' => 'loading_submitting',
    ];
    $__loadingAll = [];
    foreach (config('pharmasis_identity.locales', ['en']) as $__code) {
        foreach ($__loadingKeys as $__short => $__full) {
            $__loadingAll[$__code][$__short] = $__uiService->get($__full, $__code, 'Processing…');
        }
    }
    $__loadingLabels = $__loadingAll[$__navLocale] ?? $__loadingAll['en'];
@endphp

<style>
    .pharmasis-nav-progress {
        position: fixed;
        top: 0;
        inset-inline-start: 0;
        width: 100%;
        height: 2.5px;
        z-index: 99990;
        pointer-events: none;
        opacity: 0;
        overflow: hidden;
        transition: opacity 160ms ease;
    }

    .pharmasis-nav-progress.is-active {
        opacity: 1;
    }

    .pharmasis-nav-progress-bar {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, #3EAEB1 0%, #1f6d70 100%);
        border-end-end-radius: 9999px;
        box-shadow: 0 0 8px rgba(62, 174, 177, 0.35);
        transition: width 320ms cubic-bezier(0.22, 1, 0.36, 1);
    }

    .pharmasis-btn-spinner {
        display: inline-block;
        width: 0.9rem;
        height: 0.9rem;
        border-radius: 9999px;
        border: 2px solid currentColor;
        border-inline-end-color: transparent;
        animation: pharmasisSpin 680ms linear infinite;
        flex-shrink: 0;
        vertical-align: middle;
    }

    @keyframes pharmasisSpin {
        to { transform: rotate(360deg); }
    }

    @media (prefers-reduced-motion: reduce) {
        .pharmasis-nav-progress,
        .pharmasis-nav-progress-bar {
            transition: none !important;
        }
        .pharmasis-nav-progress.is-active .pharmasis-nav-progress-bar {
            width: 100% !important;
            opacity: 0.72;
        }
        .pharmasis-btn-spinner {
            animation: none !important;
            border-inline-end-color: currentColor;
            opacity: 0.65;
        }
    }
</style>

<div id="pharmasis-nav-progress" class="pharmasis-nav-progress" aria-hidden="true">
    <div id="pharmasis-nav-progress-bar" class="pharmasis-nav-progress-bar"></div>
</div>
<div id="pharmasis-loading-live" class="sr-only" role="status" aria-live="polite" aria-atomic="true"></div>

<script>
    (function () {
        if (window.PharmasisLoading) return;

        const barWrap = document.getElementById('pharmasis-nav-progress');
        const bar = document.getElementById('pharmasis-nav-progress-bar');
        const live = document.getElementById('pharmasis-loading-live');
        if (!barWrap || !bar) return;

        const fallbackLabels = @json($__loadingLabels, JSON_UNESCAPED_UNICODE);
        const allLoadingLabels = @json($__loadingAll, JSON_UNESCAPED_UNICODE);
        const reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

        let delayTimer = null;
        let trickleTimer = null;
        let safetyTimer = null;
        let progress = 0;
        const pendingButtons = new Map();

        function labelFor(kind) {
            const key = 'loading_' + kind;
            if (window.PharmasisI18n && typeof window.PharmasisI18n.t === 'function') {
                const v = window.PharmasisI18n.t(key, '');
                if (v && v !== key) return v;
            }
            const docLang = (document.documentElement.lang || 'en').toLowerCase();
            if (allLoadingLabels[docLang] && allLoadingLabels[docLang][kind]) {
                return allLoadingLabels[docLang][kind];
            }
            return fallbackLabels[kind] || fallbackLabels.submitting;
        }

        function start(message) {
            if (delayTimer !== null) return;
            // Only display feedback when the wait is meaningful (no flash on instant clicks).
            delayTimer = window.setTimeout(function () {
                delayTimer = null;
                progress = reduceMotion ? 100 : 28;
                bar.style.width = progress + '%';
                barWrap.classList.add('is-active');
                if (live && message) live.textContent = message;

                if (!reduceMotion) {
                    trickleTimer = window.setInterval(function () {
                        progress = Math.min(progress + Math.max((88 - progress) * 0.16, 1.5), 88);
                        bar.style.width = progress.toFixed(1) + '%';
                    }, 320);
                }

                // Restore cleanly if a navigation or download fails silently / is cancelled.
                safetyTimer = window.setTimeout(done, 15000);
            }, 150);
        }

        function done() {
            if (delayTimer !== null) {
                window.clearTimeout(delayTimer);
                delayTimer = null;
            }
            if (trickleTimer !== null) {
                window.clearInterval(trickleTimer);
                trickleTimer = null;
            }
            if (safetyTimer !== null) {
                window.clearTimeout(safetyTimer);
                safetyTimer = null;
            }
            barWrap.classList.remove('is-active');
            bar.style.width = '0%';
            progress = 0;
            if (live) live.textContent = '';

            pendingButtons.forEach(function (state, btn) {
                btn.removeAttribute('aria-busy');
                btn.disabled = state.wasDisabled;
                btn.removeAttribute('data-pharmasis-pending');
                if (state.originalNodes) {
                    while (btn.firstChild) btn.removeChild(btn.firstChild);
                    state.originalNodes.forEach(function (n) { btn.appendChild(n); });
                }
                if (state.timer !== null) window.clearTimeout(state.timer);
            });
            pendingButtons.clear();
        }

        function isSameOriginPageLink(anchor, event) {
            if (!anchor || event.defaultPrevented) return false;
            if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return false;
            if (anchor.hasAttribute('download') || anchor.hasAttribute('data-no-progress')) return false;
            const target = anchor.getAttribute('target');
            if (target && target !== '_self') return false;

            const rawHref = anchor.getAttribute('href') || '';
            if (rawHref === '' || rawHref.startsWith('#') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:') || rawHref.startsWith('javascript:')) {
                return false;
            }

            let url;
            try {
                url = new URL(anchor.href, window.location.href);
            } catch (e) {
                return false;
            }

            if (url.origin !== window.location.origin) return false;
            if (url.pathname === window.location.pathname && url.search === window.location.search && url.hash) return false;
            if (url.href === window.location.href) return false;
            return true;
        }

        function inferFormKind(form, submitter) {
            const explicit = (submitter && submitter.getAttribute('data-loading-kind')) || form.getAttribute('data-loading-kind');
            if (explicit) return explicit;
            const action = (form.getAttribute('action') || '').toLowerCase();
            if (action.includes('/login')) return 'signing_in';
            if (action.includes('/register')) return 'creating_account';
            if (action.includes('/search')) return 'searching';
            if (action.includes('forgot-password') || action.includes('verification-notification')) return 'sending';
            if (action.includes('onboarding') || action.includes('locale') || action.includes('clinician/apply') || action.includes('decision') || action.includes('status')) return 'saving';
            return 'submitting';
        }

        document.addEventListener('click', function (event) {
            const anchor = event.target && event.target.closest ? event.target.closest('a[href]') : null;
            if (!isSameOriginPageLink(anchor, event)) return;
            start(labelFor('navigating'));
        });

        document.addEventListener('submit', function (event) {
            const form = event.target;
            if (!(form instanceof HTMLFormElement)) return;
            // Respect Alpine @submit.prevent, MediCheck, MediFacts, and explicit opt-outs.
            if (event.defaultPrevented || form.hasAttribute('data-no-loading')) return;

            const submitter = event.submitter || form.querySelector('button[type="submit"], button:not([type])');
            if (submitter && submitter.getAttribute('data-pharmasis-pending') === 'true') {
                event.preventDefault();
                return;
            }

            const kind = inferFormKind(form, submitter);
            const label = (submitter && submitter.getAttribute('data-loading-label')) || form.getAttribute('data-loading-label') || labelFor(kind);

            start(label);

            if (submitter && (submitter.tagName === 'BUTTON' || submitter.tagName === 'INPUT')) {
                const state = {
                    wasDisabled: !!submitter.disabled,
                    originalNodes: submitter.tagName === 'BUTTON' ? Array.from(submitter.childNodes).map(function (n) { return n.cloneNode(true); }) : null,
                    timer: null,
                };
                submitter.setAttribute('data-pharmasis-pending', 'true');
                submitter.setAttribute('aria-busy', 'true');
                pendingButtons.set(submitter, state);

                // Defer disabling slightly so the clicked button's name/value still submits in FormData.
                window.setTimeout(function () {
                    if (pendingButtons.has(submitter)) {
                        submitter.disabled = true;
                    }
                }, 0);

                // Reveal inline spinner only if the request is genuinely taking time (>180ms).
                state.timer = window.setTimeout(function () {
                    if (!pendingButtons.has(submitter) || submitter.tagName !== 'BUTTON') return;
                    while (submitter.firstChild) submitter.removeChild(submitter.firstChild);
                    const spinner = document.createElement('span');
                    spinner.className = 'pharmasis-btn-spinner';
                    spinner.setAttribute('aria-hidden', 'true');
                    const text = document.createElement('span');
                    text.className = 'ms-2';
                    text.textContent = label;
                    submitter.appendChild(spinner);
                    submitter.appendChild(text);
                }, 180);
            }
        });

        // Clean restoration on bfcache Back/Forward navigation or tab focus after cancellation.
        window.addEventListener('pageshow', done);
        window.addEventListener('pagehide', function () {
            if (delayTimer !== null) {
                window.clearTimeout(delayTimer);
                delayTimer = null;
            }
        });

        window.PharmasisLoading = { start: start, done: done, labelFor: labelFor };
    })();
</script>
