const test=require('node:test');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const vm=require('node:vm');
const path=require('node:path');
const root=path.resolve(__dirname,'../..');
const blade=fs.readFileSync(path.join(root,'resources/views/home.blade.php'),'utf8');
const data=JSON.parse(fs.readFileSync(path.join(root,'resources/clinical-cases-localized.json'),'utf8'));
const caseLabels=JSON.parse(fs.readFileSync(path.join(root,'resources/clinical-case-ui-localized.json'),'utf8'));
const source=blade.slice(blade.indexOf('function clinicalCaseLocale()'),blade.indexOf("window.addEventListener('pharmasis:languageChanged', renderClinicalCases)"));
test('scenario cards keep localized title, specialty, symptom, illustrative level and click-to-fill query',()=>{
    let lang='id',selected;
    const key=Object.keys(data)[0], variants={...data[key],en:{...data[key].id,severity_label:'Acute Triage'}};
    const fields=['title','specialty','symptom','severity_label'].map(field=>({dataset:{caseField:field}}));
    const indicator={setAttribute(k,v){this[k]=v;}};
    const card={dataset:{caseKey:key},querySelectorAll(){return fields;},querySelector(){return indicator;},setAttribute(k,v){this[k]=v;}};
    const context={caseLabels,clinicalCases:{[key]:variants},window:{PharmasisI18n:{getLanguage:()=>lang}},document:{getElementById(){return null;},querySelectorAll(sel){return sel==='[data-case-key]'?[card]:[];}},pharmasisFillCondition(query){selected=query;}};
    vm.createContext(context);vm.runInContext(source,context);
    for(const locale of Object.keys(variants)){
        lang=locale;context.renderClinicalCases();
        const v=variants[locale];assert.equal(fields[0].textContent,v.title);assert.equal(fields[1].textContent,v.specialty);assert.equal(fields[2].textContent,v.symptom);
        assert.ok(fields[3].textContent);assert.equal(indicator.title,fields[3].textContent);assert.ok(card['aria-label'].includes(fields[3].textContent));
        context.pharmasisSelectCase(card);assert.equal(selected,v.query);
    }
});
test('scenario sheet has non-color-distinguished severity shapes and no visible numeric case identifiers',()=>{
    const section=blade.slice(blade.indexOf('{{-- Illustrative clinical reference sheets'),blade.indexOf('{{-- ══════════════════════ CONTINUOUS MEDICINE CATALOG CAROUSEL'));
    assert.ok(section.includes('data-case-level="{{ $caseLevel }}"'));
    assert.ok(section.includes('class="sr-only" data-case-field="severity_label"'));
    assert.ok(section.includes('aria-describedby="case-symptom-{{ $loop->index }}"'));
    assert.ok(section.includes('onclick="pharmasisSelectCase(this)"'));
    assert.ok(section.includes('data-case-static="disclaimer"'));
    assert.ok(!section.includes('str_pad($loop->iteration'));
    assert.ok(!section.includes('data-case-static="file"'));
    assert.ok(!section.includes('doc-case-art'));
    assert.ok(section.includes('class="doc-case-paper"'));
    assert.ok(section.includes('class="doc-case-fold"'));
    assert.ok(blade.includes('padding:12px .78rem .52rem'));
    assert.ok(blade.includes('warm manila holder'));
    assert.ok(!section.includes('doc-case-action'));
    assert.ok(blade.includes('repeating-linear-gradient(to bottom,transparent 0,transparent calc(1.3rem - 1px)'));
    assert.ok(blade.includes('clip-path:polygon(50% 0,100% 100%,0 100%)'));
    assert.ok(blade.includes('transform:rotate(45deg)'));
});
