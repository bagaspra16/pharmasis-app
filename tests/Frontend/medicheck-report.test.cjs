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

function setup(clinical = true) {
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
        localStorage:storage,sessionStorage:storage,
        window:mockWindow,navigator,document:{addEventListener(){},querySelector(){return {content:'synthetic'};}},
        setTimeout:()=>0,clearTimeout(){},setInterval:()=>0,clearInterval(){},URL,URLSearchParams,AbortController,FormData,Event,
        fetch: async (url,opts) => {
            calls.push([url,opts]);
            if (url === '/facilities/search') return {ok:true,json:async()=>({success:true,results:[]})};
            if (url === '/facilities/locate') return {ok:true,json:async()=>({success:true,location:{lat:0.4,lon:10.4,accuracy_km:25}})};
            return response;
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
    assert.equal(model.requestError({error:'Pesan keamanan sintetis',bot_challenge:{mock:true}},429,'screen'),'Pesan keamanan sintetis');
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
