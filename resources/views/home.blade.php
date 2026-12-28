@extends('layouts.app')

@section('title', 'AI-Powered Symptom Screening & Medicine Directory')
@section('meta_description', (!empty($dbOffline) || !empty($fdaMode))
    ? 'Pharmasis helps you prepare structured pre-consultation symptom notes and explore OpenFDA drug label references. For educational support only. Consult a qualified healthcare professional.'
: 'Pharmasis helps you prepare structured pre-consultation symptom notes and explore medicine reference entries. For educational support only. Consult a qualified healthcare professional.')

@push('head')
    <script>
        // Home only: the real layout is already server-rendered. Guard just the
        // interactive intake until Alpine has initialized, never introduce a delay.
        (() => {
            const root = document.documentElement;
            root.setAttribute('data-home-booting', '');
            let done = false;
            const release = () => {
                if (done) return;
                done = true;
                clearTimeout(failOpen);
                root.removeAttribute('data-home-booting');
            };
            const failOpen = setTimeout(release, 3000);
            document.addEventListener('alpine:initialized', () => {
                requestAnimationFrame(() => requestAnimationFrame(release));
            }, { once: true });
            window.addEventListener('pageshow', event => { if (event.persisted) release(); });
        })();
    </script>
    <style>
        /* Preserve the real homepage, including its heading, grid and dimensions.
           A minimal intake skeleton is shown only while the actual UI is booting. */
        .mc-home-skeleton { display: none; }
        html[data-home-booting] #mc-intake-shell > :not(.mc-home-skeleton) { visibility: hidden; }
        html[data-home-booting] .mc-home-skeleton {
            display: flex;
            position: absolute;
            inset: 0;
            z-index: 2;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
            pointer-events: none;
        }
        .mc-home-skeleton-tabs {
            display: flex; gap: .45rem; padding: .375rem;
            border: 1px solid rgba(255,255,255,.95);
            border-radius: 99px; background: rgba(255,255,255,.82);
            box-shadow: 0 4px 20px rgba(62,174,177,.12);
        }
        .mc-home-skeleton-tabs span {
            width: 4.5rem; height: 1.8rem; border-radius: 99px;
            background: #e1f0ef;
        }
        .mc-home-skeleton-tabs span:first-child { background: #afd9d5; }
        .mc-home-skeleton-card {
            width: calc(100% - 1rem); max-width: 40rem; min-height: 13rem;
            border: 1px solid rgba(255,255,255,.95); border-radius: 1.5rem;
            background: rgba(255,255,255,.85); padding: 1rem;
            box-shadow: 0 8px 32px rgba(62,174,177,.15);
            display: flex; flex-direction: column; gap: 1rem;
        }
        .mc-home-skeleton-row { display: flex; flex-wrap: wrap; gap: .4rem; }
        .mc-home-skeleton-row span { background: #e3efee; height: 1.45rem; width: 3.4rem; border-radius: 99px; }
        .mc-home-skeleton-lines { flex: 1; display: flex; flex-direction: column; gap: .65rem; }
        .mc-home-skeleton-lines span { height: .65rem; width: 70%; border-radius: 99px; background: #e6f0ef; }
        .mc-home-skeleton-lines span:last-child { width: 45%; }
        .mc-home-skeleton-end { align-self: flex-end; width: 2.75rem; height: 2.75rem; background: #c0deda; border-radius: 50%; }
        @media (prefers-reduced-motion: no-preference) {
            .mc-home-skeleton-card, .mc-home-skeleton-tabs { animation: mc-home-skeleton-breathe 1.5s ease-in-out infinite alternate; }
            @keyframes mc-home-skeleton-breathe { from { opacity: .82; } to { opacity: 1; } }
        }

        /* ── Typography & Base Styles ── */
        .display-italic {
            font-family: 'Instrument Serif', serif;
            font-style: italic;
            font-weight: 400;
            letter-spacing: -0.01em;
        }

        .display-roman {
            font-family: 'Instrument Serif', serif;
            font-style: italic;
            font-weight: 400;
            letter-spacing: -0.015em;
        }

        /* ── Ultra Glassmorphism Base System ── */
        .glass-panel-ultra {
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            border: 1px solid rgba(255, 255, 255, 0.92);
            box-shadow: 0 14px 40px rgba(15, 118, 110, 0.06), 0 1px 0 rgba(255, 255, 255, 0.95) inset;
            border-radius: 1.5rem;
            transition: transform 280ms cubic-bezier(.22, 1, .36, 1), box-shadow 280ms ease, border-color 280ms ease, background-color 280ms ease;
        }

        .glass-panel-ultra:hover {
            background: rgba(255, 255, 255, 0.92);
            box-shadow: 0 20px 48px rgba(15, 118, 110, 0.10), 0 1px 0 rgba(255, 255, 255, 1) inset;
        }

        /* ── Document Dossier Cards with Raised Top-Left Tab (Clinical Inquiries) ── */
        .doc-inquiry-card {
            display: flex;
            flex-direction: column;
            text-align: left;
            position: relative;
            background: transparent;
            transition: transform 200ms cubic-bezier(.22, 1, .36, 1);
        }

        .doc-tab-ear {
            display: inline-flex;
            align-items: center;
            padding: 0.3rem 0.75rem;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(203, 213, 225, 0.85);
            border-bottom: none;
            border-top-left-radius: 0.75rem;
            border-top-right-radius: 0.75rem;
            margin-left: 0.5rem;
            position: relative;
            z-index: 2;
            margin-bottom: -1px;
            box-shadow: 0 -2px 6px rgba(15, 118, 110, 0.03);
            transition: all 200ms ease;
        }

        .doc-tab-body {
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(24px);
            -webkit-backdrop-filter: blur(24px);
            border: 1px solid rgba(203, 213, 225, 0.85);
            border-radius: 1.15rem;
            border-top-left-radius: 0.35rem;
            padding: 1rem;
            box-shadow: 0 8px 24px rgba(15, 118, 110, 0.04);
            position: relative;
            z-index: 1;
            transition: all 200ms cubic-bezier(.22, 1, .36, 1);
        }

        @media (min-width: 640px) {
            .doc-tab-body {
                padding: 1.15rem;
            }
        }

        .doc-inquiry-card:hover {
            transform: translateY(-3px);
        }

        .doc-inquiry-card:hover .doc-tab-ear {
            background: #ffffff;
            border-color: rgba(13, 148, 136, 0.45);
            box-shadow: 0 -4px 10px rgba(13, 148, 136, 0.08);
        }

        .doc-inquiry-card:hover .doc-tab-body {
            background: #ffffff;
            border-color: rgba(13, 148, 136, 0.45);
            box-shadow: 0 18px 38px rgba(15, 118, 110, 0.09);
        }

        .doc-inquiry-card:active {
            transform: scale(0.985);
        }

        /* ── MediCore Layered Document Dossier System ── */
        .dossier-tab-ear {
            padding: 0.6rem 1rem;
            background: rgba(255, 255, 255, 0.70);
            border: 1px solid rgba(203, 213, 225, 0.85);
            border-bottom: none;
            border-top-left-radius: 0.85rem;
            border-top-right-radius: 0.85rem;
            position: relative;
            z-index: 2;
            margin-bottom: -1px;
            transition: background-color 150ms ease, border-color 150ms ease;
        }

        @media (min-width: 640px) {
            .dossier-tab-ear {
                padding: 0.65rem 1.35rem;
            }
        }

        .dossier-tab-ear.active {
            background: #ffffff !important;
            border-color: rgba(13, 148, 136, 0.5) !important;
            box-shadow: 0 -2px 10px rgba(13, 148, 136, 0.06) !important;
        }

        .dossier-binder-sheet {
            background: rgba(255, 255, 255, 0.90);
            backdrop-filter: blur(32px);
            -webkit-backdrop-filter: blur(32px);
            border: 1px solid rgba(203, 213, 225, 0.85);
            border-radius: 1.5rem;
            border-top-left-radius: 0.35rem;
            box-shadow: 0 16px 40px rgba(15, 118, 110, 0.07), 0 1px 0 rgba(255, 255, 255, 0.95) inset;
            position: relative;
            z-index: 1;
        }

        /* ── Medicine Continuous Auto-Scroll Marquee (Pause on Hover) ── */
        .med-marquee-container {
            position: relative;
            width: 100%;
            overflow: hidden;
            mask-image: linear-gradient(to right, transparent, black 3%, black 97%, transparent);
            -webkit-mask-image: linear-gradient(to right, transparent, black 3%, black 97%, transparent);
            padding: 0.75rem 0 1.5rem 0;
        }

        .med-marquee-track {
            display: flex;
            gap: 1rem;
            width: max-content;
            animation: medMarqueeScroll 48s linear infinite;
        }

        @media (min-width: 640px) {
            .med-marquee-track {
                gap: 1.25rem;
            }
        }

        .med-marquee-track:hover {
            animation-play-state: paused;
        }

        @keyframes medMarqueeScroll {
            0% {
                transform: translateX(0);
            }

            100% {
                transform: translateX(-50%);
            }
        }

        .med-card {
            width: 290px;
            max-width: 82vw;
            flex-shrink: 0;
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.92);
            box-shadow: 0 10px 30px rgba(11, 31, 36, 0.05);
            border-radius: 1.25rem;
            transition: transform 200ms ease, box-shadow 200ms ease, background-color 200ms ease;
        }

        @media (min-width: 640px) {
            .med-card {
                width: 320px;
            }
        }

        .med-card:hover {
            transform: translateY(-4px);
            background: #ffffff;
            box-shadow: 0 18px 40px rgba(11, 31, 36, 0.10);
        }

        /* ── Reveal Animation ── */
        .reveal {
            opacity: 1;
            transform: none;
        }

        .reveal.reveal-pending {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.6s ease, transform 0.6s cubic-bezier(.22, 1, .36, 1);
        }

        .reveal.reveal-pending.visible {
            opacity: 1;
            transform: translateY(0);
        }

        @media (prefers-reduced-motion: reduce) {

            .doc-inquiry-card,
            .med-card,
            .dossier-binder-sheet,
            .reveal {
                transition: none !important;
                transform: none !important;
            }

            .med-marquee-track {
                animation: none !important;
                overflow-x: auto;
            }
        }
    </style>
@endpush

@section('content')

    @include('partials.catalog-source-toast', ['hasCatalogResults' => $featured->isNotEmpty()])

    {{-- ══════════════════════ HERO SECTION ══════════════════════ --}}
    @include('partials.hero-medicheck-id')

    {{-- ══════════════════════ CLINICAL INQUIRIES OVERVIEW (RANDOMIZED & SEVERITY TRIAGED) ══════════════════════ --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20" id="section-conditions">

        <div class="text-center mb-8 sm:mb-10 reveal" data-delay="0">
            <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-[10px] sm:text-[11px] font-semibold mb-3.5 glass-soft text-teal-800 uppercase tracking-[0.16em]"
                data-case-static="badge">
                Illustrative symptom examples
            </div>
            <h2 class="display-roman text-2xl sm:text-3xl md:text-4xl lg:text-5xl text-ink-900 leading-tight max-w-2xl mx-auto"
                data-case-static="heading">
                Explore symptom scenarios
            </h2>
            <p class="text-xs sm:text-sm md:text-base text-slate-500 mt-2 sm:mt-3 max-w-xl mx-auto leading-relaxed"
                data-case-static="description">
                Explore sample symptom descriptions. Select one to fill MediCheck, then review and edit it before continuing.
            </p>
        </div>

        @php
            $allClinicalTopics = [
                // ACUTE TRIAGE
                [
                    'severity_label' => 'Acute Triage',
                    'badge_color' => '#dc2626',
                    'badge_bg' => '#fef2f2',
                    'specialty' => 'Tropical Medicine',
                    'title' => 'Dengue Viral Infection',
                    'symptom' => 'Abrupt onset of high fever, retro-orbital eye pain, severe myalgia, arthralgia, and petechial rash.',
                    'query' => 'I have sudden high fever, retro-orbital eye pain, joint ache, and small red spots on skin'
                ],
                [
                    'severity_label' => 'Acute Triage',
                    'badge_color' => '#dc2626',
                    'badge_bg' => '#fef2f2',
                    'specialty' => 'Infectious Disease',
                    'title' => 'Enteric Fever (Typhoid)',
                    'symptom' => 'Step-ladder fever pattern exceeding 5 days with abdominal distension, coated tongue, and severe malaise.',
                    'query' => 'I have persistent step-ladder fever for over five days with severe abdominal cramps and fatigue'
                ],
                [
                    'severity_label' => 'Acute Triage',
                    'badge_color' => '#dc2626',
                    'badge_bg' => '#fef2f2',
                    'specialty' => 'Pulmonology',
                    'title' => 'Bronchial Asthma Attack',
                    'symptom' => 'Expiratory wheezing, paroxysmal nocturnal dyspnea, and progressive chest tightness exacerbated by cold exposure.',
                    'query' => 'I have recurrent wheezing, chest tightness, and shortness of breath triggered by cold air'
                ],
                [
                    'severity_label' => 'Acute Triage',
                    'badge_color' => '#dc2626',
                    'badge_bg' => '#fef2f2',
                    'specialty' => 'Neurology',
                    'title' => 'Severe Migraine with Aura',
                    'symptom' => 'Unilateral pulsating headache of severe intensity accompanied by photophobia, visual disturbances, and nausea.',
                    'query' => 'I have a pulsating headache on one side of my head with nausea and light sensitivity'
                ],
                [
                    'severity_label' => 'Acute Triage',
                    'badge_color' => '#dc2626',
                    'badge_bg' => '#fef2f2',
                    'specialty' => 'Rheumatology',
                    'title' => 'Acute Gouty Arthritis Flare',
                    'symptom' => 'Sudden nocturnal onset of severe joint erythema, swelling, and extreme tenderness at first metatarsophalangeal joint.',
                    'query' => 'Sudden severe throbbing pain, heat, and swelling in my big toe joint that started during the night'
                ],
                [
                    'severity_label' => 'Acute Triage',
                    'badge_color' => '#dc2626',
                    'badge_bg' => '#fef2f2',
                    'specialty' => 'Gastroenterology',
                    'title' => 'Acute Infectious Gastroenteritis',
                    'symptom' => 'Frequent watery bowel movements, nausea, hyperactive bowel sounds, and low-grade dehydration signs.',
                    'query' => 'Frequent watery diarrhea, nausea, low-grade fever, and stomach cramps since yesterday'
                ],

                // MODERATE EVALUATION
                [
                    'severity_label' => 'Moderate Eval',
                    'badge_color' => '#d97706',
                    'badge_bg' => '#fffbeb',
                    'specialty' => 'Cardiovascular',
                    'title' => 'Hypertension & Morning Cephalea',
                    'symptom' => 'Elevated blood pressure readings with occipital morning headache, dizziness upon standing, and neck stiffness.',
                    'query' => 'I have elevated blood pressure readings accompanied by frequent morning headaches and neck stiffness'
                ],
                [
                    'severity_label' => 'Moderate Eval',
                    'badge_color' => '#d97706',
                    'badge_bg' => '#fffbeb',
                    'specialty' => 'Endocrinology',
                    'title' => 'Type 2 Diabetes & Hyperglycemia',
                    'symptom' => 'Polydipsia, polyuria, unexplained fatigue, and persistent fasting blood glucose above 126 mg/dL.',
                    'query' => 'I am experiencing high blood sugar readings, increased thirst, and frequent urination'
                ],
                [
                    'severity_label' => 'Moderate Eval',
                    'badge_color' => '#d97706',
                    'badge_bg' => '#fffbeb',
                    'specialty' => 'Nephrology & Urology',
                    'title' => 'Acute Urinary Tract Infection',
                    'symptom' => 'Dysuria, urinary urgency, increased frequency, suprapubic discomfort, and turbid urine output.',
                    'query' => 'I experience painful burning urination, cloudy urine, and frequent urge to urinate'
                ],
                [
                    'severity_label' => 'Moderate Eval',
                    'badge_color' => '#d97706',
                    'badge_bg' => '#fffbeb',
                    'specialty' => 'Hematology',
                    'title' => 'Iron Deficiency Anemia',
                    'symptom' => 'Chronic generalized weakness, conjunctival pallor, exertional palpitation, and impaired concentration.',
                    'query' => 'I have severe ongoing fatigue, pale conjunctiva, dizziness upon standing, and cold extremities'
                ],
                [
                    'severity_label' => 'Moderate Eval',
                    'badge_color' => '#d97706',
                    'badge_bg' => '#fffbeb',
                    'specialty' => 'Endocrinology',
                    'title' => 'Hypothyroidism Syndrome',
                    'symptom' => 'Unexplained weight gain, cold intolerance, constipation, lethargy, and dry skin texture.',
                    'query' => 'I have unexplained weight gain, chronic fatigue, cold sensitivity, and dry skin'
                ],
                [
                    'severity_label' => 'Moderate Eval',
                    'badge_color' => '#d97706',
                    'badge_bg' => '#fffbeb',
                    'specialty' => 'Neurology',
                    'title' => 'Peripheral Neuropathic Paresthesia',
                    'symptom' => 'Bilateral burning or tingling sensation in feet, reduced vibration perception, and stocking distribution numbness.',
                    'query' => 'Tingling, burning sensations and pins-and-needles numbness in both of my feet'
                ],

                // ROUTINE CARE
                [
                    'severity_label' => 'Routine Care',
                    'badge_color' => '#059669',
                    'badge_bg' => '#ecfdf5',
                    'specialty' => 'Gastroenterology',
                    'title' => 'Gastroesophageal Reflux (GERD)',
                    'symptom' => 'Postprandial retrosternal burning pain, mild acid regurgitation, and epigastric fullness after meals.',
                    'query' => 'I feel a burning sensation in my chest and throat after meals with acid regurgitation'
                ],
                [
                    'severity_label' => 'Routine Care',
                    'badge_color' => '#059669',
                    'badge_bg' => '#ecfdf5',
                    'specialty' => 'Psychiatry',
                    'title' => 'Generalized Anxiety Symptoms',
                    'symptom' => 'Restlessness, mild somatic tension, difficulty relaxing, and occasional autonomic arousal.',
                    'query' => 'I feel persistent restlessness, muscle tension, racing thoughts, and rapid heart rate'
                ],
                [
                    'severity_label' => 'Routine Care',
                    'badge_color' => '#059669',
                    'badge_bg' => '#ecfdf5',
                    'specialty' => 'Musculoskeletal',
                    'title' => 'Mechanical Lumbar Strain',
                    'symptom' => 'Localized lower back stiffness and muscle tenderness exacerbated by prolonged sitting or bending.',
                    'query' => 'I have localized lower back stiffness that sharpens when bending forward or lifting objects'
                ],
                [
                    'severity_label' => 'Routine Care',
                    'badge_color' => '#059669',
                    'badge_bg' => '#ecfdf5',
                    'specialty' => 'Dermatology',
                    'title' => 'Atopic Dermatitis & Eczema',
                    'symptom' => 'Pruritic dry skin patches and localized erythema predominantly in flexural creases.',
                    'query' => 'I have intensely itchy, dry, and red inflamed skin patches in the creases of my elbows and knees'
                ],
                [
                    'severity_label' => 'Routine Care',
                    'badge_color' => '#059669',
                    'badge_bg' => '#ecfdf5',
                    'specialty' => 'Otolaryngology',
                    'title' => 'Allergic Rhinitis & Sinonasal Congestion',
                    'symptom' => 'Clear watery rhinorrhea, paroxysmal sneezing, nasal mucosal itching, and morning congestion.',
                    'query' => 'Frequent sneezing fits, clear runny nose, and itchy watery eyes in the morning'
                ],
                [
                    'severity_label' => 'Routine Care',
                    'badge_color' => '#059669',
                    'badge_bg' => '#ecfdf5',
                    'specialty' => 'Sleep Medicine',
                    'title' => 'Sleep Initiation Insomnia',
                    'symptom' => 'Difficulty initiating sleep exceeding 30 minutes, unrefreshing rest, and daytime lethargy.',
                    'query' => 'Trouble falling asleep at night with racing thoughts and daytime grogginess'
                ],
            ];

            $localizedCasePath = resource_path('clinical-cases-localized.json');
            $localizedCaseData = is_file($localizedCasePath)
                ? (json_decode(file_get_contents($localizedCasePath), true) ?: []) : [];
            $clinicalCaseData = collect($allClinicalTopics)->mapWithKeys(function ($topic) use ($localizedCaseData) {
                return [$topic['title'] => ['en' => $topic] + ($localizedCaseData[$topic['title']] ?? [])];
            })->all();

            // Randomize topics on each load to keep content fresh and dynamic
            $displayedTopics = collect($allClinicalTopics)->shuffle()->take(12);
        @endphp

        {{-- Document Dossier Cards with Raised Top-Left Tab --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 reveal" data-delay="100">
            @foreach($displayedTopics as $topic)
                <button type="button" data-case-key="{{ $topic['title'] }}" onclick="pharmasisSelectCase(this)" class="doc-inquiry-card group"
                    aria-label="Select example: {{ $topic['title'] }}">

                    {{-- Raised Top-Left Document Tab / Ear --}}
                    <div class="flex items-end">
                        <div class="doc-tab-ear">
                            <span
                                class="text-[9px] font-bold tracking-wider uppercase text-slate-600 group-hover:text-teal-900 transition-colors" data-case-field="specialty">
                                {{ $topic['specialty'] }}
                            </span>
                        </div>
                    </div>

                    {{-- Main Document Card Body --}}
                    <div class="doc-tab-body flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2.5">
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded"
                                    style="color: {{ $topic['badge_color'] }}; background: {{ $topic['badge_bg'] }};" data-case-field="severity_label">
                                    {{ $topic['severity_label'] }}
                                </span>
                                <span class="text-[10px] font-mono font-semibold text-slate-400">
                                    <span data-case-static="file">FILE</span> #{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                                </span>
                            </div>
                            <h3
                                class="text-xs font-bold text-slate-900 leading-snug mb-1.5 group-hover:text-teal-800 transition-colors" data-case-field="title">
                                {{ $topic['title'] }}
                            </h3>
                            <p class="text-[11px] text-slate-600 leading-relaxed line-clamp-3" data-case-field="symptom">
                                {{ $topic['symptom'] }}
                            </p>
                        </div>
                        <div
                            class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[10px] font-semibold text-slate-400 group-hover:text-teal-700 transition-colors">
                            <span data-case-static="intake">Example intake</span>
                            <span class="flex items-center gap-1 font-bold text-teal-800" data-case-static="action">Select file →</span>
                        </div>
                    </div>
                </button>
            @endforeach
        </div>

        <p class="text-center text-xs text-slate-600 mt-8 reveal" data-delay="200" data-case-static="disclaimer">
            Illustrative examples, not validated diagnoses or patient records. Consult a licensed clinician for medical decisions.
        </p>

    </section>

    {{-- ══════════════════════ CONTINUOUS MEDICINE CATALOG CAROUSEL ══════════════════════ --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 pb-24" id="section-medicines" x-data="{
                    quickModalOpen: false,
                    selectedDrug: null,
                    humanizedDrug: null,
                    contextLang: (window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en'),
                    contextLangOpen: false,
                    get availableLangs() {
                        return window.PharmasisI18n ? window.PharmasisI18n.languages : [];
                    },
                    openDetailModal(drug) {
                        this.contextLang = window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en';
                        this.selectedDrug = drug;
                        this.humanizedDrug = window.PharmasisI18n ? window.PharmasisI18n.humanizeDrug(drug, this.contextLang) : drug;
                        this.quickModalOpen = true;
                    },
                    switchContextLang(code) {
                        this.contextLang = code;
                        this.contextLangOpen = false;
                        if (this.selectedDrug && window.PharmasisI18n) {
                            this.humanizedDrug = window.PharmasisI18n.humanizeDrug(this.selectedDrug, code);
                        }
                    },
                    init() {
                        window.addEventListener('pharmasis:languageChanged', (e) => {
                            this.contextLang = e.detail.lang;
                            if (this.selectedDrug && window.PharmasisI18n) {
                                this.humanizedDrug = window.PharmasisI18n.humanizeDrug(this.selectedDrug, e.detail.lang);
                            }
                        });
                    }
                }">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-end justify-between mb-6 gap-4 reveal" data-delay="0">
            <div>
                <div class="flex items-center gap-2 mb-2">
                    <p class="text-[10px] sm:text-[11px] font-bold text-teal-800 uppercase tracking-[0.16em]"
                        data-i18n="med_repo_badge">Active Medicine Repository</p>
                </div>
                <h2 class="display-roman text-2xl sm:text-3xl md:text-4xl text-ink-900 leading-tight">
                    <span data-i18n="med_repo_title_1">Continuous pharmacological</span>
                    <span class="display-italic text-primary" data-i18n="med_repo_title_2">catalog stream</span>
                </h2>
                <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-lg" data-i18n="med_repo_desc">
                    Hover anywhere over the catalog to pause and inspect formulations in detail.
                </p>
            </div>

            <div class="flex items-center gap-2.5 sm:gap-3 flex-wrap">
                <span
                    class="text-[10px] sm:text-[11px] font-medium text-slate-400 bg-white/80 border border-slate-200 px-3 py-1.5 rounded-full shadow-sm"
                    data-i18n="med_repo_autoscroll">
                    Auto-scrolling · Hover to pause
                </span>
                <a href="{{ route('drugs.search') }}"
                    class="px-4 sm:px-5 py-2 rounded-full text-xs font-semibold bg-teal-700 hover:bg-teal-800 text-white shadow-sm inline-flex items-center gap-1.5 transition-colors">
                    <span data-i18n="med_repo_browse_btn">Browse Full Directory</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>
        </div>

        @include('partials.catalog-source-status', ['hasCatalogResults' => $featured->isNotEmpty()])

        @if($featured->isNotEmpty())
        {{-- Infinite Smooth Auto-Scroll Track (Glassmorphism Cards) --}}
        <div class="med-marquee-container reveal" data-delay="100">
            <div class="med-marquee-track">
                @php
                    $drugList = array_merge($featured->all(), $featured->all());
                @endphp

                @foreach($drugList as $drug)
                    @php
                        $isDto = $drug instanceof \App\DTOs\DrugDTO;
                        $name = $drug->name ?? 'Unknown Medicine';
                        $generic = $drug->generic_name ?? '';
                        $drugClass = $drug->drug_class ?? 'Therapeutic Agent';
                        $rawUses = $isDto ? $drug->uses : \App\Models\Drug::cleanField($drug->uses);
                        $usesText = !empty($rawUses) ? $rawUses : 'Clinical monograph details available upon inspection.';
                        $sideEffects = $isDto ? ($drug->side_effects ?? '') : \App\Models\Drug::cleanField($drug->side_effects ?? '');
                        $href = $isDto ? route('drugs.show_fda', $drug->slug ?? Str::slug($name)) : route('drugs.show', $drug->id);
                        $initials = strtoupper(substr($name, 0, 2));

                        $drugJson = [
                            'id' => $drug->id ?? null,
                            'name' => $name,
                            'generic' => $generic,
                            'class' => $drugClass,
                            'uses' => $rawUses,
                            'side_effects' => $sideEffects,
                            'url' => $href,
                            'is_fda' => !empty($drug->is_fda),
                            'translated' => !empty($drug->translated)
                        ];
                    @endphp

                    <div class="med-card p-5 flex flex-col justify-between">
                        <div>
                            {{-- Header --}}
                            <div class="flex items-start justify-between gap-2 mb-3">
                                <span
                                    class="text-[10px] font-bold text-teal-800 bg-teal-50 px-2.5 py-1 rounded-md border border-teal-100">
                                    {{ $initials }} · RX
                                </span>
                                <span
                                    class="text-[10px] font-semibold px-2 py-0.5 rounded bg-slate-100/90 text-slate-700 max-w-[170px] truncate border border-slate-200">
                                    {{ $drugClass }}
                                </span>
                            </div>

                            {{-- Name --}}
                            <h3
                                class="font-bold text-slate-900 text-sm leading-snug mb-1 line-clamp-1 hover:text-teal-700 transition-colors">
                                <a href="{{ $href }}">{{ $name }}</a>
                            </h3>
                            <p class="text-xs text-slate-400 italic mb-2.5 truncate">
                                {{ $generic ?: 'Standard Formulation' }}
                            </p>

                            {{-- Description --}}
                            <p class="text-xs text-slate-600 leading-relaxed line-clamp-3 mb-4">
                                {{ Str::limit($usesText, 105) }}
                            </p>
                        </div>

                        {{-- Card Actions --}}
                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                            <button @click="openDetailModal({{ json_encode($drugJson) }})" type="button"
                                class="text-xs font-semibold text-teal-800 hover:text-teal-900 hover:bg-teal-50 px-2.5 py-1.5 rounded-lg transition-colors"
                                data-i18n-title="med_repo_quick_info">
                                <span data-i18n="med_repo_quick_info">Quick Info</span>
                            </button>

                            <a href="{{ $href }}"
                                class="text-xs font-bold text-slate-700 hover:text-teal-700 inline-flex items-center gap-1 transition-colors">
                                <span data-i18n="med_repo_monograph">Monograph</span>
                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        @endif

        {{-- Quick View Modal (Alpine) — AI Humanized + In-Modal Language Switcher --}}
        <div x-show="quickModalOpen" x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 transform scale-95" x-transition:enter-end="opacity-100 transform scale-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100 transform scale-100"
            x-transition:leave-end="opacity-0 transform scale-95"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm"
            style="display: none;">

            <div @click.away="quickModalOpen = false"
                class="bg-white/95 backdrop-blur-xl rounded-2xl sm:rounded-3xl max-w-2xl lg:max-w-3xl w-full max-h-[88vh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-white/90 relative transform transition-all">
                <template x-if="humanizedDrug">
                    <div class="flex flex-col">
                        {{-- Modal Header Bar --}}
                        <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 mb-1 flex-wrap">
                                    <span
                                        class="text-[9.5px] font-bold uppercase tracking-wider text-teal-800 bg-teal-50 px-2 py-0.5 rounded-md border border-teal-200"
                                        x-text="humanizedDrug.displayClass || humanizedDrug.class"></span>
                                    <div class="badge-antigravity-ai px-2 py-0.5 rounded-full flex items-center gap-1 text-[9.5px] font-bold">
                                        <svg class="w-2.5 h-2.5 text-indigo-600 animate-spin" style="animation-duration: 9s;" fill="none" viewBox="0 0 24 24">
                                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 2v4m0 12v4M4.93 4.93l2.83 2.83m8.48 8.48l2.83 2.83M2 12h4m12 0h4M4.93 19.07l2.83-2.83m8.48-8.48l2.83-2.83" />
                                        </svg>
                                        <span class="text-antigravity-gradient" data-i18n="med_repo_ai_badge">AI Humanized</span>
                                    </div>
                                </div>
                                <h3 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight leading-snug" x-text="humanizedDrug.name"></h3>
                                <p class="text-xs text-slate-500 italic mt-0.5 truncate"
                                    x-text="humanizedDrug.displayGeneric || (humanizedDrug.generic ? 'Generic: ' + humanizedDrug.generic : 'Standard Formulation')"></p>
                            </div>

                            <div class="flex items-center gap-1.5 flex-shrink-0">
                                {{-- In-Modal Context Language Switcher --}}
                                <div class="relative" @click.outside="contextLangOpen = false">
                                    <button type="button" @click="contextLangOpen = !contextLangOpen"
                                        class="flex items-center gap-1.5 text-[11px] font-bold text-teal-800 bg-white border border-teal-200 px-2.5 py-1 rounded-lg hover:bg-teal-50 transition-colors shadow-sm focus:outline-none">
                                        <svg class="w-3 h-3 text-teal-700 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                                        </svg>
                                        <span class="uppercase font-mono tracking-wider font-bold" x-text="contextLang.toUpperCase()"></span>
                                        <svg class="w-2.5 h-2.5 text-teal-500 transition-transform duration-200" :class="{ 'rotate-180': contextLangOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div x-show="contextLangOpen" x-cloak
                                        x-transition:enter="transition ease-out duration-150"
                                        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                        x-transition:leave="transition ease-in duration-100"
                                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                        x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                        class="absolute right-0 top-full mt-1.5 w-44 rounded-xl p-1 z-50 shadow-xl border border-slate-200/80 max-h-56 overflow-y-auto"
                                        style="background: rgba(255,255,255,0.98); backdrop-filter: blur(16px);">
                                        <template x-for="lang in availableLangs" :key="lang.code">
                                            <button type="button" @click="switchContextLang(lang.code)"
                                                class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs transition-colors"
                                                :class="contextLang === lang.code ? 'bg-teal-50 text-teal-800 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium'">
                                                <span class="w-5 text-center text-[9px] font-bold font-mono uppercase bg-slate-100 text-slate-600 border border-slate-200 rounded px-0.5" x-text="lang.code"></span>
                                                <span class="truncate" x-text="lang.native"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                {{-- Close Button --}}
                                <button @click="quickModalOpen = false"
                                    class="text-slate-400 hover:text-slate-700 p-1.5 rounded-lg hover:bg-slate-100 transition-colors"
                                    aria-label="Close modal">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <p x-show="humanizedDrug.sourceTextNotLocalized" class="text-xs text-slate-600 mt-2" x-text="window.PharmasisI18n?.translations[contextLang]?.med_repo_original_language || 'Medical reference text is displayed in its original language.'"></p>
                        {{-- Essential Compact 2-Column Grid --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 my-4">
                            {{-- Card 1: Therapeutic Indications --}}
                            <div class="p-4 rounded-xl bg-white border border-slate-200 flex flex-col">
                                <div class="flex items-center gap-2 mb-2">
                                    <div class="w-6 h-6 rounded-md bg-teal-600/10 text-teal-700 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                        </svg>
                                    </div>
                                    <h4 class="font-bold text-teal-950 uppercase tracking-wider text-[10.5px]"
                                        data-i18n="med_repo_indications">Therapeutic Indications</h4>
                                </div>
                                <p class="text-slate-700 text-xs leading-relaxed flex-1"
                                    x-text="humanizedDrug.displayUses || humanizedDrug.uses"></p>
                            </div>

                            {{-- Card 2: Adverse Effects & Precautions --}}
                            <div class="p-4 rounded-xl bg-white border border-slate-200 flex flex-col">
                                <div class="flex items-center gap-2 mb-2">
                                    <div class="w-6 h-6 rounded-md bg-amber-600/10 text-amber-700 flex items-center justify-center flex-shrink-0">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                        </svg>
                                    </div>
                                    <h4 class="font-bold text-amber-950 uppercase tracking-wider text-[10.5px]"
                                        data-i18n="med_repo_adverse">Adverse Effects &amp; Precautions</h4>
                                </div>
                                <p class="text-amber-900/90 text-xs leading-relaxed flex-1"
                                    x-text="humanizedDrug.displaySideEffects || humanizedDrug.side_effects || 'Consult a healthcare professional regarding potential adverse reactions.'"></p>
                            </div>
                        </div>

                        {{-- Modal Footer Actions --}}
                        <div class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-3 border-t border-slate-100">
                            <div class="flex items-center gap-1.5 text-[10.5px] text-slate-400">
                                <svg class="w-3 h-3 text-teal-600 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd"
                                        d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                        clip-rule="evenodd" />
                                </svg>
                                <span data-i18n="med_repo_reference_only">Reference excerpt · not clinically verified</span>
                            </div>

                            <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                                <button
                                    @click="pharmasisFillCondition('Provide comprehensive clinical details for ' + humanizedDrug.name + ' (' + (humanizedDrug.generic || '') + ')'); quickModalOpen = false;"
                                    class="px-3.5 py-1.5 rounded-xl text-xs font-semibold bg-teal-50 text-teal-800 hover:bg-teal-100 transition-colors shadow-sm"
                                    data-i18n="med_repo_analyze_btn">
                                    Analyze with MediCheck
                                </button>
                                <a :href="humanizedDrug.url"
                                    class="px-4 py-1.5 rounded-xl text-xs font-semibold bg-gradient-to-r from-teal-700 to-teal-800 text-white hover:from-teal-800 hover:to-teal-900 shadow-sm transition-all inline-flex items-center gap-1">
                                    <span data-i18n="med_repo_open_monograph">Full Monograph</span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

    </section>

    {{-- MediCore architecture uses a reviewed illustrative catalog, not treatment instructions. --}}
    @php
        $architecturePath = resource_path('medicore-architecture-localized.json');
        $architectureData = is_file($architecturePath)
            ? (json_decode(file_get_contents($architecturePath), true) ?: []) : [];
    @endphp

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20 overflow-hidden" id="section-how" x-data="medicoreArchitecture()">
        <style>
            #section-how .mc-workflow { max-width: 1050px; margin-inline: auto; }
            #section-how .mc-toolbar { display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-block: 0 18px; border-bottom: 1px solid #dbe5e5; }
            #section-how .mc-mode-switch { display: flex; align-items: center; flex-wrap: wrap; gap: 16px 28px; }
            #section-how .mc-mode { display: inline-flex; align-items: center; gap: 8px; padding: 8px 0; position: relative; color: #64748b; font-size: 13px; font-weight: 600; text-align: start; }
            #section-how .mc-mode::after { position: absolute; content: ""; height: 2px; inset-inline: 0; bottom: 0; background: transparent; border-radius: 2px; }
            #section-how .mc-mode.is-current { color: #0f766e; }
            #section-how .mc-mode.is-current::after { background: #0f766e; }
            #section-how .mc-flow-controls { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 8px 0 8px 12px; font-size: 12px; font-weight: 600; color: #145e59; white-space: nowrap; }
            #section-how button:focus-visible { outline: 2px solid #0f766e; outline-offset: 5px; border-radius: 4px; }
            #section-how .mc-canvas { position: relative; height: 320px; isolation: isolate; margin-block: 12px 4px; }
            #section-how .mc-orbit { pointer-events: none; position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; }
            #section-how .mc-orbit-mobile { display: none; }
            #section-how .mc-track { fill: none; stroke: #b8ceca; stroke-width: 1.7; vector-effect: non-scaling-stroke; stroke-linecap: round; }
            #section-how .mc-track.is-passed { stroke: #448e82; stroke-width: 2; }
            #section-how .mc-track.is-next { stroke: #0f766e; stroke-dasharray: 5 7; animation: mc-stream 1.4s linear infinite; }
            #section-how .mc-canvas.is-paused .mc-track { animation-play-state: paused; }
            @keyframes mc-stream { to { stroke-dashoffset: -24; } }
            #section-how .mc-step { position: absolute; inset-inline-start: var(--x); top: var(--y); transform: translate(-50%, -25px); width: 23%; display: flex; flex-direction: column; align-items: center; gap: 12px; text-align: center; color: #475569; background: transparent; z-index: 1; }
            [dir=rtl] #section-how .mc-step { transform: translate(50%, -25px); }
            [dir=rtl] #section-how .mc-orbit { transform: scaleX(-1); }
            #section-how .mc-step:nth-of-type(1) { --x: 12.5%; --y: 25%; }
            #section-how .mc-step:nth-of-type(2) { --x: 37.5%; --y: 60%; }
            #section-how .mc-step:nth-of-type(3) { --x: 62.5%; --y: 25%; }
            #section-how .mc-step:nth-of-type(4) { --x: 87.5%; --y: 60%; }
            #section-how .mc-node { width: 50px; height: 50px; border: 1px solid #b8ceca; background: #fcfefd; color: #547a75; display: grid; place-items: center; border-radius: 50%; font: 600 13px ui-monospace, monospace; transition: background .3s ease, color .3s ease, box-shadow .3s ease, transform .3s ease; flex-shrink: 0; }
            #section-how .mc-stage-title { font-size: 13px; line-height: 1.45; font-weight: 600; overflow-wrap: anywhere; max-width: 100%; background: #fcfefd; padding: 3px 6px; border-radius: 4px; }
            #section-how .mc-step.is-active .mc-node { background: #0f766e; color: #fff; border-color: #0f766e; box-shadow: 0 0 0 7px #d7ebe6; transform: scale(1.05); }
            #section-how .mc-step.is-active .mc-stage-title { color: #115e59; }
            #section-how .mc-step.is-passed .mc-node { color: #115e59; background: #eaf5f1; border-color: #7eb3a8; }
            #section-how .mc-details { padding-block: 24px 6px; border-top: 1px solid #dbe5e5; }
            #section-how .mc-detail-grid { display: grid; grid-template-columns: minmax(0, .85fr) minmax(0, 1.15fr); gap: 24px 42px; }
            #section-how .mc-detail-heading { display: flex; align-items: start; gap: 12px; }
            #section-how .mc-detail-heading .mc-node { width: 34px; height: 34px; font-size: 11px; }
            #section-how .mc-details h4 { color: #134e4a; font-weight: 600; font-size: 13px; }
            #section-how .mc-detail-caption { color: #64748b; font-size: 11px; font-weight: 600; margin-bottom: 6px; }
            #section-how .mc-output { padding-block: 12px; border-top: 1px solid #dbe5e5; }
            #section-how .mc-output:first-of-type { border-top: 0; padding-top: 0; }
            #section-how .mc-output ul { list-style: disc; padding-inline-start: 18px; color: #52616b; }
            @media (max-width: 639px) {
                #section-how .mc-toolbar { flex-wrap: wrap; gap: 8px; }
                #section-how .mc-mode-switch { gap: 12px 18px; }
                #section-how .mc-mode { font-size: 12px; }
                #section-how .mc-canvas { height: 510px; margin-block: 20px 0; }
                #section-how .mc-orbit-desktop { display: none; }
                #section-how .mc-orbit-mobile { display: block; }
                #section-how .mc-step { width: 48%; }
                #section-how .mc-step:nth-of-type(1) { --x: 27%; --y: 8%; }
                #section-how .mc-step:nth-of-type(2) { --x: 73%; --y: 31%; }
                #section-how .mc-step:nth-of-type(3) { --x: 27%; --y: 54%; }
                #section-how .mc-step:nth-of-type(4) { --x: 73%; --y: 77%; }
                #section-how .mc-detail-grid { grid-template-columns: 1fr; gap: 20px; }
            }
            @media (prefers-reduced-motion: reduce) {
                #section-how .mc-track { animation: none; }
                #section-how .mc-node { transition: none; }
                #section-how .mc-dot { display: none; }
            }
        </style>

        <header class="text-center mb-8 sm:mb-10">
            <p class="text-[11px] font-semibold text-teal-800 uppercase tracking-[.16em] mb-3" x-text="labels[0]">MediCore Architecture</p>
            <h2 class="display-roman text-2xl sm:text-3xl md:text-4xl lg:text-5xl text-ink-900 leading-tight max-w-3xl mx-auto" x-text="labels[1]">MediCore Clinical Architecture</h2>
            <p class="mt-3 text-sm leading-relaxed text-slate-600 max-w-2xl mx-auto" x-text="labels[2]">Three layers illustrate how Pharmasis organizes references and pre-consultation information. Examples are not clinical validation.</p>
        </header>

        <p x-show="!modes.length" class="text-sm text-slate-600 text-center" x-text="labels[4]"></p>
        <div class="mc-workflow" x-show="modes.length" x-cloak>
            <div class="mc-toolbar">
                <div class="mc-mode-switch" role="group" :aria-label="labels[3]">
                    <template x-for="(mode, mIdx) in modes" :key="mode.id">
                        <button type="button" class="mc-mode" :class="{ 'is-current': activeMode === mIdx }"
                            @click="choose(mIdx, 0)" :aria-pressed="activeMode === mIdx">
                            <span class="font-mono text-[10px]" x-text="String(mIdx + 1).padStart(2, '0')"></span>
                            <span x-text="['MediFacts', 'MediCheck', 'MediCombo'][mIdx]"></span>
                        </button>
                    </template>
                </div>
                <button type="button" class="mc-flow-controls" @click="togglePlay()"
                    :aria-label="playing ? labels[5] : labels[6]">
                    <svg x-show="playing" aria-hidden="true" width="14" height="14" viewBox="0 0 16 16" fill="none"><path d="M5 3v10M11 3v10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    <svg x-show="!playing" aria-hidden="true" width="14" height="14" viewBox="0 0 16 16" fill="none"><path d="M5 3l8 5-8 5V3Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                    <span x-text="playing ? labels[5] : labels[6]"></span>
                </button>
            </div>
            <div class="mc-canvas" :class="{ 'is-paused': !playing }" :aria-label="active?.title">
                <svg class="mc-orbit mc-orbit-desktop" viewBox="0 0 1000 320" preserveAspectRatio="none" aria-hidden="true">
                    <path class="mc-track" :class="{ 'is-passed': activeStage > 0, 'is-next': activeStage === 0 && playing }" d="M125 80 C240 80 260 192 375 192"/>
                    <path class="mc-track" :class="{ 'is-passed': activeStage > 1, 'is-next': activeStage === 1 && playing }" d="M375 192 C490 192 510 80 625 80"/>
                    <path class="mc-track" :class="{ 'is-passed': activeStage > 2, 'is-next': activeStage === 2 && playing }" d="M625 80 C740 80 760 192 875 192"/>
                    <circle class="mc-dot" x-show="playing && activeStage === 0" r="4" fill="#0f766e"><animateMotion dur="2.4s" repeatCount="indefinite" path="M125 80 C240 80 260 192 375 192"/></circle>
                    <circle class="mc-dot" x-show="playing && activeStage === 1" r="4" fill="#0f766e"><animateMotion dur="2.4s" repeatCount="indefinite" path="M375 192 C490 192 510 80 625 80"/></circle>
                    <circle class="mc-dot" x-show="playing && activeStage === 2" r="4" fill="#0f766e"><animateMotion dur="2.4s" repeatCount="indefinite" path="M625 80 C740 80 760 192 875 192"/></circle>
                </svg>
                <svg class="mc-orbit mc-orbit-mobile" viewBox="0 0 400 510" preserveAspectRatio="none" aria-hidden="true">
                    <path class="mc-track" :class="{ 'is-passed': activeStage > 0, 'is-next': activeStage === 0 && playing }" d="M108 40.8 C190 40.8 210 158.1 292 158.1"/>
                    <path class="mc-track" :class="{ 'is-passed': activeStage > 1, 'is-next': activeStage === 1 && playing }" d="M292 158.1 C210 158.1 190 275.4 108 275.4"/>
                    <path class="mc-track" :class="{ 'is-passed': activeStage > 2, 'is-next': activeStage === 2 && playing }" d="M108 275.4 C190 275.4 210 392.7 292 392.7"/>
                    <circle class="mc-dot" x-show="playing && activeStage === 0" r="4" fill="#0f766e"><animateMotion dur="2.4s" repeatCount="indefinite" path="M108 40.8 C190 40.8 210 158.1 292 158.1"/></circle>
                    <circle class="mc-dot" x-show="playing && activeStage === 1" r="4" fill="#0f766e"><animateMotion dur="2.4s" repeatCount="indefinite" path="M292 158.1 C210 158.1 190 275.4 108 275.4"/></circle>
                    <circle class="mc-dot" x-show="playing && activeStage === 2" r="4" fill="#0f766e"><animateMotion dur="2.4s" repeatCount="indefinite" path="M108 275.4 C190 275.4 210 392.7 292 392.7"/></circle>
                </svg>
                <template x-for="(stage, sIdx) in (active?.stages || [])" :key="active.id + ':' + stage.num">
                    <button type="button" class="mc-step" @click="choose(activeMode, sIdx)"
                        :class="{ 'is-active': activeStage === sIdx, 'is-passed': sIdx < activeStage }"
                        :aria-pressed="activeStage === sIdx" :aria-label="active.title + ': ' + stage.title">
                        <span class="mc-node" x-text="stage.num"></span>
                        <span class="mc-stage-title" x-text="stage.title"></span>
                    </button>
                </template>
            </div>

            <div class="mc-details" aria-live="off">
                <div class="mc-detail-grid">
                    <div class="min-w-0">
                        <p class="mc-detail-caption" x-text="active?.title"></p>
                        <p class="text-sm font-medium text-slate-800 leading-relaxed mb-4" x-text="active?.summary"></p>
                        <div class="mc-detail-heading mb-5">
                            <span class="mc-node flex-shrink-0" x-text="currentStage?.num"></span>
                            <div class="min-w-0">
                                <h4 x-text="currentStage?.title"></h4>
                                <p class="mt-1 text-sm text-slate-600 leading-relaxed" x-text="currentStage?.desc"></p>
                            </div>
                        </div>
                        <p class="mc-detail-caption" x-text="labels[7]"></p>
                        <p class="text-sm text-slate-600 leading-relaxed" x-text="active?.sampleInput"></p>
                    </div>
                    <div class="min-w-0">
                        <p class="mc-detail-caption" x-text="labels[8]"></p>
                        <template x-for="(out, oIdx) in (active?.outputs || [])" :key="oIdx">
                            <div class="mc-output">
                                <p class="text-[11px] font-semibold text-teal-800" x-text="out.role"></p>
                                <h4 class="mt-1" x-text="out.title"></h4>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600" x-text="out.summary"></p>
                                <ul class="mt-2 space-y-1 text-xs leading-relaxed">
                                    <template x-for="(point, pIdx) in out.points" :key="pIdx">
                                        <li x-text="point"></li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ══════════════════════ CORE MISSION & VALUES (UNIFIED SINGLE GLASS PANEL) ══════════════════════ --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20" id="section-goals">

        <div class="relative rounded-3xl overflow-hidden p-6 sm:p-10 lg:p-14 border border-white/90 reveal" data-delay="0"
            style="background: rgba(255, 255, 255, 0.75); backdrop-filter: blur(28px); -webkit-backdrop-filter: blur(28px); box-shadow: 0 24px 60px rgba(15, 118, 110, 0.08), 0 1px 0 rgba(255, 255, 255, 1) inset;">

            {{-- Subtle ambient glow --}}
            <div class="absolute -top-24 -right-24 w-96 h-96 bg-teal-500/10 rounded-full blur-3xl pointer-events-none">
            </div>
            <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none">
            </div>

            <div class="relative z-10">
                {{-- Top Header & Overview --}}
                <div class="max-w-3xl mb-8 sm:mb-12">
                    <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-[10px] sm:text-[11px] font-semibold mb-3.5 glass-soft text-teal-800 uppercase tracking-[0.16em]"
                        data-i18n="mission_badge">
                        Clinical Integrity
                    </div>
                    <h2 class="display-roman text-2xl sm:text-3xl md:text-4xl lg:text-5xl text-ink-900 leading-tight mb-3 sm:mb-4"
                        data-i18n="mission_title">
                        Our approach to clinical integrity
                    </h2>
                    <p class="text-xs sm:text-base md:text-lg text-slate-600 leading-relaxed" data-i18n="mission_desc">
                        Pharmasis helps people prepare for healthcare consultations and explore medicine references. Our focus is clear information, traceable sources and responsible use of AI. Clinical decisions remain with qualified healthcare professionals.
                    </p>
                </div>

                {{-- 3 Key Pillars (Simple, clean typography layout - no nested cards) --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8 pt-6 sm:pt-8 border-t border-slate-200/80">
                    <div>
                        <span
                            class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-teal-700 block mb-1.5 sm:mb-2">01</span>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 mb-1.5" data-i18n="pillar_1_title">Traceable
                            Reference Sources</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-3" data-i18n="pillar_1_desc">
                            Approximately 16,000 historical WebMD entries and 67,000 OpenFDA label records form a collection of about 83,000 raw reference entries. Deduplication, licensing and pharmacist review are pending.
                        </p>
                    </div>

                    <div>
                        <span
                            class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-teal-700 block mb-1.5 sm:mb-2">02</span>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 mb-1.5" data-i18n="pillar_2_title">
                            Rule-Based Safety Triage</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed" data-i18n="pillar_2_desc">
                            Draft urgency screening designed to surface warning signs before AI synthesis; pending formal clinician review.
                        </p>
                    </div>

                    <div>
                        <span
                            class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-teal-700 block mb-1.5 sm:mb-2">03</span>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 mb-1.5" data-i18n="pillar_3_title">
                            Dual-Format Syntheses</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed" data-i18n="pillar_3_desc">
                            Produces easy-to-understand explanations for patients and concise summaries for physicians.
                        </p>
                    </div>
                </div>

                {{-- Clean Metrics Bar (honest, non-fabricated scope & status) --}}
                <div
                    class="grid grid-cols-2 sm:grid-cols-4 gap-4 sm:gap-6 pt-6 sm:pt-8 mt-6 sm:mt-8 border-t border-slate-200/60">
                    <div>
                        <span class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900">~83,000</span>
                        <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5 sm:mt-1" data-i18n="metric_1_label">Raw
                            Reference Entries</p>
                        <p class="text-[9px] text-slate-400 mt-0.5">Historical WebMD + openFDA (review pending)</p>
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900">Draft</span>
                        <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5 sm:mt-1" data-i18n="metric_2_label">Triage
                            Validation Status</p>
                        <p class="text-[9px] text-slate-400 mt-0.5">Clinician review required</p>
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900">EN / ID</span>
                        <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5 sm:mt-1" data-i18n="metric_3_label">Tested
                            Core Languages</p>
                        <p class="text-[9px] text-slate-400 mt-0.5">Pre-consultation support</p>
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900">Pilot</span>
                        <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5 sm:mt-1">Educational &amp; Pre-Consult</p>
                        <p class="text-[9px] text-slate-400 mt-0.5">Not medical diagnosis</p>
                    </div>
                </div>
            </div>

        </div>

    </section>

    @include('partials.home-pricing')

    {{-- ══════════════════════ AI HISTORY MODAL ══════════════════════ --}}
    @include('partials.medicheck-history')

    {{-- ══════════════════════ CTA CALLOUT (INTERACTIVE MOUSE-TRACKING GRID) ══════════════════════ --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20" id="section-cta">
        <div class="relative overflow-hidden rounded-3xl p-6 sm:p-12 md:p-16 text-center text-white"
            style="background: linear-gradient(135deg, #04181a 0%, #08383b 45%, #0f5256 80%, #156b70 100%); box-shadow: 0 24px 64px rgba(4, 24, 26, 0.35);"
            x-data="socialGrid()" @mousemove="handleMouseMove" x-ref="container">

            {{-- Interactive Grid Layer 1: Base grid --}}
            <div class="absolute inset-0 z-0 opacity-15 pointer-events-none">
                <svg class="w-full h-full text-teal-400">
                    <defs>
                        <pattern id="cta-grid-base" width="40" height="40" patternUnits="userSpaceOnUse" :x="gridOffsetX"
                            :y="gridOffsetY">
                            <path d="M 40 0 L 0 0 0 40" fill="none" stroke="currentColor" stroke-width="1" />
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#cta-grid-base)" />
                </svg>
            </div>

            {{-- Interactive Grid Layer 2: Mouse tracking spotlight --}}
            <div class="absolute inset-0 z-0 opacity-60 pointer-events-none transition-opacity duration-300"
                :style="`mask-image: radial-gradient(380px circle at ${mouseX}px ${mouseY}px, black, transparent); -webkit-mask-image: radial-gradient(380px circle at ${mouseX}px ${mouseY}px, black, transparent);`">
                <svg class="w-full h-full text-teal-200">
                    <defs>
                        <pattern id="cta-grid-active" width="40" height="40" patternUnits="userSpaceOnUse" :x="gridOffsetX"
                            :y="gridOffsetY">
                            <path d="M 40 0 L 0 0 0 40" fill="none" stroke="currentColor" stroke-width="1.5" />
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#cta-grid-active)" />
                </svg>
            </div>

            {{-- Ambient Blobs --}}
            <div class="absolute inset-0 pointer-events-none z-0">
                <div class="absolute -top-20 -right-20 w-80 h-80 rounded-full bg-teal-400/20 blur-[100px]"></div>
                <div class="absolute -bottom-20 -left-20 w-80 h-80 rounded-full bg-emerald-400/20 blur-[100px]"></div>
            </div>

            {{-- Card Content --}}
            <div class="relative z-10 max-w-3xl mx-auto reveal" data-delay="0">
                <span
                    class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full text-[10px] sm:text-[11px] font-bold uppercase tracking-widest text-teal-300 bg-white/10 border border-white/15 backdrop-blur-md mb-4 sm:mb-6"
                    data-i18n="cta_badge">
                    Direct Health Navigation
                </span>

                <h2 class="display-roman text-2xl sm:text-3xl md:text-4xl lg:text-5xl leading-tight mb-3 sm:mb-4"
                    data-i18n="cta_title">
                    Healthcare Intelligence Platform
                </h2>

                <p class="text-xs sm:text-sm md:text-base text-teal-100/85 max-w-xl mx-auto mb-6 sm:mb-8 leading-relaxed"
                    data-i18n="cta_desc">
                    Search reference medicine entries, review potential drug interactions, and prepare structured pre-consultation symptom notes.
                </p>

                {{-- Single Action Button --}}
                <div class="flex items-center justify-center">
                    <a href="{{ route('home') }}#ceksehat-section"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-3 px-7 sm:px-9 py-3.5 sm:py-4 rounded-full text-xs sm:text-sm font-bold bg-white text-teal-950 hover:bg-slate-50 transition-all duration-300 shadow-[0_12px_36px_rgba(0,0,0,0.25)] hover:shadow-[0_20px_48px_rgba(0,0,0,0.35)] active:scale-95 group">
                        <span data-i18n="cta_btn">Launch MediCore Screening</span>
                        <svg class="w-4 h-4 text-teal-700 group-hover:translate-x-1 transition-transform" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </section>

@endsection

@push('scripts')
    @include('partials.hero-medicheck-id-scripts')
    @include('partials.facility-finder-script')

    <script>
        const architectureCatalog = {!! \Illuminate\Support\Js::from($architectureData) !!};
        const architectureLabels = {
            en: ['MediCore Architecture','MediCore Clinical Architecture','Three layers illustrate how Pharmasis organizes references and pre-consultation information. Examples are not clinical validation.','Workflow','Illustrative workflow is not available in this language yet.'],
            id: ['Arsitektur MediCore','Arsitektur Klinis MediCore','Tiga lapisan menggambarkan cara Pharmasis menata referensi dan informasi pra-konsultasi. Contoh ini bukan validasi klinis.','Alur kerja','Alur kerja ilustratif belum tersedia dalam bahasa ini.'],
            ja: ['MediCore アーキテクチャ','MediCore 臨床アーキテクチャ','3つの層は参考資料と診察前の情報を整理する仕組みの例です。臨床検証ではありません。','処理フロー','この言語の例はまだ利用できません。'],
            es: ['Arquitectura MediCore','Arquitectura clínica de MediCore','Tres capas ilustran cómo Pharmasis organiza referencias e información previa a la consulta. Los ejemplos no constituyen validación clínica.','Flujo de trabajo','El flujo ilustrativo aún no está disponible en este idioma.'],
            zh: ['MediCore 架构','MediCore 临床架构','三个层级展示 Pharmasis 如何组织参考资料和就诊前信息。示例不代表临床验证。','工作流程','此语言的示例流程暂不可用。'],
            ar: ['بنية MediCore','البنية السريرية لـ MediCore','توضح ثلاث طبقات كيفية تنظيم Pharmasis للمراجع ومعلومات ما قبل الاستشارة. الأمثلة ليست تحققًا سريريًا.','سير العمل','سير العمل التوضيحي غير متاح بهذه اللغة بعد.'],
            fr: ['Architecture MediCore','Architecture clinique de MediCore','Trois couches illustrent la façon dont Pharmasis organise les références et les données préalables à la consultation. Ces exemples ne constituent pas une validation clinique.','Parcours','Le parcours illustratif n’est pas encore disponible dans cette langue.'],
            de: ['MediCore-Architektur','Klinische MediCore-Architektur','Drei Ebenen veranschaulichen, wie Pharmasis Referenzen und Informationen vor einer Konsultation organisiert. Die Beispiele sind keine klinische Validierung.','Ablauf','Der illustrative Ablauf ist in dieser Sprache noch nicht verfügbar.'],
            ko: ['MediCore 아키텍처','MediCore 임상 아키텍처','세 단계는 Pharmasis가 참고 자료와 상담 전 정보를 정리하는 방법을 보여 줍니다. 예시는 임상 검증이 아닙니다.','작업 흐름','이 언어의 예시 흐름은 아직 제공되지 않습니다.'],
            pt: ['Arquitetura MediCore','Arquitetura clínica do MediCore','Três camadas ilustram como a Pharmasis organiza referências e informações pré-consulta. Os exemplos não constituem validação clínica.','Fluxo de trabalho','O fluxo ilustrativo ainda não está disponível neste idioma.'],
            ru: ['Архитектура MediCore','Клиническая архитектура MediCore','Три уровня показывают, как Pharmasis организует справочные материалы и сведения перед консультацией. Примеры не являются клинической валидацией.','Рабочий процесс','Иллюстративный процесс пока недоступен на этом языке.'],
        };

        const workflowControls = {
            en: ['Pause animation','Play animation','Sample query','Illustrative output'],
            id: ['Jeda animasi','Putar animasi','Contoh pertanyaan','Luaran ilustratif'],
            ja: ['アニメーションを一時停止','アニメーションを再生','入力例','出力例'],
            es: ['Pausar animación','Reproducir animación','Consulta de ejemplo','Resultado ilustrativo'],
            zh: ['暂停动画','播放动画','示例问题','示例输出'],
            ar: ['إيقاف الحركة مؤقتًا','تشغيل الحركة','سؤال نموذجي','مخرجات توضيحية'],
            fr: ['Mettre en pause','Reprendre l’animation','Exemple de question','Résultat illustratif'],
            de: ['Animation pausieren','Animation abspielen','Beispielanfrage','Beispielergebnis'],
            ko: ['애니메이션 일시 정지','애니메이션 재생','질문 예시','출력 예시'],
            pt: ['Pausar animação','Reproduzir animação','Consulta de exemplo','Resultado ilustrativo'],
            ru: ['Приостановить анимацию','Запустить анимацию','Пример запроса','Пример результата'],
        };
        function medicoreArchitecture() {
            return {
                activeMode: 0, activeStage: 0, modes: [], lang: 'en',
                playing: false, visible: true, timer: null, observer: null,
                languageListener: null, motionPreference: null, motionListener: null,
                get labels() {
                    return [...(architectureLabels[this.lang] || architectureLabels.en), ...(workflowControls[this.lang] || workflowControls.en)];
                },
                get active() { return this.modes[this.activeMode]; },
                get currentStage() { return this.active?.stages?.[this.activeStage]; },
                updateModes() {
                    this.lang = window.PharmasisI18n?.getLanguage() || 'en';
                    const catalog = architectureCatalog[this.lang] || {};
                    this.modes = ['medi_facts','medi_check','medi_combo'].filter(key => catalog[key]).map(key => ({id: key, ...catalog[key]}));
                    if (this.activeMode >= this.modes.length) this.activeMode = 0;
                    if (this.activeStage >= (this.active?.stages?.length || 0)) this.activeStage = 0;
                },
                choose(mode, stage) {
                    if (!this.modes[mode]?.stages?.[stage]) return;
                    this.activeMode = mode;
                    this.activeStage = stage;
                    this.playing = false;
                },
                advance() {
                    if (!this.modes.length || !this.active?.stages?.length) return;
                    if (this.activeStage + 1 < this.active.stages.length) {
                        this.activeStage += 1;
                    } else {
                        this.activeMode = (this.activeMode + 1) % this.modes.length;
                        this.activeStage = 0;
                    }
                },
                togglePlay() { this.playing = !this.playing; },
                init() {
                    this.updateModes();
                    this.motionPreference = window.matchMedia?.('(prefers-reduced-motion: reduce)');
                    this.playing = !this.motionPreference?.matches;
                    this.motionListener = event => { if (event.matches) this.playing = false; };
                    this.motionPreference?.addEventListener?.('change', this.motionListener);
                    this.languageListener = () => this.updateModes();
                    window.addEventListener('pharmasis:languageChanged', this.languageListener);
                    if (window.IntersectionObserver) {
                        this.observer = new IntersectionObserver(entries => {
                            this.visible = entries.some(entry => entry.isIntersecting);
                        });
                        this.visible = false;
                        this.observer.observe(this.$el);
                    }
                    this.timer = window.setInterval(() => {
                        if (this.playing && this.visible && !document.hidden) this.advance();
                    }, 4000);
                },
                destroy() {
                    if (this.timer !== null) window.clearInterval(this.timer);
                    this.observer?.disconnect();
                    if (this.languageListener) window.removeEventListener('pharmasis:languageChanged', this.languageListener);
                    if (this.motionListener) this.motionPreference?.removeEventListener?.('change', this.motionListener);
                },
            };
        }
        const clinicalCases = {!! \Illuminate\Support\Js::from($clinicalCaseData) !!};
        const caseLabels = {
            en: ['Illustrative symptom examples','Explore symptom scenarios','Explore sample symptom descriptions. Select one to fill MediCheck, then review and edit it before continuing.','FILE','Example intake','Select file →','Acute example','Evaluation example','Routine example','Illustrative examples, not validated diagnoses or patient records. Consult a licensed clinician for medical decisions.','Select example: '],
            id: ['Contoh gejala ilustratif','Jelajahi skenario gejala','Pelajari contoh deskripsi gejala. Pilih satu untuk mengisi MediCheck, lalu tinjau dan sunting sebelum melanjutkan.','KASUS','Contoh keluhan','Pilih kasus →','Contoh akut','Contoh evaluasi','Contoh rutin','Contoh ilustratif, bukan diagnosis tervalidasi atau rekam medis pasien. Konsultasikan keputusan medis dengan tenaga kesehatan.','Pilih contoh: '],
            ja: ['症状の例','症状のシナリオ','例を選ぶとMediCheckに入力されます。内容を確認し、編集してから進めてください。','症例','問診例','症例を選択 →','急性の例','評価の例','一般の例','説明用の例であり、検証済みの診断や患者記録ではありません。医療上の判断は医療専門家に相談してください。','例を選択: '],
            es: ['Ejemplos de síntomas','Explora casos ilustrativos','Selecciona un ejemplo para rellenar MediCheck. Revisa y edita el texto antes de continuar.','CASO','Ejemplo de consulta','Seleccionar caso →','Ejemplo agudo','Ejemplo de evaluación','Ejemplo rutinario','Ejemplos ilustrativos, no diagnósticos validados ni historiales de pacientes. Consulta a un profesional sanitario.','Seleccionar ejemplo: '],
            zh: ['症状示例','探索症状案例','选择一个示例以填写 MediCheck，继续前请核对和编辑。','案例','问诊示例','选择案例 →','急性示例','评估示例','常规示例','仅为说明性示例，不是经验证的诊断或患者病历。医疗决策请咨询专业医护人员。','选择示例：'],
            ar: ['أمثلة توضيحية للأعراض','استكشف سيناريوهات الأعراض','اختر مثالًا لملء MediCheck، ثم راجع النص وعدّله قبل المتابعة.','حالة','مثال استشارة','اختر الحالة ←','مثال حاد','مثال تقييم','مثال روتيني','أمثلة توضيحية وليست تشخيصات مؤكدة أو سجلات مرضى. استشر مختصًا صحيًا.','اختر مثالًا: '],
            fr: ['Exemples de symptômes','Explorer des situations de symptômes','Sélectionnez un exemple pour remplir MediCheck, puis relisez et modifiez le texte avant de continuer.','CAS','Exemple de consultation','Choisir le cas →','Exemple aigu','Exemple à évaluer','Exemple courant','Exemples illustratifs, non diagnostics validés ni dossiers de patients. Consultez un professionnel de santé.','Choisir un exemple : '],
            de: ['Beispiele für Symptome','Symptombeispiele erkunden','Wähle ein Beispiel für MediCheck und prüfe oder bearbeite den Text vor dem Fortfahren.','FALL','Beispiel einer Anfrage','Fall auswählen →','Akutes Beispiel','Beurteilungsbeispiel','Routinebeispiel','Veranschaulichende Beispiele, keine validierten Diagnosen oder Patientenakten. Konsultiere medizinisches Fachpersonal.','Beispiel auswählen: '],
            ko: ['증상 예시','증상 사례 살펴보기','예시를 선택해 MediCheck에 입력하고, 계속하기 전에 확인하고 수정하세요.','사례','문진 예시','사례 선택 →','급성 예시','평가 예시','일반 예시','설명용 예시이며 검증된 진단이나 환자 기록이 아닙니다. 의료 결정은 의료 전문가에게 문의하세요.','예시 선택: '],
            pt: ['Exemplos de sintomas','Explore cenários de sintomas','Escolha um exemplo para preencher o MediCheck e revise e edite o texto antes de continuar.','CASO','Exemplo de consulta','Selecionar caso →','Exemplo agudo','Exemplo de avaliação','Exemplo de rotina','Exemplos ilustrativos, não diagnósticos validados nem prontuários de pacientes. Consulte um profissional de saúde.','Escolher exemplo: '],
            ru: ['Примеры симптомов','Изучите примеры симптомов','Выберите пример для заполнения MediCheck, проверьте и отредактируйте текст перед продолжением.','СЛУЧАЙ','Пример обращения','Выбрать случай →','Острый пример','Пример оценки','Обычный пример','Иллюстративные примеры, а не подтверждённые диагнозы или истории болезни. Обратитесь к медицинскому специалисту.','Выбрать пример: '],
        };
        const caseStaticFields = ['badge','heading','description','file','intake','action','acute','moderate','routine','disclaimer','aria'];
        function localizedClinicalCase(card) {
            const lang = window.PharmasisI18n?.getLanguage() || 'en';
            const variants = clinicalCases[card.dataset.caseKey];
            return {lang, variant: variants?.[lang] || variants?.en, base: variants?.en, contentLang: variants?.[lang] ? lang : 'en'};
        }
        function renderClinicalCases() {
            const lang = window.PharmasisI18n?.getLanguage() || 'en';
            const labels = caseLabels[lang] || caseLabels.en;
            document.querySelectorAll('[data-case-static]').forEach(el => {
                const i = caseStaticFields.indexOf(el.dataset.caseStatic);
                if (i >= 0) el.textContent = labels[i];
            });
            document.querySelectorAll('[data-case-key]').forEach(card => {
                const {variant, base, contentLang} = localizedClinicalCase(card);
                if (!variant || !base) return;
                const severity = ({'Acute Triage': 6,'Moderate Eval': 7,'Routine Care': 8})[base.severity_label];
                card.querySelectorAll('[data-case-field]').forEach(el => {
                    const field = el.dataset.caseField;
                    el.textContent = field === 'severity_label' ? labels[severity] : (variant[field] || base[field] || '');
                    el.lang = field === 'severity_label' ? lang : contentLang;
                });
                card.setAttribute('aria-label', labels[10] + variant.title);
            });
        }
        function pharmasisSelectCase(card) {
            const {variant} = localizedClinicalCase(card);
            if (variant?.query) pharmasisFillCondition(variant.query);
        }
        window.addEventListener('pharmasis:languageChanged', renderClinicalCases);
        renderClinicalCases();
        document.addEventListener('DOMContentLoaded', renderClinicalCases);

        // ── Pre-fill symptom text and scroll smoothly ──
        function pharmasisFillCondition(query) {
            const section = document.getElementById('ceksehat-section');
            if (section) {
                section.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            setTimeout(() => {
                const root = document.getElementById('ceksehat-root');
                if (root && root._x_dataStack) {
                    const data = root._x_dataStack[0];
                    if (data) {
                        data.symptoms = query;
                        data.activeTab = 'text';
                        const ta = root.querySelector('[x-ref="symptomTextarea"]') || root.querySelector('textarea');
                        if (ta) {
                            ta.focus();
                            ta.value = query;
                        }
                    }
                }
                const textareas = document.querySelectorAll('textarea[placeholder*="symptom"], textarea[placeholder*="Describe"], textarea[placeholder*="Keluhan"]');
                textareas.forEach(ta => {
                    ta.value = query;
                    ta.dispatchEvent(new Event('input', { bubbles: true }));
                    ta.focus();
                });
            }, 500);
        }

        // ── Reveal on scroll observer ──
        (function initReveal() {
            if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const els = document.querySelectorAll('.reveal');
            const io = new IntersectionObserver((entries) => {
                entries.forEach(e => {
                    if (e.isIntersecting) {
                        const delay = parseInt(e.target.dataset.delay || 0);
                        setTimeout(() => e.target.classList.add('visible'), delay);
                        io.unobserve(e.target);
                    }
                });
            }, { threshold: 0.1 });
            els.forEach(el => {
                // Never blank content that's already visible on the first paint.
                if (el.getBoundingClientRect().top > window.innerHeight) {
                    el.classList.add('reveal-pending');
                    io.observe(el);
                }
            });
        })();
    </script>
@endpush