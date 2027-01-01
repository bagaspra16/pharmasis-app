<style>
    .mc-history{margin-top:2.5rem;padding-block:2.25rem;border-top:1px solid #dce9e3;color:#173d32}
    .mc-history__heading{display:flex;align-items:flex-end;justify-content:space-between;flex-wrap:wrap;gap:1rem;margin-bottom:1.4rem}
    .mc-history__title{font:italic 400 clamp(2rem,3.6vw,2.8rem)/1.1 'Instrument Serif',Georgia,serif;letter-spacing:-.025em;margin:0}.mc-history__title span{font-style:italic}
    .mc-history__brand{color:#0f766e;font-style:italic}
    .mc-history__desc{font-size:.85rem;line-height:1.6;color:#526b64;margin:.5rem 0 0;max-width:42rem}
    .mc-history__clear{min-height:44px;display:inline-flex;align-items:center;justify-content:center;gap:.45rem;padding:.55rem .85rem;border:1px solid #d7e4de;border-radius:9px;background:rgba(255,255,255,.76);color:#765353;font-size:.8rem;font-weight:600;cursor:pointer}
    .mc-history__clear:hover{background:#f9efef;border-color:#dfb8b8}
    .mc-history__clear svg,.mc-history-card__open svg{width:1rem;height:1rem;flex:none}
    .mc-history__list{display:grid;grid-auto-flow:column;grid-auto-columns:calc((100% - 2.5rem)/3);gap:1.25rem;overflow-x:auto;overscroll-behavior-inline:contain;scroll-snap-type:inline proximity;padding:.2rem .1rem .8rem;scrollbar-width:thin;scrollbar-color:rgba(100,116,122,.08) transparent}
    .mc-history__list::-webkit-scrollbar{height:5px;background:transparent}
    .mc-history__list::-webkit-scrollbar-track,.mc-history__list::-webkit-scrollbar-corner{background:transparent}
    .mc-history__list::-webkit-scrollbar-thumb{background:rgba(100,116,122,.08);border-radius:999px}
    .mc-history__list:hover,.mc-history__list:focus-within{scrollbar-color:rgba(100,116,122,.22) transparent}
    .mc-history__list:hover::-webkit-scrollbar-thumb,.mc-history__list:focus-within::-webkit-scrollbar-thumb{background:rgba(100,116,122,.22)}
    /* Only real consultation/history content scrollers, never the global page. */
    :is(.mc-history-card,.mc-history-card__body,.mc-history-card__copy,.mc-history-dialog,#medicheck-output-page .mc-facts-share-modal,#medicheck-output-page [role="dialog"].overflow-y-auto,#medicheck-output-page .overflow-x-auto,#medicheck-output-page .overflow-y-auto){scrollbar-width:thin;scrollbar-color:rgba(100,116,122,.08) transparent}
    :is(.mc-history-card,.mc-history-card__body,.mc-history-card__copy,.mc-history-dialog,#medicheck-output-page .mc-facts-share-modal,#medicheck-output-page [role="dialog"].overflow-y-auto,#medicheck-output-page .overflow-x-auto,#medicheck-output-page .overflow-y-auto)::-webkit-scrollbar{width:5px;height:5px;background:transparent}
    :is(.mc-history-card,.mc-history-card__body,.mc-history-card__copy,.mc-history-dialog,#medicheck-output-page .mc-facts-share-modal,#medicheck-output-page [role="dialog"].overflow-y-auto,#medicheck-output-page .overflow-x-auto,#medicheck-output-page .overflow-y-auto)::-webkit-scrollbar-track,
    :is(.mc-history-card,.mc-history-card__body,.mc-history-card__copy,.mc-history-dialog,#medicheck-output-page .mc-facts-share-modal,#medicheck-output-page [role="dialog"].overflow-y-auto,#medicheck-output-page .overflow-x-auto,#medicheck-output-page .overflow-y-auto)::-webkit-scrollbar-corner{background:transparent}
    :is(.mc-history-card,.mc-history-card__body,.mc-history-card__copy,.mc-history-dialog,#medicheck-output-page .mc-facts-share-modal,#medicheck-output-page [role="dialog"].overflow-y-auto,#medicheck-output-page .overflow-x-auto,#medicheck-output-page .overflow-y-auto)::-webkit-scrollbar-thumb{background:rgba(100,116,122,.08);border-radius:999px}
    :is(.mc-history-card,.mc-history-card__body,.mc-history-card__copy,.mc-history-dialog,#medicheck-output-page .mc-facts-share-modal,#medicheck-output-page [role="dialog"].overflow-y-auto,#medicheck-output-page .overflow-x-auto,#medicheck-output-page .overflow-y-auto):is(:hover,:focus-within){scrollbar-color:rgba(100,116,122,.22) transparent}
    :is(.mc-history-card,.mc-history-card__body,.mc-history-card__copy,.mc-history-dialog,#medicheck-output-page .mc-facts-share-modal,#medicheck-output-page [role="dialog"].overflow-y-auto,#medicheck-output-page .overflow-x-auto,#medicheck-output-page .overflow-y-auto):is(:hover,:focus-within)::-webkit-scrollbar-thumb{background:rgba(100,116,122,.22)}
    .mc-history-card{display:flex;flex-direction:column;align-items:stretch;min-width:0;min-height:13rem;padding:1.2rem 1.3rem;scroll-snap-align:start;text-align:start;color:#173d32;border:1px solid #d5e7e3;border-radius:18px;background:linear-gradient(145deg,rgba(255,255,255,.93),rgba(242,250,247,.68));box-shadow:0 10px 27px rgba(28,91,80,.06),inset 0 1px 0 #ffffffbd;-webkit-backdrop-filter:blur(12px);backdrop-filter:blur(12px);cursor:pointer}
    .mc-history-card:hover{border-color:#9dc4bb;background:#f8fdf9}
    .mc-history-card__meta{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:.5rem;font-size:.75rem;color:#526b64}
    .mc-history-card__type{color:#286a5c;font-size:.72rem;font-weight:650;letter-spacing:.01em}
    .mc-history-card__body{display:grid;grid-template-columns:minmax(0,1fr) 76px;align-items:center;gap:.75rem;padding:.8rem 0}
    .mc-history-card__copy{min-width:0}
    .mc-history-card__art{display:block;width:76px;height:76px;align-self:center;justify-self:end;flex:none;filter:drop-shadow(0 5px 7px rgba(13,102,93,.14));pointer-events:none}
    .mc-history-card__title{display:block;font-size:1.05rem;font-weight:620;line-height:1.35;letter-spacing:-.015em;margin:0 0 .5rem;overflow-wrap:anywhere}
    .mc-history-card__preview{display:block;font-size:.83rem;line-height:1.55;color:#526b64;margin:0 0 .65rem;overflow-wrap:anywhere}
    .mc-history-card__count{display:block;font-size:.75rem;color:#526b64;line-height:1.45;margin:0}
    .mc-history-card__open{display:flex;justify-content:space-between;align-items:center;gap:.5rem;border-top:1px solid #dce9e3;padding-top:.7rem;margin-top:auto;color:#276c57;font-size:.8rem;font-weight:650}
    [dir="rtl"] .mc-history-card__open svg{transform:scaleX(-1)}
    .mc-history__empty{border:1px solid #dce9e3;border-radius:16px;padding:1.35rem;text-align:start;background:rgba(255,255,255,.66)}
    .mc-history__empty h3{font-size:.95rem;font-weight:630;margin:0 0 .3rem}
    .mc-history__empty p{font-size:.82rem;line-height:1.5;color:#526b64;margin:0}
    .mc-history__clear:focus-visible,.mc-history-card:focus-visible,.mc-history-dialog button:focus-visible{outline:2px solid #276c57;outline-offset:3px}
    .mc-history-dialog{position:fixed;inset:0;margin:auto;width:min(92vw,410px);height:fit-content;max-height:calc(100dvh - 28px);box-sizing:border-box;overflow:auto;padding:26px;border:1px solid #d6e2db;border-radius:16px;background:#fff;color:#173d32;box-shadow:0 18px 56px #122e2826;font:inherit;text-align:start}
    .mc-history-dialog:not([open]){display:none}
    .mc-history-dialog::backdrop{background:#17332c73}
    .mc-history-dialog h3{font-size:1.14rem;line-height:1.35;font-weight:650;margin:0 0 .65rem}
    .mc-history-dialog p{font-size:.86rem;line-height:1.55;color:#526b64;margin:0}
    .mc-history-dialog__actions{display:flex;justify-content:flex-end;flex-wrap:wrap;gap:.6rem;margin-top:1.35rem}
    .mc-history-dialog button{min-height:44px;padding:.6rem .9rem;border:1px solid #cbded2;border-radius:8px;background:#fff;color:#234b3e;cursor:pointer;font-size:.84rem;font-weight:620}
    .mc-history-dialog button[data-history-confirm]{background:#963f44;border-color:#963f44;color:#fff}
    .mc-history-dialog button:hover{background:#f1f7f3}
    .mc-history-dialog button[data-history-confirm]:hover{background:#7e3338}
    @media(max-width:900px){.mc-history__list{grid-auto-columns:calc((100% - 1.25rem)/2)}}
    @media(max-width:600px){.mc-history{padding-block:1.8rem}.mc-history__list{grid-auto-columns:min(88%,330px);gap:.8rem}.mc-history-card{padding:1rem}.mc-history__heading{align-items:flex-start}.mc-history__clear{align-self:flex-start}}
    @media(prefers-reduced-motion:no-preference){.mc-history-card,.mc-history__clear{transition:background-color .18s,border-color .18s}.mc-history-dialog[open]{animation:mc-history-dialog-enter 160ms ease-out}@keyframes mc-history-dialog-enter{from{opacity:.4;transform:translateY(4px)}to{opacity:1;transform:translateY(0)}}}
</style>
<section x-data="medicheckHistory()" @medicheck-history-updated.window="loadHistory()" @cookie-consent-changed.window="onConsentChange($event)" x-init="loadHistory()"
    class="mc-history max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 w-full"
    aria-labelledby="mc-history-title" x-show="historyConsentGranted" x-cloak>
    <header class="mc-history__heading ph-section-heading">
        <div>
            @php
                $historyTitleText = app(\App\Services\UiTranslationService::class)->get('history_title', null, 'MediCore consultation history');
                $historyTitleParts = array_pad(explode('MediCore', $historyTitleText, 2), 2, '');
            @endphp
            <div class="ph-section-kicker" data-i18n="history_kicker">History</div>
            <h2 id="mc-history-title" x-ref="historyTitle" tabindex="-1" class="mc-history__title ph-section-title"><span x-text="historyTitleParts()[0]">{{ $historyTitleParts[0] }}</span><span class="mc-history__brand ph-section-accent">MediCore</span><span x-text="historyTitleParts()[1]">{{ $historyTitleParts[1] }}</span></h2>
            <p class="mc-history__desc ph-section-deck" data-i18n="history_desc">Consultations saved on this device. Clear your history when using a shared device.</p>
        </div>
        <button type="button" x-show="history.length > 0" x-ref="historyClear" @click="openClearDialog()" class="mc-history__clear" aria-haspopup="dialog" aria-controls="mc-history-clear-dialog">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16m-10-4h4l1 4m-9 0 1 14h10l1-14M10 11v6m4-6v6"/></svg>
            <span data-i18n="history_clear">Clear history</span>
        </button>
    </header>
    {{-- Metadata only: never display verbatim health details or questionnaire answers in a public home preview. --}}
    <div class="mc-history__list" x-show="history.length > 0">
        <template x-for="item in history" :key="item.id">
            <button type="button" @click="restoreSession(item)" class="mc-history-card">
                <span class="mc-history-card__meta">
                    <span class="mc-history-card__type" x-text="historyProduct(item)"></span>
                    <time :datetime="item.date || null" x-text="formatDate(item.date)"></time>
                </span>
                <span class="mc-history-card__body">
                    <span class="mc-history-card__copy">
                        <span class="mc-history-card__title" x-text="historyLabel('history_'+historyKind(item)+'_title')"></span>
                        <span class="mc-history-card__preview" x-text="historyLabel('history_'+historyKind(item)+'_preview')"></span>
                        <span class="mc-history-card__count" x-show="historyAnswerCount(item)>0" x-text="historyLabel('history_answer_count').replace(':count', String(historyAnswerCount(item)))"></span>
                    </span>
                    <svg class="mc-history-card__art" viewBox="0 0 84 84" aria-hidden="true" focusable="false">
                        <use :href="'#mc-art-' + historyArtwork(item)"></use>
                    </svg>
                </span>
                <span class="mc-history-card__open">
                    <span x-text="historyLabel('history_open')">Open consultation</span>
                    <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12m-5-5 5 5-5 5"/></svg>
                </span>
            </button>
        </template>
    </div>
    <div class="mc-history__empty" x-show="history.length === 0">
        <h3 data-i18n="history_empty_title">No saved consultations</h3>
        <p data-i18n="history_empty_desc">Your completed consultations will appear here.</p>
    </div>
    <dialog id="mc-history-clear-dialog" x-ref="historyClearDialog" class="mc-history-dialog" aria-labelledby="mc-history-clear-title" aria-describedby="mc-history-clear-desc"
        @close="finishClearDialog()" @keydown.escape="if (showClearConfirm && typeof $refs.historyClearDialog.close !== 'function') { $event.preventDefault(); closeClearDialog(); }">
        <h3 id="mc-history-clear-title" data-i18n="history_clear_title">Clear consultation history?</h3>
        <p id="mc-history-clear-desc" data-i18n="history_clear_desc">This removes saved consultations and current consultation drafts from this device. This cannot be undone.</p>
        <div class="mc-history-dialog__actions">
            <button type="button" x-ref="historyClearCancel" @click="closeClearDialog()" autofocus data-i18n="history_clear_cancel">Cancel</button>
            <button type="button" @click="confirmClearHistory()" data-history-confirm data-i18n="history_clear_confirm">Clear history</button>
        </div>
    </dialog>
</section>

<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('medicheckHistory', () => ({
            history: [],
            selected: null,
            copyFeedback: '',
            showClearConfirm: false,
            historyConsentGranted: false,
            historyLocale: window.PharmasisI18n?.getLanguage?.() || 'en',
            historyLanguageListener: null,
            historyLabel(key) {
                return window.PharmasisI18n?.translations?.[this.historyLocale]?.[key]
                    || window.PharmasisI18n?.translations?.en?.[key]
                    || window.PharmasisI18n?.t?.(key, '') || '';
            },
            historyTitleParts() {
                const title = this.historyLabel('history_title') || 'MediCore consultation history';
                const at = title.indexOf('MediCore');
                return at === -1 ? ['', ' '+title] : [title.slice(0, at), title.slice(at + 'MediCore'.length)];
            },
            historyKind(item) {
                const type = item?.classification || item?.result?.classification;
                return type === 'medi_facts' ? 'facts' : (type === 'medi_combo' ? 'combo' : 'check');
            },
            historyArtwork(item) {
                const type = item?.classification || item?.result?.classification;
                return ({ medi_facts: 'info', medi_check: 'consult', medi_combo: 'compare' })[type] || 'sheet';
            },
            historyProduct(item) {
                return { facts: 'MediFacts', check: 'MediCheck', combo: 'MediCombo' }[this.historyKind(item)];
            },
            historyAnswerCount(item) {
                const answers = item?.answers;
                return answers && typeof answers === 'object' ? Object.values(answers).filter(value => value !== null && value !== undefined && value !== '' && (!Array.isArray(value) || value.length > 0)).length : 0;
            },
            openClearDialog() {
                if (!this.historyConsentGranted || this.history.length === 0) return;
                const dialog = this.$refs.historyClearDialog;
                if (!dialog || dialog.hasAttribute('open')) return;
                this.showClearConfirm = true;
                if (typeof dialog.showModal === 'function') dialog.showModal();
                else dialog.setAttribute('open', '');
                this.$refs.historyClearCancel?.focus({ preventScroll: true });
            },
            closeClearDialog() {
                const dialog = this.$refs.historyClearDialog;
                if (dialog?.hasAttribute('open')) {
                    if (typeof dialog.close === 'function') dialog.close();
                    else { dialog.removeAttribute('open'); this.finishClearDialog(); }
                } else this.finishClearDialog();
            },
            finishClearDialog() {
                this.showClearConfirm = false;
                this.$nextTick(() => {
                    if (this.historyConsentGranted) (this.history.length ? this.$refs.historyClear : this.$refs.historyTitle)?.focus({ preventScroll: true });
                });
            },
            loadHistory() {
                try { this.historyConsentGranted = window.cookieConsentAccepted?.() === true; }
                catch (_) { this.historyConsentGranted = false; }
                if (!this.historyConsentGranted) {
                    this.history = [];
                    return;
                }
                try {
                    const oldHistory = localStorage.getItem((window.pharmasisReportStorageKey?.('ceksehatHistory') || 'ceksehatHistory'));
                    if (oldHistory && !localStorage.getItem((window.pharmasisReportStorageKey?.('medicheckHistory') || 'medicheckHistory'))) {
                        localStorage.setItem((window.pharmasisReportStorageKey?.('medicheckHistory') || 'medicheckHistory'), oldHistory);
                        localStorage.removeItem((window.pharmasisReportStorageKey?.('ceksehatHistory') || 'ceksehatHistory'));
                    }
                    const raw = JSON.parse(localStorage.getItem((window.pharmasisReportStorageKey?.('medicheckHistory') || 'medicheckHistory')) || '[]');
                    this.history = Array.isArray(raw)
                        ? raw.filter(item => item && typeof item === 'object' && item.id && item.result && typeof item.result === 'object' && item.role !== 'doctor' && item.result.role !== 'doctor')
                        : [];
                } catch (e) {
                    this.history = [];
                }
            },

            onConsentChange(event) {
                const status = event?.detail?.status;
                if (status === 'denied') {
                    this.historyConsentGranted = false;
                    this.history = [];
                    if (this.showClearConfirm) this.closeClearDialog();
                } else if (status === 'accepted') {
                    this.loadHistory();
                }
            },

            confirmClearHistory() {
                localStorage.removeItem((window.pharmasisReportStorageKey?.('medicheckHistory') || 'medicheckHistory'));
                localStorage.removeItem((window.pharmasisReportStorageKey?.('ceksehatHistory') || 'ceksehatHistory'));
                localStorage.removeItem((window.pharmasisReportStorageKey?.('medicheckCurrentResult') || 'medicheckCurrentResult'));
                localStorage.removeItem((window.pharmasisReportStorageKey?.('ceksehatCurrentResult') || 'ceksehatCurrentResult'));
                sessionStorage.removeItem((window.pharmasisReportStorageKey?.('medicheckActiveDraft') || 'medicheckActiveDraft'));
                this.history = [];
                this.closeClearDialog();
            },

            restoreSession(item) {
                if (!item || !item.result || item.role === 'doctor' || item.result.role === 'doctor') return;
                const payload = {
                    id: item.id,
                    savedAt: new Date().toISOString(),
                    firstPrompt: item.firstPrompt || item.result?.symptoms || item.preview || '',
                    factsData: item.factsData || item.result?.facts_data || item.result?.factsData || null,
                    questions: item.questions || [],
                    answers: item.answers || {},
                    result: item.result
                };
                localStorage.setItem((window.pharmasisReportStorageKey?.('medicheckCurrentResult') || 'medicheckCurrentResult'), JSON.stringify(payload));
                // Non-destructive in-place restore when MediCheck dossier host exists on this page
                if (document.getElementById('ceksehat-root')) {
                    window.dispatchEvent(new CustomEvent('medicheck-restore-result', { detail: payload }));
                } else {
                    window.location.href = '/#medicheck-output-page';
                }
            },

            formatDate(isoString) {
                const d = new Date(isoString || NaN);
                if (Number.isNaN(d.getTime())) return this.historyLabel('history_date_unknown');
                return new Intl.DateTimeFormat(this.historyLocale || 'en', {
                    day: 'numeric', month: 'short', year: 'numeric',
                    hour: '2-digit', minute: '2-digit'
                }).format(d);
            },

            /* ── Build plain-text report from history item ── */
            buildHistoryReport(item) {
                if (!item || !item.result) return '';
                const r = item.result;
                const watermark = '\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n  Generated by Pharmasis | Medicine information\n  https://pharmasis.biz.id\n━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n';
                let text = '\n';
                text += '        PHARMASIS MEDCHECK REPORT\n';
                text += '\n';
                text += `Date: ${new Date(item.date).toLocaleString()}\n`;
                text += `Symptoms: ${r.symptoms || item.firstPrompt || 'N/A'}\n\n`;

                // Active conclusion schema (full dossier parity)
                if (r.conclusion) {
                    const c = r.conclusion;
                    const fd = item.factsData || r.facts_data || r.factsData || null;
                    text += `Perspective: ${r.role === 'doctor' ? 'Clinician Dossier (Professional Reference)' : 'Patient Brief'}\n\n`;
                    if (c.triage) {
                        text += `${(c.triage.labels?.heading || 'URGENCY').toUpperCase()}: ${c.triage.title}\n${c.triage.meaning}\n`;
                        [...(c.triage.next_steps || []), ...(c.triage.missing || []), c.triage.watch_for].filter(Boolean).forEach(x => { text += `- ${x}\n`; });
                        text += '\n';
                    }
                    if (r.role === 'doctor') {
                        if (c.clinical_summary) text += `CLINICAL SUMMARY${c.icd10 ? ` (ICD-10: ${c.icd10})` : ''}\n${c.clinical_summary}\n\n`;
                        if (c.differential?.length) {
                            text += 'DIFFERENTIAL DIAGNOSIS\n';
                            c.differential.forEach(d => { text += `[${d.likelihood}] ${d.name}\n  ${d.rationale || ''}\n`; });
                            text += '\n';
                        }
                        if (c.drugs?.length) {
                            text += 'PHARMACOLOGIC REGIMEN\n';
                            c.drugs.forEach(d => { text += `${d.name} (${d.generic || ''}) : ${d.dose || ''}, ${d.frequency || ''}, ${d.duration || ''}\n`; });
                            text += '\n';
                        }
                        if (c.interactions?.length) {
                            text += 'DRUG INTERACTIONS\n';
                            c.interactions.forEach(i => { text += `[${i.severity}] ${i.drug_a} + ${i.drug_b}: ${i.effect}\n`; });
                            text += '\n';
                        }
                        if (c.management?.length) { text += 'MANAGEMENT\n'; c.management.forEach(m => { text += `- ${m}\n`; }); text += '\n'; }
                        if (c.red_flags?.length) { text += 'RED FLAGS\n'; c.red_flags.forEach(m => { text += `- ${m}\n`; }); text += '\n'; }
                    } else {
                        if (c.reassurance) text += `${c.reassurance}\n\n`;
                        if (c.assumed_condition?.name) text += `LIKELY CONDITION: ${c.assumed_condition.name}\n${c.assumed_condition.plain_explanation || ''}\n\n`;
                        if (c.self_care?.length) { text += 'SELF-CARE\n'; c.self_care.forEach(s => { text += `- ${s}\n`; }); text += '\n'; }
                        if (c.which_doctor) text += `RECOMMENDED CARE: ${c.which_doctor}\n`;
                        if (c.when_to_seek_care) text += `WHEN TO SEEK MEDICAL CARE: ${c.when_to_seek_care}\n\n`;
                    }
                    if (fd?.medical_facts_payload) {
                        text += 'MEDICAL FACTS BRIEF\n';
                        if (fd.medical_facts_payload.core_explanation) text += `${fd.medical_facts_payload.core_explanation}\n`;
                        (fd.medical_facts_payload.key_points || []).forEach(kp => { text += `- ${kp.heading}: ${kp.content}\n`; });
                        text += '\n';
                    }
                    if (c.evidence?.sources?.length) {
                        text += 'REFERENCES\n';
                        c.evidence.sources.forEach(s => { text += `[${s.id}] ${s.title} (${s.publisher}) ${s.url}\n`; });
                        text += '\n';
                    }
                    text += watermark;
                    return text;
                }

                if (r.step1?.conditions?.length) {
                    text += 'DIFFERENTIAL DIAGNOSIS\n';
                    r.step1.conditions.forEach(c => {
                        text += `[${c.likelihood}] ${c.name}\n  ${c.description}\n\n`;
                    });
                    if (r.step1.summary) text += `Summary: ${r.step1.summary}\n\n`;
                }

                if (r.step2?.drugs?.length) {
                    text += 'DRUG RECOMMENDATIONS\n';
                    r.step2.drugs.forEach(d => {
                        text += `• ${d.name} (${d.generic})\n`;
                        text += `  Class: ${d.drug_class || 'N/A'} | OTC: ${d.otc ? 'Yes' : 'Rx Only'}\n`;
                        text += `  Dosage: ${d.dose || 'N/A'} | Frequency: ${d.frequency || 'N/A'}\n`;
                        text += `  Purpose: ${d.purpose || 'N/A'}\n`;
                        if (d.mechanism) text += `  Mechanism: ${d.mechanism}\n`;
                        if (d.how_to_take) text += `  How to Take: ${d.how_to_take}\n`;
                        if (d.side_effects?.length) text += `  Side Effects: ${d.side_effects.join(', ')}\n`;
                        if (d.contraindications?.length) text += `  Contraindications: ${d.contraindications.join(', ')}\n`;
                        text += '\n';
                    });
                    if (r.step2.pharmacist_notes) text += `Pharmacist Note: ${r.step2.pharmacist_notes}\n\n`;
                }

                if (r.step3?.interactions?.length) {
                    text += 'DRUG INTERACTIONS\n';
                    r.step3.interactions.forEach(i => {
                        text += `[${i.severity}] ${i.drug_a} + ${i.drug_b}\n  Effect: ${i.effect}\n`;
                        if (i.substitute) text += `  Substitute: ${i.substitute}\n`;
                        text += '\n';
                    });
                }

                if (r.step4) {
                    text += 'RECOVERY PLAN\n';
                    if (r.step4.recovery_timeline) text += `Timeline: ${r.step4.recovery_timeline}\n`;
                    if (r.step4.lifestyle_tips?.length) text += `Lifestyle: ${r.step4.lifestyle_tips.join('; ')}\n`;
                    if (r.step4.diet_recommendations?.length) text += `Diet: ${r.step4.diet_recommendations.join('; ')}\n`;
                    if (r.step4.warning_signs?.length) text += `Warning Signs: ${r.step4.warning_signs.join('; ')}\n`;
                    if (r.step4.follow_up) text += `Follow-up: ${r.step4.follow_up}\n`;
                    if (r.step4.disclaimer) text += `Disclaimer: ${r.step4.disclaimer}\n`;
                    text += '\n';
                }

                text += watermark;
                return text;
            },

            /* ── Copy selected history item ── */
            async copySelected() {
                if (!this.selected) return;
                const text = this.buildHistoryReport(this.selected);
                try {
                    await navigator.clipboard.writeText(text);
                    this.copyFeedback = 'Copied!';
                    setTimeout(() => this.copyFeedback = '', 2000);
                } catch (e) {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    document.body.removeChild(ta);
                    this.copyFeedback = 'Copied!';
                    setTimeout(() => this.copyFeedback = '', 2000);
                }
            },

            /* ── Share selected history item ── */
            async shareSelected() {
                if (!this.selected) return;
                const text = this.buildHistoryReport(this.selected);
                const shareData = {
                    title: 'Pharmasis MediCheck Report',
                    text: text,
                };
                if (navigator.canShare && navigator.canShare(shareData)) {
                    try {
                        await navigator.share(shareData);
                    } catch (e) {
                        if (e.name !== 'AbortError') {
                            await navigator.clipboard.writeText(text);
                            this.copyFeedback = 'Shared!';
                            setTimeout(() => this.copyFeedback = '', 2000);
                        }
                    }
                } else {
                    await navigator.clipboard.writeText(text);
                    this.copyFeedback = 'Copied for sharing!';
                    setTimeout(() => this.copyFeedback = '', 2000);
                }
            },

            /* ── Build clean HTML for PDF from history ── */
            buildHistoryPrintHTML(item) {
                if (!item || !item.result) return '';
                const r = item.result;
                const dateStr = new Date(item.date).toLocaleString();
                const symptoms = r.symptoms || item.firstPrompt || 'N/A';
                let html = '';

                html += '<div style="text-align:center;margin-bottom:2rem;border-bottom:2px solid #3EAEB1;padding-bottom:1rem;">';
                html += '<h1 style="font-size:1.6rem;font-weight:800;color:#0d4f52;margin:0;font-family:system-ui,sans-serif;">Pharmasis MediCheck Report</h1>';
                html += '<p style="font-size:0.75rem;color:#64748b;margin:0.5rem 0 0;">Generated on ' + dateStr + '</p>';
                html += '</div>';

                html += '<div style="margin-bottom:1.5rem;background:#f8fafc;border:1px solid #e2e8f0;border-radius:0.5rem;padding:1rem;">';
                html += '<p style="font-size:0.7rem;font-weight:700;color:#3EAEB1;text-transform:uppercase;letter-spacing:0.05em;margin:0 0 0.5rem;">Symptoms</p>';
                html += '<p style="font-size:0.9rem;color:#334155;margin:0;font-style:italic;">"' + this._esc(symptoms) + '"</p>';
                html += '</div>';

                // Active conclusion schema (full dossier parity)
                if (r.conclusion) {
                    const c = r.conclusion;
                    const fd = item.factsData || r.facts_data || r.factsData || null;
                    if (c.triage) {
                        html += '<div style="border:2px solid #cbd5e1;border-radius:0.5rem;padding:0.75rem;margin-bottom:1rem;">';
                        html += '<p style="font-size:0.85rem;font-weight:700;margin:0 0 0.25rem;">' + this._esc((c.triage.labels?.heading || 'Urgency') + ': ' + c.triage.title) + '</p>';
                        html += '<p style="font-size:0.8rem;margin:0;">' + this._esc(c.triage.meaning || '') + '</p></div>';
                    }
                    if (r.role === 'doctor') {
                        html += '<p style="font-size:0.75rem;background:#fefce8;border:1px solid #fde047;padding:0.5rem;border-radius:0.4rem;color:#854d0e;"><strong>Clinician Reference Material:</strong> Professional reference only.</p>';
                        if (c.clinical_summary) html += '<p style="font-size:0.85rem;color:#334155;margin:0.75rem 0;">' + this._esc(c.clinical_summary) + (c.icd10 ? ' (ICD-10: ' + this._esc(c.icd10) + ')' : '') + '</p>';
                        if (c.differential?.length) {
                            html += '<h2 style="font-size:1rem;font-weight:700;color:#0f172a;margin:1rem 0 0.5rem;border-left:3px solid #3EAEB1;padding-left:0.5rem;">Differential Diagnosis</h2>';
                            c.differential.forEach(d => {
                                html += '<p style="font-size:0.82rem;margin:0 0 0.35rem;"><strong>[' + this._esc(d.likelihood) + ']</strong> ' + this._esc(d.name) + ': ' + this._esc(d.rationale || '') + '</p>';
                            });
                        }
                        if (c.drugs?.length) {
                            html += '<h2 style="font-size:1rem;font-weight:700;color:#0f172a;margin:1rem 0 0.5rem;border-left:3px solid #3EAEB1;padding-left:0.5rem;">Pharmacologic Regimen</h2>';
                            c.drugs.forEach(d => {
                                html += '<p style="font-size:0.82rem;margin:0 0 0.35rem;"><strong>' + this._esc(d.name) + '</strong> (' + this._esc(d.generic || '') + ') &mdash; ' + this._esc([d.dose, d.frequency, d.duration].filter(Boolean).join(', ')) + '</p>';
                            });
                        }
                        if (c.interactions?.length) {
                            html += '<h2 style="font-size:1rem;font-weight:700;color:#991b1b;margin:1rem 0 0.5rem;border-left:3px solid #dc2626;padding-left:0.5rem;">Drug Interactions</h2>';
                            c.interactions.forEach(i => { html += '<p style="font-size:0.8rem;color:#991b1b;margin:0 0 0.25rem;">[' + this._esc(i.severity) + '] ' + this._esc(i.drug_a + ' + ' + i.drug_b + ': ' + i.effect) + '</p>'; });
                        }
                    } else {
                        if (c.reassurance) html += '<p style="font-size:0.9rem;color:#134e4a;margin:0 0 1rem;">' + this._esc(c.reassurance) + '</p>';
                        if (c.assumed_condition?.name) {
                            html += '<h2 style="font-size:1rem;font-weight:700;color:#0f172a;margin:1rem 0 0.5rem;border-left:3px solid #3EAEB1;padding-left:0.5rem;">Likely Condition: ' + this._esc(c.assumed_condition.name) + '</h2>';
                            html += '<p style="font-size:0.85rem;color:#475569;margin:0 0 0.75rem;">' + this._esc(c.assumed_condition.plain_explanation || '') + '</p>';
                        }
                        if (c.self_care?.length) {
                            html += '<h3 style="font-size:0.85rem;color:#0f172a;margin:0.75rem 0 0.35rem;">Self-Care</h3>';
                            c.self_care.forEach(s => { html += '<p style="font-size:0.82rem;color:#475569;margin:0 0 0.25rem;">&bull; ' + this._esc(s) + '</p>'; });
                        }
                        if (c.when_to_seek_care) html += '<p style="font-size:0.82rem;color:#78350f;margin:0.75rem 0;"><strong>When to Seek Medical Care:</strong> ' + this._esc(c.when_to_seek_care) + '</p>';
                    }
                    if (fd?.medical_facts_payload) {
                        html += '<div style="background:#f5f3ff;border:1px solid #ddd6fe;border-radius:0.5rem;padding:0.75rem;margin-top:1rem;"><p style="font-size:0.72rem;font-weight:700;color:#6d28d9;margin:0 0 0.25rem;">MEDICAL FACTS BRIEF</p><p style="font-size:0.8rem;margin:0 0 0.35rem;">' + this._esc(fd.medical_facts_payload.core_explanation || '') + '</p>';
                        (fd.medical_facts_payload.key_points || []).forEach(kp => { html += '<p style="font-size:0.76rem;margin:0 0 0.2rem;"><strong>' + this._esc(kp.heading) + ':</strong> ' + this._esc(kp.content) + '</p>'; });
                        html += '</div>';
                    }
                    html += '<div style="margin-top:2rem;padding-top:1rem;border-top:2px solid #3EAEB1;text-align:center;">';
                    html += '<p style="font-size:0.75rem;color:#3EAEB1;font-weight:600;margin:0;">Pharmasis | Medicine information</p>';
                    html += '<p style="font-size:0.65rem;color:#94a3b8;margin:0.25rem 0 0;">This report is for educational purposes only. Consult a healthcare professional for medical advice.</p>';
                    html += '</div>';
                    return html;
                }

                if (r.step1?.conditions?.length) {
                    html += '<h2 style="font-size:1rem;font-weight:700;color:#0f172a;margin:1.5rem 0 0.75rem;border-left:3px solid #3EAEB1;padding-left:0.5rem;">Differential Diagnosis</h2>';
                    r.step1.conditions.forEach(c => {
                        const badgeColor = c.likelihood === 'High' ? '#dc2626' : c.likelihood === 'Moderate' ? '#d97706' : '#059669';
                        const badgeBg = c.likelihood === 'High' ? '#fee2e2' : c.likelihood === 'Moderate' ? '#fef3c7' : '#d1fae5';
                        html += '<div style="margin-bottom:0.75rem;border:1px solid #e2e8f0;border-radius:0.5rem;padding:0.75rem;background:#fff;">';
                        html += '<div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.25rem;">';
                        html += '<span style="font-size:0.6rem;font-weight:700;padding:0.15rem 0.4rem;border-radius:0.25rem;text-transform:uppercase;background:' + badgeBg + ';color:' + badgeColor + ';">' + this._esc(c.likelihood) + '</span>';
                        html += '<span style="font-size:0.85rem;font-weight:700;color:#1e293b;">' + this._esc(c.name) + '</span>';
                        html += '</div>';
                        html += '<p style="font-size:0.8rem;color:#475569;margin:0;">' + this._esc(c.description) + '</p>';
                        html += '</div>';
                    });
                    if (r.step1.summary) html += '<p style="font-size:0.8rem;color:#64748b;font-style:italic;margin:0.5rem 0 0;">' + this._esc(r.step1.summary) + '</p>';
                }

                if (r.step2?.drugs?.length) {
                    html += '<h2 style="font-size:1rem;font-weight:700;color:#0f172a;margin:1.5rem 0 0.75rem;border-left:3px solid #3EAEB1;padding-left:0.5rem;">Drug Recommendations</h2>';
                    r.step2.drugs.forEach(d => {
                        html += '<div style="margin-bottom:1rem;border:1px solid #e2e8f0;border-radius:0.5rem;padding:1rem;background:#fff;page-break-inside:avoid;">';
                        html += '<div style="display:flex;align-items:center;gap:0.5rem;margin-bottom:0.5rem;flex-wrap:wrap;">';
                        html += '<span style="font-size:0.9rem;font-weight:700;color:#0f172a;">' + this._esc(d.name) + '</span>';
                        html += '<span style="font-size:0.6rem;padding:0.15rem 0.4rem;border-radius:0.25rem;background:#f1f5f9;color:#475569;">' + this._esc(d.generic) + '</span>';
                        html += '<span style="font-size:0.6rem;padding:0.15rem 0.4rem;border-radius:0.25rem;background:' + (d.otc ? '#d1fae5;color:#065f46' : '#ede9fe;color:#5b21b6') + ';">' + (d.otc ? 'OTC' : 'Rx Only') + '</span>';
                        if (d.drug_class) html += '<span style="font-size:0.6rem;padding:0.15rem 0.4rem;border-radius:0.25rem;background:#f1f5f9;color:#475569;">' + this._esc(d.drug_class) + '</span>';
                        html += '</div>';
                        html += '<table style="width:100%;border-collapse:collapse;font-size:0.8rem;margin-bottom:0.5rem;">';
                        if (d.dose) html += '<tr><td style="padding:0.25rem 0;color:#64748b;width:30%;">Dosage</td><td style="padding:0.25rem 0;color:#334155;font-weight:600;">' + this._esc(d.dose) + '</td></tr>';
                        if (d.frequency) html += '<tr><td style="padding:0.25rem 0;color:#64748b;">Frequency</td><td style="padding:0.25rem 0;color:#334155;font-weight:600;">' + this._esc(d.frequency) + '</td></tr>';
                        if (d.duration) html += '<tr><td style="padding:0.25rem 0;color:#64748b;">Duration</td><td style="padding:0.25rem 0;color:#334155;font-weight:600;">' + this._esc(d.duration) + '</td></tr>';
                        if (d.route) html += '<tr><td style="padding:0.25rem 0;color:#64748b;">Route</td><td style="padding:0.25rem 0;color:#334155;font-weight:600;">' + this._esc(d.route) + '</td></tr>';
                        html += '</table>';
                        if (d.purpose) html += '<div style="background:#eff6ff;border-radius:0.375rem;padding:0.5rem;margin-bottom:0.5rem;"><p style="font-size:0.65rem;font-weight:700;color:#3b82f6;text-transform:uppercase;margin:0 0 0.25rem;">Purpose</p><p style="font-size:0.8rem;color:#1e3a8a;margin:0;">' + this._esc(d.purpose) + '</p></div>';
                        if (d.mechanism) html += '<div style="background:#eef2ff;border-radius:0.375rem;padding:0.5rem;margin-bottom:0.5rem;"><p style="font-size:0.65rem;font-weight:700;color:#6366f1;text-transform:uppercase;margin:0 0 0.25rem;">Mechanism</p><p style="font-size:0.8rem;color:#3730a3;margin:0;">' + this._esc(d.mechanism) + '</p></div>';
                        if (d.how_to_take) html += '<div style="background:#ecfdf5;border-radius:0.375rem;padding:0.5rem;margin-bottom:0.5rem;"><p style="font-size:0.65rem;font-weight:700;color:#059669;text-transform:uppercase;margin:0 0 0.25rem;">How to Take</p><p style="font-size:0.8rem;color:#064e3b;margin:0;">' + this._esc(d.how_to_take) + '</p></div>';
                        if (d.side_effects?.length) html += '<p style="font-size:0.75rem;color:#b45309;margin:0;"><strong>Side Effects:</strong> ' + d.side_effects.map(s => this._esc(s)).join(', ') + '</p>';
                        if (d.contraindications?.length) html += '<p style="font-size:0.75rem;color:#dc2626;margin:0.25rem 0 0;"><strong>Contraindications:</strong> ' + d.contraindications.map(s => this._esc(s)).join(', ') + '</p>';
                        html += '</div>';
                    });
                    if (r.step2.pharmacist_notes) html += '<div style="background:#fffbeb;border:1px solid #fcd34d;border-radius:0.5rem;padding:0.75rem;margin-bottom:1rem;"><p style="font-size:0.7rem;font-weight:700;color:#b45309;text-transform:uppercase;margin:0 0 0.25rem;">Pharmacist Note</p><p style="font-size:0.8rem;color:#78350f;margin:0;">' + this._esc(r.step2.pharmacist_notes) + '</p></div>';
                }

                if (r.step3?.interactions?.length) {
                    html += '<h2 style="font-size:1rem;font-weight:700;color:#0f172a;margin:1.5rem 0 0.75rem;border-left:3px solid #3EAEB1;padding-left:0.5rem;">Drug Interactions</h2>';
                    r.step3.interactions.forEach(i => {
                        const bg = i.severity === 'Avoid' ? '#fef2f2' : i.severity === 'Caution' ? '#fffbeb' : '#f8fafc';
                        const border = i.severity === 'Avoid' ? '#fecaca' : i.severity === 'Caution' ? '#fcd34d' : '#e2e8f0';
                        const badgeColor = i.severity === 'Avoid' ? '#991b1b' : i.severity === 'Caution' ? '#92400e' : '#334155';
                        const badgeBg = i.severity === 'Avoid' ? '#fecaca' : i.severity === 'Caution' ? '#fde68a' : '#e2e8f0';
                        html += '<div style="margin-bottom:0.5rem;border:1px solid ' + border + ';border-radius:0.5rem;padding:0.75rem;background:' + bg + ';">';
                        html += '<span style="font-size:0.65rem;font-weight:700;padding:0.15rem 0.4rem;border-radius:0.25rem;background:' + badgeBg + ';color:' + badgeColor + ';">' + this._esc(i.severity) + '</span>';
                        html += '<p style="font-size:0.85rem;font-weight:600;color:#1e293b;margin:0.25rem 0;">' + this._esc(i.drug_a) + ' + ' + this._esc(i.drug_b) + '</p>';
                        html += '<p style="font-size:0.8rem;color:#475569;margin:0;">' + this._esc(i.effect) + '</p>';
                        if (i.substitute) html += '<p style="font-size:0.8rem;color:#059669;margin:0.25rem 0 0;">Substitute: ' + this._esc(i.substitute) + '</p>';
                        html += '</div>';
                    });
                }

                if (r.step4) {
                    html += '<h2 style="font-size:1rem;font-weight:700;color:#0f172a;margin:1.5rem 0 0.75rem;border-left:3px solid #3EAEB1;padding-left:0.5rem;">Recovery Plan</h2>';
                    if (r.step4.recovery_timeline) html += '<div style="display:flex;align-items:flex-start;gap:0.75rem;background:#f0fdfa;border-radius:0.5rem;padding:0.75rem;margin-bottom:0.75rem;"><span style="font-size:1.1rem;"></span><div><p style="font-size:0.65rem;font-weight:700;color:#0f766e;text-transform:uppercase;margin:0 0 0.25rem;">Timeline</p><p style="font-size:0.85rem;color:#134e4a;margin:0;font-weight:600;">' + this._esc(r.step4.recovery_timeline) + '</p></div></div>';
                    html += '<div style="display:grid;grid-template-columns:1fr 1fr;gap:0.75rem;margin-bottom:0.75rem;">';
                    if (r.step4.lifestyle_tips?.length) {
                        html += '<div style="background:#ecfdf5;border-radius:0.5rem;padding:0.75rem;">';
                        html += '<p style="font-size:0.65rem;font-weight:700;color:#059669;text-transform:uppercase;margin:0 0 0.5rem;">Lifestyle</p>';
                        r.step4.lifestyle_tips.forEach(t => html += '<p style="font-size:0.8rem;color:#064e3b;margin:0 0 0.25rem;">• ' + this._esc(t) + '</p>');
                        html += '</div>';
                    }
                    if (r.step4.diet_recommendations?.length) {
                        html += '<div style="background:#f0fdfa;border-radius:0.5rem;padding:0.75rem;">';
                        html += '<p style="font-size:0.65rem;font-weight:700;color:#0f766e;text-transform:uppercase;margin:0 0 0.5rem;">Diet</p>';
                        r.step4.diet_recommendations.forEach(d => html += '<p style="font-size:0.8rem;color:#134e4a;margin:0 0 0.25rem;">• ' + this._esc(d) + '</p>');
                        html += '</div>';
                    }
                    html += '</div>';
                    if (r.step4.warning_signs?.length) {
                        html += '<div style="background:#fef2f2;border:1px solid #fecaca;border-radius:0.5rem;padding:0.75rem;margin-bottom:0.75rem;">';
                        html += '<p style="font-size:0.7rem;font-weight:700;color:#dc2626;text-transform:uppercase;margin:0 0 0.5rem;">Seek Medical Help If</p>';
                        r.step4.warning_signs.forEach(w => html += '<p style="font-size:0.8rem;color:#991b1b;margin:0 0 0.25rem;">• ' + this._esc(w) + '</p>');
                        html += '</div>';
                    }
                    if (r.step4.follow_up) html += '<div style="background:#f8fafc;border-radius:0.5rem;padding:0.75rem;margin-bottom:0.5rem;"><p style="font-size:0.65rem;font-weight:700;color:#64748b;text-transform:uppercase;margin:0 0 0.25rem;">Follow-up</p><p style="font-size:0.8rem;color:#334155;margin:0;">' + this._esc(r.step4.follow_up) + '</p></div>';
                    if (r.step4.disclaimer) html += '<p style="font-size:0.75rem;color:#94a3b8;font-style:italic;margin:1rem 0 0;border-top:1px solid #e2e8f0;padding-top:0.75rem;">' + this._esc(r.step4.disclaimer) + '</p>';
                }

                html += '<div style="margin-top:2rem;padding-top:1rem;border-top:2px solid #3EAEB1;text-align:center;">';
                html += '<p style="font-size:0.75rem;color:#3EAEB1;font-weight:600;margin:0;">Pharmasis | Medicine information</p>';
                html += '<p style="font-size:0.65rem;color:#94a3b8;margin:0.25rem 0 0;">This report is for educational purposes only. Consult a healthcare professional for medical advice.</p>';
                html += '</div>';

                return html;
            },

            _esc(str) {
                if (!str) return '';
                return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
            },

            /* ── Print selected history item as PDF ── */
            printSelected() {
                if (!this.selected) return;
                const html = this.buildHistoryPrintHTML(this.selected);
                if (!html) return;
                const printWin = window.open('', '_blank');
                printWin.document.write(`
                    <!DOCTYPE html>
                    <html>
                    <head>
                        <title>Pharmasis MediCheck Report</title>
                        <meta charset="utf-8">
                        <style>
                            @page { margin: 1.5cm; size: A4; }
                            body { margin: 0; padding: 0; font-family: 'Segoe UI', system-ui, -apple-system, sans-serif; color: #334155; background: #fff; line-height: 1.5; }
                            .watermark { position: fixed; inset: 0; pointer-events: none; z-index: 0; }
                            .watermark > div { position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%) rotate(-30deg); opacity: 0.06; font-size: 5rem; font-weight: 800; color: #3EAEB1; white-space: nowrap; letter-spacing: 0.1em; }
                            .content { position: relative; z-index: 1; }
                            @media print { .no-print { display: none !important; } }
                        </style>
                    </head>
                    <body>
                        <div class="watermark"><div>Pharmasis</div></div>
                        <div class="content" style="padding: 1.5cm;">${html}</div>
                        <div class="no-print" style="text-align:center;padding: 2rem;">
                            <button onclick="window.print()" style="padding: 0.6rem 2rem; border-radius: 999px; border: none; background: linear-gradient(135deg,#3EAEB1,#2d8a8d); color: #fff; font-weight: 700; font-size: 0.9rem; cursor: pointer; box-shadow: 0 4px 16px rgba(62,174,177,0.35);">Print / Save as PDF</button>
                        </div>
                    </body>
                    </html>
                `);
                printWin.document.close();
                printWin.focus();
                setTimeout(() => printWin.print(), 400);
            },

            init() {
                this.historyLanguageListener = () => { this.historyLocale = window.PharmasisI18n?.getLanguage?.() || 'en'; };
                window.addEventListener('pharmasis:languageChanged', this.historyLanguageListener);
                this.$watch('selected', value => {
                    if (!value) document.body.style.overflow = '';
                });
                this.$watch('showClearConfirm', value => {
                    if (value) {
                        document.body.style.overflow = 'hidden';
                    } else {
                        document.body.style.overflow = '';
                    }
                });
            },
            destroy() {
                if (this.historyLanguageListener) window.removeEventListener('pharmasis:languageChanged', this.historyLanguageListener);
            }
        }));
    });
</script>

<style>
    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>