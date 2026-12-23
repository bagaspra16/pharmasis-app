@extends('layouts.app')

@section('title', 'Drug Interaction Checker')

@section('meta_description', 'Review potential medicine interactions and supporting reference information before speaking with a healthcare professional.')

@push('head')
<style>
    .ix-workspace .ix-panel { background: #fff; border: 1px solid #dce8e7; border-radius: 18px; }
    .ix-workspace .ix-eyebrow { letter-spacing: .14em; font-size: 11px; font-weight: 600; text-transform: uppercase; color: #0f766e; }
    .ix-workspace button:focus-visible, .ix-workspace a:focus-visible, .ix-workspace input:focus-visible { outline: 2px solid #0f766e; outline-offset: 2px; }
    .ix-workspace button:disabled { cursor: not-allowed; }
    @media (prefers-reduced-motion: reduce) { .ix-workspace * { animation: none !important; transition: none !important; } }
</style>
@endpush

@section('content')
<div class="ix-workspace max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-24 sm:pt-28 pb-12" x-data="interactionChecker()">
    <header class="border-b border-teal-900/10 pb-7 mb-7 sm:mb-9">
        <div class="flex flex-wrap justify-between items-end gap-5">
            <div class="max-w-3xl">
                <p class="ix-eyebrow mb-3" x-text="t('eyebrow')">Pharmasis / MediCombo</p>
                <h1 class="font-display text-4xl sm:text-5xl md:text-6xl tracking-tight leading-[1.05]"><span x-text="t('heading')">Medicine interactions</span><span class="italic text-teal-700">.</span></h1>
                <p class="mt-3 text-sm sm:text-base leading-relaxed text-slate-600 max-w-2xl" x-text="t('intro')">Review potential interactions between medicines, understand the available evidence, and prepare questions for your pharmacist or doctor.</p>
            </div>
            <div class="border-l border-teal-900/15 pl-4 text-sm text-slate-600"><strong class="block text-teal-900" x-text="t('range')">2–10 medicines</strong><span x-text="t('method')">Pair-by-pair reference review</span></div>
        </div>
    </header>
    <div>
        <div class="grid grid-cols-1 lg:grid-cols-[minmax(0,380px)_minmax(0,1fr)] gap-6 items-start">

            {{-- LEFT: Input Panel (sticky) --}}
            <div class="ix-panel min-w-0 lg:sticky lg:top-24 p-5 sm:p-6 space-y-5">

                <div>
                    <p class="ix-eyebrow mb-1" x-text="t('list')">01 / Your list</p>
                    <h2 class="font-display text-3xl leading-tight" x-text="t('add')">Add medicines</h2>
                </div>
                {{-- Drug Selector Input --}}
                <div>
                    <label for="ix-search" class="block text-sm font-semibold text-slate-700 mb-2">
                        <span x-text="t('label')">Medicine or active ingredient</span>
                    </label>

                    <div class="relative" @click.outside="open = false"
                        @keydown.escape.window="open = false">
                        <div class="relative">
                            <input id="ix-search" type="search" x-model="query" @input.debounce.300ms="fetchSuggestions()"
                                @focus="if(query.length >= 2) open = true" @keydown.arrow-down.prevent="focusNext()"
                                @keydown.arrow-up.prevent="focusPrev()" @keydown.enter.prevent="selectFocused()"
                                :disabled="selectedDrugs.length >= 10 || isChecking" placeholder="Search medicines..." :placeholder="t('placeholder')"
                                class="w-full pl-11 pr-10 py-3.5 text-sm bg-[#f7faf9] border border-slate-300 rounded-xl focus:outline-none focus:border-teal-700 transition-colors placeholder:text-slate-500"
                                autocomplete="off" role="combobox" aria-autocomplete="list" :aria-expanded="open" aria-controls="ix-suggestions" :aria-activedescendant="open && focusedIdx >= 0 ? 'ix-option-' + focusedIdx : null" />
                            <svg class="absolute left-4 top-3.5 w-5 h-5 text-slate-400 pointer-events-none" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                            </svg>
                            <div x-show="isSearching" class="absolute right-4 top-3.5">
                                <svg class="animate-spin w-4 h-4 text-primary" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                        stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor"
                                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                                </svg>
                            </div>
                        </div>

                        {{-- Autocomplete Dropdown --}}
                        <div id="ix-suggestions" role="listbox" x-show="open && suggestions.length > 0" x-cloak
                            class="absolute top-full left-0 right-0 mt-2 bg-white rounded-2xl shadow-xl border border-slate-100 overflow-hidden z-50 max-h-72 overflow-y-auto">
                            <template x-for="(drug, idx) in suggestions" :key="drug.id">
                                <button type="button" role="option" :id="'ix-option-' + idx" :aria-selected="focusedIdx === idx" @click="addDrug(drug)"
                                    :class="focusedIdx === idx ? 'bg-primary/5' : 'hover:bg-slate-50'"
                                    class="w-full flex items-center gap-3 px-4 py-3 text-left border-b border-slate-50 last:border-0 transition-colors focus:outline-none">
                                    <div
                                        class="w-9 h-9 rounded-xl bg-primary/10 flex items-center justify-center flex-shrink-0 border border-primary/10">
                                        <span class="text-xs font-bold text-primary uppercase"
                                            x-text="drug.alpha_index || drug.name?.charAt(0) || '?'"></span>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <p class="text-sm font-semibold text-slate-800 truncate" x-text="drug.name"></p>
                                        <p class="text-xs text-slate-400 truncate"
                                            x-text="[drug.generic_name, drug.drug_class].filter(Boolean).join(' · ')">
                                        </p>
                                    </div>
                                    <svg class="w-4 h-4 text-primary/60 flex-shrink-0" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 4v16m8-8H4"></path>
                                    </svg>
                                </button>
                            </template>
                        </div>
                        <div x-show="open && suggestions.length === 0 && !isSearching && query.length >= 2" x-cloak
                            class="absolute top-full left-0 right-0 mt-2 bg-white rounded-2xl shadow-xl border border-slate-100 px-4 py-6 text-center z-50 text-sm text-slate-500">
                            <span x-text="t(searchError || 'no_match')"></span>
                        </div>
                    </div>
                </div>

                <p x-show="searchSource === 'openfda'" x-cloak class="text-xs text-slate-600" x-text="t('source_openfda')">Source: OpenFDA · local catalog unavailable; coverage may be limited.</p>
                {{-- Selected Drugs List --}}
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <label class="block text-sm font-semibold text-slate-700">
                            <span x-text="t('selected')">Selected Medicines</span>
                            <span class="ml-1.5 px-1.5 py-0.5 bg-primary/10 text-primary rounded-full text-xs"
                                x-text="selectedDrugs.length + '/10'"></span>
                        </label>
                        <button x-show="selectedDrugs.length > 0" @click="clearDrugs()" :disabled="isChecking"
                            class="text-xs text-slate-400 hover:text-rose-500 transition-colors font-medium"><span x-text="t('clear')">Clear all</span></button>
                    </div>

                    {{-- Empty state --}}
                    <div x-show="selectedDrugs.length === 0"
                        class="border border-dashed border-slate-300 rounded-xl p-5 text-center bg-slate-50">
                        <div class="w-9 h-9 bg-white rounded-lg flex items-center justify-center mx-auto mb-2 border border-slate-200">
                            <svg class="w-5 h-5 text-slate-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4"></path>
                            </svg>
                        </div>
                        <p class="text-sm font-semibold text-slate-700" x-text="t('none')">No medicines selected</p>
                        <p class="text-xs text-slate-600 mt-1" x-text="t('add_two')">Add at least two medicines above</p>
                    </div>

                    {{-- Chips stacked vertically --}}
                    <div class="space-y-2" x-show="selectedDrugs.length > 0">
                        <template x-for="(drug, index) in selectedDrugs" :key="drug.id">
                            <div
                                class="flex items-center gap-3 px-3 py-3 border-b border-slate-200 group">
                                <div
                                    class="w-8 h-8 rounded-xl bg-primary/10 flex items-center justify-center flex-shrink-0">
                                    <span class="text-xs font-bold text-primary uppercase"
                                        x-text="drug.alpha_index || drug.name?.charAt(0) || '?'"></span>
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-semibold text-slate-800 truncate" x-text="drug.name"></p>
                                    <p class="text-xs text-slate-400 truncate"
                                        x-text="drug.drug_class || drug.generic_name || t('medicine')"></p>
                                </div>
                                <button @click="removeDrug(index)" :disabled="isChecking" :aria-label="t('remove', { name: drug.name })"
                                    class="w-10 h-10 rounded-lg hover:bg-rose-50 flex items-center justify-center transition-colors flex-shrink-0">
                                    <svg class="w-3.5 h-3.5 text-rose-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- Check Button --}}
                <button @click="checkInteractions()" :disabled="selectedDrugs.length < 2 || isChecking"
                    :class="selectedDrugs.length < 2 ? 'cursor-not-allowed bg-slate-100 text-slate-600' : 'bg-teal-800 hover:bg-teal-900 text-white'"
                    class="w-full min-h-[48px] py-3 font-semibold text-sm rounded-xl transition-colors flex items-center justify-center gap-3">
                    <template x-if="!isChecking">
                        <span class="flex items-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2">
                                </path>
                            </svg>
                            <span x-text="t('review')">Review interactions</span>
                        </span>
                    </template>
                    <template x-if="isChecking">
                        <span class="flex items-center gap-2 text-white">
                            <svg class="animate-spin w-5 h-5" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="t('reviewing_refs')">Reviewing references…</span>
                        </span>
                    </template>
                </button>

                <p class="text-xs text-slate-600 text-center" x-text="selectedDrugs.length >= 2 ? t('pairs', { n: selectedDrugs.length * (selectedDrugs.length - 1) / 2 }) : t('continue')"></p>
            </div>

            {{-- RIGHT: Results Panel --}}
            <div class="ix-panel min-w-0 p-5 sm:p-7 space-y-5">

                <div class="flex justify-between items-start flex-wrap gap-3">
                    <div><p class="ix-eyebrow mb-1" x-text="t('review_section')">02 / Review</p><h2 class="font-display text-3xl leading-tight" x-text="t('findings')">Interaction findings</h2></div>
                    <span class="rounded-full border border-slate-200 px-3 py-1 text-xs text-slate-600" x-text="isChecking ? t('reviewing') : (hasChecked && results ? t('results') : t('not_reviewed'))"></span>
                </div>
                <div x-show="error && !isChecking" x-cloak role="alert" class="rounded-xl border border-slate-200 bg-white p-4 sm:p-5 flex items-start gap-3">
                    <svg aria-hidden="true" class="mt-0.5 h-5 w-5 shrink-0 text-teal-800" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg>
                    <div class="min-w-0 flex-1">
                        <h3 class="text-sm font-semibold text-ink-900" x-text="t('review_incomplete')">Review not completed</h3>
                        <p x-show="error && !isLocalizedError()" class="mt-1 text-xs text-slate-600" x-text="t('service_detail')">Service message (original language):</p>
                        <p class="mt-1 text-sm leading-relaxed text-slate-700" x-text="errorMessage()"></p>
                        <button type="button" @click="checkInteractions()" :disabled="selectedDrugs.length < 2" class="mt-3 min-h-[44px] px-4 rounded-lg bg-[#0b3b40] text-sm font-semibold text-white hover:bg-teal-900 disabled:opacity-60 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700" x-text="t('try_again')">Try again</button>
                    </div>
                </div>
                {{-- Default Empty State --}}
                <div x-show="!hasChecked && !error" class="flex flex-col items-center justify-center min-h-[240px] px-4 py-8 text-center">
                    <div class="flex items-center justify-center mb-3">
                        <svg class="w-8 h-8 text-teal-800" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z">
                            </path>
                        </svg>
                    </div>
                    <h3 class="font-display text-2xl text-slate-800 mb-2" x-text="t('starter')">Start with your medicine list</h3>
                    <p class="text-sm text-slate-600 max-w-sm leading-relaxed" x-text="t('starter_desc')">Select at least two medicines to see potential interactions, risk categories, and reference coverage.</p>
                </div>

                {{-- Skeleton --}}
                <div x-show="hasChecked && isChecking" x-cloak role="status" aria-label="Reviewing references" :aria-label="t('reviewing_refs')" class="space-y-4 animate-pulse">
                    <div class="h-28 bg-slate-200 rounded-2xl"></div>
                    <div class="h-16 bg-slate-100 rounded-2xl"></div>
                    <div class="h-16 bg-slate-100 rounded-2xl"></div>
                    <div class="h-16 bg-slate-100 rounded-2xl"></div>
                </div>

                {{-- Real Results --}}
                <div x-show="hasChecked && !isChecking && results" x-cloak class="space-y-5">

                    {{-- Overall Risk Banner --}}
                    <div :class="getRiskColor(results?.overall_risk, 'banner')"
                        class="rounded-2xl p-5 flex items-center gap-5 transition-colors duration-500">
                        <div :class="getRiskColor(results?.overall_risk, 'icon-bg')"
                            class="w-14 h-14 rounded-xl flex items-center justify-center flex-shrink-0">
                            <svg :class="getRiskColor(results?.overall_risk, 'icon-text')" class="w-7 h-7" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                </path>
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span :class="getRiskColor(results?.overall_risk, 'badge')"
                                    class="text-xs font-bold uppercase tracking-widest px-2 py-0.5 rounded-full"
                                    x-text="riskLabel(results?.overall_risk)"></span>
                                <span class="text-xs text-slate-500" x-text="t('overall')">Overall Risk</span>
                            </div>
                            <p class="font-display text-slate-900 text-2xl"
                                x-text="getRiskTitle(results?.overall_risk)"></p>
                            <p class="text-sm text-slate-600 mt-0.5">
                                <span x-show="results?.coverage_status === 'full'" x-text="t('coverage_full')">Relevant label text found for each reviewed pair. This is not clinical validation.</span>
                                <span x-show="results?.coverage_status === 'partial'" x-text="t('coverage_partial')">Some pairs have relevant label text. Other findings are unverified AI inferences.</span>
                                <span x-show="results?.coverage_status === 'none'" x-text="t('coverage_none')">No direct label matches were found. Risk cannot be ruled out.</span>
                            </p>
                        </div>
                    </div>

                    <p x-show="results?.db_offline" class="text-xs text-slate-700" x-text="t('local_unavailable')">Local catalog unavailable. Reference coverage may be limited.</p>
                    <div x-show="(results?.duplicate_ingredients || []).length" class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-950">
                        <h3 class="font-semibold" x-text="t('duplicate')">Possible duplicate active ingredients</h3>
                        <template x-for="item in (results?.duplicate_ingredients || [])" :key="item.ingredient">
                            <p class="mt-1" x-text="item.ingredient + ': ' + item.drugs.join(', ')"></p>
                        </template>
                        <p class="mt-2 text-xs" x-text="t('verify_pharmacist')">Ask a pharmacist to verify the medicines on your list.</p>
                    </div>
                    {{-- Pairwise Breakdown --}}
                    <div>
                        <p class="text-xs font-bold text-slate-500 uppercase tracking-widest mb-3"><span x-text="t('pairwise')">Pairwise Breakdown</span>
                        </p>
                        <div class="space-y-2">
                            <template x-for="(pair, idx) in (results?.pairs || [])" :key="idx">
                                <div x-data="{ expanded: false }"
                                    class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                                    <button @click="expanded = !expanded" :aria-expanded="expanded"
                                        class="w-full px-4 py-4 flex flex-wrap sm:flex-nowrap items-center justify-between text-left gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div :class="getRiskColor(pair.risk_level, 'dot')"
                                                class="w-2.5 h-2.5 rounded-full flex-shrink-0"></div>
                                            <div class="min-w-0">
                                                <p class="text-sm font-semibold text-slate-800 break-words">
                                                    <span x-text="pair.drug_a"></span>
                                                    <span class="text-slate-300 font-light mx-2">×</span>
                                                    <span x-text="pair.drug_b"></span>
                                                </p>
                                                <p :class="getRiskColor(pair.risk_level, 'level-text')"
                                                    class="text-xs font-semibold capitalize"
                                                    x-text="riskLabel(pair.risk_level)"></p>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 flex-shrink-0">
                                            <span x-show="pair.coverage === 'ai_inferred' && !pair.failed"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-50 text-amber-600 text-xs font-semibold rounded-full whitespace-nowrap">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                                                    </path>
                                                </svg>
                                                <span x-text="t('inference')">Unverified inference</span>
                                            </span>
                                            <span x-show="pair.coverage === 'database' && !pair.failed"
                                                class="inline-flex items-center gap-1 px-2 py-0.5 bg-teal-50 text-teal-600 text-xs font-semibold rounded-full whitespace-nowrap">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor"
                                                    viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2" d="M5 13l4 4L19 7"></path>
                                                </svg>
                                                <span x-text="t('match')">Label-text match</span>
                                            </span>
                                            <span x-show="pair.failed" class="px-2 py-0.5 rounded-md bg-slate-100 text-xs font-semibold text-slate-700" x-text="t('pair_incomplete')">Review incomplete</span>
                                            <svg class="w-4 h-4 text-slate-300 transition-transform duration-200"
                                                :class="expanded ? 'rotate-180' : ''" fill="none" stroke="currentColor"
                                                viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M19 9l-7 7-7-7"></path>
                                            </svg>
                                        </div>
                                    </button>

                                    <div x-show="expanded" x-collapse x-cloak
                                        :class="getRiskColor(pair.risk_level, 'body-bg')"
                                        class="border-t border-slate-100">
                                        <div class="px-5 py-4">
                                            <p class="text-sm text-slate-700 leading-relaxed whitespace-pre-line break-words" x-text="pair.summary"></p>
                                            <p x-show="pair.coverage !== 'database' || pair.failed" class="mt-2 text-xs font-semibold text-slate-600" x-text="t('verification')">This finding needs independent verification.</p>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <p class="text-xs text-slate-600 leading-relaxed" x-text="t('source_language')">Medicine names, source excerpts, and clinical findings retain their original response language. They are not independently verified translations.</p>
                    @include('partials.evidence-panel', ['expr' => 'results?.evidence'])

                </div>

                    {{-- Disclaimer Strip --}}
                    <div class="flex items-start gap-3 pt-4 border-t border-slate-200">
                        <svg class="w-4 h-4 text-slate-300 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            <strong class="text-slate-800" x-text="t('info')">Informational only.</strong> <span x-text="t('disclaimer')">This reference review cannot establish that a combination is safe. Consult a pharmacist or doctor before changing medicines.</span>
                        </p>
                    </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    const interactionUi = {
    "en": {
        "eyebrow": "Pharmasis / MediCombo",
        "heading": "Medicine interactions",
        "intro": "Review potential interactions between medicines, understand the available evidence, and prepare questions for your pharmacist or doctor.",
        "range": "2–10 medicines",
        "method": "Pair-by-pair reference review",
        "list": "01 / Your list",
        "add": "Add medicines",
        "label": "Medicine or active ingredient",
        "placeholder": "Search medicines...",
        "no_match": "No matching reference entries returned. Try another name.",
        "search_error": "Reference search is temporarily unavailable. Please try again.",
        "source_openfda": "Source: OpenFDA · local catalog unavailable; coverage may be limited.",
        "selected": "Selected Medicines",
        "clear": "Clear all",
        "none": "No medicines selected",
        "add_two": "Add at least two medicines above",
        "medicine": "Medicine",
        "remove": "Remove {name}",
        "review": "Review interactions",
        "reviewing_refs": "Reviewing references…",
        "pairs": "{n} medicine pairs to review",
        "continue": "Add at least two medicines to continue",
        "review_section": "02 / Review",
        "findings": "Interaction findings",
        "reviewing": "Reviewing",
        "results": "Results",
        "not_reviewed": "Not yet reviewed",
        "review_incomplete": "Review not completed",
        "try_again": "Try again",
        "starter": "Start with your medicine list",
        "starter_desc": "Select at least two medicines to see potential interactions, risk categories, and reference coverage.",
        "overall": "Overall Risk",
        "risk_major": "Major risk",
        "risk_moderate": "Moderate risk",
        "risk_minor": "Minor risk",
        "risk_unknown": "Unknown risk",
        "title_major": "Potential major interaction",
        "title_moderate": "Potential moderate interaction",
        "title_minor": "Potential minor interaction",
        "title_unknown": "Risk not established",
        "coverage_full": "Relevant label text found for each reviewed pair. This is not clinical validation.",
        "coverage_partial": "Some pairs have relevant label text. Other findings are unverified AI inferences.",
        "coverage_none": "No direct label matches were found. Risk cannot be ruled out.",
        "local_unavailable": "Local catalog unavailable. Reference coverage may be limited.",
        "duplicate": "Possible duplicate active ingredients",
        "verify_pharmacist": "Ask a pharmacist to verify the medicines on your list.",
        "pairwise": "Pairwise Breakdown",
        "inference": "Unverified inference",
        "match": "Label-text match",
        "pair_incomplete": "Review incomplete",
        "verification": "This finding needs independent verification.",
        "info": "Informational only.",
        "disclaimer": "This reference review cannot establish that a combination is safe. Consult a pharmacist or doctor before changing medicines.",
        "review_unavailable": "Unable to review the selected medicines. Please try again.",
        "review_connection": "Unable to connect to the review service. Please try again.",
        "source_language": "Medicine names, source excerpts, and clinical findings retain their original response language. They are not independently verified translations.",
        "service_detail": "Service message (original language):"
    },
    "id": {
        "eyebrow": "Pharmasis / MediCombo",
        "heading": "Interaksi obat",
        "intro": "Tinjau potensi interaksi antarobat, pahami bukti yang tersedia, dan siapkan pertanyaan untuk apoteker atau dokter.",
        "range": "2–10 obat",
        "method": "Tinjauan referensi per pasangan obat",
        "list": "01 / Daftar obat",
        "add": "Tambahkan obat",
        "label": "Obat atau bahan aktif",
        "placeholder": "Cari obat...",
        "no_match": "Tidak ada referensi yang cocok. Coba nama lain.",
        "search_error": "Pencarian referensi sementara tidak tersedia. Silakan coba lagi.",
        "source_openfda": "Sumber: OpenFDA · katalog lokal tidak tersedia; cakupan mungkin terbatas.",
        "selected": "Obat yang dipilih",
        "clear": "Hapus semua",
        "none": "Belum ada obat yang dipilih",
        "add_two": "Tambahkan minimal dua obat di atas",
        "medicine": "Obat",
        "remove": "Hapus {name}",
        "review": "Tinjau interaksi",
        "reviewing_refs": "Meninjau referensi…",
        "pairs": "{n} pasangan obat untuk ditinjau",
        "continue": "Tambahkan minimal dua obat untuk melanjutkan",
        "review_section": "02 / Tinjauan",
        "findings": "Temuan interaksi",
        "reviewing": "Sedang ditinjau",
        "results": "Hasil",
        "not_reviewed": "Belum ditinjau",
        "review_incomplete": "Tinjauan belum selesai",
        "try_again": "Coba lagi",
        "starter": "Mulai dari daftar obat Anda",
        "starter_desc": "Pilih minimal dua obat untuk melihat potensi interaksi, kategori risiko, dan cakupan referensi.",
        "overall": "Risiko keseluruhan",
        "risk_major": "Risiko berat",
        "risk_moderate": "Risiko sedang",
        "risk_minor": "Risiko ringan",
        "risk_unknown": "Risiko belum diketahui",
        "title_major": "Potensi interaksi berat",
        "title_moderate": "Potensi interaksi sedang",
        "title_minor": "Potensi interaksi ringan",
        "title_unknown": "Risiko belum dapat dipastikan",
        "coverage_full": "Teks label yang relevan ditemukan untuk setiap pasangan yang ditinjau. Ini bukan validasi klinis.",
        "coverage_partial": "Beberapa pasangan memiliki teks label yang relevan. Temuan lainnya merupakan inferensi AI yang belum diverifikasi.",
        "coverage_none": "Tidak ditemukan kecocokan langsung pada label. Risiko tidak dapat dikesampingkan.",
        "local_unavailable": "Katalog lokal tidak tersedia. Cakupan referensi mungkin terbatas.",
        "duplicate": "Kemungkinan bahan aktif ganda",
        "verify_pharmacist": "Minta apoteker untuk memeriksa obat dalam daftar Anda.",
        "pairwise": "Rincian per pasangan obat",
        "inference": "Inferensi belum terverifikasi",
        "match": "Kecocokan teks label",
        "pair_incomplete": "Tinjauan tidak lengkap",
        "verification": "Temuan ini membutuhkan verifikasi independen.",
        "info": "Hanya informasi.",
        "disclaimer": "Tinjauan referensi ini tidak dapat memastikan keamanan kombinasi obat. Konsultasikan dengan apoteker atau dokter sebelum mengubah penggunaan obat.",
        "review_unavailable": "Tidak dapat meninjau obat yang dipilih. Silakan coba lagi.",
        "review_connection": "Tidak dapat terhubung ke layanan tinjauan. Silakan coba lagi.",
        "source_language": "Nama obat, kutipan sumber, dan temuan klinis tetap dalam bahasa respons aslinya. Terjemahannya tidak diverifikasi secara independen.",
        "service_detail": "Pesan layanan (bahasa asli):"
    },
    "ja": {
        "eyebrow": "Pharmasis / MediCombo",
        "heading": "医薬品の相互作用",
        "intro": "医薬品間の潜在的な相互作用と利用できる根拠を確認し、薬剤師や医師に相談するための質問を準備しましょう。",
        "range": "2～10 種類の医薬品",
        "method": "組み合わせごとの参考資料の確認",
        "list": "01 / 医薬品リスト",
        "add": "医薬品を追加",
        "label": "医薬品または有効成分",
        "placeholder": "医薬品を検索…",
        "no_match": "一致する参考資料が見つかりませんでした。別の名前で検索してください。",
        "search_error": "参考資料の検索は一時的に利用できません。再試行してください。",
        "source_openfda": "出典：OpenFDA · ローカルカタログは利用できません。検索範囲が限られる場合があります。",
        "selected": "選択した医薬品",
        "clear": "すべて解除",
        "none": "医薬品が選択されていません",
        "add_two": "上で少なくとも2種類の医薬品を追加してください",
        "medicine": "医薬品",
        "remove": "{name} を削除",
        "review": "相互作用を確認",
        "reviewing_refs": "参考資料を確認中…",
        "pairs": "確認する医薬品の組み合わせ：{n} 件",
        "continue": "続けるには少なくとも2種類の医薬品を追加してください",
        "review_section": "02 / 確認",
        "findings": "相互作用の確認結果",
        "reviewing": "確認中",
        "results": "結果",
        "not_reviewed": "未確認",
        "review_incomplete": "確認が完了していません",
        "try_again": "再試行",
        "starter": "医薬品リストから始めましょう",
        "starter_desc": "潜在的相互作用、リスク区分、参考資料の範囲を確認するには、少なくとも2種類の医薬品を選択してください。",
        "overall": "全体的なリスク",
        "risk_major": "重大なリスク",
        "risk_moderate": "中程度のリスク",
        "risk_minor": "軽度のリスク",
        "risk_unknown": "不明なリスク",
        "title_major": "重大な相互作用の可能性",
        "title_moderate": "中程度の相互作用の可能性",
        "title_minor": "軽度の相互作用の可能性",
        "title_unknown": "リスクは確定していません",
        "coverage_full": "確認した各組み合わせに関連するラベル記載が見つかりました。臨床検証ではありません。",
        "coverage_partial": "一部の組み合わせに関連するラベル記載があります。他の所見は未検証のAI推論です。",
        "coverage_none": "ラベル記載との直接の一致は見つかりませんでした。リスクを否定することはできません。",
        "local_unavailable": "ローカルカタログを利用できません。参考資料の範囲が限られる場合があります。",
        "duplicate": "有効成分が重複している可能性",
        "verify_pharmacist": "リストの医薬品を薬剤師に確認してもらってください。",
        "pairwise": "組み合わせごとの詳細",
        "inference": "未検証の推論",
        "match": "ラベル記載との一致",
        "pair_incomplete": "確認不完全",
        "verification": "この所見には独立した検証が必要です。",
        "info": "情報提供のみ。",
        "disclaimer": "この参考資料の確認によって組み合わせの安全性を確定することはできません。医薬品を変更する前に薬剤師または医師に相談してください。",
        "review_unavailable": "選択した医薬品を確認できませんでした。再試行してください。",
        "review_connection": "確認サービスに接続できません。再試行してください。",
        "source_language": "医薬品名、出典の引用文、臨床所見は元の応答言語で保持されます。独立した翻訳検証は行われていません。",
        "service_detail": "サービスメッセージ（原文）："
    },
    "es": {
        "eyebrow": "Pharmasis / MediCombo",
        "heading": "Interacciones medicamentosas",
        "intro": "Revise las posibles interacciones entre medicamentos, consulte la evidencia disponible y prepare preguntas para su farmacéutico o médico.",
        "range": "2–10 medicamentos",
        "method": "Revisión de referencias por pares",
        "list": "01 / Su lista",
        "add": "Añadir medicamentos",
        "label": "Medicamento o principio activo",
        "placeholder": "Buscar medicamentos…",
        "no_match": "No se encontraron referencias coincidentes. Pruebe otro nombre.",
        "search_error": "La búsqueda de referencias no está disponible temporalmente. Inténtelo de nuevo.",
        "source_openfda": "Fuente: OpenFDA · catálogo local no disponible; la cobertura puede ser limitada.",
        "selected": "Medicamentos seleccionados",
        "clear": "Borrar todos",
        "none": "No hay medicamentos seleccionados",
        "add_two": "Añada al menos dos medicamentos arriba",
        "medicine": "Medicamento",
        "remove": "Quitar {name}",
        "review": "Revisar interacciones",
        "reviewing_refs": "Revisando referencias…",
        "pairs": "{n} pares de medicamentos por revisar",
        "continue": "Añada al menos dos medicamentos para continuar",
        "review_section": "02 / Revisión",
        "findings": "Resultados de las interacciones",
        "reviewing": "Revisando",
        "results": "Resultados",
        "not_reviewed": "Aún sin revisar",
        "review_incomplete": "Revisión no completada",
        "try_again": "Intentar de nuevo",
        "starter": "Empiece con su lista de medicamentos",
        "starter_desc": "Seleccione al menos dos medicamentos para ver posibles interacciones, categorías de riesgo y cobertura de referencias.",
        "overall": "Riesgo general",
        "risk_major": "Riesgo grave",
        "risk_moderate": "Riesgo moderado",
        "risk_minor": "Riesgo leve",
        "risk_unknown": "Riesgo desconocido",
        "title_major": "Posible interacción grave",
        "title_moderate": "Posible interacción moderada",
        "title_minor": "Posible interacción leve",
        "title_unknown": "Riesgo no establecido",
        "coverage_full": "Se encontró texto pertinente del etiquetado para cada par revisado. Esto no es validación clínica.",
        "coverage_partial": "Algunos pares tienen texto pertinente del etiquetado. Los demás hallazgos son inferencias de IA no verificadas.",
        "coverage_none": "No se encontraron coincidencias directas en el etiquetado. No puede descartarse el riesgo.",
        "local_unavailable": "Catálogo local no disponible. La cobertura de referencias puede ser limitada.",
        "duplicate": "Posibles principios activos duplicados",
        "verify_pharmacist": "Pida a un farmacéutico que verifique los medicamentos de su lista.",
        "pairwise": "Detalle por pares",
        "inference": "Inferencia no verificada",
        "match": "Coincidencia en el etiquetado",
        "pair_incomplete": "Revisión incompleta",
        "verification": "Este hallazgo necesita verificación independiente.",
        "info": "Solo informativo.",
        "disclaimer": "Esta revisión de referencias no puede establecer que una combinación sea segura. Consulte a un farmacéutico o médico antes de cambiar sus medicamentos.",
        "review_unavailable": "No se pudieron revisar los medicamentos seleccionados. Inténtelo de nuevo.",
        "review_connection": "No se pudo conectar con el servicio de revisión. Inténtelo de nuevo.",
        "source_language": "Los nombres de medicamentos, los extractos de fuentes y los hallazgos clínicos conservan el idioma original de la respuesta. No son traducciones verificadas de forma independiente.",
        "service_detail": "Mensaje del servicio (idioma original):"
    },
    "zh": {
        "eyebrow": "Pharmasis / MediCombo",
        "heading": "药物相互作用",
        "intro": "查看药物之间潜在的相互作用，了解可用证据，并为咨询药师或医生准备问题。",
        "range": "2–10 种药品",
        "method": "按药品组合逐对查阅参考资料",
        "list": "01 / 您的清单",
        "add": "添加药品",
        "label": "药品或有效成分",
        "placeholder": "搜索药品…",
        "no_match": "未找到匹配的参考资料。请尝试其他名称。",
        "search_error": "参考资料搜索暂时无法使用。请重试。",
        "source_openfda": "来源：OpenFDA · 本地目录不可用，参考范围可能有限。",
        "selected": "已选药品",
        "clear": "清除全部",
        "none": "尚未选择药品",
        "add_two": "请在上方添加至少两种药品",
        "medicine": "药品",
        "remove": "移除 {name}",
        "review": "查看相互作用",
        "reviewing_refs": "正在查阅参考资料…",
        "pairs": "待查阅药品组合：{n} 对",
        "continue": "请添加至少两种药品以继续",
        "review_section": "02 / 查看结果",
        "findings": "相互作用结果",
        "reviewing": "查阅中",
        "results": "结果",
        "not_reviewed": "尚未查阅",
        "review_incomplete": "查阅未完成",
        "try_again": "重试",
        "starter": "从您的药品清单开始",
        "starter_desc": "请选择至少两种药品，查看潜在相互作用、风险类别及参考资料范围。",
        "overall": "总体风险",
        "risk_major": "严重风险",
        "risk_moderate": "中度风险",
        "risk_minor": "轻度风险",
        "risk_unknown": "风险未知",
        "title_major": "可能存在严重相互作用",
        "title_moderate": "可能存在中度相互作用",
        "title_minor": "可能存在轻度相互作用",
        "title_unknown": "风险尚未确定",
        "coverage_full": "每个已查阅的组合均找到相关标签文字。这并非临床验证。",
        "coverage_partial": "部分组合具有相关标签文字。其他发现是未经验证的 AI 推断。",
        "coverage_none": "未找到直接匹配的标签文字。不能排除风险。",
        "local_unavailable": "本地目录不可用。参考资料范围可能有限。",
        "duplicate": "可能存在重复有效成分",
        "verify_pharmacist": "请药师核实清单上的药品。",
        "pairwise": "逐对分析",
        "inference": "未经验证的推断",
        "match": "标签文字匹配",
        "pair_incomplete": "查阅不完整",
        "verification": "此发现需要独立核实。",
        "info": "仅供参考。",
        "disclaimer": "参考资料查阅无法确认组合用药是否安全。更改用药前，请咨询药师或医生。",
        "review_unavailable": "无法查阅所选药品。请重试。",
        "review_connection": "无法连接查阅服务。请重试。",
        "source_language": "药品名称、来源摘录和临床发现保留原始响应语言，并非独立核实的翻译。",
        "service_detail": "服务消息（原始语言）："
    },
    "ar": {
        "eyebrow": "Pharmasis / MediCombo",
        "heading": "التداخلات الدوائية",
        "intro": "راجع التداخلات المحتملة بين الأدوية، وتعرف على الأدلة المتاحة، وحضّر أسئلة للصيدلي أو الطبيب.",
        "range": "2–10 أدوية",
        "method": "مراجعة المراجع لكل زوج من الأدوية",
        "list": "01 / قائمتك",
        "add": "إضافة أدوية",
        "label": "الدواء أو المادة الفعالة",
        "placeholder": "ابحث عن الأدوية…",
        "no_match": "لم يتم العثور على مدخلات مرجعية مطابقة. جرّب اسمًا آخر.",
        "search_error": "البحث في المراجع غير متاح مؤقتًا. حاول مجددًا.",
        "source_openfda": "المصدر: OpenFDA · الفهرس المحلي غير متاح؛ قد تكون التغطية محدودة.",
        "selected": "الأدوية المحددة",
        "clear": "مسح الكل",
        "none": "لم يتم اختيار أي أدوية",
        "add_two": "أضف دواءين على الأقل أعلاه",
        "medicine": "دواء",
        "remove": "إزالة {name}",
        "review": "مراجعة التداخلات",
        "reviewing_refs": "جارٍ مراجعة المراجع…",
        "pairs": "عدد أزواج الأدوية للمراجعة: {n}",
        "continue": "أضف دواءين على الأقل للمتابعة",
        "review_section": "02 / المراجعة",
        "findings": "نتائج التداخلات",
        "reviewing": "جارٍ المراجعة",
        "results": "النتائج",
        "not_reviewed": "لم تتم المراجعة بعد",
        "review_incomplete": "لم تكتمل المراجعة",
        "try_again": "حاول مجددًا",
        "starter": "ابدأ بقائمة أدويتك",
        "starter_desc": "اختر دواءين على الأقل للاطلاع على التداخلات المحتملة وفئات المخاطر وتغطية المراجع.",
        "overall": "المخاطر الإجمالية",
        "risk_major": "مخاطر جسيمة",
        "risk_moderate": "مخاطر متوسطة",
        "risk_minor": "مخاطر طفيفة",
        "risk_unknown": "مخاطر غير معروفة",
        "title_major": "تداخل جسيم محتمل",
        "title_moderate": "تداخل متوسط محتمل",
        "title_minor": "تداخل طفيف محتمل",
        "title_unknown": "لم تُحدد المخاطر",
        "coverage_full": "تم العثور على نص ذي صلة في نشرات الأدوية لكل زوج راجعناه. لا يمثل ذلك تحققًا سريريًا.",
        "coverage_partial": "تتوفر نصوص ذات صلة لبعض الأزواج. أما النتائج الأخرى فهي استنتاجات ذكاء اصطناعي غير متحقق منها.",
        "coverage_none": "لم توجد مطابقات مباشرة في نشرات الأدوية. لا يمكن استبعاد المخاطر.",
        "local_unavailable": "الفهرس المحلي غير متاح. قد تكون تغطية المراجع محدودة.",
        "duplicate": "احتمال تكرار المواد الفعالة",
        "verify_pharmacist": "اطلب من الصيدلي التحقق من الأدوية في قائمتك.",
        "pairwise": "تفاصيل كل زوج",
        "inference": "استنتاج غير متحقق منه",
        "match": "مطابقة نص النشرة",
        "pair_incomplete": "مراجعة غير مكتملة",
        "verification": "تتطلب هذه النتيجة تحققًا مستقلًا.",
        "info": "للمعلومات فقط.",
        "disclaimer": "لا تثبت مراجعة المراجع أن الجمع بين الأدوية آمن. استشر الصيدلي أو الطبيب قبل تغيير الأدوية.",
        "review_unavailable": "تعذرت مراجعة الأدوية المحددة. حاول مجددًا.",
        "review_connection": "تعذر الاتصال بخدمة المراجعة. حاول مجددًا.",
        "source_language": "تبقى أسماء الأدوية ومقتطفات المصادر والنتائج السريرية بلغة الاستجابة الأصلية. وهي ليست ترجمات خضعت لتحقق مستقل.",
        "service_detail": "رسالة الخدمة (اللغة الأصلية):"
    },
    "fr": {
        "eyebrow": "Pharmasis / MediCombo",
        "heading": "Interactions médicamenteuses",
        "intro": "Examinez les interactions potentielles entre médicaments, comprenez les données disponibles et préparez vos questions pour le pharmacien ou le médecin.",
        "range": "2–10 médicaments",
        "method": "Examen des références par paire",
        "list": "01 / Votre liste",
        "add": "Ajouter des médicaments",
        "label": "Médicament ou principe actif",
        "placeholder": "Rechercher des médicaments…",
        "no_match": "Aucune référence correspondante trouvée. Essayez un autre nom.",
        "search_error": "La recherche de références est temporairement indisponible. Réessayez.",
        "source_openfda": "Source : OpenFDA · catalogue local indisponible ; la couverture peut être limitée.",
        "selected": "Médicaments sélectionnés",
        "clear": "Tout effacer",
        "none": "Aucun médicament sélectionné",
        "add_two": "Ajoutez au moins deux médicaments ci-dessus",
        "medicine": "Médicament",
        "remove": "Retirer {name}",
        "review": "Examiner les interactions",
        "reviewing_refs": "Examen des références…",
        "pairs": "{n} paires de médicaments à examiner",
        "continue": "Ajoutez au moins deux médicaments pour continuer",
        "review_section": "02 / Examen",
        "findings": "Résultats des interactions",
        "reviewing": "Examen en cours",
        "results": "Résultats",
        "not_reviewed": "Pas encore examiné",
        "review_incomplete": "Examen non terminé",
        "try_again": "Réessayer",
        "starter": "Commencez par votre liste de médicaments",
        "starter_desc": "Sélectionnez au moins deux médicaments pour voir les interactions potentielles, les catégories de risque et la couverture des références.",
        "overall": "Risque global",
        "risk_major": "Risque majeur",
        "risk_moderate": "Risque modéré",
        "risk_minor": "Risque mineur",
        "risk_unknown": "Risque inconnu",
        "title_major": "Interaction majeure potentielle",
        "title_moderate": "Interaction modérée potentielle",
        "title_minor": "Interaction mineure potentielle",
        "title_unknown": "Risque non établi",
        "coverage_full": "Du texte pertinent des notices a été trouvé pour chaque paire examinée. Il ne s’agit pas d’une validation clinique.",
        "coverage_partial": "Certaines paires ont du texte pertinent dans les notices. Les autres résultats sont des inférences d’IA non vérifiées.",
        "coverage_none": "Aucune correspondance directe dans les notices n’a été trouvée. Le risque ne peut pas être exclu.",
        "local_unavailable": "Catalogue local indisponible. La couverture des références peut être limitée.",
        "duplicate": "Principes actifs potentiellement en double",
        "verify_pharmacist": "Demandez à un pharmacien de vérifier les médicaments de votre liste.",
        "pairwise": "Détails par paire",
        "inference": "Inférence non vérifiée",
        "match": "Correspondance dans la notice",
        "pair_incomplete": "Examen incomplet",
        "verification": "Ce résultat nécessite une vérification indépendante.",
        "info": "À titre informatif uniquement.",
        "disclaimer": "Cet examen des références ne permet pas d’établir qu’une association est sûre. Consultez un pharmacien ou un médecin avant de modifier vos médicaments.",
        "review_unavailable": "Impossible d’examiner les médicaments sélectionnés. Réessayez.",
        "review_connection": "Impossible de se connecter au service d’examen. Réessayez.",
        "source_language": "Les noms des médicaments, les extraits des sources et les résultats cliniques restent dans la langue originale de la réponse. Ce ne sont pas des traductions vérifiées indépendamment.",
        "service_detail": "Message du service (langue originale) :"
    },
    "de": {
        "eyebrow": "Pharmasis / MediCombo",
        "heading": "Arzneimittelwechselwirkungen",
        "intro": "Prüfen Sie mögliche Wechselwirkungen zwischen Arzneimitteln, informieren Sie sich über verfügbare Belege und bereiten Sie Fragen für Ihre Apotheke oder ärztliche Praxis vor.",
        "range": "2–10 Arzneimittel",
        "method": "Referenzprüfung je Arzneimittelpaar",
        "list": "01 / Ihre Liste",
        "add": "Arzneimittel hinzufügen",
        "label": "Arzneimittel oder Wirkstoff",
        "placeholder": "Arzneimittel suchen…",
        "no_match": "Keine passenden Referenzeinträge gefunden. Versuchen Sie einen anderen Namen.",
        "search_error": "Die Referenzsuche ist vorübergehend nicht verfügbar. Versuchen Sie es erneut.",
        "source_openfda": "Quelle: OpenFDA · lokaler Katalog nicht verfügbar; Umfang möglicherweise begrenzt.",
        "selected": "Ausgewählte Arzneimittel",
        "clear": "Alle entfernen",
        "none": "Keine Arzneimittel ausgewählt",
        "add_two": "Fügen Sie oben mindestens zwei Arzneimittel hinzu",
        "medicine": "Arzneimittel",
        "remove": "{name} entfernen",
        "review": "Wechselwirkungen prüfen",
        "reviewing_refs": "Referenzen werden geprüft…",
        "pairs": "{n} Arzneimittelpaare zu prüfen",
        "continue": "Fügen Sie mindestens zwei Arzneimittel hinzu, um fortzufahren",
        "review_section": "02 / Prüfung",
        "findings": "Ergebnisse zu Wechselwirkungen",
        "reviewing": "Prüfung läuft",
        "results": "Ergebnisse",
        "not_reviewed": "Noch nicht geprüft",
        "review_incomplete": "Prüfung nicht abgeschlossen",
        "try_again": "Erneut versuchen",
        "starter": "Beginnen Sie mit Ihrer Arzneimittelliste",
        "starter_desc": "Wählen Sie mindestens zwei Arzneimittel, um mögliche Wechselwirkungen, Risikokategorien und den Referenzumfang zu sehen.",
        "overall": "Gesamtrisiko",
        "risk_major": "Hohes Risiko",
        "risk_moderate": "Mäßiges Risiko",
        "risk_minor": "Geringes Risiko",
        "risk_unknown": "Unbekanntes Risiko",
        "title_major": "Mögliche schwerwiegende Wechselwirkung",
        "title_moderate": "Mögliche mäßige Wechselwirkung",
        "title_minor": "Mögliche geringfügige Wechselwirkung",
        "title_unknown": "Risiko nicht festgestellt",
        "coverage_full": "Für jedes geprüfte Paar wurde relevanter Text in Arzneimittelkennzeichnungen gefunden. Dies ist keine klinische Validierung.",
        "coverage_partial": "Für einige Paare liegt relevanter Kennzeichnungstext vor. Andere Ergebnisse sind ungeprüfte KI-Schlussfolgerungen.",
        "coverage_none": "Keine direkten Übereinstimmungen im Kennzeichnungstext gefunden. Risiko kann nicht ausgeschlossen werden.",
        "local_unavailable": "Lokaler Katalog nicht verfügbar. Der Referenzumfang kann begrenzt sein.",
        "duplicate": "Möglicherweise doppelte Wirkstoffe",
        "verify_pharmacist": "Bitten Sie eine Apothekerin oder einen Apotheker, die Arzneimittel auf Ihrer Liste zu prüfen.",
        "pairwise": "Details pro Paar",
        "inference": "Ungeprüfte Schlussfolgerung",
        "match": "Übereinstimmung mit Kennzeichnungstext",
        "pair_incomplete": "Prüfung unvollständig",
        "verification": "Dieses Ergebnis muss unabhängig überprüft werden.",
        "info": "Nur zur Information.",
        "disclaimer": "Diese Referenzprüfung kann nicht feststellen, ob eine Kombination sicher ist. Konsultieren Sie vor Änderungen der Arzneimittel eine Apothekerin, einen Apotheker oder ärztliches Fachpersonal.",
        "review_unavailable": "Die ausgewählten Arzneimittel konnten nicht geprüft werden. Versuchen Sie es erneut.",
        "review_connection": "Keine Verbindung zum Prüfdienst möglich. Versuchen Sie es erneut.",
        "source_language": "Arzneimittelnamen, Quellenauszüge und klinische Ergebnisse bleiben in der ursprünglichen Antwortsprache. Sie sind keine unabhängig geprüften Übersetzungen.",
        "service_detail": "Dienstmeldung (Originalsprache):"
    },
    "ko": {
        "eyebrow": "Pharmasis / MediCombo",
        "heading": "의약품 상호작용",
        "intro": "의약품 사이의 잠재적 상호작용과 이용 가능한 근거를 확인하고 약사나 의사에게 물어볼 질문을 준비하세요.",
        "range": "의약품 2–10개",
        "method": "의약품 쌍별 참고 자료 검토",
        "list": "01 / 내 목록",
        "add": "의약품 추가",
        "label": "의약품 또는 유효 성분",
        "placeholder": "의약품 검색…",
        "no_match": "일치하는 참고 항목이 없습니다. 다른 이름을 시도하세요.",
        "search_error": "참고 자료 검색을 일시적으로 사용할 수 없습니다. 다시 시도하세요.",
        "source_openfda": "출처: OpenFDA · 로컬 목록을 사용할 수 없어 검색 범위가 제한될 수 있습니다.",
        "selected": "선택한 의약품",
        "clear": "전체 삭제",
        "none": "선택한 의약품 없음",
        "add_two": "위에서 의약품을 최소 두 개 추가하세요",
        "medicine": "의약품",
        "remove": "{name} 제거",
        "review": "상호작용 검토",
        "reviewing_refs": "참고 자료 검토 중…",
        "pairs": "검토할 의약품 쌍 {n}개",
        "continue": "계속하려면 의약품을 최소 두 개 추가하세요",
        "review_section": "02 / 검토",
        "findings": "상호작용 결과",
        "reviewing": "검토 중",
        "results": "결과",
        "not_reviewed": "검토되지 않음",
        "review_incomplete": "검토가 완료되지 않음",
        "try_again": "다시 시도",
        "starter": "의약품 목록으로 시작하세요",
        "starter_desc": "잠재적 상호작용, 위험 범주 및 참고 자료 범위를 보려면 최소 두 개의 의약품을 선택하세요.",
        "overall": "전체 위험",
        "risk_major": "중대한 위험",
        "risk_moderate": "중간 위험",
        "risk_minor": "경미한 위험",
        "risk_unknown": "알 수 없는 위험",
        "title_major": "중대한 상호작용 가능성",
        "title_moderate": "중간 정도의 상호작용 가능성",
        "title_minor": "경미한 상호작용 가능성",
        "title_unknown": "위험이 확정되지 않음",
        "coverage_full": "검토한 모든 쌍에 대해 관련 라벨 문구가 발견되었습니다. 이는 임상 검증이 아닙니다.",
        "coverage_partial": "일부 쌍에 관련 라벨 문구가 있습니다. 다른 결과는 검증되지 않은 AI 추론입니다.",
        "coverage_none": "라벨 문구에서 직접 일치하는 내용을 찾지 못했습니다. 위험을 배제할 수 없습니다.",
        "local_unavailable": "로컬 목록을 사용할 수 없습니다. 참고 자료 범위가 제한될 수 있습니다.",
        "duplicate": "유효 성분 중복 가능성",
        "verify_pharmacist": "목록의 의약품을 약사에게 확인해 달라고 요청하세요.",
        "pairwise": "쌍별 세부 정보",
        "inference": "검증되지 않은 추론",
        "match": "라벨 문구 일치",
        "pair_incomplete": "검토 미완료",
        "verification": "이 결과는 독립적인 검증이 필요합니다.",
        "info": "정보 제공용입니다.",
        "disclaimer": "이 참고 자료 검토만으로 의약품 조합의 안전성을 확정할 수 없습니다. 의약품을 변경하기 전에 약사 또는 의사와 상담하세요.",
        "review_unavailable": "선택한 의약품을 검토할 수 없습니다. 다시 시도하세요.",
        "review_connection": "검토 서비스에 연결할 수 없습니다. 다시 시도하세요.",
        "source_language": "의약품명, 출처 발췌문 및 임상 결과는 원래 응답 언어로 유지됩니다. 독립적으로 검증된 번역이 아닙니다.",
        "service_detail": "서비스 메시지 (원래 언어):"
    },
    "pt": {
        "eyebrow": "Pharmasis / MediCombo",
        "heading": "Interações medicamentosas",
        "intro": "Revise possíveis interações entre medicamentos, entenda as evidências disponíveis e prepare perguntas para o farmacêutico ou médico.",
        "range": "2–10 medicamentos",
        "method": "Revisão de referências por pares",
        "list": "01 / Sua lista",
        "add": "Adicionar medicamentos",
        "label": "Medicamento ou princípio ativo",
        "placeholder": "Buscar medicamentos…",
        "no_match": "Nenhuma referência correspondente encontrada. Tente outro nome.",
        "search_error": "A busca de referências está temporariamente indisponível. Tente novamente.",
        "source_openfda": "Fonte: OpenFDA · catálogo local indisponível; a cobertura pode ser limitada.",
        "selected": "Medicamentos selecionados",
        "clear": "Limpar todos",
        "none": "Nenhum medicamento selecionado",
        "add_two": "Adicione pelo menos dois medicamentos acima",
        "medicine": "Medicamento",
        "remove": "Remover {name}",
        "review": "Revisar interações",
        "reviewing_refs": "Revisando referências…",
        "pairs": "{n} pares de medicamentos para revisar",
        "continue": "Adicione pelo menos dois medicamentos para continuar",
        "review_section": "02 / Revisão",
        "findings": "Resultados de interações",
        "reviewing": "Em revisão",
        "results": "Resultados",
        "not_reviewed": "Ainda não revisado",
        "review_incomplete": "Revisão não concluída",
        "try_again": "Tentar novamente",
        "starter": "Comece com sua lista de medicamentos",
        "starter_desc": "Selecione pelo menos dois medicamentos para ver possíveis interações, categorias de risco e cobertura de referências.",
        "overall": "Risco geral",
        "risk_major": "Risco grave",
        "risk_moderate": "Risco moderado",
        "risk_minor": "Risco leve",
        "risk_unknown": "Risco desconhecido",
        "title_major": "Possível interação grave",
        "title_moderate": "Possível interação moderada",
        "title_minor": "Possível interação leve",
        "title_unknown": "Risco não estabelecido",
        "coverage_full": "Texto pertinente das bulas encontrado para cada par revisado. Isso não é validação clínica.",
        "coverage_partial": "Alguns pares têm texto pertinente nas bulas. Os demais achados são inferências de IA não verificadas.",
        "coverage_none": "Não foram encontradas correspondências diretas nas bulas. Não se pode descartar o risco.",
        "local_unavailable": "Catálogo local indisponível. A cobertura de referências pode ser limitada.",
        "duplicate": "Possíveis princípios ativos duplicados",
        "verify_pharmacist": "Peça a um farmacêutico para verificar os medicamentos da sua lista.",
        "pairwise": "Detalhes por par",
        "inference": "Inferência não verificada",
        "match": "Correspondência no texto da bula",
        "pair_incomplete": "Revisão incompleta",
        "verification": "Este achado precisa de verificação independente.",
        "info": "Somente informativo.",
        "disclaimer": "Esta revisão de referências não pode estabelecer que uma combinação seja segura. Consulte um farmacêutico ou médico antes de alterar os medicamentos.",
        "review_unavailable": "Não foi possível revisar os medicamentos selecionados. Tente novamente.",
        "review_connection": "Não foi possível conectar ao serviço de revisão. Tente novamente.",
        "source_language": "Os nomes dos medicamentos, os trechos das fontes e os achados clínicos permanecem no idioma original da resposta. Não são traduções verificadas de forma independente.",
        "service_detail": "Mensagem do serviço (idioma original):"
    },
    "ru": {
        "eyebrow": "Pharmasis / MediCombo",
        "heading": "Лекарственные взаимодействия",
        "intro": "Изучите возможные взаимодействия лекарств, доступные доказательства и подготовьте вопросы для фармацевта или врача.",
        "range": "2–10 лекарств",
        "method": "Проверка справочных материалов по каждой паре",
        "list": "01 / Ваш список",
        "add": "Добавить лекарства",
        "label": "Лекарство или действующее вещество",
        "placeholder": "Поиск лекарств…",
        "no_match": "Подходящие справочные записи не найдены. Попробуйте другое название.",
        "search_error": "Поиск справочных материалов временно недоступен. Повторите попытку.",
        "source_openfda": "Источник: OpenFDA · локальный каталог недоступен; охват может быть ограничен.",
        "selected": "Выбранные лекарства",
        "clear": "Удалить все",
        "none": "Лекарства не выбраны",
        "add_two": "Добавьте выше не менее двух лекарств",
        "medicine": "Лекарство",
        "remove": "Удалить {name}",
        "review": "Проверить взаимодействия",
        "reviewing_refs": "Проверка справочных материалов…",
        "pairs": "Пар лекарств для проверки: {n}",
        "continue": "Для продолжения добавьте не менее двух лекарств",
        "review_section": "02 / Проверка",
        "findings": "Результаты проверки взаимодействий",
        "reviewing": "Проверка",
        "results": "Результаты",
        "not_reviewed": "Ещё не проверено",
        "review_incomplete": "Проверка не завершена",
        "try_again": "Повторить",
        "starter": "Начните со списка лекарств",
        "starter_desc": "Выберите не менее двух лекарств, чтобы увидеть возможные взаимодействия, категории риска и охват справочных материалов.",
        "overall": "Общий риск",
        "risk_major": "Серьёзный риск",
        "risk_moderate": "Умеренный риск",
        "risk_minor": "Незначительный риск",
        "risk_unknown": "Неизвестный риск",
        "title_major": "Возможное серьёзное взаимодействие",
        "title_moderate": "Возможное умеренное взаимодействие",
        "title_minor": "Возможное незначительное взаимодействие",
        "title_unknown": "Риск не установлен",
        "coverage_full": "Для каждой проверенной пары найден соответствующий текст инструкции. Это не клиническая валидация.",
        "coverage_partial": "Для некоторых пар найден соответствующий текст инструкции. Остальные выводы являются непроверенными предположениями ИИ.",
        "coverage_none": "Прямые совпадения в тексте инструкции не найдены. Риск нельзя исключить.",
        "local_unavailable": "Локальный каталог недоступен. Охват справочных материалов может быть ограничен.",
        "duplicate": "Возможное дублирование действующих веществ",
        "verify_pharmacist": "Попросите фармацевта проверить лекарства в вашем списке.",
        "pairwise": "Детали по парам",
        "inference": "Непроверенный вывод",
        "match": "Совпадение с текстом инструкции",
        "pair_incomplete": "Неполная проверка",
        "verification": "Этот вывод требуется проверить независимо.",
        "info": "Только информационный материал.",
        "disclaimer": "Эта проверка справочных материалов не может установить безопасность комбинации. Перед изменением лекарств проконсультируйтесь с фармацевтом или врачом.",
        "review_unavailable": "Не удалось проверить выбранные лекарства. Повторите попытку.",
        "review_connection": "Не удалось связаться со службой проверки. Повторите попытку.",
        "source_language": "Названия лекарств, выдержки из источников и клинические выводы остаются на языке исходного ответа. Это не независимо проверенные переводы.",
        "service_detail": "Сообщение службы (язык оригинала):"
    }
};
    function interactionChecker() {
        return {
            uiLanguage: window.PharmasisI18n?.getLanguage() || document.documentElement.lang || 'en',
            languageListener: null,
            init() { this.languageListener = event => { this.uiLanguage = event.detail.lang; }; window.addEventListener('pharmasis:languageChanged', this.languageListener); },
            destroy() { if (this.languageListener) window.removeEventListener('pharmasis:languageChanged', this.languageListener); },
            t(key, params = {}) { return ((interactionUi[this.uiLanguage] || interactionUi.en)[key] || interactionUi.en[key] || '').replace(/\{(\w+)\}/g, (_, name) => params[name] ?? ''); },
            isLocalizedError() { return ['review_unavailable', 'review_connection'].includes(this.error); },
            errorMessage() { return this.isLocalizedError() ? this.t(this.error) : this.error; },
            riskLabel(level) { return this.t('risk_' + (['major', 'moderate', 'minor'].includes(level) ? level : 'unknown')); },
            query: '',
            suggestions: [],
            open: false,
            isSearching: false,
            focusedIdx: -1,
            selectedDrugs: [],
            isChecking: false,
            hasChecked: false,
            results: null,
            error: "", searchError: "", searchSource: "", searchVersion: 0,

            async fetchSuggestions() {
                const query = this.query.trim(), version = ++this.searchVersion;
                this.searchError = ''; this.searchSource = '';
                if (query.length < 2) { this.suggestions = []; this.open = false; this.isSearching = false; return; }
                this.isSearching = true;
                this.suggestions = []; this.focusedIdx = -1;
                try {
                    const res = await fetch('/api/v1/search/instant?q=' + encodeURIComponent(query), {headers: {'Accept': 'application/json'}});
                    const data = await res.json();
                    if (version !== this.searchVersion || query !== this.query.trim()) return;
                    if (!res.ok || !data.success || data.source === 'none') throw new Error('search');
                    this.searchSource = data.source || '';
                    const selectedIds = this.selectedDrugs.map(d => String(d.id));
                    this.suggestions = (data.data || []).filter(d => !selectedIds.includes(String(d.id)));
                    this.open = true;
                } catch (e) {
                    if (version !== this.searchVersion) return;
                    this.suggestions = []; this.open = true;
                    this.searchError = 'search_error';
                } finally { if (version === this.searchVersion) this.isSearching = false; }
            },

            focusNext() { this.focusedIdx = Math.min(this.focusedIdx + 1, this.suggestions.length - 1); },
            focusPrev() { this.focusedIdx = Math.max(this.focusedIdx - 1, -1); },
            selectFocused() {
                if (this.focusedIdx >= 0 && this.suggestions[this.focusedIdx]) this.addDrug(this.suggestions[this.focusedIdx]);
            },

            addDrug(drug) {
                if (this.selectedDrugs.length >= 10 || this.isChecking) return;
                if (!this.selectedDrugs.some(d => String(d.id) === String(drug.id))) this.selectedDrugs.push(drug);
                this.searchVersion++; this.isSearching = false; this.query = ''; this.open = false; this.suggestions = []; this.resetReview();
                this.$nextTick(() => { this.$el.querySelector('input')?.focus(); });
            },

            resetReview() { this.hasChecked = false; this.results = null; this.error = ''; },
            clearDrugs() { if (!this.isChecking) { this.selectedDrugs = []; this.resetReview(); } },
            removeDrug(index) { if (!this.isChecking) { this.selectedDrugs.splice(index, 1); this.resetReview(); } },

            async checkInteractions() {
                if (this.selectedDrugs.length < 2 || this.isChecking) return;
                this.isChecking = true; this.hasChecked = true; this.results = null; this.error = "";
                try {
                    const payload = {
                        drug_ids: this.selectedDrugs.map(d => String(d.id)),
                        drugs: this.selectedDrugs.map(d => ({
                            id: String(d.id),
                            name: d.name || null,
                            slug: d.slug || null,
                            generic_name: d.generic_name || null,
                        })),
                    };
                    const res = await fetch('/api/v1/interactions/check', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                        },
                        body: JSON.stringify(payload)
                    });
                    const data = await res.json();
                    if (res.ok && data.success && data.data && !data.data.error) { this.results = data.data; }
                    else { this.error = data.data?.error || (data.message === 'Failed to check interactions. Please try again later.' ? 'review_unavailable' : data.message) || 'review_unavailable'; this.hasChecked = false; }
                } catch (e) { this.error = 'review_connection'; this.hasChecked = false; }
                finally { this.isChecking = false; }
            },

            getRiskTitle(level) {
                return this.t('title_' + (['major', 'moderate', 'minor'].includes(level) ? level : 'unknown'));
            },

            getRiskColor(level, part) {
                const map = {
                    major: { banner: 'bg-red-50 border border-red-100', 'icon-bg': 'bg-red-100', 'icon-text': 'text-red-500', badge: 'bg-red-100 text-red-700', dot: 'bg-red-400', 'level-text': 'text-red-500', 'body-bg': 'bg-red-50/30' },
                    moderate: { banner: 'bg-orange-50 border border-orange-100', 'icon-bg': 'bg-orange-100', 'icon-text': 'text-orange-500', badge: 'bg-orange-100 text-orange-700', dot: 'bg-orange-400', 'level-text': 'text-orange-500', 'body-bg': 'bg-orange-50/30' },
                    minor: { banner: 'bg-yellow-50 border border-yellow-100', 'icon-bg': 'bg-yellow-100', 'icon-text': 'text-yellow-600', badge: 'bg-yellow-100 text-yellow-700', dot: 'bg-yellow-400', 'level-text': 'text-yellow-600', 'body-bg': 'bg-yellow-50/30' },
                    unknown: { banner: 'bg-slate-100 border border-slate-200', 'icon-bg': 'bg-slate-200', 'icon-text': 'text-slate-500', badge: 'bg-slate-200 text-slate-600', dot: 'bg-slate-300', 'level-text': 'text-slate-400', 'body-bg': 'bg-slate-50/50' }
                };
                return (map[level] || map.unknown)[part] || '';
            }
        };
    }
</script>
@endpush
@endsection