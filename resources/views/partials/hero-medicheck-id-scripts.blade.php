{{-- MediCheck — scripts (screening flow + kiosk) --}}
<script>
    /* ══════════════ Infinite grid (mouse tracking + drift) ══════════════ */
    document.addEventListener('alpine:init', () => {
        Alpine.data('socialGrid', () => ({
            mouseX: -1000, mouseY: -1000,
            gridOffsetX: 0, gridOffsetY: 0,
            speedX: 0.5, speedY: 0.5,
            animationFrame: null, gridObserver: null, lastGridFrame: 0,
            init() {
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                if (!('IntersectionObserver' in window)) { this.animateGrid(); return; }
                this.gridObserver = new IntersectionObserver(entries => {
                    if (entries[0]?.isIntersecting && this.animationFrame === null) this.animateGrid();
                    else if (!entries[0]?.isIntersecting && this.animationFrame !== null) {
                        cancelAnimationFrame(this.animationFrame);
                        this.animationFrame = null;
                    }
                });
                this.gridObserver.observe(this.$el);
            },
            destroy() {
                this.gridObserver?.disconnect();
                if (this.animationFrame !== null) cancelAnimationFrame(this.animationFrame);
                this.animationFrame = null;
            },
            handleMouseMove(e) {
                const rect = this.$refs.container.getBoundingClientRect();
                this.mouseX = e.clientX - rect.left;
                this.mouseY = e.clientY - rect.top;
            },
            animateGrid(time = performance.now()) {
                if (time - this.lastGridFrame >= 32) {
                    this.gridOffsetX = (this.gridOffsetX + this.speedX * 2) % 40;
                    this.gridOffsetY = (this.gridOffsetY + this.speedY * 2) % 40;
                    this.lastGridFrame = time;
                }
                this.animationFrame = requestAnimationFrame(next => this.animateGrid(next));
            }
        }));
    });

    /* ══════════════ Hero drug search ══════════════ */
    function heroSearchId() {
        return window.PharmasisDrugLookup.createTypeahead();
    }

    /* ══════════════ Concluding steps (real lifecycle milestones) ══════════════ */
    const CONCLUDE_STEPS_ID = [
        { id: 'read',    icon: '1', label: 'Packaging transcript & clinical context', detail: 'Structured answers · verified patient attribution & exclusions' },
        { id: 'reason',  icon: '2', label: 'Running triage, evidence & AI synthesis', detail: 'Clinical reasoning · safety rules · literature grounding' },
        { id: 'done',    icon: '3', label: 'Tailoring report to your perspective', detail: 'Validated schema ready to review' },
    ];

    /* ══════════════ Main component ══════════════ */
    // A UI-only preference: never store a query, recording, patient data or account identifier.
    const INPUT_MODE_KEY = 'pharmasis.preferredInputMode';
    const isInputMode = mode => ['text', 'voice', 'search'].includes(mode);
    function preferredInputMode() {
        try {
            const mode = localStorage.getItem(INPUT_MODE_KEY);
            return isInputMode(mode) ? mode : 'text';
        } catch (_) { return 'text'; }
    }

    function mediCheckHeroId() {
        return {
            /* ── Input tabs / first prompt ── */
            activeTab: preferredInputMode(),
            selectInputMode(mode) {
                if (!isInputMode(mode)) return;
                this.activeTab = mode;
                try { localStorage.setItem(INPUT_MODE_KEY, mode); } catch (_) { /* storage may be blocked */ }
            },
            symptoms: '',
            firstPrompt: '',
            recording: false,
            _genericError: '',
            genericFeedbackVisible: false,
            genericFeedbackSource: null,
            genericFeedbackTitle: '',
            _genericFeedbackTimer: null,
            securitySafetyNotice: '',
            securityBlockReason: '',
            securityBlockKind: null,
            securityContextVisible: false,
            securityDisplayReason: '',
            securityDisplaySafety: '',
            securityDisplaySeconds: 0,
            _securityDisplayClearTimer: null,
            securityToastMessage: '',
            _securityRevealTimer: null,
            _securityNoticeGeneration: 0,
            securityCooldownSeconds: 0,
            _securityCooldownTimer: null,
            get error() { return this._genericError; },
            set error(value) {
                this._genericError = typeof value === 'string' ? value : '';
                this.updateGenericFeedback('intake', this._genericError);
            },
            quotaNotice: null,
            inputFeedback: null,
            inputFeedbackVisible: false,
            _inputFeedbackTimer: null,
            _reportPerspectiveError: '',
            get reportPerspectiveError() { return this._reportPerspectiveError; },
            set reportPerspectiveError(value) {
                this._reportPerspectiveError = typeof value === 'string' ? value : '';
                this.updateGenericFeedback('report', this._reportPerspectiveError);
            },
            reportExportError: '',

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
            canViewClinical: window.PharmasisReportAccess?.clinical === true,
            perspective: 'patient',          // 'patient' | 'doctor'
            perspectiveCache: { patient: null, doctor: null },
            stageSummary: null,              // { 1: n, 2: n, 3: n } from server
            perspectiveSwitching: false,     // re-concluding with different perspective
            screeningStageText: '',          // live real processing text during route/screen
            screeningStep: 0,                // live milestone during initial routing/screening
            prefetchedFacilities: null,      // transient in-memory IP/GPS + nearest facilities cache (never saved to storage)
            _facilityPrefetchPromise: null,
            _facilityPrefetchGeneration: 0,
            _facilityGpsAttempted: false,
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
                if ((Array.isArray(raw) && raw.some(Boolean)) || (typeof raw === 'string' && raw.trim() && raw.trim().toUpperCase() !== 'N/A')) return [this.reportMedicationNotice()];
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
            _medSuggestionAbort: null,
            allergyDraft: { name: '', reaction: '' },
            preEmergencyState: null,
            lastRetryFn: null,
            _inflightKeys: {},

            intakeLocale: window.PharmasisI18n?.getLanguage() || 'en',
            intakeLabel(key, fallback = '') {
                const dict = window.PharmasisI18n?.translations;
                return dict?.[this.intakeLocale]?.[key] || dict?.en?.[key] || fallback || key;
            },
            reportLocale() {
                const dict = window.PharmasisI18n?.translations || {};
                const supported = ['en','id','ja','es','zh','ar','fr','de','ko','pt','ru'];
                const candidates = [this.phase === 'emergency' ? this.mcData?.resolved_lang : this.result?.lang, this.conversationLang, this.mcData?.resolved_lang, this.intakeLocale, window.PharmasisI18n?.getLanguage()];
                return candidates.map(value => String(value || '').toLowerCase().replace('_', '-').split('-')[0])
                    .find(code => supported.includes(code) && (!Object.keys(dict).length || dict[code])) || 'en';
            },
            reportLabel(key, fallback = '') {
                const dict = window.PharmasisI18n?.translations || {};
                return dict[this.reportLocale()]?.[key] || dict.en?.[key] || fallback || key;
            },
            // Only generated, already-displayed educational facts are used by
            // the visual share card. Never include the raw prompt, patient
            // profile, answers, hidden clinician view, or location.
            factsBrief() {
                const fd = this.factsData || this.result?.facts_data || {};
                const fp = fd.medical_facts_payload || {};
                const safe = v => typeof v === 'string' ? String(this.reportSafeGeneratedText(v)).trim() : '';
                const answer = safe(fp.core_explanation);
                const points = (Array.isArray(fp.key_points) ? fp.key_points : []).map(p => ({
                    heading: safe(p?.heading), content: safe(p?.content)
                })).filter(p => p.content && p.content !== answer);
                const seen = new Set();
                const unique = points.filter(p => { if (seen.has(p.content)) return false; seen.add(p.content); return true; });
                return {
                    title: safe(fd.summary_title) || this.reportLabel('report_facts_brief','Medical information summary'),
                    answer, points: unique, disclaimer:fp.medication_safety?.withheld > 0 ? safe(fp.medication_safety.notice) : '', evidence:fd.evidence || this.conclusion?.evidence || null,
                };
            },
            factsEvidence(facts = this.factsBrief()) {
                const ev = facts.evidence || {};
                const visible = [facts.answer,...facts.points.map(p=>p.content)].join(' ').toLowerCase();
                const claims = (Array.isArray(ev.claims) ? ev.claims : []).filter(c =>
                    typeof c.text === 'string' && c.text.trim() && visible.includes(c.text.trim().toLowerCase()));
                return {...ev,claims,summary:{...ev.summary,total:claims.length,supported:claims.filter(c=>c.status==='supported').length}};
            },
            factsSources(ev = this.factsEvidence()) {
                const ids = new Set();
                for (const c of ev.claims || []) {
                    if (c.status !== 'supported' || (c.contradicts || []).length) continue;
                    for (const ref of (c.supports || [])) ids.add(String(ref.source));
                }
                return this.reportEvidenceSources(ev).filter(s => ids.has(String(s.id)));
            },
            factsEvidenceNotice(ev = this.factsEvidence()) {
                const L = (k,f)=>this.reportLabel(k,f);
                const sources = this.factsSources(ev);
                const ids = new Set(sources.map(s=>String(s.id)));
                const supported = c => c.status === 'supported' && !(c.contradicts || []).length && (c.supports || []).some(ref=>ids.has(String(ref.source)));
                const relevant = ev.claims || [];
                const conflicting = relevant.some(c=>['contradicted','conflicting'].includes(c.status));
                let note = conflicting
                    ? L('facts_evidence_conflict','Some statements conflict with sources. Confirm before relying on them.')
                    : !sources.length ? L('facts_evidence_unchecked','Reference support has not been confirmed.')
                    : relevant.every(supported) && ev.status === 'verified' ? L('facts_evidence_matched','Matching passages were found; not clinical validation.')
                    : L('facts_evidence_partial','Some statements have matching source passages; not clinical validation.');
                if (relevant.some(c=>c.critical && !supported(c))) note += ' ' + this.reportLabel('report_evidence_critical_notice','Safety-related statements remain unverified; review them with a clinician or pharmacist before acting.');
                return note;
            },
            factsShareData() {
                if (this.phase !== 'result' || this.dossierClassification !== 'medi_facts' || this.isDoctor) return null;
                const facts = this.factsBrief();
                if (!facts.answer) return null;
                // A social card is an excerpt, never a medical report.
                // Keep one complete answer and never crop a safety warning.
                const contains=(whole,part)=>String(whole||'').toLowerCase().includes(String(part||'').trim().toLowerCase());
                const relevant=[facts.answer,...facts.points.map(p=>p.content)].join(' ');
                const critical=(facts.evidence?.claims || []).filter(c=>c.critical && typeof c.text==='string' && c.text.trim() && contains(relevant,c.text));
                if(facts.answer.length>330 || critical.some(c=>!contains(facts.answer,c.text))) return null;
                const visible={...facts,points:[]};
                const evidence=this.factsEvidence(visible);
                const sources=this.factsSources(evidence);
                return {
                    title:facts.title, answer:facts.answer, points:[],
                    disclaimer:facts.disclaimer,
                    notice:this.reportLabel('facts_share_notice','AI educational information, not diagnosis or medical advice. Confirm health decisions with a professional.'),
                    evidenceNotice:this.factsEvidenceNotice(evidence),
                    sources:sources.map(source => ({title:source.title,publisher:source.publisher || '',url:source.url})),
                    excerpt:this.reportLabel('facts_share_excerpt','A snapshot of the answer. Explore the complete context on Pharmasis.'),
                    lang:this.reportLocale(),
                };
            },
            closeFactsShare() {
                this.factsShareVersion++;
                this.factsShareOpen = false;
                this.factsShareBusy = false;
                if (this.factsShareUrl) URL.revokeObjectURL(this.factsShareUrl);
                this.factsShareUrl = '';
                this.factsShareFile = null;
                this.factsShareError = '';
                this.factsShareStatus = '';
            },
            async prepareFactsShare() {
                this.closeFactsShare();
                this.factsShareOpen = true;
                const version = this.factsShareVersion;
                const data = this.factsShareData();
                if (!data) { this.factsShareError = this.reportLabel('facts_share_cannot_shorten','This answer cannot be safely shortened into a share image. Copy or save the complete answer instead.'); return; }
                this.factsShareBusy = true;
                try {
                    const blob = await this.renderFactsShareImage(data);
                    if (!this.factsShareOpen || version !== this.factsShareVersion) return;
                    if (!blob) { this.factsShareError = this.reportLabel('facts_image_too_long','The answer is too long for a readable image. Copy or save the full answer instead.'); return; }
                    this.factsShareFile = new File([blob], 'pharmasis-medifacts.png', {type:'image/png'});
                    this.factsShareUrl = URL.createObjectURL(blob);
                } catch (e) { if(version === this.factsShareVersion) this.factsShareError = this.reportLabel('report_export_failed','Report export failed. Please try again.'); }
                finally { if(version === this.factsShareVersion) this.factsShareBusy = false; }
            },
            async sendFactsShareImage() {
                if (!this.factsShareFile) return;
                this.factsShareStatus = '';
                // A native share MUST contain the actual PNG. Do not include
                // title, text or URL that a receiving app could substitute.
                const payload = {files:[this.factsShareFile]};
                let supportsFiles = false;
                try { supportsFiles = !!navigator.share && navigator.canShare?.(payload) === true; } catch(e) {}
                if (supportsFiles) {
                    try { await navigator.share(payload); this.factsShareStatus = ''; return; }
                    catch(e) { if(e.name === 'AbortError') { this.factsShareStatus = ''; return; } }
                    // No text-only fallback. A failed native transfer retains
                    // the actual image for manual attachment.
                    this.factsShareStatus = this.reportLabel('facts_share_file_fallback','Download started. Attach the PNG in the app you want to share to.');
                    this.downloadFactsShareImage();
                    return;
                }
                this.factsShareStatus = this.reportLabel('facts_share_file_fallback','Download started. Attach the PNG in the app you want to share to.');
                this.downloadFactsShareImage();
            },
            downloadFactsShareImage() {
                if (!this.factsShareUrl) return;
                const a = document.createElement('a');
                a.href = this.factsShareUrl; a.download = 'pharmasis-medifacts.png';a.click();
            },
            openFactsSharePlatform(platform) {
                const target = {
                    whatsapp:['WhatsApp','https://web.whatsapp.com/'],
                    instagram:['Instagram','https://www.instagram.com/'],
                    x:['X','https://x.com/'], threads:['Threads','https://www.threads.com/'],
                    facebook:['Facebook','https://www.facebook.com/'], linkedin:['LinkedIn','https://www.linkedin.com/'],
                    telegram:['Telegram','https://web.telegram.org/'], pinterest:['Pinterest','https://www.pinterest.com/'],
                    reddit:['Reddit','https://www.reddit.com/'], tiktok:['TikTok','https://www.tiktok.com/']
                }[platform];
                if (!target || !this.factsShareFile || !this.factsShareUrl) return;
                // Platform buttons are explicit shortcuts, never a duplicate
                // of the system picker. A normal website cannot attach a
                // local file to another app or preselect its native target.
                this.downloadFactsShareImage();
                this.factsShareStatus = this.reportLabel('facts_share_platform_status','Download started. Attach the PNG in {platform}.').replace('{platform}',target[0]);
                window.open(target[1],'_blank','noopener,noreferrer');
            },

            async renderFactsShareImage(data) {
                // Canvas is local-only. The fixed square retains every included
                // line and caveat. If too large, fail closed.
                if (document.fonts?.ready) await document.fonts.ready;
                const embeddedLogo = document.getElementById('mc-facts-share-emblem');
                let logo = embeddedLogo?.complete && embeddedLogo.naturalWidth ? embeddedLogo : null;
                if (!logo && embeddedLogo?.decode) {
                    try { await embeddedLogo.decode(); if(embeddedLogo.naturalWidth) logo=embeddedLogo; } catch(e) {}
                }
                if (!logo) logo = await new Promise(resolve => {
                    const img = new Image();
                    const timer = setTimeout(()=>resolve(null),5000);
                    img.onload=()=>{clearTimeout(timer);resolve(img);};
                    img.onerror=()=>{clearTimeout(timer);resolve(null);};
                    img.src=window.location.origin + '/images/icon.png';
                });
                if (!logo) throw new Error('Pharmasis emblem unavailable');
                const canvas = document.createElement('canvas');
                const W=1080,H=1080,scale=2,pad=70,content=72,inner=W-2*pad-2*content;
                let ctx=canvas.getContext('2d');
                const rtl=data.lang==='ar';
                const fonts='Geist, system-ui, -apple-system, Arial, sans-serif';
                const serif=['ar','ja','zh','ko'].includes(data.lang)?fonts:'Instrument Serif, Georgia, serif';
                const wrap = (text, width, paragraphEnds) => {
                    const lines = [];
                    for (const para of String(text).split(/\r?\n/)) {
                        let line='';
                        const rawUnits = typeof Intl.Segmenter === 'function'
                            ? Array.from(new Intl.Segmenter(data.lang,{granularity:'word'}).segment(para),s=>s.segment)
                            : Array.from(para);
                        const units = [];
                        for (const token of rawUnits) {
                            // Closing punctuation belongs to its preceding word;
                            // never strand a period or comma at a new line.
                            if (units.length && /^[.,!?;:،؛؟。！？、）)\]»”’]+$/u.test(token)) units[units.length-1]+=token;
                            else units.push(token);
                        }
                        for (const unit of units) {
                            if (ctx.measureText(line+unit).width<=width) {line+=unit;continue;}
                            if (line.trim()) {lines.push(line.trim());line='';}
                            if (ctx.measureText(unit).width<=width) {line=unit.trimStart();continue;}
                            for (const ch of Array.from(unit)) {
                                if (ctx.measureText(line+ch).width>width && line) {lines.push(line);line='';}
                                line+=ch;
                            }
                        }
                        if(line.trim()) lines.push(line.trim());
                        if(lines.length) paragraphEnds.add(lines.length-1);
                    }
                    return lines;
                };


                const measure=(value,size,weight=450,family=fonts,width=inner,line=1.28)=>{
                    ctx.font=weight+' '+size+'px '+family;
                    const paragraphEnds=new Set();
                    const lines=wrap(String(value||''),width,paragraphEnds);
                    const lh=Math.ceil(size*line);
                    return{lines,paragraphEnds,size,weight,family,lh,height:lines.length*lh};
                };
                const footerWidth=W-pad*2;
                const notices=[data.notice,data.evidenceNotice,data.disclaimer].filter((v,i,a)=>v&&a.indexOf(v)===i).map(v=>measure(v,23,500,fonts,footerWidth,1.26));
                // The square card always retains the exact answer and the
                // source/safety context. Never shrink the answer below 32 px.
                const footerHeight=notices.reduce((total,n)=>total+n.height+7,0);
                const cta=measure(this.reportLabel('facts_share_cta','Explore more on Pharmasis'),27,650,fonts,footerWidth,1.2);
                const domain=measure('pharmasis.biz.id',34,700,fonts,footerWidth,1.15);
                const footerBottom=H-58;
                const ctaY=footerBottom-domain.height-cta.height-7;
                const safetyY=ctaY-footerHeight-24;
                const top=198,maxBottom=safetyY-34;
                let title,answer,bodyHeight;
                for(const size of [76,68,60]){
                    title=measure(data.title,size,400,serif,inner,1.08);
                    answer=measure(data.answer,size===76?33:32,500,fonts,inner,1.30);
                    bodyHeight=title.height+26+answer.height;
                    if(bodyHeight+106<=maxBottom-top)break;
                }
                if(bodyHeight+106>maxBottom-top)return null;
                const cardHeight=Math.max(bodyHeight+106,Math.min(460,maxBottom-top));
                const cardY=top+Math.max(0,(maxBottom-top-cardHeight)/2);
                // Render at 2x physical resolution, preserving the approved square layout.
                canvas.width=W*scale;canvas.height=H*scale;ctx=canvas.getContext('2d');
                ctx.scale(scale,scale);ctx.imageSmoothingEnabled=true;ctx.imageSmoothingQuality='high';
                const draw=(b,y,c,x=rtl?W-pad-content:pad+content,justify=false)=>{
                    ctx.font=b.weight+' '+b.size+'px '+b.family;ctx.fillStyle=c;
                    ctx.direction=rtl?'rtl':'ltr';ctx.textAlign=rtl?'right':'left';ctx.textBaseline='top';
                    for(const [i,ln] of b.lines.entries()){
                        // Justify full prose lines, not the final line of each
                        // paragraph. Keep natural shaping for RTL/CJK and
                        // avoid conspicuously stretched word spacing.
                        const gaps=(ln.match(/ /g)||[]).length;
                        const extra=gaps?(inner-ctx.measureText(ln).width)/gaps:0;
                        if(justify && !b.paragraphEnds.has(i) && gaps>0 && extra>0 && extra<=b.size*.55){
                            if('wordSpacing' in ctx) {
                                ctx.wordSpacing=extra+'px';
                                ctx.fillText(ln,x,y);
                                ctx.wordSpacing='0px';
                            } else if(!rtl){
                                const words=ln.split(' ');let xx=x;
                                for(const [j,word] of words.entries()){
                                    ctx.fillText(word,xx,y);
                                    xx+=ctx.measureText(word).width+(j<words.length-1?ctx.measureText(' ').width+extra:0);
                                }
                            } else ctx.fillText(ln,x,y);
                        } else ctx.fillText(ln,x,y);
                        y+=b.lh;
                    }return y;
                };
                const radiate=(cx,cy,r,c0)=>{
                    const g=ctx.createRadialGradient(cx,cy,0,cx,cy,r);g.addColorStop(0,c0);g.addColorStop(1,'rgba(255,255,255,0)');
                    ctx.fillStyle=g;ctx.fillRect(0,0,W,H);
                };
                const bg=ctx.createLinearGradient(0,0,W,H);
                bg.addColorStop(0,'#d6f4e6');bg.addColorStop(.52,'#b6e5dc');bg.addColorStop(1,'#75bcb6');
                ctx.fillStyle=bg;ctx.fillRect(0,0,W,H);
                // Luminous abstract background: restrained concentric rings
                // in the brand palette, visible through the one glass surface.
                radiate(100,90,580,'rgba(255,255,255,.90)');
                radiate(W-34,H*.46,480,'rgba(231,255,247,.72)');
                ctx.strokeStyle='rgba(26,115,107,.16)';ctx.lineWidth=2;
                for(let i=0;i<10;i++){ctx.beginPath();ctx.ellipse(W-35,H*.50,130+i*68,90+i*62,-.30,0,Math.PI*2);ctx.stroke();}
                ctx.strokeStyle='rgba(255,255,255,.36)';
                for(let i=0;i<5;i++){ctx.beginPath();ctx.ellipse(30,H-20,110+i*67,68+i*44,-.22,0,Math.PI*2);ctx.stroke();}
                const emblem=(x,y,size)=>{
                    if(logo.naturalWidth===logo.naturalHeight) ctx.drawImage(logo,x,y,size,size);
                    else ctx.drawImage(logo,logo.naturalWidth*.259,logo.naturalHeight*.119,logo.naturalWidth*.484,logo.naturalHeight*.683,x,y,size,size);
                };
                // Attribution is outside the card. Logo is large and is the
                // actual Pharmasis emblem, never a generic medical icon.
                const logoSize=82,logoX=rtl?W-pad-logoSize:pad;
                emblem(logoX,65,logoSize);
                const brandX=rtl?logoX-18:logoX+logoSize+16;
                draw(measure(this.reportLabel('facts_shared_from','Shared from'),25,500,fonts,500),64,'#171b19',brandX);
                draw(measure('Pharmasis',44,680,fonts,500,1.1),100,'#171b19',brandX);
                // Product wordmark: its own restrained, brand-teal treatment.
                ctx.font='700 36px '+fonts;ctx.textBaseline='top';ctx.direction='ltr';ctx.textAlign=rtl?'left':'right';
                const featureWidth=ctx.measureText('MediFacts').width;
                const featureLeft=rtl?pad:W-pad-featureWidth;
                const featureInk=ctx.createLinearGradient(featureLeft,104,featureLeft+featureWidth,140);
                featureInk.addColorStop(0,'#115e59');featureInk.addColorStop(.58,'#0f766e');featureInk.addColorStop(1,'#197d83');
                ctx.save();
                ctx.lineJoin='round';ctx.strokeStyle='rgba(255,255,255,.84)';ctx.lineWidth=3.2;
                ctx.strokeText('MediFacts',rtl?pad:W-pad,104);
                ctx.fillStyle=featureInk;ctx.fillText('MediFacts',rtl?pad:W-pad,104);
                ctx.restore();
                // Only a single panel; no header cards, footer cards, badges or
                // nested boxes. A thin real frosted border and soft inner light.
                const glass=ctx.createLinearGradient(pad,cardY,W-pad,cardY+cardHeight);
                glass.addColorStop(0,'rgba(255,255,255,.89)');glass.addColorStop(.52,'rgba(255,255,255,.60)');glass.addColorStop(1,'rgba(225,255,244,.50)');
                ctx.save();ctx.shadowColor='rgba(15,85,77,.18)';ctx.shadowBlur=44*scale;ctx.shadowOffsetY=17*scale;
                ctx.fillStyle=glass;ctx.beginPath();ctx.roundRect(pad,cardY,W-pad*2,cardHeight,42);ctx.fill();ctx.restore();
                ctx.strokeStyle='rgba(255,255,255,.95)';ctx.lineWidth=3;ctx.beginPath();ctx.roundRect(pad,cardY,W-pad*2,cardHeight,42);ctx.stroke();
                const textY=cardY+(cardHeight-bodyHeight)/2;
                let yy=draw(title,textY,'#0f766e')+26;
                draw(answer,yy,'#171b19',rtl?W-pad-content:pad+content,true);
                // Outside: a short, legible safety note and unboxed CTA.
                yy=safetyY;
                for(const n of notices) yy=draw(n,yy,'#171b19',rtl?W-pad:pad)+7;
                ctx.strokeStyle='rgba(18,82,73,.26)';ctx.lineWidth=2;ctx.beginPath();ctx.moveTo(pad,ctaY-15);ctx.lineTo(W-pad,ctaY-15);ctx.stroke();
                draw(cta,ctaY,'#171b19',rtl?W-pad:pad);
                // Address is a small, legible branded signature rather than
                // a second card. A light edge and teal underline add definition.
                const domainY=ctaY+cta.height+7;
                ctx.save();ctx.direction='ltr';ctx.textAlign=rtl?'right':'left';ctx.textBaseline='top';
                ctx.font=domain.weight+' '+domain.size+'px '+domain.family;
                const domainWidth=ctx.measureText('pharmasis.biz.id').width;
                const domainLeft=rtl?W-pad-domainWidth:pad;
                const domainInk=ctx.createLinearGradient(domainLeft,domainY,domainLeft+domainWidth,domainY+domain.height);
                domainInk.addColorStop(0,'#103f3b');domainInk.addColorStop(1,'#116761');
                ctx.lineJoin='round';ctx.strokeStyle='rgba(255,255,255,.72)';ctx.lineWidth=2.7;
                ctx.strokeText('pharmasis.biz.id',rtl?W-pad:pad,domainY);
                ctx.fillStyle=domainInk;ctx.fillText('pharmasis.biz.id',rtl?W-pad:pad,domainY);
                ctx.strokeStyle=domainInk;ctx.lineWidth=1.7;ctx.beginPath();
                ctx.moveTo(domainLeft,domainY+domain.height+2);ctx.lineTo(domainLeft+domainWidth,domainY+domain.height+2);ctx.stroke();
                ctx.restore();
                const arrowX=rtl?pad:W-pad,arrowY=ctaY+31;
                ctx.strokeStyle='#15594e';ctx.lineWidth=4;ctx.beginPath();ctx.moveTo(arrowX+(rtl?30:-30),arrowY);ctx.lineTo(arrowX,arrowY);ctx.lineTo(arrowX+(rtl?13:-13),arrowY-13);ctx.moveTo(arrowX,arrowY);ctx.lineTo(arrowX+(rtl?13:-13),arrowY+13);ctx.stroke();
                return await new Promise(resolve=>canvas.toBlob(resolve,'image/png'));
            },
            reportUrgencyScale() {
                return [
                    {level:'routine', label:this.reportLabel('report_urgency_routine','Non-urgent')},
                    {level:'unknown', label:this.reportLabel('report_urgency_unknown','Needs assessment')},
                    {level:'urgent', label:this.reportLabel('report_urgency_urgent','Urgent: seek care today')},
                    {level:'emergency', label:this.reportLabel('report_urgency_emergency','Emergency: seek help now')},
                ];
            },
            reportUrgency() {
                const triage = this.phase === 'emergency' ? this.mcData?.triage : this.conclusion?.triage;
                let level = 'unknown';
                if (this.phase === 'emergency' || triage?.category === 'emergency') level = 'emergency';
                else if (triage?.category === 'urgent') level = 'urgent';
                // A routine label can reassure. Only use it with reviewed rules,
                // real ruleset provenance and no unresolved findings.
                else if (triage?.category === 'routine' && triage.reviewed === true &&
                    typeof triage.ruleset === 'string' && triage.ruleset.trim() &&
                    Array.isArray(triage.missing) && triage.missing.length === 0) level = 'routine';
                return this.reportUrgencyScale().find(item => item.level === level);
            },
            reportEmergencyContact() {
                // No dialing a guessed number based on language. Prefer a
                // country-associated emergency number from the facility lookup.
                const t = this.phase === 'emergency' ? this.mcData?.triage : this.conclusion?.triage;
                const f = this.prefetchedFacilities;
                const options = [{number:f?.fallbackNumber,country:f?.numberCountry},{number:t?.number,country:t?.number_country}];
                for (const option of options) {
                    const number = String(option.number || '');
                    if (option.country && /^\d{2,6}$/.test(number)) return {number,country:option.country};
                }
                return null;
            },
            // One transient request notice, independent of the clinical/emergency
            // and usage-limit states. Pausing for hover/focus keeps retry accessible.
            pauseGenericFeedbackDismissal() {
                if (this._genericFeedbackTimer !== null) clearTimeout(this._genericFeedbackTimer);
                this._genericFeedbackTimer = null;
            },
            scheduleGenericFeedbackDismissal() {
                this.pauseGenericFeedbackDismissal();
                if (!this.genericFeedbackVisible) return;
                const generation = this._securityNoticeGeneration;
                const security = this.genericFeedbackSource === 'security';
                this._genericFeedbackTimer = setTimeout(() => {
                    this.genericFeedbackVisible = false;
                    this._genericFeedbackTimer = null;
                    if (security && generation === this._securityNoticeGeneration && this.securityBlockReason) {
                        // Let the floating toast finish its 160ms exit before revealing inline context.
                        this._securityRevealTimer = setTimeout(() => {
                            this._securityRevealTimer = null;
                            if (generation === this._securityNoticeGeneration && this.securityBlockReason && !this.genericFeedbackVisible) {
                                this.securityDisplayReason = this.securityBlockReason;
                                this.securityDisplaySafety = this.securitySafetyNotice;
                                this.securityDisplaySeconds = this.securityCooldownSeconds;
                                this.securityContextVisible = true;
                            }
                        }, 180);
                    }
                }, 5000);
            },
            updateGenericFeedback(source, message) {
                if (!message) {
                    if (this.genericFeedbackSource === source) {
                        this.pauseGenericFeedbackDismissal();
                        this.genericFeedbackVisible = false;
                        this.genericFeedbackSource = null;
                        this.genericFeedbackTitle = '';
                    }
                    return;
                }
                if (source !== 'security' && this.genericFeedbackSource === 'security') this.clearSecurityContext();
                this.genericFeedbackSource = source;
                this.genericFeedbackTitle = '';
                this.genericFeedbackVisible = true;
                this.scheduleGenericFeedbackDismissal();
            },
            clearGenericFeedbackOnEdit() {
                this.clearSecurityContext();
                this.error = '';
                this.lastRetryFn = null;
            },
            syncSecurityCooldown() {
                if (this._securityCooldownTimer !== null) clearInterval(this._securityCooldownTimer);
                this._securityCooldownTimer = null;
                const tick = () => {
                    this.securityCooldownSeconds = window.PharmasisBotGuard?.cooldownSeconds?.() || 0;
                    if (this.securityCooldownSeconds <= 0 && this.securityBlockKind === 'rate_limit') this.clearSecurityContext();
                    else if (this.securityContextVisible) this.securityDisplaySeconds = this.securityCooldownSeconds;
                    if (this.securityCooldownSeconds <= 0 && this._securityCooldownTimer !== null) {
                        clearInterval(this._securityCooldownTimer);
                        this._securityCooldownTimer = null;
                    }
                };
                tick();
                if (this.securityCooldownSeconds > 0) this._securityCooldownTimer = setInterval(tick, 1000);
            },
            securityContextText() {
                // One flowing inline explanation, using the presentation snapshot
                // so the same localized statement can fade out after logical reset.
                const reason = this.securityDisplayReason?.trim() || '';
                const wait = this.securityDisplaySeconds > 0
                    ? this.intakeLabel('fallback_rate_limit_wait', 'Try again in :seconds s.').replace(':seconds', String(this.securityDisplaySeconds))
                    : '';
                const safety = this.securityDisplaySafety?.trim() || '';
                const parts = [reason, wait, safety].filter(Boolean).map(text => text.replace(/[.!?。！？؟]+$/, ''));
                return parts.length ? parts.join('; ') + '.' : '';
            },
            clearSecurityContext() {
                this._securityNoticeGeneration++;
                if (this._securityRevealTimer !== null) clearTimeout(this._securityRevealTimer);
                this._securityRevealTimer = null;
                const wasVisible = this.securityContextVisible;
                this.securityContextVisible = false;
                // Keep only the presentation snapshot during its exit; all functional state clears immediately.
                if (this._securityDisplayClearTimer !== null) clearTimeout(this._securityDisplayClearTimer);
                const clearDisplay = () => {
                    this._securityDisplayClearTimer = null;
                    if (!this.securityContextVisible) {
                        this.securityDisplayReason = '';
                        this.securityDisplaySafety = '';
                        this.securityDisplaySeconds = 0;
                    }
                };
                if (wasVisible || this.securityDisplayReason) this._securityDisplayClearTimer = setTimeout(clearDisplay, 180);
                else clearDisplay();
                this.securityToastMessage = '';
                if (this.genericFeedbackSource === 'security') this.updateGenericFeedback('security', '');
                this.securityBlockReason = '';
                this.securitySafetyNotice = '';
                this.securityBlockKind = null;
            },
            showVerificationFailure(data = {}, status = 0) {
                const guard = window.PharmasisBotGuard;
                this.syncSecurityCooldown();
                const notice = guard?.notice?.();
                const rateLimited = (status === 429 && !data.bot_challenge) || this.securityCooldownSeconds > 0 || notice?.kind === 'rate_limit';
                if (!rateLimited && !data.bot_challenge && notice?.security === false) {
                    this.clearSecurityContext();
                    this.error = notice.message || this.requestError({}, 0, 'route');
                    return;
                }
                this.clearSecurityContext();
                this.clearInputFeedback();
                this.error = '';
                this.securityBlockKind = rateLimited ? 'rate_limit' : 'verification';
                this.securityBlockReason = rateLimited
                    ? (notice?.kind === 'rate_limit' ? notice.title : data.error || data.message || this.intakeLabel('fallback_rate_limit_title', 'Requests temporarily limited'))
                    : notice?.message || data.error || data.message || guard?.fallback?.() || this.intakeLabel('fallback_security_title', 'Verification incomplete');
                this.securitySafetyNotice = notice?.safety || this.intakeLabel('fallback_security_safety','If this is an emergency, contact local emergency services without waiting for verification.');
                this.securityToastMessage = rateLimited && notice?.kind === 'rate_limit' ? notice.message || this.securityBlockReason : this.securityBlockReason;
                this.updateGenericFeedback('security', this.securityToastMessage);
                this.genericFeedbackTitle = notice?.title || this.intakeLabel('fallback_security_title','Verification incomplete');
            },
            captureSecuritySafety(data = {}, status = 0) {
                if (data.bot_challenge || data.emergency || status === 429) {
                    this.showVerificationFailure(data, status);
                    return true;
                }
                return false;
            },
            // Server request failures are displayed in the best known report/intake language.
            // Never convert a bot challenge or server rejection into an apparent clinical success.
            // A payment-required response is a terminal outcome for the current
            // operation. Do not present it as a validation error or offer a retry
            // that simply repeats the same exhausted request.
            handleQuotaDenial(data, status, stage) {
                if (status !== 402 || !['guest_trial_exhausted', 'quota_exhausted'].includes(data?.code)) return false;
                this.error = '';
                this.clearInputFeedback();
                this.reportPerspectiveError = '';
                this.lastRetryFn = null;
                this.stopProcessingTimer();
                this.screening = false;
                this.screeningStep = 0;
                this.screeningStageText = '';
                this.analyzing = false;
                this.replanning = false;
                this.transcribing = false;
                this.perspectiveSwitching = false;
                this.securityChecking = false;
                if (stage === 'route') {
                    this.phase = 'intake';
                    this._screeningAbort = null;
                } else if (stage === 'screen' && this.phase !== 'medicore') {
                    this.phase = 'intake';
                } else if (stage === 'conclude' || stage === 'replan') {
                    this.phase = 'questions';
                    this.persistDraft();
                }
                this.quotaNotice = {
                    guest: data.code === 'guest_trial_exhausted',
                    message: typeof data.error === 'string' ? data.error : '',
                    required: Number.isFinite(data.required_units) ? data.required_units : null,
                    available: Number.isFinite(data.available_units) ? data.available_units : null,
                };
                window.dispatchEvent(new Event('pharmasis:usage-updated'));
                this.$nextTick(() => {
                    const panel = document.getElementById?.(this.phase === 'result' ? 'mc-report-quota-notice' : 'mc-intake-quota-notice');
                    panel?.focus?.({preventScroll: true});
                    panel?.scrollIntoView?.({block: 'nearest'});
                });
                return true;
            },
            pauseInputFeedbackDismissal() {
                if (this._inputFeedbackTimer !== null) clearTimeout(this._inputFeedbackTimer);
                this._inputFeedbackTimer = null;
            },
            scheduleInputFeedbackDismissal() {
                this.pauseInputFeedbackDismissal();
                if (!this.inputFeedbackVisible) return;
                this._inputFeedbackTimer = setTimeout(() => {
                    this.inputFeedbackVisible = false;
                    this._inputFeedbackTimer = null;
                }, 5000);
            },
            clearInputFeedback() {
                this.pauseInputFeedbackDismissal();
                this.inputFeedbackVisible = false;
                this.inputFeedback = null;
            },
            // Scope clarification is an expected, uncharged outcome; it never
            // creates a report, retries automatically, or replaces a safety alert.
            handleInputFeedback(data, status, stage) {
                if (status !== 422 || !['input_clarification_required', 'input_out_of_scope'].includes(data?.code)) return false;
                this.error = '';
                this.clearSecurityContext();
                this.quotaNotice = null;
                this.reportPerspectiveError = '';
                this.lastRetryFn = null;
                this.stopProcessingTimer();
                this.screening = false;
                this.screeningStep = 0;
                this.screeningStageText = '';
                this.analyzing = false;
                this.replanning = false;
                this.perspectiveSwitching = false;
                this.securityChecking = false;
                if (stage === 'route') {
                    this.phase = 'intake';
                    this._screeningAbort = null;
                } else if (stage === 'screen' && this.phase !== 'medicore') {
                    this.phase = 'intake';
                } else if (stage === 'conclude' || stage === 'replan') {
                    this.phase = 'questions';
                    this.persistDraft();
                }
                this.clearInputFeedback();
                this.inputFeedback = {title:data.feedback_title, message:data.error, action:data.feedback_action};
                this.inputFeedbackVisible = true;
                this.scheduleInputFeedbackDismissal();
                return true;
            },
            requestError(data = {}, status = 0, stage = 'screen') {
                const dictionary = window.PharmasisI18n?.translations || {};
                const locale = [data?.resolved_lang, data?.lang, this.conversationLang, this.intakeLocale, window.PharmasisI18n?.getLanguage()]
                    .map(value => String(value || '').toLowerCase().replace('_','-').split('-')[0])
                    .find(code => dictionary[code]) || 'en';
                const L = (key, fallback) => dictionary[locale]?.[key] || dictionary.en?.[key] || fallback;
                const raw = typeof data.error === 'string' ? data.error : typeof data.message === 'string' ? data.message : '';
                // BotGuard sends localized emergency instructions and can include an explicit challenge.
                if ((status === 419 || status === 429 || data.bot_challenge) && raw) {
                    if (this.captureSecuritySafety(data, status)) return '';
                    return raw;
                }
                if (stage === 'replan') return L('report_error_replan','Could not refresh follow-up questions. Continuing with the current list.');
                if (status === 503 || data.error_code === 'ai_unavailable' || /AI service is temporarily unavailable/i.test(raw))
                    return L('report_error_ai_unavailable','The AI service is temporarily unavailable. Your information is preserved. Please try again shortly.');
                if (status === 0) return L('report_error_network','Connection interrupted. Your information is preserved. Please try again.');
                if (status === 422 || data.error_code === 'validation')
                    return L('report_error_validation','Please check the required information before trying again.');
                if (status >= 500 || data.error_code === 'unexpected')
                    return L('report_error_unexpected','The assessment could not be completed. Your information is preserved. Please try again.');
                return stage === 'conclude' ? L('report_error_conclude','Unable to complete the report. Your answers are preserved. Please try again.')
                    : L('report_error_prepare','Unable to prepare follow-up questions. Please try again.');
            },
            // Audit references only when an actual, traceable source is cited by a nonempty statement.
            reportEvidenceSources(ev) {
                if (!ev) return [];
                const claims = Array.isArray(ev.claims) ? ev.claims : [];
                const ids = new Set();
                for (const claim of claims) {
                    if (!claim || typeof claim.text !== 'string' || !claim.text.trim()) continue;
                    const associated = [...(Array.isArray(claim.supports) ? claim.supports : []), ...(Array.isArray(claim.contradicts) ? claim.contradicts : [])];
                    associated.forEach(ref => { if (ref?.source != null && String(ref.source).trim()) ids.add(String(ref.source).trim()); });
                }
                return (Array.isArray(ev.sources) ? ev.sources : []).filter(src => src &&
                    ids.has(String(src.id ?? '').trim()) && typeof src.title === 'string' && src.title.trim() &&
                    typeof src.url === 'string' && /^https:\/\/[^\s]+$/i.test(src.url.trim()));
            },
            reportEvidenceHasReferences(ev) {
                return this.reportEvidenceSources(ev).length > 0;
            },
            reportEvidenceNotice(ev) {
                const L = (key, fallback) => this.reportLabel(key, fallback);
                const claims = (Array.isArray(ev?.claims) ? ev.claims : []).filter(claim => typeof claim?.text === 'string' && claim.text.trim());
                const ids = new Set(this.reportEvidenceSources(ev).map(src => String(src.id).trim()));
                const supported = claim => claim.status === 'supported' &&
                    (Array.isArray(claim.supports) ? claim.supports : []).some(ref => ids.has(String(ref?.source ?? '').trim())) &&
                    !(Array.isArray(claim.contradicts) ? claim.contradicts : []).length &&
                    this.reportSafeGeneratedText(claim.text) === claim.text;
                const matches = claims.filter(supported).length;
                const conflicting = claims.some(claim => ['conflicting','contradicted'].includes(claim.status) &&
                    (Array.isArray(claim.contradicts) ? claim.contradicts : []).some(ref => ids.has(String(ref?.source ?? '').trim())));
                const critical = Number(ev?.summary?.critical_unsupported || 0) > 0 || claims.some(claim => !!claim.critical && !supported(claim));
                let notice;
                if (conflicting) notice = L('report_evidence_conflicting_notice','Some statements conflict with a source. Confirm them with a clinician or pharmacist before acting.');
                else if (!ids.size || !matches) notice = L('report_evidence_unchecked_notice','No matching source excerpts could be verified. Treat this information as preliminary.');
                else if (matches === claims.length && !critical && ev?.status === 'verified' && (Number(ev?.summary?.total || claims.length) === claims.length)) notice = L('report_evidence_matched_notice','Source excerpts match the assessed statements, but this is not medical verification. Read the original references.');
                else notice = L('report_evidence_limited_notice','Only some statements have matching source excerpts. Treat the rest as unverified.');
                if (critical) notice += ' ' + L('report_evidence_critical_notice','Safety-related statements remain unverified; review them with a clinician or pharmacist before acting.');
                return notice;
            },
            reportMedicationNotice() {
                return this.conclusion?.medication_safety?.notice || this.reportLabel('report_medication_safety_notice',
                    'Generated medication regimen details are withheld. This information is educational and must not be used to choose medicines or doses; confirm with a licensed clinician or pharmacist.');
            },
            // Legacy saved reports can contain AI-authored dosage or administration suggestions.
            // Mask actionable numeric dosage/frequency text while retaining user-reported input/history.
            reportSafeGeneratedText(value) {
                if (typeof value !== 'string') return value;
                const dose = /\p{Nd}+(?:[.,]\p{Nd}+)?\s*(?:mg|mcg|µg|μg|milligrams?|iu|international units?|毫克|微克|ミリグラム|밀리그램|ملغ|مغ|ميكروغرام|мг|мкг)(?![\p{L}\p{N}]|\s*\/\s*(?:dl|dL|l|L|litre|liter))/iu;
                const weakDose = /\p{Nd}+(?:[.,]\p{Nd}+)?\s*(?:g|ml|units?|tablets?|capsules?|克|毫升|錠|ミリリットル|밀리리터|مل|мл)(?![\p{L}\p{N}]|\s*\/\s*(?:dl|dL|l|L))/iu;
                const medication = /(?:\b(?:drug|medicine|medication|dose|dosage|tablet|capsule|pill|syrup|cream|ointment|obat|dosis|kapsul|sirup|krim|medicament|médicament|medicamento|medicação|medikament|arzneimittel)\b|用量|薬|药|剂量|복용량|약물|دواء|جرعة|лекарств|дозировк)/iu;
                const take = /(?:\b(?:take|administer|apply|consume|ingest|minum|konsumsi|gunakan|oles|toma|tomar|prendre|einnehmen|nehmen)\b|принимайте|принимать|服用|服药|投与|복용|تناول)/iu;
                const frequency = /(?:\b(?:daily|twice|thrice|every|per day|times a day|times daily|kali sehari|setiap hari|sehari|mal am|diario|cada día|cada dia|par jour|quotidien|täglich)\b|ч[ае]са|раз в день|每日|毎日|一日|하루|يوميا|يوميًا)/iu;
                return dose.test(value) || (weakDose.test(value) && (medication.test(value) || value.includes(':'))) || (take.test(value) && frequency.test(value) && medication.test(value))
                    ? this.reportMedicationNotice() : value;
            },
            reportPatientSubject(value) {
                const key = String(value || '').toLowerCase();
                if (key === 'self') return this.reportLabel('patient_rel_self', 'Myself');
                if (key === 'child') return this.reportLabel('patient_rel_child', 'Child');
                const labels = { parent:'Parent', spouse:'Spouse', relative:'Relative', patient:'Patient (someone else)', other:'Other person', unknown:'Unknown' };
                return labels[key] ? this.reportLabel('report_subject_' + key, labels[key]) : this.reportLabel('report_subject_unknown', 'Unknown');
            },
            clearReportErrors() {
                this.error = '';
                this.quotaNotice = null;
                this.clearInputFeedback();
                this.reportPerspectiveError = '';
                this.reportExportError = '';
                this.clearSecurityContext();
                this.lastRetryFn = null;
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
            _voiceStarting: false,
            _voiceStopping: false,
            _voiceGeneration: 0,
            _voiceBytes: 0,
            _voiceTooLarge: false,
            _voiceSubmissionId: null,
            _voiceUploadAbort: null,



            /* ── Report actions ── */
            copyFeedback: '',
            factsShareOpen: false,
            factsShareBusy: false,
            factsShareUrl: '',
            factsShareFile: null,
            factsShareError: '',
            factsShareStatus: '',
            factsShareVersion: 0,


            /* ── Drawer (drug detail) ── */
            drawerOpen: false,
            drawerTitle: '',
            drawerData: null,
            drawerDrugIndex: 0,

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

            get isDoctor() { return this.canViewClinical && (this.role || this.perspective) === 'doctor'; },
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
                const cat = this.recommendedFacilityCategory;
                const labels = {
                    emergency: 'Emergency signs detected. Hospitals with emergency services are prioritized.',
                    care: 'Prompt medical review is recommended. Nearby healthcare facilities are shown.',
                    dentist: 'The search highlights nearby dental care.',
                    laboratory: 'The search highlights nearby laboratories.',
                    pharmacy: 'The search highlights nearby pharmacies.',
                    all: 'Nearby healthcare facilities are shown by distance.',
                };
                const key = labels[cat] ? cat : 'all';
                return this.reportLabel('report_facility_' + key, labels[key]);
            },

            init() {
                try {
                    // Legacy privileged browser cache must not survive an account transition.
                    this.cleanLegacyReportCache();
                    // Migrate legacy ceksehat* localStorage keys to canonical medicheck* keys
                    const oldHistory = localStorage.getItem((window.pharmasisReportStorageKey?.('ceksehatHistory') || 'ceksehatHistory'));
                    if (oldHistory && !localStorage.getItem((window.pharmasisReportStorageKey?.('medicheckHistory') || 'medicheckHistory'))) {
                        localStorage.setItem((window.pharmasisReportStorageKey?.('medicheckHistory') || 'medicheckHistory'), oldHistory);
                        localStorage.removeItem((window.pharmasisReportStorageKey?.('ceksehatHistory') || 'ceksehatHistory'));
                    }
                    const oldCurrent = localStorage.getItem((window.pharmasisReportStorageKey?.('ceksehatCurrentResult') || 'ceksehatCurrentResult'));
                    if (oldCurrent && !localStorage.getItem((window.pharmasisReportStorageKey?.('medicheckCurrentResult') || 'medicheckCurrentResult'))) {
                        localStorage.setItem((window.pharmasisReportStorageKey?.('medicheckCurrentResult') || 'medicheckCurrentResult'), oldCurrent);
                        localStorage.removeItem((window.pharmasisReportStorageKey?.('ceksehatCurrentResult') || 'ceksehatCurrentResult'));
                    }

                    // Restore active in-progress session draft from sessionStorage first (survives refresh / accidental nav)
                    const draftRaw = sessionStorage.getItem((window.pharmasisReportStorageKey?.('medicheckActiveDraft') || 'medicheckActiveDraft'));
                    if (draftRaw) {
                        const draft = JSON.parse(draftRaw);
                        const draftAge = Date.now() - (draft.savedAtMs || 0);
                        if (draftAge < 2 * 60 * 60 * 1000 && draft.role !== 'doctor' && draft.perspective !== 'doctor' && !this.canViewClinical) {
                            // Explicit UI mode preference wins on idle intake, except an unfinished
                            // transcript requires its existing editable review before any clinical request.
                            this.activeTab = draft.voiceReviewPending ? 'text' : preferredInputMode();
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
                                this.error = this.reportLabel('report_error_interrupted','Your previous submission was interrupted. Your answers are preserved. You can continue.');
                            } else if (draft.phase && ['intake', 'questions', 'medicore', 'emergency', 'result'].includes(draft.phase)) {
                                this.phase = draft.phase;
                            }
                            if (this.phase === 'result') {
                                this.clearReportErrors();
                                this.scheduleKiosk();
                                this.$nextTick(() => setTimeout(() => this.scrollToResult('auto'), 100));
                            } else if (this.phase === 'emergency') {
                                this.focusEmergencyPanel('auto');
                            }
                        } else {
                            sessionStorage.removeItem((window.pharmasisReportStorageKey?.('medicheckActiveDraft') || 'medicheckActiveDraft'));
                        }
                    } else {
                        const stored = localStorage.getItem((window.pharmasisReportStorageKey?.('medicheckCurrentResult') || 'medicheckCurrentResult'));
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

                window.addEventListener('pharmasis:lookup-limited', (event) => {
                    if (this.phase === 'result' || this.phase === 'emergency' || this.quotaNotice || this.screening || this.analyzing || this.transcribing || this.securityChecking) return;
                    const seconds = Number(event.detail?.seconds) || 0;
                    this.lastRetryFn = null;
                    this.error = seconds > 0
                        ? this.intakeLabel('fallback_rate_limit_wait', 'Try again in :seconds s.').replace(':seconds', String(seconds))
                        : this.intakeLabel('report_error_prepare', 'Please try again shortly.');
                    this.genericFeedbackTitle = this.intakeLabel('search_button', 'Search');
                });
                this.$watch?.('medDraft.name', () => {
                    this._medSuggestionAbort?.abort();
                    this._medSuggestionAbort = null;
                    this.medSuggestions = [];
                });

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
                        this.clearReportErrors();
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
                if (!parsed || !parsed.result || parsed.result.role === 'doctor') return;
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
                this.clearReportErrors();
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
                if (this.canViewClinical || this.role === 'doctor' || this.perspective === 'doctor') return;
                try {
                    sessionStorage.setItem((window.pharmasisReportStorageKey?.('medicheckActiveDraft') || 'medicheckActiveDraft'), JSON.stringify({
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
                if (!this.quotaNotice && !this.inputFeedback && typeof this.lastRetryFn === 'function') {
                    if ((window.PharmasisBotGuard?.cooldownSeconds?.() || 0) > 0) {
                        this.showVerificationFailure();
                        return;
                    }
                    const fn = this.lastRetryFn;
                    this.clearSecurityContext();
                    this.error = '';
                    fn();
                }
            },

            setPatientRelation(rel) {
                this.patientContext.patient_relation = rel;
                this.persistDraft();
            },

            setPerspective(p) {
                const mode = p === 'doctor' && this.canViewClinical ? 'doctor' : 'patient';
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
                this._medSuggestionAbort?.abort();
                this._medSuggestionAbort = null;
                this.medSuggestions = [];
                const lookup = window.PharmasisDrugLookup;
                if (!lookup?.valid(q) || lookup.waitSeconds() > 0) return;
                this._medSuggestionAbort = new AbortController();
                const signal = this._medSuggestionAbort.signal;
                try {
                    const data = await lookup.request(q, signal);
                    if (!signal.aborted && this._medSuggestionAbort?.signal === signal && (this.medDraft.name || '').trim() === q) this.medSuggestions = data.slice(0, 6);
                } catch (_) {
                    if (!signal.aborted && this._medSuggestionAbort?.signal === signal) this.medSuggestions = [];
                } finally {
                    if (this._medSuggestionAbort?.signal === signal) this._medSuggestionAbort = null;
                }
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
                const generation = this._facilityPrefetchGeneration;
                const run = async () => {
                    try {
                        let point = this.prefetchedFacilities?.point ? { ...this.prefetchedFacilities.point } : null;
                        let fallbackNumber = this.prefetchedFacilities?.fallbackNumber || null;
                        let numberCountry = this.prefetchedFacilities?.numberCountry || null;

                        // Prefer an accurate device fix; a browser permission prompt is user-controlled.
                        // Ask once per assessment, not on every rerender/role switch.
                        if ((!point || point.source !== 'gps') && !this._facilityGpsAttempted && window.isSecureContext && navigator.geolocation) {
                            this._facilityGpsAttempted = true;
                            let permission = null;
                            try {
                                permission = navigator.permissions?.query
                                    ? (await navigator.permissions.query({ name: 'geolocation' })).state : null;
                            } catch (e) {}
                            if (permission !== 'denied') {
                                const position = await new Promise(resolve => {
                                    navigator.geolocation.getCurrentPosition(resolve, () => resolve(null),
                                        { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 });
                                });
                                if (position && Number.isFinite(position.coords.latitude) && Number.isFinite(position.coords.longitude) && Math.abs(position.coords.latitude) <= 90 && Math.abs(position.coords.longitude) <= 180) {
                                    const metres = Math.round(position.coords.accuracy || 0);
                                    point = {
                                        lat: position.coords.latitude.toFixed(5),
                                        lon: position.coords.longitude.toFixed(5),
                                        label: '',
                                        country: '',
                                        source: 'gps',
                                        accuracy_m: metres > 0 && metres <= 1000 ? metres : null,
                                        rough: metres > 1000 || !metres ? 'device' : null,
                                        km: Math.max(1, Math.ceil(metres / 1000)),
                                    };
                                }
                            }
                        }
                        if (generation !== this._facilityPrefetchGeneration) return null;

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
                            // Same-origin approximate fallback only. Do not mistake a private proxy IP for a visitor location.
                            const loc = locData.success && locData.location && !locData.location.ip_is_private ? locData.location : null;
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

                        if (!point || generation !== this._facilityPrefetchGeneration) return null;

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
                        if (generation !== this._facilityPrefetchGeneration) return null;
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

                        if (generation !== this._facilityPrefetchGeneration) return null;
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
                        if (generation === this._facilityPrefetchGeneration) this._facilityPrefetchPromise = null;
                    }
                };
                this._facilityPrefetchPromise = run();
                return this._facilityPrefetchPromise;
            },

            async startScreening(submissionId = null) {
                const prompt = (this.symptoms || '').trim();
                if (!prompt || this.screening || this.securityChecking || this.transcribing) return;
                this.clearSecurityContext();
                this.quotaNotice = null;
                this.clearInputFeedback();
                // Do not send any clinical form content before the risk preflight finishes.
                if (window.PharmasisBotGuard) {
                    this.securityChecking = true;
                    this.error = '';
                    const allowed = await window.PharmasisBotGuard.preflight(this.$refs.botguardInline);
                    this.securityChecking = false;
                    if (!allowed) {
                        this.showVerificationFailure();
                        this.lastRetryFn = () => this.startScreening();
                        return;
                    }
                    this.clearSecurityContext();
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
                let classification = null;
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
                    if (signal.aborted || this._screeningAbort?.signal !== signal) return;
                    if (routeRes.status === 409) {
                        this.stopProcessingTimer();
                        this.screening = false;
                        this.screeningStageText = '';
                        return;
                    }
                    if (routeRes.status === 429 || routeRes.status === 419) {
                        const errJson = await routeRes.json().catch(() => ({}));
                        if (routeRes.status === 429 && !errJson.bot_challenge) {
                            window.PharmasisBotGuard?.observeRateLimit?.(routeRes);
                            this.syncSecurityCooldown();
                        }
                        this.error = errJson.error || errJson.message || 'Please complete verification or refresh the page and retry.';
                        this.captureSecuritySafety(errJson, routeRes.status);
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
                            if (verified) {
                                this.error = this.intakeLabel('fallback_security_verified_message','Verification successful. Submit again to continue.');
                                this.genericFeedbackTitle = this.intakeLabel('fallback_security_verified_title','Verification successful');
                                this.clearSecurityContext();
                            } else {
                                this.showVerificationFailure();
                            }
                        }
                        return;
                    }
                    const routeJson = await routeRes.json().catch(() => ({}));
                    if (signal.aborted || this._screeningAbort?.signal !== signal) return;
                    if (this.handleQuotaDenial(routeJson, routeRes.status, 'route') || this.handleInputFeedback(routeJson, routeRes.status, 'route')) return;
                    const routeData = routeJson.data || routeJson;
                    if (routeData.resolved_lang) this.conversationLang = routeData.resolved_lang;
                    if (!routeRes.ok || routeJson.success === false || !['medi_facts', 'medi_check', 'medi_combo', 'emergency_alert'].includes(routeData.classification)) {
                        this.error = this.requestError(routeJson, routeRes.ok ? 503 : routeRes.status, 'route');
                        this.stopProcessingTimer();
                        this.screening = false;
                        this.screeningStageText = '';
                        return;
                    }
                    classification = routeData.classification;
                    this.clearSecurityContext();
                    this.mcData = routeData;
                    window.dispatchEvent(new Event('pharmasis:usage-updated'));
                    if (routeData.input_analysis) this.inputAnalysis = routeData.input_analysis;
                } catch (e) {
                    if (e.name === 'AbortError' || signal.aborted) return;
                    this.error = this.requestError({}, 0, 'route');
                    this.mcData = null;
                    this.stopProcessingTimer();
                    this.screening = false;
                    this.screeningStageText = '';
                    return;
                }
                if (signal.aborted) return;

                // ── Step 2: Route based on classification ────────────────────────
                if (classification === 'emergency_alert') {
                    this.prefetchNearbyFacilities('all');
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
                        doctor: this.canViewClinical ? { ...factsDossier, role: 'doctor', conclusion: { ...factsDossier.conclusion, mode: 'doctor' } } : null,
                    };
                    this.lastRetryFn = null;
                    this.showResultTranscript = false;
                    this.clearReportErrors();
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
                this.prefetchNearbyFacilities('all');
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
                    if (signal.aborted || this._screeningAbort?.signal !== signal) return;
                    if (res.status === 409) return;
                    const data = await res.json().catch(() => ({}));
                    if (signal.aborted || this._screeningAbort?.signal !== signal) return;
                    if (this.handleQuotaDenial(data, res.status, 'screen') || this.handleInputFeedback(data, res.status, 'screen')) return;
                    if (data.resolved_lang) {
                        this.conversationLang = data.resolved_lang;
                    }
                    if (data.triage?.category === 'emergency') {
                        this.showEmergency(data.triage, 'intake');
                    } else if (!res.ok || !data.success) {
                        this.error = this.requestError(data, res.status, 'screen');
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
                    this.error = this.requestError({}, 0, 'screen');
                    if (classification !== 'medi_combo') this.phase = 'intake';
                } finally {
                    if (this._screeningAbort?.signal === signal) {
                        this._screeningAbort = null;
                        this.stopProcessingTimer();
                        this.screening = false;
                        this.screeningStageText = '';
                        this.screeningStep = 0;
                    }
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
                this.quotaNotice = null;
                this.clearInputFeedback();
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
                this.clearReportErrors();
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
                this._facilityPrefetchGeneration++;
                this._facilityGpsAttempted = false;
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
                sessionStorage.removeItem((window.pharmasisReportStorageKey?.('medicheckActiveDraft') || 'medicheckActiveDraft'));
            },

            /* Cancel any active screening cycle (loading, questions, concluding) and reset to clean intake */
            cancelAndReset() {
                const editablePrompt = this.symptoms || this.firstPrompt || '';
                this.startFreshAssessment();
                this.adaptive = false;
                this.completedSteps = [];
                this.currentStep = 0;
                this.voiceRawTranscript = '';
                this.symptoms = editablePrompt;
                this.persistDraft();
                this.$nextTick(() => {
                    this.autoResizeTextarea?.();
                    this.$refs?.symptomTextarea?.focus({preventScroll:true});
                });
            },

            /* Start a clean new assessment for normal users WITHOUT reloading or wiping saved history */
            startFreshAssessment() {
                this.closeFactsShare();
                this.cancelKiosk();
                this.abortRecordingCleanly();
                this.resetMcPanel();
                this.result = null;
                this.conclusion = null;
                this.symptoms = '';
                this.firstPrompt = '';
                this.error = '';
                this.lastRetryFn = null;
                this.activeTab = preferredInputMode();
                this.perspective = 'patient';
                this.role = 'patient';
                this.showProfilePanel = false;
                this.showContextEditor = false;
                this.showResultTranscript = false;
                this.drawerOpen = false;
                this.drawerTitle = '';
                this.drawerData = null;
                this.drawerDrugIndex = 0;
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
                localStorage.removeItem((window.pharmasisReportStorageKey?.('medicheckCurrentResult') || 'medicheckCurrentResult'));
                localStorage.removeItem((window.pharmasisReportStorageKey?.('ceksehatCurrentResult') || 'ceksehatCurrentResult'));
                sessionStorage.removeItem((window.pharmasisReportStorageKey?.('medicheckActiveDraft') || 'medicheckActiveDraft'));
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
                    if (this.handleQuotaDenial(data, res.status, 'replan') || this.handleInputFeedback(data, res.status, 'replan')) return false;
                    if (!res.ok || !data.success) {
                        this.error = this.requestError(data, res.status, 'replan');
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
                    this.error = this.requestError({}, 0, 'replan');
                } finally {
                    if (this._replanAbort?.signal === replanSignal) this._replanAbort = null;
                }
                return true;
            },

            async nextQ() {
                if (this.replanning || this.analyzing) return;
                this.error = '';
                this.quotaNotice = null;
                this.clearInputFeedback();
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
                if (targetRole === 'doctor' && !this.canViewClinical) return;
                if (this.phase !== 'result' || this.perspectiveSwitching || this.analyzing || !this.result) return;
                if (targetRole === (this.role || this.perspective)) return;
                this.clearReportErrors();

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
                        lang: this.reportLocale(),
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
                    if (this.handleQuotaDenial(data, res.status, 'perspective') || this.handleInputFeedback(data, res.status, 'perspective')) return;
                    if (data.data?.conclusion?.triage?.category === 'emergency') {
                        this.showEmergency(data.data.conclusion.triage, 'result');
                        return;
                    }
                    if (res.ok && data.success && data.data?.conclusion && data.data.role === targetRole) {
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
                        this.reportPerspectiveError = this.reportLabel('report_perspective_error', 'Could not change the report view. Your current report is still available. Please try again.');
                    }
                } catch (e) {
                    if (e.name === 'AbortError' || perspSignal.aborted) return;
                    this.reportPerspectiveError = this.reportLabel('report_perspective_network_error', 'Connection interrupted while changing the report view. Your current report is still available.');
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
                const selectedRole = index === 0 && this.canViewClinical ? 'doctor' : 'patient';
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
                this.quotaNotice = null;
                this.clearInputFeedback();
                const subId = submissionId || this.newSubmissionId();
                const targetRole = this.canViewClinical && (this.role || this.perspective) === 'doctor' ? 'doctor' : 'patient';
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
                    if (concludeSignal.aborted || this._concludeAbort?.signal !== concludeSignal) return;
                    if (res.status === 409) {
                        this.stopProcessingTimer();
                        return;
                    }
                    const data = await res.json().catch(() => ({}));
                    if (concludeSignal.aborted || this._concludeAbort?.signal !== concludeSignal) return;
                    this.stopProcessingTimer();

                    if (this.handleQuotaDenial(data, res.status, 'conclude') || this.handleInputFeedback(data, res.status, 'conclude')) return;
                    if (data.data?.conclusion?.triage?.category === 'emergency') {
                        this.showEmergency(data.data.conclusion.triage, 'questions');
                        return;
                    }

                    if (!res.ok || !data.success) {
                        this.error = this.requestError(data, res.status, 'conclude');
                        this.phase = 'questions';
                        this.persistDraft();
                    } else {
                        // Mark all real steps completed on actual server response (zero artificial sleeps)
                        this.completedSteps = this.concludeSteps.map(s => s.id);
                        this.currentStep = this.concludeSteps.length;
                        this.result = data.data;
                        this.conclusion = data.data?.conclusion || null;
                        window.dispatchEvent(new Event('pharmasis:usage-updated'));
                        this.perspectiveCache[targetRole] = data.data;
                        this.lastRetryFn = null;
                        this.clearReportErrors();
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
                    if (e.name === 'AbortError' || concludeSignal.aborted) return; // user cancelled: silent exit
                    this.stopProcessingTimer();
                    this.error = this.requestError({}, 0, 'conclude');
                    this.phase = 'questions';
                    this.persistDraft();
                } finally {
                    if (this._concludeAbort?.signal === concludeSignal) {
                        this._concludeAbort = null;
                        this.stopProcessingTimer();
                        this.analyzing = false;
                    }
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
                if (this.screening || this.transcribing || this.securityChecking || this._voiceStarting || this._voiceStopping) return;
                if (this.recording) this.stopRecording(); else await this.startRecording();
            },
            async startRecording() {
                if (this.recording || this._voiceStarting || this._voiceStopping || this.transcribing || this.screening) return;
                this._voiceStarting = true;
                const generation = ++this._voiceGeneration;
                this.error = '';
                this.clearInputFeedback();
                let stream = null;
                try {
                    // Local microphone capture only. Verification is deferred until a recording
                    // is actually uploaded, so clicking Record does not itself invoke BotGuard.
                    stream = await navigator.mediaDevices.getUserMedia({audio:true});
                    if (generation !== this._voiceGeneration) {
                        stream.getTracks().forEach(t=>t.stop());
                        return;
                    }
                    this.audioChunks = [];
                    this._voiceBytes = 0;
                    this._voiceTooLarge = false;
                    this._voiceSubmissionId = this.newSubmissionId();
                    const mimeType = MediaRecorder.isTypeSupported('audio/webm;codecs=opus') ? 'audio/webm;codecs=opus'
                        : MediaRecorder.isTypeSupported('audio/webm') ? 'audio/webm' : 'audio/ogg';
                    const recorder = new MediaRecorder(stream, {mimeType});
                    this.mediaRecorder = recorder;
                    recorder.ondataavailable = e => {
                        if (generation !== this._voiceGeneration || this._voiceTooLarge || !e.data.size) return;
                        if (this._voiceBytes + e.data.size > 20 * 1024 * 1024) {
                            this._voiceTooLarge = true;
                            this.stopRecording();
                            return;
                        }
                        this._voiceBytes += e.data.size;
                        this.audioChunks.push(e.data);
                    };
                    recorder.onstop = () => {
                        stream.getTracks().forEach(t=>t.stop());
                        if (generation !== this._voiceGeneration) return;
                        this._voiceStopping = false;
                        this.recording = false;
                        this.stopWaveform();
                        if (this._voiceTooLarge) {
                            this.audioChunks = [];
                            this.error = this.intakeLabel('voice_recording_size_error','Recording is too large. Record a shorter description or type your symptoms.');
                            return;
                        }
                        this.transcribeAudio();
                    };
                    recorder.start(200);
                    this.recording = true;
                    this.startWaveform(stream);
                } catch (e) {
                    stream?.getTracks().forEach(t=>t.stop());
                    if (generation === this._voiceGeneration) this.error = this.intakeLabel('voice_microphone_denied','Microphone unavailable. Allow microphone access or type your symptoms.');
                } finally {
                    if (generation === this._voiceGeneration) this._voiceStarting = false;
                }
            },
            stopRecording() {
                if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
                    this._voiceStopping = true;
                    this.mediaRecorder.stop();
                }
                this.recording = false;
            },
            abortRecordingCleanly() {
                this._voiceGeneration++;
                this._voiceUploadAbort?.abort();
                this._voiceUploadAbort = null;
                this._voiceStarting = false;
                this._voiceStopping = false;
                this._voiceBytes = 0;
                this._voiceTooLarge = false;
                this._voiceSubmissionId = null;
                this.transcribing = false;
                this.securityChecking = false;
                if (this.mediaRecorder) {
                    try { this.mediaRecorder.onstop = null; } catch (e) {}
                    try {
                        if (this.mediaRecorder.state !== 'inactive') this.mediaRecorder.stop();
                    } catch (e) {}
                    try {
                        this.mediaRecorder.stream?.getTracks().forEach(t=>t.stop());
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
            /* Voice → text via Whisper. Verify before uploading any audio, and
               return the transcript for confirmation rather than auto-submitting it. */
            async transcribeAudio() {
                if (this.audioChunks.length === 0 || this.transcribing || this.screening || this.securityChecking) return;
                const generation = this._voiceGeneration;
                this.clearSecurityContext();
                this.quotaNotice = null;
                this.clearInputFeedback();
                this.transcribing = true;
                this.error = '';
                this.lastRetryFn = null;
                this._voiceUploadAbort = new AbortController();
                const signal = this._voiceUploadAbort.signal;
                const isCurrent = () => generation === this._voiceGeneration && !signal.aborted;
                const blob = new Blob(this.audioChunks, { type: this.mediaRecorder?.mimeType || 'audio/webm' });
                try {
                    if (!blob.size || blob.size > 20 * 1024 * 1024) {
                        this.error = this.intakeLabel('voice_recording_size_error','Record a shorter description or type your symptoms.');
                        return;
                    }
                    if (window.PharmasisBotGuard) {
                        this.securityChecking = true;
                        // Voice tab does not share the visible inline mount from text intake.
                        // Use the application's accessible modal only when the preflight requests it.
                        const allowed = await window.PharmasisBotGuard.preflight(null);
                        if (!isCurrent()) return;
                        this.securityChecking = false;
                        if (!allowed) {
                            this.showVerificationFailure();
                            this.lastRetryFn = () => this.transcribeAudio();
                            return;
                        }
                    }
                    this.clearSecurityContext();
                    this._voiceSubmissionId ||= this.newSubmissionId();
                    const body = new FormData();
                    body.append('audio', blob, 'recording.' + this.getAudioExt());
                    body.append('lang', 'auto');
                    const res = await fetch('/medicheck/transcribe', {
                        method:'POST',
                        headers:{
                            'X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]')?.content,
                            'Accept':'application/json',
                            'X-Idempotency-Key':'voice_' + this._voiceSubmissionId,
                        },
                        body, signal,
                    });
                    const data = await res.json().catch(()=>({}));
                    if (!isCurrent()) return;
                    if (this.handleQuotaDenial(data, res.status, 'transcribe') || this.handleInputFeedback(data, res.status, 'transcribe')) return;
                    if (res.status === 429 || res.status === 419) {
                        if (res.status === 429 && !data.bot_challenge) {
                            window.PharmasisBotGuard?.observeRateLimit?.(res);
                            this.syncSecurityCooldown();
                        }
                        this.captureSecuritySafety(data, res.status);
                        if (data.bot_challenge && window.PharmasisBotGuard) {
                            this.securityChecking = true;
                            const verified = await window.PharmasisBotGuard.verifyInline(data.bot_challenge, null);
                            if (!isCurrent()) return;
                            this.securityChecking = false;
                            if (verified) {
                                this.error = this.intakeLabel('fallback_security_verified_message','Verification successful. Submit again to continue.');
                                this.genericFeedbackTitle = this.intakeLabel('fallback_security_verified_title','Verification successful');
                                this.clearSecurityContext();
                            } else {
                                this.showVerificationFailure();
                            }
                        } else if (!this.securityBlockReason) {
                            this.error = this.requestError(data, res.status, 'route');
                        }
                        // The audio is not uploaded again automatically after verification.
                        this.lastRetryFn = () => this.transcribeAudio();
                        return;
                    }
                    if (res.ok && data.success === true && data.review_required === true && typeof data.text === 'string' && data.text.trim()) {
                        this.symptoms = data.text;
                        this.voiceRawTranscript = data.text;
                        this.voicePreview = data.preview || null;
                        this.voiceReviewPending = true;
                        this.activeTab = 'text';
                        this.audioChunks = [];
                        this._voiceBytes = 0;
                        this._voiceSubmissionId = null;
                        this.clearSecurityContext();
                        window.dispatchEvent(new Event('pharmasis:usage-updated'));
                        this.persistDraft();
                        this.$nextTick(() => {
                            this.autoResizeTextarea();
                            this.$refs.symptomTextarea?.focus();
                        });
                    } else {
                        this.error = typeof data.error === 'string' ? data.error : this.intakeLabel('voice_transcription_error','Unable to transcribe the recording. Please type your symptoms or try again.');
                        this.lastRetryFn = () => this.transcribeAudio();
                    }
                } catch (e) {
                    if (e.name === 'AbortError' || !isCurrent()) return;
                    this.error = this.intakeLabel('voice_transcription_error','Unable to transcribe the recording. Please type your symptoms or try again.');
                    this.lastRetryFn = () => this.transcribeAudio();
                } finally {
                    if (isCurrent()) {
                        this._voiceUploadAbort = null;
                        this.transcribing = false;
                        this.securityChecking = false;
                    }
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
                    return terms.some(t => (a && (a.includes(t) || t.includes(a))) || (b && (b.includes(t) || t.includes(b))));
                });
            },
            selectDrawerDrug(index) {
                const i = Number(index);
                const drugs = this.conclusion?.drugs || [];
                if (!Number.isInteger(i) || i < 0 || i >= drugs.length) return;
                this.openDrugDrawer(drugs[i], i);
            },
            openDrugDrawer(d, index) {
                if (!d) return;
                const drugs = this.conclusion?.drugs || [];
                this.drawerDrugIndex = Number.isInteger(index) && drugs[index] === d ? index : Math.max(0, drugs.indexOf(d));
                this.openDrawer(this.reportSafeGeneratedText(d.name || d.generic) || this.reportLabel('report_medication','Medicines'), {
                    mechanism: this.reportSafeGeneratedText(d.mechanism || ''),
                    how_to_take: '',
                    duration: '',
                    route: '',
                    contraindications: Array.isArray(d.contraindications) ? d.contraindications.map(value => this.reportSafeGeneratedText(value)) : [],
                    side_effects: Array.isArray(d.side_effects) ? d.side_effects.map(value => this.reportSafeGeneratedText(value)) : [],
                    interactions: this.drugInteractionsFor(d).map(item => ({...item, effect:this.reportSafeGeneratedText(item.effect), management:this.reportSafeGeneratedText(item.management)})),
                    reference_source: this.reportMedicationNotice(),
                    __drug: {
                        generic: this.reportSafeGeneratedText(d.generic || ''),
                        drug_class: this.reportSafeGeneratedText(d.drug_class || ''),
                        dosage: '',
                        db_found: !!d.db_found,
                        db_url: this.safeDrugReferenceUrl(d.db_url),
                    }
                });
            },
            safeDrugReferenceUrl(value) {
                if (!value) return '';
                try {
                    const url = new URL(String(value), window.location.origin);
                    if ((url.origin === window.location.origin && ['https:','http:'].includes(url.protocol)) || url.origin === 'https://pharmasis.biz.id') return url.href;
                } catch (e) {}
                return '';
            },
            openDrawer(title, data) { this.drawerTitle = title; this.drawerData = data; this.drawerOpen = true; },
            closeDrawer() { this.drawerOpen = false; },

            /* The result schema uses stable enum values. Localize them for the document language. */
            severityLabel(v) {
                const k = String(v || '').trim().toLowerCase();
                const normalized = ({ 'hindari': 'avoid', 'hati-hati': 'caution', 'pantau': 'monitor' })[k] || k;
                const labels = { avoid: 'Avoid', caution: 'Caution', monitor: 'Monitor' };
                return labels[normalized] ? this.reportLabel('report_severity_' + normalized, labels[normalized]) : (v || '');
            },
            likelihoodLabel(v) {
                const k = String(v || '').trim().toLowerCase();
                const normalized = ({ 'tinggi': 'high', 'sedang': 'moderate', 'rendah': 'low', 'medium': 'moderate' })[k] || k;
                const labels = { high: 'High', moderate: 'Moderate', low: 'Low' };
                return labels[normalized] ? this.reportLabel('report_likelihood_' + normalized, labels[normalized]) : (v || '');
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
                localStorage.removeItem((window.pharmasisReportStorageKey?.('medicheckCurrentResult') || 'medicheckCurrentResult'));
                localStorage.removeItem((window.pharmasisReportStorageKey?.('ceksehatCurrentResult') || 'ceksehatCurrentResult'));
                sessionStorage.removeItem((window.pharmasisReportStorageKey?.('medicheckActiveDraft') || 'medicheckActiveDraft'));
                window.location.reload();
            },
            clearKioskTimers() {
                if (this._kioskTick) { clearInterval(this._kioskTick); this._kioskTick = null; }
                if (this._kioskSnooze) { clearTimeout(this._kioskSnooze); this._kioskSnooze = null; }
                if (this._kioskAppear) { clearTimeout(this._kioskAppear); this._kioskAppear = null; }
            },
            cancelKiosk() { this.clearKioskTimers(); this.showKioskPopup = false; },

            cleanLegacyReportCache() {
                const clean = value => {
                    if (!value || typeof value !== 'object') return value;
                    if (Array.isArray(value)) return value.map(clean);
                    const result = {};
                    for (const [key, item] of Object.entries(value)) {
                        if (['clinician_mode','doctor_mode','differential','differential_diagnoses','clinical_summary','icd10','icd_10','recommended_workup','drug_regimen_considerations'].includes(key)) continue;
                        if (key === 'doctor' && item && typeof item === 'object') continue;
                        result[key] = clean(item);
                    }
                    return result;
                };
                for (const [storage, key] of [[localStorage,'medicheckHistory'],[localStorage,'ceksehatHistory'],[localStorage,'medicheckCurrentResult'],[localStorage,'ceksehatCurrentResult'],[sessionStorage,'medicheckActiveDraft']]) {
                    try {
                        const raw = storage.getItem(key);
                        if (!raw) continue;
                        const value = JSON.parse(raw);
                        const privileged = record => record?.role === 'doctor' || record?.perspective === 'doctor' || record?.result?.role === 'doctor';
                        if (Array.isArray(value)) storage.setItem(key, JSON.stringify(clean(value.filter(record => !privileged(record)))));
                        else if (privileged(value)) storage.removeItem(key);
                        else storage.setItem(key, JSON.stringify(clean(value)));
                    } catch (_) { /* A corrupt cache is never rendered as a report. */ }
                }
            },

            /* ══════════════ localStorage ══════════════ */
            saveToStorage() {
                if (!this.result || this.canViewClinical || this.result.role === 'doctor') return;
                try {
                    localStorage.setItem((window.pharmasisReportStorageKey?.('medicheckCurrentResult') || 'medicheckCurrentResult'), JSON.stringify({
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
                if (this.canViewClinical || resultData.role === 'doctor') return null;
                try {
                    let history = JSON.parse(localStorage.getItem((window.pharmasisReportStorageKey?.('medicheckHistory') || 'medicheckHistory')) || '[]');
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
                    localStorage.setItem((window.pharmasisReportStorageKey?.('medicheckHistory') || 'medicheckHistory'), JSON.stringify(history));
                    window.dispatchEvent(new CustomEvent('medicheck-history-updated'));
                    return rec.id;
                } catch (e) { return null; }
            },

            /* One semantic document shared by copy, native share and print.
               Export only the displayed report, never a hidden alternate perspective or location. */
            reportDocument() {
                const emergency = this.phase === 'emergency' && !!this.mcData;
                const factsOnly = this.phase === 'result' && this.dossierClassification === 'medi_facts' && !!this.factsData;
                const r = this.result || (factsOnly ? { role:this.role || this.perspective, classification:'medi_facts', symptoms:this.firstPrompt } : null);
                const c = this.conclusion || (factsOnly ? { evidence:this.factsData.evidence, quality:this.factsData.quality } : null);
                if (!emergency && (!r || !c)) return null;
                const L = (key, fallback) => this.reportLabel(key, fallback);
                const list = value => Array.isArray(value) ? value.filter(x => typeof x === 'string' && x.trim()) : (typeof value === 'string' && value.trim() ? [value] : []);
                const text = value => typeof value === 'string' || typeof value === 'number' ? String(value).trim() : '';
                const line = (name, value) => text(value) ? name + ': ' + text(value) : '';
                const rows = [];
                const section = (title, content, emphasis = false, generated = true, linkReferences = false) => {
                    const items = list(content).map(item => generated ? this.reportSafeGeneratedText(item) : item);
                    if (items.length) rows.push({ title, items: [...new Set(items)], emphasis, linkReferences });
                };
                const lang = this.reportLocale();
                const date = !emergency && r?.timestamp ? new Date(r.timestamp) : new Date();
                const dateString = (Number.isNaN(date.getTime()) ? new Date() : date).toLocaleString(lang);
                if (!emergency && r.role === 'doctor' && !this.canViewClinical) return null;
                const isDoctor = !emergency && r.role === 'doctor' && this.canViewClinical;
                const cls = emergency ? 'emergency_alert' : r.classification || this.dossierClassification;
                const type = emergency ? L('report_emergency_brief', 'Urgent care guidance') :
                    cls === 'medi_facts' ? L('report_facts_brief', 'Medical information summary') :
                    cls === 'medi_combo' ? L('mc_combo_badge', 'Facts + Screening') : 'MediCheck';
                const notice = cls === 'medi_facts' ? L('facts_educational_notice','AI-assisted educational information, not a diagnosis or prescription.') : L('report_document_notice', 'AI-assisted information for preparing a consultation. This is not a diagnosis, prescription or validated medical record. Always consult a licensed healthcare professional.');
                const clinicianNotice = isDoctor ? L('report_clinician_notice', 'For professional review. Verify independently against clinical findings, local guidelines, patient status and known allergies before making decisions.') : '';
                const product = cls === 'medi_check' ? 'MediCheck' : cls === 'medi_facts' ? 'MediFacts' : cls === 'medi_combo' ? 'MediCombo' : 'MediCore';
                const brand = 'Pharmasis ' + product;
                const heading = emergency ? type : cls === 'medi_facts' ? L('report_facts_brief','Medical information summary') : isDoctor ? L('result_report_clinical','Clinical Report') : L('result_report_health','Health Report');
                const title = brand + ' | ' + heading;
                const metadata = [line(L('report_type','Report type'), type), line(L('report_date','Date'), dateString)];
                const urgency = cls === 'medi_facts' ? null : this.reportUrgency();
                if (urgency) metadata.push(line(L('report_case_urgency','Case urgency (screening)'), urgency.label));
                const symptom = emergency ? this.firstPrompt || this.symptoms : r.symptoms || this.firstPrompt;
                if (emergency) {
                    const tri = this.mcData.triage;
                    const ea = this.mcData.emergency_alert || {};
                    section(L('report_urgency', 'Urgency and next steps'), tri ?
                        [tri.title, !tri.reviewed ? tri.labels?.unreviewed : '', tri.meaning, this.reportEmergencyContact() ? line(L('report_emergency_call_action','Call emergency services'), this.reportEmergencyContact().number + ' (' + this.reportEmergencyContact().country + ')') : L('report_emergency_local_action','Contact local emergency services or go to the nearest emergency department now. Do not wait for this app.'), ...list(tri.next_steps), ...list(tri.reasons), ...list(tri.missing), tri.watch_for, tri.labels?.not_diagnosis].filter(Boolean) :
                        [L('report_emergency_local_action','Contact local emergency services or go to the nearest emergency department now. Do not wait for this app.'), this.reportEmergencyContact() ? line(L('report_emergency_call_action','Call emergency services'), this.reportEmergencyContact().number + ' (' + this.reportEmergencyContact().country + ')') : '', this.stripEmojis(ea.title || this.cleanEmergencyTitle), this.stripEmojis(ea.message || this.cleanEmergencyMessage), ...list(ea.actions).map(value => this.stripEmojis(value))].filter(Boolean), true);
                    section(L('result_symptoms_described','Symptoms described'), text(symptom), false, false);
                    return { title, brand, heading, lang, metadata, rows, notice, clinicianNotice, evidenceNotice:'', isDoctor, urgency };
                }
                section(cls === 'medi_facts' ? L('facts_question','Your question') : L('result_symptoms_described','Symptoms described'), text(symptom), false, false);
                if (cls === 'medi_facts') {
                    const brief = this.factsBrief();
                    if (brief.answer) rows.push({kind:'facts_answer',title:L('facts_answer','The short answer'),name:brief.title,items:[brief.title,brief.answer],answer:brief.answer,emphasis:false});
                    if (brief.points.length) section(L('facts_key_points','Key facts'),brief.points.map((p,i)=>String(i+1).padStart(2,'0')+'. '+line(p.heading,p.content)),false,false);
                    if (brief.disclaimer) section(L('report_document_notice','Medical information limitations'),brief.disclaimer,true,false);
                }
                const tri = c.triage;
                if (tri) section(L('report_urgency', 'Urgency and next steps'),
                    [tri.title, !tri.reviewed ? tri.labels?.unreviewed : '', tri.meaning, ...list(tri.next_steps), ...list(tri.reasons), ...list(tri.missing), tri.watch_for, tri.labels?.not_diagnosis].filter(Boolean), true);
                const qr = c.quality;
                // Evidence limitations precede assessments and remain prominent in exported reports.
                const ev = c.evidence;
                const evidenceNotice = cls === 'medi_facts' ? this.factsEvidenceNotice() : this.reportEvidenceNotice(ev);
                const evidenceSources = cls === 'medi_facts' ? [] : this.reportEvidenceSources(ev);
                const evidenceCounts = ev?.summary ? [
                    ev.labels?.count ? (ev.summary.supported + ' / ' + ev.summary.total + ' ' + ev.labels.count) : '',
                    ev.summary.critical_unsupported > 0 && ev.labels?.critical_warning ? (ev.summary.critical_unsupported + ' ' + ev.labels.critical_warning) : '',
                    ev.checked_at && ev.labels?.checked_on ? line(ev.labels.checked_on, ev.checked_at) : '',
                ] : [];
                if (evidenceSources.length) section(L('report_evidence_title', 'Evidence and references'),
                    [...evidenceCounts, ev?.labels?.method].filter(Boolean), false);
                if (c.medication_safety?.notice && !isDoctor) section(L('report_medication','Medicines'), this.reportMedicationNotice(), true);
                const sourcesById = new Map(evidenceSources.map(item => [text(item.id), item]));
                const formattedSource = src => [
                    text(src.id) ? '[' + text(src.id) + ']' : '', text(src.title), text(src.publisher),
                    text(src.date) || ev?.labels?.no_date, text(src.url)
                ].filter(Boolean).join(' | ');
                const supportedClaims = [], otherClaims = [], matchedSourceIds = new Set(), otherSourceIds = new Set();
                if (sourcesById.size) {
                    for (const claim of (ev.claims || [])) {
                        const raw = text(claim.text);
                        const safe = this.reportSafeGeneratedText(raw);
                        const supportIds = (claim.supports || []).map(ref => text(ref.source)).filter(id => sourcesById.has(id));
                        const againstIds = (claim.contradicts || []).map(ref => text(ref.source)).filter(id => sourcesById.has(id));
                        const links = [...new Set([...supportIds,...againstIds])].map(id => '[' + id + ']').join(' ');
                        const traceable = supportIds.some(id => /^https:\/\//i.test(text(sourcesById.get(id)?.url)));
                        const status = claim.status === 'supported' && !traceable ? 'unchecked' : claim.status;
                        const label = ev.labels?.claim?.[status] || L('report_no_evidence','Evidence was not assessed or could not be retrieved. Treat this content as unverified.');
                        const detail = [label, claim.critical ? ev.labels?.critical : '', traceable ? ev.labels?.level?.[claim.level] : '', safe, links].filter(Boolean).join(' | ');
                        const match = status === 'supported' && traceable && againstIds.length === 0 && safe === raw;
                        if (match) {
                            supportedClaims.push(detail);
                            supportIds.forEach(id => matchedSourceIds.add(id));
                        } else {
                            otherClaims.push(detail);
                            [...supportIds,...againstIds].forEach(id => otherSourceIds.add(id));
                        }
                    }
                    section(L('report_matched_claims','Statements with matching source passages'), supportedClaims, false, false);
                    if (matchedSourceIds.size) section(ev.labels?.references || L('report_evidence_title','Evidence and references'),
                        [...matchedSourceIds].map(id => formattedSource(sourcesById.get(id))), false, false, true);
                }
                if (qr) {
                    const limits = [...(!isDoctor ? [qr.labels?.possibility, qr.labels?.recommendation] : []), ...list(qr.notices), ...list(qr.limits)].filter(Boolean);
                    section(qr.labels?.title || L('report_document_notice', 'Limitations'), limits);
                }
                if (isDoctor) {
                    section(L('result_summary_title','Clinical summary'), [text(c.clinical_summary), line(L('report_clinical_code','ICD-10 code (unverified)'), c.icd10)].filter(Boolean));
                    section(L('result_redflags_title','Red flags'), c.red_flags, true);
                    section(L('result_differential_title','Differential diagnoses'), (c.differential || []).map(d =>
                        [text(d.name), text(this.likelihoodLabel(d.likelihood)), text(d.rationale)].filter(Boolean).join(' | ')));
                    section(L('report_workup','Recommended clinical workup'), c.workup);
                    if (c.medication_safety?.notice || (c.drugs || []).length) {
                        section(L('result_regimen_title','Pharmacologic considerations'), [
                            this.reportMedicationNotice(),
                            ...(c.drugs || []).map((d,i) => {
                                const identity = [text(d.name), text(d.generic) !== text(d.name) ? text(d.generic) : ''].filter(Boolean).join(' · ');
                                return [(i+1) + '. ' + identity,
                                    d.db_found ? L('report_catalog_match','Catalog match — not clinically verified') : L('report_ai_reference','AI reference — unverified'),
                                    line(L('report_drug_class','Drug class'), d.drug_class),
                                    line(L('report_mechanism','Mechanism of action'), this.reportSafeGeneratedText(d.mechanism)),
                                    line(L('report_sideeffects','Side effects'), list(d.side_effects).map(value => this.reportSafeGeneratedText(value)).join('; ')),
                                    line(L('report_contraindications','Contraindications'), list(d.contraindications).map(value => this.reportSafeGeneratedText(value)).join('; '))
                                ].filter(Boolean).join('\n');
                            })
                        ], true);
                    }
                    section(L('result_interactions_title','Drug interactions'), (c.interactions || []).map(i => [
                        [text(i.drug_a), text(i.drug_b)].filter(Boolean).join(' + '), text(this.severityLabel(i.severity)),
                        text(i.effect), line(L('report_interaction_management','Management'), i.management)].filter(Boolean).join('\n')));
                    section(L('result_management_title','Management'), c.management);
                } else {
                    const possibleName = text(this.reportSafeGeneratedText(c.assumed_condition?.name));
                    const meaning = text(this.reportSafeGeneratedText(c.assumed_condition?.plain_explanation));
                    const summary = text(this.reportSafeGeneratedText(c.reassurance));
                    if (possibleName || meaning || summary) {
                        const meaningLabel = L('report_impression_meaning','What this may mean');
                        const items = [...new Set([possibleName, line(meaningLabel, meaning), summary !== meaning ? summary : ''].filter(Boolean))];
                        rows.push({title:L('result_likely_condition','Possible condition'),items,kind:'impression',
                            name:possibleName, meaning, meaningLabel, summary:summary !== meaning ? summary : '', emphasis:false, linkReferences:false});
                    }
                    section(L('result_seek_care_title','When to seek medical care'), c.when_to_seek_care, true);
                    section(L('result_should_see_title','Who to consult'), c.which_doctor);
                    section(L('result_selfcare_title','Self-care'), c.self_care);
                    section(L('result_lifestyle_title','Lifestyle adjustments'), c.lifestyle);
                    section(L('result_what_to_ask_title','Questions for your doctor'), c.what_to_ask_doctor);
                }

                const fd = this.factsData || r.facts_data || r.factsData || null;
                if (cls !== 'medi_facts' && fd?.medical_facts_payload) {
                    const fp = fd.medical_facts_payload;
                    section(L('report_facts_brief','Medical information summary'),
                        [fd.summary_title, fp.core_explanation, ...(fp.key_points || []).map(kp => line(text(kp.heading), kp.content)),
                            line(L('report_medication','Medicines'), list(fd.detected_entities?.medications).join('; ')),
                            line(L('result_symptoms_described','Symptoms described'), list(fd.detected_entities?.symptoms).join('; '))].filter(Boolean));
                }
                if (cls === 'medi_facts' && fd?.conclusions) {
                    if (isDoctor && fd.conclusions.clinician_mode) {
                        const cm = fd.conclusions.clinician_mode;
                        section(L('report_pathophysiology','Pathophysiology'), cm.pathophysiology);
                        section(L('report_related_differential','Related differential diagnoses'), (cm.differential_diagnoses || []).map(d =>
                            [d.disease, this.likelihoodLabel(d.likelihood), d.icd_10].map(text).filter(Boolean).join(' | ')));
                        section(L('report_workup','Recommended clinical workup'), cm.recommended_workup);
                        section(L('report_regimen_considerations','Pharmacologic considerations'), this.normalizedFactsDrugConsiderations, true);
                    } else if (!isDoctor && fd.conclusions.patient_mode) {
                        const pm = fd.conclusions.patient_mode;
                        if (text(pm.explanation) !== text(fd.medical_facts_payload?.core_explanation)) section(L('facts_more_context','Further context'), pm.explanation);
                        section(L('result_selfcare_title','Self-care'), pm.self_care_tips);
                        section(L('result_should_see_title','Who to consult'), pm.recommended_specialist);
                    }
                }
                if (sourcesById.size) {
                    section(L('report_other_claims','Other statements requiring confirmation'), otherClaims, true, false);
                    const remaining = [...sourcesById.keys()].filter(id => !matchedSourceIds.has(id) || otherSourceIds.has(id));
                    if (remaining.length) section(ev.labels?.references || L('report_evidence_title','Evidence and references'),
                        remaining.map(id => formattedSource(sourcesById.get(id))), false, false, true);
                }
                if (cls === 'medi_facts') {
                    const refs = this.factsSources();
                    if (refs.length) section(L('facts_share_sources','Matching source passages'),refs.map(src=>[text(src.title),text(src.publisher),text(src.date),text(src.url)].filter(Boolean).join(' | ')),false,false,true);
                }
                const context = r.patient_context;
                if (context && cls !== 'medi_facts') {
                    const identity = context.patient_identity?.subject;
                    const age = ['under_3_months','3_months_to_4','5_to_17','18_to_64','65_plus'].indexOf(context.patient_age_group);
                    const meds = (context.medications || []).map(m => [text(m.name), text(m.dose)].filter(Boolean).join(' ')).filter(Boolean);
                    const allergies = (context.allergies || []).map(item => [text(item.allergen || item.name), text(item.reaction)].filter(Boolean).join(' — ')).filter(Boolean);
                    section(L('report_patient_context','Patient information'), [
                        identity ? this.reportPatientSubject(identity) : '',
                        age >= 0 ? line(L('intake_patient_age','Patient age group'), L('age_' + age,'')) : '',
                        line(L('report_medication','Medicines'), meds.join('; ')),
                        line(L('report_allergy','Allergies'), context.allergies_status === 'none_known' ? L('report_allergy_none','No known allergies reported') : allergies.join('; ')),
                        line(L('intake_history_label','Relevant health history'), Array.isArray(context.conditions) ? list(context.conditions).join('; ') : context.conditions)
                    ].filter(Boolean), false, false);
                }
                if (cls !== 'medi_facts') section(L('report_transcript','Consultation transcript'), (r.qa || []).map(pair =>
                    [text(pair.question), text(pair.answer)].filter(Boolean).join('\n')), false, false);
                return { title, brand, heading, lang, metadata, rows, notice, clinicianNotice, evidenceNotice, isDoctor, urgency };
            },
            buildReport() {
                const doc = this.reportDocument();
                if (!doc) return '';
                return [doc.title, ...doc.metadata, '', ...[doc.notice, doc.clinicianNotice, doc.evidenceNotice].filter(Boolean),
                    ...doc.rows.flatMap((part, index) => ['', String(index + 1).padStart(2, '0') + '. ' + part.title,
                        ...part.items.map(item => item.trim())]),
                    '', this.reportLabel('report_reference','Generated by Pharmasis MediCore'), 'https://pharmasis.biz.id/'].filter(x => x !== null && x !== undefined).join('\n');
            },

            async writeReportClipboard(value) {
                if (navigator.clipboard?.writeText) {
                    try { await navigator.clipboard.writeText(value); return true; } catch (e) {}
                }
                const ta = document.createElement('textarea');
                ta.value = value; ta.style.position = 'fixed'; ta.style.opacity = '0';
                document.body.appendChild(ta);
                try {
                    ta.select();
                    return document.execCommand('copy');
                } catch (e) { return false; }
                finally { ta.remove(); }
            },
            async copyResult() {
                this.reportExportError = '';
                const value = this.buildReport();
                if (!value) return;
                if (await this.writeReportClipboard(value)) {
                    this.copyFeedback = this.reportLabel('report_copy_feedback','Report copied to clipboard.');
                    setTimeout(() => this.copyFeedback = '', 2000);
                } else this.reportExportError = this.reportLabel('report_export_failed','Report export failed. Please try again.');
            },
            async shareResult() {
                this.reportExportError = '';
                const report = this.reportDocument(), value = this.buildReport();
                if (!value || !report) return;
                // Only the user's button action invokes the native OS share sheet; no remote service.
                const shareData = { title: report.title, text: value, url: 'https://pharmasis.biz.id/' };
                if (navigator.share && (!navigator.canShare || navigator.canShare(shareData))) {
                    try { await navigator.share(shareData); return; }
                    catch (e) { if (e.name === 'AbortError') return; }
                }
                // Clipboard fallback, never claim content was actually shared.
                await this.copyResult();
            },

            _esc(value) {
                return String(value ?? '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
            },
            // Lay out actual A4 printable sheets before opening the print dialog.
            // Never clip medical information or send a third page. If the essential
            // report cannot fit legibly, keep the complete report available for copy.
            fitPdfPages(pdfDocument) {
                const source = pdfDocument.querySelector('.pdf-source');
                if (!source) return false;
                const header = source.querySelector('.document-header');
                const notice = source.querySelector('.notice');
                const footer = source.querySelector('.footer');
                const sections = Array.from(source.querySelectorAll('.section'));
                const status = pdfDocument.getElementById('pdf-status');
                const create = (tag, cls) => {
                    const el = pdfDocument.createElement(tag);
                    if (cls) el.className = cls;
                    return el;
                };
                const note = this.reportLabel('report_pdf_summary_note','Compact report. Full consultation responses remain available in the digital report and copy export.');
                const container = create('div','pdf-preview-pages');
                pdfDocument.body.appendChild(container);
                source.style.display = 'none';
                const tryLayout = (compact, omitTranscript) => {
                    container.replaceChildren();
                    const pages = [];
                    let current;
                    const newPage = () => {
                        if (pages.length >= 2) return false;
                        const sheet = create('main','paper pdf-sheet' + (compact ? ' pdf-compact' : '') + (pages.length ? ' pdf-continuation' : ''));
                        const content = create('div','pdf-content');
                        content.appendChild(header.cloneNode(true));
                        if (!pages.length) content.appendChild(notice.cloneNode(true));
                        const foot = footer.cloneNode(true);
                        if (omitTranscript) {
                            const n = create('p','pdf-summary-note');
                            n.textContent = note;
                            foot.firstElementChild.appendChild(n);
                        }
                        const pageNumber = create('span','pdf-page-number');
                        foot.appendChild(pageNumber);
                        sheet.append(content, foot);
                        container.appendChild(sheet);
                        current = { sheet, content, pageNumber };
                        pages.push(current);
                        return fits();
                    };
                    const fits = () => current.content.scrollHeight <= current.content.clientHeight &&
                        current.sheet.scrollHeight <= current.sheet.clientHeight + 1;
                    if (!newPage()) return false;
                    for (const section of sections) {
                        if (omitTranscript && section.dataset.transcript) continue;
                        const heading = section.querySelector('h2');
                        const items = Array.from(section.querySelectorAll('p'));
                        let block = null;
                        for (const item of items) {
                            const paragraph = item.cloneNode(true);
                            const startBlock = () => {
                                block = section.cloneNode(false);
                                block.append(heading.cloneNode(true), paragraph);
                                current.content.appendChild(block);
                            };
                            const first = !block;
                            if (first) startBlock(); else block.appendChild(paragraph);
                            if (!fits()) {
                                paragraph.remove();
                                if (first) block.remove();
                                if (!newPage()) return false;
                                startBlock();
                                if (!fits()) return false;
                            }
                        }
                    }
                    pages.forEach((page,index) => {
                        page.pageNumber.textContent = new Intl.NumberFormat(pdfDocument.documentElement.lang).format(index+1) + ' / ' + new Intl.NumberFormat(pdfDocument.documentElement.lang).format(pages.length);
                    });
                    if (pages.some(page => page.content.scrollHeight > page.content.clientHeight || page.sheet.scrollHeight > page.sheet.clientHeight + 1)) return false;
                    return true;
                };
                // Keep the full record when possible, and omit only the redundant
                // question/answer transcript when necessary. All safety sections,
                // clinical limits, sources and actual patient context remain.
                const ready = tryLayout(false,false) || tryLayout(true,false) ||
                    (sections.some(section => section.dataset.transcript) && (tryLayout(false,true) || tryLayout(true,true)));
                if (ready) {
                    pdfDocument.body.classList.add('pdf-ready');
                    return true;
                }
                container.remove();
                if (status) status.textContent = this.reportLabel('report_pdf_too_long','This report is too long for two readable pages without losing important information. Please use Copy report to retain the complete report.');
                return false;
            },
            savePdf() {
                this.reportExportError = '';
                const doc = this.reportDocument();
                if (!doc) return;
                const esc = value => this._esc(value);
                const logoUrl = esc(window.location.origin + '/images/icon.png');
                const accent = doc.isDoctor ? '#15464b' : '#227d80';
                const rtl = doc.lang === 'ar' ? 'rtl' : 'ltr';
                const printLabel = this.reportLabel('report_print_button','Print / Save PDF');
                const referenceLink = value => {
                    const match = String(value).match(/https:\/\/[^\s]+$/iu);
                    if (!match) return esc(value);
                    return esc(value.slice(0, match.index)) + '<a href="' + esc(match[0]) + '" rel="noopener noreferrer">' + esc(match[0]) + '</a>';
                };
                const transcriptTitle = this.reportLabel('report_transcript','Consultation transcript');
                const pharmacologyTitle = this.reportLabel('result_regimen_title','Pharmacologic considerations');
                const renderDrug = item => {
                    const lines = String(item).split('\n').filter(Boolean);
                    if (!/^\d+\. /.test(lines[0] || '')) return '<p>' + esc(item) + '</p>';
                    return '<p class="pdf-drug"><strong class="pdf-drug-name">' + esc(lines[0]) + '</strong>' +
                        lines.slice(1).map(line => {
                            const sep = line.indexOf(': ');
                            return '<span class="pdf-drug-point">' + (sep >= 0 ? '<b>' + esc(line.slice(0,sep+1)) + '</b> ' + esc(line.slice(sep+2)) : esc(line)) + '</span>';
                        }).join('') + '</p>';
                };
                const focalImpression = doc.rows.some(part => part.kind === 'impression' && part.name);
                const renderImpression = part => {
                    const status = doc.urgency && part.name ? '<span class="pdf-urgency-label ' + esc(doc.urgency.level) + '" aria-label="' +
                        esc(this.reportLabel('report_case_urgency','Case urgency (screening)') + ': ' + doc.urgency.label) + '">' + esc(doc.urgency.label) + '</span>' : '';
                    const guide = status ? '<span class="pdf-impression-guide"><strong>' + esc(this.reportLabel('report_urgency_guide','Urgency guide')) + '</strong><span class="pdf-impression-scale">' +
                        this.reportUrgencyScale().map(item => '<span class="pdf-guide-item ' + esc(item.level) + (item.level === doc.urgency.level ? ' current' : '') + '"><span class="pdf-guide-dot" aria-hidden="true"></span>' + esc(item.label) + '</span>').join('') +
                        '</span><span class="pdf-impression-scope">' + esc(this.reportLabel('report_urgency_scope','Urgency indicates how quickly to seek care, not a confirmed diagnosis.')) + '</span></span>' : '';
                    return '<p class="pdf-impression">' + guide +
                        (part.name ? '<span class="pdf-impression-heading"><strong class="pdf-impression-name">' + esc(part.name) + '</strong>' + status + '</span>' : '') +
                        (part.meaning ? '<span class="pdf-impression-meaning"><strong>' + esc(part.meaningLabel) + '</strong><span>' + esc(part.meaning) + '</span></span>' : '') +
                        (part.summary ? '<span class="pdf-impression-summary">' + esc(part.summary) + '</span>' : '') + '</p>';
                };
                const parts = doc.rows.map((part,index) => '<section class="section' + (part.emphasis ? ' caution' : '') + '"' + (part.title === transcriptTitle ? ' data-transcript="true"' : '') + '><h2><span class="section-index">' + String(index+1).padStart(2,'0') + '</span> ' + esc(part.title) + '</h2>' +
                    (part.kind === 'facts_answer' ? '<p class="pdf-facts-answer"><strong class="pdf-impression-name">' + esc(part.name) + '</strong><span>' + esc(part.answer) + '</span></p>' : part.kind === 'impression' ? renderImpression(part) : part.items.map(item => part.title === pharmacologyTitle && doc.isDoctor ? renderDrug(item) : '<p>' + (part.linkReferences ? referenceLink(item) : esc(item)) + '</p>').join('')) + '</section>').join('');
                const w = window.open('', '_blank');
                if (!w) {
                    this.reportExportError = this.reportLabel('report_export_blocked','Could not open the PDF window. Please allow the popup and try again.');
                    return;
                }
                try {
                    w.opener = null;
                    w.document.open();
                    w.document.write('<!doctype html><html lang="' + esc(doc.lang) + '" dir="' + rtl + '"><head><title>' + esc(doc.title) + '</title><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><style>' +
                        '@page{size:A4;margin:17mm 18mm 18mm}*{box-sizing:border-box}html{color:#20343b;background:#eef5f5}body{font:10.5pt/1.57 system-ui,-apple-system,"Segoe UI",Arial,sans-serif;margin:0;padding:20px;overflow-wrap:anywhere}.paper{max-width:210mm;margin:auto;padding:16mm 18mm;background:#fff;box-shadow:0 3px 22px #20373b14}.preview-toolbar{max-width:210mm;margin:0 auto 12px;display:flex;align-items:center;justify-content:space-between;gap:12px;color:#38565f;font-size:10pt}.preview-toolbar strong{font-weight:650}.preview-toolbar button{font:inherit;font-weight:650;background:' + accent + ';color:#fff;border:1px solid ' + accent + ';border-radius:6px;padding:10px 16px;cursor:pointer}.document-header{display:grid;grid-template-columns:1fr auto;align-items:end;gap:20px;border-bottom:1px solid #d2dce0;padding-bottom:18pt;margin-bottom:15pt}.brand{display:flex;align-items:center;gap:8px;margin-bottom:11pt;font-size:10pt;font-weight:700;color:' + accent + '}.brand-mark{position:relative;width:46px;height:46px;overflow:hidden;flex:none;direction:ltr}.brand-mark img{position:absolute;width:95.2px;height:67.4px;max-width:none;object-fit:fill;left:-24.7px;top:-8px}h1{font-size:26pt;line-height:1.13;font-weight:680;margin:0;letter-spacing:-.035em;color:#193039}.meta{font-size:9pt;line-height:1.55;color:#52666b;text-align:end;margin:0}.notice{font-size:10pt;font-weight:560;border:1px solid #d4dce0;background:#f7f9fa;padding:10pt 12pt;margin:12pt 0 17pt}.notice p{margin:0;white-space:pre-line}.notice p+p{margin-top:6pt}.section{margin:17pt 0;border-top:1px solid #e0e7e9;padding-top:10pt}.section h2{display:flex;align-items:baseline;gap:8px;font-size:12.5pt;line-height:1.35;margin:0 0 6pt;color:' + accent + ';font-weight:680;break-after:avoid-page;page-break-after:avoid}.section-index{font-size:9pt;font-variant-numeric:tabular-nums;letter-spacing:.05em;color:#62777d;flex:none}.section p{white-space:pre-line;margin:6pt 0;orphans:3;widows:3}.section.caution p{font-weight:560}.section a{color:' + accent + ';text-decoration:underline;overflow-wrap:anywhere}.footer{border-top:1px solid #d2dce0;margin-top:20pt;padding-top:9pt;font-size:9pt;color:#52666b;display:flex;justify-content:space-between;gap:12px}.footer a{color:' + accent + ';white-space:nowrap}@media(max-width:650px){.paper{padding:18px}.document-header{grid-template-columns:1fr}.meta{text-align:start}.footer{flex-wrap:wrap}body{padding:10px}}@media print{html,body{background:#fff}body{padding:0}.paper{padding:0;max-width:none;box-shadow:none;margin:0}.no-print{display:none!important}.notice{background:#fff}.document-header{grid-template-columns:1fr auto}}@page{size:A4;margin:12mm}.paper{font-size:10pt;line-height:1.38;box-sizing:border-box}.paper.pdf-sheet{width:186mm;max-width:none;height:272mm;padding:0;display:flex;flex-direction:column;margin:0 auto 16px;overflow:visible}.pdf-sheet .pdf-content{flex:1 1 0;min-height:0;overflow:visible;padding:0 0 2mm}.pdf-sheet .document-header{gap:10px;padding-bottom:7pt;margin-bottom:8pt}.pdf-sheet .brand{margin-bottom:4pt}.pdf-sheet h1{font-size:21pt}.pdf-sheet .notice{font-size:9.5pt;padding:6pt 8pt;margin:6pt 0 8pt;line-height:1.35}.pdf-sheet .notice p+p{margin-top:3pt}.pdf-sheet .section{margin:7pt 0 0;padding-top:5pt}.pdf-sheet .section h2{font-size:11pt;margin:0 0 3pt;line-height:1.3}.pdf-sheet .section p{margin:3pt 0;line-height:1.38}.pdf-sheet .footer{flex:none;margin-top:4pt;padding-top:5pt;font-size:8.5pt;line-height:1.25}.pdf-sheet .pdf-summary-note{font-size:9pt;color:#52666b;margin:4pt 0;line-height:1.3}.pdf-sheet.pdf-compact{font-size:9pt;line-height:1.27}.pdf-sheet.pdf-compact .section{margin-top:5pt;padding-top:3pt}.pdf-sheet.pdf-compact .section p{margin:2pt 0;line-height:1.27}.pdf-sheet.pdf-compact .section h2{font-size:10.5pt;margin-bottom:2pt}.pdf-sheet.pdf-compact .notice{font-size:9pt;line-height:1.25}.pdf-sheet .pdf-page-number{font-variant-numeric:tabular-nums;white-space:nowrap}.pdf-sheet .document-header{grid-template-columns:1fr auto}.pdf-sheet .meta{text-align:end}.pdf-sheet .footer{flex-wrap:nowrap}.pdf-sheet .pdf-content,.pdf-sheet .footer{overflow-wrap:anywhere}.pdf-sheet .pdf-footer-copy{min-width:0}.pdf-sheet .pdf-footer-copy a{white-space:nowrap}.pdf-sheet.pdf-continuation .document-header{padding-bottom:4pt;margin-bottom:6pt}.pdf-sheet.pdf-continuation h1{font-size:15pt}.pdf-sheet.pdf-continuation .brand-mark{display:none}.pdf-sheet.pdf-continuation .brand{font-size:9pt;margin-bottom:2pt}.pdf-sheet .section{break-inside:auto}.pdf-sheet .section p{orphans:1;widows:1}.pdf-sheet .section-index{font-size:8pt}.pdf-sheet .pdf-summary-note{font-weight:550}.pdf-sheet .footer>span:first-child{min-width:0;flex:1 1 auto}.pdf-sheet .pdf-footer-copy>a{white-space:nowrap}.pdf-urgency{display:inline-block;font-weight:700;border:1px solid currentColor;padding:2pt 4pt;border-radius:3pt;margin-top:3pt}.pdf-urgency.routine{color:#245f49}.pdf-urgency.unknown{color:#79580a}.pdf-urgency.urgent{color:#a14213}.pdf-urgency.emergency{color:#a12738}.pdf-sheet .section .pdf-impression{white-space:normal;margin-block:4pt 5pt}.pdf-impression-heading{display:flex;flex-wrap:wrap;align-items:baseline;gap:3pt 10pt;margin:2pt 0 6pt}.pdf-facts-answer>strong,.pdf-facts-answer>span{display:block;margin-bottom:4pt}.pdf-facts-answer>span{font-size:11pt;line-height:1.45}.pdf-impression-name{font-size:17pt;font-weight:680;line-height:1.2;color:#193e43;overflow-wrap:anywhere}.pdf-urgency-label{font-size:10pt;font-weight:680;line-height:1.3;text-decoration:underline;text-underline-offset:3pt;text-decoration-thickness:1pt}.pdf-urgency-label.routine{color:#245f49}.pdf-urgency-label.unknown{color:#79580a}.pdf-urgency-label.urgent{color:#a14213}.pdf-urgency-label.emergency{color:#a12738}.pdf-impression-meaning,.pdf-impression-summary,.pdf-impression-scope{display:block;margin-top:4pt;white-space:pre-line}.pdf-impression-meaning strong{display:block;color:#315f60;font-size:10pt;margin-bottom:2pt}.pdf-impression-meaning>span{display:block;font-size:inherit}.pdf-impression-scope{font-size:8.5pt;color:#4b6268;line-height:1.35}.pdf-impression-guide{display:block;border-bottom:1px solid #e1e9e7;padding-bottom:4pt;margin-bottom:7pt;font-size:8.5pt;line-height:1.3}.pdf-impression-guide>strong{display:block;margin-bottom:2pt;font-size:9pt;color:#294c4c}.pdf-impression-scale{display:flex;flex-wrap:wrap;gap:3pt 10pt}.pdf-guide-item{display:inline-flex;align-items:center;gap:3pt;white-space:normal;font-weight:550}.pdf-guide-item.routine{color:#245f49}.pdf-guide-item.unknown{color:#79580a}.pdf-guide-item.urgent{color:#a14213}.pdf-guide-item.emergency{color:#a12738}.pdf-guide-item.current{font-weight:700;text-decoration:underline;text-underline-offset:2pt}.pdf-guide-dot{width:5pt;height:5pt;border-radius:50%;background:currentColor;flex:0 0 5pt}.pdf-impression-scope{margin-top:3pt}.pdf-compact .pdf-impression-name{font-size:15pt}.pdf-compact .pdf-impression-meaning strong{font-size:9.5pt}.pdf-sheet .section .pdf-drug{font-weight:400;padding:4pt 0;border-top:1px solid #e3ebe8;white-space:normal;line-height:1.35}.pdf-drug-name{font-size:10.5pt;color:#1c5953;display:block;margin-bottom:2pt}.pdf-drug-point{display:block;padding-inline-start:8pt;font-weight:400}.pdf-drug-point b{font-weight:650;color:#274841}.pdf-sheet .footer>a,.pdf-sheet .pdf-page-number{white-space:nowrap;flex:0 0 auto}.pdf-status{font-size:10pt;max-width:186mm;margin:8px auto 12px;color:#52666b}.preview-toolbar button:disabled{opacity:.55;cursor:default}@media screen{.paper.pdf-sheet{padding:0;box-shadow:0 0 0 12mm #fff,0 3px 50px 12mm #20373b14}.pdf-sheet .pdf-content,.pdf-sheet .footer{margin-inline:0}.pdf-sheet{background:#fff}.pdf-preview-pages{width:max-content;margin:0 auto;padding:12mm}.pdf-preview-pages .pdf-sheet{margin-bottom:28mm}.pdf-preview-pages .pdf-sheet:last-child{margin-bottom:0}}@media print{body{margin:0;padding:0}.pdf-preview-pages{width:auto;margin:0}.paper.pdf-sheet{width:186mm;height:272mm;margin:0;padding:0;box-shadow:none;outline:0;break-after:page;page-break-after:always;break-inside:avoid;page-break-inside:avoid}.paper.pdf-sheet:last-child{break-after:auto;page-break-after:auto}.pdf-source,.pdf-status,.no-print{display:none!important}body:not(.pdf-ready) .pdf-preview-pages{display:none!important}body:not(.pdf-ready) .pdf-status{display:block!important}}' +
                        '</style></head><body><div class="preview-toolbar no-print"><strong>' + esc(doc.brand) + '</strong><button type="button" id="report-print" disabled>' + esc(printLabel) + '</button></div><p class="pdf-status no-print" role="status" id="pdf-status"></p><main class="paper pdf-source"><header class="document-header"><div><div class="brand"><span class="brand-mark"><img src="' + logoUrl + '" alt="Pharmasis"></span><span>' + esc(doc.brand) + '</span></div><h1>' + esc(doc.heading) + '</h1></div><p class="meta">' + doc.metadata.map((item,i) => doc.urgency && i === doc.metadata.length-1 ? (focalImpression ? '' : '<span class="pdf-urgency ' + esc(doc.urgency.level) + '">' + esc(item) + '</span>') : esc(item)).filter(Boolean).join('<br>') + '</p></header><div class="notice">' + [doc.notice, doc.clinicianNotice, doc.evidenceNotice].filter(Boolean).map(value => '<p>' + esc(value) + '</p>').join('') + '</div>' + parts +
                        '<footer class="footer"><span class="pdf-footer-copy">' + esc(this.reportLabel('report_reference','Generated by Pharmasis MediCore')) + ' &nbsp; <a href="https://pharmasis.biz.id/">pharmasis.biz.id</a></span></footer></main></body></html>');
                    w.document.close();
                    w.focus();
                    const logo = w.document.querySelector('.brand-mark img');
                    const prepare = async () => {
                        if (w.closed) return;
                        try {
                            if (w.document.fonts?.ready) await w.document.fonts.ready;
                            if (w.closed) return;
                            const ready = this.fitPdfPages(w.document);
                            const button = w.document.getElementById('report-print');
                            if (!ready) return;
                            const print = () => { if (!w.closed && w.document.body.classList.contains('pdf-ready')) w.print(); };
                            if (button) { button.disabled = false; button.addEventListener('click', print); }
                            setTimeout(print,100);
                        } catch (e) {
                            const status = w.document.getElementById('pdf-status');
                            if (status) status.textContent = this.reportLabel('report_export_failed','Report export failed. Please try again.');
                        }
                    };
                    if (!logo || logo.complete) setTimeout(prepare,100);
                    else { logo.addEventListener('load',prepare,{once:true}); logo.addEventListener('error',prepare,{once:true}); }
                } catch (e) {
                    this.reportExportError = this.reportLabel('report_export_failed','Report export failed. Please try again.');
                }
            },

            /* ── cleanup ── */
            destroy() {
                this.closeFactsShare();
                this.cancelKiosk();
                this.stopWaveform();
                if (this._placeholderTick) clearTimeout(this._placeholderTick);
            }
        };
    }
</script>
