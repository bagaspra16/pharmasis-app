{{-- Urgency assessment from TriageService. $expr: Alpine expression yielding it. --}}
<template x-for="t in [{{ $expr }}].filter(Boolean)" :key="t.category + t.title">
    <div class="text-left">
        {{-- Raised Pharmasis Dossier Tab Ear --}}
        <div class="flex items-end">
            <div class="dossier-tab-ear active inline-flex items-center gap-2"
                :style="t.category === 'emergency'
                    ? 'border-color: rgba(190,18,60,0.35);'
                    : (t.category === 'urgent' ? 'border-color: rgba(217,119,6,0.35);' : '')">
                <span class="w-2 h-2 rounded-full flex-shrink-0"
                    :class="{
                        'bg-rose-700': t.category === 'emergency',
                        'bg-amber-600': t.category === 'urgent',
                        'bg-emerald-600': t.category === 'routine',
                        'bg-slate-400': t.category === 'unable_to_assess'
                    }"></span>
                <span class="text-[10px] font-bold uppercase tracking-[0.14em]"
                    :class="{
                        'text-rose-800': t.category === 'emergency',
                        'text-amber-800': t.category === 'urgent',
                        'text-emerald-800': t.category === 'routine',
                        'text-ink-500': t.category === 'unable_to_assess'
                    }"
                    x-text="t.labels.heading"></span>
            </div>
        </div>

        {{-- Pharmasis Glassmorphic Clinical Dossier Sheet --}}
        <section role="status" class="dossier-binder-sheet overflow-hidden"
            :style="t.category === 'emergency'
                ? 'border-color: rgba(190,18,60,0.28); box-shadow: 0 20px 48px rgba(15,23,42,0.08), 0 1px 0 rgba(255,255,255,0.95) inset;'
                : (t.category === 'urgent' ? 'border-color: rgba(217,119,6,0.28);' : '')">

            {{-- Unreviewed rules indicator --}}
            <p x-show="!t.reviewed"
                class="px-6 py-2 text-xs font-semibold text-amber-900 bg-amber-50/90 border-b border-amber-200/80"
                x-text="t.labels.unreviewed"></p>

            {{-- Editorial Clinical Header --}}
            <div class="px-6 sm:px-8 pt-6 pb-5 border-b border-slate-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-5"
                :style="t.category === 'emergency'
                    ? 'background: linear-gradient(135deg, rgba(255,241,242,0.55) 0%, rgba(255,255,255,0.92) 60%);'
                    : (t.category === 'urgent'
                        ? 'background: linear-gradient(135deg, rgba(255,251,235,0.6) 0%, rgba(255,255,255,0.92) 60%);'
                        : (t.category === 'routine'
                            ? 'background: linear-gradient(135deg, rgba(236,253,245,0.55) 0%, rgba(255,255,255,0.92) 60%);'
                            : 'background: rgba(248,250,252,0.7);'))">
                <div class="min-w-0 flex-1">
                    <h3 class="font-display text-2xl sm:text-[1.85rem] text-ink-900 leading-tight tracking-tight"
                        x-text="t.title"></h3>
                    <p class="text-sm sm:text-[15px] text-ink-700 leading-relaxed mt-1.5" x-text="t.meaning"></p>
                </div>

                <a x-show="t.category === 'emergency'" :href="'tel:' + t.number"
                    class="inline-flex items-center justify-center gap-2.5 rounded-full px-6 py-3 text-sm font-bold text-white transition-all hover:scale-[1.02] active:scale-[0.98] flex-shrink-0"
                    style="background: linear-gradient(135deg, #9f1239 0%, #881337 100%); box-shadow: 0 8px 22px rgba(159,18,57,0.28), 0 1px 0 rgba(255,255,255,0.2) inset;">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                    </svg>
                    <span class="font-mono tracking-tight" x-text="t.labels.call_button + ' ' + t.number"></span>
                </a>
            </div>

            {{-- Body --}}
            <div class="px-6 sm:px-8 py-5 space-y-5">
                {{-- Immediate Action Protocol --}}
                <div x-show="t.next_steps.length">
                    <h4 class="text-[10px] font-bold uppercase tracking-[0.16em] text-ink-400 mb-2.5"
                        x-text="t.labels.steps"></h4>
                    <ol class="divide-y divide-slate-100 border-y border-slate-100">
                        <template x-for="(step, idx) in t.next_steps" :key="step">
                            <li class="py-3 flex items-baseline gap-3.5 text-sm text-ink-800">
                                <span class="font-mono text-[11px] font-semibold flex-shrink-0"
                                    :class="{
                                        'text-rose-700': t.category === 'emergency',
                                        'text-amber-700': t.category === 'urgent',
                                        'text-primary-dark': t.category === 'routine',
                                        'text-ink-400': t.category === 'unable_to_assess'
                                    }"
                                    x-text="String(idx + 1).padStart(2, '0')"></span>
                                <span class="leading-relaxed" x-text="step"></span>
                            </li>
                        </template>
                    </ol>
                </div>

                {{-- Reported Warning Signs --}}
                <div x-show="t.reasons.length" class="border-l-2 border-rose-700/70 pl-4 py-0.5 space-y-2">
                    <h4 class="text-[10px] font-bold uppercase tracking-[0.16em] text-rose-800" x-text="t.labels.why"></h4>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="reason in t.reasons" :key="reason">
                            <span class="inline-flex items-center px-3 py-1 rounded-full bg-rose-50/80 border border-rose-200/80 text-xs font-medium text-rose-900"
                                x-text="reason"></span>
                        </template>
                    </div>
                </div>

                {{-- Unassessed Information --}}
                <div x-show="t.missing.length" class="border-l-2 border-slate-300 pl-4 py-0.5 space-y-1.5">
                    <h4 class="text-[10px] font-bold uppercase tracking-[0.16em] text-ink-500" x-text="t.labels.unknown"></h4>
                    <ul class="space-y-1 text-xs sm:text-sm text-ink-700">
                        <template x-for="gap in t.missing" :key="gap">
                            <li class="flex items-start gap-2">
                                <span class="w-1 h-1 rounded-full bg-slate-400 mt-2 flex-shrink-0"></span>
                                <span x-text="gap"></span>
                            </li>
                        </template>
                    </ul>
                </div>

                {{-- Watch-for safety guidance --}}
                <p x-show="t.watch_for"
                    class="rounded-2xl bg-slate-50/80 border border-slate-200/70 px-4 py-3 text-xs sm:text-sm font-medium text-ink-800 leading-relaxed"
                    x-text="t.watch_for"></p>
            </div>

            {{-- Clinical Basis & Non-Diagnosis Footer --}}
            <div class="px-6 sm:px-8 py-3.5 bg-slate-50/60 border-t border-slate-100 space-y-1">
                <p x-show="t.sources.length" class="text-xs text-ink-500 flex flex-wrap items-center gap-x-2 gap-y-1">
                    <span class="font-semibold text-ink-700" x-text="t.labels.basis + ':'"></span>
                    <template x-for="s in t.sources" :key="s.url">
                        <a :href="s.url" target="_blank" rel="noopener noreferrer"
                            class="underline decoration-slate-300 hover:decoration-primary hover:text-primary-dark transition-colors"
                            x-text="s.title"></a>
                    </template>
                </p>
                <p class="text-[11px] text-ink-400 leading-relaxed" x-text="t.labels.not_diagnosis"></p>
            </div>
        </section>
    </div>
</template>
