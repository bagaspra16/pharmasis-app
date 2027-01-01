const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const root = path.resolve(__dirname, '../..');
const blade = fs.readFileSync(path.join(root, 'resources/views/home.blade.php'), 'utf8');
const art = fs.readFileSync(path.join(root, 'resources/views/partials/medicore-architecture-art.blade.php'), 'utf8');
const catalog = JSON.parse(fs.readFileSync(path.join(root, 'resources/medicore-architecture-localized.json'), 'utf8'));
const js = blade.slice(blade.indexOf('const architectureLabels = {'), blade.indexOf('const clinicalCases ='));
function harness(lang='en', reduced=false) {
    let currentLang=lang, now=0, sequence=0;
    const frames=new Map();
    const window={PharmasisI18n:{getLanguage:()=>currentLang},matchMedia:()=>({matches:reduced,addEventListener(){},removeEventListener(){}}),addEventListener(){},removeEventListener(){},requestAnimationFrame(fn){frames.set(++sequence,fn);return sequence;},cancelAnimationFrame(id){frames.delete(id);}};
    const document={hidden:false,addEventListener(){},removeEventListener(){}};
    const context={window,document,architectureCatalog:catalog};
    vm.createContext(context);vm.runInContext(js,context);
    const app=context.medicoreArchitecture();app.init();
    return {app,frames,step(ms=16){now+=ms;const queue=[...frames.values()];frames.clear();queue.forEach(fn=>fn(now));},setLang(v){currentLang=v;app.updateModes();}};
}
test('all localized stages retain their title and map to meaningful artwork',()=>{
    const expected={medi_facts:['request','search','evidence','info'],medi_check:['notes','questions','findings','consult'],medi_combo:['med-notes','search','compare','report']};
    const {app,setLang}=harness();
    assert.equal(Object.keys(catalog).length,11);
    for(const locale of Object.keys(catalog)){
        setLang(locale);
        for(const mode of app.modes){
            assert.equal(mode.stages.length,4);
            mode.stages.forEach((stage,i)=>{
                assert.ok(stage.title);
                const symbol=app.artworkFor(mode.id,i);
                assert.equal(symbol,expected[mode.id][i]);
                assert.ok(art.includes('id="mc-art-'+symbol+'"'));
            });
        }
    }
});
test('one clock steadily fills 4s idle and 3s manual progress before exactly one advancement',()=>{
    const {app,step,frames}=harness('id');
    step(0);step(2000);assert.equal(app.progress,.5);assert.equal(app.activeStage,0);
    step(2000);assert.equal(app.progress,1);assert.equal(app.activeStage,0);
    step();assert.equal(app.progress,0);assert.equal(app.activeStage,1);
    step(4000);step();assert.equal(app.activeStage,2);assert.equal(app.progress,0);
    app.choose(1,2);assert.equal(app.progress,0);assert.equal(app.duration,3000);
    step(0);step(1500);assert.equal(app.progress,.5);assert.equal(app.activeStage,2);
    step(1500);assert.equal(app.progress,1);assert.equal(app.activeStage,2);
    step();assert.equal(app.activeStage,3);assert.equal(app.progress,0);assert.equal(app.duration,4000);
    step(4000);step();assert.equal(app.active.id,'medi_combo');assert.equal(app.activeStage,0);
    assert.equal(frames.size,1);
    app.destroy();assert.equal(frames.size,0);
});
test('rapid selection resets elapsed time; keyboard focus and reduced motion pause without skipping',()=>{
    const {app,step,frames}=harness('id');
    app.choose(0,2);step(0);step(2200);assert.ok(app.progress>.7);
    app.choose(1,0);assert.equal(app.activeStage,0);assert.equal(app.progress,0);assert.equal(frames.size,1);
    step(0);step(1000);assert.equal(app.progress,1/3);
    app.setKeyboardFocus(true);assert.equal(frames.size,0);step(5000);assert.equal(app.activeStage,0);assert.equal(app.progress,1/3);
    app.setKeyboardFocus(false);step(0);step(2000);step();assert.equal(app.activeStage,1);
    app.togglePlay();assert.equal(frames.size,0);
    const reduced=harness('en',true);reduced.app.choose(0,1);reduced.step(9999);assert.equal(reduced.app.activeStage,1);assert.equal(reduced.app.progress,0);assert.equal(reduced.frames.size,0);
});
test('workflow UI has icon-only play/pause with localized accessible label and no visible ordinal controls',()=>{
    assert.ok(blade.includes(':aria-label="playing ? labels[5] : labels[6]" :title="playing ? labels[5] : labels[6]"'));
    assert.ok(!blade.includes('x-text="playing ? labels[5] : labels[6]"'));
    assert.ok(!blade.includes('x-text="stage.num"'));
    assert.ok(!blade.includes('x-text="currentStage?.num"'));
    assert.ok(!blade.includes("String(mIdx + 1).padStart"));
    assert.ok(blade.includes(':aria-pressed="activeStage === sIdx"'));
    assert.ok(blade.includes('.mc-flow-controls:not(:focus-visible)'));
    assert.ok(!blade.includes('@pointerenter="if ($event.pointerType'));
    assert.ok(blade.includes('@focusin="setKeyboardFocus'));
    assert.ok(blade.includes('strokeDashoffset: 1-progress'));
    assert.ok(!blade.includes('class="mc-stage-progress"'));
});
