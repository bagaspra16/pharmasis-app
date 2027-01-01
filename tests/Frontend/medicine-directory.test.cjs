const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const root = path.resolve(__dirname,'../..');
const blade = fs.readFileSync(path.join(root,'resources/views/home.blade.php'),'utf8');
const art = fs.readFileSync(path.join(root,'resources/views/partials/medicore-architecture-art.blade.php'),'utf8');
test('directory has a seamless repeat group and only original references in keyboard order',()=>{
    assert.ok(blade.includes('@foreach([false, true] as $duplicate)'));
    assert.ok(blade.includes('data-duplicate aria-hidden="true"'));
    assert.equal((blade.match(/@if\(\$duplicate\) tabindex="-1" @endif/g)||[]).length,3);
    assert.ok(blade.includes('med-marquee-container:is(:focus-visible,:has(:focus-visible))'));
    assert.ok(blade.includes('med-marquee-group[data-duplicate]'));
    assert.ok(blade.includes('.ph-med-carousel-control:not(:focus-visible)'));
    assert.ok(blade.includes('clip-path:inset(50%)'));
    assert.ok(blade.includes('@media(hover:none),(prefers-reduced-motion:reduce)'));
    assert.ok(blade.includes('transform:translateX(-50%)'));
    assert.ok(art.includes('id="mc-art-catalog"'));
});
test('carousel pause control stays localized and independent of modal language',()=>{
    const fn=blade.slice(blade.indexOf('function pharmasisMedicineCatalog()'),blade.indexOf('const architectureCatalog'));
    const controls=blade.slice(blade.indexOf('const workflowControls = {'),blade.indexOf('function medicoreArchitecture()'));
    const context={window:{PharmasisI18n:{getLanguage:()=> 'id'}}};
    vm.createContext(context);vm.runInContext(fn+controls,context);
    const app=context.pharmasisMedicineCatalog();
    assert.equal(app.carouselControlLabel,'Jeda animasi');app.carouselPaused=true;
    assert.equal(app.carouselControlLabel,'Putar animasi');app.contextLang='en';
    assert.equal(app.carouselControlLabel,'Putar animasi');
});
test('redesign keeps medicine reference, safety text, original language warning and both actions',()=>{
    const modal=blade.slice(blade.indexOf('<dialog x-ref="quickModalDialog"'),blade.indexOf('</dialog>',blade.indexOf('<dialog x-ref="quickModalDialog"')));
    for(const binding of ['humanizedDrug.displayUses || humanizedDrug.uses','humanizedDrug.displaySideEffects || humanizedDrug.side_effects','humanizedDrug.sourceTextNotLocalized','med_repo_reference_only','closeDetailModal(() => pharmasisFillCondition','humanizedDrug.url'])assert.ok(modal.includes(binding),binding);
    assert.ok(!modal.includes('badge-antigravity-ai'));
    assert.ok(!modal.includes('animate-spin'));
});
