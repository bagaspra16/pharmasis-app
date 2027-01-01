{{-- HERO — MediCheck AI · Screening Further-Question Flow --}}
<div x-data="mediCheckHeroId()" id="ceksehat-root">
    <style>
        /* Match the default Alpine state before it hydrates. */
        html:not([data-ui-ready]) #ceksehat-section { align-items: flex-start; }
        html:not([data-ui-ready]) .mc-initial-content { padding-top: 6rem; padding-bottom: 3rem; }
        html:not([data-ui-ready]) .mc-grid-highlight { mask-image: radial-gradient(350px circle at -1000px -1000px, black, transparent); }
        @media (max-width: 767px) {
            /* An expanding intake form must not recenter the heading on mobile. */
            #ceksehat-section { align-items: flex-start !important; }
        }
        @media (min-width: 768px) {
            html:not([data-ui-ready]) .mc-initial-content { padding-top: 7rem; padding-bottom: 4rem; }
        }

        /* One shared, in-flow stage for Type, Voice and Search. Keeping a
           common footprint prevents the hero heading and controls jumping
           between tabs, while expanded forms and recordings can grow. */
        #mc-intake-shell {
            max-width: 36rem;
            width: 100%;
            min-width: 0;
            /* Extra breathing room below the headline; boot and all modes share this offset. */
            padding-block-start: .75rem;
        }
        @media (min-width: 768px) {
            #mc-intake-shell { padding-block-start: 1.125rem; }
        }
        .mc-intake-tabbar { max-width: 100%; }
        .mc-intake-tabbar button {
            min-height: 40px;
            justify-content: center;
            position: relative;
            isolation: isolate;
            color: #64748b;
            background-color: transparent;
        }
        /* Animate the visual selection without changing the button dimensions. */
        .mc-intake-tabbar button::before {
            content: "";
            position: absolute;
            inset: 0;
            border-radius: inherit;
            z-index: -1;
            pointer-events: none;
            background: linear-gradient(135deg,#0d9488,#0f766e);
            box-shadow: 0 3px 10px rgba(13,148,136,.22);
            opacity: 0;
            transform: scale(.96);
        }
        .mc-intake-tabbar button[aria-pressed="true"] { color: #fff; }
        .mc-intake-tabbar button[aria-pressed="true"]::before {
            opacity: 1;
            transform: scale(1);
        }
        .mc-intake-tabbar button[aria-pressed="false"]:hover {
            color: #334155;
            background-color: rgba(255,255,255,.6);
        }
        .mc-intake-tabbar button:focus-visible { outline: 2px solid #0f766e; outline-offset: 2px; }
        @media (prefers-reduced-motion: no-preference) {
            .mc-intake-tabbar button {
                transition: color 160ms ease, background-color 160ms ease;
            }
            .mc-intake-tabbar button::before {
                transition: opacity 180ms ease, transform 180ms cubic-bezier(.2,.7,.3,1);
            }
            /* x-show hides the old panel immediately. Only the newly visible
               panel animates, so rapid switching never leaves two live inputs. */
            .mc-intake-tabpanel {
                animation: mcIntakePanelEnter 200ms cubic-bezier(.2,.7,.3,1);
            }
            @keyframes mcIntakePanelEnter {
                from { opacity: .35; transform: translateY(4px); }
                to { opacity: 1; transform: translateY(0); }
            }
        }
        .mc-intake-stage {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            align-items: start;
            min-block-size: 16.5rem;
            width: 100%;
        }
        .mc-intake-tabpanel {
            grid-area: 1 / 1;
            position: relative;
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }
        .mc-intake-voice { padding-block: 1rem; }
        /* Tactile recording control: restrained depth, consistent silhouette. */
        .mc-voice-button {
            --voice-top: #3eb1b3;
            --voice-mid: #258c91;
            --voice-bottom: #196970;
            --voice-edge: #195d64;
            position: relative;
            isolation: isolate;
            border: 1px solid rgba(23,99,106,.36);
            background: radial-gradient(ellipse at 30% 15%,rgba(255,255,255,.20),transparent 58%),
                linear-gradient(155deg,var(--voice-top),var(--voice-mid) 53%,var(--voice-bottom));
            box-shadow: inset 0 2px 3px rgba(255,255,255,.38), inset 0 -6px 10px rgba(12,61,66,.20),
                0 5px 0 var(--voice-edge), 0 10px 14px rgba(23,94,100,.22), 0 17px 19px -11px rgba(17,72,76,.24);
            color: #fff;
            cursor: pointer;
            flex: none;
        }
        .mc-voice-button::before {
            content: "";
            position: absolute;
            border-radius: inherit;
            pointer-events: none;
        }
        .mc-voice-button::before {
            inset: 4px;
            border: 1px solid rgba(255,255,255,.14);
            border-block-start-color: rgba(255,255,255,.34);
            background: linear-gradient(165deg,rgba(255,255,255,.09),transparent 42%);
            z-index: -1;
        }
        .mc-voice-button--recording {
            --voice-top: #d06d73;
            --voice-mid: #bd494f;
            --voice-bottom: #94343d;
            --voice-edge: #84313a;
            border-color: rgba(132,49,58,.44);
        }
        .mc-voice-button--busy {
            --voice-top: #719d9e;
            --voice-mid: #477b7e;
            --voice-bottom: #355f64;
            --voice-edge: #31575b;
        }
        .mc-voice-button svg { position: relative; z-index: 1; }
        .mc-voice-button:focus-visible { outline: 2px solid #0f766e; outline-offset: 4px; }
        .mc-voice-button:disabled { cursor: not-allowed; opacity: .88; }
        .mc-voice-button--busy:disabled { cursor: wait; }
        @media (prefers-reduced-motion: no-preference) {
            .mc-voice-button { transition: transform 150ms ease-out, box-shadow 150ms ease-out; }
            @media (hover: hover) {
                .mc-voice-button:not(:disabled):hover {
                    transform: translateY(-1px);
                    box-shadow: inset 0 2px 3px rgba(255,255,255,.36), inset 0 -5px 8px rgba(12,61,66,.15),
                        0 6px 0 var(--voice-edge), 0 12px 18px rgba(23,94,100,.24);
                }
            }
            .mc-voice-button:not(:disabled):active {
                transform: translateY(2px);
                box-shadow: inset 0 1px 3px rgba(255,255,255,.22), inset 0 -3px 6px rgba(12,61,66,.15),
                    0 2px 0 var(--voice-edge), 0 5px 12px rgba(23,94,100,.17);
            }
            .mc-voice-spinner { animation: mcVoiceSpin .9s linear infinite; }
            @keyframes mcVoiceSpin { to { transform: rotate(360deg); } }
        }
        /* Reserve the explanation footprint even before a toast or block.
           The partner strip remains anchored when the explanation is revealed. */
        .mc-security-slot {
            width: 100%;
            max-width: 36rem;
            min-width: 0;
            margin: 0 auto 1.25rem;
            box-sizing: border-box;
        }
        .mc-security-slot--intake,
        html:not([data-ui-ready]) .mc-security-slot {
            min-block-size: 2.75rem;
            margin-block: -.75rem .25rem;
        }
        .mc-security-context {
            width: 100%;
            padding-inline: .25rem;
            text-align: start;
            font: 500 .82rem/1.5 'Geist', system-ui, sans-serif;
            color: #536971;
            overflow-wrap: anywhere;
        }
        @media (max-width: 640px) {
            .mc-security-slot--intake,
            html:not([data-ui-ready]) .mc-security-slot { min-block-size: 3.75rem; }
        }
        @media (max-width: 360px) {
            .mc-security-slot--intake,
            html:not([data-ui-ready]) .mc-security-slot { min-block-size: 5rem; }
        }
        .mc-security-context p { margin: 0; }
        .mc-security-context-enter,
        .mc-security-context-leave { transition: opacity 180ms ease, transform 180ms ease; }
        .mc-security-context-hidden { opacity: 0; transform: translateY(4px); }
        .mc-security-context-shown { opacity: 1; transform: translateY(0); }
        @media (prefers-reduced-motion: reduce) {
            .mc-security-context-enter, .mc-security-context-leave { transition: none; }
            .mc-security-context-hidden, .mc-security-context-shown { transform: none; }
        }

        /* The shared hero may also render on a route without a preload guard. */
        .mc-home-skeleton { display: none; }
        @media (min-width: 768px) {
            #ceksehat-section.mc-intake-phase .mc-initial-content,
            html:not([data-ui-ready]) #ceksehat-section .mc-initial-content {
                padding-top: max(7rem, min(15vh, 10rem));
            }
        }
        @media (max-width: 480px) {
            .mc-intake-tabbar { gap: .25rem; }
            .mc-intake-tabbar button { padding-inline: .75rem; min-height: 44px; }
            .mc-intake-search-input { padding-inline: .65rem; min-width: 0; }
            .mc-intake-search-button { padding-inline: 1rem; }
        }

        @keyframes mcIndeterminate {
            0% {
                transform: translateX(-110%);
            }

            100% {
                transform: translateX(340%);
            }
        }

        .mc-progress-indeterminate {
            animation: mcIndeterminate 1.45s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        }
    </style>

    <section class="relative min-h-screen flex justify-center overflow-x-clip bg-slate-50"
        :class="phase === 'emergency' ? 'items-start' : (phase === 'intake' ? 'items-start mc-intake-phase' : 'items-center')"
        id="ceksehat-section" x-data="socialGrid()" @mousemove="handleMouseMove" x-ref="container">

        {{-- Infinite Grid Layer 1 --}}
        <div class="absolute inset-0 z-0 opacity-10 pointer-events-none">
            <svg class="w-full h-full text-slate-400">
                <defs>
                    <pattern id="grid-id-base" width="40" height="40" patternUnits="userSpaceOnUse" :x="gridOffsetX"
                        :y="gridOffsetY">
                        <path d="M 40 0 L 0 0 0 40" fill="none" stroke="currentColor" stroke-width="1" />
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#grid-id-base)" />
            </svg>
        </div>

        {{-- Infinite Grid Layer 2: mouse highlight --}}
        <div class="absolute inset-0 z-0 opacity-50 pointer-events-none transition-opacity duration-300 mc-grid-highlight"
            :style="`mask-image: radial-gradient(350px circle at ${mouseX}px ${mouseY}px, black, transparent); -webkit-mask-image: radial-gradient(350px circle at ${mouseX}px ${mouseY}px, black, transparent);`">
            <svg class="w-full h-full text-primary">
                <defs>
                    <pattern id="grid-id-active" width="40" height="40" patternUnits="userSpaceOnUse" :x="gridOffsetX"
                        :y="gridOffsetY">
                        <path d="M 40 0 L 0 0 0 40" fill="none" stroke="currentColor" stroke-width="1.5" />
                    </pattern>
                </defs>
                <rect width="100%" height="100%" fill="url(#grid-id-active)" />
            </svg>
        </div>

        {{-- Ambient blobs --}}
        <div class="absolute inset-0 pointer-events-none z-0">
            <div class="absolute right-[-10%] top-[-10%] w-[40%] h-[40%] rounded-full bg-teal-400/20 blur-[120px]">
            </div>
            <div class="absolute left-[10%] bottom-[-10%] w-[30%] h-[30%] rounded-full bg-emerald-400/20 blur-[100px]">
            </div>
            <div class="absolute left-[-10%] top-[30%] w-[30%] h-[30%] rounded-full bg-primary/15 blur-[120px]"></div>
        </div>

        {{-- Content --}}
        <div class="relative z-10 max-w-5xl mx-auto px-4 text-center w-full mc-initial-content"
            :class="phase === 'emergency' ? 'pt-24 sm:pt-28 pb-24 sm:pb-28' : 'pt-24 pb-12 md:pt-28 md:pb-16'">

            {{-- Headline & 3-step onboarding (hidden during active emergency focus so urgent triage stays anchored at top) --}}
            <div x-show="phase !== 'emergency'">
                {{-- Headline in one single elegant line --}}
                <h1
                    class="font-display text-3xl sm:text-4xl md:text-5xl lg:text-[4.6rem] text-ink-900 mb-5 leading-tight tracking-tight whitespace-normal">
                    <span data-i18n="hero_title_1">What you feel</span>
                    <span class="italic"
                        style="background: linear-gradient(135deg,#3EAEB1 10%,#1a7a7d 90%); -webkit-background-clip:text; -webkit-text-fill-color:transparent; padding-right: 0.05em;"
                        data-i18n="hero_title_2">deserves a real answer.</span>
                </h1>

                {{-- Richer, wider, and well-explained description --}}
                <p class="text-sm md:text-[15px] text-slate-600 mb-3 max-w-3xl mx-auto leading-relaxed text-center sm:text-justify md:text-center"
                    data-i18n="hero_desc">
                    Describe your symptoms in plain language. Pharmasis' MediCore AI analyzes your input, asks the follow-up
                    questions that matter, and delivers a clinically structured conclusion for both patients and healthcare
                    providers.
                </p>

                {{-- How it works — 3 steps --}}
                <div class="flex flex-wrap items-center justify-center gap-2 mb-5 text-[11px] font-medium">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full glass-soft text-primary-dark">
                        <span
                            class="w-4 h-4 rounded-full bg-primary/15 text-primary text-[9px] font-bold flex items-center justify-center">1</span>
                        <span data-i18n="hero_step_1">Describe what you feel</span>
                    </span>
                    <svg class="w-3 h-3 text-ink-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full glass-soft text-primary-dark">
                        <span
                            class="w-4 h-4 rounded-full bg-primary/15 text-primary text-[9px] font-bold flex items-center justify-center">2</span>
                        <span data-i18n="hero_step_2">Answer AI screening</span>
                    </span>
                    <svg class="w-3 h-3 text-ink-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full glass-soft text-primary-dark">
                        <span
                            class="w-4 h-4 rounded-full bg-primary/15 text-primary text-[9px] font-bold flex items-center justify-center">3</span>
                        <span data-i18n="hero_step_3">Get your conclusion</span>
                    </span>
                </div>
            </div>

            {{-- ══════════════ INTAKE: first prompt (text / voice / search) ══════════════ --}}
            <div id="mc-intake-shell" x-show="phase === 'intake' && !screening" x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                class="w-full mx-auto flex flex-col items-center mt-2 mb-6 relative z-20">

                {{-- Static mode-matched loading silhouettes; no controls or patient content. --}}
                <div class="mc-home-skeleton" role="status" aria-live="polite">
                    <span class="sr-only" data-i18n="loading_navigating">Loading…</span>
                    <div class="mc-home-skeleton-tabs" aria-hidden="true">
                        @foreach(['text'=>'hero_tab_type','voice'=>'hero_tab_voice','search'=>'hero_tab_search'] as $mode=>$label)
                            <span class="mc-home-skeleton-tab" data-mode="{{ $mode }}">
                                <span class="mc-home-skeleton-tab-icon"></span>
                                <span class="mc-home-skeleton-tab-label" data-i18n="{{ $label }}">{{ app(\App\Services\UiTranslationService::class)->get($label) }}</span>
                            </span>
                        @endforeach
                    </div>
                    <div class="mc-home-skeleton-stage" aria-hidden="true">
                        <div class="mc-home-skeleton-panel mc-home-skeleton-text" data-mode="text">
                            <div class="mc-home-skeleton-row"><span></span><span></span><span></span><span></span></div>
                            <div class="mc-home-skeleton-lines"><span></span><span></span><span></span></div>
                            <div class="mc-home-skeleton-footer"><span></span><span class="mc-home-skeleton-end"></span></div>
                        </div>
                        <div class="mc-home-skeleton-panel mc-home-skeleton-voice" data-mode="voice">
                            <span class="mc-home-skeleton-mic"></span>
                            <div class="mc-home-skeleton-voice-caption"><span></span><span></span></div>
                        </div>
                        <div class="mc-home-skeleton-panel mc-home-skeleton-search" data-mode="search">
                            <div class="mc-home-skeleton-searchbar">
                                <span class="mc-home-skeleton-search-icon"></span>
                                <span class="mc-home-skeleton-search-label"></span>
                                <span class="mc-home-skeleton-search-action"></span>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Tabs --}}
                <div x-cloak class="mc-intake-tabbar inline-flex flex-wrap justify-center p-1.5 rounded-3xl md:rounded-full mb-4"
                    style="background: rgba(255,255,255,0.72); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.9); box-shadow: 0 4px 20px rgba(62,174,177,0.12), 0 1px 0 rgba(255,255,255,0.9) inset;">
                    <button type="button" @click="selectInputMode('text')" :aria-pressed="(activeTab === 'text').toString()"
                        class="px-5 py-2 rounded-full text-xs font-semibold flex items-center gap-1.5">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span data-i18n="hero_tab_type">Type</span>
                    </button>
                    <button type="button" @click="selectInputMode('voice')" :aria-pressed="(activeTab === 'voice').toString()"
                        class="px-5 py-2 rounded-full text-xs font-semibold flex items-center gap-1.5">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 1a3 3 0 00-3 3v8a3 3 0 006 0V4a3 3 0 00-3-3z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 10v2a7 7 0 01-14 0v-2" />
                        </svg>
                        <span data-i18n="hero_tab_voice">Voice</span>
                    </button>
                    <button type="button" @click="selectInputMode('search')" :aria-pressed="(activeTab === 'search').toString()"
                        class="px-5 py-2 rounded-full text-xs font-semibold flex items-center gap-1.5">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span data-i18n="hero_tab_search">Search Medicine</span>
                    </button>
                </div>

                {{-- Input Area --}}
                <div class="mc-intake-stage relative">

                    {{-- 1. Voice --}}
                    <div x-show="activeTab === 'voice'" x-cloak
                        class="mc-intake-tabpanel mc-intake-voice flex flex-col items-center">

                        <button type="button" @click="toggleRecording()" :disabled="transcribing || screening || securityChecking || _voiceStarting || _voiceStopping"
                            :aria-busy="(transcribing || securityChecking || _voiceStarting || _voiceStopping).toString()"
                            :aria-label="transcribing ? intakeLabel('intake_transcribing') : ((securityChecking || _voiceStarting || _voiceStopping) ? intakeLabel('loading_submitting', 'Processing…') : (recording ? intakeLabel('voice_recording_tap_stop', 'Recording. Tap again when done.') : intakeLabel('voice_tap_to_speak', 'Tap the microphone and tell us how you feel. Review the text before sending.')))"
                            :class="{ 'mc-voice-button--recording': recording && !(transcribing || securityChecking || _voiceStarting || _voiceStopping), 'mc-voice-button--busy': transcribing || securityChecking || _voiceStarting || _voiceStopping }"
                            class="mc-voice-button w-24 h-24 sm:w-28 sm:h-28 rounded-full flex items-center justify-center">
                            <svg x-show="!recording && !(transcribing || securityChecking || _voiceStarting || _voiceStopping)" aria-hidden="true" class="w-10 h-10 sm:w-12 sm:h-12"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M12 1a3 3 0 00-3 3v8a3 3 0 006 0V4a3 3 0 00-3-3z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M19 10v2a7 7 0 01-14 0v-2" />
                                <line x1="12" y1="19" x2="12" y2="23" stroke-width="1.8" stroke-linecap="round" />
                                <line x1="8" y1="23" x2="16" y2="23" stroke-width="1.8" stroke-linecap="round" />
                            </svg>
                            <svg x-show="recording && !(transcribing || securityChecking || _voiceStarting || _voiceStopping)" x-cloak aria-hidden="true" class="w-10 h-10 sm:w-12 sm:h-12"
                                fill="currentColor" viewBox="0 0 24 24">
                                <rect x="6" y="6" width="12" height="12" rx="2" />
                            </svg>
                            <svg x-show="transcribing || securityChecking || _voiceStarting || _voiceStopping" x-cloak aria-hidden="true" class="mc-voice-spinner w-10 h-10 sm:w-12 sm:h-12"
                                fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4" />
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                            </svg>
                        </button>
                        <p class="text-xs text-slate-500 mt-4 font-medium"
                            x-text="transcribing ? intakeLabel('intake_transcribing') : ((securityChecking || _voiceStarting || _voiceStopping) ? intakeLabel('loading_submitting', 'Processing…') : (recording ? intakeLabel('voice_recording_tap_stop', 'Recording. Tap again when done.') : intakeLabel('voice_tap_to_speak', 'Tap the microphone and tell us how you feel. Review the text before sending.')))">
                        </p>

                        <div x-show="recording" x-cloak class="mt-4 mx-auto w-full max-w-sm">
                            <div class="rounded-xl px-4 py-3"
                                style="background: rgba(255,255,255,0.82); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.9); box-shadow: 0 4px 20px rgba(62,174,177,0.12);">
                                <div class="flex items-center justify-between mb-2">
                                    <span class="flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-red-500 animate-ping"></span>
                                        <span class="text-[10px] text-red-500 font-bold tracking-widest uppercase"
                                            data-i18n="voice_recording_badge">Recording</span>
                                    </span>
                                    <span class="text-[10px] text-slate-400"
                                        data-i18n="voice_active_transcription">Speak naturally</span>
                                </div>
                                <canvas x-ref="waveCanvas" width="320" height="48"
                                    class="w-full h-12 rounded-lg bg-slate-50/60"></canvas>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Text --}}
                    <div x-show="activeTab === 'text'" x-cloak
                        class="mc-intake-tabpanel flex flex-col items-center">

                        {{-- Voice Transcription Review Gate Banner --}}
                        <div x-show="voiceReviewPending" x-cloak
                            class="w-full mb-3 rounded-2xl border-2 border-teal-400/80 bg-teal-50/95 px-4 py-3 text-left shadow-sm">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold text-teal-900 uppercase tracking-wider"
                                        data-i18n="voice_review_title">
                                        Review what we heard
                                    </p>
                                    <p class="text-xs text-teal-800 mt-0.5 leading-relaxed"
                                        data-i18n="voice_review_desc">
                                        Check that the symptoms, medicines, doses, and person experiencing them are correct.
                                        Edit the text if needed before continuing.
                                    </p>
                                </div>
                                <button type="button" @click="rerecordVoice()"
                                    class="flex-shrink-0 text-[11px] font-semibold text-teal-700 hover:text-teal-900 bg-white border border-teal-200 px-3 py-1.5 rounded-full transition-colors"
                                    data-i18n="voice_rerecord_btn">
                                    Re-record
                                </button>
                            </div>
                            <template x-if="voicePreview?.red_flag_phrases?.length">
                                <div class="mt-2.5 rounded-xl bg-amber-50 border border-amber-300 px-3 py-2">
                                    <p class="text-[11px] font-bold text-amber-900"
                                        data-i18n="voice_review_urgent_warn">
                                        Some words may indicate an emergency. Check that they reflect the symptoms happening now:
                                    </p>
                                    <p class="text-xs text-amber-800 mt-0.5 font-medium"
                                        x-text="voicePreview.red_flag_phrases.join(', ')"></p>
                                </div>
                            </template>
                        </div>

                        <div class="w-full rounded-3xl p-3"
                            style="background: rgba(255,255,255,0.85); backdrop-filter: blur(24px); border: 1px solid rgba(255,255,255,0.95); box-shadow: 0 8px 32px rgba(62,174,177,0.15), 0 1px 0 rgba(255,255,255,0.9) inset;">
                            <div class="flex flex-col">
                                {{-- Patient Identity & Perspective Quick Selector (Defaults to Patient Mode) --}}
                                <div
                                    class="flex flex-wrap items-center gap-1.5 px-3 pt-1 pb-2 border-b border-slate-200/50 text-left">
                                    <span class="text-[11px] font-semibold text-slate-500 mr-0.5"
                                        data-i18n="intake_patient_for">For:</span>
                                    <template x-for="opt in patientRelationOptions" :key="opt.value">
                                        <button type="button" @click="setPatientRelation(opt.value)"
                                            :disabled="screening"
                                            :aria-pressed="(patientContext.patient_relation === opt.value).toString()"
                                            class="px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"
                                            :class="patientContext.patient_relation === opt.value
                                                ? 'bg-teal-700 text-white border-teal-700 shadow-sm'
                                                : 'bg-white/80 text-slate-600 border-slate-200 hover:border-teal-400'"
                                            x-text="opt.label"></button>
                                    </template>
                                    <div class="ml-auto flex items-center gap-1.5 flex-wrap">
                                        {{-- Upfront Perspective Toggle (Default: Patient Mode) --}}
                                        @if(auth()->user()?->canViewClinicianReports() ?? false)
<div role="group" aria-label="Assessment Perspective" :aria-label="intakeLabel('intake_perspective')"
                                            class="inline-flex items-center p-0.5 rounded-full bg-slate-100/90 border border-slate-200">
                                            <button type="button" @click="setPerspective('patient')"
                                                :disabled="screening"
                                                :aria-pressed="(perspective === 'patient').toString()"
                                                class="px-2.5 py-1 rounded-full text-[10px] font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500"
                                                :class="perspective === 'patient' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-800'"
                                                data-i18n="perspective_patient">Patient</button>
                                            <button type="button" @click="setPerspective('doctor')"
                                                :disabled="screening"
                                                :aria-pressed="(perspective === 'doctor').toString()"
                                                class="px-2.5 py-1 rounded-full text-[10px] font-bold transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-600"
                                                :class="perspective === 'doctor' ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-600 hover:text-slate-800'"
                                                data-i18n="perspective_clinician">Clinician</button>
                                        </div>
@endif
                                        <button type="button" @click="showProfilePanel = !showProfilePanel"
                                            :disabled="screening" :aria-expanded="showProfilePanel.toString()"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"
                                            :class="showProfilePanel || profileSummaryCount > 0 ? 'bg-teal-50 text-teal-800 border-teal-300' : 'bg-white/80 text-slate-500 border-slate-200 hover:border-teal-300'">
                                            <span data-i18n="intake_profile_btn">Patient Details</span>
                                            <span x-show="profileSummaryCount > 0" x-cloak
                                                class="px-1.5 py-0.2 rounded-full bg-teal-700 text-white text-[9px]"
                                                x-text="profileSummaryCount"></span>
                                        </button>
                                    </div>
                                </div>

                                {{-- Collapsible Patient Clinical Details (Age, Meds, Allergies, History) --}}
                                <div x-show="showProfilePanel" x-cloak x-collapse
                                    class="px-3 py-3 border-b border-slate-200/60 bg-slate-50/70 rounded-2xl my-2 text-left space-y-3">
                                    {{-- Patient Age Group --}}
                                    <div>
                                        <label
                                            class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1"
                                            data-i18n="intake_patient_age">
                                            Patient's Age Group (optional)
                                        </label>
                                        <div class="flex flex-wrap gap-1.5">
                                            <template x-for="ag in ageGroupOptions" :key="ag.value">
                                                <button type="button"
                                                    @click="patientContext.age = (patientContext.age === ag.value ? '' : ag.value); persistDraft()"
                                                    class="px-2.5 py-1 rounded-full text-[11px] font-medium border transition-colors"
                                                    :class="patientContext.age === ag.value ? 'bg-teal-700 text-white border-teal-700' : 'bg-white text-slate-600 border-slate-200 hover:border-teal-300'"
                                                    x-text="ag.label"></button>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- Medications with Drug Catalog Autocomplete + Manual Entry --}}
                                    <div class="relative">
                                        <label
                                            class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1"
                                            data-i18n="intake_meds_label">
                                            Current / Recent Medications
                                        </label>
                                        <div class="flex flex-wrap gap-1.5 mb-1.5"
                                            x-show="patientContext.medications.length" x-cloak>
                                            <template x-for="(med, mi) in patientContext.medications" :key="mi">
                                                <span
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-medium border"
                                                    :class="med.verification === 'catalog_matched' ? 'bg-emerald-50 border-emerald-300 text-emerald-900' : 'bg-amber-50 border-amber-300 text-amber-900'">
                                                    <span
                                                        x-text="med.name + (med.dose ? ' ' + med.dose : '') + (med.status === 'past' ? ' (' + intakeLabel('intake_past') + ')' : '')"></span>
                                                    <span class="text-[9px] uppercase font-bold opacity-75"
                                                        x-text="'· ' + intakeLabel(med.verification === 'catalog_matched' ? 'intake_catalog' : 'intake_manual')"></span>
                                                    <button type="button" @click="removeMed(mi)"
                                                        class="ml-1 text-slate-500 hover:text-red-600 font-bold"
                                                        aria-label="Remove medication" :aria-label="intakeLabel('intake_remove_med')">×</button>
                                                </span>
                                            </template>
                                        </div>
                                        <div class="flex flex-wrap sm:flex-nowrap gap-1.5">
                                            <div class="relative flex-1 min-w-[140px]">
                                                <input type="text" x-model="medDraft.name"
                                                    @input.debounce.250ms="searchMedSuggestions()"
                                                    @keydown.enter.prevent="addManualMed()"
                                                    data-i18n-placeholder="intake_med_placeholder" :placeholder="intakeLabel('intake_med_placeholder')" placeholder="Medicine name (e.g. Paracetamol)..."
                                                    class="w-full bg-white text-slate-800 text-xs px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-500" />
                                                <div x-show="medSuggestions.length > 0" x-cloak
                                                    @click.outside="medSuggestions = []"
                                                    class="absolute left-0 right-0 top-full mt-1 bg-white rounded-xl shadow-lg border border-slate-200 max-h-40 overflow-y-auto z-40">
                                                    <template x-for="sug in medSuggestions" :key="sug.id || sug.name">
                                                        <button type="button" @click="selectCatalogMed(sug)"
                                                            class="w-full text-left px-3 py-2 text-xs hover:bg-teal-50 border-b border-slate-100 last:border-0 flex items-center justify-between gap-2">
                                                            <span class="font-semibold text-slate-800 truncate"
                                                                x-text="sug.name"></span>
                                                            <span class="text-[10px] text-teal-700 flex-shrink-0"
                                                                x-text="sug.generic_name || sug.drug_class || intakeLabel('intake_catalog')"></span>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                            <input type="text" x-model="medDraft.dose"
                                                @keydown.enter.prevent="addManualMed()" data-i18n-placeholder="intake_dose_placeholder" :placeholder="intakeLabel('intake_dose_placeholder')" placeholder="Dose (e.g. 500mg)"
                                                class="w-28 bg-white text-slate-800 text-xs px-2.5 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-500" />
                                            <select x-model="medDraft.status"
                                                class="bg-white text-slate-700 text-xs px-2 py-2 rounded-xl border border-slate-200 focus:outline-none">
                                                <option value="current" x-text="intakeLabel('intake_current')">Taking now</option>
                                                <option value="past" x-text="intakeLabel('intake_past')">Past / stopped</option>
                                                <option value="uncertain" x-text="intakeLabel('intake_unsure')">Not sure</option>
                                            </select>
                                            <button type="button" @click="addManualMed()"
                                                :disabled="!medDraft.name.trim()"
                                                class="px-3 py-2 rounded-xl text-xs font-bold bg-teal-700 text-white disabled:opacity-40">
                                                <span x-text="intakeLabel('intake_add')">+ Add</span>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Allergies --}}
                                    <div>
                                        <div class="flex items-center justify-between gap-2 mb-1">
                                            <label class="text-[10px] font-bold uppercase tracking-wider text-slate-500"
                                                data-i18n="intake_allergies_label">
                                                Known Allergies
                                            </label>
                                            <div class="flex items-center gap-1.5">
                                                <button type="button" @click="setAllergyStatus('none_known')"
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold border transition-colors"
                                                    :class="patientContext.allergies_status === 'none_known' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200'">
                                                    <span x-text="intakeLabel('intake_allergy_none')">No known allergies</span>
                                                </button>
                                                <button type="button" @click="setAllergyStatus('unknown')"
                                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold border transition-colors"
                                                    :class="patientContext.allergies_status === 'unknown' ? 'bg-slate-600 text-white border-slate-600' : 'bg-white text-slate-500 border-slate-200'">
                                                    <span x-text="intakeLabel('intake_unsure')">Not sure</span>
                                                </button>
                                            </div>
                                        </div>
                                        <div class="flex flex-wrap gap-1.5 mb-1.5"
                                            x-show="patientContext.allergies.length" x-cloak>
                                            <template x-for="(al, ai) in patientContext.allergies" :key="ai">
                                                <span
                                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-medium bg-red-50 border border-red-200 text-red-900">
                                                    <span
                                                        x-text="al.name + (al.reaction ? ' (' + al.reaction + ')' : '')"></span>
                                                    <button type="button" @click="removeAllergy(ai)"
                                                        class="ml-1 text-red-500 hover:text-red-700 font-bold"
                                                        aria-label="Remove allergy" :aria-label="intakeLabel('intake_remove_allergy')">×</button>
                                                </span>
                                            </template>
                                        </div>
                                        <div class="flex flex-wrap sm:flex-nowrap gap-1.5">
                                            <input type="text" x-model="allergyDraft.name"
                                                @keydown.enter.prevent="addAllergy()"
                                                data-i18n-placeholder="intake_allergy_placeholder" :placeholder="intakeLabel('intake_allergy_placeholder')" placeholder="Allergy (e.g. Penicillin, NSAIDs, Seafood)..."
                                                class="flex-1 min-w-[140px] bg-white text-slate-800 text-xs px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-500" />
                                            <input type="text" x-model="allergyDraft.reaction"
                                                @keydown.enter.prevent="addAllergy()" data-i18n-placeholder="intake_reaction_placeholder" :placeholder="intakeLabel('intake_reaction_placeholder')" placeholder="Reaction (e.g. rash)"
                                                class="w-32 bg-white text-slate-800 text-xs px-2.5 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-500" />
                                            <button type="button" @click="addAllergy()"
                                                :disabled="!allergyDraft.name.trim()"
                                                class="px-3 py-2 rounded-xl text-xs font-bold bg-teal-700 text-white disabled:opacity-40">
                                                <span x-text="intakeLabel('intake_add')">+ Add</span>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Relevant Health History --}}
                                    <div>
                                        <label
                                            class="block text-[10px] font-bold uppercase tracking-wider text-slate-500 mb-1"
                                            data-i18n="intake_history_label">
                                            Relevant Health History (optional)
                                        </label>
                                        <input type="text" x-model="patientContext.conditions" @input="persistDraft()"
                                            data-i18n-placeholder="intake_history_placeholder" :placeholder="intakeLabel('intake_history_placeholder')" placeholder="e.g. Diabetes, Hypertension, Asthma, Pregnancy..."
                                            class="w-full bg-white text-slate-800 text-xs px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-500" />
                                    </div>
                                </div>

                                <textarea x-ref="symptomTextarea" x-model="symptoms"
                                    :disabled="screening || transcribing || securityChecking" @keydown.enter="handleTextareaEnter($event)"
                                    @input="clearInputFeedback(); clearGenericFeedbackOnEdit(); autoResizeTextarea(); persistDraft()"
                                    data-i18n-placeholder="hero_placeholder"
                                    placeholder="Describe your symptoms in detail... Example: I've had a dry cough and a 38°C fever since two days ago, along with a headache and fatigue."
                                    class="flex-1 bg-transparent text-slate-900 placeholder-slate-400/80 font-medium text-base px-5 py-4 rounded-3xl focus:outline-none focus:ring-0 resize-none border-none min-h-[120px] max-h-[280px] disabled:opacity-60 [&::-webkit-scrollbar]:w-2 [&::-webkit-scrollbar-track]:bg-white/10 [&::-webkit-scrollbar-track]:rounded-full [&::-webkit-scrollbar-thumb]:bg-white/60 [&::-webkit-scrollbar-thumb]:border-2 [&::-webkit-scrollbar-thumb]:border-white/85 [&::-webkit-scrollbar-thumb]:rounded-full hover:[&::-webkit-scrollbar-thumb]:bg-white/90"
                                    rows="3"></textarea>
                                <div
                                    class="ph-intake-actions relative flex items-center justify-between gap-3 pt-3 px-3 border-t border-slate-200/50 mt-1 flex-wrap">
                                    <div class="ph-intake-credit flex items-center gap-2 flex-1 min-w-0 text-left">
                                        @include('partials.home-billing-status')
                                        <span class="text-xs text-slate-500" x-show="voiceReviewPending" x-cloak
                                            x-text="intakeLabel('voice_review_hint', 'Check the text above before continuing.')"></span>
                                    </div>
                                    <button x-show="questions.length > 0 && !voiceReviewPending" x-cloak type="button"
                                        @click="resumeQuestions()"
                                        class="px-3.5 py-2 rounded-full text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors"
                                        data-i18n="intake_resume_questions">
                                        Return to Questions
                                    </button>
                                    <style>
                                        .ph-intake-credit{min-width:min(140px,100%)}
                                        .ph-intake-actions [data-botguard-inline]{flex:none;width:min(300px,100%);max-width:100%;margin-inline-start:auto;display:flex;justify-content:flex-end;align-items:center}
                                        .ph-intake-actions [data-botguard-inline]:empty{display:none}
                                        @media(max-width:640px){.ph-intake-actions:has([data-botguard-inline]:not(:empty)){padding-inline:8px}.ph-intake-actions [data-botguard-inline]{order:10;flex:0 0 100%;width:100%}}
                                    </style>
                                    <div data-botguard-inline x-ref="botguardInline"></div>

                                    <button x-show="voiceReviewPending" x-cloak type="button" @click="confirmVoiceAndStart()"
                                        :disabled="screening || transcribing || securityChecking || securityCooldownSeconds > 0 || !symptoms.trim()"
                                        class="ml-auto px-5 py-2.5 rounded-full text-xs font-bold text-white transition-all disabled:opacity-40 disabled:cursor-not-allowed hover:scale-105 flex items-center gap-2"
                                        style="background: linear-gradient(135deg,#0d9488,#0f766e); box-shadow: 0 4px 16px rgba(13,148,136,0.35);">
                                        <span data-i18n="voice_confirm_start">Confirm and continue</span>
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                d="M5 12h14M12 5l7 7-7 7" />
                                        </svg>
                                    </button>
                                    <button x-show="!voiceReviewPending" @click="startScreening()"
                                        :disabled="screening || transcribing || securityChecking || securityCooldownSeconds > 0 || !symptoms.trim()"
                                        aria-label="Start screening" :aria-label="intakeLabel('intake_start')"
                                        class="flex-shrink-0 ml-auto text-white font-bold h-10 w-10 sm:h-11 sm:w-11 rounded-full flex items-center justify-center transition-all disabled:opacity-40 disabled:cursor-not-allowed hover:scale-105"
                                        style="background: linear-gradient(135deg,#0d9488,#0f766e); box-shadow: 0 4px 16px rgba(13,148,136,0.35);">
                                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor"
                                            viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                d="M5 12h14M12 5l7 7-7 7" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 3. Search --}}
                    <div x-show="activeTab === 'search'" x-cloak
                        class="mc-intake-tabpanel flex flex-col items-center"
                        x-data="heroSearchId()">
                        <div class="w-full rounded-full p-2 relative z-30 flex items-center gap-2"
                            style="background: rgba(255,255,255,0.82); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.9); box-shadow: 0 4px 24px rgba(62,174,177,0.12), 0 1px 0 rgba(255,255,255,0.9) inset;">
                            <div class="mc-intake-search-input min-w-0 flex-1 flex items-center px-4" @keydown.escape="open=false; results=[]"
                                @click.outside="open=false">
                                <svg class="w-5 h-5 text-slate-400 mr-2 flex-shrink-0" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                <input type="text" x-model="query" @input.debounce.300ms="fetch()"
                                    @focus="if(query.length>=2) open=true" @keydown.arrow-down.prevent="focusNext()"
                                    @keydown.arrow-up.prevent="focusPrev()" @keydown.enter.prevent="go()"
                                    placeholder="Search by medicine name..."
                                    data-i18n-placeholder="search_medicine_placeholder"
                                    class="w-full bg-transparent text-slate-900 placeholder-slate-400 text-sm font-medium focus:outline-none"
                                    autocomplete="off" />
                            </div>
                            <a :href="`/search?q=${encodeURIComponent(query)}`" data-i18n="search_button"
                                class="mc-intake-search-button flex-shrink-0 text-white font-bold text-sm px-6 py-3 rounded-full transition-all flex items-center justify-center"
                                style="background: linear-gradient(135deg,#3EAEB1,#2d8a8d); box-shadow: 0 4px 16px rgba(62,174,177,0.35);">Search</a>
                            <div x-show="open && results.length > 0" x-cloak
                                class="absolute left-0 right-0 top-[110%] bg-white rounded-2xl shadow-xl border border-slate-100 overflow-y-auto max-h-72 z-50 [&::-webkit-scrollbar]:hidden [-ms-overflow-style:none] [scrollbar-width:none]">
                                <template x-for="(drug, idx) in results" :key="drug.id">
                                    <a :href="drug.is_fda ? `/drugs/fda/${drug.slug}` : `/drugs/${drug.id}`"
                                        :class="focusedIdx===idx ? 'bg-primary/10' : 'hover:bg-slate-50'"
                                        class="flex items-center gap-3 px-4 py-3 transition-colors text-left border-b border-slate-50 last:border-0">
                                        <div
                                            class="w-8 h-8 rounded-lg bg-teal-500/10 flex items-center justify-center flex-shrink-0">
                                            <span class="text-sm font-bold text-teal-600"
                                                x-text="drug.name?.charAt(0)||'?'"></span>
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-sm font-semibold text-slate-900 truncate" x-text="drug.name">
                                            </p>
                                            <p class="text-[10px] text-slate-500 truncate"
                                                x-text="[drug.generic_name,drug.drug_class].filter(Boolean).join(' · ')">
                                            </p>
                                        </div>
                                    </a>
                                </template>
                            </div>
                        </div>
                    </div>

                </div>
            </div>{{-- /intake --}}

            {{-- Stable explanation slot outside the form and before the partner marquee.
                 The content appears only after the security toast has fully dismissed. --}}
            <div class="mc-security-slot"
                x-show="(phase === 'intake' && !screening) || (securityContextVisible && phase !== 'emergency' && phase !== 'result')"
                :class="phase === 'intake' && !screening ? 'mc-security-slot--intake' : ''">
                <div x-show="securityContextVisible && phase !== 'emergency' && phase !== 'result'"
                    x-transition:enter="mc-security-context-enter"
                    x-transition:enter-start="mc-security-context-hidden" x-transition:enter-end="mc-security-context-shown"
                    x-transition:leave="mc-security-context-leave"
                    x-transition:leave-start="mc-security-context-shown" x-transition:leave-end="mc-security-context-hidden"
                    x-cloak role="note" class="mc-security-context">
                    <p x-text="securityContextText()"></p>
                </div>
            </div>

            @include('partials.healthcare-partnerships')

            {{-- ══════════════ INITIAL AI PROGRESS MENU (replaces intake cleanly in place) ══════════════ --}}
            <div id="mc-intake-loading" x-show="screening && phase === 'intake'" x-cloak
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-3 scale-[0.99]"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100" aria-live="polite"
                class="w-full max-w-xl mx-auto mt-4 mb-8 rounded-3xl overflow-hidden text-left relative z-20"
                style="background: rgba(255,255,255,0.94); backdrop-filter: blur(24px); border: 1px solid rgba(62,174,177,0.25); box-shadow: 0 10px 36px rgba(62,174,177,0.16), 0 1px 0 rgba(255,255,255,0.9) inset;">
                {{-- Top Animated Progress Track --}}
                <div class="relative h-1.5 w-full bg-teal-100/70 overflow-hidden">
                    <div class="h-full bg-gradient-to-r from-teal-500 to-emerald-500 transition-all duration-500"
                        :style="`width: ${intakeProgressPct}%`"></div>
                    <div
                        class="absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/70 to-transparent mc-progress-indeterminate">
                    </div>
                </div>
                {{-- Header --}}
                <div class="px-5 py-3.5 flex items-center justify-between gap-2"
                    style="border-bottom: 1px solid rgba(62,174,177,0.12); background: linear-gradient(90deg, rgba(62,174,177,0.08), transparent);">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4 h-4 text-primary animate-spin flex-shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
                            <path class="opacity-85" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                        </svg>
                        <span class="text-xs font-bold text-slate-800 uppercase tracking-wider truncate"
                            x-text="screeningStageText || ((window.PharmasisI18n && window.PharmasisI18n.getLanguage() === 'id') ? 'Memproses evaluasi klinis...' : 'Processing clinical evaluation...')"></span>
                    </div>
                    <div class="flex items-center gap-2 flex-shrink-0">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                            :class="perspective === 'doctor' ? 'bg-slate-800 text-white' : 'bg-emerald-100 text-emerald-800'"
                            x-text="perspective === 'doctor' ? (window.PharmasisI18n ? window.PharmasisI18n.t('perspective_clinician', 'Clinician') : 'Clinician') : (window.PharmasisI18n ? window.PharmasisI18n.t('perspective_patient', 'Patient') : 'Patient')"></span>
                        <span x-show="processingElapsed > 0"
                            class="text-[11px] font-mono font-semibold text-teal-700 bg-teal-50 px-2 py-0.5 rounded-full border border-teal-200/70"
                            x-text="processingElapsed + 's'"></span>
                    </div>
                </div>
                {{-- Prompt Recap Chip --}}
                <div class="px-5 pt-3.5" x-show="firstPrompt">
                    <div
                        class="rounded-2xl px-3.5 py-2.5 bg-slate-50/90 border border-slate-200/70 flex items-start gap-2">
                        <span class="text-[10px] font-bold uppercase tracking-wider text-teal-700 mt-0.5 flex-shrink-0"
                            x-text="(window.PharmasisI18n?.getLanguage() === 'id') ? 'Keluhan:' : 'Input:'"></span>
                        <p class="text-xs text-slate-700 italic line-clamp-2 leading-relaxed" x-text="firstPrompt"></p>
                    </div>
                </div>
                {{-- Step Checklist --}}
                <div class="px-5 py-3.5 space-y-3">
                    <template x-for="(step, idx) in intakeLoadingSteps" :key="step.id">
                        <div class="flex items-start gap-3 transition-all duration-300"
                            :class="screeningStep > idx ? 'opacity-100' : (screeningStep === idx ? 'opacity-100' : 'opacity-40')">
                            <div class="w-6 h-6 rounded-lg flex items-center justify-center flex-shrink-0 text-[11px] font-bold mt-0.5"
                                :class="screeningStep > idx ? 'bg-emerald-100 text-emerald-700' : (screeningStep === idx ? 'bg-primary/15 text-primary' : 'bg-slate-100 text-slate-400')">
                                <svg x-show="screeningStep > idx" class="w-3.5 h-3.5 text-emerald-600" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                        d="M5 13l4 4L19 7" />
                                </svg>
                                <svg x-show="screeningStep === idx" class="w-3.5 h-3.5 text-primary animate-spin"
                                    fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="3" />
                                    <path class="opacity-85" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                </svg>
                                <span x-show="screeningStep < idx" x-text="idx + 1"></span>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold leading-snug"
                                    :class="screeningStep > idx ? 'text-emerald-700' : (screeningStep === idx ? 'text-slate-800' : 'text-slate-400')"
                                    x-text="step.label"></p>
                                <p x-show="screeningStep === idx" class="text-[11px] text-primary mt-0.5 leading-snug"
                                    x-text="step.detail"></p>
                            </div>
                        </div>
                    </template>

                    {{-- Parallel Background Facility Prefetch Status --}}
                    <div x-show="facilityPrefetchStatus.state !== 'idle'" x-cloak
                        class="pt-2 mt-1 border-t border-slate-100 flex items-center gap-2 text-[11px]">
                        <span x-show="facilityPrefetchStatus.state === 'loading'"
                            class="w-2 h-2 rounded-full bg-teal-500 animate-pulse flex-shrink-0"></span>
                        <span x-show="facilityPrefetchStatus.state === 'ready'"
                            class="text-emerald-600 font-bold flex-shrink-0">✓</span>
                        <span
                            :class="facilityPrefetchStatus.state === 'ready' ? 'text-emerald-700 font-medium' : 'text-slate-500'"
                            x-text="facilityPrefetchStatus.label"></span>
                    </div>
                </div>
                <div class="px-5 py-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-teal-100/60"
                    style="background:rgba(248,254,254,0.6);">
                    <span class="text-[10px] text-slate-400" data-i18n="concluding_wait">Processing clinical
                        evaluation...</span>
                    <button type="button" @click="cancelAndReset()" data-cancel-assessment
                            class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 transition-colors hover:bg-red-100 hover:border-red-400 focus-visible:outline focus-visible:outline-2 focus-visible:outline-red-700">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18"/></svg>
                            <span data-i18n="assessment_cancel_session">Cancel session</span>
                        </button>
                </div>
            </div>

            {{-- ══════════════ MEDICORE AI LIVE COMBO PANEL (phase: medicore, while screening prepares) ══════════════
            --}}
            <div id="mc-medicore-panel" x-show="phase === 'medicore'" x-cloak
                class="w-full max-w-2xl mx-auto mt-8 space-y-4 text-left relative z-20"
                x-transition:enter="transition ease-out duration-500" x-transition:enter-start="opacity-0 translate-y-6"
                x-transition:enter-end="opacity-100 translate-y-0">

                {{-- Classification Badge + Title + Cancel/Reset --}}
                <div class="flex flex-wrap items-center gap-3">
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider text-white"
                        :style="mcData?.classification === 'medi_facts' ? 'background:linear-gradient(135deg,#0d9488,#0f766e)' : 'background:linear-gradient(135deg,#7c3aed,#6d28d9)'">
                        <template x-if="mcData?.classification === 'medi_facts'"><span data-i18n="mc_facts_badge">Medical Facts</span></template>
                        <template x-if="mcData?.classification !== 'medi_facts'"><span data-i18n="mc_combo_badge">Facts + Screening</span></template>
                    </span>
                    <p class="text-sm font-semibold text-slate-700 flex-1 leading-tight" x-text="mcData?.summary_title">
                    </p>
                    <button type="button" @click="cancelAndReset()" data-cancel-assessment
                            class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 transition-colors hover:bg-red-100 hover:border-red-400 focus-visible:outline focus-visible:outline-2 focus-visible:outline-red-700">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18"/></svg>
                            <span data-i18n="assessment_cancel_session">Cancel session</span>
                        </button>
                </div>

                <template x-if="mcData?.medical_facts_payload">
                    <div class="rounded-3xl overflow-hidden"
                        style="background:rgba(255,255,255,0.93); backdrop-filter:blur(24px); border:1px solid rgba(255,255,255,0.95); box-shadow:0 8px 32px rgba(62,174,177,0.12);">
                        <div class="px-6 py-4"
                            style="background:linear-gradient(135deg,rgba(62,174,177,0.08),rgba(97,186,202,0.06)); border-bottom:1px solid rgba(62,174,177,0.1);">
                            <p class="mt-1 text-sm font-medium text-slate-800 leading-relaxed"
                                x-text="mcData.medical_facts_payload.core_explanation"></p>
                        </div>
                    </div>
                </template>

                <template x-if="mcData?.classification === 'medi_combo' && phase === 'medicore' && screening">
                    <div class="rounded-2xl overflow-hidden border border-teal-200/80"
                        style="background:rgba(255,255,255,0.94); box-shadow: 0 6px 24px rgba(62,174,177,0.12);">
                        <div class="relative h-1 w-full bg-teal-100 overflow-hidden">
                            <div class="h-full w-2/3 bg-gradient-to-r from-violet-500 to-teal-500"></div>
                            <div
                                class="absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/75 to-transparent mc-progress-indeterminate">
                            </div>
                        </div>
                        <div class="px-5 py-3 flex items-center justify-between gap-3 flex-wrap text-xs">
                            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                <svg class="w-4 h-4 text-primary flex-shrink-0 animate-spin" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4" />
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                </svg>
                                <div class="min-w-0">
                                    <p class="font-semibold text-slate-800"
                                        x-text="(window.PharmasisI18n?.getLanguage() === 'id') ? 'Menyiapkan pertanyaan skrining klinis terfokus...' : 'Preparing targeted clinical screening questions...'">
                                    </p>
                                    <p x-show="facilityPrefetchStatus.state !== 'idle'"
                                        class="text-[10px] text-slate-500 mt-0.5" x-text="facilityPrefetchStatus.label">
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span x-show="processingElapsed > 0"
                                    class="font-mono text-[11px] font-semibold text-teal-700"
                                    x-text="processingElapsed + 's'"></span>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            {{-- ══════════════ EMERGENCY PANEL (phase: emergency) ══════════════ --}}
            <div id="mc-triage-panel" x-show="phase === 'emergency' && mcData?.triage" x-cloak tabindex="-1"
                class="w-full max-w-3xl mx-auto space-y-5 text-left relative z-20 focus:outline-none"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
                @include('partials.triage-card', ['expr' => 'mcData?.triage'])
                <template x-if="phase === 'emergency' && mcData?.triage">
                    <div>
                        @include('partials.facility-finder', ['mode' => 'medicore', 'category' => 'emergency', 'numberExpr' => 'reportEmergencyContact()?.number || null', 'contextReasonExpr' => 'recommendedFacilityReason', 'prefetchExpr' => 'prefetchedFacilities', 'prefetchPromiseExpr' => '_facilityPrefetchPromise'])
                    </div>
                </template>
                <div class="pt-1 flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="returnFromEmergency()"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-white/90 border border-slate-200/90 hover:border-primary/40 hover:bg-white text-ink-800 text-xs sm:text-sm font-semibold rounded-full shadow-sm transition-all">
                            <svg class="w-4 h-4 text-ink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span data-i18n="mc_return_assessment">Return to Assessment &amp; Edit</span>
                        </button>
                        <button type="button" @click="copyResult()"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-white/90 border border-slate-200/90 hover:border-primary/40 hover:bg-white text-ink-700 text-xs sm:text-sm font-semibold rounded-full shadow-sm transition-all">
                            <svg class="w-4 h-4 text-ink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            <span x-text="copyFeedback || emergencyCopyLabel"></span>
                        </button>
                    </div>
                    <button type="button" @click="startFreshAssessment()"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-white/75 border border-slate-200/80 hover:bg-white hover:border-slate-300 text-ink-700 text-xs sm:text-sm font-semibold rounded-full transition-all">
                        <svg class="w-4 h-4 text-ink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span data-i18n="result_btn_start_over">Start Over</span>
                    </button>
                </div>
            </div>

            <div id="mc-emergency-panel" x-show="phase === 'emergency' && !mcData?.triage" x-cloak tabindex="-1"
                class="w-full max-w-3xl mx-auto space-y-5 text-left relative z-20 focus:outline-none"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0">
                <article class="mc-emergency-sheet" :dir="reportLocale() === 'ar' ? 'rtl' : 'ltr'" role="alert">
                    <header class="mc-emergency-heading">
                        <div class="min-w-0 flex-1">
                            <span class="mc-urgency-badge" data-level="emergency"><span class="mc-urgency-dot" data-level="emergency" aria-hidden="true"></span><span x-text="reportUrgency().label"></span></span>
                            <h3 x-text="cleanEmergencyTitle"></h3>
                            <p class="font-semibold" x-text="reportLabel('report_emergency_local_action','Contact local emergency services now. Do not wait for this app.')"></p>
                        </div>
                        <a x-show="reportEmergencyContact()" :href="reportEmergencyContact() ? 'tel:' + reportEmergencyContact().number : null" class="mc-emergency-action">
                            <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 5a2 2 0 012-2h3l2 5-2 2a14 14 0 006 6l2-2 5 2v3a2 2 0 01-2 2A16 16 0 013 5Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            <span x-text="reportLabel('report_emergency_call_action','Call emergency services') + ' · ' + (reportEmergencyContact()?.number || '') + ' (' + (reportEmergencyContact()?.country || '') + ')'"></span>
                        </a>
                    </header>
                    <div class="mc-emergency-body">
                        <p x-text="cleanEmergencyMessage"></p>
                        <div x-show="(mcData?.emergency_alert?.actions || []).length">
                            <h4 x-text="reportLabel('report_urgency','Urgency and next steps')"></h4>
                            <ol><template x-for="(action,idx) in (mcData?.emergency_alert?.actions || [])" :key="idx"><li x-text="stripEmojis(action)"></li></template></ol>
                        </div>
                        <p x-show="firstPrompt || symptoms" class="text-sm"><strong x-text="reportLabel('result_symptoms_described','Symptoms described') + ': '"></strong><span x-text="firstPrompt || symptoms"></span></p>
                    </div>
                    <footer class="mc-emergency-foot" x-text="reportLabel('report_document_notice','AI-assisted educational screening, not a diagnosis.')"></footer>
                </article>
                <template x-if="phase === 'emergency' && mcData && !mcData.triage">
                    <div>
                        @include('partials.facility-finder', ['mode' => 'medicore', 'category' => 'emergency', 'numberExpr' => 'reportEmergencyContact()?.number || null', 'contextReasonExpr' => 'recommendedFacilityReason', 'prefetchExpr' => 'prefetchedFacilities', 'prefetchPromiseExpr' => '_facilityPrefetchPromise'])
                    </div>
                </template>
                <div class="pt-1 flex flex-wrap items-center justify-between gap-2.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="returnFromEmergency()"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-white/90 border border-slate-200/90 hover:border-primary/40 hover:bg-white text-ink-800 text-xs sm:text-sm font-semibold rounded-full shadow-sm transition-all">
                            <svg class="w-4 h-4 text-ink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                            <span data-i18n="mc_return_assessment">Return to Assessment &amp; Edit</span>
                        </button>
                        <button type="button" @click="copyResult()"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-white/90 border border-slate-200/90 hover:border-primary/40 hover:bg-white text-ink-700 text-xs sm:text-sm font-semibold rounded-full shadow-sm transition-all">
                            <svg class="w-4 h-4 text-ink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                            </svg>
                            <span x-text="copyFeedback || emergencyCopyLabel"></span>
                        </button>
                    </div>
                    <button type="button" @click="startFreshAssessment()"
                        class="inline-flex items-center gap-1.5 px-4 py-2.5 bg-white/75 border border-slate-200/80 hover:bg-white hover:border-slate-300 text-ink-700 text-xs sm:text-sm font-semibold rounded-full transition-all">
                        <svg class="w-4 h-4 text-ink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span data-i18n="result_btn_start_over">Start Over</span>
                    </button>
                </div>
            </div>



            {{-- Explicit AI usage outcome, separate from clinical validation and network errors. --}}
            @include('partials.ai-quota-notice', ['quotaPlacement' => 'intake'])

            @include('partials.generic-feedback-notice')

            {{-- ══════════════ SCREENING PANEL: questions + concluding ══════════════ --}}
            <div id="screening-panel" x-show="phase === 'questions' || phase === 'concluding'" x-cloak
                class="mt-8 max-w-xl mx-auto text-left" x-transition:enter="transition ease-out duration-500"
                x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0">

                <div class="mb-3 flex justify-start">
                    <button type="button" @click="cancelAndReset()" data-cancel-assessment
                            class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs font-semibold text-red-700 transition-colors hover:bg-red-100 hover:border-red-400 focus-visible:outline focus-visible:outline-2 focus-visible:outline-red-700">
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6 6 18"/></svg>
                            <span data-i18n="assessment_cancel_session">Cancel session</span>
                        </button>
                </div>

                {{-- ── Preserved Medical Facts Brief for medi_combo during screening ── --}}
                <template x-if="factsData?.medical_facts_payload">
                    <div class="mb-4 rounded-2xl overflow-hidden"
                        style="background:rgba(255,255,255,0.92); backdrop-filter:blur(20px); border:1px solid rgba(124,58,237,0.18); box-shadow:0 4px 20px rgba(124,58,237,0.08);">
                        <button type="button" @click="factsBriefOpen = !factsBriefOpen"
                            class="w-full px-5 py-3 flex items-center justify-between text-left hover:bg-violet-50/40 transition-colors">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span
                                    class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider text-white flex-shrink-0"
                                    style="background:linear-gradient(135deg,#7c3aed,#6d28d9);"
                                    data-i18n="mc_facts_brief">Medical Facts Brief</span>
                                <span class="text-xs font-semibold text-slate-700 truncate"
                                    x-text="factsData.summary_title || factsData.medical_facts_payload.core_explanation"></span>
                            </div>
                            <svg class="w-4 h-4 text-violet-600 flex-shrink-0 transition-transform duration-200"
                                :class="factsBriefOpen ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>
                        <div x-show="factsBriefOpen" x-collapse x-cloak
                            class="px-5 pb-4 pt-1 border-t border-violet-100/70 space-y-2.5">
                            <p class="text-xs text-slate-700 leading-relaxed"
                                x-text="factsData.medical_facts_payload.core_explanation"></p>
                            <template x-if="factsData.medical_facts_payload.key_points?.length">
                                <div class="space-y-1.5 pt-1">
                                    <template x-for="(kp, idx) in factsData.medical_facts_payload.key_points"
                                        :key="idx">
                                        <div class="bg-violet-50/50 rounded-xl px-3.5 py-2">
                                            <p class="text-[10px] font-bold text-violet-700 uppercase tracking-wider"
                                                x-text="kp.heading"></p>
                                            <p class="text-xs text-slate-600 leading-relaxed mt-0.5"
                                                x-text="kp.content"></p>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- ── QUESTIONS ── --}}
                <div x-show="phase === 'questions'" class="rounded-3xl overflow-hidden"
                    style="background: rgba(255,255,255,0.9); backdrop-filter: blur(24px); border: 1px solid rgba(255,255,255,0.95); box-shadow: 0 8px 40px rgba(62,174,177,0.16), 0 1px 0 rgba(255,255,255,0.9) inset;">

                    {{-- Replanning Top Indeterminate Progress Strip --}}
                    <div x-show="replanning" x-cloak class="relative h-1 w-full bg-teal-100/80 overflow-hidden">
                        <div
                            class="absolute inset-y-0 w-1/2 bg-gradient-to-r from-teal-500 via-emerald-400 to-teal-500 mc-progress-indeterminate">
                        </div>
                    </div>

                    {{-- Three-Stage Coherent Progress Header --}}
                    <div class="px-6 pt-5 pb-4" style="border-bottom: 1px solid rgba(62,174,177,0.1);">
                        <div class="flex items-center justify-between gap-2 mb-3 flex-wrap">
                            <div class="flex items-center gap-2">
                                <span class="text-[11px] font-bold text-primary uppercase tracking-widest"
                                    data-i18n="screening_header_title">Symptom Screening</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="isDoctor ? 'bg-slate-800 text-white' : 'bg-emerald-100 text-emerald-800'"
                                    x-text="isDoctor ? (window.PharmasisI18n ? window.PharmasisI18n.t('perspective_clinician_badge', 'Clinician Fast-Track') : 'Clinician Fast-Track') : (window.PharmasisI18n ? window.PharmasisI18n.t('perspective_patient_badge', 'Patient Mode') : 'Patient Mode')"></span>
                            </div>
                            <span class="text-[11px] font-semibold text-slate-500"
                                x-text="`${currentStageLabel} · ${(window.PharmasisI18n ? window.PharmasisI18n.t('step_label', 'Step') : 'Step')} ${currentStepIndex + 1} / ${questionSteps.length}`"></span>
                        </div>

                        {{-- Interactive 3-Stage Stepper Pills (allows direct jump back to earlier stage) --}}
                        <nav aria-label="Assessment Stages" class="grid grid-cols-3 gap-1.5 mb-2.5">
                            <template x-for="st in stageMeta" :key="st.num">
                                <button type="button" @click="jumpToStage(st.num)"
                                    :disabled="!st.reachable || replanning || analyzing"
                                    :aria-current="st.active ? 'step' : 'false'"
                                    class="px-2.5 py-1.5 rounded-xl text-[11px] font-semibold border text-left transition-all flex items-center gap-1.5 disabled:cursor-default focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"
                                    :class="st.active
                                        ? 'bg-teal-700 text-white border-teal-700 shadow-sm'
                                        : (st.completed
                                            ? 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100'
                                            : 'bg-slate-50 text-slate-400 border-slate-200')">
                                    <span
                                        class="w-4 h-4 rounded-full text-[9px] font-bold flex items-center justify-center flex-shrink-0"
                                        :class="st.active ? 'bg-white/20 text-white' : (st.completed ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-500')"
                                        x-text="st.completed ? '✓' : st.num"></span>
                                    <span class="truncate" x-text="st.label"></span>
                                </button>
                            </template>
                        </nav>

                        {{-- Accessible Compact Step Progressbar --}}
                        <div role="progressbar" :aria-valuenow="progressPct" aria-valuemin="0" aria-valuemax="100"
                            aria-label="Screening progress" class="flex items-center gap-1.5">
                            <template x-for="(step, si) in questionSteps" :key="si + '_' + step.startIdx">
                                <div class="h-1.5 flex-1 rounded-full transition-all duration-300"
                                    :class="si < currentStepIndex ? 'bg-emerald-400' : (si === currentStepIndex ? 'bg-primary' : 'bg-slate-200')">
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Recap + Editable Clinical Context Summary --}}
                    <div class="px-6 pt-4 space-y-2.5">
                        <div class="bg-primary/5 rounded-2xl px-4 py-3 flex items-start justify-between gap-3">
                            <div class="min-w-0 flex-1">
                                <p class="text-[10px] font-bold text-primary uppercase tracking-widest mb-1"
                                    data-i18n="screening_your_symptoms">Your symptoms</p>
                                <p class="text-sm text-slate-700 italic leading-snug line-clamp-3" x-text="firstPrompt">
                                </p>
                                <p x-show="patientContext.patient_relation && patientContext.patient_relation !== 'self'"
                                    class="text-[11px] font-semibold text-teal-800 mt-1"
                                    x-text="'Patient: ' + patientRelationLabel(patientContext.patient_relation)"></p>
                            </div>
                            <div class="flex flex-col sm:flex-row items-end sm:items-center gap-1.5 flex-shrink-0">
                                <button type="button" @click="showContextEditor = !showContextEditor"
                                    class="text-[11px] font-semibold text-slate-600 hover:text-slate-900 bg-white border border-slate-200 px-3 py-1 rounded-full transition-colors">
                                    <span x-text="showContextEditor ? 'Hide Context' : 'Context'"></span>
                                </button>
                                <button type="button" @click="editIntakePreservingAnswers()"
                                    class="text-[11px] font-semibold text-teal-700 hover:text-teal-900 bg-white border border-teal-200 px-3 py-1 rounded-full transition-colors">
                                    Edit
                                </button>
                            </div>
                        </div>

                        {{-- Editable Epistemic Context Strip (Confirmed vs Inferred vs Uncertain) --}}
                        <div x-show="showContextEditor || Object.keys(knownFacts || {}).length > 0 || (inputAnalysis?.uncertainties?.length || 0) > 0 || (inputAnalysis?.contradictions?.length || 0) > 0"
                            x-cloak
                            class="rounded-2xl border border-slate-200/80 bg-slate-50/80 px-3.5 py-2.5 text-left space-y-1.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 mr-1"
                                    data-i18n="ctx_summary_label">Clinical Context:</span>
                                {{-- Confirmed patient identity --}}
                                <span
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 border border-emerald-200 text-emerald-800">
                                    <span>✓</span>
                                    <span x-text="patientRelationLabel(patientContext.patient_relation)"></span>
                                </span>
                                {{-- Detected / Inferred known facts with direct correction --}}
                                <template x-for="(val, key) in (knownFacts || {})" :key="key">
                                    <span
                                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-teal-50 border border-teal-200 text-teal-800">
                                        <span
                                            x-text="`${key}: ${String(val).replace(/_/g, ' ')} (auto-detected)`"></span>
                                        <button type="button" @click="correctInferredFact(key)" :disabled="replanning"
                                            title="Clear auto-detected value and ask me instead"
                                            class="ml-0.5 text-teal-600 hover:text-red-600 font-bold focus-visible:outline-none">×</button>
                                    </span>
                                </template>
                                {{-- Confirmed Meds / Allergies count --}}
                                <span x-show="(patientContext.medications?.length || 0) > 0"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 border border-emerald-200 text-emerald-800"
                                    x-text="`✓ ${patientContext.medications.length} med(s)`"></span>
                                <span x-show="patientContext.allergies_status === 'none_known'"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 border border-emerald-200 text-emerald-800">
                                    ✓ No known allergies
                                </span>
                                <span
                                    x-show="patientContext.allergies_status === 'unknown' && !(patientContext.allergies?.length)"
                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium border border-dashed border-slate-300 text-slate-500">
                                    Allergies: not yet specified
                                </span>
                            </div>
                            {{-- Uncertainties / Contradictions alert --}}
                            <div x-show="(inputAnalysis?.uncertainties?.length || 0) > 0 || (inputAnalysis?.contradictions?.length || 0) > 0"
                                class="flex flex-wrap items-center gap-1.5 text-[10px] text-amber-800">
                                <span x-show="(inputAnalysis?.uncertainties?.length || 0) > 0"
                                    class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 font-medium">
                                    ? Uncertainty noted & preserved
                                </span>
                                <span x-show="(inputAnalysis?.contradictions?.length || 0) > 0"
                                    class="px-2 py-0.5 rounded-full bg-amber-100 border border-amber-300 font-semibold">
                                    ! Mixed details flagged for clarification
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Inline Adaptive Replanning Banner --}}
                    <div x-show="replanning" x-cloak aria-live="polite"
                        class="mx-6 mt-4 rounded-xl bg-teal-50/90 border border-teal-200 px-3.5 py-2 flex items-center gap-2 text-xs font-medium text-teal-800">
                        <svg class="w-3.5 h-3.5 text-teal-700 animate-spin flex-shrink-0" fill="none"
                            viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                        </svg>
                        <span
                            x-text="(window.PharmasisI18n?.getLanguage() === 'id') ? 'Menyesuaikan pertanyaan berikutnya berdasarkan jawaban Anda...' : 'Tailoring follow-up questions to your answers...'"></span>
                    </div>

                    {{-- The current step: 1-3 contextually grouped questions --}}
                    <div class="px-6 py-5" x-show="currentStepQuestions.length">

                        {{-- Loop over questions in this compact step group --}}
                        <template x-for="(q, qi) in currentStepQuestions" :key="q.id">
                            <div :class="qi > 0 ? 'mt-5 pt-5 border-t border-slate-100' : ''">

                                {{-- Standard (non-role) question --}}
                                <template x-if="!q.is_role">
                                    <div>
                                        <h3 class="text-base font-bold text-slate-800 leading-snug mb-1"
                                            :class="qi === 0 ? 'text-lg' : 'text-base'" x-text="q.question"></h3>
                                        <p x-show="q.hint" class="text-xs text-slate-400 mb-3" x-text="q.hint"></p>

                                        {{-- Non-destructive inline Emergency Confirmation Banner (when red-flag chip
                                        tapped) --}}
                                        <div x-show="q.triage_key === 'red_flags' && selectedRedFlags().length > 0"
                                            x-cloak
                                            class="mb-4 rounded-2xl border border-rose-300 bg-rose-50/75 p-4 space-y-3 shadow-sm">
                                            <div class="flex items-start gap-3">
                                                <div class="w-8 h-8 rounded-xl bg-rose-100 border border-rose-200 text-rose-700 flex items-center justify-center flex-shrink-0 mt-0.5">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                            d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
                                                    </svg>
                                                </div>
                                                <div class="min-w-0 flex-1">
                                                    <p class="text-[11px] font-bold uppercase tracking-wider text-rose-800"
                                                        data-i18n="redflag_confirm_title">
                                                        Potential Emergency Sign Selected
                                                    </p>
                                                    <p class="text-sm font-semibold text-slate-900 mt-0.5"
                                                        x-text="selectedRedFlags().join(', ')"></p>
                                                    <p class="text-xs text-slate-700 mt-1 leading-relaxed"
                                                        x-text="q.escalation?.meaning || 'If this is happening right now, seek emergency care immediately.'">
                                                    </p>
                                                </div>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <a :href="'tel:' + (q.escalation?.number || '119')"
                                                    class="inline-flex items-center gap-1.5 rounded-xl bg-rose-700 hover:bg-rose-800 px-4 py-2 text-xs font-bold text-white transition-colors">
                                                    <span
                                                        x-text="(q.escalation?.labels?.call_button || 'Call') + ' ' + (q.escalation?.number || '119')"></span>
                                                </a>
                                                <button type="button" @click="confirmRedFlagEmergency()"
                                                    class="rounded-xl bg-slate-800 hover:bg-slate-900 px-4 py-2 text-xs font-bold text-white transition-colors"
                                                    data-i18n="redflag_confirm_btn">
                                                    Confirm Emergency &amp; View Guidance
                                                </button>
                                                <button type="button" @click="clearSelectedRedFlags()"
                                                    class="rounded-xl bg-white border border-rose-200 hover:bg-rose-50 px-4 py-2 text-xs font-semibold text-rose-800 transition-colors"
                                                    data-i18n="redflag_undo_btn">
                                                    Selected by mistake? Deselect
                                                </button>
                                            </div>
                                        </div>

                                        {{-- Structured Medications & Allergies Recognition Widget (on intake_meds) --}}
                                        <div x-show="q.structured_meds_allergies" x-cloak
                                            class="mb-4 rounded-2xl border border-slate-200 bg-slate-50/80 p-4 space-y-3">
                                            {{-- Current & Past Medications --}}
                                            <div>
                                                <p class="text-[11px] font-bold uppercase tracking-wider text-slate-600 mb-1.5"
                                                    data-i18n="intake_meds_label">
                                                    Medications (Current or Past)
                                                </p>
                                                <div class="flex flex-wrap gap-1.5 mb-2"
                                                    x-show="patientContext.medications.length">
                                                    <template x-for="(med, mi) in patientContext.medications" :key="mi">
                                                        <span
                                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium border"
                                                            :class="med.verification === 'catalog_matched' ? 'bg-emerald-50 border-emerald-300 text-emerald-900' : 'bg-amber-50 border-amber-300 text-amber-900'">
                                                            <span
                                                                x-text="med.name + (med.dose ? ' ' + med.dose : '') + (med.status === 'past' ? ' (' + intakeLabel('intake_past') + ')' : '')"></span>
                                                            <span class="text-[9px] uppercase font-bold opacity-75"
                                                                x-text="'· ' + intakeLabel(med.verification === 'catalog_matched' ? 'intake_catalog' : 'intake_manual')"></span>
                                                            <button type="button"
                                                                @click="removeMed(mi); syncStructuredMedsToAnswer()"
                                                                class="ml-1 text-slate-500 hover:text-red-600 font-bold">×</button>
                                                        </span>
                                                    </template>
                                                </div>
                                                <div class="flex flex-wrap sm:flex-nowrap gap-1.5">
                                                    <div class="relative flex-1 min-w-[140px]">
                                                        <input type="text" x-model="medDraft.name"
                                                            @input.debounce.250ms="searchMedSuggestions()"
                                                            @keydown.enter.prevent="addManualMed(); syncStructuredMedsToAnswer()"
                                                            data-i18n-placeholder="intake_med_placeholder" :placeholder="intakeLabel('intake_med_placeholder')" placeholder="Search or type medicine name..."
                                                            class="w-full bg-white text-slate-800 text-xs px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-500" />
                                                        <div x-show="medSuggestions.length > 0" x-cloak
                                                            @click.outside="medSuggestions = []"
                                                            class="absolute left-0 right-0 top-full mt-1 bg-white rounded-xl shadow-lg border border-slate-200 max-h-40 overflow-y-auto z-40">
                                                            <template x-for="sug in medSuggestions"
                                                                :key="sug.id || sug.name">
                                                                <button type="button"
                                                                    @click="selectCatalogMed(sug); syncStructuredMedsToAnswer()"
                                                                    class="w-full text-left px-3 py-2 text-xs hover:bg-teal-50 border-b border-slate-100 last:border-0 flex items-center justify-between gap-2">
                                                                    <span class="font-semibold text-slate-800 truncate"
                                                                        x-text="sug.name"></span>
                                                                    <span
                                                                        class="text-[10px] text-teal-700 flex-shrink-0"
                                                                        x-text="sug.generic_name || sug.drug_class || intakeLabel('intake_catalog')"></span>
                                                                </button>
                                                            </template>
                                                        </div>
                                                    </div>
                                                    <input type="text" x-model="medDraft.dose"
                                                        @keydown.enter.prevent="addManualMed(); syncStructuredMedsToAnswer()"
                                                        data-i18n-placeholder="intake_dose_placeholder" :placeholder="intakeLabel('intake_dose_placeholder')" placeholder="Dose (e.g. 500mg)"
                                                        class="w-28 bg-white text-slate-800 text-xs px-2.5 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-500" />
                                                    <select x-model="medDraft.status"
                                                        class="bg-white text-slate-700 text-xs px-2 py-2 rounded-xl border border-slate-200">
                                                        <option value="current" x-text="intakeLabel('intake_current')">Taking now</option>
                                                        <option value="past" x-text="intakeLabel('intake_past')">Past / stopped</option>
                                                        <option value="uncertain" x-text="intakeLabel('intake_unsure')">Not sure</option>
                                                    </select>
                                                    <button type="button"
                                                        @click="addManualMed(); syncStructuredMedsToAnswer()"
                                                        :disabled="!medDraft.name.trim()"
                                                        class="px-3 py-2 rounded-xl text-xs font-bold bg-teal-700 text-white disabled:opacity-40">
                                                        <span x-text="intakeLabel('intake_add')">+ Add</span>
                                                    </button>
                                                </div>
                                            </div>

                                            {{-- Allergies --}}
                                            <div class="pt-2 border-t border-slate-200/70">
                                                <div class="flex items-center justify-between gap-2 mb-1.5 flex-wrap">
                                                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-600"
                                                        data-i18n="intake_allergies_label">
                                                        Medicine &amp; Other Allergies
                                                    </p>
                                                    <button type="button"
                                                        @click="setAllergyStatus('none_known'); syncStructuredMedsToAnswer()"
                                                        class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold border transition-colors"
                                                        :class="patientContext.allergies_status === 'none_known' ? 'bg-slate-800 text-white border-slate-800' : 'bg-white text-slate-600 border-slate-200'">
                                                        <span x-text="intakeLabel('intake_allergy_none')">No known allergies</span>
                                                    </button>
                                                </div>
                                                <div class="flex flex-wrap gap-1 mb-2"
                                                    x-show="(q.allergy_suggestions || []).length">
                                                    <template x-for="asug in (q.allergy_suggestions || [])" :key="asug">
                                                        <button type="button"
                                                            @click="quickAddAllergy(asug); syncStructuredMedsToAnswer()"
                                                            class="px-2.5 py-1 rounded-full text-[11px] font-medium bg-white border border-slate-200 hover:border-red-300 text-slate-700 transition-colors"
                                                            x-text="'+ ' + asug"></button>
                                                    </template>
                                                </div>
                                                <div class="flex flex-wrap gap-1.5 mb-2"
                                                    x-show="patientContext.allergies.length">
                                                    <template x-for="(al, ai) in patientContext.allergies" :key="ai">
                                                        <span
                                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-medium bg-red-50 border border-red-200 text-red-900">
                                                            <span
                                                                x-text="al.name + (al.reaction ? ' (' + al.reaction + ')' : '')"></span>
                                                            <button type="button"
                                                                @click="removeAllergy(ai); syncStructuredMedsToAnswer()"
                                                                class="ml-1 text-red-500 hover:text-red-700 font-bold">×</button>
                                                        </span>
                                                    </template>
                                                </div>
                                                <div class="flex flex-wrap sm:flex-nowrap gap-1.5">
                                                    <input type="text" x-model="allergyDraft.name"
                                                        @keydown.enter.prevent="addAllergy(); syncStructuredMedsToAnswer()"
                                                        data-i18n-placeholder="intake_allergy_placeholder" :placeholder="intakeLabel('intake_allergy_placeholder')" placeholder="Type allergy manually..."
                                                        class="flex-1 min-w-[140px] bg-white text-slate-800 text-xs px-3 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-500" />
                                                    <input type="text" x-model="allergyDraft.reaction"
                                                        @keydown.enter.prevent="addAllergy(); syncStructuredMedsToAnswer()"
                                                        data-i18n-placeholder="intake_reaction_optional" :placeholder="intakeLabel('intake_reaction_optional')" placeholder="Reaction (optional)"
                                                        class="w-32 bg-white text-slate-800 text-xs px-2.5 py-2 rounded-xl border border-slate-200 focus:outline-none focus:border-teal-500" />
                                                    <button type="button"
                                                        @click="addAllergy(); syncStructuredMedsToAnswer()"
                                                        :disabled="!allergyDraft.name.trim()"
                                                        class="px-3 py-2 rounded-xl text-xs font-bold bg-teal-700 text-white disabled:opacity-40">
                                                        <span x-text="intakeLabel('intake_add')">+ Add</span>
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Question Mode Badge (Single vs Multiple) --}}
                                        <div class="flex items-center gap-2 mb-2 flex-wrap">
                                            <span x-show="q.choices && q.choices.length"
                                                class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                                :class="q.allow_multiple ? 'bg-teal-50 text-teal-800 border border-teal-200' : 'bg-slate-100 text-slate-600 border border-slate-200'"
                                                x-text="q.allow_multiple ? (window.PharmasisI18n ? window.PharmasisI18n.t('multi_choice_label', 'Select all that apply') : 'Select all that apply') : (window.PharmasisI18n ? window.PharmasisI18n.t('single_choice_label', 'Select one') : 'Select one')"></span>
                                            <span x-show="q.fast_track_optional"
                                                class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-violet-50 text-violet-700 border border-violet-200">
                                                Clinician Fast-Track · Optional
                                            </span>
                                        </div>

                                        {{-- Primary Clinical Choices --}}
                                        <div x-show="primaryChoices(q).length"
                                            :role="q.allow_multiple ? 'group' : 'radiogroup'"
                                            class="flex flex-wrap gap-2 mb-3">
                                            <template x-for="choice in primaryChoices(q)" :key="choice">
                                                <button type="button" @click="toggleChip(q.id, choice)"
                                                    :disabled="replanning || analyzing"
                                                    :role="q.allow_multiple ? 'checkbox' : 'radio'"
                                                    :aria-checked="chipSelected(q.id, choice).toString()"
                                                    class="inline-flex items-center gap-2 text-sm font-medium px-4 py-2 rounded-full border transition-all active:scale-95 disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"
                                                    :class="chipSelected(q.id, choice)
                                                        ? 'bg-primary text-white border-primary shadow-md shadow-primary/25'
                                                        : 'bg-white text-slate-700 border-slate-200 hover:border-primary/40 hover:bg-primary/5'">
                                                    <span
                                                        class="w-3.5 h-3.5 flex items-center justify-center flex-shrink-0 text-[10px] font-bold border"
                                                        :class="[
                                                            q.allow_multiple ? 'rounded' : 'rounded-full',
                                                            chipSelected(q.id, choice) ? 'bg-white text-teal-700 border-white' : 'border-slate-300 text-transparent'
                                                        ]" x-text="chipSelected(q.id, choice) ? '✓' : ''"></span>
                                                    <span x-text="choice"></span>
                                                </button>
                                            </template>
                                        </div>

                                        {{-- Distinct Negative / Uncertain / Opt-Out Choices --}}
                                        <div x-show="metaChoices(q).length"
                                            class="flex flex-wrap items-center gap-2 pt-2.5 border-t border-slate-100 mb-3">
                                            <template x-for="choice in metaChoices(q)" :key="choice">
                                                <button type="button" @click="toggleChip(q.id, choice)"
                                                    :disabled="replanning || analyzing"
                                                    :aria-pressed="chipSelected(q.id, choice).toString()"
                                                    class="inline-flex items-center gap-1.5 text-xs font-semibold px-3.5 py-1.5 rounded-full transition-all active:scale-95 disabled:opacity-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"
                                                    :class="{
                                                        'bg-slate-800 text-white border border-slate-800 shadow-sm': chipSelected(q.id, choice) && choiceCategory(q, choice) === 'negative',
                                                        'bg-amber-600 text-white border border-amber-600 shadow-sm': chipSelected(q.id, choice) && choiceCategory(q, choice) === 'uncertain',
                                                        'bg-slate-600 text-white border border-slate-600 shadow-sm': chipSelected(q.id, choice) && choiceCategory(q, choice) === 'opt_out',
                                                        'bg-white text-slate-700 border border-slate-300 hover:bg-slate-50': !chipSelected(q.id, choice) && choiceCategory(q, choice) === 'negative',
                                                        'bg-amber-50 text-amber-800 border border-amber-200 hover:bg-amber-100': !chipSelected(q.id, choice) && choiceCategory(q, choice) === 'uncertain',
                                                        'bg-slate-50 text-slate-500 border border-dashed border-slate-300 hover:bg-slate-100': !chipSelected(q.id, choice) && choiceCategory(q, choice) === 'opt_out'
                                                    }">
                                                    <span class="text-[10px] font-bold opacity-80"
                                                        x-text="choiceCategory(q, choice) === 'negative' ? '∅' : (choiceCategory(q, choice) === 'uncertain' ? '?' : '•')"></span>
                                                    <span x-text="choice"></span>
                                                </button>
                                            </template>
                                        </div>

                                        {{-- Free text --}}
                                        <div x-show="q.free_text !== false">
                                            <textarea x-model="answers[q.id].text" @input="persistDraft()"
                                                :disabled="replanning || analyzing"
                                                placeholder="Add your own details here (optional)..."
                                                data-i18n-placeholder="screening_freetext_placeholder" rows="2"
                                                class="w-full bg-white text-slate-900 placeholder-slate-400 text-sm px-4 py-3 rounded-2xl border border-slate-200 focus:outline-none focus:border-primary/50 focus:ring-2 focus:ring-primary/10 resize-none disabled:opacity-60"></textarea>
                                        </div>
                                    </div>
                                </template>

                                {{-- Role question (shown when grouped alone in its own step) --}}
                                <template x-if="q.is_role && canViewClinical">
                                    <div>
                                        <div class="flex items-center gap-2 mb-1">
                                            <span
                                                class="w-6 h-6 rounded-lg bg-primary/15 text-primary flex items-center justify-center flex-shrink-0">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                </svg>
                                            </span>
                                            <span
                                                class="text-[11px] font-bold text-primary uppercase tracking-widest">Assessment
                                                Perspective</span>
                                        </div>
                                        <h3 class="text-lg font-bold text-slate-800 leading-snug mb-1"
                                            x-text="q.question"></h3>
                                        <p x-show="q.hint" class="text-xs text-slate-400 mb-4" x-text="q.hint"></p>
                                        <div class="grid grid-cols-2 gap-3">
                                            <button type="button" @click="selectRole(q.choices[0], 0)"
                                                :disabled="replanning || analyzing"
                                                class="rounded-2xl border-2 p-4 text-left transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 disabled:opacity-50"
                                                :class="role === 'patient' ? 'border-primary bg-primary/5' : 'border-slate-200 hover:border-primary/40'">
                                                <p class="text-xs font-bold uppercase tracking-wider text-primary mb-1"
                                                    x-text="q.choices[0]"></p>
                                            </button>
                                            <button type="button" @click="selectRole(q.choices[1], 1)"
                                                :disabled="replanning || analyzing"
                                                class="rounded-2xl border-2 p-4 text-left transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500 disabled:opacity-50"
                                                :class="role === 'doctor' ? 'border-slate-800 bg-slate-800/5' : 'border-slate-200 hover:border-slate-400'">
                                                <p class="text-xs font-bold uppercase tracking-wider text-slate-700 mb-1"
                                                    x-text="q.choices[1]"></p>
                                            </button>
                                        </div>
                                    </div>
                                </template>

                            </div>
                        </template>

                        {{-- Nav (once per step, below all grouped questions) --}}
                        <div class="flex items-center justify-between gap-3 mt-5">
                            <button type="button" @click="prevQ()" x-show="currentStepIndex > 0"
                                :disabled="replanning || analyzing"
                                class="text-sm font-semibold text-slate-500 hover:text-slate-700 px-4 py-2.5 rounded-full hover:bg-slate-100 transition-colors flex items-center gap-1.5 disabled:opacity-40 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 19l-7-7 7-7" />
                                </svg>
                                <span data-i18n="screening_btn_back">Back</span>
                            </button>
                            <div x-show="currentStepIndex === 0" class="flex-1"></div>
                            <button type="button" @click="nextQ()" :disabled="replanning || analyzing"
                                class="ml-auto text-sm font-bold text-white px-6 py-2.5 rounded-full transition-all hover:scale-105 active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-1.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"
                                style="background: linear-gradient(135deg,#0d9488,#0f766e); box-shadow: 0 4px 16px rgba(13,148,136,0.3);">
                                <svg x-show="replanning || analyzing" class="w-4 h-4 animate-spin" fill="none"
                                    viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                                <span
                                    x-text="replanning
                                    ? ((window.PharmasisI18n?.getLanguage() === 'id') ? 'Memperbarui...' : 'Updating...')
                                    : (isLastQuestion
                                        ? (window.PharmasisI18n ? window.PharmasisI18n.t('screening_btn_finish', 'Get Conclusion') : 'Get Conclusion')
                                        : (currentAnswered() ? (window.PharmasisI18n ? window.PharmasisI18n.t('screening_btn_continue') : 'Continue') : (window.PharmasisI18n ? window.PharmasisI18n.t('screening_btn_skip') : 'Skip')))"></span>
                                <svg x-show="!replanning && !analyzing" class="w-4 h-4" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        </div>
                    </div>{{-- /currentStepQuestions px-6 py-5 --}}
                    </div>

                    {{-- ── CONCLUDING (processing) ── --}}
                    <div id="mc-concluding-card" x-show="phase === 'concluding'" x-cloak
                        x-transition:enter="transition ease-out duration-300"
                        x-transition:enter-start="opacity-0 translate-y-3 scale-[0.99]"
                        x-transition:enter-end="opacity-100 translate-y-0 scale-100" aria-live="polite"
                        class="rounded-3xl overflow-hidden"
                        style="background: rgba(255,255,255,0.94); backdrop-filter: blur(24px); border: 1px solid rgba(62,174,177,0.24); box-shadow: 0 10px 40px rgba(62,174,177,0.18), 0 1px 0 rgba(255,255,255,0.9) inset;">
                        {{-- Animated Top Progress Track --}}
                        <div class="relative h-1.5 w-full bg-teal-100/70 overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-teal-500 to-emerald-500 transition-all duration-500"
                                :style="`width: ${concludeProgressPct}%`"></div>
                            <div
                                class="absolute inset-y-0 w-1/3 bg-gradient-to-r from-transparent via-white/70 to-transparent mc-progress-indeterminate">
                            </div>
                        </div>
                        <div class="px-5 py-3.5 flex items-center justify-between gap-2"
                            style="border-bottom: 1px solid rgba(62,174,177,0.1); background: linear-gradient(90deg, rgba(62,174,177,0.06), transparent);">
                            <div class="flex items-center gap-2 min-w-0">
                                <svg class="w-4 h-4 text-primary animate-spin flex-shrink-0" fill="none"
                                    viewBox="0 0 24 24">
                                    <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="3" />
                                    <path class="opacity-80" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                </svg>
                                <span class="text-xs font-bold text-slate-700 uppercase tracking-wider truncate"
                                    data-i18n="concluding_building">Building conclusion...</span>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold"
                                    :class="isDoctor ? 'bg-slate-800 text-white' : 'bg-emerald-100 text-emerald-800'"
                                    x-text="isDoctor ? (window.PharmasisI18n ? window.PharmasisI18n.t('perspective_clinician', 'Clinician') : 'Clinician') : (window.PharmasisI18n ? window.PharmasisI18n.t('perspective_patient', 'Patient') : 'Patient')"></span>
                                <span x-show="processingElapsed > 0"
                                    class="text-[11px] font-mono font-semibold text-teal-700 bg-teal-50 px-2 py-0.5 rounded-full border border-teal-200/70"
                                    x-text="processingElapsed + 's'"></span>
                            </div>
                        </div>
                        <div class="px-5 pt-3.5" x-show="firstPrompt">
                            <div
                                class="rounded-2xl px-3.5 py-2 bg-slate-50/90 border border-slate-200/70 flex items-start gap-2">
                                <span
                                    class="text-[10px] font-bold uppercase tracking-wider text-teal-700 mt-0.5 flex-shrink-0"
                                    x-text="(window.PharmasisI18n?.getLanguage() === 'id') ? 'Keluhan:' : 'Case:'"></span>
                                <p class="text-xs text-slate-700 italic line-clamp-1 leading-relaxed"
                                    x-text="firstPrompt"></p>
                            </div>
                        </div>
                        <div class="px-5 py-4 space-y-3">
                            <template x-for="(step, idx) in concludeSteps" :key="step.id">
                                <div class="flex items-start gap-3 transition-all duration-300"
                                    :class="completedSteps.includes(step.id) ? 'opacity-100' : (currentStep === idx ? 'opacity-100' : 'opacity-35')">
                                    <div class="w-7 h-7 rounded-lg flex items-center justify-center flex-shrink-0 mt-0.5 transition-all duration-300"
                                        :class="completedSteps.includes(step.id) ? 'bg-emerald-100' : (currentStep === idx ? 'bg-primary/15' : 'bg-slate-100')">
                                        <template x-if="completedSteps.includes(step.id)">
                                            <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                    d="M5 13l4 4L19 7" />
                                            </svg>
                                        </template>
                                        <template x-if="!completedSteps.includes(step.id) && currentStep === idx">
                                            <svg class="w-3.5 h-3.5 text-primary animate-spin" fill="none"
                                                viewBox="0 0 24 24">
                                                <circle class="opacity-20" cx="12" cy="12" r="10" stroke="currentColor"
                                                    stroke-width="3" />
                                                <path class="opacity-80" fill="currentColor"
                                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                                            </svg>
                                        </template>
                                        <template x-if="!completedSteps.includes(step.id) && currentStep !== idx">
                                            <span class="text-xs font-bold text-slate-400" x-text="step.icon"></span>
                                        </template>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-xs font-semibold leading-snug"
                                            :class="completedSteps.includes(step.id) ? 'text-emerald-700' : (currentStep === idx ? 'text-slate-800' : 'text-slate-400')"
                                            x-text="step.label"></p>
                                        <p x-show="currentStep === idx && !completedSteps.includes(step.id)"
                                            class="text-[11px] text-primary mt-0.5 leading-relaxed"
                                            x-text="step.detail">
                                        </p>
                                    </div>
                                </div>
                            </template>

                            {{-- Parallel Facility Lookup Readiness Strip --}}
                            <div x-show="facilityPrefetchStatus.state !== 'idle'" x-cloak
                                class="pt-2 mt-1 border-t border-slate-100 flex items-center gap-2 text-[11px]">
                                <span x-show="facilityPrefetchStatus.state === 'loading'"
                                    class="w-2 h-2 rounded-full bg-teal-500 animate-pulse flex-shrink-0"></span>
                                <span x-show="facilityPrefetchStatus.state === 'ready'"
                                    class="text-emerald-600 font-bold flex-shrink-0">✓</span>
                                <span
                                    :class="facilityPrefetchStatus.state === 'ready' ? 'text-emerald-700 font-medium' : 'text-slate-500'"
                                    x-text="facilityPrefetchStatus.label"></span>
                            </div>
                        </div>
                        <div class="px-5 py-2.5 flex items-center justify-between text-[10px] text-slate-400"
                            style="border-top: 1px solid rgba(62,174,177,0.1); background: rgba(248,254,254,0.6);">
                            <span data-i18n="concluding_wait">Processing your clinical evaluation in real time...</span>
                        </div>

                    </div>{{-- /mc-concluding-card --}}

                    </div>{{-- /screening-panel --}}

                </div>{{-- /inner content div --}}
    </section>{{-- /ceksehat-section --}}


    {{-- ═══════════════════════════════════════════════════════════════════════ --}}
    {{-- ════════════════════ OUTPUT PAGE — CONCLUSION ══════════════════════════ --}}
    {{-- ═══════════════════════════════════════════════════════════════════════ --}}
    <section x-show="phase === 'result'" x-cloak id="medicheck-output-page"
        :lang="reportLocale()" :dir="reportLocale() === 'ar' ? 'rtl' : 'ltr'"
        x-transition:enter="transition ease-out duration-500" x-transition:enter-start="opacity-0 translate-y-3"
        x-transition:enter-end="opacity-100 translate-y-0"
        class="relative min-h-screen pt-24 sm:pt-28 pb-24 border-t border-slate-200 mc-report-page">

        <style>
            #medicheck-output-page { background:#f7fcfc; color:#24363d; text-align:start; font-family:'Geist','Inter',system-ui,sans-serif; }
            #medicheck-output-page .mc-report-shell { width:min(100%, 1070px); margin-inline:auto; padding-inline:18px; }
            #medicheck-output-page .mc-report-toolbar { display:flex; justify-content:space-between; align-items:center; gap:14px; flex-wrap:wrap; margin-bottom:20px; }
            #medicheck-output-page .mc-report-control { display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
            #medicheck-output-page .mc-report-button { padding:10px 14px; min-height:44px; border:1px solid #d7e5e4; border-radius:9px; color:#24454d; font-size:.875rem; font-weight:600; background:#fff; cursor:pointer; display:inline-flex; align-items:center; justify-content:center; gap:8px; transition:background .18s ease,border-color .18s ease,box-shadow .18s ease; }
            #medicheck-output-page .mc-report-button:hover { background:#edf7f5; border-color:#84b3b0; box-shadow:0 3px 10px rgba(20,85,89,.08); }
            #medicheck-output-page .mc-report-button:focus-visible { outline:2px solid #247d80; outline-offset:3px; }
            #medicheck-output-page .mc-report-button[aria-pressed=true], #medicheck-output-page .mc-report-primary { color:#fff; background:#226d73; border-color:#226d73; }
            #medicheck-output-page .mc-report-button[aria-pressed=true]:hover, #medicheck-output-page .mc-report-primary:hover { background:#16535a; }
            #medicheck-output-page .mc-report-button:disabled { opacity:.5; cursor:wait; }
            #medicheck-output-page .mc-report-paper { background:white; border:1px solid #d3dedf; padding:clamp(22px,4.5vw,52px); box-shadow:0 14px 42px rgba(20,49,55,.065); overflow-wrap:anywhere; counter-reset:report-step; }
            #medicheck-output-page .mc-report-heading { display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:24px; border-block-end:1px solid #bacdcd; padding-block-end:20px; }
            #medicheck-output-page .mc-report-brand { display:flex; gap:12px; align-items:center; }
            #medicheck-output-page .mc-report-logo { position:relative; width:46px; height:46px; overflow:hidden; flex:none; direction:ltr; }
            #medicheck-output-page .mc-report-logo img { position:absolute; width:95.2px; height:67.4px; max-width:none; object-fit:fill; left:-24.7px; top:-8px; }
            #medicheck-output-page .mc-report-brand-name { font-family:'Instrument Serif',Georgia,serif; font-size:1.48rem; color:#17454b; line-height:1.08; font-weight:400; letter-spacing:-.015em; }
            #medicheck-output-page .mc-report-brand-caption { color:#50666d; margin-top:4px; font-size:.775rem; line-height:1.3; }
            #medicheck-output-page .mc-report-title { text-align:end; }
            #medicheck-output-page .mc-report-title h2 { margin:0; font-family:'Instrument Serif',Georgia,serif; font-size:clamp(2.2rem,5.5vw,3.25rem); font-weight:400; color:#163941; line-height:1.05; letter-spacing:-.015em; }
            #medicheck-output-page:lang(ar) .mc-report-title h2, #medicheck-output-page:lang(ja) .mc-report-title h2, #medicheck-output-page:lang(zh) .mc-report-title h2, #medicheck-output-page:lang(ko) .mc-report-title h2 { font-family:'Geist',system-ui,sans-serif; font-size:clamp(1.4rem,3vw,2rem); font-weight:650; line-height:1.25; }
            #medicheck-output-page .mc-report-title p { margin-top:7px; color:#536971; font-size:.86rem; }
            #medicheck-output-page .mc-report-notice { border-block-end:1px solid #dbe3e5; background:#fff; padding:14px 0 15px; margin-block:0; font-size:.86rem; line-height:1.55; color:#52666a; font-weight:500; }
            #medicheck-output-page .mc-report-mode-switch { padding:4px; border:1px solid #dce9e8; border-radius:12px; background:#fff; gap:4px; }
            #medicheck-output-page .mc-report-mode-switch .mc-report-button { border-color:transparent; min-height:40px; }
            #medicheck-output-page .mc-report-mode-switch .mc-report-button[aria-pressed=true] { box-shadow:0 2px 8px rgba(15,82,86,.12); }
            #medicheck-output-page .mc-report-nav { display:flex; flex-wrap:wrap; align-items:center; gap:8px 22px; padding-block:15px; border-block-end:1px solid #dbe3e5; }
            #medicheck-output-page .mc-report-nav a { font-size:.83rem; line-height:1.42; color:#38777b; font-weight:600; text-decoration:none; border-block-end:1px solid transparent; }
            #medicheck-output-page .mc-report-nav a:hover { border-block-end-color:#38777b; }
            #medicheck-output-page .mc-report-nav a:focus-visible { outline:2px solid #247d80; outline-offset:3px; }
            #medicheck-output-page .mc-report-section > h3::before,
            #medicheck-output-page .mc-report-section > .mc-report-row > h3::before,
            #medicheck-output-page .mc-report-section > .mc-report-urgent > h3::before { counter-increment:report-step; content:counter(report-step, decimal-leading-zero); font:600 .7rem/1.4 'Geist Mono','Geist',system-ui,sans-serif; color:#227579; background:#edf7f5; border-radius:5px; padding:3px 6px; margin-inline-end:10px; vertical-align:2px; letter-spacing:.02em; display:inline-block; }
            #medicheck-output-page .mc-report-section.mc-report-key { padding-block:29px; }
            #medicheck-output-page .mc-report-section.mc-report-key > h3, #medicheck-output-page .mc-report-section.mc-report-key > .mc-report-row > h3 { color:#267579; font-size:.84rem; font-weight:650; letter-spacing:.045em; }
            #medicheck-output-page .mc-report-section.mc-report-key > h4 { font-family:'Instrument Serif',Georgia,serif; color:#193f48; font-size:clamp(1.62rem,4.2vw,2.30rem); line-height:1.12; font-weight:400; letter-spacing:-.01em; margin-block:10px 12px; }
            #medicheck-output-page .mc-report-key > p:not(.mc-report-muted) { font-size:1.05rem; line-height:1.68; color:#284650; }
            #medicheck-output-page:lang(ar) .mc-report-key > h4, #medicheck-output-page:lang(ja) .mc-report-key > h4, #medicheck-output-page:lang(zh) .mc-report-key > h4, #medicheck-output-page:lang(ko) .mc-report-key > h4 { font-family:'Geist',system-ui,sans-serif; font-size:clamp(1.25rem,3vw,1.65rem); font-weight:650; line-height:1.4; }
            .mc-urgency-badge { display:inline-flex; align-items:center; gap:7px; border:1px solid currentColor; border-radius:7px; padding:5px 9px; font-weight:650; font-size:.78rem; line-height:1.35; }
            .mc-urgency-badge[data-level=routine] { color:#245f49; background:#edf8f1; border-color:#badbc6; }
            .mc-urgency-badge[data-level=unknown] { color:#785809; background:#fff8df; border-color:#e7d898; }
            .mc-urgency-badge[data-level=urgent] { color:#974016; background:#fff2e8; border-color:#edc5ab; }
            .mc-urgency-badge[data-level=emergency] { color:#9c2737; background:#fff1f2; border-color:#e6b7c0; }
            .mc-urgency-dot { display:inline-block; width:9px; height:9px; border-radius:50%; flex:0 0 9px; background:#50625e; }
            .mc-urgency-dot[data-level=routine] { background:#36865d; }
            .mc-urgency-dot[data-level=unknown] { background:#d0a41b; }
            .mc-urgency-dot[data-level=urgent] { background:#d26829; }
            .mc-urgency-dot[data-level=emergency] { background:#bf3749; }
            .mc-urgency-layout { display:flex; flex-direction:column; gap:16px; align-items:stretch; min-width:0; overflow-wrap:anywhere; }
            .mc-impression-head { display:flex; align-items:center; gap:8px 14px; flex-wrap:wrap; min-width:0; margin-bottom:8px; }
            .mc-urgency-label { flex:0 1 auto; display:inline; font-size:.9rem; font-weight:650; line-height:1.4; text-decoration:underline; text-decoration-thickness:2px; text-underline-offset:5px; }
            .mc-urgency-label[data-level=routine],.mc-urgency-guide li[data-level=routine] { color:#246447; }
            .mc-urgency-label[data-level=unknown],.mc-urgency-guide li[data-level=unknown] { color:#765300; }
            .mc-urgency-label[data-level=urgent],.mc-urgency-guide li[data-level=urgent] { color:#974016; }
            .mc-urgency-label[data-level=emergency],.mc-urgency-guide li[data-level=emergency] { color:#a22638; }
            .mc-urgency-guide li.mc-current { font-weight:700; text-decoration:underline; text-underline-offset:3px; }
            #medicheck-output-page .mc-report-section .mc-urgency-guide .mc-urgency-scope { font-size:.73rem; color:#526b72; line-height:1.45; margin-top:10px; }
            #medicheck-output-page .mc-report-section .mc-impression-meaning { margin-block:9px 3px; font-size:.89rem; font-weight:650; color:#315f60; letter-spacing:0; }
            @media(max-width:640px) { .mc-urgency-label { font-size:.83rem; } }

            .mc-urgency-context { display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin:6px 0 12px; }
            .mc-urgency-caption { font-size:.75rem; color:#526b72; font-weight:600; }
            #medicheck-output-page .mc-report-section .mc-impression-head>h4 { font-family:'Instrument Serif',Georgia,serif; color:#193f48; font-size:clamp(1.85rem,4.6vw,2.65rem); font-weight:400; line-height:1.13; letter-spacing:-.01em; margin:6px 0 8px; }
            #medicheck-output-page:lang(ar) .mc-report-section .mc-impression-head>h4,#medicheck-output-page:lang(ja) .mc-report-section .mc-impression-head>h4,#medicheck-output-page:lang(zh) .mc-report-section .mc-impression-head>h4,#medicheck-output-page:lang(ko) .mc-report-section .mc-impression-head>h4 { font-family:'Geist',system-ui,sans-serif; font-size:clamp(1.45rem,3.5vw,1.95rem); font-weight:650; }
            .mc-urgency-guide { padding:0 0 12px; border-block-end:1px solid #e3ecea; color:#334c50; min-width:0; }
            .mc-urgency-guide h5 { font-size:.8rem; font-weight:650; color:#244e50; margin:0 0 6px; }
            .mc-urgency-guide ul { list-style:none; margin:0; padding:0; display:flex; flex-wrap:wrap; gap:6px 20px; align-items:center; }
            .mc-urgency-guide li { display:flex; align-items:center; gap:6px; min-width:0; overflow-wrap:anywhere; font-size:.79rem; line-height:1.42; }
            .mc-urgency-guide li.mc-current { font-weight:700; text-decoration:underline; text-underline-offset:3px; }
            .mc-urgency-guide li .mc-urgency-dot { width:8px; height:8px; flex-basis:8px; }
            .mc-emergency-sheet { background:#fff; border:1px solid #e4dbdb; border-radius:16px; box-shadow:0 14px 38px #3b263b0d; overflow:hidden; text-align:start; }
            .mc-emergency-heading { display:flex; flex-wrap:wrap; gap:16px; align-items:start; justify-content:space-between; padding:24px; border-bottom:1px solid #eddfe2; background:#fff7f7; }
            .mc-emergency-heading h3 { font:400 clamp(1.8rem,4vw,2.45rem)/1.12 'Instrument Serif',Georgia,serif; color:#7e2635; margin:9px 0 7px; }
            .mc-emergency-heading p,.mc-emergency-body p,.mc-emergency-body li { color:#35474a; line-height:1.55; font-size:.95rem; }
            .mc-emergency-action { display:inline-flex; align-items:center; justify-content:center; gap:9px; padding:12px 16px; border-radius:9px; background:#9b283a; color:#fff; font-size:.9rem; font-weight:700; text-decoration:none; transition:background .15s; }
            .mc-emergency-action:hover { background:#7b1e2e; color:#fff; }
            .mc-emergency-action:focus-visible { outline:3px solid #db8793; outline-offset:3px; }
            .mc-emergency-body { padding:20px 24px; display:grid; gap:16px; }
            .mc-emergency-body h4 { color:#7e2635; font-size:.9rem; font-weight:700; margin-bottom:6px; }
            .mc-emergency-body ol,.mc-emergency-body ul { padding-inline-start:1.3rem; margin:0; list-style:decimal; }
            .mc-emergency-body ul { list-style:disc; }.mc-emergency-body li+li { margin-top:7px; }
            .mc-emergency-foot { padding:14px 24px; border-top:1px solid #e8e1e1; color:#58696b; background:#fcfcfc; font-size:.8rem; line-height:1.5; }
            @media(max-width:640px) { .mc-urgency-layout { gap:12px; } .mc-urgency-guide ul { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:5px 12px; } .mc-urgency-guide li { font-size:.76rem; } .mc-emergency-heading,.mc-emergency-body { padding:17px; } }
            #medicheck-output-page .mc-report-intake > p { color:#49616a; }
            #medicheck-output-page .mc-report-section.mc-report-urgent:not(.mc-report-critical) > h3 { color:#226d73; }
            #medicheck-output-page .mc-report-section.mc-report-urgent > p { font-weight:550; }
            #medicheck-output-page .mc-report-notice p+p { margin-top:8px; }
            #medicheck-output-page .mc-report-section { padding-block:24px; border-block-end:1px solid #dbe3e5; scroll-margin-top:110px; }
            #medicheck-output-page .mc-report-section h3 { color:#173944; font-size:1.16rem; line-height:1.34; font-weight:650; margin-bottom:12px; letter-spacing:-.014em; }
            #medicheck-output-page .mc-report-section h4 { color:#284a51; font-size:.965rem; line-height:1.4; font-weight:650; margin-block:10px 7px; }
            #medicheck-output-page .mc-report-section p, #medicheck-output-page .mc-report-list { font-size:.99rem; line-height:1.68; color:#2d444b; }
            #medicheck-output-page .mc-report-clinical .mc-report-section p, #medicheck-output-page .mc-report-clinical .mc-report-list { font-size:.935rem; line-height:1.65; }
            #medicheck-output-page .mc-report-section .mc-report-muted { font-size:.825rem; color:#526b72; line-height:1.55; }
            #medicheck-output-page .mc-report-section p+p { margin-top:9px; }
            #medicheck-output-page .mc-report-list { list-style:disc; padding-inline-start:1.3rem; margin-block:8px; }
            #medicheck-output-page ol.mc-report-list { list-style:decimal; }
            #medicheck-output-page .mc-report-list li+li { margin-top:7px; }
            #medicheck-output-page .mc-report-urgent { color:#2d444b; }
            #medicheck-output-page .mc-report-critical h3 { color:#812b36!important; }
            #medicheck-output-page .mc-report-urgent h3, #medicheck-output-page .mc-report-urgent p { color:inherit; }
            #medicheck-output-page .mc-report-differential { list-style:none; margin:0; padding:0; }
            #medicheck-output-page .mc-report-differential li { border-block-start:1px solid #dce4e5; padding-block:12px; }
            #medicheck-output-page .mc-report-differential h4 { margin:0; }
            #medicheck-output-page .mc-report-row { display:flex; align-items:baseline; justify-content:space-between; flex-wrap:wrap; gap:6px 18px; }
            #medicheck-output-page .mc-report-table { width:100%; border-collapse:collapse; text-align:start; table-layout:fixed; font-size:.875rem; }
            #medicheck-output-page .mc-report-table th, #medicheck-output-page .mc-report-table td { padding:10px 11px; border-block-end:1px solid #dce4e5; text-align:start; vertical-align:top; overflow-wrap:anywhere; }
            #medicheck-output-page .mc-report-table th { color:#163b45; background:#edf3f4; font-weight:650; }
            #medicheck-output-page .mc-report-link { color:#17666c; font-size:.9rem; text-decoration:underline; text-underline-offset:3px; font-weight:600; }
            #medicheck-output-page .mc-report-link:focus-visible { outline:2px solid #247d80; }
            #medicheck-output-page .mc-drug-list { list-style:none; padding:0; margin:12px 0 0; }
            #medicheck-output-page .mc-drug-list>li { display:grid; grid-template-columns:auto minmax(0,1fr) auto; gap:12px; align-items:start; padding:14px 0; border-bottom:1px solid #e0e9e8; }
            #medicheck-output-page .mc-drug-index { display:grid; place-items:center; width:32px; height:32px; border:1px solid #d4e6e3; color:#246c68; background:#f4faf8; font-size:.76rem; font-weight:650; border-radius:8px; font-variant-numeric:tabular-nums; }
            #medicheck-output-page .mc-drug-action { display:inline-flex; align-items:center; gap:7px; border:1px solid #d4e6e3; background:#f4faf8; color:#205f5b; border-radius:8px; padding:8px 12px; font-size:.82rem; font-weight:650; line-height:1.25; transition:background .18s,border-color .18s; }
            #medicheck-output-page .mc-drug-action:hover { background:#e7f4ee; border-color:#9cbfb5; }
            #medicheck-output-page .mc-drug-action:focus-visible { outline:2px solid #247d80; outline-offset:2px; }
            @media(max-width:560px) { #medicheck-output-page .mc-drug-list>li { grid-template-columns:auto minmax(0,1fr); gap:9px; } #medicheck-output-page .mc-drug-action { grid-column:2; justify-self:start; } }
            .mc-drug-drawer { direction:inherit; color:#243d40; }
            .mc-drug-drawer .mc-drug-field { padding:12px 0; border-top:1px solid #e0e9e8; }
            .mc-drug-drawer .mc-drug-field h4 { font-size:.82rem; font-weight:700; color:#23685e; margin:0 0 5px; letter-spacing:-.01em; }
            .mc-drug-drawer .mc-drug-field p,.mc-drug-drawer .mc-drug-field li { font-size:.875rem; line-height:1.55; color:#243d40; }
            .mc-drug-drawer .mc-drug-field ul { list-style:disc; padding-inline-start:1.2rem; margin:5px 0 0; }
            .mc-drug-drawer .mc-drug-field li+li { margin-top:4px; }
            .mc-drug-drawer .mc-drug-caution h4 { color:#805c16; }
            .mc-drug-drawer .mc-drug-critical h4 { color:#963c37; }
            .mc-drug-drawer .mc-drug-select { width:100%; padding:9px 12px; border:1px solid #cddfdb; border-radius:8px; background:#f4faf8; color:#214b44; font-size:.875rem; font-weight:600; }
            .mc-drug-drawer .mc-drug-select:focus-visible { outline:2px solid #247d80; outline-offset:2px; }

            #medicheck-output-page .mc-report-evidence > section { margin-top:14px!important; border-radius:0!important; box-shadow:none!important; border:0!important; border-block-end:1px solid #dbe3e5!important; padding:16px 0!important; background:none!important; }
            #medicheck-output-page .mc-report-evidence h3 { font-size:1.08rem!important; color:#173944!important; font-weight:700!important; }
            #medicheck-output-page .mc-report-evidence p, #medicheck-output-page .mc-report-evidence li, #medicheck-output-page .mc-report-evidence button { font-size:.9rem!important; line-height:1.55!important; }
            #medicheck-output-page .mc-report-evidence p[role=status], #medicheck-output-page .mc-report-evidence p.bg-red-50 { font-weight:600!important; background:none!important; color:#334b54!important; border:0!important; padding:8px 0!important; border-radius:0!important; }
            #medicheck-output-page .mc-report-source-section .mc-report-citation { border-block-start:1px solid #e0e7e7; padding-block-start:9px; }
            #medicheck-output-page .mc-report-reference-list { list-style:none; margin:0; padding:0; }
            #medicheck-output-page .mc-report-reference-list li { padding:8px 0; border-block-end:1px solid #e0e7e7; }
            #medicheck-output-page .mc-report-evidence-scope { border-block:1px solid #dbe3e5; padding-block:10px; margin-block:16px; }
            #medicheck-output-page .mc-report-evidence-scope p+p { margin-top:4px; }
            #medicheck-output-page .mc-report-actions .mc-report-button { display:inline-flex; align-items:center; justify-content:center; gap:8px; }
            #medicheck-output-page .mc-report-action-icon { width:17px; height:17px; flex:none; }
            #medicheck-output-page .mc-report-transcript summary, #medicheck-output-page .mc-report-transcript button { text-align:start; color:#173944; font-weight:650; width:100%; justify-content:space-between; }
            #medicheck-output-page .mc-report-transcript dl { font-size:.88rem; line-height:1.65; margin-block:14px; }
            #medicheck-output-page .mc-report-transcript dt { font-weight:650; margin-top:12px; color:#193843; }
            #medicheck-output-page .mc-report-transcript dd { margin:0; color:#415b62; }
            #medicheck-output-page .mc-report-footer { padding-block-start:22px; display:flex; gap:14px; align-items:center; }
            #medicheck-output-page .mc-report-footer p { font-size:.84rem; color:#415c62; line-height:1.5; margin:0; }
            #medicheck-output-page .mc-report-footer strong { color:#173944; }
            #medicheck-output-page .mc-report-actions { display:flex; flex-wrap:wrap; gap:10px; margin-block:16px 32px; justify-content:flex-end; }
            #medicheck-output-page .mc-report-error { background:#fff5f0; border-inline-start:3px solid #9c4a2a; padding:11px 14px; color:#753b20; font-weight:550; margin-block:8px 14px; font-size:.875rem; }
            #medicheck-output-page .mc-facts-paper { border:1px solid #dce9e5; border-radius:24px; background:linear-gradient(145deg,rgba(241,252,247,.9),rgba(255,255,255,.96) 45%,#fff); box-shadow:0 18px 64px rgba(27,89,81,.09); padding:clamp(18px,4.5vw,45px); }
            #medicheck-output-page .mc-facts-paper .mc-report-heading { border-bottom:0; padding-bottom:14px; }
            #medicheck-output-page .mc-facts-paper .mc-report-title h2 { color:#194d46; }
            #medicheck-output-page .mc-facts-paper .mc-report-notice { background:transparent; border-bottom:0; padding:8px 0 14px; }
            #medicheck-output-page .mc-facts-answer { position:relative; isolation:isolate; border:1px solid rgba(255,255,255,.95); border-radius:22px; padding:clamp(20px,4.5vw,40px); background:linear-gradient(130deg,rgba(255,255,255,.86),rgba(229,247,239,.77)); box-shadow:0 10px 30px #31685d13,inset 0 0 0 1px #d2ede2; overflow:hidden; backdrop-filter:blur(16px); }
            #medicheck-output-page .mc-facts-answer::before { content:""; position:absolute; inset:0; z-index:-1; opacity:.7; background:repeating-radial-gradient(ellipse at 100% 2%,transparent 0 28px,rgba(43,136,122,.08) 29px 30px,transparent 31px 58px); pointer-events:none; }
            #medicheck-output-page .mc-facts-question { padding-block:10px 22px; }
            #medicheck-output-page .mc-facts-kicker { font-size:.79rem; color:#2e7469; font-weight:650; letter-spacing:.035em; margin:0 0 9px; }
            #medicheck-output-page .mc-facts-question p { font-size:1rem; color:#2d4745; line-height:1.6; margin:0; white-space:pre-line; }
            #medicheck-output-page .mc-facts-topic { font-family:'Instrument Serif',Georgia,serif; font-size:clamp(2.2rem,5vw,3.5rem); line-height:1.02; font-weight:400; letter-spacing:-.025em;color:#16483f;margin:3px 0 19px; overflow-wrap:anywhere; }
            #medicheck-output-page:lang(ar) .mc-facts-topic,#medicheck-output-page:lang(ja) .mc-facts-topic,#medicheck-output-page:lang(zh) .mc-facts-topic,#medicheck-output-page:lang(ko) .mc-facts-topic { font-family:'Geist',system-ui,sans-serif;font-size:clamp(1.7rem,4vw,2.4rem);line-height:1.25;font-weight:650; }
            #medicheck-output-page .mc-facts-direct { color:#25453f;font-size:clamp(1rem,2vw,1.16rem);line-height:1.7;font-weight:500;white-space:pre-line; }
            #medicheck-output-page .mc-facts-points { padding:25px 0 10px; }
            #medicheck-output-page .mc-facts-points h3 { color:#194d46;font-size:1.25rem;letter-spacing:-.025em;font-weight:650;margin:0 0 8px; }
            #medicheck-output-page .mc-facts-points ol { list-style:none;margin:0;padding:0; }
            #medicheck-output-page .mc-facts-points li { display:grid;grid-template-columns:40px minmax(0,1fr);gap:13px;padding:19px 0;border-bottom:1px solid #dfebe6; }
            #medicheck-output-page .mc-facts-num { font-family:'Instrument Serif',Georgia,serif;color:#277d70;font-size:1.8rem;line-height:1; }
            #medicheck-output-page .mc-facts-points h4 { color:#1f514a;font-size:1.07rem;line-height:1.4;font-weight:650;margin:0 0 6px; }
            #medicheck-output-page .mc-facts-points li p { color:#354d49;font-size:.97rem;line-height:1.65;white-space:pre-line; }
            #medicheck-output-page .mc-facts-paper .mc-report-section { border-bottom-color:#dfebe6; }
            #medicheck-output-page .mc-facts-paper .mc-report-footer { border-top:1px solid #dfebe6; }
            #medicheck-output-page .mc-facts-share-btn { background:#1e7569;color:white;border-color:#1e7569; }
            #medicheck-output-page .mc-facts-share-btn:hover { background:#155b51; }
            .mc-facts-share-overlay { position:fixed;inset:0;z-index:115;background:#0d302c80;backdrop-filter:blur(5px);display:flex;align-items:center;justify-content:center;padding:max(14px,env(safe-area-inset-top)) max(14px,env(safe-area-inset-right)) max(14px,env(safe-area-inset-bottom)) max(14px,env(safe-area-inset-left)); }
            .mc-facts-share-modal { box-sizing:border-box;min-width:0;max-width:600px;width:100%;max-height:min(90dvh,calc(100dvh - 28px));overflow:auto;overscroll-behavior:contain;background:#f8fdfb;border:1px solid #dcebe6;border-radius:20px;padding:20px;box-shadow:0 18px 60px #173f4240;color:#24413c; }
            .mc-facts-share-modal header { display:flex;justify-content:space-between;align-items:center;gap:10px; }
            .mc-facts-share-modal h3 { font-size:1.2rem;font-weight:650;color:#174c43;min-width:0;overflow-wrap:anywhere; }
            .mc-facts-share-modal .mc-share-preview-image { width:100%;max-height:54dvh;object-fit:contain;display:block;margin:14px 0;background:#e6f6ef;border-radius:12px; }
            .mc-facts-share-modal .mc-share-actions { display:flex;flex-wrap:wrap;gap:8px;justify-content:flex-end; }
            .mc-facts-share-modal .mc-report-button { min-height:44px;min-width:0;white-space:normal;touch-action:manipulation; } .mc-facts-share-modal .mc-report-button span { overflow-wrap:anywhere; } .mc-facts-share-modal header .mc-report-button { flex-shrink:0;min-width:44px; }
            .mc-share-platforms { display:flex; flex-wrap:wrap; align-items:center; gap:10px; }
            .mc-platform-button { touch-action:manipulation;display:grid; place-items:center; width:44px; height:44px; flex:0 0 44px; border:1px solid #d7e7e1; border-radius:12px; background:#fff; transition:background .18s,border-color .18s,transform .18s; }
            .mc-platform-button:hover { background:#eef8f5; border-color:#a5cfc4; transform:translateY(-1px); }
            .mc-platform-button:focus-visible { outline:2px solid #247d80; outline-offset:2px; }
            .mc-platform-button:disabled { opacity:.45; cursor:default; }
            .mc-platform-icon { display:block; width:24px; height:24px; flex-shrink:0; color:var(--platform-color); fill:currentColor; }

            @media(max-width:560px) { #medicheck-output-page .mc-facts-paper { border-radius:16px;padding:18px 14px; } #medicheck-output-page .mc-facts-answer { border-radius:16px;padding:20px 15px; } #medicheck-output-page .mc-facts-points li { grid-template-columns:30px minmax(0,1fr);gap:10px; } .mc-facts-share-modal { padding:16px; } .mc-facts-share-modal .mc-share-actions button { flex:1 1 130px;min-width:0; } }
            @media (max-width:560px) {
                #medicheck-output-page .mc-report-shell { padding-inline:10px; }
                #medicheck-output-page .mc-report-paper { padding:20px 15px; }
                #medicheck-output-page .mc-report-title { text-align:start; }
                #medicheck-output-page .mc-report-heading { gap:18px; }
                #medicheck-output-page .mc-report-table th, #medicheck-output-page .mc-report-table td { padding:8px 6px; }
                #medicheck-output-page .mc-report-actions { justify-content:stretch; }
                #medicheck-output-page .mc-report-actions button { flex:1 1 40%; }
            }
        </style>

        <div class="mc-report-shell">
            <div class="mc-report-toolbar">
                @if(auth()->user()?->canViewClinicianReports() ?? false)
<div role="group" :aria-label="reportLabel('report_perspective', 'Report perspective')" class="mc-report-control mc-report-mode-switch">
                    <button type="button" @click="switchPerspective('patient')" :disabled="perspectiveSwitching || analyzing"
                        :aria-pressed="(!isDoctor).toString()" class="mc-report-button"
                        ><svg class="mc-report-action-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20s-7-4.2-7-9a4 4 0 0 1 7-2.7A4 4 0 0 1 19 11c0 4.8-7 9-7 9Z"/><path d="M8 13h2l1-2 2 4 1-2h2"/></svg><span x-text="reportLabel('result_report_health', 'Health Report')"></span></button>
                    <button type="button" @click="switchPerspective('doctor')" :disabled="perspectiveSwitching || analyzing"
                        :aria-pressed="isDoctor.toString()" class="mc-report-button"
                        ><svg class="mc-report-action-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><rect width="14" height="18" x="5" y="3" rx="2"/><path d="M9 9h6m-3-3v6M8 15h8m-8 3h6"/></svg><span x-text="reportLabel('result_report_clinical', 'Clinical Report')"></span></button>
                </div>
@endif
                <div class="mc-report-control">
                    <span x-show="isKioskMode" class="text-xs font-semibold text-amber-800" x-text="reportLabel('report_kiosk_mode','Kiosk mode')"></span>
                    <button x-show="questions.length > 0 && dossierClassification !== 'medi_facts'" type="button" @click="editAnswersFromResult()"
                        class="mc-report-button" ><svg class="mc-report-action-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M13 6H5a2 2 0 0 0-2 2v11a2 2 0 0 0 2 2h11a2 2 0 0 0 2-2v-7"/><path d="m11 14 2.5-.5 7-7-2-2-7 7L11 14Z"/></svg><span x-text="reportLabel('result_edit_answers', 'Edit Answers')"></span></button>
                    <button type="button" @click="startFreshAssessment()" class="mc-report-button"
                        ><svg class="mc-report-action-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12h14"/></svg><span x-text="reportLabel('result_new_analysis', 'New Analysis')"></span></button>
                </div>
            </div>
            <p x-show="perspectiveSwitching" x-cloak aria-live="polite" class="mc-report-error"
                x-text="reportLabel('report_perspective_switching', 'Preparing the other report view…')"></p>
            @include('partials.ai-quota-notice', ['quotaPlacement' => 'report'])

            <article id="medicheck-report-document" class="mc-report-paper" :class="{'mc-report-clinical': isDoctor, 'mc-facts-paper': dossierClassification === 'medi_facts'}" :aria-busy="perspectiveSwitching.toString()">
                <header class="mc-report-heading">
                    <a href="https://pharmasis.biz.id/" class="mc-report-brand">
                        <span class="mc-report-logo"><img src="{{ asset('images/icon.png') }}" alt="Pharmasis" /></span>
                        <span>
                            <span class="mc-report-brand-name block">Pharmasis</span>
                            <span class="mc-report-brand-caption block" x-text="dossierClassification === 'medi_facts' ? 'MediFacts' : (dossierClassification === 'medi_combo' ? 'MediCombo' : 'MediCheck')"></span>
                        </span>
                    </a>
                    <div class="mc-report-title">
                        <h2 x-text="dossierClassification === 'medi_facts' ? 'MediFacts' : (isDoctor ? reportLabel('result_report_clinical', 'Clinical Report') : reportLabel('result_report_health', 'Health Report'))"></h2>
                        <p x-text="dossierClassification === 'medi_facts' ? reportLabel('report_facts_brief','Medical information summary') : reportLabel('report_generated_label', 'AI-assisted pre-consultation summary')"></p>
                    </div>
                </header>

                <section x-show="result?.billing_notice && !quotaNotice && !inputFeedback && !perspectiveSwitching" x-cloak class="mc-quota-notice" role="status">
                    <header class="mc-quota-notice__head"><h3>{{ __('billing.outcome_denied_quota') }}</h3></header>
                    <div class="mc-quota-notice__body">
                        <p class="mc-quota-notice__message" x-text="result?.billing_notice"></p>
                        @auth
                            <a href="{{ route('account.billing') }}" class="mc-quota-notice__action">{{ __('billing.strip_cta') }}</a>
                        @else
                            <a href="{{ route('register') }}" class="mc-quota-notice__action">{{ __('billing.home_register') }}</a>
                        @endauth
                    </div>
                </section>
                <aside role="note" class="mc-report-notice">
                    <p x-text="dossierClassification === 'medi_facts' ? reportLabel('facts_educational_notice','AI-assisted educational information, not a diagnosis or prescription.') : reportLabel('report_document_notice', 'AI-assisted pre-consultation information, not a diagnosis, prescription, or validated medical record. Confirm the findings with a licensed healthcare professional.')"></p>
                    <p x-show="isDoctor" x-text="reportLabel('report_clinician_notice', 'Professional review is required. Verify findings, drug selection, dosing, allergies and contraindications independently before acting.')"></p>
                    <p class="font-semibold text-slate-700" x-show="dossierClassification === 'medi_facts' ? factsEvidenceNotice() : reportEvidenceNotice(conclusion?.evidence)" x-text="dossierClassification === 'medi_facts' ? factsEvidenceNotice() : reportEvidenceNotice(conclusion?.evidence)"></p>
                </aside>

                <nav x-show="conclusion && dossierClassification !== 'medi_facts'" class="mc-report-nav" :aria-label="isDoctor ? reportLabel('result_report_clinical','Clinical report') : reportLabel('result_report_health','Health report')">
                    <a x-show="!isDoctor && (result?.symptoms || firstPrompt)" href="#mc-report-input" x-text="reportLabel('result_symptoms_described','The symptoms you described')"></a>
                    <a x-show="!isDoctor && (conclusion?.assumed_condition?.name || conclusion?.reassurance || conclusion?.assumed_condition?.plain_explanation)" href="#mc-report-impression" x-text="reportLabel('result_likely_condition','Possible explanation')"></a>
                    <a x-show="!isDoctor && conclusion?.when_to_seek_care" href="#mc-report-care" x-text="reportLabel('result_seek_care_title','When to seek medical care')"></a>
                    <a x-show="isDoctor && (conclusion?.clinical_summary || conclusion?.icd10)" href="#mc-report-summary" x-text="reportLabel('result_summary_title','Clinical summary')"></a>
                    <a x-show="isDoctor && conclusion?.differential?.length" href="#mc-report-differential" x-text="reportLabel('result_differential_title','Differential diagnosis')"></a>
                    <a x-show="isDoctor && conclusion?.workup?.length" href="#mc-report-workup" x-text="reportLabel('mc_workup','Diagnostic workup')"></a>
                </nav>

                {{-- Clinical safety information is deliberately first. --}}
                <template x-for="t in [conclusion?.triage].filter(Boolean)" :key="t.category + t.title">
                    <section role="status" class="mc-report-section" :class="{'mc-report-urgent': t.category === 'urgent' || t.category === 'emergency', 'mc-report-critical':t.category === 'emergency'}">
                        <p class="mc-report-muted" x-text="t.labels?.heading"></p>
                        <div class="mc-report-row">
                            <h3 x-text="t.title"></h3>
                            <span class="mc-urgency-badge" :data-level="reportUrgency().level"><span class="mc-urgency-dot" :data-level="reportUrgency().level" aria-hidden="true"></span><span x-text="reportUrgency().label"></span></span>
                        </div>
                        <p x-show="!t.reviewed" class="font-semibold" x-text="t.labels?.unreviewed"></p>
                        <p x-text="t.meaning"></p>
                        <p x-show="t.category === 'emergency'" class="font-semibold" x-text="reportLabel('report_emergency_local_action','Contact local emergency services now; do not wait for this app.')"></p>
                        <a x-show="t.category === 'emergency' && reportEmergencyContact()" :href="reportEmergencyContact() ? 'tel:' + reportEmergencyContact().number : null" class="mc-emergency-action mt-3" x-text="reportLabel('report_emergency_call_action','Call emergency services') + ' · ' + (reportEmergencyContact()?.number || '') + ' (' + (reportEmergencyContact()?.country || '') + ')'"></a>
                        <div x-show="t.next_steps?.length">
                            <h4 x-text="t.labels?.steps"></h4>
                            <ol class="mc-report-list"><template x-for="(step, idx) in (t.next_steps || [])" :key="idx"><li x-text="step"></li></template></ol>
                        </div>
                        <div x-show="t.reasons?.length">
                            <h4 x-text="t.labels?.why"></h4>
                            <ul class="mc-report-list"><template x-for="(reason, idx) in (t.reasons || [])" :key="idx"><li x-text="reason"></li></template></ul>
                        </div>
                        <div x-show="t.missing?.length">
                            <h4 x-text="t.labels?.unknown"></h4>
                            <ul class="mc-report-list"><template x-for="(gap, idx) in (t.missing || [])" :key="idx"><li x-text="gap"></li></template></ul>
                        </div>
                        <p x-show="t.watch_for" class="font-semibold" x-text="t.watch_for"></p>
                        <div x-show="t.sources?.length">
                            <h4 x-text="t.labels?.basis"></h4>
                            <ul class="mc-report-list"><template x-for="s in (t.sources || [])" :key="s.url"><li><a :href="s.url" target="_blank" rel="noopener noreferrer" class="mc-report-link" x-text="s.title"></a></li></template></ul>
                        </div>
                        <p class="mc-report-muted" x-text="t.labels?.not_diagnosis"></p>
                    </section>
                </template>

                {{-- Patient report: everyday language and next-step guidance. --}}
                <template x-if="!isDoctor && conclusion && dossierClassification !== 'medi_facts'">
                    <div>
                        <section id="mc-report-input" class="mc-report-section mc-report-intake" x-show="result?.symptoms || firstPrompt">
                            <h3 x-text="reportLabel('result_symptoms_described', 'The symptoms you described')"></h3>
                            <p x-text="result?.symptoms || firstPrompt"></p>
                        </section>
                        <section id="mc-report-impression" class="mc-report-section mc-report-key" x-show="conclusion.assumed_condition?.name || conclusion.reassurance || conclusion.assumed_condition?.plain_explanation">
                            <h3 x-text="reportLabel('result_likely_condition', 'Possible explanation')"></h3>
                            <p x-show="conclusion.quality?.labels?.possibility" class="mc-report-muted" x-text="conclusion.quality?.labels?.possibility"></p>
                            <div class="mc-urgency-layout">
                                @include('partials.report-urgency-legend')
                                <div class="mc-impression-main">
                                    <div class="mc-impression-head">
                                        <h4 x-show="conclusion.assumed_condition?.name" x-text="reportSafeGeneratedText(conclusion.assumed_condition?.name)"></h4>
                                        @include('partials.report-urgency-badge')
                                    </div>
                                    <h5 class="mc-impression-meaning" x-show="conclusion.assumed_condition?.plain_explanation" x-text="reportLabel('report_impression_meaning','What this may mean')"></h5>
                                    <p x-show="conclusion.assumed_condition?.plain_explanation" x-text="reportSafeGeneratedText(conclusion.assumed_condition?.plain_explanation)"></p>
                                    <p x-show="conclusion.reassurance && conclusion.reassurance !== conclusion.assumed_condition?.plain_explanation" x-text="reportSafeGeneratedText(conclusion.reassurance)"></p>
                                </div>
                            </div>
                        </section>
                        <section id="mc-report-care" class="mc-report-section mc-report-urgent" x-show="conclusion.when_to_seek_care">
                            <h3 x-text="reportLabel('result_seek_care_title', 'When to seek medical care')"></h3>
                            <p x-text="reportSafeGeneratedText(conclusion.when_to_seek_care)"></p>
                        </section>
                        <section class="mc-report-section" x-show="conclusion.self_care?.length || conclusion.lifestyle?.length">
                            <h3 x-show="conclusion.self_care?.length" x-text="reportLabel('result_selfcare_title', 'What you can do')"></h3>
                            <p x-show="conclusion.quality?.labels?.recommendation" class="mc-report-muted" x-text="conclusion.quality?.labels?.recommendation"></p>
                            <ul class="mc-report-list" x-show="conclusion.self_care?.length">
                                <template x-for="(item, i) in (conclusion.self_care || [])" :key="i"><li x-text="reportSafeGeneratedText(item)"></li></template>
                            </ul>
                            <h3 x-show="conclusion.lifestyle?.length" class="mt-5" x-text="reportLabel('result_lifestyle_title', 'Everyday habits')"></h3>
                            <ul class="mc-report-list" x-show="conclusion.lifestyle?.length">
                                <template x-for="(item, i) in (conclusion.lifestyle || [])" :key="i"><li x-text="reportSafeGeneratedText(item)"></li></template>
                            </ul>
                        </section>
                        <section class="mc-report-section" x-show="conclusion.which_doctor || conclusion.what_to_ask_doctor?.length">
                            <h3 x-show="conclusion.which_doctor" x-text="reportLabel('result_should_see_title', 'Healthcare professional to consider')"></h3>
                            <p x-show="conclusion.which_doctor" x-text="reportSafeGeneratedText(conclusion.which_doctor)"></p>
                            <h3 class="mt-5" x-show="conclusion.what_to_ask_doctor?.length" x-text="reportLabel('result_what_to_ask_title', 'Questions to ask')"></h3>
                            <ol class="mc-report-list" x-show="conclusion.what_to_ask_doctor?.length">
                                <template x-for="(item, i) in (conclusion.what_to_ask_doctor || [])" :key="i"><li x-text="reportSafeGeneratedText(item)"></li></template>
                            </ol>
                        </section>
                    </div>
                </template>

                {{-- Clinician report: professional terminology, reviewable evidence, structured differential and workup. --}}
                <template x-if="isDoctor && conclusion && dossierClassification !== 'medi_facts'">
                    <div>
                        <section id="mc-report-summary" class="mc-report-section mc-report-key" x-show="conclusion.clinical_summary || conclusion.icd10">
                            <div class="mc-report-row">
                                <h3 x-text="reportLabel('result_summary_title', 'Clinical Summary')"></h3>
                                <p class="mc-report-muted" x-show="conclusion.icd10"><span x-text="reportLabel('report_clinical_code','ICD-10 (unverified)') + ': '"></span><span x-text="conclusion.icd10"></span></p>
                            </div>
                            <div class="mc-urgency-layout">
                                @include('partials.report-urgency-legend')
                                <div>
                                    @include('partials.report-urgency-badge')
                                    <p x-text="reportSafeGeneratedText(conclusion.clinical_summary)"></p>
                                </div>
                            </div>
                        </section>
                        <section class="mc-report-section" x-show="conclusion.red_flags?.length">
                            <div class="mc-report-urgent mc-report-critical">
                                <h3 x-text="reportLabel('result_redflags_title', 'Red flags')"></h3>
                                <ul class="mc-report-list"><template x-for="(item, i) in (conclusion.red_flags || [])" :key="i"><li x-text="reportSafeGeneratedText(item)"></li></template></ul>
                            </div>
                        </section>
                        <section id="mc-report-differential" class="mc-report-section" x-show="conclusion.differential?.length">
                            <h3 x-text="reportLabel('result_differential_title', 'Differential diagnosis')"></h3>
                            <p class="mc-report-muted mb-3" x-text="reportLabel('result_differential_desc', 'Possible differentials based on reported information')"></p>
                            <ul class="mc-report-differential">
                                <template x-for="(cond, i) in (conclusion.differential || [])" :key="i">
                                    <li>
                                        <div class="mc-report-row"><h4 x-text="reportSafeGeneratedText(cond.name)"></h4><span class="mc-report-muted font-semibold" x-text="likelihoodLabel(cond.likelihood)"></span></div>
                                        <p x-text="reportSafeGeneratedText(cond.rationale)"></p>
                                    </li>
                                </template>
                            </ul>
                        </section>
                        <section id="mc-report-workup" class="mc-report-section" x-show="conclusion.workup?.length">
                            <h3 x-text="reportLabel('mc_workup', 'Diagnostic workup')"></h3>
                            <ul class="mc-report-list"><template x-for="(item, i) in (conclusion.workup || [])" :key="i"><li x-text="reportSafeGeneratedText(item)"></li></template></ul>
                        </section>
                        <section class="mc-report-section" x-show="conclusion.management?.length">
                            <h3 x-text="reportLabel('result_management_title', 'Management considerations')"></h3>
                            <ul class="mc-report-list"><template x-for="(item, i) in (conclusion.management || [])" :key="i"><li x-text="reportSafeGeneratedText(item)"></li></template></ul>
                        </section>
                        <section class="mc-report-section" x-show="conclusion.drugs?.length || conclusion.medication_safety?.notice">
                            <h3 x-text="reportLabel('result_regimen_title', 'Pharmacologic considerations')"></h3>
                            <p class="mc-report-muted mb-3" x-text="conclusion.medication_safety?.notice || reportLabel('report_medication_safety_notice', 'Medication selection and dosing require professional verification. This report does not provide a prescription.')"></p>
                            <ol class="mc-drug-list">
                                <template x-for="(d, i) in (conclusion.drugs || [])" :key="i">
                                    <li>
                                        <span class="mc-drug-index" aria-hidden="true" x-text="String(i+1).padStart(2,'0')"></span>
                                        <div class="min-w-0">
                                            <h4 x-text="reportSafeGeneratedText(d.name || d.generic)"></h4>
                                            <p class="mc-report-muted" x-show="d.generic || d.drug_class" x-text="reportSafeGeneratedText([d.generic !== d.name ? d.generic : '', d.drug_class].filter(Boolean).join(' · '))"></p>
                                            <p class="!text-xs !mt-1" :class="d.db_found ? '!text-teal-800' : '!text-amber-800'" x-text="d.db_found ? reportLabel('report_catalog_match', 'Catalog match, not clinically verified') : reportLabel('report_ai_reference', 'Unverified AI reference')"></p>
                                        </div>
                                        <button type="button" class="mc-drug-action" @click="openDrugDrawer(d, i)">
                                            <span x-text="reportLabel('report_details', 'View reference details')"></span>
                                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M8 10l4 4 4-4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                        </button>
                                    </li>
                                </template>
                            </ol>
                        </section>
                        <section class="mc-report-section" x-show="conclusion.interactions?.length">
                            <h3 x-text="reportLabel('result_interactions_title', 'Drug interactions')"></h3>
                            <ul class="mc-report-differential">
                                <template x-for="(item, i) in (conclusion.interactions || [])" :key="i">
                                    <li>
                                        <div class="mc-report-row"><h4 x-text="[item.drug_a,item.drug_b].filter(Boolean).join(' + ')"></h4><span class="mc-report-muted font-semibold" x-text="severityLabel(item.severity)"></span></div>
                                        <p x-text="reportSafeGeneratedText(item.effect)"></p>
                                        <p x-show="item.management"><strong x-text="reportLabel('report_interaction_management', 'Management') + ': '"></strong><span x-text="reportSafeGeneratedText(item.management)"></span></p>
                                    </li>
                                </template>
                            </ul>
                        </section>
                    </div>
                </template>

                {{-- Standalone MediFacts is an educational answer, not a screening report. --}}
                <template x-if="dossierClassification === 'medi_facts' && factsData?.medical_facts_payload">
                    <div>
                        <section class="mc-facts-question" x-show="result?.symptoms || firstPrompt">
                            <h3 class="mc-facts-kicker" x-text="reportLabel('facts_question','Your question')"></h3>
                            <p x-text="result?.symptoms || firstPrompt"></p>
                        </section>
                        <section class="mc-facts-answer">
                            <p class="mc-facts-kicker">MediFacts</p>
                            <h3 class="mc-facts-topic" x-text="factsBrief().title"></h3>
                            <h4 class="mc-facts-kicker" x-text="reportLabel('facts_answer','The short answer')"></h4>
                            <p class="mc-facts-direct" x-text="factsBrief().answer || reportLabel('report_unavailable','Not available')"></p>
                        </section>
                        <section class="mc-facts-points" x-show="factsBrief().points.length">
                            <h3 x-text="reportLabel('facts_key_points','Key facts')"></h3>
                            <ol>
                                <template x-for="(point,i) in factsBrief().points" :key="i">
                                    <li><span class="mc-facts-num" aria-hidden="true" x-text="String(i+1).padStart(2,'0')"></span><div>
                                        <h4 x-show="point.heading" x-text="point.heading"></h4><p x-text="point.content"></p>
                                    </div></li>
                                </template>
                            </ol>
                        </section>
                        <p x-show="factsBrief().disclaimer" class="text-sm text-slate-600 leading-relaxed mt-3" x-text="factsBrief().disclaimer"></p>
                    </div>
                </template>
                {{-- In MediCombo retain the factual reference within the existing clinical document. --}}
                <template x-if="dossierClassification !== 'medi_facts' && factsData?.medical_facts_payload">
                    <section class="mc-report-section">
                        <h3 x-text="reportLabel(dossierClassification === 'medi_facts' ? 'mc_facts_badge' : 'mc_facts_brief','Medical reference information')"></h3>
                        <h4 x-show="factsData.summary_title" x-text="factsData.summary_title"></h4>
                        <p x-text="reportSafeGeneratedText(factsData.medical_facts_payload.core_explanation)"></p>
                        <template x-for="(kp, i) in (factsData.medical_facts_payload.key_points || [])" :key="i">
                            <div class="mt-4"><h4 x-text="reportSafeGeneratedText(kp.heading)"></h4><p x-text="reportSafeGeneratedText(kp.content)"></p></div>
                        </template>
                        <div x-show="factsData.detected_entities?.medications?.length">
                            <h4 x-text="reportLabel('report_medication', 'Medication')"></h4>
                            <p x-text="(factsData.detected_entities?.medications || []).join(', ')"></p>
                        </div>
                        <div x-show="factsData.detected_entities?.symptoms?.length">
                            <h4 x-text="reportLabel('result_symptoms_described', 'Reported symptoms')"></h4>
                            <p x-text="(factsData.detected_entities?.symptoms || []).join(', ')"></p>
                        </div>
                    </section>
                </template>
                <template x-if="dossierClassification === 'medi_facts' && !isDoctor && factsData?.conclusions?.patient_mode && (factsData.conclusions.patient_mode.explanation !== factsData.medical_facts_payload?.core_explanation || factsData.conclusions.patient_mode.self_care_tips?.length || factsData.conclusions.patient_mode.recommended_specialist)">
                    <section class="mc-report-section">
                        <h3 x-text="reportLabel('facts_more_context', 'Further context')"></h3>
                        <p x-show="factsData.conclusions.patient_mode.explanation && factsData.conclusions.patient_mode.explanation !== factsData.medical_facts_payload?.core_explanation" x-text="reportSafeGeneratedText(factsData.conclusions.patient_mode.explanation)"></p>
                        <h4 x-show="factsData.conclusions.patient_mode.self_care_tips?.length" x-text="reportLabel('mc_self_care_header', 'Self-care steps')"></h4>
                        <ul class="mc-report-list" x-show="factsData.conclusions.patient_mode.self_care_tips?.length">
                            <template x-for="(tip, i) in (factsData.conclusions.patient_mode.self_care_tips || [])" :key="i"><li x-text="reportSafeGeneratedText(tip)"></li></template>
                        </ul>
                        <p x-show="factsData.conclusions.patient_mode.recommended_specialist"><strong x-text="reportLabel('mc_recommended_doctor', 'Recommended clinician:') + ' '"></strong><span x-text="reportSafeGeneratedText(factsData.conclusions.patient_mode.recommended_specialist)"></span></p>
                    </section>
                </template>
                <template x-if="dossierClassification === 'medi_facts' && isDoctor && factsData?.conclusions?.clinician_mode">
                    <section class="mc-report-section">
                        <h3 x-show="factsData.conclusions.clinician_mode.differential_diagnoses?.length" x-text="reportLabel('result_differential_title', 'Differential diagnosis')"></h3>
                        <ul class="mc-report-differential">
                            <template x-for="(dd,i) in (factsData.conclusions.clinician_mode.differential_diagnoses || [])" :key="i">
                                <li><div class="mc-report-row"><h4 x-text="reportSafeGeneratedText(dd.disease)"></h4><span class="mc-report-muted" x-text="likelihoodLabel(dd.likelihood)"></span></div><p x-show="dd.icd_10" class="mc-report-muted"><span x-text="reportLabel('report_clinical_code','ICD-10 (unverified)') + ': '"></span><span x-text="dd.icd_10"></span></p></li>
                            </template>
                        </ul>
                        <h3 x-show="factsData.conclusions.clinician_mode.pathophysiology" x-text="reportLabel('mc_pathophysiology', 'Pathophysiology')"></h3>
                        <p x-show="factsData.conclusions.clinician_mode.pathophysiology" x-text="reportSafeGeneratedText(factsData.conclusions.clinician_mode.pathophysiology)"></p>
                        <h3 x-show="factsData.conclusions.clinician_mode.recommended_workup?.length" class="mt-5" x-text="reportLabel('mc_workup', 'Recommended workup')"></h3>
                        <ul class="mc-report-list"><template x-for="(wu,i) in (factsData.conclusions.clinician_mode.recommended_workup || [])" :key="i"><li x-text="reportSafeGeneratedText(wu)"></li></template></ul>
                        <h3 x-show="normalizedFactsDrugConsiderations.length" class="mt-5" x-text="reportLabel('mc_drug_regimen', 'Drug considerations')"></h3>
                        <ul class="mc-report-list"><template x-for="(dr,i) in normalizedFactsDrugConsiderations" :key="i"><li x-text="reportSafeGeneratedText(dr)"></li></template></ul>
                    </section>
                </template>
                {{-- Detailed evidence and limitations remain visible, immediately before the transcript. --}}
                <div class="mc-report-evidence">
                    <template x-if="dossierClassification !== 'medi_facts'">
                        <div>@include('partials.report-evidence-panel', ['expr' => 'conclusion?.evidence'])</div>
                    </template>
                    <template x-if="dossierClassification === 'medi_facts' && factsSources().length">
                        <section class="mc-report-section">
                            <h3 x-text="reportLabel('facts_share_sources','Matching source passages')"></h3>
                            <ul class="mc-report-differential">
                                <template x-for="src in factsSources()" :key="src.url">
                                    <li><a :href="src.url" target="_blank" rel="noopener noreferrer" class="mc-report-link" x-text="src.title"></a>
                                        <p class="mc-report-muted" x-text="[src.publisher,src.date].filter(Boolean).join(' · ')"></p>
                                    </li>
                                </template>
                            </ul>
                        </section>
                    </template>
                    @include('partials.quality-card', ['expr' => 'conclusion?.quality && (conclusion.quality.notices?.length || conclusion.quality.limits?.length) ? conclusion.quality : null'])
                </div>

                <section class="mc-report-section mc-report-transcript" x-show="dossierClassification !== 'medi_facts' && (result?.symptoms || result?.qa?.length || result?.patient_context)">
                    <button type="button" @click="showResultTranscript = !showResultTranscript" :aria-expanded="showResultTranscript.toString()" class="mc-report-button">
                        <span x-text="reportLabel('dossier_transcript_toggle','Consultation input and screening transcript')"></span>
                        <span class="float-end" x-text="showResultTranscript ? '−' : '+'" aria-hidden="true"></span>
                    </button>
                    <div x-show="showResultTranscript" x-cloak class="pt-4">
                        <p x-show="result?.symptoms" x-text="result?.symptoms"></p>
                        <dl x-show="result?.patient_context">
                            <dt x-show="result?.patient_context?.patient_identity?.subject" x-text="reportLabel('report_patient_context','Patient')"></dt>
                            <dd x-show="result?.patient_context?.patient_identity?.subject" x-text="reportPatientSubject(result?.patient_context?.patient_identity?.subject)"></dd>
                            <dt x-show="result?.patient_context?.allergies_status === 'none_known' || result?.patient_context?.allergies?.length" x-text="reportLabel('report_allergy','Allergy')"></dt>
                            <dd x-show="result?.patient_context?.allergies_status === 'none_known'" x-text="reportLabel('report_allergy_none','No known allergies reported')"></dd>
                            <template x-for="(al,i) in (result?.patient_context?.allergies || [])" :key="i"><dd x-text="al.allergen || al.name"></dd></template>
                            <dt x-show="result?.patient_context?.medications?.length" x-text="reportLabel('report_medication','Medication')"></dt>
                            <template x-for="(med,i) in (result?.patient_context?.medications || [])" :key="i"><dd x-text="[med.name, med.dose].filter(Boolean).join(' ')"></dd></template>
                        </dl>
                        <dl x-show="result?.qa?.length">
                            <template x-for="(pair,i) in (result?.qa || [])" :key="i"><div><dt x-text="pair.question"></dt><dd x-text="pair.answer"></dd></div></template>
                        </dl>
                    </div>
                </section>

                <footer class="mc-report-footer">
                    <span class="mc-report-logo"><img src="{{ asset('images/icon.png') }}" alt="Pharmasis" /></span>
                    <div>
                        <p><strong x-text="dossierClassification === 'medi_facts' ? 'Pharmasis MediFacts' : dossierClassification === 'medi_combo' ? 'Pharmasis MediCombo' : 'Pharmasis MediCheck'"></strong> · <a href="https://pharmasis.biz.id/" class="mc-report-link">pharmasis.biz.id</a></p>
                        <p x-text="dossierClassification === 'medi_facts' ? reportLabel('facts_explore','Explore medical information at Pharmasis') : reportLabel('result_disclaimer','Educational information only. Always consult a healthcare professional.')"></p>
                        <p x-show="conclusion?.disclaimer && conclusion.disclaimer !== reportLabel('result_disclaimer','Educational information only. Always consult a healthcare professional.')" x-text="reportSafeGeneratedText(conclusion?.disclaimer)"></p>
                    </div>
                </footer>
            </article>
            <p x-show="reportExportError" x-cloak role="status" class="mc-report-error" x-text="reportExportError"></p>
            <div id="ceksehat-actions" class="mc-report-actions">
                <button type="button" @click="copyResult()" class="mc-report-button"><svg class="mc-report-action-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect width="11" height="13" x="9" y="8" rx="2"/><path d="M15 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h4"/></svg><span x-text="copyFeedback || reportLabel('result_btn_copy','Copy Report')"></span></button>
                <button type="button" @click="dossierClassification === 'medi_facts' && !isDoctor ? prepareFactsShare() : shareResult()" class="mc-report-button" :class="{'mc-facts-share-btn':dossierClassification === 'medi_facts' && !isDoctor}"><svg class="mc-report-action-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.7 10.5 6.6-4M8.7 13.5l6.6 4"/></svg><span x-text="dossierClassification === 'medi_facts' && !isDoctor ? reportLabel('facts_share_preview','Share MediFacts') : reportLabel('result_btn_share','Share')"></span></button>
                <button type="button" @click="savePdf()" class="mc-report-button mc-report-primary"><svg class="mc-report-action-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v12m-4-4 4 4 4-4M5 16v3a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3"/></svg><span x-text="reportLabel('result_btn_save_pdf','Save PDF')"></span></button>
                <button type="button" @click="startFreshAssessment()" class="mc-report-button"><svg class="mc-report-action-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 11a8 8 0 1 0-2.3 5.7M20 4v7h-7"/></svg><span x-text="reportLabel('result_btn_start_over','Start over')"></span></button>
            </div>

            <img id="mc-facts-share-emblem" src="{{ 'data:image/png;base64,' . base64_encode(file_get_contents(public_path('images/pharmasis-emblem-share.png'))) }}" alt="" hidden aria-hidden="true">
            <div x-show="factsShareOpen" x-cloak class="mc-facts-share-overlay" @click.self="closeFactsShare()" @keydown.escape.window="if (factsShareOpen) closeFactsShare()">
                <section role="dialog" aria-modal="true" aria-labelledby="mc-facts-share-title" class="mc-facts-share-modal" :dir="reportLocale() === 'ar' ? 'rtl' : 'ltr'">
                    <header><h3 id="mc-facts-share-title" x-text="reportLabel('facts_share_preview','Share MediFacts')"></h3>
                        <button type="button" @click="closeFactsShare()" :aria-label="reportLabel('report_close_details','Close details')" class="mc-report-button"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg></button>
                    </header>
                    <p class="text-xs text-slate-700 leading-relaxed mt-2" x-text="reportLabel('facts_share_privacy','Review the image before sharing. Your original consultation input is not included.')"></p>
                    <p x-show="factsShareBusy" role="status" class="text-sm py-4" x-text="reportLabel('report_perspective_switching','Preparing preview…')"></p>
                    <p x-show="factsShareError" role="alert" class="mc-report-error" x-text="factsShareError"></p>
                    <img x-show="factsShareUrl" :src="factsShareUrl || null" class="mc-share-preview-image" :alt="reportLabel('facts_share_preview','Share MediFacts')">
                    <div class="mc-share-actions">
                        <button type="button" class="mc-report-button" @click="downloadFactsShareImage()" :disabled="!factsShareUrl">
                            <svg class="mc-report-action-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m-4-4 4 4 4-4M5 16v3a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-3"/></svg>
                            <span x-text="reportLabel('facts_image_save','Save image')"></span>
                        </button>
                        <button type="button" class="mc-report-button mc-facts-share-btn" @click="sendFactsShareImage()" :disabled="!factsShareUrl">
                            <svg class="mc-report-action-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V3m-4 4 4-4 4 4M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></svg>
                            <span x-text="reportLabel('facts_image_share','Share image')"></span>
                        </button>
                    </div>
                    <p x-show="factsShareStatus" x-cloak role="status" class="text-xs mt-2 leading-relaxed text-slate-700" x-text="factsShareStatus"></p>
                    <div x-show="factsShareUrl" class="mt-4 border-t border-teal-100 pt-3">
                        <p class="text-xs font-semibold text-slate-700 mb-2" x-text="reportLabel('facts_share_platforms','Other platforms')"></p>
                        <div class="mc-share-platforms" role="group" :aria-label="reportLabel('facts_share_platforms','Other platforms')">
                            @foreach ([
                                'whatsapp'=>['WhatsApp','#128c52'],'instagram'=>['Instagram','#c13584'],
                                'x'=>['X','#151515'],'threads'=>['Threads','#181818'],
                                'facebook'=>['Facebook','#0866ff'],'linkedin'=>['LinkedIn','#0a66c2'],
                                'telegram'=>['Telegram','#229ed9'],'pinterest'=>['Pinterest','#bd081c'],
                                'reddit'=>['Reddit','#ff4500'],'tiktok'=>['TikTok','#161616']
                            ] as $platform => [$name,$color])
                                <button type="button" @click="openFactsSharePlatform('{{ $platform }}')" class="mc-platform-button" :disabled="!factsShareUrl"
                                    title="{{ $name }}" aria-label="{{ $name }}" style="--platform-color:{{ $color }}">
                                    @include('partials.facts-share-platform-icon', ['platform' => $platform])
                                </button>
                            @endforeach
                        </div>
                        <p class="text-xs leading-relaxed text-slate-600 mt-2" x-text="reportLabel('facts_share_platform_help','Share via your device menu, or save the image and attach it yourself.')"></p>
                    </div>
                </section>
            </div>

            {{-- Facility search is separate from the clinical document, not a clinical recommendation. --}}
            <template x-if="phase === 'result' && (conclusion || dossierClassification === 'medi_facts')">
                <div id="mc-faskes">
                    @include('partials.facility-finder', [
                        'mode' => 'medicore',
                        'categoryExpr' => 'recommendedFacilityCategory',
                        'contextReasonExpr' => 'recommendedFacilityReason',
                        'numberExpr' => 'reportEmergencyContact()?.number || null',
                        'prefetchExpr' => 'prefetchedFacilities',
                        'prefetchPromiseExpr' => '_facilityPrefetchPromise',
                    ])
                </div>
            </template>
        </div>

        {{-- ══════════════ BOTTOM-SHEET DRAWER (enriched drug detail) ══════════════ --}}
        <div x-show="drawerOpen" x-cloak x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-[110] flex items-end sm:items-center justify-center"
            style="background: rgba(11,31,36,0.5); backdrop-filter: blur(4px);" @click.self="closeDrawer()"
            @keydown.escape.window="if (drawerOpen) closeDrawer()">
            <div role="dialog" aria-modal="true" :aria-label="drawerTitle"
                class="bg-white w-full sm:max-w-lg sm:rounded-3xl rounded-t-3xl max-h-[85vh] overflow-y-auto shadow-2xl"
                x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="translate-y-full sm:translate-y-4 sm:scale-95 opacity-0"
                x-transition:enter-end="translate-y-0 sm:scale-100 opacity-100"
                x-transition:leave="transition ease-in duration-200"
                x-transition:leave-start="translate-y-0 opacity-100"
                x-transition:leave-end="translate-y-full opacity-0">
                <div class="sticky top-0 bg-white pt-3 pb-3 px-6 border-b border-slate-100 z-10">
                    <div class="w-10 h-1.5 rounded-full bg-slate-200 mx-auto mb-3 sm:hidden"></div>
                    <div class="flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="text-xl font-bold text-ink-900 truncate" x-text="drawerTitle"></h3>
                            <p x-show="drawerData?.__drug?.generic" class="text-xs text-slate-500"
                                x-text="drawerData?.__drug?.generic"></p>
                        </div>
                        <button @click="closeDrawer()" :aria-label="reportLabel('report_close_details','Close details')"
                            class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center flex-shrink-0 transition-colors">
                            <svg class="w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="mc-drug-drawer px-6 py-4 text-start" :dir="reportLocale() === 'ar' ? 'rtl' : 'ltr'">
                    <div x-show="(conclusion?.drugs || []).length > 1" class="mb-4">
                        <label for="mc-drug-choice" class="block text-xs font-semibold text-teal-800 mb-1.5" x-text="reportLabel('result_regimen_title','Pharmacologic considerations')"></label>
                        <select id="mc-drug-choice" class="mc-drug-select" :value="drawerDrugIndex" @change="selectDrawerDrug($event.target.value)">
                            <template x-for="(drug, i) in (conclusion?.drugs || [])" :key="i">
                                <option :value="i" :selected="i === drawerDrugIndex" x-text="String(i+1).padStart(2,'0') + ' · ' + reportSafeGeneratedText(drug.name || drug.generic)"></option>
                            </template>
                        </select>
                    </div>
                    <template x-if="drawerData?.__drug">
                        <div class="mb-3 space-y-1">
                            <p class="text-xs font-semibold" :class="drawerData.__drug.db_found ? 'text-teal-800' : 'text-amber-800'" x-text="drawerData.__drug.db_found ? reportLabel('report_catalog_match','Catalog match, not clinically verified') : reportLabel('report_ai_reference','Unverified AI reference')"></p>
                            <p class="text-sm text-slate-700" x-show="drawerData.__drug.drug_class"><strong x-text="reportLabel('report_drug_class','Drug class') + ': '"></strong><span x-text="drawerData.__drug.drug_class"></span></p>
                        </div>
                    </template>
                    <p class="text-xs leading-relaxed text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 mb-4" x-text="reportLabel('report_medication_safety_notice', 'Medication selection and dosing require professional verification. This report does not provide a prescription.')"></p>
                    <div x-show="drawerData?.mechanism" class="mc-drug-field">
                        <h4 x-text="reportLabel('report_mechanism','Mechanism of action')"></h4>
                        <p x-text="reportSafeGeneratedText(drawerData?.mechanism)"></p>
                    </div>
                    <div x-show="drawerData?.side_effects?.length" class="mc-drug-field mc-drug-caution">
                        <h4 x-text="reportLabel('report_sideeffects','Side effects')"></h4>
                        <ul><template x-for="(se,i) in (drawerData?.side_effects || [])" :key="i"><li x-text="reportSafeGeneratedText(se)"></li></template></ul>
                    </div>
                    <div x-show="drawerData?.contraindications?.length" class="mc-drug-field mc-drug-critical">
                        <h4 x-text="reportLabel('report_contraindications','Contraindications')"></h4>
                        <ul><template x-for="(ci,i) in (drawerData?.contraindications || [])" :key="i"><li x-text="reportSafeGeneratedText(ci)"></li></template></ul>
                    </div>
                    <div x-show="drawerData?.interactions?.length" class="mc-drug-field mc-drug-critical">
                        <h4 x-text="reportLabel('result_interactions_title','Drug interactions')"></h4>
                        <ul><template x-for="(it,i) in (drawerData?.interactions || [])" :key="i">
                            <li><strong x-text="[it.drug_a,it.drug_b].filter(Boolean).join(' + ') + ' · ' + severityLabel(it.severity)"></strong><p x-text="reportSafeGeneratedText(it.effect)"></p><p x-show="it.management"><strong x-text="reportLabel('report_interaction_management','Management') + ': '"></strong><span x-text="reportSafeGeneratedText(it.management)"></span></p></li>
                        </template></ul>
                    </div>
                    <div x-show="drawerData?.__drug?.db_url" class="mc-drug-field">
                        <a :href="drawerData?.__drug?.db_url" target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 text-sm font-semibold text-teal-800 bg-teal-50 border border-teal-100 px-3 py-2 rounded-lg hover:bg-teal-100 transition-colors">
                            <span x-text="reportLabel('report_full_medicine','View full medicine page')"></span>
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>{{-- /drawer --}}

        {{-- ══════════════ KIOSK POPUP ══════════════ --}}
        <div x-show="showKioskPopup" x-cloak x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0" class="fixed inset-0 z-[100] flex items-center justify-center p-4"
            style="background: rgba(11,31,36,0.45); backdrop-filter: blur(6px);">
            <div class="glass-card rounded-2xl w-full max-w-sm p-6 text-center"
                x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 scale-90"
                x-transition:enter-end="opacity-100 scale-100">
                <div class="relative w-20 h-20 mx-auto mb-4">
                    <svg class="w-20 h-20 -rotate-90" viewBox="0 0 100 100">
                        <circle cx="50" cy="50" r="44" fill="none" stroke="#e2f0f0" stroke-width="8" />
                        <circle cx="50" cy="50" r="44" fill="none" stroke="#3EAEB1" stroke-width="8"
                            stroke-linecap="round" :stroke-dasharray="276.46"
                            :stroke-dashoffset="276.46 - (276.46 * kioskCountdown / kioskDuration)"
                            style="transition: stroke-dashoffset 1s linear;" />
                    </svg>
                    <div class="absolute inset-0 flex items-center justify-center">
                        <span class="text-2xl font-bold text-primary" x-text="kioskCountdown"></span>
                    </div>
                </div>
                <h3 class="text-lg font-bold text-ink-900 mb-1" data-i18n="kiosk_title">Finished reading?</h3>
                <p class="text-sm text-ink-500 mb-5 leading-relaxed">
                    <span
                        x-text="(window.PharmasisI18n ? window.PharmasisI18n.t('kiosk_desc').replace('{0}', kioskCountdown) : `This page will reset automatically in ${kioskCountdown} seconds so it\'s ready for the next person.`)"></span>
                </p>
                <div class="flex gap-3">
                    <button @click="snoozeKiosk()"
                        class="flex-1 px-4 py-3 rounded-full text-sm font-bold bg-slate-100 text-slate-700 hover:bg-slate-200 transition-colors"
                        data-i18n="kiosk_wait">Wait</button>
                    <button @click="resetKiosk()"
                        class="flex-1 px-4 py-3 rounded-full text-sm font-bold text-white transition-all"
                        style="background: linear-gradient(135deg,#3EAEB1,#2d8a8d); box-shadow: 0 4px 16px rgba(62,174,177,0.35);"
                        data-i18n="kiosk_done">Done</button>
                </div>
                <p class="text-[10px] text-ink-400 mt-4" data-i18n="kiosk_hint">"Wait" adds 1 more minute · "Done"
                    starts over right away</p>
            </div>
        </div>{{-- /kiosk --}}

    </section>{{-- /medicheck-output-page --}}

</div>{{-- /ceksehat-root --}}