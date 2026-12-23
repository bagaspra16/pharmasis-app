{{-- MediCheck — scripts (screening flow + kiosk) --}}
<script>
    /* ══════════════ Infinite grid (mouse tracking + drift) ══════════════ */
    document.addEventListener('alpine:init', () => {
        Alpine.data('socialGrid', () => ({
            mouseX: -1000, mouseY: -1000,
            gridOffsetX: 0, gridOffsetY: 0,
            speedX: 0.5, speedY: 0.5,
            animationFrame: null,
            init() { this.animateGrid(); },
            destroy() { if (this.animationFrame) cancelAnimationFrame(this.animationFrame); },
            handleMouseMove(e) {
                const rect = this.$refs.container.getBoundingClientRect();
                this.mouseX = e.clientX - rect.left;
                this.mouseY = e.clientY - rect.top;
            },
            animateGrid() {
                this.gridOffsetX = (this.gridOffsetX + this.speedX) % 40;
                this.gridOffsetY = (this.gridOffsetY + this.speedY) % 40;
                this.animationFrame = requestAnimationFrame(() => this.animateGrid());
            }
        }));
    });

    /* ══════════════ Hero drug search ══════════════ */
    function heroSearchId() {
        return {
            query: '', results: [], open: false, loading: false, focusedIdx: -1,
            async fetch() {
                if (this.query.length < 2) { this.results = []; this.open = false; return; }
                this.loading = true;
                try { const r = await window.fetch(`/api/v1/search/instant?q=${encodeURIComponent(this.query)}`); const d = await r.json(); this.results = d.data || []; this.open = true; this.focusedIdx = -1; } catch (e) { this.results = []; }
                this.loading = false;
            },
            focusNext() { this.focusedIdx = Math.min(this.focusedIdx + 1, this.results.length - 1); },
            focusPrev() { this.focusedIdx = Math.max(this.focusedIdx - 1, -1); },
            go() {
                if (this.focusedIdx >= 0 && this.results[this.focusedIdx]) { const d = this.results[this.focusedIdx]; window.location.href = d.is_fda ? `/drugs/fda/${d.slug}` : `/drugs/${d.id}`; }
                else if (this.query) { window.location.href = `/search?q=${encodeURIComponent(this.query)}`; }
            }
        };
    }

    /* ══════════════ Concluding steps (real lifecycle milestones) ══════════════ */
    const CONCLUDE_STEPS_ID = [
        { id: 'read',    icon: '1', label: 'Packaging transcript & clinical context', detail: 'Structured answers · verified patient attribution & exclusions' },
        { id: 'reason',  icon: '2', label: 'Running triage, evidence & AI synthesis', detail: 'Clinical reasoning · safety rules · literature grounding' },
        { id: 'done',    icon: '3', label: 'Tailoring report to your perspective', detail: 'Validated schema ready to review' },
    ];

    /* ══════════════ Main component ══════════════ */
    function mediCheckHeroId() {
        return {
            /* ── Input tabs / first prompt ── */
            activeTab: 'text',
            symptoms: '',
            firstPrompt: '',
            recording: false,
            error: '',

            /* ── Screening flow ──
               phase: 'intake' → 'medicore'|'emergency' (medi_facts/emergency)
                     OR 'intake' → 'perspective' → 'questions' → 'concluding' → 'result' (medi_check/medi_combo)
               perspective phase: upfront selector shown BEFORE questions start */
            phase: 'intake',
            screening: false,      // loading (routing + questions)
            securityChecking: false, // preflight uses no clinical content
            transcribing: false,   // loading voice transcription before intake review
            analyzing: false,      // loading conclusion
            questions: [],
            currentQ: 0,
            adaptive: false,
            replanning: false,
            answers: {},           // { [questionId]: { chips: [], text: '' } }
            role: 'patient',       // 'doctor' | 'patient': set upfront, default patient

            /* ── Perspective (= role, selected at start, defaults safely to Patient Mode) ── */
            perspective: 'patient',          // 'patient' | 'doctor'
            perspectiveCache: { patient: null, doctor: null },
            stageSummary: null,              // { 1: n, 2: n, 3: n } from server
            perspectiveSwitching: false,     // re-concluding with different perspective
            screeningStageText: '',          // live real processing text during route/screen
            screeningStep: 0,                // live milestone during initial routing/screening
            prefetchedFacilities: null,      // transient in-memory IP/GPS + nearest facilities cache (never saved to storage)
            _facilityPrefetchPromise: null,
            _screeningAbort: null,           // AbortController for in-flight startScreening() fetches
            _replanAbort: null,              // AbortController for in-flight replan() fetch
            _concludeAbort: null,            // AbortController for in-flight runConclude() fetch
            _perspectiveAbort: null,         // AbortController for in-flight switchPerspective() fetch
            inputAnalysis: null,             // structured analysis from server
            knownFacts: {},                  // server-detected age/duration/severity
            showContextEditor: false,        // collapsible context summary in screening
            showResultTranscript: false,     // collapsed by default in Unified Dossier (clinical-first)
            processingElapsed: 0,
            _processingTimer: null,

            get isKioskMode() {
                const p = new URLSearchParams(window.location.search);
                return p.has('kiosk') && p.get('kiosk') !== '0' && p.get('kiosk') !== 'false';
            },
            get dossierClassification() {
                if (this.result?.classification) return this.result.classification;
                if (this.journeyKind === 'facts') return 'medi_facts';
                if (this.factsData || this.journeyKind === 'combo') return 'medi_combo';
                return 'medi_check';
            },
            get normalizedFactsDrugConsiderations() {
                const raw = this.factsData?.conclusions?.clinician_mode?.drug_regimen_considerations;
                if (Array.isArray(raw)) return raw.filter(Boolean);
                if (typeof raw === 'string' && raw.trim() && raw.trim().toUpperCase() !== 'N/A') return [raw.trim()];
                return [];
            },

            result: null,          // full server payload
            conclusion: null,      // result.conclusion (branch-specific shape)

            /* ── MediCore AI result (medi_facts / medi_combo / emergency_alert) ── */
            mcData: null,
            factsData: null,
            factsBriefOpen: false,
            journeyKind: 'check',  // 'check' | 'facts' | 'combo' | 'emergency'
            conversationLang: null,
            mcShowClinician: false,

            /* ── Clinical Safety, Voice Review & Recovery State ── */
            voiceReviewPending: false,
            voiceRawTranscript: '',
            voicePreview: null,
            showProfilePanel: false,
            patientContext: {
                patient_relation: 'self',
                age: '',
                duration: '',
                severity: '',
                ignored_inferred: [],
                medications: [],
                allergies: [],
                allergies_status: 'unknown', // 'reported' | 'none_known' | 'unknown'
                conditions: '',
            },
            medDraft: { name: '', dose: '', status: 'current' },
            medSuggestions: [],
            allergyDraft: { name: '', reaction: '' },
            preEmergencyState: null,
            lastRetryFn: null,
            _inflightKeys: {},

            intakeLocale: window.PharmasisI18n?.getLanguage() || 'en',
            intakeLabel(key, fallback = '') {
                const dict = window.PharmasisI18n?.translations;
                return dict?.[this.intakeLocale]?.[key] || dict?.en?.[key] || fallback || key;
            },
            get patientRelationOptions() {
                return [
                    { value: 'self', label: this.intakeLabel('patient_rel_self', 'Myself') },
                    { value: 'child', label: this.intakeLabel('patient_rel_child', 'Child') },
                    { value: 'parent', label: this.intakeLabel('patient_rel_other', 'Family / Other') },
                ];
            },
            get ageGroupOptions() {
                return ['under_3_months','3_months_to_4','5_to_17','18_to_64','65_plus'].map((value,index) => ({value,label:this.intakeLabel('age_' + index)}));
            },
            get profileSummaryCount() {
                return (this.patientContext.age ? 1 : 0)
                    + (this.patientContext.medications?.length || 0)
                    + (this.patientContext.allergies?.length || 0)
                    + (this.patientContext.conditions?.trim() ? 1 : 0);
            },
            patientRelationLabel(rel) {
                const found = this.patientRelationOptions.find(o => o.value === rel);
                return found ? found.label : rel;
            },
            /* ── Concluding step animation ── */
            currentStep: -1,
            completedSteps: [],

            /* ── Voice ── */
            mediaRecorder: null,
            audioChunks: [],



            /* ── Report actions ── */
            copyFeedback: '',

            /* ── Drawer (drug detail) ── */
            drawerOpen: false,
            drawerTitle: '',
            drawerData: null,

            /* ── Kiosk popup ── */
            showKioskPopup: false,
            kioskDelay: 60,
            kioskDuration: 60,
            kioskCountdown: 60,
            _kioskTick: null,
            _kioskSnooze: null,
            _kioskAppear: null,

            /* ── Placeholder typewriter ── */
            get placeholderExamples() {
                if (window.PharmasisI18n) {
                    return window.PharmasisI18n.getExamples();
                }
                return [
                    'Example: "I\'ve had a dry cough and a 38 degree fever since yesterday..."',
                    'Example: "My lower right abdomen hurts badly, I feel nauseous, and I vomited twice..."',
                    'Example: "Blocked nose, sneezing every morning, with a history of mild asthma..."',
                    'Example: "My head spins when I get out of bed and my ears are ringing..."'
                ];
            },
            currentPlaceholderIdx: 0,
            _placeholderTick: null,

            get concludeSteps() {
                const isId = (window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en') === 'id';
                const elapsed = this.processingElapsed || 0;
                const aiDetail = elapsed >= 12
                    ? (isId ? 'Menyiapkan ringkasan akhir…' : 'Preparing your final summary…')
                    : (elapsed >= 5
                        ? (isId ? 'Mengevaluasi diagnosis banding, tanda bahaya & keamanan obat...' : 'Evaluating differentials, red flags & medication safety...')
                        : (window.PharmasisI18n ? window.PharmasisI18n.t('concluding_step2_detail', 'Differential diagnosis · safety rules · literature grounding') : 'Differential diagnosis · safety rules · literature grounding'));
                if (window.PharmasisI18n) {
                    return [
                        { id: 'read',   icon: '1', label: window.PharmasisI18n.t('concluding_step1_label', 'Summarizing your answers'), detail: window.PharmasisI18n.t('concluding_step1_detail', 'Structured answers · verified patient attribution & exclusions') },
                        { id: 'reason', icon: '2', label: window.PharmasisI18n.t('concluding_step2_label', 'Forming clinical analysis'), detail: aiDetail },
                        { id: 'done',   icon: '3', label: window.PharmasisI18n.t('concluding_step4_label', 'Tailoring report to your perspective'), detail: window.PharmasisI18n.t('concluding_step4_detail', 'Validated schema · report tailored to your role') },
                    ];
                }
                return CONCLUDE_STEPS_ID;
            },
            get concludeProgressPct() {
                if (!this.concludeSteps.length) return 0;
                if (this.completedSteps.length >= this.concludeSteps.length) return 100;
                if (this.currentStep <= 0) return 22;
                return 68;
            },
            get intakeProgressPct() {
                return this.screeningStep >= 1 ? 66 : 30;
            },
            get facilityPrefetchStatus() {
                const isId = (window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en') === 'id';
                if (this.prefetchedFacilities && Array.isArray(this.prefetchedFacilities.results)) {
                    const count = this.prefetchedFacilities.results.length;
                    return {
                        state: 'ready',
                        label: isId ? `${count} faskes terdekat siap` : `${count} nearby facilities ready`,
                    };
                }
                if (this._facilityPrefetchPromise) {
                    return {
                        state: 'loading',
                        label: isId ? 'Mendeteksi faskes terdekat (IP/perangkat)...' : 'Locating nearest care (IP/device)...',
                    };
                }
                return { state: 'idle', label: '' };
            },

            stripEmojis(str) {
                return String(str || '')
                    .replace(/[\u{1F300}-\u{1FAFF}\u{2600}-\u{27BF}]/gu, '')
                    .replace(/\s{2,}/g, ' ')
                    .trim();
            },
            get cleanEmergencyTitle() {
                const raw = this.stripEmojis(this.mcData?.emergency_alert?.title);
                if (raw) return raw;
                const isId = (this.conversationLang || (window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en')) === 'id';
                return isId ? 'Penanganan Gawat Darurat Diperlukan' : 'Immediate Emergency Care Required';
            },
            get cleanEmergencyMessage() {
                const raw = this.stripEmojis(this.mcData?.emergency_alert?.message);
                if (raw) return raw;
                const isId = (this.conversationLang || (window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en')) === 'id';
                return isId
                    ? 'Gejala yang Anda laporkan mengindikasikan potensi kondisi medis darurat. Segera hubungi layanan gawat darurat atau menuju IGD rumah sakit terdekat.'
                    : 'The symptoms you reported indicate a potential medical emergency. Contact emergency services or proceed to the nearest emergency department immediately.';
            },
            get emergencyCallNumber() {
                if (this.mcData?.triage?.number) return this.mcData.triage.number;
                if (this.prefetchedFacilities?.fallbackNumber) return this.prefetchedFacilities.fallbackNumber;
                if (this.mcData?.emergency_alert?.emergency_number) return this.mcData.emergency_alert.emergency_number;
                const lang = this.conversationLang || (window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en');
                return lang === 'id' ? '119' : (this.mcData?.emergency_alert?.emergency_numbers?.international || '112');
            },
            get emergencyCopyLabel() {
                const isId = (window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en') === 'id';
                return isId ? 'Salin Panduan Darurat' : 'Copy Emergency Guidance';
            },

            get isDoctor() { return (this.role || this.perspective) === 'doctor'; },
            get roleQuestion() { return this.questions.find(q => q.is_role); },

            /**
             * Group flat planned questions into compact contextual steps of 1-3 questions
             * within the same stage (Safety -> Clinical Context -> Health History).
             */
            get questionSteps() {
                if (!Array.isArray(this.questions) || !this.questions.length) return [];
                const steps = [];
                let i = 0;
                while (i < this.questions.length) {
                    const q = this.questions[i];
                    if (q.is_role) {
                        steps.push({ stage: q.stage || 2, startIdx: i, endIdx: i, questions: [q] });
                        i++;
                        continue;
                    }
                    const stage = q.stage || 2;
                    let runEnd = i;
                    while (
                        runEnd + 1 < this.questions.length &&
                        !this.questions[runEnd + 1].is_role &&
                        (this.questions[runEnd + 1].stage || 2) === stage
                    ) {
                        runEnd++;
                    }
                    let cursor = i;
                    while (cursor <= runEnd) {
                        const rem = runEnd - cursor + 1;
                        const take = rem <= 3 ? rem : (rem === 4 ? 2 : 3);
                        const endIdx = cursor + take - 1;
                        steps.push({
                            stage,
                            startIdx: cursor,
                            endIdx,
                            questions: this.questions.slice(cursor, endIdx + 1),
                        });
                        cursor = endIdx + 1;
                    }
                    i = runEnd + 1;
                }
                return steps;
            },

            get currentStepIndex() {
                const steps = this.questionSteps;
                if (!steps.length) return 0;
                const found = steps.findIndex(s => this.currentQ >= s.startIdx && this.currentQ <= s.endIdx);
                return found >= 0 ? found : Math.min(Math.max(0, this.currentQ), steps.length - 1);
            },

            get currentStepGroup() {
                return this.questionSteps[this.currentStepIndex] || null;
            },

            get currentStepQuestions() {
                return this.currentStepGroup ? this.currentStepGroup.questions : [];
            },

            get currentQuestion() {
                return this.currentStepQuestions[0] || this.questions[this.currentQ] || null;
            },

            get isLastQuestion() {
                const steps = this.questionSteps;
                return !steps.length || this.currentStepIndex >= steps.length - 1;
            },

            get progressPct() {
                const steps = this.questionSteps;
                if (!steps.length) return 0;
                return Math.round(((this.currentStepIndex + 1) / steps.length) * 100);
            },

            /** Current stage (1=Safety, 2=Clinical, 3=History) based on active step */
            get currentStage() {
                return this.currentStepGroup?.stage || this.currentQuestion?.stage || 2;
            },

            /** Label for the current stage */
            get currentStageLabel() {
                const t = (k, f) => window.PharmasisI18n ? window.PharmasisI18n.t(k, f) : f;
                return { 1: t('stage_safety', 'Safety Check'), 2: t('stage_clinical', 'Clinical Context'), 3: t('stage_history', 'Health History') }[this.currentStage] || '';
            },

            /** 3-stage interactive metadata for the coherent stepper header */
            get stageMeta() {
                const t = (k, f) => window.PharmasisI18n ? window.PharmasisI18n.t(k, f) : f;
                const defs = [
                    { num: 1, key: 'safety',   label: t('stage_safety', 'Safety Check') },
                    { num: 2, key: 'clinical', label: t('stage_clinical', 'Clinical Context') },
                    { num: 3, key: 'history',  label: t('stage_history', 'Health History') },
                ];
                const curStart = this.currentStepGroup ? this.currentStepGroup.startIdx : this.currentQ;
                return defs.map(d => {
                    const indices = [];
                    this.questions.forEach((q, idx) => {
                        if ((q.stage || 2) === d.num) indices.push(idx);
                    });
                    const firstIdx = indices.length ? indices[0] : -1;
                    const lastIdx = indices.length ? indices[indices.length - 1] : -1;
                    const active = this.currentStage === d.num;
                    const completed = indices.length > 0 && curStart > lastIdx;
                    const reachable = indices.length > 0 && (firstIdx <= curStart || completed || d.num < this.currentStage);
                    return { ...d, count: indices.length, firstIdx, active, completed, reachable };
                });
            },

            /** Stages that have at least one completed question before the current step */
            get completedStageNumbers() {
                const done = new Set();
                const curStart = this.currentStepGroup ? this.currentStepGroup.startIdx : this.currentQ;
                for (let i = 0; i < curStart && i < this.questions.length; i++) {
                    done.add(this.questions[i]?.stage || 2);
                }
                return done;
            },

            /** Match facility type to triage urgency, classification (MediFacts/MediCombo/MediCheck), and problem context */
            get recommendedFacilityCategory() {
                if (this.phase === 'emergency' || this.conclusion?.triage?.category === 'emergency' || this.mcData?.triage?.category === 'emergency') {
                    return 'emergency';
                }
                const urgency = this.conclusion?.triage?.category || '';
                const text = [this.firstPrompt || '', this.result?.symptoms || '', this.conclusion?.primary_condition || ''].join(' ').toLowerCase();
                if (urgency === 'urgent') {
                    return 'care';
                }
                if (/\b(gigi|gusi|tooth|toothache|dental|molar|cabut gigi|tambal)\b/i.test(text)) {
                    return 'dentist';
                }
                if (/\b(cek darah|tes darah|laboratorium|lab test|blood test|kolesterol|gula darah|asam urat|urinalisis|rontgen|x-ray)\b/i.test(text)) {
                    return 'laboratory';
                }
                const hasDrugEntity = (this.factsData?.detected_entities?.medications?.length || 0) > 0;
                if (this.dossierClassification === 'medi_facts' && (hasDrugEntity || /\b(obat|apotek|tebus|dosis|drug|medicine|pharmacy|medication|prescription|resep)\b/i.test(text))) {
                    return 'pharmacy';
                }
                if (urgency === 'self_care' || /\b(apotek|beli obat|tebus resep|pharmacy)\b/i.test(text)) {
                    return 'pharmacy';
                }
                return 'all';
            },

            get recommendedFacilityReason() {
                const isId = (window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en') === 'id';
                const cat = this.recommendedFacilityCategory;
                if (cat === 'emergency') {
                    return isId
                        ? 'Tanda darurat atau mendesak terdeteksi. Rumah sakit dengan layanan IGD diprioritaskan.'
                        : 'Urgent or emergency signs detected. Nearby hospitals with emergency services are prioritized.';
                }
                if (cat === 'care') {
                    return isId
                        ? 'Keluhan perlu pemeriksaan segera. Daftar menunjukkan fasilitas kesehatan terdekat.'
                        : 'Prompt medical review is recommended. Nearby healthcare facilities are shown.';
                }
                if (cat === 'dentist') {
                    return isId
                        ? 'Daftar menunjukkan dokter gigi terdekat sesuai konteks keluhan. Kategori dapat diubah.'
                        : 'Dental symptoms detected. Nearby dentists are prioritized. You can change the category.';
                }
                if (cat === 'laboratory') {
                    return isId
                        ? 'Daftar menunjukkan laboratorium terdekat sesuai konteks pemeriksaan.'
                        : 'The search highlights nearby laboratories.';
                }
                if (cat === 'pharmacy') {
                    return isId
                        ? 'Daftar menunjukkan apotek terdekat sesuai konteks obat.'
                        : 'The search highlights nearby pharmacies.';
                }
                return isId
                    ? 'Menampilkan rumah sakit, puskesmas, klinik, dan apotek terdekat yang diurutkan paling dekat dari lokasi Anda.'
                    : 'Showing the closest hospitals, clinics, puskesmas, and pharmacies ranked by distance from your device.';
            },

            init() {
                try {
                    // Migrate legacy ceksehat* localStorage keys to canonical medicheck* keys
                    const oldHistory = localStorage.getItem('ceksehatHistory');
                    if (oldHistory && !localStorage.getItem('medicheckHistory')) {
                        localStorage.setItem('medicheckHistory', oldHistory);
                        localStorage.removeItem('ceksehatHistory');
                    }
                    const oldCurrent = localStorage.getItem('ceksehatCurrentResult');
                    if (oldCurrent && !localStorage.getItem('medicheckCurrentResult')) {
                        localStorage.setItem('medicheckCurrentResult', oldCurrent);
                        localStorage.removeItem('ceksehatCurrentResult');
                    }

                    // Restore active in-progress session draft from sessionStorage first (survives refresh / accidental nav)
                    const draftRaw = sessionStorage.getItem('medicheckActiveDraft');
                    if (draftRaw) {
                        const draft = JSON.parse(draftRaw);
                        const draftAge = Date.now() - (draft.savedAtMs || 0);
                        if (draftAge < 2 * 60 * 60 * 1000) {
                            this.activeTab = draft.activeTab || 'text';
                            this.symptoms = draft.symptoms || '';
                            this.firstPrompt = draft.firstPrompt || '';
                            this.voiceReviewPending = !!draft.voiceReviewPending;
                            this.voiceRawTranscript = draft.voiceRawTranscript || '';
                            this.voicePreview = draft.voicePreview || null;
                            if (draft.patientContext) this.patientContext = Object.assign({}, this.patientContext, draft.patientContext);
                            this.questions = Array.isArray(draft.questions) ? draft.questions : [];
                            this.currentQ = Number.isInteger(draft.currentQ) ? draft.currentQ : 0;
                            this.adaptive = !!draft.adaptive;
                            this.stageSummary = draft.stageSummary || null;
                            this.inputAnalysis = draft.inputAnalysis || null;
                            this.knownFacts = draft.knownFacts || {};
                            this.answers = draft.answers || {};
                            this.perspective = draft.perspective || draft.role || 'patient';
                            this.role = draft.role || this.perspective || 'patient';
                            this.perspectiveCache = draft.perspectiveCache || { patient: null, doctor: null };
                            this.mcData = draft.mcData || null;
                            this.factsData = draft.factsData || null;
                            this.journeyKind = draft.journeyKind || 'check';
                            this.conversationLang = draft.conversationLang || null;
                            this.preEmergencyState = draft.preEmergencyState || null;
                            this.result = draft.result || null;
                            this.conclusion = draft.conclusion || null;

                            if (draft.phase === 'concluding') {
                                this.phase = this.questions.length ? 'questions' : 'intake';
                                this.error = 'Your previous submission was interrupted. Your answers are preserved. You can continue.';
                            } else if (draft.phase && ['intake', 'questions', 'medicore', 'emergency', 'result'].includes(draft.phase)) {
                                this.phase = draft.phase;
                            }
                            if (this.phase === 'result') {
                                this.scheduleKiosk();
                                this.$nextTick(() => setTimeout(() => this.scrollToResult('auto'), 100));
                            } else if (this.phase === 'emergency') {
                                this.focusEmergencyPanel('auto');
                            }
                        } else {
                            sessionStorage.removeItem('medicheckActiveDraft');
                        }
                    } else {
                        const stored = localStorage.getItem('medicheckCurrentResult');
                        if (stored) {
                            const parsed = JSON.parse(stored);
                            // Preserve saved consultation reliably for normal users; only clear automatically on kiosk reset.
                            if (parsed?.result && (!this.isKioskMode || (Date.now() - new Date(parsed.savedAt).getTime() < 30 * 60 * 1000))) {
                                this.applyRestoredRecord(parsed, false);
                            }
                        }
                    }
                } catch (e) { /* ignore restore errors */ }
                this.initPlaceholder();

                // Non-destructive history restoration from consultation history cards (no page reload)
                window.addEventListener('medicheck-restore-result', (ev) => {
                    if (ev?.detail) this.applyRestoredRecord(ev.detail, true);
                });

                // Predictable browser Back / Forward navigation without losing assessment state
                window.addEventListener('popstate', (ev) => {
                    const st = ev.state;
                    if (!st || !st.medicheck) return;
                    if (this.phase === 'emergency') {
                        this.returnFromEmergency(true);
                        return;
                    }
                    if (st.phase === 'questions' && this.questions.length > 0) {
                        this.phase = 'questions';
                        this.currentQ = Math.max(0, Math.min(st.currentQ || 0, this.questions.length - 1));
                    } else if (st.phase === 'intake') {
                        this.phase = 'intake';
                    } else if (st.phase === 'result' && this.result) {
                        this.phase = 'result';
                    }
                    this.persistDraft();
                });

                // Re-trigger placeholder animation when user switches language
                window.addEventListener('pharmasis:languageChanged', (event) => {
                    this.intakeLocale = event.detail?.lang || window.PharmasisI18n?.getLanguage() || 'en';
                    this.currentPlaceholderIdx = 0;
                    this.initPlaceholder();
                });
            },

            /* ── Placeholder typewriter ── */
            initPlaceholder() { this.typewriterPlaceholder(); },
            typewriterPlaceholder() {
                if (this._placeholderTick) clearTimeout(this._placeholderTick);
                let isDeleting = false, charIdx = 0, typingSpeed = 70;
                const type = () => {
                    const examples = this.placeholderExamples;
                    if (!examples || !examples.length) return;
                    if (this.currentPlaceholderIdx >= examples.length) this.currentPlaceholderIdx = 0;
                    const example = examples[this.currentPlaceholderIdx] || '';
                    let text = '';
                    if (isDeleting) { text = example.substring(0, charIdx - 1); charIdx--; typingSpeed = 30; }
                    else { text = example.substring(0, charIdx + 1); charIdx++; typingSpeed = 50; }
                    const el = (this.$refs && this.$refs.symptomTextarea)
                        ? this.$refs.symptomTextarea
                        : document.querySelector('textarea[x-model="symptoms"]');
                    if (el) el.setAttribute('placeholder', text);
                    if (!isDeleting && charIdx >= example.length) { typingSpeed = 3500; isDeleting = true; }
                    else if (isDeleting && charIdx <= 0) {
                        isDeleting = false;
                        this.currentPlaceholderIdx = (this.currentPlaceholderIdx + 1) % examples.length;
                        typingSpeed = 500;
                    }
                    this._placeholderTick = setTimeout(type, typingSpeed);
                };
                type();
            },

            autoResizeTextarea() {
                const t = this.$refs.symptomTextarea;
                if (!t) return;
                t.style.height = 'auto';
                t.style.height = Math.min(t.scrollHeight, 240) + 'px';
            },
            handleTextareaEnter(event) {
                if (event.shiftKey) return;
                event.preventDefault();
                // Require explicit review & confirmation when coming from voice transcription
                if (this.voiceReviewPending) return;
                this.startScreening();
            },

            newSubmissionId() {
                if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                    return window.crypto.randomUUID();
                }
                return 'sub_' + Date.now() + '_' + Math.random().toString(36).slice(2, 10);
            },

            applyRestoredRecord(parsed, smoothScroll = true) {
                if (!parsed || !parsed.result) return;
                const r = parsed.result;
                this.cancelKiosk();
                this.error = '';
                this.showResultTranscript = false;
                this.firstPrompt = parsed.firstPrompt || r.symptoms || '';
                this.role = r.role || 'patient';
                this.perspective = r.role || 'patient';
                this.result = r;
                this.conclusion = r.conclusion || null;
                this.factsData = parsed.factsData || r.facts_data || r.factsData || null;
                this.mcData = this.factsData || null;
                this.inputAnalysis = r.patient_context || null;
                const cls = r.classification || (this.factsData ? 'medi_combo' : 'medi_check');
                this.journeyKind = cls === 'medi_facts' ? 'facts' : (cls === 'medi_combo' ? 'combo' : 'check');
                this.perspectiveCache = { patient: null, doctor: null };
                this.perspectiveCache[this.role] = r;
                if (Array.isArray(parsed.questions)) this.questions = parsed.questions;
                if (parsed.answers && typeof parsed.answers === 'object') this.answers = parsed.answers;
                this.phase = 'result';
                this.pushNavState('result', this.currentQ);
                this.persistDraft();
                this.scheduleKiosk();
                this.$nextTick(() => setTimeout(() => this.scrollToResult(smoothScroll ? 'smooth' : 'auto'), 80));
            },

            pushNavState(phase, currentQ = 0) {
                try {
                    history.pushState({ medicheck: true, phase, currentQ }, '', window.location.pathname + window.location.search);
                } catch (e) { /* ignore */ }
            },

            persistDraft() {
                try {
                    sessionStorage.setItem('medicheckActiveDraft', JSON.stringify({
                        savedAtMs: Date.now(),
                        phase: this.phase,
                        activeTab: this.activeTab,
                        symptoms: this.symptoms,
                        firstPrompt: this.firstPrompt,
                        voiceReviewPending: this.voiceReviewPending,
                        voiceRawTranscript: this.voiceRawTranscript,
                        voicePreview: this.voicePreview,
                        patientContext: this.patientContext,
                        questions: this.questions,
                        currentQ: this.currentQ,
                        adaptive: this.adaptive,
                        stageSummary: this.stageSummary,
                        inputAnalysis: this.inputAnalysis,
                        knownFacts: this.knownFacts,
                        answers: this.answers,
                        perspective: this.perspective,
                        role: this.role,
                        perspectiveCache: this.perspectiveCache,
                        mcData: this.mcData,
                        factsData: this.factsData,
                        journeyKind: this.journeyKind,
                        conversationLang: this.conversationLang,
                        preEmergencyState: this.preEmergencyState,
                        result: this.result,
                        conclusion: this.conclusion,
                    }));
                } catch (e) { /* ignore storage quota errors */ }
            },

            retryLastAction() {
                if (typeof this.lastRetryFn === 'function') {
                    const fn = this.lastRetryFn;
                    this.error = '';
                    fn();
                }
            },

            setPatientRelation(rel) {
                this.patientContext.patient_relation = rel;
                this.persistDraft();
            },

            setPerspective(p) {
                const mode = p === 'doctor' ? 'doctor' : 'patient';
                this.perspective = mode;
                this.role = mode;
                this.persistDraft();
            },

            async correctInferredFact(key) {
                const list = Array.isArray(this.patientContext.ignored_inferred) ? [...this.patientContext.ignored_inferred] : [];
                if (!list.includes(key)) list.push(key);
                this.patientContext.ignored_inferred = list;
                if (key === 'age') this.patientContext.age = '';
                if (key === 'duration') this.patientContext.duration = '';
                if (key === 'severity') this.patientContext.severity = '';
                if (this.knownFacts && typeof this.knownFacts === 'object') {
                    const copy = { ...this.knownFacts };
                    delete copy[key];
                    this.knownFacts = copy;
                }
                this.persistDraft();
                if (this.phase === 'questions' && this.adaptive && !this.replanning) {
                    this.replanning = true;
                    await this.replan();
                    this.replanning = false;
                }
            },

            jumpToStage(stageNum) {
                if (this.replanning || this.analyzing) return;
                const stage = this.stageMeta.find(s => s.num === stageNum);
                if (!stage || stage.firstIdx < 0 || !stage.reachable) return;
                // Find the step that contains firstIdx and jump to its startIdx
                const steps = this.questionSteps;
                const targetStep = steps.find(s => stage.firstIdx >= s.startIdx && stage.firstIdx <= s.endIdx);
                this.currentQ = targetStep ? targetStep.startIdx : stage.firstIdx;
                this.pushNavState('questions', this.currentQ);
                this.persistDraft();
                this.$nextTick(() => this.scrollToEl('screening-panel', 'smooth'));
            },

            choiceCategory(q, choice) {
                if (!q || !q.values) return 'clinical';
                const idx = q.choices.indexOf(choice);
                const val = idx >= 0 ? q.values[idx] : null;
                if (val === 'none') return 'negative';
                if (val === 'unknown') return 'uncertain';
                if (val === 'declined') return 'opt_out';
                return 'clinical';
            },

            primaryChoices(q) {
                if (!q || !Array.isArray(q.choices)) return [];
                return q.choices.filter(c => this.choiceCategory(q, c) === 'clinical');
            },

            metaChoices(q) {
                if (!q || !Array.isArray(q.choices)) return [];
                return q.choices.filter(c => this.choiceCategory(q, c) !== 'clinical');
            },

            async searchMedSuggestions() {
                const q = (this.medDraft.name || '').trim();
                if (q.length < 2) { this.medSuggestions = []; return; }
                try {
                    const r = await window.fetch(`/api/v1/search/instant?q=${encodeURIComponent(q)}`);
                    const d = await r.json();
                    this.medSuggestions = Array.isArray(d.data) ? d.data.slice(0, 6) : [];
                } catch (e) { this.medSuggestions = []; }
            },

            selectCatalogMed(drug) {
                this.patientContext.medications.push({
                    id: drug.id || null,
                    name: drug.name,
                    generic: drug.generic_name || null,
                    dose: (this.medDraft.dose || '').trim(),
                    status: this.medDraft.status || 'current',
                    verification: 'catalog_matched',
                });
                this.medDraft = { name: '', dose: '', status: 'current' };
                this.medSuggestions = [];
                this.persistDraft();
            },

            addManualMed() {
                const name = (this.medDraft.name || '').trim();
                if (!name) return;
                this.patientContext.medications.push({
                    id: null,
                    name,
                    generic: null,
                    dose: (this.medDraft.dose || '').trim(),
                    status: this.medDraft.status || 'current',
                    verification: 'manual_unverified',
                });
                this.medDraft = { name: '', dose: '', status: 'current' };
                this.medSuggestions = [];
                this.persistDraft();
            },

            removeMed(idx) {
                this.patientContext.medications.splice(idx, 1);
                this.persistDraft();
            },

            setAllergyStatus(status) {
                this.patientContext.allergies_status = status;
                if (status === 'none_known') {
                    this.patientContext.allergies = [];
                }
                this.persistDraft();
            },

            quickAddAllergy(name) {
                if (this.patientContext.allergies.some(a => a.name.toLowerCase() === name.toLowerCase())) return;
                this.patientContext.allergies_status = 'reported';
                this.patientContext.allergies.push({ name, reaction: '', status: 'reported', verification: 'manual_unverified' });
                this.persistDraft();
            },

            addAllergy() {
                const name = (this.allergyDraft.name || '').trim();
                if (!name) return;
                this.patientContext.allergies_status = 'reported';
                this.patientContext.allergies.push({
                    name,
                    reaction: (this.allergyDraft.reaction || '').trim(),
                    status: 'reported',
                    verification: 'manual_unverified',
                });
                this.allergyDraft = { name: '', reaction: '' };
                this.persistDraft();
            },

            removeAllergy(idx) {
                this.patientContext.allergies.splice(idx, 1);
                if (!this.patientContext.allergies.length && this.patientContext.allergies_status === 'reported') {
                    this.patientContext.allergies_status = 'unknown';
                }
                this.persistDraft();
            },

            syncStructuredMedsToAnswer() {
                const q = (this.currentStepQuestions || []).find(x => x.structured_meds_allergies)
                    || (this.currentQuestion?.structured_meds_allergies ? this.currentQuestion : null);
                if (!q) return;
                const a = this.answers[q.id] || (this.answers[q.id] = { chips: [], text: '' });
                const parts = [];
                if (this.patientContext.medications.length) {
                    parts.push('Medications: ' + this.patientContext.medications.map(m =>
                        `${m.name}${m.dose ? ' ' + m.dose : ''} (${m.status}, ${m.verification === 'catalog_matched' ? 'catalog' : 'manual'})`
                    ).join('; '));
                }
                if (this.patientContext.allergies.length) {
                    parts.push('Allergies: ' + this.patientContext.allergies.map(al =>
                        `${al.name}${al.reaction ? ' (' + al.reaction + ')' : ''}`
                    ).join('; '));
                } else if (this.patientContext.allergies_status === 'none_known') {
                    parts.push('No known allergies');
                }
                a.text = parts.join(' | ');
                if (parts.length && q.choices) {
                    // Clear "None of these" / "I don't know" solo chip if structured items added
                    a.chips = [];
                }
                this.persistDraft();
            },

            confirmVoiceAndStart() {
                this.voiceReviewPending = false;
                this.persistDraft();
                this.startScreening();
            },

            rerecordVoice() {
                this.voiceReviewPending = false;
                this.voicePreview = null;
                this.activeTab = 'voice';
                this.persistDraft();
            },

            editIntakePreservingAnswers() {
                this.phase = 'intake';
                this.activeTab = 'text';
                this.symptoms = this.firstPrompt || this.symptoms;
                this.persistDraft();
                this.$nextTick(() => {
                    this.autoResizeTextarea();
                    this.scrollToEl('ceksehat-section', 'smooth');
                });
            },

            resumeQuestions() {
                if (!this.questions.length) return;
                this.phase = 'questions';
                this.persistDraft();
                this.$nextTick(() => setTimeout(() => this.scrollToEl('screening-panel', 'smooth'), 80));
            },

            editAnswersFromResult() {
                if (!this.questions.length) {
                    this.editIntakePreservingAnswers();
                    return;
                }
                this.cancelKiosk();
                this.phase = 'questions';
                this.currentQ = Math.max(0, Math.min(this.currentQ, this.questions.length - 1));
                this.pushNavState('questions', this.currentQ);
                this.persistDraft();
                this.$nextTick(() => setTimeout(() => this.scrollToEl('screening-panel', 'smooth'), 80));
            },

            /* ══════════════ Phase 0: MediCore AI Intent Router ══════════════
               Called by text submit OR after explicit voice transcript confirmation.
               1. Calls /medicheck/route to classify intent (with idempotency key).
               2a. medi_facts → phase = 'medicore'
               2b. medi_check → continues to /medicheck/screen flow
               2c. medi_combo → phase = 'medicore' + loads screening questions
               2d. emergency_alert → phase = 'emergency' (preserving recovery state)
            ══════════════════════════════════════════════════════════════════ */
            get intakeLoadingSteps() {
                const isId = (window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en') === 'id';
                const elapsed = this.processingElapsed || 0;
                const routeDetail = elapsed >= 4
                    ? (isId ? 'Memeriksa konteks keluhan & aturan keselamatan klinis...' : 'Checking symptom context & clinical safety thresholds...')
                    : (isId ? 'Deteksi tanda darurat · atribusi pasien · klasifikasi maksud medis' : 'Red-flag screening · patient attribution · intent classification');
                const planDetail = elapsed >= 5
                    ? (isId ? 'Menyelesaikan rencana pertanyaan skrining terstruktur...' : 'Finalizing structured clinical question plan...')
                    : (isId ? 'Menyesuaikan 1–3 langkah pertanyaan ringkas dengan keluhan Anda' : 'Tailoring compact follow-up steps to your complaint');
                return isId ? [
                    { id: 'route', label: 'Analisis keluhan & skrining bahaya', detail: routeDetail },
                    { id: 'plan',  label: 'Menyusun pertanyaan klinis terfokus', detail: planDetail },
                ] : [
                    { id: 'route', label: 'Analyzing complaint & safety check', detail: routeDetail },
                    { id: 'plan',  label: 'Preparing focused clinical questions', detail: planDetail },
                ];
            },

            /* Start background IP/device facility resolution + search in parallel while AI responds */
            prefetchNearbyFacilities(categoryHint = 'all') {
                const targetCategory = categoryHint || 'all';
                if (this.prefetchedFacilities && this.prefetchedFacilities.point && this.prefetchedFacilities.category === targetCategory) {
                    return Promise.resolve(this.prefetchedFacilities);
                }
                if (this._facilityPrefetchPromise) {
                    return this._facilityPrefetchPromise;
                }
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                const run = async () => {
                    try {
                        let point = this.prefetchedFacilities?.point ? { ...this.prefetchedFacilities.point } : null;
                        let fallbackNumber = this.prefetchedFacilities?.fallbackNumber || null;
                        let numberCountry = this.prefetchedFacilities?.numberCountry || null;

                        if (!point && navigator.permissions && navigator.permissions.query && window.isSecureContext && navigator.geolocation) {
                            try {
                                const perm = await navigator.permissions.query({ name: 'geolocation' });
                                if (perm.state === 'granted') {
                                    point = await new Promise(resolve => {
                                        navigator.geolocation.getCurrentPosition(
                                            pos => {
                                                const metres = Math.round(pos.coords.accuracy || 0);
                                                resolve({
                                                    lat: pos.coords.latitude.toFixed(5),
                                                    lon: pos.coords.longitude.toFixed(5),
                                                    label: '',
                                                    country: '',
                                                    source: 'gps',
                                                    accuracy_m: metres > 0 && metres <= 1000 ? metres : null,
                                                    rough: metres > 1000 ? 'device' : null,
                                                    km: Math.max(1, Math.round(metres / 1000)),
                                                });
                                            },
                                            () => resolve(null),
                                            { enableHighAccuracy: true, timeout: 6000, maximumAge: 30000 }
                                        );
                                    });
                                }
                            } catch (e) {}
                        }

                        if (!point) {
                            const locRes = await fetch('/facilities/locate', {
                                method: 'POST',
                                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                            });
                            const locData = await locRes.json().catch(() => ({}));
                            if (locData.emergency) {
                                fallbackNumber = locData.emergency.number;
                                numberCountry = locData.emergency.country;
                            }
                            let loc = locData.success && locData.location ? locData.location : null;
                            const isLocalHost = ['localhost', '127.0.0.1', '::1'].includes(window.location.hostname);
                            if ((!loc || loc.ip_is_private) && !isLocalHost) {
                                try {
                                    const ctrl = new AbortController();
                                    setTimeout(() => ctrl.abort(), 3000);
                                    const br = await fetch('https://ipwho.is/', { signal: ctrl.signal });
                                    const bd = await br.json().catch(() => null);
                                    if (bd && bd.success === true && bd.latitude && bd.longitude) {
                                        loc = {
                                            lat: Number(bd.latitude),
                                            lon: Number(bd.longitude),
                                            label: [bd.city, bd.region, bd.country].filter(Boolean).join(', '),
                                            country_code: (bd.country_code || '').toLowerCase(),
                                            accuracy_km: bd.city ? 10 : 35,
                                        };
                                    }
                                } catch (e) {}
                            }
                            if (loc && Number.isFinite(Number(loc.lat)) && Number.isFinite(Number(loc.lon))) {
                                point = {
                                    lat: Number(loc.lat).toFixed(4),
                                    lon: Number(loc.lon).toFixed(4),
                                    label: loc.label || '',
                                    country: loc.country_code || '',
                                    source: 'ip',
                                    rough: 'ip',
                                    km: loc.accuracy_km || 10,
                                };
                            }
                        }

                        if (!point) return null;

                        const body = new FormData();
                        body.append('lat', point.lat);
                        body.append('lon', point.lon);
                        body.append('radius', '{{ (int) config('facilities.default_radius_km') }}');
                        body.append('category', targetCategory);
                        body.append('auto_expand', '1');
                        if (point.country) body.append('country', point.country);

                        const sr = await fetch('/facilities/search', {
                            method: 'POST',
                            body,
                            headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                        });
                        const sd = await sr.json().catch(() => ({}));
                        if (sd.emergency) {
                            fallbackNumber = sd.emergency.number;
                            numberCountry = sd.emergency.country;
                        }
                        if (!sr.ok || !sd.success) {
                            this.prefetchedFacilities = { point, results: null, meta: null, category: targetCategory, fallbackNumber, numberCountry };
                            return this.prefetchedFacilities;
                        }

                        let results = (sd.results || []).map(r => ({ ...r, photo_failed: false }));
                        const missingPhotos = results.slice(0, 12).filter(r => !r.photo_url).map(r => ({
                            id: r.id, name: r.name, lat: r.lat, lon: r.lon, wikidata: r.wikidata || null, wikipedia: r.wikipedia || null,
                        }));
                        if (missingPhotos.length) {
                            try {
                                const pr = await fetch('/facilities/photos', {
                                    method: 'POST',
                                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                                    body: JSON.stringify({ items: missingPhotos }),
                                });
                                if (pr.ok) {
                                    const pd = await pr.json().catch(() => ({}));
                                    const pmap = pd.photos || {};
                                    results = results.map(r => (pmap[r.id] && !r.photo_url) ? { ...r, photo_url: pmap[r.id], photo_failed: false } : r);
                                }
                            } catch (e) {}
                        }

                        this.prefetchedFacilities = {
                            point,
                            results,
                            meta: sd.meta || null,
                            category: targetCategory,
                            fallbackNumber,
                            numberCountry,
                        };
                        return this.prefetchedFacilities;
                    } catch (e) {
                        return null;
                    } finally {
                        this._facilityPrefetchPromise = null;
                    }
                };
                this._facilityPrefetchPromise = run();
                return this._facilityPrefetchPromise;
            },

            async startScreening(submissionId = null) {
                const prompt = (this.symptoms || '').trim();
                if (!prompt || this.screening || this.securityChecking) return;
                // Do not send any clinical form content before the risk preflight finishes.
                if (window.PharmasisBotGuard) {
                    this.securityChecking = true;
                    this.error = '';
                    const allowed = await window.PharmasisBotGuard.preflight(this.$refs.botguardInline);
                    this.securityChecking = false;
                    if (!allowed) {
                        this.error = window.PharmasisBotGuard.fallback();
                        return;
                    }
                    if ((this.symptoms || '').trim() !== prompt || this.phase !== 'intake' || this.activeTab !== 'text') return;
                }
                const subId = submissionId || this.newSubmissionId();
                const samePrompt = this.firstPrompt === prompt && this.questions.length > 0;
                this.error = '';
                this.lastRetryFn = () => this.startScreening(subId);
                this.firstPrompt = prompt;
                this.voiceReviewPending = false;
                this.screening = true;
                this.screeningStep = 0;
                this.startProcessingTimer();
                this.screeningStageText = window.PharmasisI18n
                    ? window.PharmasisI18n.t('routing_classifying', 'Classifying medical intent...')
                    : 'Classifying medical intent...';
                this.mcData = null;
                this.factsData = null;
                this.factsBriefOpen = false;
                this.journeyKind = 'check';
                this.conversationLang = null;
                this.mcShowClinician = false;
                this.perspectiveCache = { patient: null, doctor: null };
                this.role = this.perspective || 'patient';
                this.cancelKiosk();
                // Abort any stale request before starting fresh
                if (this._screeningAbort) {
                    try { this._screeningAbort.abort(); } catch (e) {}
                }
                // Pre-load IP/GPS coordinates + nearest facilities while AI classifies
                this.prefetchNearbyFacilities('all');
                this.$nextTick(() => {
                    const el = document.getElementById('mc-intake-loading');
                    if (el) {
                        const rect = el.getBoundingClientRect();
                        if (rect.top < 0 || rect.bottom > window.innerHeight) {
                            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                    }
                });

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                const uiLang = window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en';

                // AbortController so cancelAndReset() can abort in-flight fetches
                this._screeningAbort = new AbortController();
                const signal = this._screeningAbort.signal;

                // ── Step 1: Classify intent via MediCore AI ──────────────────────
                let classification = 'medi_check';
                try {
                    const routeRes = await fetch('/medicheck/route', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Idempotency-Key': 'route_' + subId,
                        },
                        body: JSON.stringify({
                            input: prompt,
                            lang: 'auto',
                            ui_lang: uiLang,
                            submission_id: 'route_' + subId,
                            patient_context: this.patientContext,
                            perspective: this.perspective || 'patient',
                        }),
                        signal,
                    });
                    if (routeRes.status === 409) {
                        this.stopProcessingTimer();
                        this.screening = false;
                        this.screeningStageText = '';
                        return;
                    }
                    if (routeRes.status === 429 || routeRes.status === 419) {
                        const errJson = await routeRes.json().catch(() => ({}));
                        this.error = errJson.error || errJson.message || 'Please complete verification or refresh the page and retry.';
                        this.stopProcessingTimer();
                        this.screening = false;
                        this.screeningStageText = '';
                        // A risk detected only on the final submission has been stopped by server middleware.
                        // Restore intake; confirm inline and let the user explicitly retry.
                        if (errJson.bot_challenge && window.PharmasisBotGuard) {
                            this.securityChecking = true;
                            await this.$nextTick();
                            const verified = await window.PharmasisBotGuard.verifyInline(errJson.bot_challenge, this.$refs.botguardInline);
                            this.securityChecking = false;
                            this.error = verified ? (this.intakeLocale === 'id' ? 'Verifikasi berhasil. Tekan kirim kembali untuk melanjutkan.' : 'Verification successful. Submit again to continue.') : window.PharmasisBotGuard.fallback();
                        }
                        return;
                    }
                    if (routeRes.ok) {
                        const routeJson = await routeRes.json();
                        const routeData = routeJson.data || routeJson;
                        classification = routeData.classification || 'medi_check';
                        this.mcData = routeData;
                        if (routeData.input_analysis) this.inputAnalysis = routeData.input_analysis;
                        if (routeData.resolved_lang) {
                            this.conversationLang = routeData.resolved_lang;
                        }
                    }
                } catch (e) {
                    if (e.name === 'AbortError' || signal.aborted) return; // user cancelled: silent exit
                    classification = 'medi_check';
                    this.mcData = null;
                }
                if (signal.aborted) return;

                // ── Step 2: Route based on classification ────────────────────────
                if (classification === 'emergency_alert') {
                    this.preEmergencyState = { phase: 'intake', currentQ: 0 };
                    this.stopProcessingTimer();
                    this.journeyKind = 'emergency';
                    this.screening = false;
                    this.screeningStageText = '';
                    this.phase = 'emergency';
                    this.pushNavState('emergency', 0);
                    this.persistDraft();
                    this.focusEmergencyPanel('smooth');
                    return;
                }

                if (classification === 'medi_facts') {
                    const activeRole = this.perspective || this.role || 'patient';
                    this.factsData = this.mcData;
                    this.journeyKind = 'facts';
                    this.stopProcessingTimer();
                    this.screening = false;
                    this.screeningStageText = '';
                    const factsDossier = {
                        classification: 'medi_facts',
                        symptoms: prompt,
                        lang: this.conversationLang || this.mcData?.resolved_lang || uiLang || 'en',
                        role: activeRole,
                        qa: [],
                        patient_context: this.mcData?.input_analysis || null,
                        facts_data: this.mcData,
                        conclusion: {
                            mode: activeRole,
                            quality: this.mcData?.quality || null,
                            evidence: this.mcData?.evidence || null,
                        },
                        timestamp: new Date().toISOString(),
                    };
                    this.role = activeRole;
                    this.perspective = activeRole;
                    this.result = factsDossier;
                    this.conclusion = factsDossier.conclusion;
                    this.perspectiveCache = {
                        patient: { ...factsDossier, role: 'patient', conclusion: { ...factsDossier.conclusion, mode: 'patient' } },
                        doctor:  { ...factsDossier, role: 'doctor',  conclusion: { ...factsDossier.conclusion, mode: 'doctor' } },
                    };
                    this.lastRetryFn = null;
                    this.showResultTranscript = false;
                    this.phase = 'result';
                    this.pushNavState('result', 0);
                    this.persistDraft();
                    this.scheduleKiosk();
                    if (window.cookieConsentAccepted && window.cookieConsentAccepted()) {
                        this.saveToStorage();
                        this.saveToHistory(factsDossier);
                    }
                    this.$nextTick(() => setTimeout(() => this.scrollToResult('smooth'), 100));
                    return;
                }

                if (classification === 'medi_combo') {
                    this.factsData = this.mcData;
                    this.journeyKind = 'combo';
                    // Keep MediFacts brief immediately visible while adaptive screening prepares questions
                    this.phase = 'medicore';
                    this.$nextTick(() => setTimeout(() => this.scrollToEl('mc-medicore-panel', 'smooth'), 80));
                }

                // ── Step 3: medi_check OR medi_combo → run adaptive screening questions ─
                this.screeningStep = 1;
                this.screeningStageText = window.PharmasisI18n
                    ? window.PharmasisI18n.t('voice_preparing_questions', 'Preparing clinical questions...')
                    : 'Preparing clinical questions...';
                try {
                    const res = await fetch('/medicheck/screen', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Idempotency-Key': 'screen_' + subId,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            symptoms: prompt,
                            lang: this.conversationLang || 'auto',
                            ui_lang: uiLang,
                            submission_id: 'screen_' + subId,
                            patient_context: this.patientContext,
                            perspective: this.perspective || 'patient',
                        }),
                        signal,
                    });
                    if (res.status === 409) return;
                    const data = await res.json().catch(() => ({}));
                    if (data.resolved_lang) {
                        this.conversationLang = data.resolved_lang;
                    }
                    if (data.triage?.category === 'emergency') {
                        this.showEmergency(data.triage, 'intake');
                    } else if (!res.ok || !data.success) {
                        let errMsg = 'Failed to prepare questions. Please try again.';
                        if (typeof data.error === 'string') errMsg = data.error;
                        else if (typeof data.message === 'string') errMsg = data.message;
                        else if (typeof data.error === 'object') errMsg = Object.values(data.error).flat()[0] || errMsg;
                        this.error = errMsg;
                        if (classification !== 'medi_combo') this.phase = 'intake';
                    } else {
                        const prevAnswers = samePrompt ? { ...this.answers } : {};
                        this.questions = (data.questions || []).map(q => {
                            if (!prevAnswers[q.id]) prevAnswers[q.id] = { chips: [], text: '' };
                            return q;
                        });
                        this.answers = prevAnswers;
                        this.adaptive = !!data.adaptive;
                        this.stageSummary = data.stage_summary || null;
                        this.inputAnalysis = data.input_analysis || this.inputAnalysis || null;
                        this.knownFacts = data.known || {};
                        this.role = this.perspective || data.perspective || 'patient';
                        this.currentQ = 0;
                        this.lastRetryFn = null;
                        // Perspective was chosen at start (default Patient Mode) -> enter questions directly
                        this.phase = 'questions';
                        this.pushNavState('questions', 0);
                        this.persistDraft();
                        this.$nextTick(() => setTimeout(() => this.scrollToEl('screening-panel', 'smooth'), 80));
                    }
                } catch (e) {
                    if (e.name === 'AbortError' || signal.aborted) return; // user cancelled: silent exit
                    this.error = 'Network error. Please try again.';
                    if (classification !== 'medi_combo') this.phase = 'intake';
                } finally {
                    this._screeningAbort = null;
                    this.stopProcessingTimer();
                    this.screening = false;
                    this.screeningStageText = '';
                    this.screeningStep = 0;
                }
            },

            /* Focus and anchor emergency view cleanly below navbar without vertical centering jumps */
            focusEmergencyPanel(behavior = 'smooth') {
                this.prefetchNearbyFacilities('emergency');
                this.$nextTick(() => setTimeout(() => {
                    const panelId = this.mcData?.triage ? 'mc-triage-panel' : 'mc-emergency-panel';
                    this.scrollToEl('ceksehat-section', behavior);
                    const el = document.getElementById(panelId);
                    if (el) {
                        if (!el.hasAttribute('tabindex')) el.setAttribute('tabindex', '-1');
                        el.focus({ preventScroll: true });
                    }
                }, 60));
            },

            /* Rule-based emergency: save pre-emergency state so user can safely return without losing answers. */
            showEmergency(triage, fromPhase = null) {
                this.preEmergencyState = {
                    phase: fromPhase || (this.phase === 'emergency' ? (this.preEmergencyState?.phase || 'intake') : this.phase),
                    currentQ: this.currentQ,
                };
                this.mcData = { classification: 'emergency_alert', triage };
                this.journeyKind = 'emergency';
                this.screening = false;
                this.analyzing = false;
                this.phase = 'emergency';
                this.pushNavState('emergency', this.currentQ);
                this.persistDraft();
                this.focusEmergencyPanel('smooth');
            },

            returnFromEmergency(fromPopstate = false) {
                const target = this.preEmergencyState;
                this.error = '';
                if (target && target.phase === 'questions' && this.questions.length > 0) {
                    this.phase = 'questions';
                    this.currentQ = Math.max(0, Math.min(target.currentQ || 0, this.questions.length - 1));
                    this.mcData = this.factsData || null;
                    this.journeyKind = this.factsData ? 'combo' : 'check';
                    if (!fromPopstate) this.pushNavState('questions', this.currentQ);
                    this.persistDraft();
                    this.$nextTick(() => setTimeout(() => this.scrollToEl('screening-panel', 'smooth'), 80));
                    return;
                }
                this.phase = 'intake';
                this.activeTab = 'text';
                this.symptoms = this.symptoms || this.firstPrompt || '';
                this.mcData = null;
                this.journeyKind = 'check';
                this.persistDraft();
                this.$nextTick(() => {
                    this.autoResizeTextarea();
                    this.scrollToEl('ceksehat-section', 'smooth');
                });
            },

            /* Abort any active AI fetch requests */
            abortInflightRequests() {
                ['_screeningAbort', '_replanAbort', '_concludeAbort', '_perspectiveAbort'].forEach(key => {
                    if (this[key]) {
                        try { this[key].abort(); } catch (e) {}
                        this[key] = null;
                    }
                });
            },

            /* Reset from medicore/emergency panel back to a clean intake */
            resetMcPanel() {
                this.abortInflightRequests();
                this.stopProcessingTimer();
                this.screening = false;
                this.transcribing = false;
                this.analyzing = false;
                this.replanning = false;
                this.perspectiveSwitching = false;
                this.screeningStep = 0;
                this.prefetchedFacilities = null;
                this._facilityPrefetchPromise = null;
                this.phase = 'intake';
                this.mcData = null;
                this.factsData = null;
                this.factsBriefOpen = false;
                this.journeyKind = 'check';
                this.conversationLang = null;
                this.mcShowClinician = false;
                this.preEmergencyState = null;
                this.questions = [];
                this.answers = {};
                this.currentQ = 0;
                this.stageSummary = null;
                this.inputAnalysis = null;
                this.knownFacts = {};
                this.perspectiveCache = { patient: null, doctor: null };
                this.screeningStageText = '';
                this.voiceReviewPending = false;
                this.voicePreview = null;
                sessionStorage.removeItem('medicheckActiveDraft');
            },

            /* Cancel any active screening cycle (loading, questions, concluding) and reset to clean intake */
            cancelAndReset() {
                this.abortInflightRequests();
                this.cancelKiosk();
                this.stopProcessingTimer();
                this.screening = false;
                this.transcribing = false;
                this.analyzing = false;
                this.replanning = false;
                this.perspectiveSwitching = false;
                this.screeningStageText = '';
                this.screeningStep = 0;
                this.phase = 'intake';
                this.questions = [];
                this.answers = {};
                this.currentQ = 0;
                this.mcData = null;
                this.factsData = null;
                this.factsBriefOpen = false;
                this.journeyKind = 'check';
                this.conversationLang = null;
                this.mcShowClinician = false;
                this.preEmergencyState = null;
                this.perspectiveCache = { patient: null, doctor: null };
                this.result = null;
                this.conclusion = null;
                this.error = '';
                this.lastRetryFn = null;
                this.prefetchedFacilities = null;
                this._facilityPrefetchPromise = null;
                this.completedSteps = [];
                this.currentStep = 0;
                this.stageSummary = null;
                this.inputAnalysis = null;
                this.knownFacts = {};
                this.role = this.perspective || 'patient';
                this.voiceReviewPending = false;
                this.voicePreview = null;
                sessionStorage.removeItem('medicheckActiveDraft');
                this.persistDraft();
                this.pushNavState('intake', 0);
                this.$nextTick(() => {
                    this.autoResizeTextarea?.();
                    this.scrollToEl('ceksehat-section', 'smooth');
                });
            },

            /* Start a clean new assessment for normal users WITHOUT reloading or wiping saved history */
            startFreshAssessment() {
                this.cancelKiosk();
                this.abortRecordingCleanly();
                this.resetMcPanel();
                this.result = null;
                this.conclusion = null;
                this.symptoms = '';
                this.firstPrompt = '';
                this.error = '';
                this.lastRetryFn = null;
                this.activeTab = 'text';
                this.perspective = 'patient';
                this.role = 'patient';
                this.showProfilePanel = false;
                this.showContextEditor = false;
                this.showResultTranscript = false;
                this.drawerOpen = false;
                this.drawerTitle = '';
                this.drawerData = null;
                this.copyFeedback = '';
                this.medDraft = { name: '', dose: '', status: 'current' };
                this.medSuggestions = [];
                this.allergyDraft = { name: '', reaction: '' };
                this.patientContext = {
                    patient_relation: 'self',
                    age: '',
                    duration: '',
                    severity: '',
                    ignored_inferred: [],
                    medications: [],
                    allergies: [],
                    allergies_status: 'unknown',
                    conditions: '',
                };
                localStorage.removeItem('medicheckCurrentResult');
                localStorage.removeItem('ceksehatCurrentResult');
                sessionStorage.removeItem('medicheckActiveDraft');
                this.pushNavState('intake', 0);
                this.$nextTick(() => {
                    const ta = this.$refs?.symptomTextarea;
                    if (ta) ta.style.height = 'auto';
                    this.scrollToEl('ceksehat-section', 'smooth');
                });
            },

            /* ══════════════ Phase 2: question stepper ══════════════ */
            toggleChip(qId, choice) {
                const q = this.questions.find(x => x.id === qId);
                const a = this.answers[qId] || (this.answers[qId] = { chips: [], text: '' });
                if (q && q.allow_multiple) {
                    const i = a.chips.indexOf(choice);
                    if (i >= 0) a.chips.splice(i, 1); else a.chips.push(choice);
                } else {
                    a.chips = a.chips[0] === choice ? [] : [choice];
                }
                if (q?.values) {
                    // "None", "don't know" and "prefer not to say" exclude every other choice.
                    const solo = ['none', 'unknown', 'declined'];
                    const value = q.values[q.choices.indexOf(choice)];
                    if (q.allow_multiple && a.chips.includes(choice)) {
                        a.chips = solo.includes(value)
                            ? [choice]
                            : a.chips.filter(c => !solo.includes(q.values[q.choices.indexOf(c)]));
                    }
                }
                // NOTE: Red-flag chips NEVER trigger destructive navigation on a single tap!
                // An inline confirmation banner appears right on the card so genuine emergencies
                // have zero delay (tel:119 immediately visible) while accidental taps are easily undone.
                this.persistDraft();
            },
            selectedRedFlags() {
                // Find the red-flags question in the current step group (may be grouped with other questions)
                const qs = this.currentStepQuestions || [];
                const rfQ = qs.find(q => q.triage_key === 'red_flags' && q.values) || null;
                if (!rfQ) return [];
                const solo = ['none', 'unknown', 'declined'];
                return (this.answers[rfQ.id]?.chips || []).filter(c => {
                    const v = rfQ.values[rfQ.choices.indexOf(c)];
                    return v && !solo.includes(v);
                });
            },
            confirmRedFlagEmergency() {
                const qs = this.currentStepQuestions || [];
                const rfQ = qs.find(q => q.triage_key === 'red_flags') || this.currentQuestion;
                if (rfQ?.escalation) {
                    this.showEmergency(rfQ.escalation, 'questions');
                }
            },
            clearSelectedRedFlags() {
                const qs = this.currentStepQuestions || [];
                const rfQ = qs.find(q => q.triage_key === 'red_flags') || this.currentQuestion;
                if (!rfQ || !this.answers[rfQ.id]) return;
                const solo = ['none', 'unknown', 'declined'];
                this.answers[rfQ.id].chips = (this.answers[rfQ.id].chips || []).filter(c => {
                    const v = rfQ.values?.[rfQ.choices.indexOf(c)];
                    return solo.includes(v);
                });
                this.persistDraft();
            },
            chipSelected(qId, choice) {
                return (this.answers[qId]?.chips || []).includes(choice);
            },
            currentAnswered() {
                const qs = this.currentStepQuestions || [];
                if (!qs.length) return false;
                return qs.some(q => {
                    const a = this.answers[q.id] || { chips: [], text: '' };
                    if (q.structured_meds_allergies && (this.patientContext.medications.length || this.patientContext.allergies.length || this.patientContext.allergies_status === 'none_known')) {
                        return true;
                    }
                    return a.chips.length > 0 || (a.text || '').trim().length > 0;
                });
            },
            /* Safety answers as fixed codes, not translated text. */
            collectTriageObject() {
                const triage = {};
                this.questions.filter(q => q.triage_key).forEach(q => {
                    const values = (this.answers[q.id]?.chips || []).map(c => q.values?.[q.choices.indexOf(c)]).filter(Boolean);
                    if (!values.length) return;
                    if (q.allow_multiple) triage[q.triage_key] = values;
                    else triage[q.triage_key] = values[0];
                });
                return triage;
            },
            appendTriage(body) {
                const triage = this.collectTriageObject();
                Object.entries(triage).forEach(([k, v]) => {
                    if (Array.isArray(v)) v.forEach(item => body.append(`triage[${k}][]`, item));
                    else body.append(`triage[${k}]`, v);
                });
            },

            /* Ask the server to re-plan. Surface errors explicitly instead of failing silently. */
            async replan() {
                if (this._replanAbort) {
                    try { this._replanAbort.abort(); } catch (e) {}
                }
                this._replanAbort = new AbortController();
                const replanSignal = this._replanAbort.signal;
                try {
                    // Send QA through the last question of the current step group
                    const stepEndIdx = this.currentStepGroup ? this.currentStepGroup.endIdx : this.currentQ;
                    const res = await fetch('/medicheck/next', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({
                            symptoms: this.firstPrompt,
                            lang: this.conversationLang || 'auto',
                            ui_lang: window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en',
                            qa: this.buildQaPayload().slice(0, stepEndIdx + 1),
                            triage: this.collectTriageObject(),
                            patient_context: this.patientContext,
                            perspective: this.perspective || 'patient',
                        }),
                        signal: replanSignal,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (replanSignal.aborted) return false;
                    if (!res.ok || !data.success) {
                        this.error = data.error || data.message || 'Could not refresh follow-up questions; continuing with current list.';
                        return true;
                    }
                    if (data.triage?.category === 'emergency') {
                        this.showEmergency(data.triage, 'questions');
                        return false;
                    }
                    const done = this.questions.slice(0, stepEndIdx + 1);
                    const ids = new Set(done.map(q => q.id));
                    const planned = (data.questions || []).filter(q => !ids.has(q.id));
                    const extra = this.questions.slice(stepEndIdx + 1)
                        .filter(q => !q.is_role && !/^(triage|intake)_/.test(q.id));
                    planned.forEach(q => { if (!this.answers[q.id]) this.answers[q.id] = { chips: [], text: '' }; });
                    this.questions = [...done, ...planned, ...extra];
                    if (data.stage_summary) this.stageSummary = data.stage_summary;
                    if (data.input_analysis) this.inputAnalysis = data.input_analysis;
                    if (data.known) this.knownFacts = data.known;
                    this.persistDraft();
                } catch (e) {
                    if (e.name === 'AbortError' || replanSignal.aborted) return false;
                    this.error = 'Network issue while updating questions. Your answers are preserved.';
                } finally {
                    this._replanAbort = null;
                }
                return true;
            },

            async nextQ() {
                if (this.replanning || this.analyzing) return;
                this.error = '';
                // If any red-flags question in this step has selections, require confirmation first
                if (this.selectedRedFlags().length > 0) {
                    this.confirmRedFlagEmergency();
                    return;
                }
                if (this.adaptive) {
                    this.replanning = true;
                    const carryOn = await this.replan();
                    this.replanning = false;
                    if (!carryOn) return;
                }
                if (!this.isLastQuestion) {
                    // Advance currentQ to the startIdx of the next step group
                    const nextStepIndex = this.currentStepIndex + 1;
                    const steps = this.questionSteps;
                    const nextStartIdx = steps[nextStepIndex]?.startIdx ?? (this.currentStepGroup?.endIdx ?? this.currentQ) + 1;
                    this.currentQ = Math.min(nextStartIdx, this.questions.length - 1);
                    this.pushNavState('questions', this.currentQ);
                    this.persistDraft();
                    this.$nextTick(() => this.scrollToEl('screening-panel', 'smooth'));
                } else {
                    // Perspective was chosen upfront -> finishing last step proceeds directly to conclusion
                    this.role = this.perspective || this.role || 'patient';
                    this.persistDraft();
                    this.runConclude();
                }
            },
            prevQ() {
                if (this.replanning || this.analyzing) return;
                const prevStepIndex = this.currentStepIndex - 1;
                if (prevStepIndex >= 0) {
                    const steps = this.questionSteps;
                    this.currentQ = steps[prevStepIndex]?.startIdx ?? Math.max(0, this.currentQ - 1);
                    this.persistDraft();
                }
            },

            /* Switch perspective directly on the results page — uses cached result or re-concludes without repeating intake */
            async switchPerspective(newRole) {
                const targetRole = newRole === 'doctor' ? 'doctor' : 'patient';
                if (this.perspectiveSwitching || this.analyzing || !this.result) return;
                if (targetRole === (this.role || this.perspective)) return;

                if (this.perspectiveCache && this.perspectiveCache[targetRole]) {
                    this.role = targetRole;
                    this.perspective = targetRole;
                    this.result = this.perspectiveCache[targetRole];
                    this.conclusion = this.result?.conclusion || null;
                    this.persistDraft();
                    return;
                }

                this.perspectiveSwitching = true;
                this.error = '';
                this.startProcessingTimer();
                this._perspectiveAbort = new AbortController();
                const perspSignal = this._perspectiveAbort.signal;
                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                    const uiLang = window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : (document.documentElement.lang || 'en');
                    const payload = {
                        classification: this.dossierClassification,
                        facts_data: this.factsData || null,
                        symptoms: this.firstPrompt || this.result?.symptoms || '',
                        qa: this.buildQaPayload(),
                        triage: this.collectTriageObject(),
                        role: targetRole,
                        perspective: targetRole,
                        lang: this.conversationLang || this.result?.lang || 'auto',
                        ui_lang: uiLang,
                        patient_context: this.patientContext,
                        submission_id: 'persp_' + targetRole + '_' + this.newSubmissionId(),
                    };
                    const res = await fetch('/medicheck/conclude', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                        body: JSON.stringify(payload),
                        signal: perspSignal,
                    });
                    const data = await res.json().catch(() => ({}));
                    if (perspSignal.aborted) return;
                    if (res.ok && data.success && data.data) {
                        this.role = targetRole;
                        this.perspective = targetRole;
                        this.result = data.data;
                        this.conclusion = data.data.conclusion || null;
                        this.perspectiveCache[targetRole] = data.data;
                        if (window.cookieConsentAccepted && window.cookieConsentAccepted()) {
                            this.saveToStorage();
                        }
                        this.persistDraft();
                    } else {
                        this.error = data.error || data.message || 'Could not switch perspective. Please try again.';
                    }
                } catch (e) {
                    if (e.name === 'AbortError' || perspSignal.aborted) return;
                    this.error = 'Network error switching perspective.';
                } finally {
                    this._perspectiveAbort = null;
                    this.stopProcessingTimer();
                    this.perspectiveSwitching = false;
                }
            },

            /* Role selection — legacy path if a role-chip question ever renders */
            selectRole(choice, index) {
                if (this.analyzing) return;
                const roleQ = this.roleQuestion;
                if (roleQ) this.answers[roleQ.id] = { chips: [choice], text: '' };
                const selectedRole = index === 0 ? 'doctor' : 'patient';
                this.role = selectedRole;
                this.perspective = selectedRole;
                this.persistDraft();
                this.runConclude();
            },

            /* ══════════════ Phase 3 → 4: conclude ══════════════ */
            buildQaPayload() {
                return this.questions
                    .filter(q => !q.is_role)
                    .map(q => {
                        const a = this.answers[q.id] || { chips: [], text: '' };
                        const parts = [];
                        if (a.chips.length) parts.push(a.chips.join(', '));
                        if ((a.text || '').trim()) parts.push(a.text.trim());
                        return {
                            id: q.id,
                            type: q.triage_key || q.id,
                            question: q.question,
                            answer: parts.join('; ') || '(not answered)',
                        };
                    });
            },

            async runConclude(submissionId = null) {
                if (this.analyzing) return;
                const subId = submissionId || this.newSubmissionId();
                const targetRole = this.role || this.perspective || 'patient';
                this.role = targetRole;
                this.error = '';
                this.lastRetryFn = () => this.runConclude(subId);
                this.analyzing = true;
                this.phase = 'concluding';

                // Real milestone tracking (NO fake delays)
                this.completedSteps = [];
                this.currentStep = 0; // Step 0: Packaging transcript
                this.processingElapsed = 0;
                this.startProcessingTimer();

                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                const bodyObj = {
                    classification: this.dossierClassification,
                    facts_data: this.factsData || null,
                    symptoms: this.firstPrompt,
                    role: targetRole,
                    perspective: targetRole,
                    lang: this.conversationLang || 'auto',
                    ui_lang: window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en',
                    submission_id: 'conclude_' + subId,
                    qa: this.buildQaPayload(),
                    triage: this.collectTriageObject(),
                    patient_context: this.patientContext,
                };

                // Milestone 1 done once transcript & payload are built
                if (this.concludeSteps[0]) this.completedSteps.push(this.concludeSteps[0].id);
                this.currentStep = 1; // Step 1 active strictly while HTTP request is in flight

                // Refresh or finalize parallel IP/device facility lookup while AI writes clinical conclusion
                this.prefetchNearbyFacilities(this.recommendedFacilityCategory);

                this.persistDraft();
                this.$nextTick(() => setTimeout(() => this.scrollToEl('screening-panel', 'smooth'), 60));

                this._concludeAbort = new AbortController();
                const concludeSignal = this._concludeAbort.signal;

                try {
                    const res = await fetch('/medicheck/conclude', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Idempotency-Key': 'conclude_' + subId,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify(bodyObj),
                        signal: concludeSignal,
                    });
                    if (res.status === 409) {
                        this.stopProcessingTimer();
                        return;
                    }
                    const data = await res.json().catch(() => ({}));
                    this.stopProcessingTimer();

                    if (data.data?.conclusion?.triage?.category === 'emergency') {
                        this.showEmergency(data.data.conclusion.triage, 'questions');
                        return;
                    }

                    if (!res.ok || !data.success) {
                        let errMsg = 'Failed to build the conclusion. Please try again.';
                        if (typeof data.error === 'string') errMsg = data.error;
                        else if (typeof data.message === 'string') errMsg = data.message;
                        else if (typeof data.error === 'object') errMsg = Object.values(data.error).flat()[0] || errMsg;
                        this.error = errMsg;
                        this.phase = 'questions';
                        this.persistDraft();
                    } else {
                        // Mark all real steps completed on actual server response (zero artificial sleeps)
                        this.completedSteps = this.concludeSteps.map(s => s.id);
                        this.currentStep = this.concludeSteps.length;
                        this.result = data.data;
                        this.conclusion = data.data?.conclusion || null;
                        this.perspectiveCache[targetRole] = data.data;
                        this.lastRetryFn = null;
                        this.phase = 'result';
                        this.pushNavState('result', this.currentQ);
                        this.persistDraft();
                        this.scheduleKiosk();

                        if (window.cookieConsentAccepted && window.cookieConsentAccepted()) {
                            this.saveToStorage();
                            this.saveToHistory(data.data);
                        }

                        this.$nextTick(() => setTimeout(() => this.scrollToResult('smooth'), 120));
                    }
                } catch (e) {
                    if (e.name === 'AbortError') return; // user cancelled: silent exit
                    this.stopProcessingTimer();
                    this.error = 'The connection was interrupted. Your answers are saved. Please try again.';
                    this.phase = 'questions';
                    this.persistDraft();
                } finally {
                    this._concludeAbort = null;
                    this.stopProcessingTimer();
                    this.analyzing = false;
                }
            },

            startProcessingTimer() {
                this.stopProcessingTimer();
                this.processingElapsed = 0;
                this._processingTimer = setInterval(() => {
                    this.processingElapsed++;
                }, 1000);
            },
            stopProcessingTimer() {
                if (this._processingTimer) {
                    clearInterval(this._processingTimer);
                    this._processingTimer = null;
                }
            },

            /* ══════════════ Voice recording (feeds first prompt) ══════════════ */
            async toggleRecording() {
                if (this.screening) return;
                if (this.recording) this.stopRecording(); else await this.startRecording();
            },
            async startRecording() {
                this.error = '';
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    this.audioChunks = [];
                    const mimeType = MediaRecorder.isTypeSupported('audio/webm;codecs=opus') ? 'audio/webm;codecs=opus'
                        : MediaRecorder.isTypeSupported('audio/webm') ? 'audio/webm' : 'audio/ogg';
                    this.mediaRecorder = new MediaRecorder(stream, { mimeType });
                    this.mediaRecorder.ondataavailable = (e) => { if (e.data.size > 0) this.audioChunks.push(e.data); };
                    this.mediaRecorder.onstop = () => {
                        stream.getTracks().forEach(t => t.stop());
                        this.stopWaveform();
                        this.transcribeAudio();
                    };
                    this.mediaRecorder.start(200);
                    this.recording = true;
                    this.startWaveform(stream);
                } catch (e) {
                    this.error = 'Microphone access denied. Please allow the microphone or type your symptoms below.';
                }
            },
            stopRecording() {
                if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') this.mediaRecorder.stop();
                this.recording = false;
            },
            abortRecordingCleanly() {
                if (this.mediaRecorder) {
                    try { this.mediaRecorder.onstop = null; } catch (e) {}
                    try {
                        if (this.mediaRecorder.state !== 'inactive') this.mediaRecorder.stop();
                    } catch (e) {}
                    try {
                        this.mediaRecorder.stream?.getTracks().forEach(t => t.stop());
                    } catch (e) {}
                }
                this.stopWaveform();
                this.recording = false;
                this.audioChunks = [];
            },
            getAudioExt() {
                const mime = this.mediaRecorder?.mimeType || '';
                if (mime.includes('ogg')) return 'ogg';
                if (mime.includes('mp4')) return 'mp4';
                return 'webm';
            },
            /* Voice → text via Whisper (POST /medicheck/transcribe), ALWAYS requiring user review & edit before screening. */
            async transcribeAudio() {
                if (this.audioChunks.length === 0) return;
                this.transcribing = true;
                this.error = '';
                const blob = new Blob(this.audioChunks, { type: this.mediaRecorder?.mimeType || 'audio/webm' });
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;
                try {
                    const body = new FormData();
                    body.append('audio', blob, `recording.${this.getAudioExt()}`);
                    body.append('lang', 'auto');
                    const res = await fetch('/medicheck/transcribe', {
                        method: 'POST',
                        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                        body
                    });
                    const data = await res.json();
                    if (res.ok && data.text) {
                        this.symptoms = data.text;
                        this.voiceRawTranscript = data.text;
                        this.voicePreview = data.preview || null;
                        this.voiceReviewPending = true;
                        this.activeTab = 'text';
                        this.persistDraft();
                        this.$nextTick(() => {
                            this.autoResizeTextarea();
                            this.$refs.symptomTextarea?.focus();
                        });
                        return;
                    } else {
                        this.error = (typeof data.error === 'string' ? data.error : 'Failed to transcribe audio. Please type your symptoms instead.');
                    }
                } catch (e) {
                    this.error = 'Failed to transcribe audio. Please type your symptoms instead.';
                } finally {
                    this.transcribing = false;
                }
            },
            startWaveform(stream) {
                try {
                    const ctx = new (window.AudioContext || window.webkitAudioContext)();
                    const src = ctx.createMediaStreamSource(stream);
                    const analyser = ctx.createAnalyser();
                    analyser.fftSize = 64;
                    src.connect(analyser);
                    this._audioCtx = ctx;
                    this._waveData = new Uint8Array(analyser.frequencyBinCount);
                    const canvas = this.$refs.waveCanvas;
                    if (!canvas) return;
                    const cctx = canvas.getContext('2d');
                    const W = canvas.width, H = canvas.height;
                    const bars = analyser.frequencyBinCount;
                    const barW = Math.floor(W / bars) - 1;
                    const draw = () => {
                        if (!this.recording) return;
                        this._rafId = requestAnimationFrame(draw);
                        analyser.getByteFrequencyData(this._waveData);
                        cctx.clearRect(0, 0, W, H);
                        this._waveData.forEach((val, i) => {
                            const barH = Math.max(3, (val / 255) * H);
                            const hue = 180 - (i / bars) * 20;
                            cctx.fillStyle = `hsla(${hue}, 55%, 48%, 0.9)`;
                            cctx.beginPath();
                            cctx.roundRect(i * (barW + 1), (H - barH) / 2, barW, barH, 2);
                            cctx.fill();
                        });
                    };
                    draw();
                } catch (e) { /* graceful */ }
            },
            stopWaveform() {
                if (this._rafId) cancelAnimationFrame(this._rafId);
                if (this._audioCtx) { try { this._audioCtx.close(); } catch (e) { } }
                this._rafId = null; this._audioCtx = null;
                const canvas = this.$refs.waveCanvas;
                if (canvas) canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
            },

            /* ══════════════ Drawer (drug detail — enriched with interactions & verification) ══════════════ */
            drugInteractionsFor(d) {
                const list = this.conclusion?.interactions || [];
                if (!list.length || !d) return [];
                const terms = [d.name, d.generic].filter(Boolean).map(x => String(x).toLowerCase());
                return list.filter(i => {
                    const a = String(i.drug_a || '').toLowerCase();
                    const b = String(i.drug_b || '').toLowerCase();
                    return terms.some(t => a.includes(t) || b.includes(t) || t.includes(a) || t.includes(b));
                });
            },
            openDrugDrawer(d) {
                if (!d) return;
                this.openDrawer(d.name || 'Medication Details', {
                    mechanism: d.mechanism || '',
                    how_to_take: d.how_to_take || '',
                    duration: d.duration || '',
                    route: d.route || '',
                    contraindications: Array.isArray(d.contraindications) ? d.contraindications : [],
                    side_effects: Array.isArray(d.side_effects) ? d.side_effects : [],
                    interactions: this.drugInteractionsFor(d),
                    reference_source: d.notes || '',
                    __drug: {
                        generic: d.generic || '',
                        drug_class: d.drug_class || '',
                        dosage: [d.dose, d.frequency].filter(Boolean).join(' · '),
                        db_found: !!d.db_found,
                        db_url: d.db_url || '',
                    }
                });
            },
            openDrawer(title, data) { this.drawerTitle = title; this.drawerData = data; this.drawerOpen = true; },
            closeDrawer() { this.drawerOpen = false; },

            /* The AI mirrors the user's input language, so normalize its badge
               labels back to English to keep the chrome consistent. */
            severityLabel(v) {
                const m = { 'hindari': 'Avoid', 'hati-hati': 'Caution', 'pantau': 'Monitor' };
                const k = String(v || '').toLowerCase();
                return m[k] || v;
            },
            likelihoodLabel(v) {
                const m = { 'tinggi': 'High', 'sedang': 'Moderate', 'rendah': 'Low' };
                const k = String(v || '').toLowerCase();
                return m[k] || v;
            },

            /* ══════════════ Scroll helpers ══════════════ */
            scrollToEl(id, behavior) {
                const el = document.getElementById(id);
                if (!el) return;
                const wrapper = document.getElementById('scroll-wrapper');
                const wrapperStyle = wrapper ? window.getComputedStyle(wrapper).overflowY : '';
                const useWrapper = Boolean(
                    wrapper &&
                    (wrapperStyle === 'auto' || wrapperStyle === 'scroll') &&
                    wrapper.scrollHeight > wrapper.clientHeight + 2
                );
                const nav = document.getElementById('nav-shell');
                const navClearance = (nav ? Math.ceil(nav.getBoundingClientRect().height) : 64) + 16;
                if (useWrapper) {
                    const elTop = el.getBoundingClientRect().top;
                    const wrapperTop = wrapper.getBoundingClientRect().top;
                    if (id === 'ceksehat-section' || id === 'medicheck-output-page') {
                        const rawOffset = Math.max(0, elTop - wrapperTop + wrapper.scrollTop);
                        const offset = rawOffset <= 24 ? 0 : rawOffset;
                        wrapper.scrollTo({ top: offset, behavior: behavior || 'smooth' });
                        return;
                    }
                    const rawOffset = Math.max(0, elTop - wrapperTop + wrapper.scrollTop - navClearance);
                    const offset = rawOffset <= 24 ? 0 : rawOffset;
                    wrapper.scrollTo({ top: offset, behavior: behavior || 'smooth' });
                } else {
                    const rawY = (id === 'ceksehat-section' || id === 'medicheck-output-page')
                        ? Math.max(0, el.getBoundingClientRect().top + window.scrollY)
                        : Math.max(0, el.getBoundingClientRect().top + window.scrollY - navClearance);
                    window.scrollTo({ top: rawY <= 24 ? 0 : rawY, behavior: behavior || 'smooth' });
                }
            },
            scrollToResult(behavior) {
                const el = document.getElementById('medicheck-output-page');
                if (!el) return;
                this.scrollToEl('medicheck-output-page', behavior || 'smooth');
                // Focus the element so screen readers and keyboard nav follow along
                if (!el.hasAttribute('tabindex')) el.setAttribute('tabindex', '-1');
                el.focus({ preventScroll: true });
            },

            /* ══════════════ Kiosk popup (strictly explicit via ?kiosk=1) ══════════════ */
            scheduleKiosk() {
                this.cancelKiosk();
                if (!this.isKioskMode) return;
                this._kioskAppear = setTimeout(() => {
                    if (this.phase === 'result') this.startKioskCountdown();
                }, this.kioskDelay * 1000);
            },
            startKioskCountdown() {
                this.clearKioskTimers();
                this.kioskCountdown = this.kioskDuration;
                this.showKioskPopup = true;
                this._kioskTick = setInterval(() => {
                    this.kioskCountdown--;
                    if (this.kioskCountdown <= 0) this.resetKiosk();
                }, 1000);
            },
            snoozeKiosk() {
                this.cancelKiosk();
                this._kioskSnooze = setTimeout(() => {
                    if (this.phase === 'result') this.startKioskCountdown();
                }, this.kioskDelay * 1000);
            },
            resetKiosk() {
                this.cancelKiosk();
                localStorage.removeItem('medicheckCurrentResult');
                localStorage.removeItem('ceksehatCurrentResult');
                sessionStorage.removeItem('medicheckActiveDraft');
                window.location.reload();
            },
            clearKioskTimers() {
                if (this._kioskTick) { clearInterval(this._kioskTick); this._kioskTick = null; }
                if (this._kioskSnooze) { clearTimeout(this._kioskSnooze); this._kioskSnooze = null; }
                if (this._kioskAppear) { clearTimeout(this._kioskAppear); this._kioskAppear = null; }
            },
            cancelKiosk() { this.clearKioskTimers(); this.showKioskPopup = false; },

            /* ══════════════ localStorage ══════════════ */
            saveToStorage() {
                if (!this.result) return;
                try {
                    localStorage.setItem('medicheckCurrentResult', JSON.stringify({
                        id: 'cs_' + Date.now(),
                        savedAt: new Date().toISOString(),
                        firstPrompt: this.firstPrompt || '',
                        factsData: this.factsData || this.result?.facts_data || null,
                        questions: this.questions || [],
                        answers: this.answers || {},
                        result: this.result
                    }));
                } catch (e) { /* ignore */ }
            },
            saveToHistory(resultData) {
                try {
                    let history = JSON.parse(localStorage.getItem('medicheckHistory') || '[]');
                    if (!Array.isArray(history)) history = [];
                    const c = resultData.conclusion || {};
                    const cls = resultData.classification || (this.factsData ? 'medi_combo' : 'medi_check');
                    let conds = [];
                    if (cls === 'medi_facts' && this.factsData?.summary_title) {
                        conds = [this.factsData.summary_title];
                    } else if (resultData.role === 'doctor') {
                        conds = (c.differential || []).map(d => d.name).slice(0, 2);
                    } else {
                        conds = [c.assumed_condition?.name].filter(Boolean);
                    }
                    const rec = {
                        id: 'cs_' + Date.now(),
                        date: new Date().toISOString(),
                        classification: cls,
                        urgency: c.triage?.category || null,
                        firstPrompt: this.firstPrompt || resultData.symptoms || '',
                        preview: (resultData.symptoms || '').substring(0, 80) + ((resultData.symptoms || '').length > 80 ? '...' : ''),
                        conditions: conds,
                        role: resultData.role || 'patient',
                        factsData: this.factsData || resultData.facts_data || null,
                        questions: this.questions || [],
                        answers: this.answers || {},
                        result: resultData
                    };
                    history.unshift(rec);
                    if (history.length > 10) history = history.slice(0, 10);
                    localStorage.setItem('medicheckHistory', JSON.stringify(history));
                    window.dispatchEvent(new CustomEvent('medicheck-history-updated'));
                    return rec.id;
                } catch (e) { return null; }
            },

            /* ══════════════ Plain-text report (Unified Dossier parity across all types) ══════════════ */
            buildReport() {
                const r = this.result, c = this.conclusion;
                if (!r && this.phase === 'emergency' && this.mcData) {
                    const ea = this.mcData.emergency_alert || {};
                    const tri = this.mcData.triage;
                    let et = 'PHARMASIS MEDICORE EMERGENCY BRIEF\n';
                    et += `Date: ${new Date().toLocaleString('en-US')}\n`;
                    et += `Input: ${this.firstPrompt || this.symptoms || 'N/A'}\n\n`;
                    if (tri) {
                        et += `URGENCY: ${tri.title}\n${tri.meaning}\n`;
                        [...(tri.next_steps || []), tri.watch_for].filter(Boolean).forEach(x => et += `- ${x}\n`);
                    } else if (ea.title || this.cleanEmergencyTitle) {
                        et += `${this.stripEmojis(ea.title) || this.cleanEmergencyTitle}\n${this.stripEmojis(ea.message) || this.cleanEmergencyMessage}\n`;
                        (ea.actions || []).forEach(x => et += `- ${this.stripEmojis(x)}\n`);
                    }
                    return et + '\nGenerated by Pharmasis MediCore\nhttps://pharmasis.id\n';
                }
                if (!r || !c) return '';
                const watermark = '\nGenerated by Pharmasis MediCore\nhttps://pharmasis.id\n';
                const cls = r.classification || this.dossierClassification;
                const fd = this.factsData || r.facts_data || r.factsData || null;
                const clsLabel = cls === 'medi_facts' ? 'MediFacts Educational Brief' : (cls === 'medi_combo' ? 'MediCombo Facts + Screening Dossier' : 'MediCheck Clinical Triage Dossier');

                let t = 'PHARMASIS MEDICORE DOSSIER\n';
                t += `Type: ${clsLabel}\n`;
                t += `Date: ${new Date().toLocaleString('en-US')}\n`;
                t += `Perspective: ${r.role === 'doctor' ? 'Clinician Dossier (Professional reference material only. Not personal prescribing advice.)' : 'Patient Brief'}\n`;
                t += `Initial Query / Symptoms: ${r.symptoms || 'N/A'}\n\n`;

                // 1. Urgency & Immediate Action
                const tri = c.triage;
                if (tri) {
                    t += `${(tri.labels?.heading || 'URGENCY').toUpperCase()}: ${tri.title}\n${tri.meaning}\n`;
                    [...(tri.next_steps || []), ...(tri.reasons || []), ...(tri.missing || []), tri.watch_for, tri.labels?.not_diagnosis].filter(Boolean).forEach(x => t += `- ${x}\n`);
                    t += '\n';
                }

                // 2. Primary Clinical Assessment / Educational Facts
                if (r.role === 'doctor') {
                    t += '[PROFESSIONAL REFERENCE MATERIAL: Verify clinically against local formulary & patient status.]\n\n';
                    if (c.clinical_summary) t += `CLINICAL SUMMARY${c.icd10 ? ` (ICD-10: ${c.icd10})` : ''}\n${c.clinical_summary}\n\n`;
                    if (c.differential?.length) {
                        t += 'DIFFERENTIAL DIAGNOSIS\n';
                        c.differential.forEach(d => { t += `[${this.likelihoodLabel(d.likelihood)}] ${d.name}\n  ${d.rationale || ''}\n`; });
                        t += '\n';
                    }
                    if (c.drugs?.length) {
                        t += 'PHARMACOLOGIC REGIMEN\n';
                        c.drugs.forEach(d => {
                            const spec = [d.dose, d.frequency, d.duration, d.route].filter(Boolean).join(', ');
                            t += `${d.name}${d.generic ? ` (${d.generic})` : ''}${spec ? `: ${spec}` : ''} [${d.db_found ? 'Catalog Match' : 'AI Reference'}]\n`;
                            if (d.drug_class) t += `  Class: ${d.drug_class}\n`;
                            if (d.mechanism) t += `  MoA: ${d.mechanism}\n`;
                            if (d.contraindications?.length) t += `  Contraindications: ${d.contraindications.join(', ')}\n`;
                            if (d.notes) t += `  Notes: ${d.notes}\n`;
                        });
                        t += '\n';
                    }
                    if (c.interactions?.length) {
                        t += 'DRUG INTERACTIONS\n';
                        c.interactions.forEach(i => { t += `[${this.severityLabel(i.severity)}] ${i.drug_a} + ${i.drug_b}: ${i.effect}\n  Management: ${i.management || '-'}\n`; });
                        t += '\n';
                    }
                    if (c.management?.length) { t += 'MANAGEMENT\n'; c.management.forEach(m => t += `- ${m}\n`); t += '\n'; }
                    if (c.red_flags?.length) { t += 'RED FLAGS\n'; c.red_flags.forEach(m => t += `- ${m}\n`); t += '\n'; }
                } else {
                    if (c.reassurance) t += `${c.reassurance}\n\n`;
                    if (c.assumed_condition?.name) t += `LIKELY CONDITION: ${c.assumed_condition.name}\n${c.assumed_condition.plain_explanation || ''}\n\n`;
                    if (c.self_care?.length) { t += 'SELF-CARE\n'; c.self_care.forEach(s => t += `- ${s}\n`); t += '\n'; }
                    if (c.lifestyle?.length) { t += 'LIFESTYLE ADJUSTMENTS\n'; c.lifestyle.forEach(s => t += `- ${s}\n`); t += '\n'; }
                    if (c.which_doctor) t += `RECOMMENDED CARE: ${c.which_doctor}\n`;
                    if (c.what_to_ask_doctor?.length) { t += 'QUESTIONS FOR YOUR DOCTOR:\n'; c.what_to_ask_doctor.forEach(s => t += `- ${s}\n`); t += '\n'; }
                    if (c.when_to_seek_care) t += `WHEN TO SEEK MEDICAL CARE: ${c.when_to_seek_care}\n\n`;
                }

                // 3. MediFacts / MediCombo Educational Context + Dual-Mode Facts Conclusions
                if (fd?.medical_facts_payload) {
                    const fp = fd.medical_facts_payload;
                    t += `MEDICAL FACTS BRIEF${fd.summary_title ? `: ${fd.summary_title}` : ''}\n`;
                    if (fp.core_explanation) t += `${fp.core_explanation}\n`;
                    (fp.key_points || []).forEach(kp => { t += `- ${kp.heading}: ${kp.content}\n`; });
                    t += '\n';
                }
                if (cls === 'medi_facts' && fd?.conclusions) {
                    if (r.role === 'doctor' && fd.conclusions.clinician_mode) {
                        const cm = fd.conclusions.clinician_mode;
                        if (cm.pathophysiology) t += `PATHOPHYSIOLOGY\n${cm.pathophysiology}\n\n`;
                        if (cm.differential_diagnoses?.length) {
                            t += 'RELATED DIFFERENTIALS\n';
                            cm.differential_diagnoses.forEach(d => t += `- [${d.likelihood}] ${d.disease}${d.icd_10 ? ` (${d.icd_10})` : ''}\n`);
                            t += '\n';
                        }
                        if (cm.recommended_workup?.length) { t += 'RECOMMENDED WORKUP\n'; cm.recommended_workup.forEach(w => t += `- ${w}\n`); t += '\n'; }
                        const regs = Array.isArray(cm.drug_regimen_considerations) ? cm.drug_regimen_considerations : (cm.drug_regimen_considerations ? [cm.drug_regimen_considerations] : []);
                        if (regs.length) { t += 'DRUG REGIMEN CONSIDERATIONS\n'; regs.forEach(x => t += `- ${x}\n`); t += '\n'; }
                    } else if (fd.conclusions.patient_mode) {
                        const pm = fd.conclusions.patient_mode;
                        if (pm.explanation) t += `PATIENT EXPLANATION\n${pm.explanation}\n\n`;
                        if (pm.self_care_tips?.length) { t += 'SELF-CARE TIPS\n'; pm.self_care_tips.forEach(s => t += `- ${s}\n`); t += '\n'; }
                        if (pm.recommended_specialist) t += `RECOMMENDED SPECIALIST: ${pm.recommended_specialist}\n\n`;
                    }
                }

                // 4. Evidence & Transparency
                const qr = c.quality;
                if (qr) {
                    t += `${qr.labels.title.toUpperCase()}\n`;
                    if (r.role !== 'doctor') t += `- ${qr.labels.possibility}\n- ${qr.labels.recommendation}\n`;
                    [...(qr.notices || []), ...(qr.limits || [])].forEach(x => t += `- ${x}\n`);
                    t += '\n';
                }
                const ev = c.evidence;
                if (ev) {
                    t += `${ev.labels.title.toUpperCase()}\n${ev.labels.status[ev.status]}\n`;
                    (ev.claims || []).forEach(x => {
                        const refs = [...(x.supports || []), ...(x.contradicts || [])].map(q => `[${q.source}]`).join('');
                        t += `- (${ev.labels.claim[x.status]}) ${x.text} ${refs}\n`;
                    });
                    (ev.sources || []).forEach(s => { t += `[${s.id}] ${s.title}. ${s.publisher}. ${s.date || ev.labels.no_date}. ${s.url}\n`; });
                    t += '\n';
                }

                // 5. Screening Transcript
                if ((r.qa || []).length) {
                    t += 'CONSULTATION TRANSCRIPT\n';
                    r.qa.forEach(p => { t += `- ${p.question}\n  ${p.answer}\n`; });
                    t += '\n';
                }
                if (c.disclaimer) t += `${c.disclaimer}\n`;
                t += watermark;
                return t;
            },

            async copyResult() {
                const text = this.buildReport();
                if (!text) return;
                const copiedMsg = window.PharmasisI18n ? window.PharmasisI18n.t('result_btn_copied', 'Copied!') : 'Copied!';
                try {
                    await navigator.clipboard.writeText(text);
                    this.copyFeedback = copiedMsg;
                    setTimeout(() => this.copyFeedback = '', 2000);
                } catch (e) {
                    const ta = document.createElement('textarea');
                    ta.value = text; document.body.appendChild(ta); ta.select();
                    document.execCommand('copy'); document.body.removeChild(ta);
                    this.copyFeedback = copiedMsg;
                    setTimeout(() => this.copyFeedback = '', 2000);
                }
            },
            async shareResult() {
                const text = this.buildReport();
                if (!text) return;
                const shareData = { title: 'MediCheck Report', text };
                if (navigator.canShare && navigator.canShare(shareData)) {
                    try { await navigator.share(shareData); }
                    catch (e) {
                        if (e.name !== 'AbortError') {
                            await navigator.clipboard.writeText(text);
                            this.copyFeedback = 'Shared!';
                            setTimeout(() => this.copyFeedback = '', 2000);
                        }
                    }
                } else {
                    await navigator.clipboard.writeText(text);
                    this.copyFeedback = 'Copied to share!';
                    setTimeout(() => this.copyFeedback = '', 2000);
                }
            },

            _esc(str) {
                if (!str) return '';
                return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            },

            /* ══════════════ PDF (Unified MediCore Dossier — clinical-first order) ══════════════ */
            savePdf() {
                const r = this.result, c = this.conclusion;
                if (!r || !c) return;
                const dateStr = new Date().toLocaleString('en-US');
                const logoUrl = window.location.origin + '/images/icon.png';
                const isDoctor = r.role === 'doctor';
                const accent = isDoctor ? '#0d4f52' : '#0d9488';
                const cls = r.classification || this.dossierClassification;
                const fd = this.factsData || r.facts_data || r.factsData || null;
                let html = '';

                html += `<div style="display:flex;align-items:center;gap:14px;border-bottom:2px solid ${accent};padding-bottom:0.85rem;margin-bottom:1.25rem;">`;
                html += '<img src="' + logoUrl + '" alt="Pharmasis" style="width:44px;height:44px;object-fit:contain;border-radius:10px;" />';
                html += '<div style="flex:1;"><h1 style="font-size:1.2rem;font-weight:800;color:' + accent + ';margin:0;">Pharmasis MediCore Dossier</h1>';
                html += '<p style="font-size:0.68rem;color:#64748b;margin:0.2rem 0 0;">' + (isDoctor ? 'Clinician Dossier' : 'Patient Brief') + ' &middot; ' + this._esc(cls.toUpperCase()) + ' &middot; ' + dateStr + '</p></div>';
                html += '<span style="font-size:0.6rem;font-weight:700;color:' + accent + ';background:#f0fdf9;border:1px solid #99f6e4;padding:0.2rem 0.6rem;border-radius:99px;text-transform:uppercase;">' + (isDoctor ? 'Professional Reference' : 'Patient Brief') + '</span>';
                html += '</div>';

                if (isDoctor) {
                    html += '<div style="background:#fefce8;border:1px solid #fde047;border-radius:0.5rem;padding:0.6rem 0.75rem;margin-bottom:1rem;font-size:0.75rem;color:#854d0e;"><strong>Clinician Reference Material:</strong> Educational clinical synthesis for qualified professionals: verify prescribing against local guidelines &amp; patient allergies before clinical action.</div>';
                }

                // 1. Urgency first
                const tri = c.triage;
                if (tri) {
                    html += '<div style="border:2px solid #cbd5e1;border-radius:0.6rem;padding:0.75rem;margin-bottom:1rem;">';
                    html += '<h2 style="font-size:0.95rem;color:#0f172a;margin:0 0 0.35rem;">' + this._esc((tri.labels?.heading || 'Urgency') + ': ' + tri.title) + '</h2>';
                    [tri.meaning, ...(tri.next_steps || []), ...(tri.missing || []), tri.watch_for, tri.labels?.not_diagnosis].filter(Boolean)
                        .forEach(x => html += '<p style="font-size:0.8rem;color:#334155;margin:0 0 0.25rem;">&bull; ' + this._esc(x) + '</p>');
                    html += '</div>';
                }

                // 2. Primary Assessment / Facts
                if (isDoctor) {
                    if (c.clinical_summary || c.icd10) {
                        html += '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:0.5rem;padding:0.85rem;margin-bottom:0.9rem;">';
                        html += '<p style="font-size:0.7rem;font-weight:700;color:' + accent + ';text-transform:uppercase;margin:0 0 0.35rem;">Clinical Summary' + (c.icd10 ? ' (ICD-10: ' + this._esc(c.icd10) + ')' : '') + '</p>';
                        if (c.clinical_summary) html += '<p style="font-size:0.85rem;color:#334155;margin:0;">' + this._esc(c.clinical_summary) + '</p>';
                        html += '</div>';
                    }
                    if (c.differential?.length) {
                        html += '<h2 style="font-size:0.95rem;color:#0f172a;border-left:3px solid ' + accent + ';padding-left:0.5rem;margin:1rem 0 0.5rem;">Differential Diagnosis</h2>';
                        c.differential.forEach(d => html += '<p style="font-size:0.82rem;margin:0 0 0.35rem;"><strong>[' + this._esc(this.likelihoodLabel(d.likelihood)) + ']</strong> ' + this._esc(d.name) + (d.rationale ? ': ' + this._esc(d.rationale) : '') + '</p>');
                    }
                    if (c.drugs?.length) {
                        html += '<h2 style="font-size:0.95rem;color:#0f172a;border-left:3px solid ' + accent + ';padding-left:0.5rem;margin:1rem 0 0.5rem;">Pharmacologic Regimen</h2>';
                        c.drugs.forEach(d => {
                            const spec = [d.dose, d.frequency, d.duration, d.route].filter(Boolean).map(s => this._esc(s)).join(', ');
                            html += '<p style="font-size:0.82rem;margin:0 0 0.35rem;"><strong>' + this._esc(d.name) + '</strong>' + (d.generic ? ' (' + this._esc(d.generic) + ')' : '') + (spec ? ' &mdash; ' + spec : '') + (d.drug_class ? ' · ' + this._esc(d.drug_class) : '') + ' <em>[' + (d.db_found ? 'Catalog Match' : 'AI Reference') + ']</em>';
                            if (d.contraindications?.length) html += '<br><em>Contraindications: ' + d.contraindications.map(s => this._esc(s)).join(', ') + '</em>';
                            html += '</p>';
                        });
                    }
                    if (c.interactions?.length) {
                        html += '<h2 style="font-size:0.95rem;color:#0f172a;border-left:3px solid #dc2626;padding-left:0.5rem;margin:1rem 0 0.5rem;">Drug Interactions</h2>';
                        c.interactions.forEach(i => html += '<p style="font-size:0.82rem;margin:0 0 0.35rem;color:#991b1b;"><strong>[' + this._esc(this.severityLabel(i.severity)) + ']</strong> ' + this._esc(i.drug_a) + ' + ' + this._esc(i.drug_b) + ': ' + this._esc(i.effect) + (i.management ? ': ' + this._esc(i.management) : '') + '</p>');
                    }
                    if (c.management?.length) { html += '<h2 style="font-size:0.95rem;color:#0f172a;border-left:3px solid ' + accent + ';padding-left:0.5rem;margin:1rem 0 0.5rem;">Management</h2>'; c.management.forEach(m => html += '<p style="font-size:0.82rem;margin:0 0 0.25rem;">&bull; ' + this._esc(m) + '</p>'); }
                    if (c.red_flags?.length) { html += '<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:0.5rem;padding:0.75rem;margin:0.75rem 0;"><p style="font-size:0.7rem;font-weight:700;color:#dc2626;text-transform:uppercase;margin:0 0 0.4rem;">Red Flags</p>'; c.red_flags.forEach(m => html += '<p style="font-size:0.8rem;color:#991b1b;margin:0 0 0.25rem;">&bull; ' + this._esc(m) + '</p>'); html += '</div>'; }
                } else {
                    if (c.reassurance) html += '<div style="background:#f0fdfa;border:1px solid #99f6e4;border-radius:0.5rem;padding:0.85rem;margin-bottom:1rem;"><p style="font-size:0.9rem;color:#134e4a;margin:0;">' + this._esc(c.reassurance) + '</p></div>';
                    if (c.assumed_condition?.name) {
                        html += '<h2 style="font-size:1rem;color:#0f172a;border-left:3px solid ' + accent + ';padding-left:0.5rem;margin:1rem 0 0.5rem;">Likely Condition: ' + this._esc(c.assumed_condition.name) + '</h2>';
                        html += '<p style="font-size:0.85rem;color:#475569;margin:0 0 0.75rem;">' + this._esc(c.assumed_condition.plain_explanation || '') + '</p>';
                    }
                    const list = (title, items) => {
                        if (!items?.length) return;
                        html += '<h3 style="font-size:0.85rem;color:#0f172a;margin:0.75rem 0 0.35rem;">' + title + '</h3>';
                        items.forEach(s => html += '<p style="font-size:0.82rem;color:#475569;margin:0 0 0.25rem;">&bull; ' + this._esc(s) + '</p>');
                    };
                    list('Self-Care', c.self_care);
                    list('Lifestyle Adjustments', c.lifestyle);
                    if (c.which_doctor) html += '<p style="font-size:0.85rem;margin:0.5rem 0;"><strong>You should see:</strong> ' + this._esc(c.which_doctor) + '</p>';
                    list('What to Ask Your Doctor', c.what_to_ask_doctor);
                    if (c.when_to_seek_care) html += '<div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:0.5rem;padding:0.75rem;margin:0.75rem 0;"><p style="font-size:0.7rem;font-weight:700;color:#b45309;text-transform:uppercase;margin:0 0 0.3rem;">When to Seek Medical Care</p><p style="font-size:0.82rem;color:#78350f;margin:0;">' + this._esc(c.when_to_seek_care) + '</p></div>';
                }

                // 3. Medical Facts Brief (MediFacts & MediCombo)
                if (fd?.medical_facts_payload) {
                    const fp = fd.medical_facts_payload;
                    html += '<div style="background:#f5f3ff;border:1px solid #ddd6fe;border-radius:0.5rem;padding:0.75rem;margin:1rem 0;">';
                    html += '<p style="font-size:0.7rem;font-weight:700;color:#6d28d9;text-transform:uppercase;margin:0 0 0.35rem;">Medical Facts Brief</p>';
                    if (fp.core_explanation) html += '<p style="font-size:0.82rem;color:#334155;margin:0 0 0.4rem;">' + this._esc(fp.core_explanation) + '</p>';
                    (fp.key_points || []).forEach(kp => {
                        html += '<p style="font-size:0.76rem;color:#475569;margin:0 0 0.25rem;"><strong>' + this._esc(kp.heading) + ':</strong> ' + this._esc(kp.content) + '</p>';
                    });
                    html += '</div>';
                }
                if (cls === 'medi_facts' && fd?.conclusions) {
                    if (isDoctor && fd.conclusions.clinician_mode) {
                        const cm = fd.conclusions.clinician_mode;
                        if (cm.pathophysiology) html += '<p style="font-size:0.82rem;margin:0.5rem 0;"><strong>Pathophysiology:</strong> ' + this._esc(cm.pathophysiology) + '</p>';
                        if (cm.recommended_workup?.length) html += '<p style="font-size:0.82rem;margin:0.35rem 0;"><strong>Recommended Workup:</strong> ' + cm.recommended_workup.map(x => this._esc(x)).join('; ') + '</p>';
                    } else if (!isDoctor && fd.conclusions.patient_mode) {
                        const pm = fd.conclusions.patient_mode;
                        if (pm.explanation) html += '<p style="font-size:0.84rem;color:#334155;margin:0.5rem 0;">' + this._esc(pm.explanation) + '</p>';
                        if (pm.self_care_tips?.length) pm.self_care_tips.forEach(s => html += '<p style="font-size:0.8rem;margin:0 0 0.2rem;">&bull; ' + this._esc(s) + '</p>');
                        if (pm.recommended_specialist) html += '<p style="font-size:0.82rem;margin:0.4rem 0;"><strong>Recommended Specialist:</strong> ' + this._esc(pm.recommended_specialist) + '</p>';
                    }
                }

                // 4. Evidence & Limits
                const qr = c.quality;
                if (qr) {
                    html += '<h2 style="font-size:0.95rem;color:#0f172a;margin:1rem 0 0.4rem;">' + this._esc(qr.labels.title) + '</h2>';
                    const extra = !isDoctor ? [qr.labels.possibility, qr.labels.recommendation] : [];
                    [...extra, ...(qr.notices || []), ...(qr.limits || [])].forEach(x => html += '<p style="font-size:0.8rem;color:#475569;margin:0 0 0.25rem;">&bull; ' + this._esc(x) + '</p>');
                }
                const ev = c.evidence;
                if (ev) {
                    const small = 'font-size:0.75rem;color:#334155;margin:0 0 0.3rem;word-break:break-word;';
                    html += '<h2 style="font-size:0.95rem;color:#0f172a;margin:1rem 0 0.4rem;">' + this._esc(ev.labels.title) + '</h2>';
                    html += '<p style="' + small + '"><strong>' + this._esc(ev.labels.status[ev.status]) + '</strong></p>';
                    (ev.claims || []).forEach(x => {
                        const refs = [...(x.supports || []), ...(x.contradicts || [])].map(q => '[' + q.source + ']').join('');
                        html += '<p style="' + small + '">(' + this._esc(ev.labels.claim[x.status]) + ') ' + this._esc(x.text) + ' ' + this._esc(refs) + '</p>';
                    });
                    (ev.sources || []).forEach(s => html += '<p style="' + small + '">[' + this._esc(s.id) + '] ' + this._esc(s.title) + '. ' + this._esc(s.publisher) + '. ' + this._esc(s.date || ev.labels.no_date) + '. ' + this._esc(s.url) + '</p>');
                }

                // 5. Initial Symptoms & Screening Q&A
                html += '<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:0.5rem;padding:0.75rem;margin-top:1rem;">';
                html += '<p style="font-size:0.7rem;font-weight:700;color:' + accent + ';text-transform:uppercase;margin:0 0 0.35rem;">Consultation Transcript</p>';
                html += '<p style="font-size:0.82rem;margin:0 0 0.4rem;"><strong>Query / Symptoms:</strong> ' + this._esc(r.symptoms || 'N/A') + '</p>';
                (r.qa || []).forEach(p => { html += '<p style="font-size:0.76rem;margin:0 0 0.3rem;"><strong>' + this._esc(p.question) + '</strong><br>' + this._esc(p.answer) + '</p>'; });
                html += '</div>';

                html += '<div style="margin-top:1.5rem;padding-top:0.6rem;border-top:1px solid #e2e8f0;display:flex;align-items:center;gap:8px;">';
                html += '<img src="' + logoUrl + '" alt="Pharmasis" style="width:20px;height:20px;object-fit:contain;border-radius:4px;" />';
                html += '<p style="font-size:0.7rem;color:#94a3b8;font-style:italic;margin:0;">Non-diagnostic educational document. It does not replace an in-person examination or the clinical judgment of a licensed medical professional.</p></div>';

                const font = isDoctor ? "Georgia,'Times New Roman',serif" : "'Segoe UI',system-ui,sans-serif";
                const w = window.open('', '_blank');
                w.document.write('<!DOCTYPE html><html><head><title>MediCheck Report</title><meta charset="utf-8"><style>@page{margin:1.5cm;size:A4;}body{font-family:' + font + ';color:#1e293b;line-height:1.55;padding:1.5cm;} .no-print{text-align:center;padding:1.5rem;} @media print{.no-print{display:none!important;}}</style></head><body>' + html + '<div class="no-print"><button onclick="window.print()" style="padding:0.6rem 2rem;border-radius:999px;border:none;background:' + accent + ';color:#fff;font-weight:700;cursor:pointer;">Print / Save PDF</button></div></body></html>');
                w.document.close(); w.focus();
                setTimeout(() => w.print(), 400);
            },

            /* ── cleanup ── */
            destroy() {
                this.cancelKiosk();
                this.stopWaveform();
                if (this._placeholderTick) clearTimeout(this._placeholderTick);
            }
        };
    }
</script>
