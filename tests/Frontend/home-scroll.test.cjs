const test=require('node:test');const assert=require('node:assert/strict');const fs=require('node:fs');const vm=require('node:vm');
const source=fs.readFileSync(require('node:path').join(__dirname,'../../public/js/pharmasis-home-scroll.js'),'utf8');
function harness({reduced=false,fine=true,home=true}={}){
  class Element {
    constructor({scrollHeight=100,clientHeight=100,scrollWidth=100,clientWidth=100,style={},matching=false}={}){Object.assign(this,{scrollHeight,clientHeight,scrollWidth,clientWidth,style,matching});}
    matches(){return this.matching;}getClientRects(){return [1];}
  }
  const root=new Element({scrollHeight:2200,clientHeight:700,style:{lineHeight:'20px'}}),body=new Element(),listeners={},docListeners={},raf=new Map();let id=0,time=0,modal=[];
  const document={scrollingElement:root,documentElement:root,body,hidden:false,getElementById:()=>home?{}:null,querySelector:()=>home?{}:null,querySelectorAll:()=>modal,addEventListener:(n,f)=>docListeners[n]=f};
  const mqReduce={matches:reduced,addEventListener(){}},mqFine={matches:fine,addEventListener(){}};
  const window={scrollY:300,matchMedia:q=>q.includes('reduced')?mqReduce:mqFine,getComputedStyle:e=>({overflowX:'visible',overflowY:'visible',visibility:'visible',...e.style}),requestAnimationFrame:f=>{raf.set(++id,f);return id;},cancelAnimationFrame:i=>raf.delete(i),scrollTo:({top,behavior})=>{assert.equal(behavior,'instant');window.scrollY=Math.round(top);},addEventListener:(n,f)=>listeners[n]=f};
  vm.runInNewContext(source,{window,document,Element,Math,Number});
  const wheel=(props={})=>{const e={deltaMode:1,deltaY:3,deltaX:0,cancelable:true,defaultPrevented:false,preventDefault(){this.defaultPrevented=true;},composedPath:()=>[root],...props};listeners.wheel?.(e);return e.defaultPrevented;};
  function tick(n=1){for(let j=0;j<n&&raf.size;j++){time+=16;const frames=[...raf.values()];raf.clear();frames.forEach(f=>f(time));}}
  return {wheel,tick,window,listeners,root,raf,Element,modal(v){modal=v},document};
}
test('coarse wheel eases burst, reaches exact clamped boundaries and reverses immediately',()=>{
 const h=harness();assert.equal(h.wheel(),true);h.tick();assert.ok(h.window.scrollY>300&&h.window.scrollY<360);
 h.wheel();h.tick(100);assert.equal(h.window.scrollY,420);assert.equal(h.raf.size,0);
 h.wheel({deltaY:12});h.tick(2);const current=h.window.scrollY;h.wheel({deltaY:-3});h.tick(100);assert.equal(h.window.scrollY,current-60);
 h.wheel({deltaY:1000});h.tick(100);assert.equal(h.window.scrollY,1500);assert.equal(h.wheel(),false);
});
test('horizontal/zoom/touch and nested scroll retain native behavior',()=>{
 const h=harness();assert.equal(h.wheel({deltaMode:0,ctrlKey:true}),false);assert.equal(h.wheel({deltaMode:0,deltaX:2}),false);
 const nested=new h.Element({scrollHeight:500,clientHeight:100,style:{overflowY:'auto'}});assert.equal(h.wheel({composedPath:()=>[nested,h.root]}),false);
 const horizontal=new h.Element({scrollWidth:500,clientWidth:100,style:{overflowX:'auto'}});assert.equal(h.wheel({composedPath:()=>[horizontal,h.root]}),false);
 h.modal([new h.Element()]);assert.equal(h.wheel(),false);h.modal([]);
 assert.equal(h.wheel(),true);h.tick();const y=h.window.scrollY;h.listeners.touchstart();h.tick(20);assert.equal(h.window.scrollY,y);
 assert.equal(harness({reduced:true}).wheel(),false);assert.equal(harness({fine:false}).wheel(),false);assert.equal(harness({home:false}).wheel(),false);
});
test('external navigation, keyboard, scrollbar drag and horizontal wheel stop animation',()=>{
 for(const type of ['pointerdown','keydown','click','hashchange','popstate','resize','pagehide']){
  const h=harness();h.wheel();h.tick();h.listeners[type]();h.window.scrollY=50;h.tick(100);assert.equal(h.window.scrollY,50);
 }
 const h=harness();h.wheel();h.tick();h.window.scrollY=75;h.listeners.scroll();h.tick(100);assert.equal(h.window.scrollY,75);
 h.wheel();h.tick();assert.equal(h.wheel({deltaMode:0,deltaX:20}),false);const at=h.window.scrollY;h.tick(100);assert.equal(h.window.scrollY,at);
});

test('pixel trackpad input slows distance, eases briefly and caps pending lag',()=>{
 const h=harness();assert.equal(h.wheel({deltaMode:0,deltaY:40}),true);assert.equal(h.window.scrollY,300);
 h.tick();assert.ok(h.window.scrollY>300&&h.window.scrollY<324);h.tick(50);assert.equal(h.window.scrollY,324);assert.equal(h.raf.size,0);
 h.wheel({deltaMode:0,deltaY:200});assert.ok(444-h.window.scrollY<=50);h.tick(50);assert.equal(h.window.scrollY,444);assert.equal(h.raf.size,0);
 h.wheel({deltaMode:0,deltaY:50});h.tick();const y=h.window.scrollY;h.wheel({deltaMode:0,deltaY:-30});h.tick();assert.ok(h.window.scrollY<y);h.tick(50);assert.equal(h.window.scrollY,y-18);assert.equal(h.raf.size,0);
});
