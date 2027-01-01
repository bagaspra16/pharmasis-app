(function () {
    'use strict';
    const names = {en:'English',id:'Indonesian',ja:'Japanese',es:'Spanish',zh:'Chinese',ar:'Arabic',fr:'French',de:'German',ko:'Korean',pt:'Portuguese',ru:'Russian'};
    function initialize(root,payload) {
        if (!root || !payload || root.dataset.ready) return;
        root.dataset.ready='true';
        const global=root.querySelector('[data-ref-global-status]');
        const retry=root.querySelector('[data-ref-global-retry]');
        const language=()=>{const l=window.PharmasisI18n?.getLanguage() || document.documentElement.lang; return names[l]?l:'en';};
        let lang=language(),run=0;
        const copy=()=>window.pharmasisDrugReferenceCopy[lang]||window.pharmasisDrugReferenceCopy.en;
        const localize=()=>{root.querySelectorAll("[data-ref-copy]").forEach(e=>{e.textContent=copy()[e.dataset.refCopy]||e.textContent;});root.querySelectorAll("[data-ref-aria]").forEach(e=>e.setAttribute("aria-label",copy()[e.dataset.refAria]));};
        const states=new Map();
        for(const el of root.querySelectorAll('[data-ref-section]')){
            const key=el.dataset.refSection;
            states.set(key,{el,key,ai:el.querySelector('[data-ref-ai]'),text:el.querySelector('[data-ref-ai-text]'),original:el.querySelector('[data-ref-original]')});
        }
        const checklist=states.get('before_taking');
        function restore(s){
            if(s.key==='before_taking'){
                s.el.querySelectorAll('[data-ref-check-text]').forEach((e,i)=>{e.textContent=payload.sections.before_taking[i];e.removeAttribute('lang');});
                s.el.querySelector('[data-ref-check-ai]').hidden=true;s.el.querySelector('[data-ref-check-original]').hidden=true;
            }else{s.ai.hidden=true;s.original.open=true;s.text.textContent='';}
        }
        function enhance(s,value,current){
            if(s.key==='before_taking'){
                const items=[...s.el.querySelectorAll('[data-ref-check-text]')];
                if(!Array.isArray(value)||value.length!==items.length||value.some(v=>typeof v!=='string'||!v.trim()))return false;
                items.forEach((e,i)=>{e.textContent=value[i];e.lang=current;e.dir='auto';});
                s.el.querySelector('[data-ref-check-ai]').hidden=false;s.el.querySelector('[data-ref-check-original]').hidden=false;
                return true;
            }
            if(typeof value!=='string'||!value.trim())return false;
            // Treat model content as text; never execute generated HTML.
            s.text.textContent=value;s.text.lang=current;s.text.dir='auto';
            s.ai.hidden=false;s.original.open=s.key==='warnings';return true;
        }
        async function post(body){
            const controller=new AbortController();const timeout=setTimeout(()=>controller.abort(),30000);
            try{const response=await fetch('/api/v1/ai/humanize-drug',{method:'POST',signal:controller.signal,headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify(body)});
                const data=await response.json().catch(()=>({}));return {code:response.status,data};
            }catch{return {code:0,data:{}};}finally{clearTimeout(timeout);}
        }
        async function all(current){
            if(!states.size)return;
            const token=++run;global.textContent=copy().loading;global.dataset.state='loading';retry.hidden=true;
            for(const s of states.values())restore(s);
            const {code,data}=await post({drug_id:String(payload.id),drug_name:payload.name,language_code:current,language_name:names[current],sections:payload.sections});
            if(token!==run)return;
            let available=0;
            if(data.success&&data.sections)for(const s of states.values())if(enhance(s,data.sections[s.key],current))available++;
            global.dataset.state=available===states.size?'ready':'error';
            global.textContent=available===states.size?copy().ai:available?copy().partial:code===402?copy().quota:copy().error;
            retry.hidden=available===states.size||code===402;
        }
        retry.addEventListener('click',()=>all(lang));
        root.querySelectorAll('[data-ref-jump]').forEach(a=>a.addEventListener('click',()=>{const d=document.getElementById(a.hash.slice(1));if(d)d.open=true;}));
        root.querySelectorAll('[data-ref-check]').forEach(c=>c.addEventListener('change',()=>{root.querySelector('[data-ref-check-warning]').hidden=!root.querySelector('[data-ref-check]:checked');}));
        const bookmark=root.querySelector('[data-ref-bookmark]');
        const bookmarks=()=>{try{return JSON.parse(localStorage.getItem('pharmasis_bookmarks')||'{}')||{};}catch{return {};}};
        function sync(){const saved=!!bookmarks()[payload.id];bookmark.setAttribute('aria-pressed',String(saved));bookmark.textContent=saved?copy().saved:copy().bookmark;}
        bookmark.addEventListener('click',()=>{try{const list=bookmarks();if(list[payload.id])delete list[payload.id];else list[payload.id]={id:payload.id,name:payload.name,savedAt:Date.now()};localStorage.setItem('pharmasis_bookmarks',JSON.stringify(list));}catch{}sync();});
        localize();sync();
        window.addEventListener('pharmasis:languageChanged',e=>{const next=e.detail?.lang||language();if(names[next]&&next!==lang){lang=next;localize();sync();all(lang);}});
        all(lang);
    }
    if(typeof module!=='undefined'&&module.exports)module.exports={initialize};
    if(typeof document!=='undefined'){
        const start=()=>initialize(document.getElementById('drug-reference'),window.pharmasisDrugReference);
        if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',start,{once:true});else start();
    }
})();
