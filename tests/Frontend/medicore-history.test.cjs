const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const blade = fs.readFileSync(require('node:path').join(__dirname, '../../resources/views/partials/medicheck-history.blade.php'), 'utf8');
const script = blade.slice(blade.indexOf('<script>') + 8, blade.lastIndexOf('</script>'));

function setup(consent, entries = []) {
    const storage = new Map([['medicheckHistory', JSON.stringify(entries)]]);
    const reads = [], removed = [], events = [];
    let factory;
    const window = {
        cookieConsentAccepted: () => consent === true,
        PharmasisI18n: {getLanguage: () => 'id', translations: {id: {history_date_unknown: 'Tanggal tidak tersedia'}}},
        dispatchEvent: event => events.push(event),
    };
    const document = {
        addEventListener: (name, fn) => { if (name === 'alpine:init') fn(); },
        getElementById: name => name === 'ceksehat-root' ? {} : null,
    };
    const localStorage = {
        getItem: key => { reads.push(key); return storage.get(key) ?? null; },
        setItem: (key, value) => storage.set(key, value),
        removeItem: key => { removed.push(key); storage.delete(key); },
    };
    const sessionStorage = { removeItem: key => removed.push(key) };
    const Alpine = {data: (name, f) => {factory=f;}};
    class CustomEvent { constructor(type, options) { this.type=type; this.detail=options.detail; } }
    vm.runInNewContext(script,{window,document,localStorage,sessionStorage,Alpine,CustomEvent,Intl});
    const ui = factory();
    ui.$refs = {historyClearDialog:{hasAttribute:()=>false}};
    ui.$nextTick = fn=>fn();
    return {ui,reads,removed,storage,events};
}

test('history cannot read stored health records before explicit consent', () => {
    const h = setup(false,[{id:'synthetic',result:{}}]);
    h.ui.loadHistory();
    assert.equal(h.ui.historyConsentGranted,false);
    assert.equal(h.ui.history.length,0);
    assert.equal(h.reads.length,0);
});

test('history uses saved patient-only records, metadata-only cards and locale-aware date', () => {
    const items = [
        {id:'synthetic-check',classification:'medi_check',date:'2027-01-01T00:00:00Z',result:{role:'patient'},answers:{a:'one',b:''}},
        {id:'synthetic-facts',classification:'medi_facts',result:{role:'patient'}},
        {id:'private-clinician',role:'doctor',result:{role:'doctor'}},
    ];
    const h=setup(true,items);
    h.ui.loadHistory();
    assert.equal(h.ui.historyConsentGranted,true);
    assert.equal(h.ui.history.length,2);
    assert.equal(h.ui.historyProduct(h.ui.history[0]),'MediCheck');
    assert.equal(h.ui.historyProduct(h.ui.history[1]),'MediFacts');
    assert.equal(h.ui.historyArtwork(h.ui.history[0]),'consult');
    assert.equal(h.ui.historyArtwork(h.ui.history[1]),'info');
    assert.equal(h.ui.historyArtwork({classification:'medi_combo'}),'compare');
    assert.equal(h.ui.historyArtwork({classification:'unknown'}),'sheet');
    assert.equal(h.ui.historyAnswerCount(h.ui.history[0]),1);
    assert.equal(h.ui.formatDate('not-a-date'),'Tanggal tidak tersedia');
    const markup=blade.slice(0,blade.indexOf('<script>'));
    assert.doesNotMatch(markup,/x-text="[^"]*(?:item\.preview|item\.conditions|item\.firstPrompt|item\.result)/);
    assert.match(markup,/historyConsentGranted/);
});

test('saved consultation restore still dispatches original event and clear remains local', () => {
    const item={id:'synthetic',classification:'medi_combo',result:{role:'patient'},firstPrompt:'fictional sample'};
    const h=setup(true,[item]);
    h.ui.loadHistory();
    h.ui.restoreSession(h.ui.history[0]);
    assert.equal(h.events[0].type,'medicheck-restore-result');
    assert.equal(h.events[0].detail.id,'synthetic');
    assert.equal(h.storage.has('medicheckCurrentResult'),true);
    assert.equal(h.storage.has('medicheckHistory'),true);
    h.ui.confirmClearHistory();
    assert.equal(h.ui.history.length,0);
    for(const key of ['medicheckHistory','ceksehatHistory','medicheckCurrentResult','ceksehatCurrentResult','medicheckActiveDraft']) assert.ok(h.removed.includes(key));
});
