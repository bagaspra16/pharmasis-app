{{-- The /facilities page. Record text is bound with x-text only.
     MediCheck result screens use partials/facility-finder instead. --}}
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-teal-700';
@endphp
<div x-data="facilityPage(@js($preset))" x-init="autoStart()" class="fac-page">
    <style>
        .fac-page { min-width: 0; }
        .fac-page :is(button, select, summary, a[href]) { cursor: pointer; }
        .fac-page button:disabled { cursor: not-allowed; }
        .fac-page .animate-spin { animation-iteration-count: 5; }
        .fac-page .fac-surface {
            background: #fff;
            border: 1px solid #dce8e7;
            border-radius: 1.25rem;
        }
        .fac-page .fac-selection { min-width: 0; transition: color .15s, background-color .15s; }
        .fac-page .fac-selection[aria-pressed="true"] { color: #115e59; background: #eef6f5; }
        .fac-page .fac-selection[aria-pressed="true"] .fac-selected { opacity: 1; }
        .fac-page .fac-selected { opacity: 0; }
        .fac-page .fac-input { border: 1px solid transparent; background: #f2f6f5; }
        .fac-page .fac-input:focus { outline: none; border-color: #0f766e; }
        .fac-page .fac-result { min-width: 0; overflow-wrap: anywhere; }
        .fac-page .fac-result + .fac-result { border-top: 1px solid #e3eceb; }
        .fac-page .fac-result details summary { list-style: none; }
        .fac-page .fac-result details summary::-webkit-details-marker { display: none; }
        .fac-page .fac-result details[open] summary .fac-chevron { transform: rotate(180deg); }
        .fac-page .fac-result .fac-chevron { transition: transform .15s; }
        @media (min-width: 1024px) {
            .fac-workspace { grid-template-columns: minmax(260px, 300px) minmax(0, 1fr); }
        }
        @media (min-width: 1024px) and (min-height: 860px) {
            .fac-side { position: sticky; top: 6rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            .fac-page .fac-selection, .fac-page .fac-chevron { transition: none; }
        }
    </style>

    {{-- Editorial page header, deliberately consistent with the homepage type hierarchy. --}}
    <header class="mx-auto max-w-3xl text-center pb-8 sm:pb-10">
        <p class="mb-3 text-[11px] tracking-[.18em] uppercase font-semibold text-teal-800">Pharmasis / Facilities</p>
        <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl leading-tight text-ink-900" x-text="u.heading"></h1>
        <p class="mt-3 mx-auto max-w-xl leading-relaxed text-sm sm:text-[15px] text-slate-600" x-text="u.lead"></p>
    </header>

    <div class="fac-workspace grid gap-5 lg:gap-7 lg:items-start">

        {{-- Single workbench: location, care type, and radius separated by whitespace and rules. --}}
        <aside class="fac-side min-w-0 fac-surface p-4 sm:p-5" aria-labelledby="facility-location">
            <section>
                <h2 id="facility-location" class="text-sm font-semibold text-ink-900" x-text="u.where"></h2>
                <form @submit.prevent="findPlace()" class="mt-3 flex flex-col sm:flex-row lg:flex-col gap-2">
                    <label for="facility-place" class="sr-only" x-text="u.where"></label>
                    <div class="relative flex-1 min-w-0">
                        <svg aria-hidden="true" class="pointer-events-none absolute w-4 h-4 left-3.5 top-1/2 -translate-y-1/2 text-teal-800" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg>
                        <input id="facility-place" type="text" x-model="query" maxlength="200" autocomplete="street-address" :placeholder="u.placeholder"
                            class="fac-input min-h-[48px] w-full rounded-lg pl-10 pr-3.5 text-base text-ink-900 placeholder:text-slate-500">
                    </div>
                    <button type="submit" :disabled="loading || locating" class="min-h-[44px] rounded-lg bg-[#0b3b40] px-4 text-sm font-semibold text-white hover:bg-teal-900 disabled:opacity-60 {{ $focus }}" x-text="loading || locating ? u.searching : u.search"></button>
                </form>
                <div class="mt-2 flex flex-wrap gap-x-4">
                    <button type="button" @click="useMyLocation(false)" :disabled="loading || locating"
                        class="inline-flex items-center gap-2 text-teal-800 hover:text-ink-900 min-h-[44px] text-xs font-semibold rounded disabled:opacity-60 {{ $focus }}">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" viewBox="0 0 24 24"><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
                        <span x-text="u.use_location"></span>
                    </button>
                    <button type="button" @click="locateByIp(true)" :disabled="loading || locating" class="min-h-[44px] text-xs text-slate-600 hover:text-teal-800 underline underline-offset-4 rounded disabled:opacity-60 {{ $focus }}" x-text="u.network"></button>
                </div>
                <div x-show="places.length" x-cloak class="mt-2 border-t border-teal-900/10 pt-3">
                    <h3 class="text-xs font-semibold pb-2 text-ink-800" x-text="l.choose_place"></h3>
                    <template x-for="p in places" :key="p.lat + ',' + p.lon">
                        <button type="button" @click="usePlace(p)" class="block w-full min-h-[44px] rounded-lg px-2 py-2 text-left text-sm break-words hover:bg-primary-light {{ $focus }}" x-text="p.label"></button>
                    </template>
                </div>
                <div x-show="point" x-cloak class="mt-2 pt-3 border-t border-slate-100 text-xs leading-relaxed">
                    <p class="break-words"><span class="text-slate-500" x-text="u.near"></span> <strong class="text-ink-900" x-text="placeName()"></strong></p>
                    <p x-show="point?.rough === 'ip'" class="mt-1 text-amber-900" x-text="u.rough_ip"></p>
                    <p x-show="point?.rough === 'device'" class="mt-1 text-amber-900" x-text="fill(l.rough_device, { km: point?.km || 2 })"></p>
                    <p x-show="point?.rough === 'place'" class="mt-1 text-amber-900" x-text="l.rough_place"></p>
                </div>
            </section>

            {{-- Country is the visitor's location, not the facility search destination. --}}
            <aside aria-label="Emergency assistance" class="mt-4 pt-3 border-t border-teal-900/10">
                <div class="flex items-start gap-2 text-red-800">
                    <svg aria-hidden="true" class="w-4 h-4 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M12 3l9.5 17h-19zM12 10v4M12 17h.01"/></svg>
                    <p class="text-xs font-medium leading-relaxed" x-text="category === 'emergency' ? l.emergency_title : u.emergency_short"></p>
                </div>
                <div class="mt-2 text-xs text-slate-600">
                    <label for="emergency-country" class="block font-medium" x-text="l.emergency_location"></label>
                    <select id="emergency-country" x-model="manualEmergencyCountry" class="mt-1 w-full rounded-lg border border-slate-200 bg-white px-2 py-2 text-xs text-slate-800 {{ $focus }}">
                        <option value="" x-text="l.emergency_auto"></option>
                        <template x-for="country in Object.keys(emergencyNumbers)" :key="country"><option :value="country" x-text="country"></option></template>
                    </select>
                    <p x-show="localEmergencyNumber" x-cloak class="mt-1 leading-relaxed" x-text="emergencyCountry + ' · ' + (manualEmergencyCountry ? l.emergency_manual : l.emergency_network)"></p>
                    <p x-show="!localEmergencyNumber" x-cloak class="mt-1 leading-relaxed" x-text="l.emergency_unknown_country"></p>
                </div>
                <div x-show="localEmergencyNumber" x-cloak class="flex flex-wrap items-center justify-between gap-1">
                    <a :href="localEmergencyNumber ? 'tel:' + localEmergencyNumber : null" class="inline-flex items-center min-h-[44px] rounded-lg px-2.5 text-sm font-semibold text-red-800 hover:bg-red-50 hover:underline {{ $focus }}" x-text="fill(l.call, { number: localEmergencyNumber })"></a>
                    <a x-show="localEmergencySource" :href="localEmergencySource || null" target="_blank" rel="noopener noreferrer" class="text-xs text-slate-600 underline {{ $focus }}" x-text="l.emergency_reference"></a>
                </div>
            </aside>

            <section aria-labelledby="facility-types" class="mt-4 pt-4 border-t border-teal-900/10">
                <h2 id="facility-types" class="text-sm font-semibold text-ink-900" x-text="u.need"></h2>
                <div class="mt-2 grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-1 gap-0.5">
                    <template x-for="key in (moreTypes || otherTypes.includes(category) ? mainTypes.concat(otherTypes) : mainTypes)" :key="key">
                        <button type="button" @click="choose(key)" :disabled="loading" :aria-pressed="category === key"
                            class="fac-selection flex items-center gap-2 min-h-[44px] w-full rounded-lg px-2.5 py-2 text-start text-xs sm:text-sm font-medium text-ink-800 hover:bg-[#f4f7f7] disabled:opacity-60 {{ $focus }}">
                            <svg aria-hidden="true" class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path :d="icons[key]"/></svg>
                            <span class="min-w-0 flex-1 break-words" x-text="typeName(key)"></span>
                            <svg aria-hidden="true" class="fac-selected w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg>
                        </button>
                    </template>
                </div>
                <button type="button" x-show="!otherTypes.includes(category)" @click="moreTypes = !moreTypes" :aria-expanded="moreTypes" class="flex items-center gap-1.5 min-h-[44px] px-2 rounded text-xs text-teal-800 font-medium hover:underline {{ $focus }}">
                    <span x-text="moreTypes ? u.fewer_types : u.more_types"></span>
                    <svg aria-hidden="true" class="h-3.5 w-3.5" :class="moreTypes ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                </button>
            </section>

            <div class="mt-2 pt-4 border-t border-teal-900/10" role="group" :aria-label="l.radius">
                <p class="text-sm font-semibold text-ink-900 mb-2" x-text="l.radius"></p>
                <div class="flex flex-wrap gap-1 rounded-lg bg-[#f2f6f5] p-1">
                    <template x-for="km in radii" :key="km">
                        <button type="button" @click="chooseRadius(km)" :disabled="loading" :aria-pressed="radius === km"
                            class="min-h-[44px] flex-1 rounded-md px-2 text-xs font-semibold whitespace-nowrap disabled:opacity-60 {{ $focus }}"
                            :class="radius === km ? 'bg-[#0b3b40] text-white' : 'text-ink-700 hover:bg-white'" x-text="km + ' km'"></button>
                    </template>
                </div>
            </div>
        </aside>

        {{-- Results directory --}}
        <div class="min-w-0 space-y-5">
            <section aria-labelledby="facility-results" :aria-busy="loading || locating" class="space-y-4">
                <div class="border-b border-teal-900/10 pb-3 flex items-end justify-between flex-wrap gap-2">
                    <h2 id="facility-results" class="font-display text-3xl leading-none tracking-tight text-ink-900" x-text="u.results"></h2>
                    <p x-show="point" x-cloak class="text-xs font-medium break-words text-slate-600 inline-flex items-center gap-1.5">
                        <svg aria-hidden="true" class="h-4 w-4 shrink-0 text-teal-800" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24"><path stroke-linejoin="round" d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1116 0z"/><circle cx="12" cy="10" r="2.5"/></svg>
                        <span x-text="placeName()"></span>
                    </p>
                </div>

                {{-- Loading, sized like the eventual result rows rather than placeholder image cards. --}}
                <div x-show="loading || locating" x-cloak>
                    <p role="status" class="mb-3 flex items-center gap-2 text-sm font-medium text-teal-900">
                        <svg aria-hidden="true" class="w-4 h-4 animate-spin motion-reduce:animate-none" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="2"/><path d="M21 12a9 9 0 00-9-9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                        <span x-text="locating && !loading ? u.locating : u.loading"></span>
                    </p>
                    <div class="fac-surface overflow-hidden divide-y divide-teal-900/10">
                        <template x-for="n in [1, 2, 3]" :key="n">
                            <div aria-hidden="true" class="flex gap-4 p-5">
                                <div class="h-16 w-16 sm:w-20 sm:h-20 shrink-0 rounded-xl bg-slate-100"></div>
                                <div class="flex-1 min-w-0 space-y-3 py-1">
                                    <div class="h-4 w-3/4 rounded bg-slate-100"></div>
                                    <div class="h-3 w-full rounded bg-slate-100"></div>
                                    <div class="h-3 w-1/2 rounded bg-slate-100"></div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div x-show="error && !loading && !locating" x-cloak role="alert" class="fac-surface flex items-start gap-3 p-4 sm:p-5">
                    <svg aria-hidden="true" class="mt-0.5 w-5 h-5 shrink-0 text-teal-800" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm font-semibold text-ink-900" x-show="error === 'unavailable'" x-text="u.error_title"></p>
                        <p class="text-sm leading-relaxed text-slate-700" :class="error === 'unavailable' ? 'mt-1' : ''" x-text="message(error)"></p>
                        <div class="mt-3 flex flex-wrap gap-x-4 gap-y-2" x-show="error === 'unavailable'">
                            <button type="button" @click="retry()" class="min-h-[44px] rounded-lg bg-[#0b3b40] px-4 text-sm font-semibold text-white hover:bg-teal-900 {{ $focus }}" x-text="u.retry"></button>
                            <a :href="mapsSearch" target="_blank" rel="noopener noreferrer" class="inline-flex items-center min-h-[44px] text-sm font-semibold text-teal-800 underline underline-offset-4 {{ $focus }}" x-text="l.maps_fallback"></a>
                        </div>
                    </div>
                </div>

                <div x-show="!point && !loading && !locating && !error && !places.length" x-cloak class="fac-surface px-5 py-14 text-center">
                    <svg aria-hidden="true" class="mx-auto mb-4 h-9 w-9 text-teal-800" fill="none" stroke="currentColor" stroke-width="1.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1116 0z"/><circle cx="12" cy="10" r="2.5"/></svg>
                    <p class="font-display text-2xl text-ink-900" x-text="u.start_title"></p>
                    <p class="mx-auto max-w-sm mt-2 text-sm leading-relaxed text-slate-600" x-text="u.start_text"></p>
                </div>

                <template x-if="meta && !loading">
                    <div class="space-y-4">
                        <p x-show="meta.old_copy" role="status" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm leading-relaxed text-slate-700" x-text="l.old_copy"></p>
                        <p x-show="meta.expanded" role="status" class="rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm leading-relaxed text-slate-700" x-text="fill(u.widened, { req: meta.requested_radius_km, used: meta.radius_km })"></p>

                        <div x-show="!results.length" class="fac-surface px-5 py-12 text-center">
                            <p class="font-display text-2xl text-ink-900" x-text="u.empty_title"></p>
                            <p class="mx-auto max-w-sm mt-2 text-sm leading-relaxed text-slate-600" x-text="l.none"></p>
                            <button type="button" x-show="radius < radii[radii.length - 1]" @click="chooseRadius(radii[radii.length - 1])" class="mt-4 min-h-[44px] rounded-lg bg-[#0b3b40] px-4 text-sm font-semibold text-white hover:bg-teal-900 {{ $focus }}" x-text="fill(u.widest, { km: radii[radii.length - 1] })"></button>
                        </div>

                        <div x-show="results.length" class="space-y-2">
                            <p role="status" class="text-sm text-slate-600">
                                <strong class="font-semibold text-ink-900" x-text="fill(u.count, { shown: results.length, total: meta.total })"></strong>
                                <span x-text="fill(u.within, { km: meta.radius_km })"></span>
                            </p>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                                <label class="flex items-center gap-1.5 text-xs text-slate-600">
                                    <span x-text="l.sort"></span>
                                    <select x-model="sort" @change="$nextTick(() => photosFor(visible()))" class="min-h-[44px] rounded-lg bg-transparent border-0 pl-1 pr-7 text-sm text-ink-900 {{ $focus }}">
                                        <option value="distance" x-text="l.sort_distance"></option>
                                        <option value="name" x-text="l.sort_name"></option>
                                    </select>
                                </label>
                                <button type="button" @click="onlyPhone = !onlyPhone; limit = 12; photosFor(visible())" :aria-pressed="onlyPhone" class="fac-selection inline-flex items-center gap-1.5 min-h-[44px] rounded-lg px-2 text-xs font-medium text-slate-700 {{ $focus }}">
                                    <span aria-hidden="true" class="grid place-items-center w-4 h-4 rounded border border-slate-400" :class="onlyPhone ? 'bg-teal-800 border-teal-800 text-white' : ''"><svg x-show="onlyPhone" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span>
                                    <span x-text="u.has_phone"></span>
                                </button>
                                <button type="button" @click="onlyHours = !onlyHours; limit = 12; photosFor(visible())" :aria-pressed="onlyHours" class="fac-selection inline-flex items-center gap-1.5 min-h-[44px] rounded-lg px-2 text-xs font-medium text-slate-700 {{ $focus }}">
                                    <span aria-hidden="true" class="grid place-items-center w-4 h-4 rounded border border-slate-400" :class="onlyHours ? 'bg-teal-800 border-teal-800 text-white' : ''"><svg x-show="onlyHours" class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></svg></span>
                                    <span x-text="u.has_hours"></span>
                                </button>
                            </div>
                            <p class="text-xs leading-relaxed text-slate-600" x-text="l.confirm"></p>
                        </div>

                        <div x-show="results.length && !shown().length" class="fac-surface p-8 text-center">
                            <p class="text-sm text-ink-800" x-text="u.no_match"></p>
                            <button type="button" @click="clearFilters()" class="mt-2 min-h-[44px] text-sm font-semibold text-teal-800 underline underline-offset-4 rounded {{ $focus }}" x-text="u.clear"></button>
                        </div>

                        {{-- One directory surface, distinct rows. Only factual photos or a category icon; no fake imagery. --}}
                        <ol x-show="shown().length" class="fac-surface overflow-hidden">
                            <template x-for="f in visible()" :key="f.id">
                                <li class="fac-result p-4 sm:p-5">
                                    <div class="flex items-start gap-3 sm:gap-4">
                                        <div class="shrink-0 flex flex-col items-center w-[58px] sm:w-20">
                                            <div class="relative w-[58px] h-[58px] sm:h-20 sm:w-20 rounded-xl overflow-hidden bg-[#eef5f3] text-teal-800">
                                                <template x-if="showPhoto(f)">
                                                    <img :src="f.photo_url" :alt="fill(u.photo_of, { name: f.name })" width="100" height="100" loading="lazy" referrerpolicy="no-referrer" x-on:error="f.photo_failed = true" class="absolute inset-0 h-full w-full" :class="isLogo(f) ? 'object-contain bg-white p-2' : 'object-cover'">
                                                </template>
                                                <template x-if="!showPhoto(f)">
                                                    <div class="absolute inset-0 grid place-items-center">
                                                        <svg aria-hidden="true" class="w-7 h-7 sm:w-9 sm:h-9" fill="none" stroke="currentColor" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path :d="icons[f.category] || icons.all"/></svg>
                                                    </div>
                                                </template>
                                            </div>
                                            <template x-if="showPhoto(f)">
                                                <a :href="photoSource(f.photo_url)" target="_blank" rel="noopener noreferrer" class="min-h-[44px] text-[11px] leading-tight text-slate-600 underline underline-offset-2 text-center flex items-center justify-center {{ $focus }}" x-text="u.photo_note"></a>
                                            </template>
                                            <span x-show="!showPhoto(f)" class="mt-1.5 text-[10px] leading-tight text-slate-500 text-center" x-text="u.no_photo"></span>
                                        </div>

                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap justify-between items-baseline gap-x-3 gap-y-1">
                                                <p class="text-[11px] sm:text-xs font-medium uppercase tracking-[.07em] text-teal-800" x-text="typeName(f.category)"></p>
                                                <p class="text-right leading-tight">
                                                    <span class="text-sm font-semibold text-ink-900 tabular-nums" x-text="distance(f.distance_km)"></span>
                                                    <span class="text-[11px] text-slate-500 block sm:inline" x-text="u.straight"></span>
                                                </p>
                                            </div>
                                            <h3 class="mt-1 text-base sm:text-lg font-semibold leading-snug text-ink-900" x-text="f.name"></h3>
                                            <p class="mt-1 text-sm leading-relaxed text-slate-600">
                                                <span class="sr-only" x-text="l.address"></span><span x-text="f.address || u.no_address"></span>
                                            </p>
                                            <div class="mt-2.5 flex flex-wrap gap-x-3 gap-y-1 text-xs leading-relaxed">
                                                <span class="inline-flex items-baseline gap-1.5 text-slate-600">
                                                    <span aria-hidden="true" class="h-1.5 w-1.5 shrink-0 rounded-full self-center" :class="f.status === 'community' || f.status === 'unverified' ? 'bg-slate-400' : 'bg-emerald-600'"></span>
                                                    <span x-text="f.status === 'community' ? u.community : l.status[f.status]"></span>
                                                </span>
                                                <span x-show="f.category === 'hospital' && f.emergency === 'yes'" class="text-red-800 font-medium" x-text="u.er_yes"></span>
                                                <span x-show="f.category === 'hospital' && f.emergency !== 'yes'" class="text-amber-900" x-text="u.er_unknown"></span>
                                                <span x-show="f.stale" class="text-amber-900" x-text="l.stale"></span>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="mt-3.5 sm:ml-24">
                                        <dl class="space-y-1.5 text-xs sm:text-sm leading-relaxed text-slate-600">
                                            <div x-show="f.phone" class="flex items-start flex-wrap gap-x-2"><dt class="font-medium text-ink-800" x-text="l.phone"></dt><dd class="min-w-0" x-text="f.phone"></dd></div>
                                            <div x-show="f.opening_hours" class="flex items-start flex-wrap gap-x-2"><dt class="font-medium text-ink-800" x-text="u.hours"></dt><dd class="min-w-0" x-text="f.opening_hours"></dd></div>
                                            <div x-show="!f.phone || !f.opening_hours"><dd x-text="!f.phone && !f.opening_hours ? u.no_contact : (!f.phone ? u.no_phone : u.no_hours)"></dd></div>
                                        </dl>
                                        <div class="mt-3 flex items-center flex-wrap gap-x-3 gap-y-1.5">
                                            <a :href="directions(f)" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 justify-center min-h-[44px] rounded-lg bg-[#0b3b40] px-3.5 text-xs sm:text-sm font-semibold text-white hover:bg-teal-900 {{ $focus }}">
                                                <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M3 11.5 21 3l-8.5 18-2.5-7-7-2.5z"/></svg>
                                                <span x-text="l.directions"></span>
                                            </a>
                                            <template x-if="f.phone">
                                                <a :href="dial(f.phone)" :aria-label="fill(l.call, { number: f.phone })" class="inline-flex items-center gap-1.5 min-h-[44px] rounded px-1 text-xs sm:text-sm font-semibold text-teal-800 hover:underline {{ $focus }}">
                                                    <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M6 3h3l2 5-2.5 2a15 15 0 005.5 5.5l2-2.5 5 2v3a3 3 0 01-3 3A15 15 0 013 6a3 3 0 013-3z"/></svg>
                                                    <span x-text="l.call_short"></span>
                                                </a>
                                            </template>
                                            <template x-if="f.website">
                                                <a :href="f.website" target="_blank" rel="noopener noreferrer" class="inline-flex items-center min-h-[44px] rounded px-1 text-xs sm:text-sm font-medium text-teal-800 hover:underline {{ $focus }}" x-text="l.website"></a>
                                            </template>
                                        </div>
                                        <details class="mt-1.5 text-xs leading-relaxed text-slate-600">
                                            <summary class="flex items-center gap-2 min-h-[44px] w-fit cursor-pointer rounded font-medium text-teal-800 {{ $focus }}">
                                                <span x-text="u.details"></span>
                                                <svg aria-hidden="true" class="fac-chevron w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></svg>
                                            </summary>
                                            <div class="space-y-1.5 border-l border-teal-900/10 pl-3 break-words">
                                                <p x-show="f.services.length"><strong x-text="l.services + ': '"></strong><span x-text="f.services.join(', ')"></span></p>
                                                <p x-text="f.checked_on ? fill(l.checked_on, { date: f.checked_on }) : u.never_checked"></p>
                                                <p x-show="f.source_name === 'OpenStreetMap' && f.updated_on" x-text="fill(l.updated_on, { date: f.updated_on })"></p>
                                                <template x-if="f.source_url">
                                                    <a :href="f.source_url" target="_blank" rel="noopener noreferrer" class="inline-flex items-center min-h-[44px] rounded underline underline-offset-4 {{ $focus }}" x-text="l.source"></a>
                                                </template>
                                            </div>
                                        </details>
                                    </div>
                                </li>
                            </template>
                        </ol>

                        <button type="button" x-show="shown().length > limit" @click="limit += 12; photosFor(visible())" class="w-full min-h-[48px] rounded-lg border border-teal-900/20 bg-white text-sm font-semibold text-teal-800 hover:bg-primary-light {{ $focus }}" x-text="fill(u.show_more, { n: shown().length - limit })"></button>
                    </div>
                </template>
            </section>

            {{-- Provenance and privacy disclosures --}}
            <footer class="border-t border-teal-900/10 pt-4 text-xs leading-relaxed text-slate-600 space-y-2">
                <p x-text="u.network_note"></p>
                <p x-text="l.privacy"></p>
                <p x-text="u.photos_note"></p>
                <details>
                    <summary class="flex items-center gap-2 min-h-[44px] w-fit cursor-pointer rounded font-medium text-teal-800 {{ $focus }}" x-text="l.status_help"></summary>
                    <template x-for="(meaning, key) in l.status_meaning" :key="key">
                        <p class="mb-1"><strong x-text="l.status[key] + ': '"></strong><span x-text="meaning"></span></p>
                    </template>
                </details>
                <p>
                    <span x-show="meta" x-text="meta ? fill(l.retrieved, { date: meta.retrieved_on }) : ''"></span>
                    <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer" class="underline rounded {{ $focus }}" x-text="l.attribution"></a>
                </p>
            </footer>
        </div>
    </div>
</div>
