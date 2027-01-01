const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const path = require('node:path');
const blade = fs.readFileSync(path.resolve(__dirname,'../../resources/views/home.blade.php'),'utf8');
const source = blade.slice(blade.indexOf('function pharmasisMedicineCatalog()'),blade.indexOf('const architectureCatalog'));
function harness(reduced=false) {
    let open=false, focus='opener', nextId=1;
    const timers=new Map(), frames=new Map(), listeners=new Map(), attrs=new Set();
    const root={style:{overflowY:'',scrollbarGutter:''},clientWidth:1265};
    const body={style:{overflow:''}};
    const opener={focus(){focus='opener';}};
    const panel={offsetWidth:700,addEventListener(type,fn){listeners.set(type,fn);},removeEventListener(type,fn){if(listeners.get(type)===fn)listeners.delete(type);}};
    const dialog={dataset:{quickState:'closed'},hasAttribute(k){return k==='open'?open:attrs.has(k);},setAttribute(k){if(k==='open')open=true;else attrs.add(k);},removeAttribute(k){if(k==='open')open=false;else attrs.delete(k);},showModal(){open=true;},close(){open=false;},querySelector(selector){return selector==='.ph-quick-panel'?panel:{focus(){focus='close';}};}};
    const window={innerWidth:1280,matchMedia:()=>({matches:reduced}),requestAnimationFrame(fn){const id=nextId++;frames.set(id,fn);return id;},cancelAnimationFrame(id){frames.delete(id);},setTimeout(fn){const id=nextId++;timers.set(id,fn);return id;},clearTimeout(id){timers.delete(id);},addEventListener(){},removeEventListener(){}};
    const context={window,document:{documentElement:root,body,activeElement:opener}};
    vm.createContext(context);vm.runInContext(source,context);
    const app=context.pharmasisMedicineCatalog();app.$refs={quickModalDialog:dialog};app.$nextTick=fn=>fn();
    const flush=()=>{for(const [id,fn] of [...frames]){frames.delete(id);fn();}};
    return {app,dialog,root,body,opener,panel,flush,focus:()=>focus,timers,listeners};
}
test('panel opens with native modal and scroll lock; exit waits for transform transition and restores focus',()=>{
    const h=harness();h.app.openDetailModal({name:'Synthetic'}, {currentTarget:h.opener});h.flush();h.flush();
    assert.equal(h.dialog.dataset.quickState,'open');assert.equal(h.root.style.overflowY,'hidden');assert.equal(h.focus(),'close');
    h.app.closeDetailModal();assert.equal(h.dialog.dataset.quickState,'closing');assert.ok(h.dialog.hasAttribute('open'));assert.equal(h.root.style.overflowY,'hidden');
    h.listeners.get('transitionend')({target:h.panel,propertyName:'opacity'});assert.ok(h.dialog.hasAttribute('open'));
    h.listeners.get('transitionend')({target:h.panel,propertyName:'transform'});assert.ok(!h.dialog.hasAttribute('open'));assert.equal(h.root.style.overflowY,'');assert.equal(h.focus(),'opener');
});
test('reopening cancels stale exit and reduced motion closes immediately',()=>{
    const h=harness();h.app.openDetailModal({name:'Synthetic'},{currentTarget:h.opener});h.flush();h.flush();h.app.closeDetailModal();
    const stale=[...h.timers.values()][0];h.app.openDetailModal({name:'New synthetic'},{currentTarget:h.opener});h.flush();h.flush();stale();
    assert.equal(h.dialog.dataset.quickState,'open');assert.ok(h.dialog.hasAttribute('open'));assert.equal(h.root.style.overflowY,'hidden');
    const reduced=harness(true);reduced.app.openDetailModal({name:'Synthetic'},{currentTarget:reduced.opener});assert.equal(reduced.dialog.dataset.quickState,'open');
    let invoked=false;reduced.app.closeDetailModal(()=>{invoked=true;assert.equal(reduced.root.style.overflowY,'');});assert.equal(invoked,true);assert.ok(!reduced.dialog.hasAttribute('open'));
});
