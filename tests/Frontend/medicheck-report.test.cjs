/* Synthetic frontend regression tests. Run: node --test tests/Frontend/medicheck-report.test.cjs
   Does not contact live services, use patient data, or launch the OS share/print dialog. */
const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const vm = require('node:vm');

const repo = path.resolve(__dirname, '../..');
const read = relative => fs.readFileSync(path.join(repo, relative), 'utf8');
const i18n = read('resources/views/partials/i18n-script.blade.php');
const start = i18n.indexOf('const PHARMASIS_TRANSLATIONS = ');
const translations = vm.runInNewContext(i18n.slice(start, i18n.indexOf('\n};', start) + 3) + '\nPHARMASIS_TRANSLATIONS;');
for (const source of ['resources/intake-ui-localized.json','resources/report-ui-localized.json']) {
    for (const [locale, labels] of Object.entries(JSON.parse(read(source)))) Object.assign(translations[locale],labels);
}
const blade = read('resources/views/partials/hero-medicheck-id-scripts.blade.php');
const js = blade.slice(blade.indexOf('<script>') + 8, blade.lastIndexOf('</script>')).replace(/\{\{[^{}]*\}\}/g,'5');

function setup(clinical = true, fakeTimers = null, preferenceStorage = null) {
    const calls = [], clipboard = [], shares = [], pdf = [];
    const mockWindow = {
        PharmasisReportAccess: { clinical, owner: clinical ? "synthetic-admin" : "guest" },
        PharmasisI18n: { translations, getLanguage: () => 'en', t: (key,fallback) => translations.en[key] || fallback },
        location: { origin:'http://localhost:8000', hostname:'localhost', search:'', pathname:'/' },
        isSecureContext: true, cookieConsentAccepted: () => false,
        dispatchEvent: (event) => { calls.push([event.type]); return true; },
        open: () => ({
            closed: false, focus(){}, print(){},
            document: { open(){},close(){},write(html){pdf.push(html);},getElementById(){return null;},querySelector(){return null;} },
        }),
    };
    const navigator = {
        clipboard: { async writeText(value) { clipboard.push(value); } },
        canShare: () => true, async share(value) { shares.push(value); },
        permissions: { async query(){ return {state:'prompt'}; } },
        geolocation: { getCurrentPosition(ok,fail,options) { calls.push(['GPS', options]); ok({coords:{latitude:0.12345,longitude:10.12345,accuracy:20}}); } },
    };
    let response = {ok:false,json:async()=>({error:'mock failure'})};
    const storage = {getItem:()=>null,setItem(){},removeItem(){}};
    const context = vm.createContext({
        localStorage:preferenceStorage || storage,sessionStorage:storage,
        window:mockWindow,navigator,document:{addEventListener(){},querySelector(){return {content:'synthetic'};}},
        setTimeout:fakeTimers?.set || (()=>0),clearTimeout:fakeTimers?.clear || (()=>{}),setInterval:fakeTimers?.interval || (()=>0),clearInterval:fakeTimers?.clearInterval || (()=>{}),URL,URLSearchParams,AbortController,FormData,Blob,Event,
        fetch: async (url,opts) => {
            calls.push([url,opts]);
            if (url === '/facilities/search') return {ok:true,json:async()=>({success:true,results:[]})};
            if (url === '/facilities/locate') return {ok:true,json:async()=>({success:true,location:{lat:0.4,lon:10.4,accuracy_km:25}})};
            return typeof response === "function" ? response(url,opts) : response;
        },
    });
    vm.runInContext(js,context);
    const model = vm.runInContext('mediCheckHeroId()',context);
    model.phase = 'result';
    model.$refs = {};
    model.persistDraft = () => {};
    model.pushNavState = () => {};
    model.scheduleKiosk = () => {};
    model.$nextTick = async () => {};
    model.cancelKiosk = () => {};
    model.autoResizeTextarea = () => {};
    model.scrollToEl = () => {};
    model.startProcessingTimer = () => {};
    model.stopProcessingTimer = () => {};
    model.buildQaPayload = () => [];
    model.collectTriageObject = () => ({});
    model.newSubmissionId = () => 'synthetic-only';
    model.result = {
        classification:'medi_check',role:'patient',lang:'id',timestamp:'2026-01-01T00:00:00Z',
        symptoms:'Contoh fiktif <script>alert(1)</script>',qa:[{question:'Pertanyaan contoh',answer:'Jawaban fiktif'}],
        patient_context:{patient_identity:{subject:'self'},allergies_status:'none_known',medications:[]},
    };
    model.conclusion = { assumed_condition:{name:'Contoh kondisi',plain_explanation:'Contoh penjelasan'},self_care:['Contoh tindakan'],
        when_to_seek_care:'Contoh kapan mencari bantuan', evidence:null };
    model.result.conclusion=model.conclusion;
    return {model, calls, navigator, clipboard, shares, pdf, mockWindow, setResponse:r=>{response=r;}};
}

test('all supported report locales override site locale and export contains translated notice plus canonical domain',() => {
    const {model} = setup();
    for (const locale of Object.keys(translations)) {
        model.result.lang=locale;
        const doc=model.reportDocument();
        const report=model.buildReport();
        assert.equal(doc.lang, locale);
        assert.ok(report.includes(translations[locale].result_report_health),locale);
        assert.ok(report.includes(translations[locale].report_document_notice),locale);
        assert.ok(report.includes(translations[locale].report_evidence_unchecked_notice),locale);
        assert.ok(report.includes('https://pharmasis.biz.id/'));
        assert.ok(!report.includes('https://pharmasis.id'));
        assert.ok(!report.includes('undefined'));
    }
});
test('patient and clinician exports do not mix perspectives; PDF escapes data, uses official brand crop and RTL',() => {
    const {model,pdf} = setup();
    model.conclusion.clinical_summary='hidden clinician section';
    assert.ok(!model.buildReport().includes('hidden clinician section'));
    model.result.lang='ar';model.savePdf();
    assert.match(pdf[0], /<html lang="ar" dir="rtl">/);
    assert.ok(pdf[0].includes('&lt;script&gt;'));
    assert.ok(!pdf[0].includes('<script>'));
    assert.ok(pdf[0].includes('left:-24.7px;top:-8px'));
    model.role='doctor';model.result.role='doctor';
    assert.ok(model.buildReport().includes('hidden clinician section'));
    assert.ok(model.buildReport().includes(translations.ar.report_clinician_notice));
    assert.ok(!model.buildReport().includes('Contoh tindakan'));
});
test('copy/share receive local document and native user-triggered share data', async () => {
    const {model,clipboard,shares}=setup();
    await model.copyResult();
    await model.shareResult();
    assert.ok(clipboard[0].includes(translations.id.report_document_notice));
    assert.equal(shares[0].url,'https://pharmasis.biz.id/');
    assert.equal(shares[0].text,clipboard[0]);
});
test('failed perspective switch preserves existing report and clears stale intake error; success replaces it', async () => {
    const {model,setResponse}=setup();
    model.error='stale global error';
    await model.switchPerspective('doctor');
    assert.equal(model.error,'');
    assert.equal(model.reportPerspectiveError,translations.id.report_perspective_error);
    assert.equal(model.result.role,'patient');
    setResponse({ok:true,json:async()=>({success:true,data:{role:'doctor',lang:'id',conclusion:{clinical_summary:'Catatan klinis fiktif'}}})});
    await model.switchPerspective('doctor');
    assert.equal(model.reportPerspectiveError,'');
    assert.equal(model.result.role,'doctor');
    assert.equal(model.conclusion.clinical_summary,'Catatan klinis fiktif');
});
test('GPS prompt is preferred and requests accurate fresh position; denied consent falls back to same-origin approximate location', async () => {
    let t=setup();let outcome=await t.model.prefetchNearbyFacilities();
    assert.equal(t.calls[0][0],'GPS');
    assert.equal(t.calls[0][1].enableHighAccuracy,true);
    assert.equal(t.calls[0][1].maximumAge,0);
    assert.equal(t.calls[1][0],'/facilities/search');
    assert.equal(outcome.point.source,'gps');
    assert.equal(outcome.point.accuracy_m,20);
    t=setup();t.navigator.permissions.query=async()=>({state:'denied'});
    outcome=await t.model.prefetchNearbyFacilities();
    assert.equal(t.calls[0][0],'/facilities/locate');
    assert.equal(t.calls[1][0],'/facilities/search');
    assert.equal(outcome.point.source,'ip');
    assert.equal(outcome.point.rough,'ip');
});
test('facts without conclusion still export educational content and emergency copy does not include stale normal report',()=>{
    const {model}=setup();
    model.result.classification='medi_facts';model.conclusion=null;
    model.factsData={medical_facts_payload:{core_explanation:'Contoh fakta fiktif'}};
    assert.ok(model.buildReport().includes('Contoh fakta fiktif'));
    model.phase='emergency';
    model.mcData={triage:{title:'Synthetic urgent flag',meaning:'Synthetic guidance',next_steps:['Test next step']}};
    assert.ok(model.buildReport().includes('Synthetic urgent flag'));
    assert.ok(!model.buildReport().includes('Contoh fakta fiktif'));
});

test('evidence focuses on traceable matching source passages while retaining unmatched and safety-critical claims, clickable PDF source links', () => {
    const {model,pdf}=setup();
    model.result.lang='en';
    model.conclusion.evidence={
        status:'partial',
        summary:{supported:2,total:4,critical_unsupported:1},
        checked_at:'2026-01-01',
        labels:{status:{partial:'Only some statements match sources; this is not medical validation.'},count:'statements have a matching source passage',critical_warning:'safety-related statement requires professional confirmation.',critical:'Safety-related',claim:{supported:'Matching passage found',unsupported:'Not verified',unchecked:'Not checked'},references:'References',method:'Automated source matching can be wrong.'},
        claims:[
            {text:'Unsupported synthetic clinical explanation.',status:'unsupported',critical:true,supports:[],contradicts:[]},
            {text:'Traceable synthetic clinical statement.',status:'supported',supports:[{source:'S1'}],contradicts:[]},
            {text:'Old synthetic dose instruction: take ExampleDrug 500 mg.',status:'supported',critical:true,supports:[{source:'S1'}],contradicts:[]},
            {text:'Synthetic statement with unavailable reference.',status:'supported',supports:[{source:'missing'}],contradicts:[]},
        ],
        sources:[{id:'S1',title:'Synthetic source only',publisher:'Example publisher',date:'2026-01-01',url:'https://example.com/reference'}],
    };
    const doc=model.reportDocument();
    const matched=doc.rows.find(x=>x.title===translations.en.report_matched_claims);
    const other=doc.rows.find(x=>x.title===translations.en.report_other_claims);
    assert.ok(matched.items.some(value=>value.includes('Traceable synthetic clinical statement')));
    assert.ok(!matched.items.some(value=>value.includes('Unavailable')||value.includes('Unsupported')||value.includes('500 mg')));
    assert.ok(other.items.some(value=>value.includes('Unsupported synthetic clinical explanation')));
    assert.ok(other.items.some(value=>value.includes('Not checked') && value.includes('unavailable reference')));
    assert.ok(other.items.some(value=>value.includes(translations.en.report_medication_safety_notice)));
    assert.ok(!model.buildReport().includes('500 mg'));
    assert.ok(model.buildReport().includes('1 safety-related statement requires professional confirmation.'));
    assert.ok(model.buildReport().indexOf('Traceable synthetic clinical statement') < model.buildReport().indexOf('Unsupported synthetic clinical explanation'));
    model.savePdf();
    assert.ok(pdf[0].includes('href="https://example.com/reference"'));
    assert.ok(!pdf[0].includes('border-inline-start:3px'));
    assert.ok(pdf[0].includes('border:1px solid #d4dce0'));
});

test('legacy generated medication regimen is withheld, but patient-reported history remains in the report', () => {
    const {model}=setup();
    model.result.lang='en';
    model.result.role='doctor';model.role='doctor';
    model.conclusion.drugs=[{name:'ExampleDrug',dose:'500 mg',frequency:'twice daily',duration:'five days',route:'oral',notes:'Take 500 mg for five days',generic:'Synthetic ingredient'}];
    model.result.patient_context.medications=[{name:'Patient-reported history',dose:'123 mg'}];
    const report=model.buildReport();
    assert.ok(report.includes('Synthetic ingredient'));
    assert.ok(report.includes(translations.en.report_medication_safety_notice));
    assert.ok(!report.includes('500 mg'));
    assert.ok(!report.includes('twice daily'));
    assert.ok(report.includes('123 mg'));
    model.openDrugDrawer(model.conclusion.drugs[0]);
    assert.equal(model.drawerData.__drug.dosage,'');
    assert.equal(model.drawerData.duration,'');
    assert.equal(model.drawerData.route,'');
    assert.equal(model.reportSafeGeneratedText('Drink 250 ml water if comfortable.'),'Drink 250 ml water if comfortable.');
    assert.equal(model.reportSafeGeneratedText('Take a 500 mg dose.'),translations.en.report_medication_safety_notice);
    assert.equal(model.reportSafeGeneratedText('Blood glucose 100 mg/dL was reported.'),'Blood glucose 100 mg/dL was reported.');
});

test('Indonesian AI unavailable error is localized during real synthetic intake and conclusion failure; security message stays intact', async () => {
    const {model,setResponse}=setup();
    model.phase='intake';
    model.intakeLocale='id';
    model.result=null;
    model.conclusion=null;
    model.symptoms='Keluhan contoh sintetis';
    model.prefetchNearbyFacilities=async()=>null;
    setResponse({ok:false,status:503,json:async()=>({error:'AI service is temporarily unavailable. Please try again in a moment.',resolved_lang:'id'})});
    await model.startScreening();
    assert.equal(model.error,translations.id.report_error_ai_unavailable);
    assert.equal(model.phase,'intake');
    assert.equal(model.screening,false);
    model.conversationLang='id';
    model.phase='questions';
    await model.runConclude();
    assert.equal(model.error,translations.id.report_error_ai_unavailable);
    assert.equal(model.phase,'questions');
    assert.equal(model.result,null);
    assert.equal(model.analyzing,false);
    assert.equal(model.requestError({error:'Pesan keamanan sintetis',bot_challenge:{mock:true}},429,'screen'),'');
    assert.equal(model.securityBlockReason,'Pesan keamanan sintetis');
    assert.equal(model.requestError({},0,'screen'),translations.id.report_error_network);
});

test('zero/unavailable evidence shows one concise limitation, not fake audit headings or orphaned source links', () => {
    const {model,pdf}=setup();
    model.result.lang='en';
    model.conclusion.evidence={
        status:'insufficient',
        summary:{supported:0,total:4,critical_unsupported:1},
        labels:{critical_warning:'safety-related statement requires confirmation.',count:'statements match sources'},
        claims:[{text:'Synthetic unsupported statement',status:'unsupported',critical:true,supports:[]}],
        sources:[{id:'S1',title:'Orphan source',url:'https://example.com/orphan'}],
    };
    const doc=model.reportDocument();
    assert.equal(model.reportEvidenceHasReferences(model.conclusion.evidence),false);
    assert.ok(doc.evidenceNotice.includes(translations.en.report_evidence_unchecked_notice));
    assert.ok(doc.evidenceNotice.includes(translations.en.report_evidence_critical_notice));
    assert.ok(!doc.evidenceNotice.includes('0 / 4'));
    const report=model.buildReport();
    assert.equal(report.split(translations.en.report_evidence_unchecked_notice).length,2);
    assert.ok(!report.includes(translations.en.report_matched_claims));
    assert.ok(!report.includes(translations.en.report_no_matched_claims));
    assert.ok(!report.includes(translations.en.report_other_claims));
    assert.ok(!report.includes('https://example.com/orphan'));
    model.savePdf();
    assert.ok(pdf[0].includes('class="paper pdf-source"'));
    assert.ok(pdf[0].includes('class="section-index"'));
    assert.ok(pdf[0].includes('class="preview-toolbar no-print"'));
    assert.ok(!pdf[0].includes('https://example.com/orphan'));
});

test('partial, conflicting and all-matched notices describe actual traceable source status without medical validation claims', () => {
    const {model}=setup();
    model.result.lang='en';
    const sources=[{id:'S1',title:'Synthetic source',publisher:'Example',url:'https://example.com/source'}];
    const matched={text:'Traceable fictional statement',status:'supported',supports:[{source:'S1'}],contradicts:[]};
    let ev={status:'verified',summary:{total:1,supported:1},claims:[matched],sources};
    assert.equal(model.reportEvidenceHasReferences(ev),true);
    assert.equal(model.reportEvidenceNotice(ev),translations.en.report_evidence_matched_notice);
    ev={status:'partial',summary:{total:2,supported:1,critical_unsupported:0},claims:[matched,{text:'Another unchecked statement',status:'unsupported',supports:[]}],sources};
    assert.equal(model.reportEvidenceNotice(ev),translations.en.report_evidence_limited_notice);
    model.conclusion.evidence=ev;
    assert.ok(model.buildReport().includes(translations.en.report_evidence_limited_notice));
    assert.ok(model.buildReport().includes('https://example.com/source'));
    ev={status:'conflicting',claims:[{text:'Synthetic disputed claim',status:'contradicted',supports:[],contradicts:[{source:'S1'}]}],sources};
    model.conclusion.evidence=ev;
    assert.equal(model.reportEvidenceNotice(ev),translations.en.report_evidence_conflicting_notice);
    assert.ok(!model.buildReport().includes(translations.en.report_matched_claims));
    assert.ok(!model.buildReport().includes(translations.en.report_no_matched_claims));
    assert.ok(model.buildReport().includes(translations.en.report_other_claims));
    ev={status:'verified',claims:[matched],sources:[{id:'S1',title:'',url:'https://example.com/source'}]};
    assert.equal(model.reportEvidenceHasReferences(ev),false);
    assert.equal(model.reportEvidenceNotice(ev),translations.en.report_evidence_unchecked_notice);
});

test('PDF compact export has a two-page gate, preserves the full transcript in copy, and localizes overflow', () => {
    const {model,pdf}=setup();
    model.savePdf();
    assert.ok(pdf[0].includes('data-transcript="true"'));
    assert.ok(pdf[0].includes('id="report-print" disabled'));
    assert.ok(pdf[0].includes('height:272mm'));
    assert.ok(model.buildReport().includes('Jawaban fiktif'));
    for (const [lang,labels] of Object.entries(translations)) {
        for (const key of ['report_pdf_summary_note','report_pdf_too_long']) {
            assert.ok(labels[key] && labels[key].trim(), lang+' / '+key);
        }
    }
});

test('clinical pharmacology supports switching multiple references and exports distinct structured points without a regimen', () => {
    const {model,pdf}=setup();
    model.result.lang='en';model.result.role='doctor';model.role='doctor';
    model.conclusion.drugs=[
        {name:'Example reference A',generic:'Example ingredient A',drug_class:'Synthetic class',mechanism:'Synthetic mechanism A',side_effects:['Example side effect A'],contraindications:['Example precaution A'],dose:'500 mg',db_found:true,db_url:'https://pharmasis.biz.id/drugs/1'},
        {name:'Example reference B',generic:'Example ingredient B',mechanism:'Synthetic mechanism B',side_effects:['Example side effect B'],contraindications:['Example precaution B'],dose:'400 mg',db_url:'javascript:alert(1)'}
    ];
    model.conclusion.interactions=[{drug_a:'Example reference A',drug_b:'Synthetic other',effect:'Synthetic interaction',severity:'caution'},{drug_a:'',drug_b:'Unrelated',effect:'Unrelated'}];
    model.openDrugDrawer(model.conclusion.drugs[0],0);
    assert.equal(model.drawerDrugIndex,0);
    assert.equal(model.drawerData.mechanism,'Synthetic mechanism A');
    assert.equal(model.drawerData.interactions.length,1);
    assert.equal(model.drawerData.__drug.db_url,'https://pharmasis.biz.id/drugs/1');
    model.selectDrawerDrug('1');
    assert.equal(model.drawerDrugIndex,1);
    assert.equal(model.drawerData.mechanism,'Synthetic mechanism B');
    assert.equal(model.drawerData.__drug.db_url,'');
    assert.equal(model.drawerData.interactions.length,0);
    model.selectDrawerDrug('999');
    assert.equal(model.drawerDrugIndex,1);
    const report=model.buildReport();
    assert.ok(report.includes('1. Example reference A'));
    assert.ok(report.includes('2. Example reference B'));
    assert.ok(report.includes('Example side effect B'));
    assert.ok(report.includes('Example precaution B'));
    assert.ok(!report.includes('500 mg') && !report.includes('400 mg'));
    model.savePdf();
    assert.equal((pdf[0].match(/class="pdf-drug"/g)||[]).length,2);
    assert.ok(pdf[0].includes('class="pdf-drug-point"'));
    assert.match(pdf[0], /class="pdf-footer-copy">Generated by Pharmasis MediCore &nbsp; <a href="https:\/\/pharmasis.biz.id\/">pharmasis.biz.id<\/a>/);
});

test('case urgency derives from actual triage, not diagnosis labels or missing/unreviewed low-risk assessments', () => {
    const {model,pdf}=setup();
    model.conclusion.assumed_condition.name='A mild fictional condition';
    model.conclusion.severity='low';
    assert.equal(model.reportUrgency().level,'unknown');
    const triage={category:'routine',reviewed:false,ruleset:'synthetic rules',missing:[]};
    model.conclusion.triage=triage;
    assert.equal(model.reportUrgency().level,'unknown');
    triage.reviewed=true;
    triage.missing=['missing history'];
    assert.equal(model.reportUrgency().level,'unknown');
    triage.missing=[];
    assert.equal(model.reportUrgency().level,'routine');
    triage.category='urgent';triage.reviewed=false;
    assert.equal(model.reportUrgency().level,'urgent');
    triage.category='emergency';
    assert.equal(model.reportUrgency().level,'emergency');
    for (const locale of Object.keys(translations)) {
        model.result.lang=locale;
        assert.equal(model.reportUrgencyScale().length,4);
        assert.equal(model.reportUrgency().label,translations[locale].report_urgency_emergency);
        assert.ok(model.buildReport().includes(translations[locale].report_case_urgency));
    }
    model.savePdf();
    assert.ok(pdf[0].includes('class="pdf-urgency-label emergency"'));
    model.phase='emergency';
    model.mcData={emergency_alert:{title:'Synthetic emergency'}};
    assert.equal(model.reportUrgency().level,'emergency');
    assert.ok(model.buildReport().includes('Synthetic emergency'));
});
test('emergency dial requires a country-associated number, never language or default guessing',()=>{
    const {model}=setup();
    model.phase='emergency';
    model.mcData={triage:{category:'emergency', number:'112'}};
    assert.equal(model.reportEmergencyContact(),null);
    model.mcData.triage.number_country='Example country';
    assert.equal(model.reportEmergencyContact().number,'112');
    model.prefetchedFacilities={fallbackNumber:'119',numberCountry:'Indonesia'};
    assert.equal(model.reportEmergencyContact().number,'119');
    model.prefetchedFacilities={fallbackNumber:'javascript:alert(1)',numberCountry:'Indonesia'};
    assert.equal(model.reportEmergencyContact().number,'112');
    model.mcData.triage.number_country=null;
    assert.equal(model.reportEmergencyContact(),null);
});

test('PDF emphasizes possible condition and meaning with a single inline urgency indicator', () => {
    const {model,pdf}=setup();
    model.result.lang='id';
    model.conclusion.assumed_condition={name:'Contoh kondisi fiktif <tag>',plain_explanation:'Penjelasan simulasi untuk tata letak.'};
    model.savePdf();
    assert.ok(pdf[0].includes('class="pdf-impression-name">Contoh kondisi fiktif &lt;tag&gt;'));
    assert.ok(pdf[0].includes('class="pdf-urgency-label unknown"'));
    assert.ok(pdf[0].indexOf('class="pdf-impression-guide"') < pdf[0].indexOf('class="pdf-impression-name"'));
    assert.ok(pdf[0].includes('<strong>Apa artinya</strong>'));
    assert.ok(pdf[0].includes('Penjelasan simulasi untuk tata letak.'));
    assert.ok(!pdf[0].includes('class="pdf-urgency unknown"'));
    assert.ok(model.buildReport().includes('Apa artinya: Penjelasan simulasi untuk tata letak.'));
});
test('MediFacts brief and image share exclude raw user input, patient details, hidden clinician content and unsupported references', () => {
    const {model,pdf}=setup();
    model.result.classification='medi_facts';model.result.role='patient';model.role='patient';
    model.result.symptoms='PRIVATE-QUESTION-SENTINEL';
    model.result.qa=[{question:'PRIVATE-HISTORY-SENTINEL',answer:'Private answer'}];
    model.result.patient_context={medications:[{name:'PRIVATE-MEDICATION-SENTINEL'}]};
    model.factsData={
        summary_title:'Synthetic medical reference',
        medical_facts_payload:{core_explanation:'A fictional educational answer.',key_points:[{heading:'Example fact',content:'Fictional supporting point.'},{heading:'Duplicate',content:'Fictional supporting point.'}]},
        conclusions:{clinician_mode:{pathophysiology:'HIDDEN-CLINICIAN-SENTINEL'}},
        evidence:{status:'partial',summary:{supported:1,total:2},claims:[
            {text:'Fictional supporting point.',status:'supported',supports:[{source:'S1'}],contradicts:[]},
            {text:'Unrelated or unsupported fact.',status:'unsupported',supports:[{source:'S2'}],contradicts:[]}
        ],sources:[{id:'S1',title:'Synthetic matching source',url:'https://example.com/matching'},{id:'S2',title:'Unsupported source',url:'https://example.com/unmatched'}]}
    };
    const share=model.factsShareData();
    assert.equal(share.points.length,0);
    assert.equal(share.sources.length,0);
    assert.ok(share.notice && share.evidenceNotice);
    assert.ok(!JSON.stringify(share).includes('PRIVATE-'));
    assert.ok(!JSON.stringify(share).includes('HIDDEN-CLINICIAN'));
    const doc=model.reportDocument();
    assert.equal(doc.rows[0].title,translations.id.facts_question);
    assert.equal(doc.rows[1].kind,'facts_answer');
    assert.ok(!model.buildReport().includes('PRIVATE-MEDICATION'));
    assert.ok(!model.buildReport().includes('PRIVATE-HISTORY'));
    model.savePdf();
    assert.ok(pdf[0].includes('class="pdf-facts-answer"'));
    model.result.role='doctor';model.role='doctor';
    assert.equal(model.factsShareData(),null);
});
test('MediFacts square share image includes just the complete answer and refuses an unsafe omission',()=>{
    const {model}=setup();
    model.result.classification='medi_facts';model.result.role='patient';model.role='patient';
    model.factsData={summary_title:'Synthetic topic',medical_facts_payload:{core_explanation:'Synthetic answer.',key_points:[
        {heading:'A',content:'First synthetic point.'},{heading:'B',content:'Second synthetic point.'},{heading:'C',content:'Critical synthetic warning.'}
    ]},evidence:{claims:[{text:'Critical synthetic warning.',critical:true,status:'unchecked'}]}};
    assert.equal(model.factsShareData(),null);
    model.factsData.evidence.claims=[];
    const data=model.factsShareData();
    assert.equal(data.points.length,0);
    assert.equal(data.answer,'Synthetic answer.');
    assert.ok(data.evidenceNotice);
    model.factsData.medical_facts_payload.core_explanation='x'.repeat(601);
    assert.equal(model.factsShareData(),null);
});
test('MediFacts native share passes only the exact PNG and icons open their own destinations',async()=>{
    const {model,navigator,shares,mockWindow}=setup();
    const file=new File([new Uint8Array([137,80,78,71,13,10,26,10])],'pharmasis-medifacts.png',{type:'image/png'});
    model.factsShareFile=file;model.factsShareUrl='blob:synthetic';
    let downloads=0;const destinations=[];model.downloadFactsShareImage=()=>{downloads++};mockWindow.open=url=>destinations.push(url);
    navigator.canShare=payload=>Object.keys(payload).join(',')==='files'&&payload.files[0]===file;
    await model.sendFactsShareImage();
    assert.equal(shares.length,1);
    assert.deepEqual(Object.keys(shares[0]),['files']);
    assert.equal(shares[0].files[0],file);
    assert.equal(shares[0].files[0].type,'image/png');
    for(const platform of ['whatsapp','instagram','x','threads','facebook','linkedin','telegram','pinterest','reddit','tiktok']) model.openFactsSharePlatform(platform);
    assert.equal(shares.length,1);
    assert.equal(downloads,10);assert.equal(new Set(destinations).size,10);
    assert.equal(destinations[0],'https://web.whatsapp.com/');
    assert.ok(destinations.every(url=>!url.includes('?text=')&&!url.includes('pharmasis.biz.id')));
    assert.equal(model.factsShareStatus,translations.id.facts_share_platform_status.replace('{platform}','TikTok'));
});
test('MediFacts never falls back to generated text, URL, or automatic sending when file share is unavailable or cancelled',async()=>{
    const {model,navigator,shares,mockWindow}=setup();model.factsShareFile=new File(['synthetic'],'pharmasis-medifacts.png',{type:'image/png'});model.factsShareUrl='blob:synthetic';
    let downloads=0;const destinations=[];model.downloadFactsShareImage=()=>{downloads++};mockWindow.open=(url)=>destinations.push(url);
    navigator.canShare=()=>false;
    await model.sendFactsShareImage();
    assert.equal(downloads,1);assert.equal(destinations.length,0);
    assert.equal(shares.length,0);
    assert.equal(model.factsShareStatus,translations.id.facts_share_file_fallback);
    navigator.canShare=()=>true;
    navigator.share=async()=>{throw Object.assign(new Error('cancelled'),{name:'AbortError'})};
    await model.sendFactsShareImage();assert.equal(downloads,1);assert.equal(destinations.length,0);
    navigator.share=async()=>{throw new Error('file not accepted')};
    await model.sendFactsShareImage();assert.equal(downloads,2);assert.equal(destinations.length,0);
    assert.equal(model.factsShareStatus,translations.id.facts_share_file_fallback);
});
test('every MediFacts image and share control inherits the answer locale, not site locale',()=>{
    const {model}=setup();
    const keys=['facts_share_preview','facts_share_privacy','facts_image_save','facts_image_share','facts_share_platforms','facts_share_platform_help','facts_share_platform_status','facts_share_file_fallback','facts_shared_from','facts_share_cta','facts_share_cannot_shorten','facts_image_too_long','report_export_failed','report_close_details','report_perspective_switching'];
    for (const [locale, labels] of Object.entries(translations)) {
        model.result.classification='medi_facts';model.result.role='patient';model.role='patient';model.result.lang=locale;
        model.factsData={summary_title:labels.report_facts_brief,medical_facts_payload:{core_explanation:labels.facts_share_excerpt,key_points:[]},evidence:null};
        const data=model.factsShareData();
        assert.equal(data.lang,locale);
        assert.equal(data.answer,labels.facts_share_excerpt);
        assert.equal(data.notice,labels.facts_share_notice);
        assert.equal(data.evidenceNotice,labels.facts_evidence_unchecked);
        for(const key of keys) {
            assert.ok(labels[key],locale+': '+key+' missing');
            assert.equal(model.reportLabel(key,'FALLBACK'),labels[key],locale+': '+key);
        }
    }
});
if (process.env.MEDIFACTS_IMAGE_LOCALE_FIXTURE) {
    const {model}=setup();const cases=[];
    for(const [locale,labels] of Object.entries(translations)){
        model.result.classification='medi_facts';model.result.role='patient';model.role='patient';model.result.lang=locale;
        model.factsData={summary_title:labels.report_facts_brief,medical_facts_payload:{core_explanation:labels.facts_share_excerpt,key_points:[]},evidence:null};
        cases.push({data:model.factsShareData(),labels});
    }
    const render=model.renderFactsShareImage.toString().replace(/^async renderFactsShareImage/,'async function renderFactsShareImage');
    const html='<!doctype html><meta charset="utf-8"><body><img id="mc-facts-share-emblem" hidden src="data:image/png;base64,'+fs.readFileSync(path.join(repo,'public/images/pharmasis-emblem-share.png')).toString('base64')+'"><script>(async()=>{const cases='+JSON.stringify(cases)+';const render='+render+';const results=[];const original=CanvasRenderingContext2D.prototype.fillText;let painted=[];CanvasRenderingContext2D.prototype.fillText=function(text,...rest){painted.push(text);return original.call(this,text,...rest)};for(const {data,labels} of cases){painted=[];const blob=await render.call({reportLabel:(k,f)=>labels[k]||f},data);if(!blob)throw Error(data.lang+": no image");const bytes=await blob.arrayBuffer();const view=new DataView(bytes);const expected=[data.title,data.answer,data.notice,data.evidenceNotice,labels.facts_shared_from,labels.facts_share_cta];const normalized=v=>v.replace(/\\s+/g,"");const all=normalized(painted.join(""));const missing=expected.filter(v=>!all.includes(normalized(v)));results.push({lang:data.lang,width:view.getUint32(16),height:view.getUint32(20),missing});}window.testLocales=results;})().catch(e=>window.testLocales={error:e.message});</script></body>';
    fs.writeFileSync(process.env.MEDIFACTS_IMAGE_LOCALE_FIXTURE,html);
}
if (process.env.MEDIFACTS_IMAGE_FIXTURE) {
    const {model}=setup();
    model.result.lang='id';model.result.classification='medi_facts';model.result.role='patient';model.role='patient';
    model.factsData={summary_title:'Mengapa tubuh membutuhkan istirahat?',medical_facts_payload:{
        core_explanation:'Contoh edukatif untuk pengujian desain. Ringkasan ini menunjukkan bagaimana penjelasan medis yang singkat dapat disajikan secara jelas.',
        key_points:[{heading:'Fakta pertama',content:'Contoh teks untuk menguji keterbacaan. Ini bukan hasil penilaian medis.'},{heading:'Fakta kedua',content:'Contoh penjelasan tambahan yang menunjukkan struktur visual dan jarak antarbagian.'}]
    },evidence:null};
    const data=model.factsShareData();
    const labels=JSON.stringify(translations.id);
    const render=model.renderFactsShareImage.toString().replace(/^async renderFactsShareImage/,'async function renderFactsShareImage');
    const html='<!doctype html><meta charset="utf-8"><style>body{margin:0;background:#f5faf8}img{width:540px;height:auto;display:block;margin:0 auto}</style><body><img id="mc-facts-share-emblem" hidden src="data:image/png;base64,'+fs.readFileSync(path.join(repo,'public/images/pharmasis-emblem-share.png')).toString('base64')+'"><img id="preview"><script>(async()=>{const data='+JSON.stringify(data)+';const blob=await ('+render+').call({reportLabel:(k,f)=>('+labels+')[k]||f},data);if(!blob)throw Error("Image too long");const reader=new FileReader();reader.onload=()=>{document.querySelector("#preview").src=reader.result;window.testPng=reader.result;};reader.readAsDataURL(blob);})().catch(e=>document.body.textContent=e.message);</script></body>';
    fs.writeFileSync(process.env.MEDIFACTS_IMAGE_FIXTURE,html);
}
// Optional synthetic browser fixtures: never use data from user sessions.
if (process.env.MEDICHECK_PDF_FIXTURES) {
    const dir = process.env.MEDICHECK_PDF_FIXTURES;
    fs.mkdirSync(dir,{recursive:true});
    for (const [name,lang,count,role] of [
        ['short','id',1,'patient'], ['long','en',15,'patient'],
        ['clinical','en',9,'doctor'], ['arabic','ar',8,'patient'],
        ['overflow','en',300,'patient']
    ]) {
        const {model,pdf}=setup();
        model.result.lang=lang;
        model.result.role=role;
        model.role=role;
        model.result.symptoms=lang==='ar'?'أعراض افتراضية للاختبار فقط.':'Synthetic symptom report only.';
        const sentences=lang==='ar'?'هذه عبارة اختبار افتراضية للتحقق من تنسيق التقرير فقط. لا تمثل نصيحة طبية.':'Synthetic placeholder assessment text used only to verify readable layout and section alignment. This is not actual clinical information.';
        const lines=Array.from({length:count},(_,i)=>String(i+1)+'. '+sentences);
        model.conclusion.self_care=lines;
        model.conclusion.lifestyle=lines.map(x=>x+' Example lifestyle section.');
        model.conclusion.when_to_seek_care=['SYNTHETIC SAFETY SENTINEL'];
        model.conclusion.clinical_summary=sentences;
        model.conclusion.red_flags=['SYNTHETIC SAFETY SENTINEL'];
        model.conclusion.workup=lines;
        model.conclusion.management=lines.map(x=>x+' Example management section.');
        if (name==='clinical') model.conclusion.drugs=[
            {name:'Example medicine A',generic:'Example ingredient A',drug_class:'Illustrative class A',mechanism:'Synthetic mechanism A',side_effects:['Synthetic side effect A'],contraindications:['Synthetic contraindication A'],db_found:true},
            {name:'Example medicine B',generic:'Example ingredient B',drug_class:'Illustrative class B',mechanism:'Synthetic mechanism B',side_effects:['Synthetic side effect B'],contraindications:['Synthetic contraindication B'],db_found:false}
        ];

        if(name==='long') model.result.qa=Array.from({length:35},(_,i)=>({question:'Synthetic question '+i,answer:sentences}));
        model.savePdf();
        const script=model.fitPdfPages.toString().replace(/^fitPdfPages/, 'function fitPdfPages');
        const labelMap=JSON.stringify(translations[lang]);
        const html=pdf[0].replace('</body>', '<script>('+script+').call({reportLabel:(k,f)=>('+labelMap+')[k]||f},document);</script></body>');
        fs.writeFileSync(path.join(dir,name+'.html'),html);
    }
}

test('intent route failures and invalid classifications never silently start screening', async () => {
    for (const response of [
        {ok:false,status:503,json:async()=>({error:'AI service is temporarily unavailable'})},
        {ok:true,status:200,json:async()=>({success:true,data:{classification:'error'}})},
        {ok:true,status:200,json:async()=>({success:true,data:{}})},
    ]) {
        const {model,calls,setResponse}=setup();
        model.phase='intake'; model.symptoms='Apa fungsi sistem imun manusia?';
        model.prefetchNearbyFacilities=()=>{throw new Error('Location should not be requested for unresolved intent');};
        setResponse(response);
        await model.startScreening();
        assert.equal(model.phase,'intake');
        assert.equal(model.screening,false);
        assert.ok(model.error);
        assert.ok(calls.some(([url])=>url==='/medicheck/route'));
        assert.ok(!calls.some(([url])=>url==='/medicheck/screen'));
    }
});

test('MediFacts result goes directly to report without clinical intake or location prefetch', async () => {
    const {model,calls,setResponse}=setup();
    model.phase='intake'; model.symptoms='Apa fungsi sistem imun manusia?';
    model.pushNavState=()=>{}; model.scheduleKiosk=()=>{}; model.scrollToResult=()=>{};
    model.prefetchNearbyFacilities=()=>{throw new Error('Facts should not acquire location');};
    setResponse({ok:true,status:200,json:async()=>({success:true,data:{
        classification:'medi_facts',resolved_lang:'id',medical_facts_payload:{core_explanation:'Sistem imun melindungi tubuh.'}
    }})});
    await model.startScreening();
    assert.equal(model.phase,'result');
    assert.equal(model.dossierClassification,'medi_facts');
    assert.ok(calls.some(([type])=>type==='pharmasis:usage-updated'));
    assert.ok(!calls.some(([url])=>url==='/medicheck/screen'));
});

test('cancel session leaves editable input, resets clinical context and aborts old requests', () => {
    const {model}=setup();
    for (const phase of ['intake','medicore','questions','concluding']) {
        model.phase=phase; model.symptoms='Original fictional prompt'; model.firstPrompt=model.symptoms;
        model.questions=[{id:'q1'}]; model.answers={q1:{chips:['test'],text:''}};
        model.patientContext.age='adult'; model.screening=true; model.analyzing=true;
        const ctrl = new AbortController(); model._screeningAbort=ctrl;
        model.cancelAndReset();
        assert.equal(model.phase,'intake');
        assert.equal(model.symptoms,'Original fictional prompt');
        assert.equal(model.questions.length,0);
        assert.equal(Object.keys(model.answers).length,0);
        assert.equal(model.patientContext.age,'');
        assert.equal(model.screening,false);
        assert.equal(model.analyzing,false);
        assert.equal(ctrl.signal.aborted,true);
        assert.equal(model.result,null);
    }
    const html=read('resources/views/partials/hero-medicheck-id.blade.php');
    assert.equal((html.match(/data-cancel-assessment/g)||[]).length,3);
    assert.ok(html.includes('text-red-700 transition-colors hover:bg-red-100'));
    for (const locale of Object.keys(translations)) assert.ok(translations[locale].assessment_cancel_session,locale);
});

test('cancel while route response is pending ignores the late response even if fetch resolves', async () => {
    const {model,calls,setResponse}=setup();
    model.phase='intake'; model.symptoms='Pertanyaan edukasi';
    let finish;
    setResponse({ok:true,status:200,json:()=>new Promise(resolve=>{finish=resolve;})});
    const pending=model.startScreening();
    while (!finish) await Promise.resolve();
    model.cancelAndReset();
    finish({success:true,data:{classification:'medi_check',resolved_lang:'id'}});
    await pending;
    assert.equal(model.phase,'intake');
    assert.ok(!calls.some(([url])=>url==='/medicheck/screen'));
    assert.equal(model.mcData,null);
});

test('patient cannot select, switch, restore, or export a clinician report', async () => {
    const {model,calls} = setup(false);
    model.setPerspective('doctor');
    assert.equal(model.role, 'patient');
    await model.switchPerspective('doctor');
    assert.equal(calls.length, 0);
    model.applyRestoredRecord({result:{role:'doctor', conclusion:{clinical_summary:'private'}}});
    assert.equal(model.result.role, 'patient');
    model.result.role = 'doctor';
    assert.equal(model.reportDocument(), null);
});


function quotaResponse(code='quota_exhausted') {
    return {ok:false,status:402,json:async()=>({code,error:'Synthetic exhausted allowance. Essential safety guidance remains available.',required_units:1,available_units:0})};
}
test('MediFacts quota denial halts loading, updates balance once, and disables generic retry', async () => {
    for (const code of ['guest_trial_exhausted','quota_exhausted']) {
        const {model,calls,setResponse}=setup(false);
        model.phase='intake'; model.symptoms='Fictional educational question';
        model.prefetchNearbyFacilities=()=>{throw new Error('No location for denied facts request');};
        setResponse(quotaResponse(code));
        await model.startScreening();
        assert.equal(model.phase,'intake');
        assert.equal(model.symptoms,'Fictional educational question');
        assert.equal(model.screening,false);
        assert.equal(model.screeningStageText,'');
        assert.equal(model.screeningStep,0);
        assert.equal(model._screeningAbort,null);
        assert.equal(model.error,'');
        assert.equal(model.quotaNotice.guest,code==='guest_trial_exhausted');
        assert.equal(model.quotaNotice.available,0);
        assert.equal(model.lastRetryFn,null);
        model.retryLastAction();
        assert.equal(calls.filter(([url])=>url==='/medicheck/route').length,1);
        assert.equal(calls.filter(([type])=>type==='pharmasis:usage-updated').length,1);
        assert.ok(!calls.some(([url])=>url==='/medicheck/screen'));
        // A new explicitly requested operation can still reach the backend for
        // cached facts or payment-independent emergency guidance.
        setResponse({ok:true,status:200,json:async()=>({success:true,data:{classification:'medi_facts',resolved_lang:'en',medical_facts_payload:{core_explanation:'Fictional cached answer'}}})});
        await model.startScreening();
        assert.equal(model.quotaNotice,null);
        assert.equal(model.phase,'result');
    }
});
test('MediCheck and MediCombo screen denial retain editable input without a generic error or repeated loader',async()=>{
    for(const classification of ['medi_check','medi_combo']) {
        const {model,calls,setResponse}=setup();
        model.phase='intake';model.symptoms='Fictional assessment';
        model.prefetchNearbyFacilities=()=>{};
        setResponse(url=>url==='/medicheck/route' ? {ok:true,status:200,json:async()=>({success:true,data:{classification,medical_facts_payload:{core_explanation:'Fictional brief'}}})}:quotaResponse());
        await model.startScreening();
        assert.equal(model.phase,classification==='medi_combo'?'medicore':'intake');
        assert.equal(model.screening,false);
        assert.equal(model.lastRetryFn,null);
        assert.equal(model.error,'');
        assert.equal(model.quotaNotice.available,0);
        model.retryLastAction();
        assert.equal(calls.filter(([url])=>url==='/medicheck/screen').length,1);
        if(classification==='medi_combo') assert.equal(model.factsData.medical_facts_payload.core_explanation,'Fictional brief');
    }
});
test('quota denied during MediCheck conclusion restores questions and preserves answers', async () => {
    const {model,calls,setResponse}=setup();
    model.phase='questions';
    model.questions=[{id:'test'}];model.answers={test:{chips:['fictional'],text:'keep draft'}};
    model.prefetchNearbyFacilities=()=>{};
    setResponse(quotaResponse());
    await model.runConclude();
    assert.equal(model.phase,'questions');
    assert.equal(model.analyzing,false);
    assert.equal(model.replanning,false);
    assert.equal(model.error,'');
    assert.equal(model.answers.test.text,'keep draft');
    assert.equal(model.lastRetryFn,null);
    assert.equal(model.quotaNotice.available,0);
    model.retryLastAction();
    assert.equal(calls.filter(([url])=>url==='/medicheck/conclude').length,1);
});
test('a quota denial for a new report perspective leaves the existing report intact',async()=>{
    const {model,setResponse}=setup();
    const previous=model.result;
    setResponse(quotaResponse());
    await model.switchPerspective('doctor');
    assert.equal(model.phase,'result');
    assert.equal(model.result,previous);
    assert.equal(model.perspectiveSwitching,false);
    assert.equal(model.reportPerspectiveError,'');
    assert.equal(model.quotaNotice.available,0);
});
test('quota is not inferred from generic rate-limit or validation responses',async()=>{
    const {model,setResponse}=setup();
    model.phase='intake';model.symptoms='Fictional input';
    setResponse({ok:false,status:422,json:async()=>({code:'quota_exhausted',error:'Malformed synthetic request'})});
    await model.startScreening();
    assert.equal(model.quotaNotice,null);
    assert.ok(model.error);
});
test('quota display has separate intake and report placements and cannot render along with loading',()=>{
    const view=read('resources/views/partials/hero-medicheck-id.blade.php');
    const notice=read('resources/views/partials/ai-quota-notice.blade.php');
    assert.match(view,/ai-quota-notice', \['quotaPlacement' => 'intake'\]/);
    assert.match(view,/ai-quota-notice', \['quotaPlacement' => 'report'\]/);
    assert.match(notice,/quotaNotice && !screening && !analyzing && !replanning && !securityChecking && !transcribing && !perspectiveSwitching/);
    assert.match(read('resources/views/partials/generic-feedback-notice.blade.php'),/!quotaNotice && !screening/);
    assert.match(notice,/route\('account.billing'\)/);
    assert.match(notice,/route\('register'\)/);
    assert.match(notice,/Instrument Serif/);
});

test('structured input feedback preserves the question, displays one free response and never retries automatically',async()=>{
    for (const code of ['input_clarification_required','input_out_of_scope']) {
        const {model,calls,setResponse}=setup(false);
        model.phase='intake';model.symptoms='Synthetic question';
        setResponse({ok:false,status:422,json:async()=>({code,error:'Add health context. No credit used.',feedback_title:'More detail needed',feedback_action:'Edit question'})});
        await model.startScreening();
        assert.equal(model.phase,'intake');
        assert.equal(model.symptoms,'Synthetic question');
        assert.equal(model.screening,false);
        assert.equal(model.error,'');
        assert.equal(model.quotaNotice,null);
        assert.equal(model.inputFeedback.message,'Add health context. No credit used.');
        assert.equal(model.inputFeedbackVisible,true);
        assert.equal(model.securityCooldownSeconds,0);
        assert.equal(model.securityBlockReason,'');
        assert.equal(model.securitySafetyNotice,'');
        assert.equal(model.lastRetryFn,null);
        model.retryLastAction();
        assert.equal(calls.filter(([url])=>url==='/medicheck/route').length,1);
        assert.ok(!calls.some(([url])=>url==='/medicheck/screen'));
        assert.ok(!calls.some(([type])=>type==='pharmasis:usage-updated'));
        model.symptoms='Synthetic valid medical question';
        setResponse({ok:true,status:200,json:async()=>({success:true,data:{classification:'medi_facts',resolved_lang:'en',medical_facts_payload:{core_explanation:'Fictional answer'}}})});
        await model.startScreening();
        assert.equal(model.inputFeedback,null);
        assert.equal(model.phase,'result');
        assert.equal(model.securityBlockReason,'');
        assert.equal(model.securitySafetyNotice,'');
        assert.equal(model.securityCooldownSeconds,0);
        assert.equal(calls.filter(([url])=>url==='/medicheck/route').length,2);
    }
});


test('input feedback animates and expires after five seconds, without clearing quota notices',async()=>{
    const timers=new Map();let id=0;
    const {model,setResponse}=setup(false,{set(fn,ms){let key=++id;timers.set(key,{fn,ms});return key;},clear(key){timers.delete(key);}});
    model.phase='intake';model.symptoms='Synthetic unclear prompt';
    const response={ok:false,status:422,json:async()=>({code:'input_clarification_required',error:'Not charged.',feedback_title:'More detail',feedback_action:'Edit'})};
    setResponse(response);
    await model.startScreening();
    assert.equal(model.inputFeedbackVisible,true);
    const expiry=model._inputFeedbackTimer;
    assert.equal(timers.get(expiry).ms,5000);
    await model.startScreening(); // new feedback must supersede the previous timer
    assert.equal(timers.has(expiry),false);
    const next=model._inputFeedbackTimer;
    assert.notEqual(next,expiry);
    model.pauseInputFeedbackDismissal();
    assert.equal(timers.has(next),false);
    model.scheduleInputFeedbackDismissal();
    const active=model._inputFeedbackTimer;
    timers.get(active).fn();
    assert.equal(model.inputFeedbackVisible,false);
    assert.equal(model.symptoms,'Synthetic unclear prompt');
    setResponse(quotaResponse());
    await model.startScreening();
    assert.equal(model.inputFeedback,null);
    assert.equal(model.inputFeedbackVisible,false);
    assert.equal(model._inputFeedbackTimer,null);
    assert.ok(model.quotaNotice);
    const markup=read('resources/views/partials/generic-feedback-notice.blade.php');
    assert.match(markup,/x-transition:enter=/);
    assert.match(markup,/prefers-reduced-motion/);
});

test('actual failed BotGuard preflight shows a toast then persistent contextual reason without overlap',async()=>{
    const timers=new Map();let id=0;
    const {model,calls,mockWindow}=setup(false,{set(fn,ms){let key=++id;timers.set(key,{fn,ms});return key;},clear(key){timers.delete(key);}});
    model.phase='intake';model.symptoms='Synthetic symptom';
    let checks=0;
    mockWindow.PharmasisBotGuard={
        preflight:async()=>{checks++;return false;},
        fallback:()=> 'Full legacy verification fallback',
        notice:()=>({title:'Verifikasi keamanan belum selesai',message:'Keluhan belum diproses. Selesaikan verifikasi, lalu kirim kembali.',safety:'Jika darurat, hubungi layanan darurat setempat.'}),
    };
    await model.startScreening();
    assert.equal(checks,1);
    assert.equal(model.securityChecking,false);
    assert.equal(model.screening,false);
    assert.equal(model.symptoms,'Synthetic symptom');
    assert.equal(model.securityBlockReason,'Keluhan belum diproses. Selesaikan verifikasi, lalu kirim kembali.');
    assert.equal(model.error,'');
    assert.equal(model.genericFeedbackVisible,true);
    assert.equal(model.securityContextVisible,false);
    assert.equal(model.securitySafetyNotice,'Jika darurat, hubungi layanan darurat setempat.');
    assert.equal(typeof model.lastRetryFn,'function');
    assert.equal(model.quotaNotice,null);
    assert.equal(model.inputFeedback,null);
    assert.ok(!calls.some(([url])=>url==='/medicheck/route'));
    const toastTimer=model._genericFeedbackTimer;
    assert.equal(timers.get(toastTimer).ms,5000);
    timers.get(toastTimer).fn();
    assert.equal(model.genericFeedbackVisible,false);
    assert.equal(model.securityContextVisible,false);
    assert.equal(timers.get(model._securityRevealTimer).ms,180);
    timers.get(model._securityRevealTimer).fn();
    assert.equal(model.securityContextVisible,true);
    assert.equal(model.securityBlockKind,'verification');
    assert.equal(model.securitySafetyNotice,'Jika darurat, hubungi layanan darurat setempat.');
    assert.equal(checks,1); // Never retries verification automatically.
    assert.ok(!calls.some(([url])=>url==='/medicheck/route'));
    model.clearGenericFeedbackOnEdit();
    assert.equal(model.error,'');
    assert.equal(model.lastRetryFn,null);
    const markup=read('resources/views/partials/generic-feedback-notice.blade.php');
    assert.match(markup,/x-transition:enter=/);
    assert.match(markup,/pauseGenericFeedbackDismissal/);
    assert.match(markup,/role="status"/);
});

test('generic server error expires without resubmission, and new warning replaces prior timer',async()=>{
    const timers=new Map();let id=0;
    const {model,calls,setResponse}=setup(false,{set(fn,ms){let key=++id;timers.set(key,{fn,ms});return key;},clear(key){timers.delete(key);}});
    model.phase='intake';model.symptoms='Synthetic input';
    setResponse({ok:false,status:503,json:async()=>({error:'AI service is temporarily unavailable'})});
    await model.startScreening();
    assert.equal(model.genericFeedbackVisible,true);
    assert.equal(model.screening,false);
    assert.ok(model.error);
    const old=model._genericFeedbackTimer;
    await model.startScreening();
    assert.equal(timers.has(old),false);
    const current=model._genericFeedbackTimer;
    assert.equal(timers.get(current).ms,5000);
    timers.get(current).fn();
    assert.equal(model.genericFeedbackVisible,false);
    assert.equal(calls.filter(([url])=>url==='/medicheck/route').length,2);
    setResponse(quotaResponse());
    await model.startScreening();
    assert.equal(model.genericFeedbackVisible,false);
    assert.equal(model._genericFeedbackTimer,null);
    assert.ok(model.quotaNotice);
});

test('retry-button visibility is a boolean even under the installed Alpine auto-evaluator',()=>{
    const template=read('resources/views/partials/generic-feedback-notice.blade.php');
    const match=template.match(/<button x-show="([^"]*lastRetryFn[^"]*)"/);
    assert.ok(match);
    let retryCalls=0;
    const scope={genericFeedbackVisible:true,inputFeedbackVisible:false,genericFeedbackSource:'intake',lastRetryFn:()=>{retryCalls++;},securityCooldownSeconds:0};
    const evaluator=read('node_modules/alpinejs/src/evaluator.js');
    const installed=evaluator.slice(evaluator.indexOf('export function runIfTypeOfFunction')).replace('export function','function');
    const run=vm.runInNewContext('const shouldAutoEvaluateFunctions=true;'+installed+';runIfTypeOfFunction;');
    let visible=false;
    const value=Function('scope','with(scope){return ('+match[1]+');}')(scope);
    run(v=>{visible=v;},value,scope,[],null);
    assert.equal(visible,true);
    assert.equal(retryCalls,0);
    // Demonstrates the real prior Alpine behavior: returning a bare callback executes it.
    run(()=>{},scope.lastRetryFn,scope,[],null);
    assert.equal(retryCalls,1);
    scope.securityCooldownSeconds=15;
    assert.equal(Function('scope','with(scope){return ('+match[1]+');}')(scope),false);
});

test('actual BotGuard preflight wrapper honors retry-after without automatic requests or challenge bypass',async()=>{
    const src=read('resources/views/partials/bot-check.blade.php');
    const script=src.slice(src.indexOf('<script>')+8,src.lastIndexOf('</script>')).replace(/const texts = \{!![^]*?!!\};/,
      'const texts = {en:{preflight_limit_title:"Wait",preflight_limit_wait:"Wait :seconds seconds",preflight_title:"Verify",preflight_summary:"Verification incomplete",preflight_safety:"Emergency guidance",preflight_failed:"Failed"},id:{}};');
    let now=1000,calls=0;
    const mockWindow={fetch:async()=>{
        calls++;
        return calls===1 ? {ok:false,status:429,headers:{get:key=>key==='Retry-After'?'60':null},json:async()=>({error:'Too many requests'})}
          : {ok:true,status:204};
    }};
    const fakeDate=class extends Date {static now(){return now;}};
    vm.runInNewContext(script,{window:mockWindow,document:{querySelector:()=>({content:'synthetic'})},Date:fakeDate,URL,location:{origin:'http://localhost:8000',href:'http://localhost:8000/'},setTimeout,clearTimeout});
    const guard=mockWindow.PharmasisBotGuard;
    assert.equal(await guard.preflight(),false);
    assert.equal(guard.cooldownSeconds(),60);
    assert.equal(guard.notice().title,'Wait');
    assert.match(guard.notice().message,/60/);
    assert.equal(await guard.preflight(),false);
    assert.equal(calls,1);
    now+=59_000;
    assert.equal(await guard.preflight(),false);
    assert.equal(guard.cooldownSeconds(),1);
    assert.equal(calls,1);
    now+=1_000;
    assert.equal(calls,1); // Expiry must not itself trigger a request.
    assert.equal(await guard.preflight(),true); // Only the explicit new user submission.
    assert.equal(calls,2);
    assert.equal(guard.cooldownSeconds(),0);
});

test('single transient toast is teleported outside form layout and critical quota remains independent',()=>{
    const hero=read('resources/views/partials/hero-medicheck-id.blade.php');
    const toast=read('resources/views/partials/generic-feedback-notice.blade.php');
    assert.equal((hero.match(/partials\.generic-feedback-notice/g)||[]).length,1);
    assert.equal((hero.match(/partials\.input-feedback-notice/g)||[]).length,0);
    assert.match(toast,/x-teleport="body"/);
    assert.match(toast,/\.mc-request-feedback\{position:fixed/);
    assert.match(toast,/inputFeedbackVisible && !!inputFeedback \|\| genericFeedbackVisible/);
    assert.match(toast,/!quotaNotice && !screening/);
    assert.match(toast,/phase !== 'emergency'/);
    assert.match(toast,/prefers-reduced-motion/);
});


test('voice upload performs risk preflight before audio and permits explicit review after successful transcription',async()=>{
    const {model,calls,mockWindow,setResponse}=setup(false);
    model.phase='intake';model.activeTab='voice';model.audioChunks=[new Blob(['synthetic audio only'])];
    let allow=false,checks=0;
    mockWindow.PharmasisBotGuard={
        preflight:async mount=>{checks++;assert.equal(mount,null);return allow;},
        notice:()=>({title:'Verification incomplete',message:'Try again.',safety:'Emergency guidance'}),
    };
    await model.transcribeAudio();
    assert.equal(checks,1);
    assert.ok(!calls.some(([url])=>url==='/medicheck/transcribe'));
    assert.equal(model.transcribing,false);
    assert.equal(model.audioChunks.length,1);
    allow=true;
    setResponse({ok:true,status:200,json:async()=>({success:true,text:'Synthetic transcript',review_required:true,preview:{}})});
    await model.transcribeAudio();
    assert.equal(checks,2);
    const req=calls.filter(([url])=>url==='/medicheck/transcribe');
    assert.equal(req.length,1);
    assert.equal(req[0][1].headers['X-Idempotency-Key'],'voice_synthetic-only');
    assert.equal(model.voiceReviewPending,true);
    assert.equal(model.symptoms,'Synthetic transcript');
    assert.equal(model.audioChunks.length,0);
    assert.ok(!calls.some(([url])=>url==='/medicheck/route'));
});
test('cancelling voice during preflight never uploads or applies late audio',async()=>{
    const {model,calls,mockWindow}=setup(false);
    model.phase='intake';model.activeTab='voice';model.audioChunks=[new Blob(['synthetic audio only'])];
    let finish;
    mockWindow.PharmasisBotGuard={preflight:()=>new Promise(resolve=>{finish=resolve;})};
    const pending=model.transcribeAudio();
    while (!finish) await Promise.resolve();
    model.abortRecordingCleanly();
    finish(true);
    await pending;
    assert.ok(!calls.some(([url])=>url==='/medicheck/transcribe'));
    assert.equal(model.audioChunks.length,0);
    assert.equal(model.transcribing,false);
    assert.equal(model.securityChecking,false);
});
test('lookup typeahead aborts stale requests, respects minimum input and server cooldown without challenges',async()=>{
    const layout=read('resources/views/layouts/app.blade.php');
    const src=layout.slice(layout.indexOf('window.PharmasisDrugLookup ='),layout.indexOf('        function navSearch()'));
    const pending=[],events=[],mockWindow={dispatchEvent:e=>events.push(e)};
    const fakeDate=class extends Date {static now(){return now;}};let now=1000;
    class FakeEvent {constructor(type,options){this.type=type;this.detail=options.detail;}}
    vm.runInNewContext(src,{window:mockWindow,fetch:(url,options)=>new Promise(resolve=>pending.push({url,options,resolve})),AbortController,CustomEvent:FakeEvent,Date:fakeDate});
    const typeahead=mockWindow.PharmasisDrugLookup.createTypeahead();
    typeahead.query='a';await typeahead.fetchInstant();assert.equal(pending.length,0);
    typeahead.query='asp';const first=typeahead.fetchInstant();
    typeahead.query='para';const second=typeahead.fetchInstant();
    assert.equal(pending.length,2);assert.equal(pending[0].options.signal.aborted,true);
    pending[1].resolve({ok:true,status:200,json:async()=>({data:[{name:'Current result'}]})});
    await second;
    pending[0].resolve({ok:true,status:200,json:async()=>({data:[{name:'Stale result'}]})});
    await first;
    assert.equal(typeahead.results[0].name,'Current result');
    typeahead.query='ibu';const limited=typeahead.fetchInstant();
    pending[2].resolve({ok:false,status:429,headers:{get:()=> '15'}});
    await limited;
    assert.equal(events.length,1);
    assert.equal(events[0].detail.seconds,15);
    typeahead.query='ibup';await typeahead.fetchInstant();assert.equal(pending.length,3);
    now+=15000;
    assert.equal(pending.length,3);
    const next=typeahead.fetchInstant();
    assert.equal(pending.length,4);
    pending[3].resolve({ok:true,status:200,json:async()=>({data:[{name:'New result'}]})});
    await next;
    assert.equal(typeahead.results[0].name,'New result');
});

test('real security cooldown expires without retry; successful preflight and ordinary 422 clear context', async()=>{
    let tick, remaining=2, checks=0;
    const {model,mockWindow,calls,setResponse}=setup(false,{interval(fn){tick=fn;return 1;},clearInterval(){tick=null;}});
    model.phase='intake'; model.symptoms='Synthetic medical question';
    mockWindow.PharmasisBotGuard={
        preflight:async()=>{checks++;return remaining===0;},
        cooldownSeconds:()=>remaining,
        notice:()=>({kind:'rate_limit',title:'Requests temporarily limited',message:'Wait',safety:'Emergency guidance'}),
    };
    await model.startScreening();
    assert.equal(model.securityBlockReason,'Requests temporarily limited');
    assert.equal(model.securitySafetyNotice,'Emergency guidance');
    assert.equal(model.securityCooldownSeconds,2);
    assert.equal(model.genericFeedbackVisible,true);
    assert.equal(model.securityContextVisible,false);
    assert.equal(checks,1);
    remaining=0; tick();
    assert.equal(model.securityBlockReason,'');
    assert.equal(model.securitySafetyNotice,'');
    assert.equal(model.securityCooldownSeconds,0);
    assert.equal(model.securityContextVisible,false);
    assert.equal(model.genericFeedbackVisible,false);
    assert.equal(checks,1);
    assert.equal(calls.filter(([u])=>u==='/medicheck/route').length,0);
    setResponse({ok:false,status:422,json:async()=>({code:'input_out_of_scope',error:'Rephrase',feedback_title:'Scope',feedback_action:'Edit'})});
    await model.startScreening();
    assert.equal(model.securityBlockReason,'');
    assert.equal(model.securitySafetyNotice,'');
    assert.equal(model.inputFeedbackVisible,true);
    assert.equal(checks,2);
});

test('security toast exit cannot reveal stale context after edit or successful retry',async()=>{
    let tickId=0;
    const callbacks=new Map();
    const {model,mockWindow,calls,setResponse}=setup(false,{set(fn,ms){callbacks.set(++tickId,{fn,ms});return tickId;},clear(id){callbacks.delete(id);}});
    let permitted=false;
    mockWindow.PharmasisBotGuard={preflight:async()=>permitted,notice:()=>({kind:'verification',title:'Unverified',message:'Verify first',safety:'Emergency line'})};
    model.phase='intake';model.symptoms='Synthetic symptom';
    await model.startScreening();
    callbacks.get(model._genericFeedbackTimer).fn();
    const oldExit=callbacks.get(model._securityRevealTimer).fn;
    model.clearGenericFeedbackOnEdit();
    oldExit();
    assert.equal(model.securityContextVisible,false);
    assert.equal(model.securityBlockReason,'');
    await model.startScreening();
    callbacks.get(model._genericFeedbackTimer).fn();
    const retryExit=callbacks.get(model._securityRevealTimer).fn;
    permitted=true;
    setResponse({ok:true,status:200,json:async()=>({success:true,data:{classification:'medi_facts',resolved_lang:'en',medical_facts_payload:{core_explanation:'Synthetic answer'}}})});
    await model.startScreening();
    retryExit();
    assert.equal(model.securityContextVisible,false);
    assert.equal(model.securityBlockReason,'');
    assert.equal(model.phase,'result');
    assert.equal(calls.filter(([u])=>u==='/medicheck/route').length,1);
});

test('persistent security context combines localized reason, wait and safety into one flowing statement',()=>{
    const {model}=setup(false);
    model.securityDisplayReason='Temporary request limit';
    model.securityDisplaySeconds=19;
    model.securityDisplaySafety='Contact emergency services now.';
    assert.equal(model.securityContextText(),'Temporary request limit; Try again in 19 s; Contact emergency services now.');
    model.securityDisplaySeconds=0;
    model.securityDisplayReason='Verification incomplete; complete it and submit again.';
    assert.equal(model.securityContextText(),'Verification incomplete; complete it and submit again; Contact emergency services now.');
    model.securityDisplayReason='';model.securityDisplaySafety='';
    assert.equal(model.securityContextText(),'');
});

test('preferred input mode restores explicit text, voice or search choice only; no recording/search/AI starts',()=>{
    const values=new Map();
    const storage={getItem:key=>values.get(key),setItem:(key,value)=>values.set(key,value),removeItem:key=>values.delete(key)};
    const first=setup(false,null,storage);
    assert.equal(first.model.activeTab,'text');
    for(const mode of ['voice','search','text']){
        first.model.selectInputMode(mode);
        const reload=setup(false,null,storage);
        assert.equal(reload.model.activeTab,mode);
        assert.equal(reload.model.recording,false);
        assert.equal(reload.model.transcribing,false);
        assert.equal(reload.calls.length,0);
        assert.equal(values.size,1);
        assert.equal(values.get('pharmasis.preferredInputMode'),mode);
    }
    first.model.selectInputMode('voice');
    first.model.activeTab='text'; // automatic transcript review does not overwrite preference
    assert.equal(setup(false,null,storage).model.activeTab,'voice');
    first.model.selectInputMode('synthetic invalid');
    assert.equal(values.get('pharmasis.preferredInputMode'),'voice');
    values.set('pharmasis.preferredInputMode','invalid stored mode');
    assert.equal(setup(false,null,storage).model.activeTab,'text');
    const blocked={getItem(){throw new Error('Storage denied');},setItem(){throw new Error('Storage denied');}};
    const privateMode=setup(false,null,blocked);
    assert.equal(privateMode.model.activeTab,'text');
    privateMode.model.selectInputMode('search');
    assert.equal(privateMode.model.activeTab,'search');
    assert.equal(privateMode.calls.length,0);
});

test('home boot selects exactly one validated mode before skeleton paint and releases on Alpine readiness',()=>{
    const page=read('resources/views/home.blade.php');
    const boot=page.slice(page.indexOf('<script>')+8,page.indexOf('</script>'));
    for(const [stored,expected] of [['text','text'],['voice','voice'],['search','search'],['bogus','text'],[null,'text'],[new Error('Denied'),'text']]){
        const attrs=new Map(), writes=[], handlers={};
        let timeoutCalls=0;
        const root={setAttribute(k,v){writes.push([k,v]);attrs.set(k,v);},removeAttribute(k){attrs.delete(k);}};
        const storage={getItem(key){assert.equal(key,'pharmasis.preferredInputMode');if(stored instanceof Error)throw stored;return stored;}};
        vm.runInNewContext(boot,{
            document:{documentElement:root,addEventListener:(type,fn)=>handlers[type]=fn},
            window:{addEventListener:(type,fn)=>handlers[type]=fn},
            localStorage:storage,
            setTimeout(fn,ms){timeoutCalls++;assert.equal(ms,3000);return 1;},
            clearTimeout(){},requestAnimationFrame:fn=>fn(),
        });
        assert.deepEqual(writes,[['data-home-input-mode',expected],['data-home-booting','']]);
        assert.equal(timeoutCalls,1); // original fail-open only
        handlers['alpine:initialized']();
        assert.equal(attrs.has('data-home-booting'),false);
        assert.equal(attrs.get('data-home-input-mode'),expected);
    }
});
