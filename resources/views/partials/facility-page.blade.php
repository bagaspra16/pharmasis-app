{{-- The /facilities page. Record text is bound with x-text only.
     MediCheck result screens use partials/facility-finder instead. --}}
@php
    $focus = 'focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:ring-teal-700';
@endphp
<div x-data="facilityPage(@js($preset))" x-init="autoStart()" class="fac-page space-y-4 lg:space-y-0 lg:grid lg:grid-cols-[320px_minmax(0,1fr)] xl:grid-cols-[360px_minmax(0,1fr)] lg:items-start lg:gap-6">
    <style>
        .fac-page :is(button, select, summary, a[href]) { cursor: pointer; }
        .fac-page button:disabled { cursor: not-allowed; }
        .fac-page :is(button:not(:disabled), a[href], summary):active { transform: translateY(1px); }
        .fac-page summary:hover { text-decoration: underline; }
        .fac-page select:hover { border-color: #0f766e; }
        /* The spinner stops after five seconds; the status text stays. */
        .fac-page .animate-spin { animation-iteration-count: 5; }
        @media (min-width: 1024px) {
            .fac-side { position: sticky; top: 6rem; max-height: calc(100vh - 7rem); overflow-y: auto; scrollbar-width: thin; }
        }
        /* Short screens: tighten the left column so all of it fits. */
        @media (min-width: 1024px) and (max-height: 820px) {
            .fac-side { top: 5.5rem; max-height: calc(100vh - 6rem); }
            .fac-side header { padding-top: .75rem; padding-bottom: .75rem; }
            .fac-side h1 { font-size: 1.5rem; }
            .fac-side section button[aria-pressed] svg { display: none; }
            .fac-side section button[aria-pressed] { min-height: 44px; }
        }
    </style>

    <div class="fac-side space-y-3 lg:space-y-2">
    {{-- ── Where ───────────────────────────────────────────────── --}}
    <header class="rounded-3xl bg-[#0b3b40] px-5 py-4 text-white">
        <h1 class="font-display text-3xl sm:text-4xl lg:text-3xl leading-[1.05]" x-text="u.heading"></h1>
        <p class="mt-1 text-sm text-teal-50 lg:hidden" x-text="u.lead"></p>

        <form @submit.prevent="findPlace()" class="mt-3">
            <label for="facility-place" class="block text-sm font-semibold mb-1.5" x-text="u.where"></label>
            <div class="flex flex-col sm:flex-row gap-2">
                <input id="facility-place" type="text" x-model="query" maxlength="200" autocomplete="street-address" :placeholder="u.placeholder"
                    class="w-full sm:flex-1 min-w-0 min-h-[48px] rounded-xl border-0 bg-white px-4 text-base text-ink-900 placeholder:text-ink-500 focus:outline-none focus-visible:ring-4 focus-visible:ring-primary">
                <button type="submit" :disabled="loading || locating"
                    class="min-h-[48px] rounded-xl bg-primary px-6 lg:px-4 text-base font-bold text-ink-900 hover:bg-soft disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-4 focus-visible:ring-white"
                    x-text="loading || locating ? u.searching : u.search"></button>
            </div>
        </form>

        <div class="mt-2 flex flex-wrap items-center gap-x-4 lg:gap-x-3 gap-y-1">
            <button type="button" @click="useMyLocation(false)" :disabled="loading || locating"
                class="inline-flex items-center gap-2 min-h-[44px] rounded-xl border border-teal-200/60 px-4 lg:px-3 text-sm font-semibold hover:bg-white/10 disabled:opacity-60 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-4 focus-visible:ring-white">
                <svg aria-hidden="true" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="12" r="7"/><circle cx="12" cy="12" r="2"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3"/></svg>
                <span x-text="u.use_location"></span>
            </button>
            <button type="button" @click="locateByIp(true)" :disabled="loading || locating"
                class="min-h-[44px] text-sm text-teal-50 underline underline-offset-4 hover:text-white disabled:opacity-60 disabled:cursor-not-allowed rounded focus:outline-none focus-visible:ring-4 focus-visible:ring-white"
                x-text="u.network"></button>
        </div>

        <div x-show="places.length" x-cloak class="mt-4 rounded-2xl bg-white p-2 text-ink-900">
            <h2 class="px-2 py-1.5 text-sm font-bold" x-text="l.choose_place"></h2>
            <template x-for="p in places" :key="p.lat + ',' + p.lon">
                <button type="button" @click="usePlace(p)" class="block w-full min-h-[44px] rounded-xl px-3 py-2 text-left text-sm break-words hover:bg-primary-light {{ $focus }}" x-text="p.label"></button>
            </template>
        </div>

        <div x-show="point" x-cloak class="mt-3 border-t border-white/15 pt-2 text-sm">
            <p class="break-words"><span class="text-teal-100" x-text="u.near"></span> <strong x-text="placeName()"></strong></p>
            <p x-show="point?.rough === 'ip'" class="mt-0.5 text-amber-200" x-text="u.rough_ip"></p>
            <p x-show="point?.rough === 'device'" class="mt-0.5 text-amber-200" x-text="fill(l.rough_device, { km: point?.km || 2 })"></p>
            <p x-show="point?.rough === 'place'" class="mt-0.5 text-amber-200" x-text="l.rough_place"></p>
        </div>
    </header>

    {{-- ── Emergency ───────────────────────────────────────────── --}}
    <div class="flex items-center justify-between gap-3 rounded-2xl border border-red-300 bg-red-50 px-4 py-2">
        <p class="text-sm font-semibold text-red-900" x-text="category === 'emergency' ? l.emergency_title : u.emergency_short"></p>
        <a :href="'tel:' + number" class="inline-flex flex-shrink-0 items-center min-h-[44px] rounded-xl bg-red-700 px-5 text-sm font-bold text-white hover:bg-red-800 {{ $focus }}"
            x-text="fill(l.call, { number })"></a>
    </div>

    {{-- ── What ────────────────────────────────────────────────── --}}
    <section aria-labelledby="facility-types">
        <h2 id="facility-types" class="text-base font-bold" x-text="u.need"></h2>
        <div class="mt-2 grid grid-cols-3 sm:grid-cols-6 lg:grid-cols-3 gap-2">
            <template x-for="key in (moreTypes || otherTypes.includes(category) ? mainTypes.concat(otherTypes) : mainTypes)" :key="key">
                <button type="button" @click="choose(key)" :disabled="loading" :aria-pressed="category === key"
                    class="flex flex-col items-center justify-center gap-1.5 min-h-[64px] lg:min-h-[56px] lg:gap-1 lg:py-1.5 rounded-2xl border px-2 py-2 text-xs font-semibold text-center leading-tight disabled:cursor-not-allowed {{ $focus }}"
                    :class="category === key ? 'border-[#0b3b40] bg-[#0b3b40] text-white' : 'border-teal-900/15 bg-white text-ink-800 hover:border-teal-700 hover:bg-primary-light'">
                    <svg aria-hidden="true" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path :d="icons[key]"/></svg>
                    <span x-text="typeName(key)"></span>
                </button>
            </template>
        </div>
        <div class="mt-2 flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
        <button type="button" x-show="!otherTypes.includes(category)" @click="moreTypes = !moreTypes" :aria-expanded="moreTypes"
            class="min-h-[44px] rounded text-sm font-semibold text-teal-800 underline underline-offset-4 {{ $focus }}"
            x-text="moreTypes ? u.fewer_types : u.more_types"></button>

        <div class="ml-auto lg:ml-0 flex flex-wrap items-center gap-2" role="group" :aria-label="l.radius">
            <span class="text-sm font-semibold" x-text="l.radius"></span>
            <div class="inline-flex rounded-xl border border-teal-900/15 bg-white p-1">
                <template x-for="km in radii" :key="km">
                    <button type="button" @click="chooseRadius(km)" :disabled="loading" :aria-pressed="radius === km"
                        class="min-h-[44px] min-w-[52px] rounded-lg px-2 text-sm font-semibold disabled:cursor-not-allowed {{ $focus }}"
                        :class="radius === km ? 'bg-[#0b3b40] text-white' : 'text-ink-700 hover:bg-primary-light'"
                        x-text="km + ' km'"></button>
                </template>
            </div>
        </div>
        </div>
    </section>

    </div>

    {{-- ── Results ─────────────────────────────────────────────── --}}
    <div class="min-w-0 space-y-4">
    <section aria-labelledby="facility-results" class="space-y-3">
        <h2 id="facility-results" class="sr-only" x-text="u.results"></h2>

        {{-- Loading --}}
        <div x-show="loading || locating" x-cloak class="space-y-3">
            <p role="status" class="flex items-center gap-3 text-sm font-semibold text-teal-900">
                <svg aria-hidden="true" class="w-5 h-5 animate-spin motion-reduce:animate-none" fill="none" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-opacity=".25" stroke-width="3"/><path d="M21 12a9 9 0 00-9-9" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg>
                <span x-text="locating && !loading ? u.locating : u.loading"></span>
            </p>
            <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2 2xl:grid-cols-3">
            <template x-for="n in [1, 2, 3, 4, 5, 6]" :key="n">
                <div aria-hidden="true" class="overflow-hidden rounded-2xl border border-teal-900/10 bg-white">
                    <div class="h-36 sm:h-40 bg-slate-100"></div>
                    <div class="p-4">
                    <div class="space-y-2"><div class="h-3.5 w-2/3 rounded bg-slate-100"></div><div class="h-3 w-5/6 rounded bg-slate-100"></div><div class="h-9 w-40 rounded-xl bg-slate-100"></div></div>
                    </div>
                </div>
            </template>
            </div>
        </div>

        {{-- Error --}}
        <div x-show="error && !loading && !locating" x-cloak role="alert" class="rounded-2xl border border-amber-300 bg-amber-50 p-5">
            <p class="text-base font-bold text-amber-950" x-show="error === 'unavailable'" x-text="u.error_title"></p>
            <p class="text-sm text-amber-950" x-text="message(error)"></p>
            <div class="mt-3 flex flex-wrap gap-2" x-show="error === 'unavailable'">
                <button type="button" @click="retry()" class="min-h-[44px] rounded-xl bg-[#0b3b40] px-5 text-sm font-bold text-white hover:bg-teal-900 {{ $focus }}" x-text="u.retry"></button>
                <a :href="mapsSearch" target="_blank" rel="noopener noreferrer" class="inline-flex items-center min-h-[44px] rounded-xl border border-amber-800 px-4 text-sm font-semibold text-amber-950 hover:bg-amber-100 {{ $focus }}" x-text="l.maps_fallback"></a>
            </div>
        </div>

        {{-- Nothing searched yet --}}
        <div x-show="!point && !loading && !locating && !error && !places.length" x-cloak class="rounded-2xl border border-dashed border-teal-900/30 bg-white p-6 text-center">
            <p class="text-base font-bold" x-text="u.start_title"></p>
            <p class="mt-1 text-sm text-ink-700" x-text="u.start_text"></p>
        </div>

        <template x-if="meta && !loading">
            <div class="space-y-3">
                <p x-show="meta.old_copy" class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2 text-sm text-amber-950" x-text="l.old_copy"></p>
                <p x-show="meta.expanded" class="rounded-xl border border-teal-700/30 bg-primary-light px-3 py-2 text-sm text-teal-950" x-text="fill(u.widened, { req: meta.requested_radius_km, used: meta.radius_km })"></p>

                {{-- Empty --}}
                <div x-show="!results.length" class="rounded-2xl border border-dashed border-teal-900/30 bg-white p-6 text-center">
                    <p class="text-base font-bold" x-text="u.empty_title"></p>
                    <p class="mt-1 text-sm text-ink-700" x-text="l.none"></p>
                    <button type="button" x-show="radius < radii[radii.length - 1]" @click="chooseRadius(radii[radii.length - 1])"
                        class="mt-3 min-h-[44px] rounded-xl bg-[#0b3b40] px-5 text-sm font-bold text-white hover:bg-teal-900 {{ $focus }}"
                        x-text="fill(u.widest, { km: radii[radii.length - 1] })"></button>
                </div>

                <div x-show="results.length" class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
                    <p role="status" class="text-sm text-ink-700">
                        <strong class="text-lg text-ink-900" x-text="fill(u.count, { shown: results.length, total: meta.total })"></strong>
                        <span x-text="fill(u.within, { km: meta.radius_km })"></span>
                    </p>
                    <div class="flex flex-wrap items-center gap-2">
                        <label class="flex items-center gap-2 text-sm">
                            <span x-text="l.sort"></span>
                            <select x-model="sort" @change="$nextTick(() => photosFor(visible()))" class="min-h-[44px] rounded-xl border border-teal-900/15 bg-white pl-3 pr-8 text-sm cursor-pointer {{ $focus }}">
                                <option value="distance" x-text="l.sort_distance"></option>
                                <option value="name" x-text="l.sort_name"></option>
                            </select>
                        </label>
                        <button type="button" @click="onlyPhone = !onlyPhone; limit = 12; photosFor(visible())" :aria-pressed="onlyPhone"
                            class="min-h-[44px] rounded-xl border px-3 text-sm font-semibold {{ $focus }}"
                            :class="onlyPhone ? 'border-[#0b3b40] bg-[#0b3b40] text-white' : 'border-teal-900/15 bg-white text-ink-800 hover:bg-primary-light'"
                            x-text="u.has_phone"></button>
                        <button type="button" @click="onlyHours = !onlyHours; limit = 12; photosFor(visible())" :aria-pressed="onlyHours"
                            class="min-h-[44px] rounded-xl border px-3 text-sm font-semibold {{ $focus }}"
                            :class="onlyHours ? 'border-[#0b3b40] bg-[#0b3b40] text-white' : 'border-teal-900/15 bg-white text-ink-800 hover:bg-primary-light'"
                            x-text="u.has_hours"></button>
                    </div>
                    <p class="w-full text-sm font-semibold text-ink-800" x-text="l.confirm"></p>
                </div>

                <div x-show="results.length && !shown().length" class="rounded-2xl border border-dashed border-teal-900/30 bg-white p-5 text-center">
                    <p class="text-sm" x-text="u.no_match"></p>
                    <button type="button" @click="clearFilters()" class="mt-2 min-h-[44px] rounded text-sm font-bold text-teal-800 underline underline-offset-4 {{ $focus }}" x-text="u.clear"></button>
                </div>

                <ol class="grid gap-3 md:grid-cols-2 lg:grid-cols-1 xl:grid-cols-2 2xl:grid-cols-3">
                    <template x-for="f in visible()" :key="f.id">
                        <li class="flex flex-col overflow-hidden rounded-2xl border border-teal-900/10 bg-white">
                            {{-- Cover, as on a LinkedIn page. A default cover is drawn when there is no trustworthy photo. --}}
                            <div class="relative h-36 sm:h-40 bg-primary-light">
                                <template x-if="showPhoto(f)">
                                    <img :src="f.photo_url" :alt="fill(u.photo_of, { name: f.name })" width="640" height="240" loading="lazy" referrerpolicy="no-referrer"
                                        x-on:error="f.photo_failed = true" class="absolute inset-0 w-full h-full" :class="isLogo(f) ? 'object-contain bg-white p-4' : 'object-cover'">
                                </template>
                                <template x-if="!showPhoto(f)">
                                    <div class="absolute inset-0 flex flex-col items-center justify-center gap-1.5 bg-gradient-to-br from-primary-light to-soft/60 text-teal-900">
                                        <svg aria-hidden="true" class="w-14 h-14 opacity-60" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path :d="icons[f.category] || icons.all"/></svg>
                                        <span class="text-xs font-semibold" x-text="u.no_photo"></span>
                                    </div>
                                </template>
                                <p class="absolute right-3 top-3 rounded-xl bg-white px-3 py-1.5 text-right shadow-sm">
                                    <span class="block text-lg font-extrabold leading-tight text-[#0b3b40] tabular-nums" x-text="distance(f.distance_km)"></span>
                                    <span class="block text-xs text-ink-700" x-text="u.straight"></span>
                                </p>
                                <template x-if="showPhoto(f)">
                                    <a :href="photoSource(f.photo_url)" target="_blank" rel="noopener noreferrer"
                                        class="absolute bottom-0 right-0 inline-flex items-center min-h-[44px] rounded-tl-xl bg-ink-900 px-3 text-xs text-white underline underline-offset-2 {{ $focus }}"
                                        x-text="u.photo_note"></a>
                                </template>
                            </div>

                            <div class="relative flex flex-1 flex-col p-4 pt-0">
                                <div aria-hidden="true" class="-mt-7 w-14 h-14 rounded-2xl border-4 border-white bg-[#0b3b40] text-white flex items-center justify-center">
                                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path :d="icons[f.category] || icons.all"/></svg>
                                </div>
                                <h3 class="mt-2 text-base sm:text-lg font-bold leading-snug break-words" x-text="f.name"></h3>
                                <p class="text-sm text-ink-500" x-text="typeName(f.category)"></p>

                            <p class="mt-3 flex flex-wrap gap-1.5 text-xs font-semibold">
                                <span x-show="f.category === 'hospital' && f.emergency === 'yes'" class="rounded-md bg-red-100 px-2 py-1 text-red-900" x-text="u.er_yes"></span>
                                <span x-show="f.category === 'hospital' && f.emergency !== 'yes'" class="rounded-md bg-amber-100 px-2 py-1 text-amber-950" x-text="u.er_unknown"></span>
                                <span class="rounded-md px-2 py-1" :class="f.status === 'community' || f.status === 'unverified' ? 'bg-slate-100 text-slate-800' : 'bg-emerald-100 text-emerald-900'"
                                    x-text="f.status === 'community' ? u.community : l.status[f.status]"></span>
                                <span x-show="f.stale" class="rounded-md bg-amber-100 px-2 py-1 text-amber-950" x-text="l.stale"></span>
                            </p>

                            <dl class="mt-3 space-y-1 text-sm text-ink-700 break-words">
                                <div><dt class="sr-only" x-text="l.address"></dt><dd x-text="f.address || u.no_address"></dd></div>
                                <div x-show="f.phone" class="flex flex-wrap gap-x-2"><dt class="font-semibold" x-text="l.phone"></dt><dd x-text="f.phone"></dd></div>
                                <div x-show="f.opening_hours" class="flex flex-wrap gap-x-2"><dt class="font-semibold" x-text="u.hours"></dt><dd x-text="f.opening_hours"></dd></div>
                                <div x-show="!f.phone || !f.opening_hours"><dd class="text-ink-500" x-text="!f.phone && !f.opening_hours ? u.no_contact : (!f.phone ? u.no_phone : u.no_hours)"></dd></div>
                            </dl>

                            <div class="mt-auto pt-3 flex flex-wrap gap-2">
                                <a :href="directions(f)" target="_blank" rel="noopener noreferrer"
                                    class="inline-flex flex-1 sm:flex-none items-center justify-center min-h-[44px] rounded-xl bg-[#0b3b40] px-5 text-sm font-bold text-white hover:bg-teal-900 {{ $focus }}"
                                    x-text="l.directions"></a>
                                <template x-if="f.phone">
                                    <a :href="dial(f.phone)" :aria-label="fill(l.call, { number: f.phone })"
                                        class="inline-flex flex-1 sm:flex-none items-center justify-center min-h-[44px] rounded-xl border-2 border-[#0b3b40] px-5 text-sm font-bold text-[#0b3b40] hover:bg-primary-light {{ $focus }}"
                                        x-text="l.call_short"></a>
                                </template>
                                <template x-if="f.website">
                                    <a :href="f.website" target="_blank" rel="noopener noreferrer"
                                        class="inline-flex items-center justify-center min-h-[44px] rounded-xl border border-teal-900/20 px-4 text-sm font-semibold text-ink-800 hover:bg-primary-light {{ $focus }}"
                                        x-text="l.website"></a>
                                </template>
                            </div>

                            <details class="mt-2 text-sm text-ink-700">
                                <summary class="flex items-center min-h-[44px] w-fit cursor-pointer rounded font-semibold text-teal-800 {{ $focus }}" x-text="u.details"></summary>
                                <div class="space-y-1 break-words">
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

                <button type="button" x-show="shown().length > limit" @click="limit += 12; photosFor(visible())"
                    class="w-full min-h-[48px] rounded-2xl border-2 border-[#0b3b40] bg-white text-sm font-bold text-[#0b3b40] hover:bg-primary-light {{ $focus }}"
                    x-text="fill(u.show_more, { n: shown().length - limit })"></button>
            </div>
        </template>
    </section>

    {{-- ── About the data ──────────────────────────────────────── --}}
    <footer class="border-t border-teal-900/10 pt-4 text-xs text-ink-700 space-y-1.5">
        <p x-text="u.network_note"></p>
        <p x-text="l.privacy"></p>
        <p x-text="u.photos_note"></p>
        <details>
            <summary class="flex items-center min-h-[44px] w-fit cursor-pointer rounded font-semibold text-teal-800 {{ $focus }}" x-text="l.status_help"></summary>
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
