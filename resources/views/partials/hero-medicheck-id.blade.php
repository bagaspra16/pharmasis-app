{{-- HERO — MediCheck AI · Screening Further-Question Flow --}}
<div x-data="mediCheckHeroId()" x-init="init()" id="ceksehat-root">
    <style>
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
        :class="phase === 'emergency' ? 'items-start' : 'items-center'"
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
        <div class="absolute inset-0 z-0 opacity-50 pointer-events-none transition-opacity duration-300"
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
        <div class="relative z-10 max-w-5xl mx-auto px-4 text-center w-full"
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
            <div x-show="phase === 'intake' && !screening" x-transition:enter="transition ease-out duration-300"
                x-transition:enter-start="opacity-0 translate-y-2" x-transition:enter-end="opacity-100 translate-y-0"
                class="w-full max-w-2xl mx-auto flex flex-col items-center mt-2 mb-6 relative z-20">

                {{-- Tabs --}}
                <div class="inline-flex flex-wrap justify-center p-1.5 rounded-3xl md:rounded-full mb-4"
                    style="background: rgba(255,255,255,0.72); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.9); box-shadow: 0 4px 20px rgba(62,174,177,0.12), 0 1px 0 rgba(255,255,255,0.9) inset;">
                    <button @click="activeTab = 'text'"
                        :class="activeTab === 'text' ? 'text-white shadow-lg' : 'text-slate-500 hover:text-slate-700 hover:bg-white/60'"
                        :style="activeTab === 'text' ? 'background: linear-gradient(135deg,#0d9488,#0f766e); box-shadow: 0 4px 12px rgba(13,148,136,0.4);' : ''"
                        class="px-5 py-2 rounded-full text-xs font-semibold transition-all duration-300 flex items-center gap-1.5">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        <span data-i18n="hero_tab_type">Type</span>
                    </button>
                    <button @click="activeTab = 'voice'"
                        :class="activeTab === 'voice' ? 'text-white shadow-lg' : 'text-slate-500 hover:text-slate-700 hover:bg-white/60'"
                        :style="activeTab === 'voice' ? 'background: linear-gradient(135deg,#3EAEB1,#2d8a8d); box-shadow: 0 4px 12px rgba(62,174,177,0.4);' : ''"
                        class="px-5 py-2 rounded-full text-xs font-semibold transition-all duration-300 flex items-center gap-1.5">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 1a3 3 0 00-3 3v8a3 3 0 006 0V4a3 3 0 00-3-3z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 10v2a7 7 0 01-14 0v-2" />
                        </svg>
                        <span data-i18n="hero_tab_voice">Voice</span>
                    </button>
                    <button @click="activeTab = 'search'"
                        :class="activeTab === 'search' ? 'text-white shadow-lg' : 'text-slate-500 hover:text-slate-700 hover:bg-white/60'"
                        :style="activeTab === 'search' ? 'background: linear-gradient(135deg,#3EAEB1,#61BACA); box-shadow: 0 4px 12px rgba(62,174,177,0.4);' : ''"
                        class="px-5 py-2 rounded-full text-xs font-semibold transition-all duration-300 flex items-center gap-1.5">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                        <span data-i18n="hero_tab_search">Search Medicine</span>
                    </button>
                </div>

                {{-- Input Area --}}
                <div class="relative w-full min-h-[14rem] flex justify-center">

                    {{-- 1. Voice --}}
                    <div x-show="activeTab === 'voice'" x-transition:enter="transition ease-out duration-300 delay-100"
                        x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95"
                        class="absolute inset-0 flex flex-col items-center justify-start">

                        <button @click="toggleRecording()" :disabled="transcribing || screening"
                            :class="recording ? 'bg-red-500 shadow-red-400/40 scale-110' : 'bg-primary shadow-primary/40 hover:scale-105'"
                            class="relative w-24 h-24 sm:w-28 sm:h-28 rounded-full text-white shadow-xl transition-all duration-300 flex items-center justify-center group focus:outline-none disabled:opacity-75">
                            <template x-if="recording">
                                <div>
                                    <span class="absolute inset-0 rounded-full bg-red-400/30 animate-ping"></span>
                                    <span class="absolute -inset-3 rounded-full bg-red-400/15 animate-pulse"></span>
                                </div>
                            </template>
                            <svg x-show="!recording && !transcribing" class="w-10 h-10 sm:w-12 sm:h-12 drop-shadow-md"
                                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M12 1a3 3 0 00-3 3v8a3 3 0 006 0V4a3 3 0 00-3-3z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8"
                                    d="M19 10v2a7 7 0 01-14 0v-2" />
                                <line x1="12" y1="19" x2="12" y2="23" stroke-width="1.8" stroke-linecap="round" />
                                <line x1="8" y1="23" x2="16" y2="23" stroke-width="1.8" stroke-linecap="round" />
                            </svg>
                            <svg x-show="recording" x-cloak class="w-10 h-10 sm:w-12 sm:h-12 drop-shadow-md"
                                fill="currentColor" viewBox="0 0 24 24">
                                <rect x="6" y="6" width="12" height="12" rx="2" />
                            </svg>
                            <svg x-show="transcribing" x-cloak class="w-10 h-10 sm:w-12 sm:h-12 animate-spin"
                                fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4" />
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                            </svg>
                        </button>
                        <p class="text-xs text-slate-500 mt-4 font-medium"
                            x-text="recording ? intakeLabel('voice_recording_tap_stop', 'Recording: tap to stop') : (transcribing ? intakeLabel('intake_transcribing') : intakeLabel('voice_tap_to_speak', 'Tap to speak (any language)'))">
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
                                        data-i18n="voice_active_transcription">Voice transcription active</span>
                                </div>
                                <canvas x-ref="waveCanvas" width="320" height="48"
                                    class="w-full h-12 rounded-lg bg-slate-50/60"></canvas>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Text --}}
                    <div x-show="activeTab === 'text'" x-cloak
                        x-transition:enter="transition ease-out duration-300 delay-100"
                        x-transition:enter-start="opacity-0 translate-y-4"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 translate-y-4"
                        class="relative flex flex-col items-center px-2 sm:px-4 w-full max-w-2xl mx-auto">

                        {{-- Voice Transcription Review Gate Banner --}}
                        <div x-show="voiceReviewPending" x-cloak
                            class="w-full mb-3 rounded-2xl border-2 border-teal-400/80 bg-teal-50/95 px-4 py-3 text-left shadow-sm">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-xs font-bold text-teal-900 uppercase tracking-wider"
                                        data-i18n="voice_review_title">
                                        Review Voice Transcript Before Screening
                                    </p>
                                    <p class="text-xs text-teal-800 mt-0.5 leading-relaxed"
                                        data-i18n="voice_review_desc">
                                        Check and edit any misheard symptoms, medicines, doses, or who the patient is
                                        before we analyze.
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
                                        Urgent wording detected in the transcript. Please confirm that it accurately reflects
                                        current symptoms:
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
                                        <button type="button" @click="showProfilePanel = !showProfilePanel"
                                            :disabled="screening" :aria-expanded="showProfilePanel.toString()"
                                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-semibold border transition-all focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"
                                            :class="showProfilePanel || profileSummaryCount > 0 ? 'bg-teal-50 text-teal-800 border-teal-300' : 'bg-white/80 text-slate-500 border-slate-200 hover:border-teal-300'">
                                            <span data-i18n="intake_profile_btn">Patient Details</span>
                                            <span x-show="profileSummaryCount > 0"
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
                                            x-show="patientContext.medications.length">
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
                                            x-show="patientContext.allergies.length">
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
                                    @input="autoResizeTextarea(); persistDraft()"
                                    data-i18n-placeholder="hero_placeholder"
                                    placeholder="Describe your symptoms in detail... Example: I've had a dry cough and a 38°C fever since two days ago, along with a headache and fatigue."
                                    class="flex-1 bg-transparent text-slate-900 placeholder-slate-400/80 font-medium text-base px-5 py-4 rounded-3xl focus:outline-none focus:ring-0 resize-none border-none min-h-[120px] max-h-[280px] disabled:opacity-60 [&::-webkit-scrollbar]:w-2 [&::-webkit-scrollbar-track]:bg-white/10 [&::-webkit-scrollbar-track]:rounded-full [&::-webkit-scrollbar-thumb]:bg-white/60 [&::-webkit-scrollbar-thumb]:border-2 [&::-webkit-scrollbar-thumb]:border-white/85 [&::-webkit-scrollbar-thumb]:rounded-full hover:[&::-webkit-scrollbar-thumb]:bg-white/90"
                                    rows="3"></textarea>
                                <div
                                    class="flex items-center justify-between gap-3 pt-3 px-3 border-t border-slate-200/50 mt-1 flex-wrap">
                                    <span class="text-xs text-slate-400 hidden sm:inline flex-1 text-left"
                                        x-text="voiceReviewPending ? intakeLabel('voice_review_hint', 'Review your transcript above, then click Confirm & Start.') : intakeLabel('hero_hint', 'Describe your symptoms... Press Enter to start screening.')"></span>
                                    <button x-show="questions.length > 0 && !voiceReviewPending" type="button"
                                        @click="resumeQuestions()"
                                        class="px-3.5 py-2 rounded-full text-xs font-semibold bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors"
                                        data-i18n="intake_resume_questions">
                                        Return to Questions
                                    </button>
                                    <div data-botguard-inline x-ref="botguardInline" class="min-w-0 max-w-full ml-auto empty:hidden" style="flex:0 1 300px;"></div>
                                    <button x-show="voiceReviewPending" type="button" @click="confirmVoiceAndStart()"
                                        :disabled="screening || transcribing || securityChecking || !symptoms.trim()"
                                        class="ml-auto px-5 py-2.5 rounded-full text-xs font-bold text-white transition-all disabled:opacity-40 disabled:cursor-not-allowed hover:scale-105 flex items-center gap-2"
                                        style="background: linear-gradient(135deg,#0d9488,#0f766e); box-shadow: 0 4px 16px rgba(13,148,136,0.35);">
                                        <span data-i18n="voice_confirm_start">Confirm Transcript & Start</span>
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                                d="M5 12h14M12 5l7 7-7 7" />
                                        </svg>
                                    </button>
                                    <button x-show="!voiceReviewPending" @click="startScreening()"
                                        :disabled="screening || transcribing || securityChecking || !symptoms.trim()"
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
                        x-transition:enter="transition ease-out duration-300 delay-100"
                        x-transition:enter-start="opacity-0 translate-y-4"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-200"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 translate-y-4"
                        class="absolute inset-x-0 top-0 flex flex-col items-center px-4 w-full max-w-lg mx-auto"
                        x-data="heroSearchId()">
                        <div class="w-full max-w-2xl rounded-full p-2 relative z-30 flex items-center gap-2"
                            style="background: rgba(255,255,255,0.82); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.9); box-shadow: 0 4px 24px rgba(62,174,177,0.12), 0 1px 0 rgba(255,255,255,0.9) inset;">
                            <div class="flex-1 flex items-center px-4" @keydown.escape="open=false; results=[]"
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
                                class="flex-shrink-0 text-white font-bold text-sm px-6 py-3 rounded-full transition-all flex items-center justify-center"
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
                <div class="px-5 py-2.5 flex items-center justify-between border-t border-teal-100/60"
                    style="background:rgba(248,254,254,0.6);">
                    <span class="text-[10px] text-slate-400" data-i18n="concluding_wait">Processing clinical
                        evaluation...</span>
                    <button type="button" @click="cancelAndReset()"
                        class="text-[11px] font-semibold text-slate-500 hover:text-red-600 transition-colors px-3 py-1 rounded-full hover:bg-red-50">
                        <span x-text="(window.PharmasisI18n?.getLanguage() === 'id') ? 'Batalkan' : 'Cancel'"></span>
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
                <div class="flex items-center gap-3">
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider text-white"
                        :style="mcData?.classification === 'medi_facts' ? 'background:linear-gradient(135deg,#0d9488,#0f766e)' : 'background:linear-gradient(135deg,#7c3aed,#6d28d9)'">
                        <template x-if="mcData?.classification === 'medi_facts'"><span data-i18n="mc_facts_badge">Medical Facts</span></template>
                        <template x-if="mcData?.classification !== 'medi_facts'"><span data-i18n="mc_combo_badge">Facts + Screening</span></template>
                    </span>
                    <p class="text-sm font-semibold text-slate-700 flex-1 leading-tight" x-text="mcData?.summary_title">
                    </p>
                    <button type="button" @click="cancelAndReset()"
                        class="text-slate-400 hover:text-red-600 transition-colors flex-shrink-0"
                        title="Cancel & Start Over">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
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
                                <button type="button" @click="cancelAndReset()"
                                    class="text-[11px] font-semibold text-slate-500 hover:text-red-600 transition-colors px-3 py-1 rounded-full hover:bg-red-50">
                                    <span
                                        x-text="(window.PharmasisI18n?.getLanguage() === 'id') ? 'Batalkan' : 'Cancel'"></span>
                                </button>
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
                        @include('partials.facility-finder', ['mode' => 'medicore', 'category' => 'emergency', 'numberExpr' => 'mcData.triage.number', 'contextReasonExpr' => 'recommendedFacilityReason', 'prefetchExpr' => 'prefetchedFacilities', 'prefetchPromiseExpr' => '_facilityPrefetchPromise'])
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
                <div>
                    {{-- Raised Pharmasis Dossier Tab Ear --}}
                    <div class="flex items-end">
                        <div class="dossier-tab-ear active inline-flex items-center gap-2"
                            style="border-color: rgba(190,18,60,0.35);">
                            <span class="w-2 h-2 rounded-full bg-rose-700 flex-shrink-0"></span>
                            <span class="text-[10px] font-bold uppercase tracking-[0.14em] text-rose-800"
                                data-i18n="mc_emergency_detected">Critical Triage Alert</span>
                        </div>
                    </div>

                    {{-- Pharmasis Glassmorphic Clinical Dossier Sheet --}}
                    <section role="status" class="dossier-binder-sheet overflow-hidden"
                        style="border-color: rgba(190,18,60,0.28); box-shadow: 0 20px 48px rgba(15,23,42,0.08), 0 1px 0 rgba(255,255,255,0.95) inset;">
                        <div class="px-6 sm:px-8 pt-6 pb-5 border-b border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-5"
                            style="background: linear-gradient(135deg, rgba(255,241,242,0.55) 0%, rgba(255,255,255,0.92) 60%);">
                            <div class="min-w-0 flex-1">
                                <h3 class="font-display text-2xl sm:text-[1.85rem] text-ink-900 leading-tight tracking-tight"
                                    x-text="cleanEmergencyTitle"></h3>
                                <p x-show="firstPrompt || symptoms"
                                    class="mt-2 border-l-2 border-primary/50 pl-3 text-xs text-ink-500 italic line-clamp-2"
                                    x-text="firstPrompt || symptoms"></p>
                            </div>
                            <a :href="'tel:' + emergencyCallNumber"
                                class="inline-flex items-center justify-center gap-2.5 rounded-full px-6 py-3 text-sm font-bold text-white transition-all hover:scale-[1.02] active:scale-[0.98] flex-shrink-0"
                                style="background: linear-gradient(135deg, #9f1239 0%, #881337 100%); box-shadow: 0 8px 22px rgba(159,18,57,0.28), 0 1px 0 rgba(255,255,255,0.2) inset;">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                </svg>
                                <span class="font-mono tracking-tight"
                                    x-text="(window.PharmasisI18n ? window.PharmasisI18n.t('mc_emergency_call_119', 'Call Emergency Services') : 'Call Emergency Services') + ' · ' + emergencyCallNumber"></span>
                            </a>
                        </div>

                        <div class="px-6 sm:px-8 py-5 space-y-5">
                            <p class="text-sm sm:text-[15px] text-ink-800 leading-relaxed" x-text="cleanEmergencyMessage"></p>
                            <div x-show="(mcData?.emergency_alert?.actions || []).length">
                                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-ink-400 mb-2.5"
                                    x-text="(window.PharmasisI18n?.getLanguage() === 'id') ? 'Protokol Langkah Segera' : 'Immediate Action Protocol'"></p>
                                <ol class="divide-y divide-slate-100 border-y border-slate-100">
                                    <template x-for="(action, idx) in (mcData?.emergency_alert?.actions || [])" :key="action">
                                        <li class="py-3 flex items-baseline gap-3.5 text-sm text-ink-800">
                                            <span class="font-mono text-[11px] font-semibold text-rose-700 flex-shrink-0"
                                                x-text="String(idx + 1).padStart(2, '0')"></span>
                                            <span class="leading-relaxed" x-text="stripEmojis(action)"></span>
                                        </li>
                                    </template>
                                </ol>
                            </div>
                        </div>

                        <div class="px-6 sm:px-8 py-3.5 bg-slate-50/60 border-t border-slate-100">
                            <p class="text-[11px] text-ink-400 leading-relaxed" data-i18n="result_disclaimer">This report
                                is for educational purposes only. Always consult a healthcare professional.</p>
                        </div>
                    </section>
                </div>
                <template x-if="phase === 'emergency' && mcData && !mcData.triage">
                    <div>
                        @include('partials.facility-finder', ['mode' => 'medicore', 'category' => 'emergency', 'numberExpr' => 'emergencyCallNumber', 'contextReasonExpr' => 'recommendedFacilityReason', 'prefetchExpr' => 'prefetchedFacilities', 'prefetchPromiseExpr' => '_facilityPrefetchPromise'])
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



            {{-- Error with explicit Retry option --}}
            <div x-show="error" x-cloak role="alert" class="mt-4 bg-white border border-slate-200 text-slate-700 text-sm px-4 py-4 rounded-xl max-w-lg mx-auto text-left">
                <div class="flex items-start gap-3">
                    <svg aria-hidden="true" class="w-5 h-5 shrink-0 mt-0.5 text-teal-800" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="1.7" d="M12 11v5m0-8h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-slate-800" data-i18n="fallback_title">Unable to continue</p>
                        <p x-text="error" class="mt-1 leading-relaxed break-words"></p>
                        <button x-show="lastRetryFn" type="button" @click="retryLastAction()"
                            class="min-h-[44px] mt-1 rounded-lg text-teal-800 hover:underline font-semibold focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-700" data-i18n="fallback_retry">Try again</button>
                    </div>
                </div>
            </div>


            {{-- ══════════════ SCREENING PANEL: questions + concluding ══════════════ --}}
            <div id="screening-panel" x-show="phase === 'questions' || phase === 'concluding'" x-cloak
                class="mt-8 max-w-xl mx-auto text-left" x-transition:enter="transition ease-out duration-500"
                x-transition:enter-start="opacity-0 translate-y-4" x-transition:enter-end="opacity-100 translate-y-0">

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
                                <template x-if="q.is_role">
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
                            <button type="button" @click="cancelAndReset()"
                                class="text-[11px] font-semibold text-slate-500 hover:text-red-600 transition-colors px-3 py-1 rounded-full hover:bg-red-50">
                                <span
                                    x-text="(window.PharmasisI18n?.getLanguage() === 'id') ? 'Batalkan' : 'Cancel'"></span>
                            </button>
                        </div>

                    </div>{{-- /mc-concluding-card --}}

                    </div>{{-- /screening-panel --}}

                </div>{{-- /inner content div --}}
    </section>{{-- /ceksehat-section --}}


    {{-- ═══════════════════════════════════════════════════════════════════════ --}}
    {{-- ════════════════════ OUTPUT PAGE — CONCLUSION ══════════════════════════ --}}
    {{-- ═══════════════════════════════════════════════════════════════════════ --}}
    <section x-show="phase === 'result'" x-cloak id="medicheck-output-page"
        x-transition:enter="transition ease-out duration-700" x-transition:enter-start="opacity-0 translate-y-6"
        x-transition:enter-end="opacity-100 translate-y-0"
        class="relative min-h-screen pt-24 sm:pt-28 pb-24 border-t border-slate-200"
        style="background: linear-gradient(180deg, #F0FDF4 0%, #FFFFFF 15%, #F8FAFC 100%); outline: none;">

        {{-- ── Output Header Bar ── --}}
        <div class="max-w-5xl mx-auto px-4 pt-4 pb-2 flex items-center justify-between flex-wrap gap-3">
            <div class="flex items-center gap-2.5 flex-wrap">
                <a href="/" class="flex items-center gap-2 group">
                    <img src="/images/icon.png" alt="Pharmasis" class="w-8 h-8 rounded-xl object-contain"
                        style="box-shadow: 0 3px 10px rgba(13,148,136,0.25);" />
                    <div class="leading-tight">
                        <p class="text-sm font-bold text-slate-800 group-hover:text-primary transition-colors">Pharmasis
                        </p>
                        <p class="text-[10px] text-slate-400 font-medium">MediCheck AI</p>
                    </div>
                </a>
                <span class="w-px h-7 bg-slate-200 mx-1"></span>
                {{-- Switch perspective without repeating assessment --}}
                <div role="group" aria-label="Switch Report Perspective"
                    class="inline-flex items-center p-0.5 rounded-full bg-slate-100 border border-slate-200">
                    <button type="button" @click="switchPerspective('patient')"
                        :disabled="perspectiveSwitching || analyzing" :aria-pressed="(!isDoctor).toString()"
                        class="px-3 py-1 rounded-full text-[11px] font-semibold transition-all disabled:opacity-50"
                        :class="!isDoctor ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'"
                        data-i18n="result_report_health">Health Report</button>
                    <button type="button" @click="switchPerspective('doctor')"
                        :disabled="perspectiveSwitching || analyzing" :aria-pressed="(isDoctor).toString()"
                        class="px-3 py-1 rounded-full text-[11px] font-semibold transition-all disabled:opacity-50 flex items-center gap-1"
                        :class="isDoctor ? 'bg-slate-800 text-white shadow-sm' : 'text-slate-600 hover:text-slate-900'">
                        <span data-i18n="result_report_clinical">Clinical Report</span>
                    </button>
                </div>
                <span x-show="perspectiveSwitching" x-cloak
                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-teal-700">
                    <svg class="w-3.5 h-3.5 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                        </circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z">
                        </path>
                    </svg>
                    <span
                        x-text="(window.PharmasisI18n?.getLanguage() === 'id') ? 'Menyusun tampilan...' : 'Switching view...'"></span>
                </span>
            </div>
            <div class="flex items-center gap-2 flex-wrap">
                <span class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full"
                    :class="dossierClassification === 'medi_facts' ? 'bg-teal-100 text-teal-800' : (dossierClassification === 'medi_combo' ? 'bg-violet-100 text-violet-800' : 'bg-sky-100 text-sky-800')"
                    x-text="dossierClassification === 'medi_facts' ? 'MediFacts' : (dossierClassification === 'medi_combo' ? 'MediCombo' : 'MediCheck')"></span>
                <span x-show="isKioskMode" x-cloak
                    class="text-[10px] font-bold uppercase tracking-wider px-2.5 py-1 rounded-full bg-amber-100 text-amber-800">
                    Kiosk Mode
                </span>
                <button x-show="questions.length > 0 && dossierClassification !== 'medi_facts'" type="button"
                    @click="editAnswersFromResult()"
                    class="flex items-center gap-1.5 text-[11px] font-semibold px-4 py-2 rounded-full bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 transition-all active:scale-95">
                    <span data-i18n="result_edit_answers">Edit Answers</span>
                </button>
                <button @click="startFreshAssessment()"
                    class="flex items-center gap-1.5 text-[11px] font-semibold px-4 py-2 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-600 transition-all active:scale-95">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span data-i18n="result_new_analysis">New Analysis</span>
                </button>
            </div>
        </div>

        {{-- Perspective Switching Progress Banner --}}
        <div x-show="perspectiveSwitching" x-cloak aria-live="polite" class="max-w-5xl mx-auto px-4 mt-3">
            <div class="rounded-2xl overflow-hidden bg-white/95 border border-teal-200 shadow-sm">
                <div class="relative h-1 w-full bg-teal-100 overflow-hidden">
                    <div
                        class="absolute inset-y-0 w-1/2 bg-gradient-to-r from-teal-500 via-emerald-400 to-teal-500 mc-progress-indeterminate">
                    </div>
                </div>
                <div class="px-4 py-2.5 flex items-center justify-between gap-2 text-xs text-teal-900">
                    <div class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-teal-700 animate-spin flex-shrink-0" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" />
                            <path class="opacity-75" fill="currentColor"
                                d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" />
                        </svg>
                        <span class="font-semibold"
                            x-text="isDoctor
                                ? ((window.PharmasisI18n?.getLanguage() === 'id') ? 'Menyusun Laporan Kesehatan pasien tanpa mengulang skrining...' : 'Preparing patient Health Report without repeating screening...')
                                : ((window.PharmasisI18n?.getLanguage() === 'id') ? 'Menyusun Laporan Klinis profesional tanpa mengulang skrining...' : 'Preparing professional Clinical Report without repeating screening...')"></span>
                    </div>
                    <span x-show="processingElapsed > 0" class="font-mono text-[11px] font-semibold text-teal-700"
                        x-text="processingElapsed + 's'"></span>
                </div>
            </div>
        </div>

        <div class="max-w-5xl mx-auto px-4 py-8 space-y-6 transition-opacity duration-200"
            :class="perspectiveSwitching ? 'opacity-50 pointer-events-none' : ''">

            {{-- ══ BAND 1: URGENCY & IMMEDIATE ACTION (Clinical-First Hierarchy #1) ══ --}}
            @include('partials.triage-card', ['expr' => 'conclusion?.triage'])

            {{-- ══ BAND 2: CLINICIAN REFERENCE GUARDRAIL (Doctor mode only) ══ --}}
            <template x-if="isDoctor && conclusion">
                <div
                    class="rounded-2xl border border-amber-300 bg-amber-50/90 px-5 py-3 flex items-start gap-2.5 text-left">
                    <span class="text-sm font-black text-amber-700 mt-0.5">Rx</span>
                    <p class="text-xs text-amber-900 leading-relaxed" data-i18n="dossier_clinician_caution">
                        <strong>Clinician Reference Material:</strong> Structured summary for healthcare professionals.
                        Verify drug selection, dosing, allergies, and contraindications against clinical guidelines
                        before prescribing. Not personal medical instructions.
                    </p>
                </div>
            </template>

            {{-- ══ BAND 3: PURE MEDIFACTS PRIMARY DOSSIER (when classification === medi_facts) ══ --}}
            <template x-if="dossierClassification === 'medi_facts' && factsData">
                <div class="space-y-6 text-left">
                    {{-- Primary Medical Facts Overview --}}
                    <template x-if="factsData.medical_facts_payload">
                        <div class="glass-card rounded-3xl overflow-hidden">
                            <div class="px-6 py-5"
                                style="background:linear-gradient(135deg,rgba(62,174,177,0.08),rgba(97,186,202,0.05)); border-bottom:1px solid rgba(62,174,177,0.12);">
                                <div class="flex items-center justify-between gap-2 flex-wrap mb-1.5">
                                    <span class="text-[11px] font-bold text-primary uppercase tracking-widest"
                                        data-i18n="mc_facts_badge">Medical Facts</span>
                                    <span x-show="factsData.confidence_score"
                                        class="text-[10px] font-semibold text-slate-500"
                                        x-text="`Match confidence: ${Math.round((factsData.confidence_score || 0) * 100)}%`"></span>
                                </div>
                                <h3 class="text-xl font-bold text-slate-800 mb-2"
                                    x-text="factsData.summary_title || result?.symptoms"></h3>
                                <p class="text-sm text-slate-700 leading-relaxed"
                                    x-text="factsData.medical_facts_payload.core_explanation"></p>
                            </div>
                            <template x-if="factsData.medical_facts_payload.key_points?.length">
                                <div class="divide-y divide-slate-100">
                                    <template x-for="(kp, i) in factsData.medical_facts_payload.key_points" :key="i">
                                        <div class="px-6 py-4">
                                            <p class="text-[10px] font-bold text-primary uppercase tracking-widest mb-1"
                                                x-text="kp.heading"></p>
                                            <p class="text-sm text-slate-600 leading-relaxed" x-text="kp.content"></p>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </template>

                    {{-- MediFacts Patient Brief --}}
                    <template x-if="!isDoctor && factsData.conclusions?.patient_mode">
                        <div class="space-y-4">
                            <div class="glass-card rounded-3xl p-6">
                                <p class="text-[11px] font-bold text-emerald-700 uppercase tracking-widest mb-1.5"
                                    data-i18n="mc_patient_header">For Patient / General Public</p>
                                <p class="text-sm text-slate-700 leading-relaxed"
                                    x-text="factsData.conclusions.patient_mode.explanation"></p>
                            </div>
                            <div x-show="factsData.conclusions.patient_mode.self_care_tips?.length"
                                class="glass-card rounded-3xl p-6">
                                <h4 class="text-base font-bold text-slate-800 mb-3" data-i18n="mc_self_care_header">
                                    Self-Care Steps</h4>
                                <ul class="space-y-2">
                                    <template x-for="tip in (factsData.conclusions.patient_mode.self_care_tips || [])"
                                        :key="tip">
                                        <li class="flex items-start gap-2 text-sm text-slate-600">
                                            <span
                                                class="w-4 h-4 rounded-full bg-emerald-100 text-emerald-700 flex-shrink-0 flex items-center justify-center mt-0.5 text-[10px] font-bold">✓</span>
                                            <span x-text="tip"></span>
                                        </li>
                                    </template>
                                </ul>
                            </div>
                            <div x-show="factsData.conclusions.patient_mode.recommended_specialist"
                                class="glass-card rounded-2xl px-6 py-4 flex items-center gap-2 text-sm">
                                <span class="text-slate-500" data-i18n="mc_recommended_doctor">Recommended
                                    Doctor:</span>
                                <span class="font-bold text-slate-800"
                                    x-text="factsData.conclusions.patient_mode.recommended_specialist"></span>
                            </div>
                        </div>
                    </template>

                    {{-- MediFacts Clinician Dossier --}}
                    <template x-if="isDoctor && factsData.conclusions?.clinician_mode">
                        <div class="space-y-4">
                            <div x-show="factsData.conclusions.clinician_mode.differential_diagnoses?.length"
                                class="glass-card rounded-3xl p-6">
                                <h4 class="text-base font-bold text-slate-800 mb-3"
                                    data-i18n="result_differential_title">Differential Diagnosis</h4>
                                <div class="space-y-2">
                                    <template
                                        x-for="dd in (factsData.conclusions.clinician_mode.differential_diagnoses || [])"
                                        :key="dd.disease">
                                        <div
                                            class="flex items-center justify-between p-3 rounded-xl bg-white border border-slate-100">
                                            <div>
                                                <p class="text-sm font-bold text-slate-800" x-text="dd.disease"></p>
                                                <p x-show="dd.icd_10" class="text-[11px] font-mono text-slate-400"
                                                    x-text="'ICD-10: ' + dd.icd_10"></p>
                                            </div>
                                            <span
                                                class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-slate-100 text-slate-700"
                                                x-text="dd.likelihood"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <div x-show="factsData.conclusions.clinician_mode.pathophysiology"
                                class="glass-card rounded-3xl p-6">
                                <p class="text-[11px] font-bold text-violet-700 uppercase tracking-widest mb-1.5"
                                    data-i18n="mc_pathophysiology">Pathophysiology</p>
                                <p class="text-sm text-slate-700 leading-relaxed"
                                    x-text="factsData.conclusions.clinician_mode.pathophysiology"></p>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div x-show="factsData.conclusions.clinician_mode.recommended_workup?.length"
                                    class="glass-card rounded-3xl p-6">
                                    <p class="text-[11px] font-bold text-violet-700 uppercase tracking-widest mb-2"
                                        data-i18n="mc_workup">Recommended Workup</p>
                                    <ul class="space-y-1.5">
                                        <template
                                            x-for="wu in (factsData.conclusions.clinician_mode.recommended_workup || [])"
                                            :key="wu">
                                            <li class="text-sm text-slate-600 flex items-start gap-2">
                                                <span
                                                    class="w-1.5 h-1.5 rounded-full bg-violet-500 mt-1.5 flex-shrink-0"></span>
                                                <span x-text="wu"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                                <div x-show="normalizedFactsDrugConsiderations.length"
                                    class="glass-card rounded-3xl p-6">
                                    <p class="text-[11px] font-bold text-violet-700 uppercase tracking-widest mb-2"
                                        data-i18n="mc_drug_regimen">Drug Regimen Considerations</p>
                                    <ul class="space-y-1.5">
                                        <template x-for="dr in normalizedFactsDrugConsiderations" :key="dr">
                                            <li class="text-sm text-slate-600 flex items-start gap-2">
                                                <span
                                                    class="w-1.5 h-1.5 rounded-full bg-violet-500 mt-1.5 flex-shrink-0"></span>
                                                <span x-text="dr"></span>
                                            </li>
                                        </template>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </template>

            {{-- ════════════════════════ DOCTOR BRANCH (Screening Dossier) ══════════════════════════ --}}
            <template x-if="isDoctor && conclusion">
                <div class="space-y-6">

                    {{-- Clinical summary + ICD-10 (Primary Assessment First in Clinician Mode) --}}
                    <div x-show="conclusion.clinical_summary || conclusion.icd10" class="glass-card rounded-3xl p-6">
                        <div class="flex items-center justify-between flex-wrap gap-2 mb-2">
                            <h3 class="text-base font-bold text-slate-800" data-i18n="result_summary_title">Clinical
                                Summary</h3>
                            <span x-show="conclusion.icd10"
                                class="text-xs font-mono font-semibold text-slate-600 bg-slate-100 px-2.5 py-1 rounded-lg">
                                ICD-10: <span x-text="conclusion.icd10"></span>
                            </span>
                        </div>
                        <p class="text-sm text-slate-600 leading-relaxed" x-text="conclusion.clinical_summary"></p>
                    </div>

                    {{-- Differential diagnosis --}}
                    <div x-show="conclusion.differential?.length" class="glass-card rounded-3xl overflow-hidden">
                        <div class="px-6 py-4 flex items-center gap-3"
                            style="border-bottom: 1px solid rgba(62,174,177,0.1); background: linear-gradient(90deg,rgba(62,174,177,0.06),transparent);">
                            <span
                                class="w-10 h-10 bg-primary/15 rounded-2xl flex items-center justify-center text-primary flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-lg font-bold text-slate-800" data-i18n="result_differential_title">
                                    Differential Diagnosis</h3>
                                <p class="text-xs text-slate-400" data-i18n="result_differential_desc">Possible
                                    differentials based on the screening results</p>
                            </div>
                        </div>
                        <div class="p-6 space-y-2">
                            <template x-for="cond in (conclusion.differential || [])" :key="cond.name">
                                <div class="flex items-start gap-3 p-3 rounded-2xl bg-white/80 border border-slate-100">
                                    <div class="w-1.5 min-h-[2rem] rounded-full flex-shrink-0 mt-0.5"
                                        :class="(cond.likelihood === 'High' || cond.likelihood === 'Tinggi') ? 'bg-red-400' : ((cond.likelihood === 'Moderate' || cond.likelihood === 'Sedang') ? 'bg-amber-400' : 'bg-emerald-400')">
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap mb-0.5">
                                            <span
                                                class="text-[10px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded"
                                                :class="(cond.likelihood === 'High' || cond.likelihood === 'Tinggi') ? 'bg-red-100 text-red-700' : ((cond.likelihood === 'Moderate' || cond.likelihood === 'Sedang') ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700')"
                                                x-text="likelihoodLabel(cond.likelihood)"></span>
                                            <p class="text-sm font-bold text-slate-800" x-text="cond.name"></p>
                                        </div>
                                        <p class="text-xs text-slate-500 leading-snug" x-text="cond.rationale"></p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Drug regimen (only renders fields actually present — never invents missing details) --}}
                    <div x-show="conclusion.drugs?.length" class="glass-card rounded-3xl overflow-hidden">
                        <div class="px-6 py-4 flex items-center gap-3"
                            style="border-bottom: 1px solid rgba(62,174,177,0.1); background: linear-gradient(90deg,rgba(62,174,177,0.06),transparent);">
                            <span
                                class="w-10 h-10 bg-primary/15 rounded-2xl flex items-center justify-center text-primary flex-shrink-0">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                </svg>
                            </span>
                            <div>
                                <h3 class="text-lg font-bold text-slate-800" data-i18n="result_regimen_title">
                                    Pharmacologic Regimen</h3>
                                <p class="text-xs text-slate-400" data-i18n="result_regimen_desc">Tap a medicine name
                                    for full details</p>
                            </div>
                        </div>
                        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <template x-for="(d, di) in (conclusion.drugs || [])" :key="di">
                                <button type="button" @click="openDrugDrawer(d)"
                                    class="text-left bg-white rounded-2xl border border-slate-100 p-4 shadow-sm hover:shadow-md hover:border-primary/30 transition-all group focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500">
                                    <div class="flex items-center gap-2 flex-wrap mb-1">
                                        <p class="text-base font-bold text-slate-900" x-text="d.name"></p>
                                        <span x-show="d.drug_class"
                                            class="text-[10px] bg-slate-100 text-slate-600 px-1.5 py-0.5 rounded-full font-bold uppercase"
                                            x-text="d.drug_class"></span>
                                        <span class="text-[9px] font-bold uppercase px-1.5 py-0.5 rounded-full ml-auto"
                                            :class="d.db_found ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200'"
                                            x-text="d.db_found ? 'Catalog Match' : 'AI Reference'"></span>
                                    </div>
                                    <p x-show="d.generic" class="text-xs text-slate-500 mb-1.5" x-text="d.generic"></p>
                                    <p x-show="d.dose || d.frequency || d.duration"
                                        class="text-sm font-semibold text-slate-700"
                                        x-text="[d.dose, d.frequency, d.duration].filter(Boolean).join(' · ')"></p>
                                    <p x-show="d.route" class="text-xs text-slate-400 mt-0.5 capitalize"
                                        x-text="'Route: ' + d.route"></p>
                                    <p
                                        class="text-xs font-semibold text-primary mt-2 group-hover:translate-x-0.5 transition-transform">
                                        Tap for details →</p>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Interactions --}}
                    <div x-show="conclusion.interactions?.length" class="glass-card rounded-3xl p-6">
                        <h3 class="text-lg font-bold text-slate-800 mb-3" data-i18n="result_interactions_title">Drug
                            Interactions</h3>
                        <div class="space-y-2">
                            <template x-for="i in (conclusion.interactions || [])" :key="i.drug_a + i.drug_b">
                                <div class="flex items-start gap-2 p-3 rounded-xl"
                                    :class="(i.severity==='Avoid'||i.severity==='Hindari') ? 'bg-red-50' : ((i.severity==='Caution'||i.severity==='Hati-hati') ? 'bg-amber-50' : 'bg-slate-50')">
                                    <span class="text-xs font-bold px-1.5 py-0.5 rounded flex-shrink-0 mt-0.5"
                                        :class="(i.severity==='Avoid'||i.severity==='Hindari') ? 'bg-red-200 text-red-800' : ((i.severity==='Caution'||i.severity==='Hati-hati') ? 'bg-amber-200 text-amber-800' : 'bg-slate-200 text-slate-700')"
                                        x-text="severityLabel(i.severity)"></span>
                                    <div class="flex-1 min-w-0">
                                        <p class="text-sm font-semibold text-slate-800"
                                            x-text="`${i.drug_a} + ${i.drug_b}`"></p>
                                        <p class="text-xs text-slate-500" x-text="i.effect"></p>
                                        <p x-show="i.management" class="text-xs text-primary mt-0.5"
                                            x-text="'→ Management: ' + i.management"></p>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Diagnostic Workup + Management + Red flags --}}
                    <div x-show="conclusion.workup?.length" class="glass-card rounded-3xl p-6 text-left">
                        <h3 class="text-base font-bold text-slate-800 mb-3" data-i18n="mc_workup">Targeted Exam &amp; Diagnostic Workup</h3>
                        <ul class="space-y-2">
                            <template x-for="(wu, wi) in (conclusion.workup || [])" :key="wi">
                                <li class="flex items-start gap-2 text-sm text-slate-600">
                                    <span class="w-1.5 h-1.5 rounded-full bg-teal-600 flex-shrink-0 mt-1.5"></span>
                                    <span x-text="wu"></span>
                                </li>
                            </template>
                        </ul>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div x-show="conclusion.management?.length" class="glass-card rounded-3xl p-6">
                            <h3 class="text-base font-bold text-slate-800 mb-3" data-i18n="result_management_title">
                                Management</h3>
                            <ul class="space-y-2">
                                <template x-for="(m, mi) in (conclusion.management || [])" :key="mi">
                                    <li class="flex items-start gap-2 text-sm text-slate-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-primary flex-shrink-0 mt-1.5"></span>
                                        <span x-text="m"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                        <div x-show="conclusion.red_flags?.length"
                            class="rounded-3xl p-6 bg-red-50 border border-red-100">
                            <h3 class="text-base font-bold text-red-700 mb-3 flex items-center gap-2">
                                <span
                                    class="w-6 h-6 rounded-lg bg-red-500 text-white flex items-center justify-center font-black">!</span>
                                <span data-i18n="result_redflags_title">Red Flags</span>
                            </h3>
                            <ul class="space-y-2">
                                <template x-for="(w, wi) in (conclusion.red_flags || [])" :key="wi">
                                    <li class="flex items-start gap-2 text-sm text-red-800">
                                        <span class="w-1.5 h-1.5 rounded-full bg-red-500 flex-shrink-0 mt-1.5"></span>
                                        <span x-text="w"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>
                </div>
            </template>

            {{-- ════════════════════════ PATIENT BRANCH (Screening Dossier) ═════════════════════════ --}}
            <template x-if="!isDoctor && conclusion">
                <div class="space-y-6">

                    {{-- Primary Clinical Assessment (Authoritative clinical synthesis + likely explanation — zero chatbot greeting banner) --}}
                    <div x-show="conclusion.assumed_condition?.name || conclusion.reassurance"
                        class="glass-card rounded-3xl p-6 text-left border border-teal-200/70">
                        <div class="flex items-center justify-between gap-2 flex-wrap mb-2">
                            <p class="text-[11px] font-bold text-primary uppercase tracking-widest" data-i18n="result_likely_condition">Primary Clinical Impression</p>
                            <span x-show="conclusion.quality" class="text-[11px] font-semibold text-teal-800 bg-teal-50 border border-teal-200 px-2.5 py-0.5 rounded-full"
                                x-text="conclusion.quality?.labels.possibility"></span>
                        </div>
                        <h3 x-show="conclusion.assumed_condition?.name" class="text-xl font-bold text-slate-900 mb-2"
                            x-text="conclusion.assumed_condition?.name"></h3>
                        <p x-show="conclusion.reassurance"
                            class="text-xs font-medium text-slate-600 bg-slate-50/90 border border-slate-200/80 rounded-xl px-3.5 py-2.5 mb-3 leading-relaxed"
                            x-text="conclusion.reassurance"></p>
                        <p x-show="conclusion.assumed_condition?.plain_explanation" class="text-sm text-slate-700 leading-relaxed"
                            x-text="conclusion.assumed_condition?.plain_explanation"></p>
                    </div>

                    {{-- Self-care + Lifestyle (Recommended Next Steps #4) --}}
                    <p x-show="conclusion.quality && (conclusion.self_care?.length || conclusion.lifestyle?.length)"
                        class="text-xs font-semibold text-slate-600 text-left"
                        x-text="conclusion.quality?.labels.recommendation"></p>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-left">
                        <div x-show="conclusion.self_care?.length" class="glass-card rounded-3xl p-6">
                            <h3 class="text-base font-bold text-slate-800 mb-3 flex items-center gap-2">
                                <span
                                    class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 13l4 4L19 7" />
                                    </svg>
                                </span>
                                <span data-i18n="result_selfcare_title">Self-Care</span>
                            </h3>
                            <ul class="space-y-2">
                                <template x-for="(s, si) in (conclusion.self_care || [])" :key="si">
                                    <li class="flex items-start gap-2 text-sm text-slate-600">
                                        <span
                                            class="w-1.5 h-1.5 rounded-full bg-emerald-400 flex-shrink-0 mt-1.5"></span>
                                        <span x-text="s"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                        <div x-show="conclusion.lifestyle?.length" class="glass-card rounded-3xl p-6">
                            <h3 class="text-base font-bold text-slate-800 mb-3 flex items-center gap-2">
                                <span
                                    class="w-8 h-8 rounded-xl bg-teal-100 text-teal-600 flex items-center justify-center">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M13 10V3L4 14h7v7l9-11h-7z" />
                                    </svg>
                                </span>
                                <span data-i18n="result_lifestyle_title">Lifestyle Adjustments</span>
                            </h3>
                            <ul class="space-y-2">
                                <template x-for="(s, si) in (conclusion.lifestyle || [])" :key="si">
                                    <li class="flex items-start gap-2 text-sm text-slate-600">
                                        <span class="w-1.5 h-1.5 rounded-full bg-teal-400 flex-shrink-0 mt-1.5"></span>
                                        <span x-text="s"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    {{-- When to seek care (Red Flags #5) --}}
                    <div x-show="conclusion.when_to_seek_care"
                        class="rounded-3xl p-6 bg-amber-50 border border-amber-200 text-left">
                        <h3 class="text-base font-bold text-amber-800 mb-2 flex items-center gap-2">
                            <span
                                class="w-7 h-7 rounded-lg bg-amber-500 text-white flex items-center justify-center font-black">!</span>
                            <span data-i18n="result_seek_care_title">When to Seek Medical Care</span>
                        </h3>
                        <p class="text-sm text-amber-900 leading-relaxed" x-text="conclusion.when_to_seek_care"></p>
                    </div>

                    {{-- Which doctor + What to ask --}}
                    <div x-show="conclusion.which_doctor || conclusion.what_to_ask_doctor?.length"
                        class="glass-card rounded-3xl p-6 text-left">
                        <div x-show="conclusion.which_doctor" class="mb-4 pb-4 border-b border-slate-100">
                            <p class="text-[11px] font-bold text-primary uppercase tracking-widest mb-1"
                                data-i18n="result_should_see_title">You Should See</p>
                            <p class="text-lg font-bold text-slate-800" x-text="conclusion.which_doctor"></p>
                        </div>
                        <div x-show="conclusion.what_to_ask_doctor?.length">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-widest mb-2"
                                data-i18n="result_what_to_ask_title">What to Ask Your Doctor</p>
                            <ul class="space-y-2">
                                <template x-for="(q, qi) in (conclusion.what_to_ask_doctor || [])" :key="qi">
                                    <li class="flex items-start gap-2 text-sm text-slate-600">
                                        <span
                                            class="w-5 h-5 rounded-full bg-primary/10 text-primary text-[10px] font-bold flex items-center justify-center flex-shrink-0 mt-0.5"
                                            x-text="qi + 1"></span>
                                        <span x-text="q"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </div>

                    {{-- Disclaimer --}}
                    <div x-show="conclusion.disclaimer" class="px-2">
                        <p class="text-[11px] text-slate-400 italic leading-relaxed text-center"
                            x-text="conclusion.disclaimer"></p>
                    </div>
                </div>
            </template>

            {{-- ══ BAND 5: MEDICOMBO EDUCATIONAL FACTS BRIEF & DETECTED ENTITIES (when medi_combo) ══ --}}
            <template x-if="dossierClassification !== 'medi_facts' && factsData?.medical_facts_payload">
                <div class="rounded-3xl overflow-hidden text-left"
                    style="background:rgba(255,255,255,0.95); backdrop-filter:blur(24px); border:1px solid rgba(124,58,237,0.18); box-shadow:0 8px 32px rgba(124,58,237,0.08);">
                    <div class="px-6 py-4"
                        style="background:linear-gradient(135deg,rgba(124,58,237,0.08),rgba(62,174,177,0.06)); border-bottom:1px solid rgba(124,58,237,0.1);">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span
                                class="px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider text-white"
                                style="background:linear-gradient(135deg,#7c3aed,#6d28d9);"
                                data-i18n="mc_facts_brief">Medical Facts Brief</span>
                            <span class="text-[11px] font-medium text-violet-700"
                                data-i18n="mc_facts_in_screening">Educational context from your query</span>
                        </div>
                        <p class="mt-2.5 text-sm font-medium text-slate-800 leading-relaxed"
                            x-text="factsData.medical_facts_payload.core_explanation"></p>
                        {{-- Detected clinical entities linked across Facts + Screening --}}
                        <div x-show="(factsData.detected_entities?.medications?.length || 0) + (factsData.detected_entities?.symptoms?.length || 0) > 0"
                            class="mt-2.5 flex flex-wrap gap-1.5">
                            <template x-for="m in (factsData.detected_entities?.medications || [])" :key="'m-' + m">
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-violet-100 text-violet-800"
                                    x-text="'Rx: ' + m"></span>
                            </template>
                            <template x-for="s in (factsData.detected_entities?.symptoms || [])" :key="'s-' + s">
                                <span
                                    class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-teal-50 text-teal-800"
                                    x-text="s"></span>
                            </template>
                        </div>
                    </div>
                    <template x-if="factsData.medical_facts_payload.key_points?.length">
                        <div class="divide-y divide-slate-100/80">
                            <template x-for="(kp, i) in factsData.medical_facts_payload.key_points" :key="i">
                                <div class="px-6 py-3.5">
                                    <p class="text-[10px] font-bold text-primary uppercase tracking-widest mb-1"
                                        x-text="kp.heading"></p>
                                    <p class="text-xs text-slate-600 leading-relaxed" x-text="kp.content"></p>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </template>

            {{-- ══ BAND 6: EVIDENCE, CAUTION & CLINICAL TRANSPARENCY (After main clinical guidance) ══ --}}
            <div class="space-y-4">
                @include('partials.quality-card', ['expr' => 'conclusion?.quality'])
                @include('partials.evidence-panel', ['expr' => 'conclusion?.evidence'])
            </div>

            {{-- ══ BAND 7: COLLAPSIBLE CONSULTATION INPUT & TRANSCRIPT (Collapsed by default) ══ --}}
            <div class="rounded-2xl overflow-hidden text-left"
                style="background: rgba(255,255,255,0.92); border: 1px solid rgba(62,174,177,0.14);">
                <button type="button" @click="showResultTranscript = !showResultTranscript"
                    :aria-expanded="showResultTranscript.toString()"
                    class="w-full px-5 py-3.5 flex items-center justify-between gap-3 hover:bg-slate-50/70 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500">
                    <div class="min-w-0 flex-1">
                        <p class="text-[11px] font-bold text-primary uppercase tracking-widest"
                            data-i18n="dossier_transcript_toggle">
                            Consultation Input & Screening Transcript
                        </p>
                        <p class="text-xs text-slate-500 truncate mt-0.5" x-text="result?.symptoms || ''"></p>
                    </div>
                    <svg class="w-4 h-4 text-slate-400 flex-shrink-0 transition-transform duration-200"
                        :class="showResultTranscript ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>
                <div x-show="showResultTranscript" x-collapse x-cloak
                    class="px-5 pb-5 pt-2 border-t border-slate-100 space-y-3">
                    <p class="text-sm text-slate-700 italic leading-relaxed"
                        x-text='"« " + (result?.symptoms || "") + " »"'></p>
                    {{-- Patient context badges (allergies, meds, subject) --}}
                    <div x-show="result?.patient_context" class="flex flex-wrap gap-1.5 text-[11px]">
                        <span x-show="result?.patient_context?.patient_identity?.subject"
                            class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 font-medium"
                            x-text="'Patient: ' + result.patient_context.patient_identity.subject"></span>
                        <span x-show="result?.patient_context?.allergies_status === 'none_known'"
                            class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-medium">
                            Allergies: None known
                        </span>
                        <template x-for="al in (result?.patient_context?.allergies || [])" :key="al.raw || al.allergen">
                            <span
                                class="px-2.5 py-0.5 rounded-full bg-red-50 text-red-800 border border-red-200 font-medium"
                                x-text="'Allergy: ' + (al.allergen || al.name)"></span>
                        </template>
                        <template x-for="med in (result?.patient_context?.medications || [])"
                            :key="med.raw || med.name">
                            <span
                                class="px-2.5 py-0.5 rounded-full bg-teal-50 text-teal-800 border border-teal-200 font-medium"
                                x-text="'Med: ' + med.name + (med.dose ? ' ' + med.dose : '')"></span>
                        </template>
                    </div>
                    <div x-show="result?.qa?.length" class="pt-2 border-t border-slate-100 space-y-2">
                        <template x-for="(pair, i) in (result?.qa || [])" :key="i">
                            <div class="text-xs sm:text-sm">
                                <p class="font-semibold text-slate-700" x-text="pair.question"></p>
                                <p class="text-slate-500" x-text="'↳ ' + pair.answer"></p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- ════════════════ NEARBY FACILITIES (Patient & Clinician across MediCheck/MediCombo/MediFacts) ════════════════ --}}
            {{-- Recreated per result, so a position never carries over to the next person. --}}
            <template x-if="phase === 'result' && (conclusion || dossierClassification === 'medi_facts')">
                <div id="mc-faskes">
                    @include('partials.facility-finder', [
                        'mode' => 'medicore',
                        'categoryExpr' => 'recommendedFacilityCategory',
                        'contextReasonExpr' => 'recommendedFacilityReason',
                        'numberExpr' => 'conclusion?.triage?.number || null',
                        'prefetchExpr' => 'prefetchedFacilities',
                        'prefetchPromiseExpr' => '_facilityPrefetchPromise',
                    ])
                </div>
            </template>

                {{-- Watermark --}}
                <div class="text-center pt-4">
                    <div class="flex items-center justify-center gap-2 mb-1">
                        <div class="w-5 h-5 rounded-lg flex items-center justify-center"
                            style="background: linear-gradient(135deg,#0d9488,#0f766e);">
                            <svg class="w-3 h-3 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-1 14H9V8h2v8zm4 0h-2V8h2v8z" />
                            </svg>
                        </div>
                        <span class="text-xs font-bold text-slate-500">Pharmasis <span
                                class="text-primary">MediCheck</span></span>
                    </div>
                    <p class="text-[11px] text-slate-300 mt-0.5" data-i18n="result_disclaimer">This report is for
                        educational purposes only. Always consult a healthcare professional.</p>
                </div>

                {{-- Action Bar --}}
                <div class="pb-10 flex flex-wrap items-center justify-center gap-3" id="ceksehat-actions">
                    <button @click="copyResult()"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-semibold transition-all hover:scale-105 active:scale-95"
                        style="background: rgba(255,255,255,0.88); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.9); box-shadow: 0 4px 20px rgba(62,174,177,0.12); color: #16323a;">
                        <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z" />
                        </svg>
                        <span x-text="copyFeedback || 'Copy Report'"></span>
                    </button>
                    <button @click="shareResult()"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-semibold transition-all hover:scale-105 active:scale-95"
                        style="background: linear-gradient(135deg,#3EAEB1,#2d8a8d); box-shadow: 0 4px 16px rgba(62,174,177,0.35); color: #fff;">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                        </svg>
                        <span data-i18n="result_btn_share">Share</span>
                    </button>
                    <button @click="savePdf()"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-semibold transition-all hover:scale-105 active:scale-95"
                        style="background: rgba(255,255,255,0.88); backdrop-filter: blur(20px); border: 1px solid rgba(255,255,255,0.9); box-shadow: 0 4px 20px rgba(62,174,177,0.12); color: #16323a;">
                        <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        <span data-i18n="result_btn_save_pdf">Save PDF</span>
                    </button>
                    <button @click="startFreshAssessment()"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-semibold transition-all hover:scale-105 active:scale-95 bg-slate-100 text-slate-600 hover:bg-slate-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span data-i18n="result_btn_start_over">Start Over</span>
                    </button>
                </div>

        </div>{{-- /max-w-5xl --}}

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
                        <button @click="closeDrawer()" aria-label="Close details"
                            class="w-9 h-9 rounded-full bg-slate-100 hover:bg-slate-200 flex items-center justify-center flex-shrink-0 transition-colors">
                            <svg class="w-5 h-5 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>
                <div class="p-6 space-y-4 text-left">
                    <template x-if="drawerData?.__drug">
                        <div class="flex flex-wrap gap-2">
                            <span class="text-xs px-2.5 py-1 rounded-full font-bold uppercase"
                                :class="drawerData.__drug.db_found ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-800 border border-amber-200'"
                                x-text="drawerData.__drug.db_found ? 'Catalog Verified' : 'AI Reference Only'"></span>
                            <span x-show="drawerData.__drug.drug_class"
                                class="text-xs bg-slate-100 text-slate-600 px-3 py-1 rounded-full font-medium"
                                x-text="drawerData.__drug.drug_class"></span>
                            <span x-show="drawerData.__drug.dosage"
                                class="text-xs bg-primary/10 text-primary px-3 py-1 rounded-full font-semibold"
                                x-text="drawerData.__drug.dosage"></span>
                        </div>
                    </template>
                    <div x-show="drawerData?.how_to_take" class="bg-teal-50/70 rounded-2xl px-4 py-3">
                        <p class="text-xs font-bold text-teal-700 uppercase tracking-wider mb-1">Instructions /
                            Administration</p>
                        <p class="text-sm text-slate-700 leading-relaxed" x-text="drawerData?.how_to_take"></p>
                    </div>
                    <div x-show="drawerData?.mechanism">
                        <p class="text-xs font-bold text-indigo-500 uppercase tracking-wider mb-1">Mechanism of Action
                        </p>
                        <p class="text-sm text-slate-700 leading-relaxed" x-text="drawerData?.mechanism"></p>
                    </div>
                    <div x-show="drawerData?.duration || drawerData?.route" class="grid grid-cols-2 gap-3">
                        <div x-show="drawerData?.duration" class="bg-slate-50 rounded-xl px-3 py-2">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">Duration</p>
                            <p class="text-sm font-semibold text-slate-800" x-text="drawerData?.duration"></p>
                        </div>
                        <div x-show="drawerData?.route" class="bg-slate-50 rounded-xl px-3 py-2">
                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-0.5">Route</p>
                            <p class="text-sm font-semibold text-slate-800 capitalize" x-text="drawerData?.route"></p>
                        </div>
                    </div>
                    <div x-show="drawerData?.side_effects?.length" class="bg-amber-50 rounded-2xl px-4 py-3">
                        <p class="text-xs font-bold text-amber-700 uppercase tracking-wider mb-1.5">Side Effects</p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="se in (drawerData?.side_effects || [])" :key="se">
                                <span class="text-xs bg-amber-100 text-amber-900 px-2.5 py-1 rounded-full"
                                    x-text="se"></span>
                            </template>
                        </div>
                    </div>
                    <div x-show="drawerData?.contraindications?.length" class="bg-red-50 rounded-2xl px-4 py-3">
                        <p class="text-xs font-bold text-red-600 uppercase tracking-wider mb-1.5">Contraindications</p>
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="ci in (drawerData?.contraindications || [])" :key="ci">
                                <span class="text-xs bg-red-100 text-red-700 px-2.5 py-1 rounded-full"
                                    x-text="ci"></span>
                            </template>
                        </div>
                    </div>
                    <div x-show="drawerData?.interactions?.length"
                        class="bg-rose-50/80 border border-rose-200 rounded-2xl px-4 py-3 space-y-1.5">
                        <p class="text-xs font-bold text-rose-700 uppercase tracking-wider">Related Interactions</p>
                        <template x-for="it in (drawerData?.interactions || [])" :key="it.drug_a + it.drug_b">
                            <div class="text-xs text-rose-900">
                                <span class="font-bold"
                                    x-text="`[${severityLabel(it.severity)}] ${it.drug_a} + ${it.drug_b}: `"></span>
                                <span x-text="it.effect"></span>
                            </div>
                        </template>
                    </div>
                    <div x-show="drawerData?.reference_source">
                        <p class="text-xs font-bold text-teal-600 uppercase tracking-wider mb-1">Clinical Notes</p>
                        <p class="text-sm text-slate-700 leading-relaxed" x-text="drawerData?.reference_source"></p>
                    </div>
                    <div x-show="drawerData?.__drug?.db_url" class="pt-2">
                        <a :href="drawerData?.__drug?.db_url" target="_blank"
                            class="inline-flex items-center gap-2 text-sm font-semibold text-primary bg-primary/10 px-4 py-2.5 rounded-full hover:bg-primary/20 transition-colors">
                            View full medicine page
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5l7 7-7 7" />
                            </svg>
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