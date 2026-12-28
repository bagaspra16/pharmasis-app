<!DOCTYPE html>
@php
    $localeMeta = config('pharmasis_identity.locale_meta', []);
    $supportedLocales = array_keys($localeMeta);
    $activeLocale = in_array(app()->getLocale(), $supportedLocales, true) ? app()->getLocale() : 'en';
    $activeMeta = $localeMeta[$activeLocale] ?? ['code' => 'en', 'native' => 'English', 'dir' => 'ltr'];
    $isRtl = ($activeMeta['dir'] ?? 'ltr') === 'rtl';

@endphp
<html lang="{{ $activeLocale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#3EAEB1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@hasSection('title')@yield('title') | Pharmasis @else Pharmasis @endif</title>
    <link rel="icon" href="{{ asset('images/icon.png') }}">

    <link rel="stylesheet" href="{{ asset('css/pharmasis-auth.css') }}?v={{ filemtime(public_path('css/pharmasis-auth.css')) }}">

    @include('partials.csrf-guard')
    @include('partials.bot-check')

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Geist:wght@300;400;500;600;700&family=Geist+Mono:wght@400;500&family=Instrument+Serif:ital,wght@0,400;1,400&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --auth-px: 50%;
            --auth-py: 38%;
            --auth-teal: #3EAEB1;
            --auth-teal-dark: #257a7d;
            --auth-teal-deep: #1f6d70;
            --auth-bg: #f4fafb;
            --auth-ink: #16323a;
            --auth-ease: cubic-bezier(0.22, 1, 0.36, 1);
        }

        html, body {
            min-height: 100%;
            overflow-x: clip;
        }

        body {
            font-family: 'Geist', 'Inter', system-ui, sans-serif;
            background-color: var(--auth-bg);
            color: var(--auth-ink);
            font-feature-settings: "ss01", "cv11";
            -webkit-font-smoothing: antialiased;
        }

        .font-display {
            font-family: 'Instrument Serif', ui-serif, Georgia, serif;
            letter-spacing: -0.015em;
        }

        .auth-stage {
            position: relative;
            min-height: 100vh;
            min-height: 100dvh;
            isolation: isolate;
        }

        .auth-backdrop {
            position: fixed;
            inset: 0;
            z-index: -1;
            pointer-events: none;
            overflow: hidden;
            background:
                radial-gradient(65rem 45rem at 12% 8%, rgba(62, 174, 177, 0.13), transparent 62%),
                radial-gradient(58rem 42rem at 88% 92%, rgba(159, 216, 225, 0.24), transparent 64%),
                var(--auth-bg);
        }

        .auth-grid {
            position:absolute;inset:0;overflow:hidden;
            -webkit-mask-image:radial-gradient(ellipse 78% 74% at 50% 45%,#000 32%,transparent 88%);
            mask-image:radial-gradient(ellipse 78% 74% at 50% 45%,#000 32%,transparent 88%);
        }
        .auth-grid::before {
            content:"";position:absolute;inset:-48px;
            background-image:linear-gradient(to right,rgba(45,138,141,.068) 1px,transparent 1px),linear-gradient(to bottom,rgba(45,138,141,.068) 1px,transparent 1px);
            background-size:48px 48px;
            animation:authGridDrift 1.6s linear infinite;
            will-change:transform;
        }
        .auth-mist {
            position: absolute;
            width: 38rem;
            height: 38rem;
            border-radius: 9999px;
            filter: blur(52px);
            opacity: 0.42;
            will-change: transform;
        }

        .auth-mist-a {
            top: -12rem;
            inset-inline-start: -10rem;
            background: radial-gradient(circle, rgba(62, 174, 177, 0.28), transparent 70%);
            animation: authMistFloatA 21s ease-in-out infinite alternate;
        }

        .auth-mist-b {
            bottom: -14rem;
            inset-inline-end: -10rem;
            background: radial-gradient(circle, rgba(159, 216, 225, 0.42), transparent 72%);
            animation: authMistFloatB 27s ease-in-out infinite alternate;
        }

        .auth-pointer-glow {
            position: absolute;
            inset: 0;
            opacity: 0;
            background: radial-gradient(34rem circle at var(--auth-px) var(--auth-py), rgba(62, 174, 177, 0.11), transparent 65%);
            transition: opacity 420ms ease;
        }

        @media (hover: hover) and (pointer: fine) {
            .auth-pointer-glow.is-active {
                opacity: 1;
            }
        }

        @keyframes authGridDrift {
            0%   { transform: translate3d(0, 0, 0); }
            100% { transform: translate3d(48px, 48px, 0); }
        }

        @keyframes authMistFloatA {
            0%   { transform: translate3d(0, 0, 0) scale(1); }
            100% { transform: translate3d(54px, 36px, 0) scale(1.08); }
        }

        @keyframes authMistFloatB {
            0%   { transform: translate3d(0, 0, 0) scale(1); }
            100% { transform: translate3d(-48px, -30px, 0) scale(1.07); }
        }

        .auth-backdrop[data-paused] *, .auth-backdrop[data-paused] .auth-grid::before {animation-play-state:paused!important}

        .auth-surface {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            border: 1px solid rgba(190, 217, 220, 0.85);
            box-shadow:
                0 20px 52px -18px rgba(11, 40, 42, 0.12),
                0 2px 8px -2px rgba(11, 40, 42, 0.04),
                0 1px 0 rgba(255, 255, 255, 0.95) inset;
        }

        /* ── Mutually exclusive crossfade + natural height switcher ── */
        .auth-switcher {
            position: relative;
            transition: height 280ms var(--auth-ease);
        }

        .auth-panel {
            transition: opacity 220ms var(--auth-ease), transform 260ms var(--auth-ease);
            will-change: opacity, transform;
        }

        .auth-panel.is-leaving {
            position: absolute;
            top: 0;
            inset-inline-start: 0;
            inset-inline-end: 0;
            opacity: 0;
            transform: translate3d(0, -4px, 0);
            pointer-events: none;
        }

        .auth-panel.is-entering {
            opacity: 0;
            transform: translate3d(0, 6px, 0);
        }

        .auth-panel.is-active {
            opacity: 1;
            transform: translate3d(0, 0, 0);
        }

        .auth-input {
            width: 100%;
            min-height: 2.75rem;
            border-radius: 0.75rem;
            border: 1px solid #c9d8dc;
            background-color: #ffffff;
            padding: 0.625rem 0.875rem;
            font-size: 0.9375rem;
            line-height: 1.4;
            color: #0b1f24;
            transition: border-color 160ms ease, box-shadow 160ms ease;
        }

        .auth-input::placeholder { color: #7c9096; }
        .auth-input:hover { border-color: #9bb5bc; }
        .auth-input:focus {
            outline: none;
            border-color: var(--auth-teal-dark);
            box-shadow: 0 0 0 3px rgba(62, 174, 177, 0.22);
        }
        .auth-input[aria-invalid="true"] { border-color: #be123c; }

        .auth-btn-primary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            min-height: 2.875rem;
            border-radius: 0.75rem;
            background: linear-gradient(135deg, #2b8386 0%, #1f6d70 100%);
            color: #ffffff;
            font-size: 0.9375rem;
            font-weight: 600;
            letter-spacing: -0.005em;
            box-shadow: 0 6px 18px -6px rgba(31, 109, 112, 0.48), 0 1px 0 rgba(255, 255, 255, 0.22) inset;
            transition: background-color 160ms ease, transform 160ms ease, box-shadow 160ms ease;
        }
        .auth-btn-primary:hover {
            background: linear-gradient(135deg, #257376 0%, #195b5e 100%);
            box-shadow: 0 10px 22px -8px rgba(31, 109, 112, 0.56);
        }
        .auth-btn-primary:active { transform: translateY(1px); }

        .auth-btn-google {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.625rem;
            width: 100%;
            min-height: 3rem;
            border-radius: 0.75rem;
            border: 1px solid #c5d2d9;
            background-color: #ffffff;
            color: #16242a;
            font-size: 0.9375rem;
            font-weight: 600;
            padding: 0 1rem;
            box-shadow: 0 1px 3px rgba(11, 31, 36, 0.06);
            transition: background-color 160ms ease, border-color 160ms ease, box-shadow 160ms ease;
        }
        a.auth-btn-google:hover {
            background-color: #f8fbfb;
            border-color: #93aeb6;
            box-shadow: 0 3px 10px rgba(11, 31, 36, 0.08);
        }
        .auth-btn-google[aria-disabled="true"],
        .auth-btn-google:disabled {
            cursor: not-allowed;
            background-color: #f7fafb;
            border-color: #dbe4e8;
            color: #62757c;
            box-shadow: none;
        }

        .auth-btn-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            width: 100%;
            min-height: 2.75rem;
            border-radius: 0.75rem;
            border: 1px solid #d2e1e4;
            background-color: #f8fcfc;
            color: #16323a;
            font-size: 0.875rem;
            font-weight: 600;
            padding: 0 1rem;
            transition: background-color 160ms ease, border-color 160ms ease;
        }
        .auth-btn-secondary:hover {
            background-color: #eef7f8;
            border-color: #9ec0c5;
        }

        .auth-back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            font-size: 0.75rem;
            font-weight: 600;
            color: var(--auth-teal-deep);
            border-radius: 0.5rem;
            padding: 0.25rem 0.375rem;
            margin-inline-start: -0.375rem;
            transition: color 160ms ease, background-color 160ms ease;
        }
        .auth-back-link:hover {
            background-color: #edf7f7;
            color: #154e50;
        }

        :is(a, button, input, select, textarea):focus-visible {
            outline: 2px solid #1f6d70;
            outline-offset: 2px;
        }
        .auth-input:focus-visible {
            outline: none;
            border-color: #1f6d70;
            box-shadow: 0 0 0 3px rgba(62, 174, 177, 0.28);
        }

        @media (prefers-reduced-motion: reduce) {
            .auth-grid::before, .auth-mist-a, .auth-mist-b {
                animation: none !important;
                transform: none !important;
            }
            .auth-pointer-glow { display: none !important; }
            .auth-switcher,
            .auth-panel,
            .auth-btn-primary,
            .auth-btn-google,
            .auth-btn-secondary,
            .auth-back-link,
            .auth-input {
                transition: none !important;
            }
        }
    </style>
    @include('partials.logout-confirmation-style')
    @stack('head')
</head>

<body class="antialiased selection:bg-primary/20 selection:text-ink-900">
    <a href="#auth-main" data-auth-i18n="skip_to_form"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:start-3 focus:z-50 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2 focus:text-xs focus:font-semibold focus:text-ink-900 focus:shadow-md">
        {{ __('auth_ui.skip_to_form') }}
    </a>

    <div class="auth-stage flex flex-col px-4 py-6 sm:px-6 sm:py-10">
        <div class="auth-backdrop" aria-hidden="true">
            <div class="auth-grid"></div>
            <div class="auth-mist auth-mist-a"></div>
            <div class="auth-mist auth-mist-b"></div>
            <div id="auth-pointer-glow" class="auth-pointer-glow"></div>
        </div>

        {{-- Minimal brand bar only (no global navigation, no footer, no top language selector) --}}
        <div class="w-full @yield('auth_width', 'max-w-[440px]') mx-auto flex items-center justify-between gap-4 mb-6 sm:mb-8">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-lg py-1 shrink-0" aria-label="Pharmasis">
                <img src="{{ asset('images/pharmasis-emblem-share.png') }}" alt="" class="w-8 h-8 object-contain shrink-0" style="background:transparent">
                <span class="font-display text-[1.6rem] leading-none text-ink-900">Pharmasis</span>
            </a>

            <a href="{{ route('home') }}"
                class="inline-flex items-center gap-1 text-xs font-medium text-ink-600 hover:text-primary-deep transition-colors rounded-lg px-2 py-1.5 -me-2">
                <svg class="w-3.5 h-3.5 shrink-0 rtl:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
                <span data-auth-i18n="back_home">{{ __('auth_ui.back_home') }}</span>
            </a>
        </div>

        <main id="auth-main" class="w-full @yield('auth_width', 'max-w-[440px]') mx-auto flex-1 flex flex-col justify-center pb-8 sm:pb-12">
            <div class="auth-surface rounded-2xl p-6 sm:p-8">
                @yield('content')
            </div>

            <p class="mt-5 text-center text-xs text-ink-500 leading-relaxed px-2" data-auth-i18n="public_note">
                {{ __('auth_ui.public_note') }}
            </p>
        </main>
    </div>

    @include('partials.auth-locale-script')
    <script>
        (function () {
            const backdrop=document.querySelector('.auth-backdrop');
            const setBackdropVisibility=()=>backdrop?.toggleAttribute('data-paused',document.hidden);
            document.addEventListener('visibilitychange',setBackdropVisibility);
            setBackdropVisibility();
            const reduceMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
            // Mutually exclusive Google-first <-> Email switcher with calm crossfade + natural height animation.
            document.querySelectorAll('[data-auth-switcher]').forEach(function (switcher) {
                const googlePanel = switcher.querySelector('[data-auth-panel="google"]');
                const emailPanel = switcher.querySelector('[data-auth-panel="email"]');
                if (!googlePanel || !emailPanel) return;

                let currentMode = switcher.getAttribute('data-initial-mode') === 'email' ? 'email' : 'google';
                let transitionToken = 0;
                let cleanupTimer = null;

                function focusAfterSwitch(mode) {
                    if (mode === 'email') {
                        const firstField = emailPanel.querySelector('input:not([type="hidden"])');
                        if (firstField && typeof firstField.focus === 'function') {
                            firstField.focus({ preventScroll: true });
                        }
                    } else {
                        const emailTrigger = googlePanel.querySelector('[data-auth-switch-to="email"]');
                        if (emailTrigger && typeof emailTrigger.focus === 'function') {
                            emailTrigger.focus({ preventScroll: true });
                        }
                    }
                }

                function switchTo(targetMode) {
                    if (targetMode !== 'google' && targetMode !== 'email') return;
                    if (targetMode === currentMode) return;

                    const fromPanel = currentMode === 'google' ? googlePanel : emailPanel;
                    const toPanel = targetMode === 'google' ? googlePanel : emailPanel;
                    currentMode = targetMode;
                    switcher.setAttribute('data-mode', targetMode);

                    const token = ++transitionToken;
                    if (cleanupTimer !== null) {
                        window.clearTimeout(cleanupTimer);
                        cleanupTimer = null;
                    }

                    if (reduceMotion) {
                        fromPanel.hidden = true;
                        fromPanel.setAttribute('inert', '');
                        fromPanel.classList.remove('is-active', 'is-leaving', 'is-entering');

                        toPanel.hidden = false;
                        toPanel.removeAttribute('inert');
                        toPanel.classList.remove('is-leaving', 'is-entering');
                        toPanel.classList.add('is-active');

                        switcher.style.height = '';
                        switcher.style.overflow = '';
                        focusAfterSwitch(targetMode);
                        return;
                    }

                    const startHeight = switcher.offsetHeight;
                    switcher.style.height = startHeight + 'px';
                    switcher.style.overflow = 'hidden';

                    fromPanel.classList.remove('is-active', 'is-entering');
                    fromPanel.classList.add('is-leaving');
                    fromPanel.setAttribute('inert', '');

                    toPanel.hidden = false;
                    toPanel.removeAttribute('inert');
                    toPanel.classList.remove('is-leaving', 'is-active');
                    toPanel.classList.add('is-entering');

                    const endHeight = toPanel.offsetHeight;

                    // Reflow so browser commits starting height and entering opacity/transform.
                    void switcher.offsetHeight;

                    window.requestAnimationFrame(function () {
                        if (token !== transitionToken) return;
                        switcher.style.height = endHeight + 'px';
                        toPanel.classList.remove('is-entering');
                        toPanel.classList.add('is-active');
                    });

                    cleanupTimer = window.setTimeout(function () {
                        if (token !== transitionToken) return;
                        fromPanel.hidden = true;
                        fromPanel.classList.remove('is-leaving');
                        switcher.style.height = '';
                        switcher.style.overflow = '';
                        cleanupTimer = null;
                        focusAfterSwitch(targetMode);
                    }, 300);
                }

                switcher.querySelectorAll('[data-auth-switch-to]').forEach(function (trigger) {
                    trigger.addEventListener('click', function () {
                        switchTo(trigger.getAttribute('data-auth-switch-to'));
                    });
                });
            });

            // Accessible password visibility toggles
            document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    const inputId = btn.getAttribute('aria-controls');
                    const input = inputId ? document.getElementById(inputId) : null;
                    if (!input) return;
                    const showing = input.type === 'text';
                    input.type = showing ? 'password' : 'text';
                    btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
                    btn.setAttribute('aria-label', showing ? btn.dataset.labelShow : btn.dataset.labelHide);
                    btn.querySelector('[data-eye-open]').classList.toggle('hidden', !showing);
                    btn.querySelector('[data-eye-closed]').classList.toggle('hidden', showing);
                });
            });

            // Subtle pointer spotlight on fine pointers, disabled for reduced motion.
            const finePointer = !!(window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches);
            const glow = document.getElementById('auth-pointer-glow');

            if (!reduceMotion && finePointer && glow) {
                let rafId = null;
                let targetX = 50;
                let targetY = 38;
                const root = document.documentElement;

                window.addEventListener('pointermove', function (e) {
                    targetX = (e.clientX / Math.max(window.innerWidth, 1)) * 100;
                    targetY = (e.clientY / Math.max(window.innerHeight, 1)) * 100;
                    if (!glow.classList.contains('is-active')) {
                        glow.classList.add('is-active');
                    }
                    if (rafId === null) {
                        rafId = window.requestAnimationFrame(function () {
                            root.style.setProperty('--auth-px', targetX.toFixed(2) + '%');
                            root.style.setProperty('--auth-py', targetY.toFixed(2) + '%');
                            rafId = null;
                        });
                    }
                }, { passive: true });
            }
        })();
    </script>
    @include('partials.navigation-feedback')
    @stack('scripts')
    @include('partials.logout-confirmation')
</body>

</html>
