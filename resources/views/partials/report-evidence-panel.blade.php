{{-- Report-specific evidence view: show matched excerpts and sources first.
     A citation match is not clinical validation. Coverage and critical gaps remain visible.
     Unmatched and contradictory claims can be inspected separately. --}}
<template x-for="ev in [{{ $expr }}].filter(Boolean)" :key="ev.status + ev.summary.total">
    <section x-data="{ openOther: false }" x-show="reportEvidenceHasReferences(ev)" x-cloak class="mc-report-section mc-report-source-section" :aria-label="ev.labels.title">
        <h3 x-text="ev.labels.title"></h3>

        <h4 x-show="ev.claims.some(c => (c.status === 'supported' && !c.contradicts?.length && reportSafeGeneratedText(c.text) === c.text && (c.supports || []).some(q => q.quote && reportEvidenceSources(ev).some(source => source.id === q.source && source.url))))" x-text="reportLabel('report_matched_claims', 'Statements with matching source excerpts')"></h4>
        <ul x-show="ev.claims.some(c => (c.status === 'supported' && !c.contradicts?.length && reportSafeGeneratedText(c.text) === c.text && (c.supports || []).some(q => q.quote && reportEvidenceSources(ev).some(source => source.id === q.source && source.url))))" class="mc-report-differential">
            <template x-for="c in ev.claims.filter(c => (c.status === 'supported' && !c.contradicts?.length && reportSafeGeneratedText(c.text) === c.text && (c.supports || []).some(q => q.quote && reportEvidenceSources(ev).some(source => source.id === q.source && source.url))))" :key="c.id">
                <li>
                    <p class="font-semibold" x-text="reportSafeGeneratedText(c.text)"></p>
                    <p class="mc-report-muted" x-show="c.level" x-text="ev.labels.level[c.level]"></p>
                    <template x-for="q in (c.supports || [])" :key="q.source + q.quote">
                        <div class="mc-report-citation mt-2">
                            <p class="mc-report-muted" x-text="'[' + q.source + '] ' + (reportSafeGeneratedText(q.quote) === q.quote ? '“' + q.quote + '”' : reportSafeGeneratedText(q.quote))"></p>
                            <template x-if="reportEvidenceSources(ev).find(s => s.id === q.source)?.url">
                                <a class="mc-report-link" :href="reportEvidenceSources(ev).find(s => s.id === q.source).url"
                                    target="_blank" rel="noopener noreferrer"
                                    x-text="reportEvidenceSources(ev).find(s => s.id === q.source).title"></a>
                            </template>
                        </div>
                    </template>
                </li>
            </template>
        </ul>

        <div x-show="reportEvidenceSources(ev).length" class="mt-4">
            <h4 x-text="ev.labels.references"></h4>
            <ol class="mc-report-reference-list">
                <template x-for="s in reportEvidenceSources(ev)" :key="s.id">
                    <li>
                        <span class="font-semibold" x-text="'[' + s.id + '] '"></span>
                        <a :href="s.url" class="mc-report-link" target="_blank" rel="noopener noreferrer" x-text="s.title"></a>
                        <p class="mc-report-muted"
                            x-text="[s.publisher, s.date ? (ev.labels.date_kind[s.date_kind] || '') + ' ' + s.date : ev.labels.no_date, ev.labels.tier[s.tier]].filter(Boolean).join(' · ')"></p>
                        <p x-show="s.stale" class="mc-report-muted font-semibold" x-text="ev.labels.stale"></p>
                    </li>
                </template>
            </ol>
        </div>

        <div class="mc-report-evidence-scope">
            <p role="status" x-text="ev.labels.status[ev.status]"></p>
            <p x-show="ev.summary.total">
                <strong x-text="ev.summary.supported + ' / ' + ev.summary.total"></strong>
                <span x-text="ev.labels.count"></span>
            </p>
            <p x-show="ev.summary.critical_unsupported" class="font-semibold">
                <strong x-text="ev.summary.critical_unsupported"></strong>
                <span x-text="ev.labels.critical_warning"></span>
            </p>
        </div>

        <div x-show="ev.claims.some(c => !(c.status === 'supported' && !c.contradicts?.length && reportSafeGeneratedText(c.text) === c.text && (c.supports || []).some(q => q.quote && reportEvidenceSources(ev).some(source => source.id === q.source && source.url))))" class="mt-3">
            <button type="button" @click="openOther = !openOther" :aria-expanded="openOther.toString()"
                class="mc-report-link" x-text="reportLabel('report_other_claims', 'Other statements and evidence limitations') + (openOther ? ' −' : ' +')"></button>
            <ul x-show="openOther" x-cloak class="mc-report-differential mt-3">
                <template x-for="c in ev.claims.filter(c => !(c.status === 'supported' && !c.contradicts?.length && reportSafeGeneratedText(c.text) === c.text && (c.supports || []).some(q => q.quote && reportEvidenceSources(ev).some(source => source.id === q.source && source.url))))" :key="c.id">
                    <li>
                        <p x-text="reportSafeGeneratedText(c.text)"></p>
                        <p class="mc-report-muted font-semibold">
                            <span x-text="ev.labels.claim[c.status]"></span>
                            <span x-show="c.critical" x-text="' · ' + ev.labels.critical"></span>
                        </p>
                        <template x-for="q in (c.supports || [])" :key="'support-' + q.source + q.quote">
                            <div class="mc-report-citation mt-2">
                                <p class="mc-report-muted" x-text="'[' + q.source + '] ' + (reportSafeGeneratedText(q.quote) === q.quote ? '“' + q.quote + '”' : reportSafeGeneratedText(q.quote))"></p>
                                <template x-if="reportEvidenceSources(ev).find(source => source.id === q.source)?.url">
                                    <a class="mc-report-link" :href="reportEvidenceSources(ev).find(source => source.id === q.source).url"
                                        target="_blank" rel="noopener noreferrer" x-text="reportEvidenceSources(ev).find(source => source.id === q.source).title"></a>
                                </template>
                            </div>
                        </template>
                        <template x-for="q in (c.contradicts || [])" :key="'contradict-' + q.source + q.quote">
                            <div class="mc-report-citation mt-2">
                                <p class="mc-report-muted" x-text="ev.labels.against + ' [' + q.source + '] ' + (reportSafeGeneratedText(q.quote) === q.quote ? '“' + q.quote + '”' : reportSafeGeneratedText(q.quote))"></p>
                                <template x-if="reportEvidenceSources(ev).find(s => s.id === q.source)?.url">
                                    <a class="mc-report-link" :href="reportEvidenceSources(ev).find(s => s.id === q.source).url"
                                        target="_blank" rel="noopener noreferrer" x-text="reportEvidenceSources(ev).find(s => s.id === q.source).title"></a>
                                </template>
                            </div>
                        </template>
                    </li>
                </template>
            </ul>
        </div>

        <p class="mc-report-muted mt-3">
            <span x-text="ev.labels.method"></span>
            <span x-text="ev.labels.checked_on + ' ' + ev.checked_at + '.'"></span>
        </p>
    </section>
</template>
