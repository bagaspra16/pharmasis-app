<section class="admin-assistant-panel" id="admin-ai-dialog" role="region" aria-labelledby="admin-ai-title" hidden>
    <header class="admin-ai-header">
        <div class="admin-ai-brand">
            <span class="admin-ai-avatar" aria-hidden="true"><img src="{{ asset('images/pharmasis-emblem-share.png') }}" alt=""></span>
            <div><h2 id="admin-ai-title">{{ __('auth_ui.admin_ai_title') }}</h2><p>{{ __('auth_ui.account_admin_role') }} · {{ __('auth_ui.admin_ai_operations') }}</p></div>
        </div>
        <button type="button" class="admin-ai-close" id="admin-ai-close" aria-label="{{ __('auth_ui.admin_ai_close') }}"><svg aria-hidden="true" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M6 12h12"/></svg></button>
    </header>
    <div class="admin-ai-body">
    <div id="admin-ai-gate">
        <div class="admin-ai-identity space-y-2">
            <div class="flex justify-between gap-2 text-sm"><span>{{ __('auth_ui.admin_ai_identity') }}</span><strong>{{ __('auth_ui.account_admin_role') }}</strong></div>
            <div class="flex justify-between gap-2 text-sm"><span>{{ __('auth_ui.admin_ai_scope') }}</span><strong>{{ __('auth_ui.admin_ai_operations') }}</strong></div>
            <p class="text-xs text-ink-600">{{ __('auth_ui.admin_ai_readonly') }}</p>
            <p class="text-xs text-ink-600">{{ __('auth_ui.admin_ai_privacy') }}</p>
        </div>
        <button type="button" class="admin-ai-primary w-full mt-3" id="admin-ai-start">{{ __('auth_ui.admin_ai_start') }}</button>
    </div>
    <div id="admin-ai-chat" hidden>
        <div class="admin-ai-history-bar">
            <span id="admin-ai-history-status" role="status" aria-live="polite">{{ __('auth_ui.admin_ai_history') }}</span>
            <button type="button" class="admin-ai-history-control" id="admin-ai-history-older" hidden>{{ __('auth_ui.admin_ai_history_older') }}</button>
            <button type="button" class="admin-ai-history-control" id="admin-ai-history-clear">{{ __('auth_ui.admin_ai_history_clear') }}</button>
        </div>
        <div class="admin-ai-thread" id="admin-ai-thread" role="log" aria-live="polite">
            <div class="admin-ai-bubble" data-role="assistant">{{ __('auth_ui.admin_ai_welcome') }}</div>
        </div>
        <div class="admin-ai-suggestions">
            <button type="button" class="admin-ai-suggestion" data-ai-suggestion="{{ __('auth_ui.admin_ai_priority_prompt') }}">{{ __('auth_ui.admin_ai_priority_prompt') }}</button>
            <button type="button" class="admin-ai-suggestion" data-ai-suggestion="{{ __('auth_ui.admin_ai_review_prompt') }}">{{ __('auth_ui.admin_ai_review_prompt') }}</button>
        </div>
        <form id="admin-ai-form" class="admin-ai-composer">
            <div class="admin-ai-attachment" id="admin-ai-attachment" hidden>
                <svg aria-hidden="true" viewBox="0 0 24 24" width="17" height="17" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M8 13h8M8 17h8"/></svg>
                <span id="admin-ai-file-name"></span><button type="button" id="admin-ai-remove-file" aria-label="{{ __('auth_ui.admin_ai_remove_file') }}">×</button>
            </div>
            <label class="sr-only" for="admin-ai-input">{{ __('auth_ui.admin_ai_message') }}</label>
            <textarea id="admin-ai-input" class="admin-ai-textarea" rows="1" maxlength="600" placeholder="{{ __('auth_ui.admin_ai_message') }}"></textarea>
            <div class="admin-ai-composer-actions">
                <button type="button" class="admin-ai-tool" id="admin-ai-pick-file" aria-label="{{ __('auth_ui.admin_ai_attach') }}" title="{{ __('auth_ui.admin_ai_file_hint') }}"><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><path d="M21 11.5 11 21.2a5.5 5.5 0 0 1-7.8-7.8L13.6 3a3.7 3.7 0 0 1 5.2 5.2l-9.9 9.9a1.8 1.8 0 0 1-2.6-2.6l8.8-8.8"/></svg></button>
                <input type="file" id="admin-ai-file" accept=".csv,.json,text/csv,application/json" hidden>
                <button type="button" class="admin-ai-tool" id="admin-ai-mic" aria-label="{{ __('auth_ui.admin_ai_voice') }}" aria-expanded="false" title="{{ __('auth_ui.admin_ai_voice') }}"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"><rect x="9" y="3" width="6" height="12" rx="3"/><path d="M5 11v1a7 7 0 0 0 14 0v-1M12 19v3m-3 0h6"/></svg></button>
                <span class="admin-ai-local-hint">{{ __('auth_ui.admin_ai_file_hint') }}</span>
                <span id="admin-ai-count" class="admin-ai-count">0/600</span>
                <button type="submit" class="admin-ai-send" id="admin-ai-send" aria-label="{{ __('auth_ui.admin_ai_send') }}" disabled><svg data-send-icon viewBox="0 0 20 20" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M10 16V4m-5 5 5-5 5 5"/></svg><svg data-stop-icon hidden viewBox="0 0 20 20" width="16" height="16" fill="currentColor" aria-hidden="true"><rect x="5" y="5" width="10" height="10" rx="2"/></svg></button>
            </div>
            <div class="admin-ai-voice-panel" id="admin-ai-voice-panel" hidden>
                <p id="admin-ai-voice-disclosure">{{ __('auth_ui.admin_ai_voice_disclosure') }}</p>
                <div class="admin-ai-voice-status" id="admin-ai-voice-status" role="status" aria-live="polite"></div>
                <audio id="admin-ai-voice-preview" controls preload="none" hidden></audio>
                <div class="admin-ai-voice-actions">
                    <button type="button" class="admin-ai-voice-action" id="admin-ai-voice-start">{{ __('auth_ui.admin_ai_voice_start') }}</button>
                    <button type="button" class="admin-ai-voice-action" id="admin-ai-voice-stop" hidden>{{ __('auth_ui.admin_ai_voice_stop') }}</button>
                    <button type="button" class="admin-ai-voice-action primary" id="admin-ai-voice-transcribe" hidden>{{ __('auth_ui.admin_ai_voice_transcribe') }}</button>
                    <button type="button" class="admin-ai-voice-action" id="admin-ai-voice-discard">{{ __('auth_ui.admin_ai_voice_discard') }}</button>
                </div>
            </div>
            <p class="admin-ai-error" id="admin-ai-error" role="status" aria-live="polite"></p>
        </form>
        <p class="admin-ai-keyboard">{{ __('auth_ui.admin_ai_keyboard') }}</p>
    </div>
    </div>
</section>
@push('scripts')
<script>
(() => {
    const dialog=document.getElementById('admin-ai-dialog'), open=document.getElementById('admin-ai-open');
    if(!dialog || !open)return;
    const dict=@json(trans('auth_ui', [], app()->getLocale()));
    const gate=document.getElementById('admin-ai-gate'),chat=document.getElementById('admin-ai-chat'),form=document.getElementById('admin-ai-form'),input=document.getElementById('admin-ai-input'),thread=document.getElementById('admin-ai-thread'),error=document.getElementById('admin-ai-error'),send=document.getElementById('admin-ai-send');
    let scopeLocked=false,busy=false,selectedFile=null,abort=null,historyLoading=false,historyLoaded=false,nextBefore=null;
    let voiceState='closed',recorder=null,stream=null,recorded=null,blobUrl=null,recordTimer=null,generation=0,voiceAbort=null;
    const fileInput=document.getElementById('admin-ai-file'),fileChip=document.getElementById('admin-ai-attachment'),fileName=document.getElementById('admin-ai-file-name'),pickFile=document.getElementById('admin-ai-pick-file'),count=document.getElementById('admin-ai-count');
    const metrics={total:'dashboard_total',active:'dashboard_active',suspended:'dashboard_suspended',verified:'dashboard_verified',pending:'dashboard_pending',email_verified:'account_verified',email_unverified:'account_unverified',overdue_reviews:'dashboard_review_due',expiring_credentials:'dashboard_expiring',recent_denied_failed:'dashboard_denied_failed'};
    function syncComposer(){
        input.style.height='auto';input.style.height=Math.min(input.scrollHeight,120)+'px';
        count.textContent=input.value.length+'/600';
        send.disabled=!busy&&((!input.value.trim()&&!selectedFile)||voiceState!=='closed'||historyLoading);
        send.setAttribute('aria-label',busy?dict.admin_ai_stop_waiting:dict.admin_ai_send);
        send.querySelector('[data-send-icon]').toggleAttribute('hidden',busy);
        send.querySelector('[data-stop-icon]').toggleAttribute('hidden',!busy);
        pickFile.disabled=busy||voiceState!=='closed'||historyLoading;
        document.getElementById('admin-ai-history-clear').disabled=busy||historyLoading;
        const mic=document.getElementById('admin-ai-mic');if(mic)mic.disabled=busy||!navigator.mediaDevices?.getUserMedia||!window.MediaRecorder;
    }
    function clearFile(){selectedFile=null;fileInput.value='';fileChip.hidden=true;fileName.textContent='';syncComposer();}
    function parseAggregate(text,extension){
        let pairs;
        if(extension==='json'){
            const obj=JSON.parse(text);
            if(!obj||Array.isArray(obj)||typeof obj!=='object')throw new Error('format');
            pairs=Object.entries(obj);
        } else {
            const lines=text.trim().replace(/^\uFEFF/,'').split(/\r?\n/);
            if(lines.shift()?.trim().toLowerCase()!=='metric,count')throw new Error('format');
            pairs=lines.map(line=>line.split(',').map(value=>value.trim()));
        }
        if(!pairs.length||pairs.length>Object.keys(metrics).length)throw new Error('format');
        const seen=new Set();
        return pairs.map(pair=>{
            if(pair.length!==2||!Object.hasOwn(metrics,pair[0])||seen.has(pair[0])||!/^\d+$/.test(String(pair[1])))throw new Error('format');
            const value=Number(pair[1]);if(!Number.isSafeInteger(value)||value<0)throw new Error('format');
            seen.add(pair[0]);return [pair[0],value];
        });
    }
    pickFile.addEventListener('click',()=>fileInput.click());
    document.getElementById('admin-ai-remove-file').addEventListener('click',clearFile);
    fileInput.addEventListener('change',async()=>{
        const file=fileInput.files?.[0];if(!file)return;
        clearFile();
        try{
            const extension=file.name.split('.').pop().toLowerCase();
            if(!['csv','json'].includes(extension)||file.size>65536)throw new Error('format');
            const pairs=parseAggregate(await file.text(),extension);
            selectedFile={pairs,name:file.name};fileName.textContent=file.name;fileChip.hidden=false;error.textContent=dict.admin_ai_file_local;
        }catch(_){error.textContent=dict.admin_ai_file_invalid;}
        syncComposer();
    });
    input.addEventListener('input',syncComposer);
    input.addEventListener('keydown',event=>{if(event.key==='Enter'&&!event.shiftKey&&!event.isComposing&&!busy){event.preventDefault();form.requestSubmit();}});
    const mic=document.getElementById('admin-ai-mic'),voicePanel=document.getElementById('admin-ai-voice-panel'),voiceStatus=document.getElementById('admin-ai-voice-status'),preview=document.getElementById('admin-ai-voice-preview'),recordStart=document.getElementById('admin-ai-voice-start'),recordStop=document.getElementById('admin-ai-voice-stop'),voiceTranscribe=document.getElementById('admin-ai-voice-transcribe'),discard=document.getElementById('admin-ai-voice-discard');
    function updateVoice(state){
        voiceState=state;voicePanel.hidden=state==='closed';mic.setAttribute('aria-expanded',String(state!=='closed'));mic.dataset.recording=String(state==='recording');
        recordStart.hidden=state!=='ready';recordStop.hidden=state!=='recording';voiceTranscribe.hidden=state!=='preview';preview.hidden=state!=='preview';discard.disabled=false;
        syncComposer();
    }
    function stopTracks(){if(stream){stream.getTracks().forEach(t=>t.stop());stream=null;}}
    function resetVoice(){
        generation++;clearTimeout(recordTimer);recordTimer=null;
        if(recorder&&recorder.state!=='inactive'){recorder.ondataavailable=null;recorder.onstop=null;recorder.stop();}
        recorder=null;stopTracks();voiceAbort?.abort();voiceAbort=null;recorded=null;
        preview.pause();preview.removeAttribute('src');if(blobUrl){URL.revokeObjectURL(blobUrl);blobUrl=null;}
        voiceStatus.textContent='';updateVoice('closed');
    }
    mic.addEventListener('click',()=>{if(voiceState!=='closed'){resetVoice();return;}voiceStatus.textContent='';updateVoice('ready');});
    discard.addEventListener('click',resetVoice);
    recordStart.addEventListener('click',async()=>{
        if(voiceState!=='ready')return;const current=++generation;let chunks=[];updateVoice('requesting');voiceStatus.textContent=dict.admin_ai_voice_recording;
        try{
            const acquired=await navigator.mediaDevices.getUserMedia({audio:true,video:false});
            if(current!==generation){acquired.getTracks().forEach(t=>t.stop());return;}stream=acquired;
            const supported=['audio/webm;codecs=opus','audio/mp4','audio/ogg'].find(type=>MediaRecorder.isTypeSupported(type));
            recorder=supported?new MediaRecorder(stream,{mimeType:supported}):new MediaRecorder(stream);
            recorder.ondataavailable=e=>{if(e.data.size)chunks.push(e.data);};
            recorder.onstop=()=>{stopTracks();clearTimeout(recordTimer);if(current!==generation)return;
                recorded=new Blob(chunks,{type:recorder.mimeType||'audio/webm'});chunks=[];
                if(!recorded.size||recorded.size>3072*1024){recorded=null;updateVoice('ready');voiceStatus.textContent=dict.admin_ai_voice_error;return;}
                blobUrl=URL.createObjectURL(recorded);preview.src=blobUrl;voiceStatus.textContent='';updateVoice('preview');
            };
            recorder.onerror=()=>{resetVoice();error.textContent=dict.admin_ai_voice_error;};
            recorder.start();updateVoice('recording');voiceStatus.textContent=dict.admin_ai_voice_recording;recordTimer=setTimeout(()=>{if(recorder?.state==='recording')recorder.stop();},30000);
        }catch(_){if(current===generation){stopTracks();updateVoice('ready');voiceStatus.textContent=dict.admin_ai_voice_error;}}
    });
    recordStop.addEventListener('click',()=>{if(recorder?.state==='recording')recorder.stop();});
    voiceTranscribe.addEventListener('click',async()=>{
        if(voiceState!=='preview'||!recorded)return;const current=generation,controller=new AbortController();voiceAbort=controller;preview.pause();updateVoice('processing');voiceStatus.textContent=dict.admin_ai_voice_processing;
        const formData=new FormData(), extension=recorded.type.includes('mp4')?'m4a':recorded.type.includes('ogg')?'ogg':'webm';
        formData.append('audio',recorded,'recording.'+extension);formData.append('context','admin_operations');formData.append('consent','1');
        try{
            const res=await fetch(@json(route('admin.assistant.transcribe')),{method:'POST',signal:controller.signal,credentials:'same-origin',headers:{'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:formData});
            const data=await res.json().catch(()=>({}));if(current!==generation)return;
            if(!res.ok||!data.success||typeof data.text!=='string')throw Error('transcription');
            const combined=(input.value.trim()?input.value.trim()+' ': '')+data.text.trim();input.value=combined.slice(0,600);
            resetVoice();error.textContent=dict.admin_ai_voice_review;syncComposer();input.focus();
        }catch(e){if(current===generation){voiceAbort=null;updateVoice('preview');voiceStatus.textContent=dict.admin_ai_voice_error;}}
    });
    syncComposer();
    const close=document.getElementById('admin-ai-close');
    function positionPanel(){
        const anchor=open.getBoundingClientRect();
        const gap=10;
        const viewportHeight=window.visualViewport?.height || window.innerHeight;
        const safeBottom=window.innerWidth<768?88:16;
        const top=Math.max(12,Math.min(anchor.bottom+gap,viewportHeight-safeBottom-220));
        dialog.style.setProperty('--assistant-top',top+'px');
        dialog.style.setProperty('--assistant-right',Math.max(12,window.innerWidth-anchor.right)+'px');
        dialog.style.setProperty('--assistant-available',Math.max(140,viewportHeight-top-safeBottom)+'px');
    }
    function setOpen(value,restoreFocus=true){
        if(value){positionPanel();dialog.hidden=false;open.setAttribute('aria-expanded','true');close.focus({preventScroll:true});}
        else{resetVoice();dialog.hidden=true;open.setAttribute('aria-expanded','false');if(restoreFocus)open.focus({preventScroll:true});}
    }
    open.addEventListener('click',()=>setOpen(dialog.hidden));
    close.addEventListener('click',()=>setOpen(false));
    dialog.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();setOpen(false);}});
    window.addEventListener('resize',()=>{if(!dialog.hidden)positionPanel();});
    window.visualViewport?.addEventListener('resize',()=>{if(!dialog.hidden)positionPanel();});
    document.getElementById('admin-ai-start').addEventListener('click',()=>{scopeLocked=true;gate.hidden=true;chat.hidden=false;input.focus();if(!historyLoaded)loadHistory();});

    document.querySelectorAll('[data-ai-suggestion]').forEach(button=>button.addEventListener('click',()=>{input.value=button.dataset.aiSuggestion;syncComposer();input.focus();}));
    function renderFormatted(el,html,plain){
        if(typeof html!=='string'||!html.trim()){el.textContent=plain;return;}
        const parsed=new DOMParser().parseFromString(html,'text/html');
        const allowed=new Set(['P','H1','H2','H3','H4','H5','H6','STRONG','B','EM','I','UL','OL','LI','BR','BLOCKQUOTE','CODE','PRE','HR']);
        const blocked=new Set(['SCRIPT','STYLE','IFRAME','OBJECT','EMBED','IMG','SVG','FORM','META','LINK']);
        function copy(node,parent){
            if(node.nodeType===Node.TEXT_NODE){parent.append(document.createTextNode(node.textContent));return;}
            if(node.nodeType!==Node.ELEMENT_NODE||blocked.has(node.tagName))return;
            const target=allowed.has(node.tagName)?document.createElement(node.tagName.toLowerCase()):parent;
            if(target!==parent)parent.append(target);
            for(const child of node.childNodes)copy(child,target);
        }
        for(const child of parsed.body.childNodes)copy(child,el);
        if(!el.textContent.trim())el.textContent=plain;
    }
    function makeBubble(text,role,html=null,language=null){
        const el=document.createElement('div');el.className='admin-ai-bubble';el.dataset.role=role;
        if(role==='assistant'){renderFormatted(el,html,text);if(language){el.lang=language;el.dir=language==='ar'?'rtl':'auto';}}
        else el.textContent=text;
        return el;
    }
    function bubble(text,role,html=null,language=null){
        thread.append(makeBubble(text,role,html,language));thread.scrollTop=thread.scrollHeight;
    }
    const historyStatus=document.getElementById('admin-ai-history-status'),older=document.getElementById('admin-ai-history-older'),clearHistory=document.getElementById('admin-ai-history-clear');
    function requestHeaders(){return {'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content};}
    function resetThread(){thread.replaceChildren(makeBubble(dict.admin_ai_welcome,'assistant'));}
    async function loadHistory(before=null){
        if(historyLoading)return;historyLoading=true;syncComposer();historyStatus.textContent=dict.admin_ai_history_loading;
        try{
            const url=new URL(@json(route('admin.assistant.history')),location.origin);if(before)url.searchParams.set('before',before);
            const response=await fetch(url,{credentials:'same-origin',headers:requestHeaders(),cache:'no-store'});
            const data=await response.json();if(!response.ok||!data.success||!Array.isArray(data.turns))throw Error('history');
            const previousHeight=thread.scrollHeight,fragment=document.createDocumentFragment();
            for(const turn of data.turns){
                fragment.append(makeBubble(turn.question,'user'),makeBubble(turn.answer,'assistant',turn.answer_html,turn.language));
            }
            if(before){thread.prepend(fragment);thread.scrollTop=thread.scrollHeight-previousHeight;}
            else if(data.turns.length){thread.replaceChildren(fragment);thread.scrollTop=thread.scrollHeight;}
            else resetThread();
            nextBefore=data.next_before??null;older.hidden=!nextBefore;historyLoaded=true;historyStatus.textContent=dict.admin_ai_history;
        }catch(_){historyStatus.textContent=dict.admin_ai_history_error;}
        finally{historyLoading=false;syncComposer();}
    }
    older.addEventListener('click',()=>{if(nextBefore&&!busy)loadHistory(nextBefore);});
    clearHistory.addEventListener('click',async()=>{
        if(busy||historyLoading||!window.confirm(dict.admin_ai_history_confirm))return;
        historyLoading=true;syncComposer();
        try{
            const response=await fetch(@json(route('admin.assistant.history.clear')),{method:'POST',credentials:'same-origin',headers:requestHeaders(),body:JSON.stringify({confirm:true})});
            const data=await response.json();if(!response.ok||!data.success)throw Error('clear');
            resetThread();nextBefore=null;older.hidden=true;historyStatus.textContent=dict.admin_ai_history_cleared;
        }catch(_){historyStatus.textContent=dict.admin_ai_history_error;}
        finally{historyLoading=false;syncComposer();}
    });
    form.addEventListener('submit',async event=>{
        event.preventDefault();
        if(!scopeLocked||voiceState!=='closed'||historyLoading)return;
        if(busy){abort?.abort();return;}
        const question=input.value.trim();
        if(selectedFile){
            // Never send attachment bytes, filenames, or imported values to the server or provider.
            const local=selectedFile;
            bubble(local.name,'user');
            const reply=document.createElement('div');reply.className='admin-ai-bubble';reply.dataset.role='assistant';
            const heading=document.createElement('strong');heading.textContent=dict.admin_ai_file_summary;reply.append(heading);
            const ul=document.createElement('ul');for(const [key,value] of local.pairs){const li=document.createElement('li');li.textContent=dict[metrics[key]]+': '+value.toLocaleString(document.documentElement.lang);ul.append(li);}reply.append(ul);
            const note=document.createElement('p');note.textContent=dict.admin_ai_file_local;reply.append(note);thread.append(reply);thread.scrollTop=thread.scrollHeight;
            clearFile();error.textContent='';syncComposer();return;
        }
        if(!question)return;
        busy=true;abort=new AbortController();dialog.dataset.busy='true';syncComposer();error.textContent=dict.admin_ai_loading;const typing=document.createElement('div');typing.className='admin-ai-typing';typing.setAttribute('aria-hidden','true');typing.innerHTML='<i></i><i></i><i></i>';
        bubble(question,'user');thread.append(typing);thread.scrollTop=thread.scrollHeight;input.value='';syncComposer();
        try{
            const res=await fetch(@json(route('admin.assistant.ask')),{method:'POST',signal:abort.signal,credentials:'same-origin',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name="csrf-token"]').content},body:JSON.stringify({message:question,context:'admin_operations'})});
            const data=await res.json().catch(()=>({}));
            if(!res.ok||!data.success){error.textContent=data.code==='private_input'?dict.admin_ai_private_input:(data.code==='out_of_scope'?dict.admin_ai_scope_error:dict.admin_ai_unavailable);input.value=question;return;}
            typing.remove();bubble(data.answer,'assistant',data.answer_html,data.language);error.textContent='';if(data.id)historyStatus.textContent=dict.admin_ai_history_saved;
            if(Number.isFinite(data.usage?.total_tokens)){const note=document.createElement('p');note.className='text-[11px] text-ink-600';note.textContent=dict.admin_ai_tokens+': '+data.usage.total_tokens.toLocaleString(document.documentElement.lang);thread.append(note);}
        }catch(e){error.textContent=e.name==='AbortError'?dict.admin_ai_stopped:dict.admin_ai_unavailable;input.value=question;}
        finally{typing.remove();busy=false;abort=null;delete dialog.dataset.busy;syncComposer();thread.scrollTop=thread.scrollHeight;}
    });
})();
</script>
@endpush
