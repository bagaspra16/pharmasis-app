{{-- Urgency assessment from TriageService; emergency action is always first. --}}
<template x-for="t in [{{ $expr }}].filter(Boolean)" :key="t.category + t.title">
    <article class="mc-emergency-sheet" :dir="reportLocale() === 'ar' ? 'rtl' : 'ltr'" role="alert">
        <header class="mc-emergency-heading">
            <div class="min-w-0 flex-1">
                <span class="mc-urgency-badge" :data-level="reportUrgency().level"><span class="mc-urgency-dot" :data-level="reportUrgency().level" aria-hidden="true"></span><span x-text="reportUrgency().label"></span></span>
                <h3 x-text="t.title"></h3>
                <p x-text="t.meaning"></p>
                <p class="font-semibold mt-2" x-show="t.category === 'emergency'" x-text="reportLabel('report_emergency_local_action','Contact local emergency services or go to the nearest emergency department now. Do not wait for this app.')"></p>
            </div>
            <a x-show="t.category === 'emergency' && reportEmergencyContact()" :href="reportEmergencyContact() ? 'tel:' + reportEmergencyContact().number : null" class="mc-emergency-action">
                <svg class="w-5 h-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 5a2 2 0 012-2h3l2 5-2 2a14 14 0 006 6l2-2 5 2v3a2 2 0 01-2 2A16 16 0 013 5Z" stroke-linecap="round" stroke-linejoin="round"/></svg>
                <span x-text="reportLabel('report_emergency_call_action','Call emergency services') + ' · ' + (reportEmergencyContact()?.number || '') + ' (' + (reportEmergencyContact()?.country || '') + ')'"></span>
            </a>
        </header>
        <div class="mc-emergency-body">
            <p x-show="!t.reviewed" class="font-semibold" x-text="t.labels?.unreviewed"></p>
            <div x-show="t.next_steps?.length">
                <h4 x-text="t.labels?.steps"></h4>
                <ol><template x-for="(step,i) in (t.next_steps || [])" :key="i"><li x-text="step"></li></template></ol>
            </div>
            <div x-show="t.reasons?.length">
                <h4 x-text="t.labels?.why"></h4>
                <ul><template x-for="(reason,i) in (t.reasons || [])" :key="i"><li x-text="reason"></li></template></ul>
            </div>
            <div x-show="t.missing?.length">
                <h4 x-text="t.labels?.unknown"></h4>
                <ul><template x-for="(gap,i) in (t.missing || [])" :key="i"><li x-text="gap"></li></template></ul>
            </div>
            <p x-show="t.watch_for" class="font-semibold" x-text="t.watch_for"></p>
        </div>
        <footer class="mc-emergency-foot">
            <p x-show="t.sources?.length"><strong x-text="t.labels?.basis + ': '"></strong><template x-for="src in (t.sources || [])" :key="src.url"><a :href="src.url" target="_blank" rel="noopener noreferrer" class="underline me-2" x-text="src.title"></a></template></p>
            <p x-text="t.labels?.not_diagnosis"></p>
        </footer>
    </article>
</template>
