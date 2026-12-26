{{-- Facility search.
     $mode: 'full' (standalone /facilities page) | 'medicore' (auto-located smooth horizontal card carousel without search form).
     $categoryExpr / $category: preset category.
     $numberExpr: optional Alpine expression giving known emergency number.
     $contextReasonExpr: optional Alpine expression explaining why this facility type matches clinical context.
     All record text is bound with x-text. --}}
@if (config('facilities.enabled'))
@php $ffMode = $mode ?? 'full'; @endphp
<div x-data="facilityFinder(@js($category ?? 'all'), @js($ffMode))"
    x-init="
        @isset($categoryExpr) category = ({{ $categoryExpr }}) || category; @endisset
        @isset($numberExpr) knownNumber = {{ $numberExpr }}; @endisset
        @isset($contextReasonExpr) contextReason = {{ $contextReasonExpr }} || ''; @endisset
        @isset($prefetchExpr) prefetchedData = {{ $prefetchExpr }} || null; @endisset
        @isset($prefetchPromiseExpr) prefetchPromise = {{ $prefetchPromiseExpr }} || null; @endisset
        if (mode === 'medicore' && typeof reportLocale === 'function') { lang = reportLocale(); fixedReportLocale = true; }
        autoStart();
    "
    class="rounded-3xl bg-white border border-slate-200 text-left"
    :class="mode === 'medicore' ? 'p-4 space-y-3 shadow-sm' : 'p-5 space-y-4'">

    {{-- Header --}}
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="min-w-0">
            <h3 class="font-bold text-slate-900" :class="mode === 'medicore' ? 'text-base' : 'text-lg'" x-text="l.title"></h3>
            <p class="text-slate-500 text-xs" x-show="mode === 'full'" x-text="l.intro"></p>
            <p class="text-slate-600 text-xs truncate" x-show="mode === 'medicore' && contextReason" x-text="contextReason"></p>
        </div>
        <div class="flex items-center gap-1.5 flex-shrink-0">
            <span x-show="point" x-cloak
                class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-semibold border"
                :class="point?.source === 'gps' && !point?.rough ? 'bg-emerald-50 text-emerald-800 border-emerald-200' : 'bg-teal-50 text-teal-800 border-teal-200'">
                <span x-text="point?.source === 'gps' ? (point?.accuracy_m ? fill(l.gps_precision, { m: point.accuracy_m }) : l.my_location) : (point?.label || l.ip_location)"></span>
            </span>
            <button x-show="mode === 'medicore'" type="button" @click="useMyLocation(false)" :disabled="loading || locating"
                class="inline-flex items-center gap-1 rounded-full bg-teal-700 hover:bg-teal-800 px-3 py-1 text-[11px] font-bold text-white disabled:opacity-50 transition-colors"
                :title="l.use_location">
                <span x-text="l.gps_short"></span>
            </button>
        </div>
    </div>

    <p x-show="mode === 'medicore' && point?.rough === 'ip'" class="text-xs leading-relaxed text-amber-800" x-text="fill(l.rough_ip, { km: point?.km || 10 })"></p>
    <p x-show="mode === 'medicore' && point?.rough === 'device'" class="text-xs leading-relaxed text-amber-800" x-text="fill(l.rough_device, { km: point?.km || 2 })"></p>

    {{-- Emergency direct dial bar --}}
    <div class="rounded-xl bg-rose-50/80 border border-rose-200 px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2" x-show="category === 'emergency'">
        <p class="text-xs sm:text-sm font-semibold text-rose-900" x-text="l.emergency_title"></p>
        <a x-show="knownNumber || numberCountry" :href="(knownNumber || numberCountry) ? 'tel:' + number : null" class="inline-flex items-center gap-1.5 rounded-xl bg-rose-700 hover:bg-rose-800 px-4 py-2 text-xs sm:text-sm font-bold text-white transition-colors"
            x-text="fill(l.call, { number })"></a>
    </div>

    {{-- Compact 1-tap category pills (always available to switch Hospital/Puskesmas/Clinic/Pharmacy with zero typing) --}}
    <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5" style="scrollbar-width:none;">
        <template x-for="(label, key) in l.quick_chips" :key="key">
            <button type="button" @click="category = key; rerun()" :disabled="loading"
                class="flex-shrink-0 px-3 py-1 rounded-full text-[11px] font-semibold border transition-colors disabled:opacity-50"
                :class="category === key ? 'bg-teal-700 text-white border-teal-700 shadow-sm' : 'bg-slate-50 text-slate-700 border-slate-200 hover:border-teal-400 hover:bg-teal-50'"
                x-text="label"></button>
        </template>
    </div>

    {{-- Full search / filter controls ONLY on /facilities (hidden inside MediCore) --}}
    <template x-if="mode === 'full'">
        <div class="space-y-3">
            <div x-show="contextReason" x-cloak class="rounded-xl bg-teal-50/80 border border-teal-200 px-3.5 py-2.5 text-xs text-teal-900 flex items-start gap-2">
                <span class="font-bold uppercase tracking-wider text-[10px] px-2 py-0.5 rounded-full bg-teal-700 text-white flex-shrink-0" x-text="l.context_match"></span>
                <span class="leading-relaxed font-medium" x-text="contextReason"></span>
            </div>

            <div class="flex flex-wrap gap-3">
                <label class="flex flex-col gap-1 text-xs font-semibold text-slate-700">
                    <span x-text="l.category"></span>
                    <select x-model="category" @change="rerun()" class="rounded-lg border-slate-300 border text-sm px-2 py-2">
                        <template x-for="(label, key) in l.categories" :key="key">
                            <option :value="key" :selected="key === category" x-text="label"></option>
                        </template>
                    </select>
                </label>
                <label class="flex flex-col gap-1 text-xs font-semibold text-slate-700">
                    <span x-text="l.radius"></span>
                    <select x-model.number="radius" @change="rerun()" class="rounded-lg border-slate-300 border text-sm px-2 py-2">
                        @foreach (config('facilities.radius_km') as $km)
                            <option value="{{ $km }}" @selected($km === config('facilities.default_radius_km'))>{{ $km }} km</option>
                        @endforeach
                    </select>
                </label>
            </div>

            <div class="space-y-2">
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="useMyLocation(false)" :disabled="loading || locating"
                        class="flex-1 sm:flex-none rounded-full bg-teal-700 hover:bg-teal-800 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50 transition-colors"
                        x-text="point?.rough === 'ip' ? l.sharpen_gps : l.use_location"></button>
                    <button type="button" @click="locateByIp(true)" :disabled="loading || locating"
                        class="rounded-full border border-slate-300 hover:border-teal-500 px-4 py-2.5 text-xs font-semibold text-slate-700 disabled:opacity-50 transition-colors"
                        x-text="l.refresh_ip"></button>
                </div>
                <p class="text-xs text-slate-500" x-text="l.or"></p>
                <form @submit.prevent="findPlace()" class="flex flex-col sm:flex-row gap-2">
                    <input type="text" x-model="query" maxlength="200" :placeholder="l.manual" :aria-label="l.manual" autocomplete="street-address"
                        class="flex-1 min-w-0 rounded-lg border border-slate-300 px-3 py-2 text-sm">
                    <button type="submit" :disabled="loading || locating" class="rounded-full border border-teal-700 px-5 py-2 text-sm font-bold text-teal-800 disabled:opacity-50"
                        x-text="l.find_place"></button>
                </form>
                <p class="text-[11px] text-slate-500" x-text="l.privacy"></p>
            </div>

            <div x-show="places.length" class="space-y-2">
                <h4 class="text-sm font-bold text-slate-900" x-text="l.choose_place"></h4>
                <template x-for="p in places" :key="p.lat + ',' + p.lon">
                    <button type="button" @click="usePlace(p)" class="block w-full text-left rounded-xl border border-slate-300 px-3 py-2 text-sm break-words hover:border-teal-500" x-text="p.label"></button>
                </template>
            </div>

            <p x-show="point" class="text-xs text-slate-700 break-words">
                <strong x-text="l.around + ':'"></strong>
                <span x-text="point ? (point.label || (point.source === 'gps' ? l.my_location : l.ip_location)) : ''"></span>
                <span x-show="point?.rough === 'device'" class="block text-amber-800 mt-0.5" x-text="fill(l.rough_device, { km: point?.km || 2 })"></span>
                <span x-show="point?.rough === 'ip'" class="block text-amber-800 mt-0.5" x-text="fill(l.rough_ip, { km: point?.km || 10 })"></span>
                <span x-show="point?.rough === 'place'" class="block text-amber-800 mt-0.5" x-text="l.rough_place"></span>
            </p>
        </div>
    </template>

    {{-- Error banner --}}
    <p x-show="error" role="alert" class="rounded-xl bg-white border border-slate-200 px-3 py-2.5 text-xs leading-relaxed text-slate-700">
        <span x-text="error ? l.errors[error] : ''"></span>
        <a x-show="error === 'unavailable'" :href="mapsSearch" target="_blank" rel="noopener noreferrer" class="underline underline-offset-4 font-semibold text-teal-800 ml-1" x-text="l.maps_fallback"></a>
    </p>

    {{-- Loading state --}}
    <template x-if="(locating || loading) && mode === 'medicore'">
        <div class="flex gap-3 overflow-hidden py-1">
            <template x-for="n in [1,2,3]" :key="n">
                <div class="w-[238px] sm:w-[252px] flex-shrink-0 rounded-2xl border border-slate-200 bg-slate-50/70 overflow-hidden animate-pulse">
                    <div class="h-24 bg-slate-200/80"></div>
                    <div class="p-3 space-y-2">
                        <div class="h-3.5 bg-slate-200 rounded w-3/4"></div>
                        <div class="h-2.5 bg-slate-200/70 rounded w-full"></div>
                        <div class="h-7 bg-slate-200 rounded-xl w-full mt-2"></div>
                    </div>
                </div>
            </template>
        </div>
    </template>
    <p x-show="mode === 'full' && locating && !loading" role="status" class="text-sm text-teal-800 font-medium" x-text="l.auto_locating"></p>
    <p x-show="mode === 'full' && loading" role="status" class="text-sm text-slate-600" x-text="l.searching"></p>

    {{-- ════════════ MEDICORE MODE: Compact Horizontal Smooth Carousel ════════════ --}}
    <template x-if="mode === 'medicore' && meta && !loading">
        <div class="space-y-2">
            <div x-show="meta.expanded || meta.old_copy" class="flex flex-wrap gap-2 text-[11px] text-slate-600">
                <span x-show="meta.expanded" class="px-2.5 py-0.5 rounded-full bg-teal-50 text-teal-800 border border-teal-200"
                    x-text="fill(l.expanded_radius, { req: meta.requested_radius_km, used: meta.radius_km })"></span>
                <span x-show="meta.old_copy" class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-800 border border-amber-200"
                    x-text="l.old_copy"></span>
            </div>

            <p class="text-xs text-slate-600" x-show="!results.length" x-text="l.none"></p>

            <div x-show="results.length" class="relative group">
                {{-- Desktop subtle left/right smooth-scroll buttons --}}
                <button type="button" @click="scrollCarousel(-264)" :aria-label="l.scroll_left"
                    class="hidden sm:flex absolute left-1 top-1/2 -translate-y-1/2 z-10 w-8 h-8 rounded-full bg-white/95 border border-slate-200 shadow-md items-center justify-center text-slate-700 hover:bg-teal-50 hover:text-teal-800 opacity-90 hover:opacity-100 transition-opacity">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                </button>
                <button type="button" @click="scrollCarousel(264)" :aria-label="l.scroll_right"
                    class="hidden sm:flex absolute right-1 top-1/2 -translate-y-1/2 z-10 w-8 h-8 rounded-full bg-white/95 border border-slate-200 shadow-md items-center justify-center text-slate-700 hover:bg-teal-50 hover:text-teal-800 opacity-90 hover:opacity-100 transition-opacity">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </button>

                <ul x-ref="carousel"
                    class="flex gap-3 overflow-x-auto snap-x snap-mandatory scroll-smooth pb-1.5 px-0.5"
                    style="-webkit-overflow-scrolling: touch; scrollbar-width: thin;">
                    <template x-for="f in shown()" :key="f.id">
                        <li class="w-[238px] sm:w-[252px] flex-shrink-0 snap-start rounded-2xl border border-slate-200/90 bg-white overflow-hidden shadow-sm hover:shadow-md transition-shadow flex flex-col">
                            {{-- Compact Facility Photo Header --}}
                            <div class="relative h-24 w-full overflow-hidden bg-gradient-to-br from-teal-50 via-slate-100 to-emerald-50">
                                <template x-if="f.photo_url && !f.photo_failed">
                                    <img :src="f.photo_url" :alt="f.name" loading="lazy" referrerpolicy="no-referrer"
                                        x-on:error="f.photo_failed = true"
                                        class="w-full h-full object-cover" />
                                </template>
                                <template x-if="!f.photo_url || f.photo_failed">
                                    <div class="w-full h-full flex items-center justify-center">
                                        <div class="w-10 h-10 rounded-2xl bg-white/90 border border-teal-200/70 shadow-sm flex items-center justify-center text-teal-700">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                            </svg>
                                        </div>
                                    </div>
                                </template>
                                <div class="absolute inset-x-0 top-0 p-2 flex items-center justify-between gap-1 bg-gradient-to-b from-slate-900/45 to-transparent">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/95 text-slate-800 shadow-sm truncate max-w-[130px]"
                                        x-text="l.categories[f.category] || f.category"></span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-teal-700 text-white shadow-sm flex-shrink-0"
                                        x-text="f.distance_km < 1 ? (Math.max(10, Math.round(f.distance_km * 1000)) + ' m') : (f.distance_km.toFixed(1) + ' km')"></span>
                                </div>
                                <span x-show="f.emergency === 'yes'"
                                    class="absolute left-2 bottom-2 px-2 py-0.5 rounded-full text-[10px] font-bold bg-red-600 text-white shadow-sm"
                                    x-text="l.er_badge"></span>
                            </div>

                            {{-- Brief Accurate Info & Actions --}}
                            <div class="p-3 flex-1 flex flex-col justify-between gap-2">
                                <div class="min-w-0">
                                    <h4 class="text-sm font-bold text-slate-900 leading-snug line-clamp-1" :title="f.name" x-text="f.name"></h4>
                                    <p class="text-[11px] text-slate-500 line-clamp-1 mt-0.5" :title="f.address || ''"
                                        x-text="f.address || l.not_listed"></p>
                                    <p class="text-[11px] font-medium truncate mt-0.5"
                                        :class="f.opening_hours ? 'text-teal-700' : 'text-slate-400'"
                                        x-text="f.opening_hours || (f.phone ? f.phone : (f.source_name || 'OpenStreetMap'))"></p>
                                </div>
                                <div class="flex items-center gap-1.5 pt-0.5">
                                    <a :href="'https://www.google.com/maps/dir/?api=1&destination=' + f.lat + ',' + f.lon"
                                        target="_blank" rel="noopener noreferrer"
                                        class="flex-1 text-center rounded-xl bg-teal-700 hover:bg-teal-800 px-3 py-1.5 text-xs font-bold text-white transition-colors"
                                        x-text="l.directions_short"></a>
                                    <template x-if="f.phone">
                                        <a :href="'tel:' + f.phone.replace(/[^\d+]/g, '')" :title="f.phone"
                                            class="rounded-xl border border-teal-700/30 bg-teal-50 hover:bg-teal-100 px-2.5 py-1.5 text-xs font-bold text-teal-800 transition-colors"
                                            x-text="l.call_short"></a>
                                    </template>
                                    <template x-if="f.website">
                                        <a :href="f.website" target="_blank" rel="noopener noreferrer"
                                            class="rounded-xl border border-slate-200 hover:bg-slate-100 px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition-colors">Web</a>
                                    </template>
                                </div>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>
        </div>
    </template>

    {{-- ════════════ FULL MODE (/facilities page): Complete Directory & Meta ════════════ --}}
    <template x-if="mode === 'full' && meta && !loading">
        <div class="space-y-3">
            <p class="text-sm font-semibold text-slate-900" x-text="l.confirm"></p>
            <p x-show="meta.expanded" class="text-xs text-teal-800 bg-teal-50 border border-teal-200 rounded-lg px-3 py-1.5"
                x-text="fill(l.expanded_radius, { req: meta.requested_radius_km, used: meta.radius_km })"></p>
            <p x-show="meta.old_copy" class="text-xs text-amber-800" x-text="l.old_copy"></p>
            <p x-show="meta.truncated" class="text-xs text-amber-800" x-text="l.truncated"></p>

            <div class="flex flex-wrap items-center gap-3 text-xs text-slate-700" x-show="results.length">
                <label class="flex items-center gap-1">
                    <span x-text="l.sort"></span>
                    <select x-model="sort" class="rounded-lg border border-slate-300 px-2 py-1">
                        <option value="distance" x-text="l.sort_distance"></option>
                        <option value="name" x-text="l.sort_name"></option>
                    </select>
                </label>
                <label class="flex items-center gap-1 py-2"><input type="checkbox" x-model="onlyPhone"><span x-text="l.only_phone"></span></label>
                <label class="flex items-center gap-1 py-2"><input type="checkbox" x-model="onlyHours"><span x-text="l.only_hours"></span></label>
            </div>

            <p class="text-xs text-slate-500" role="status" x-show="results.length" x-text="fill(l.count, { shown: shown().length, total: meta.total })"></p>
            <p class="text-sm text-slate-700" x-show="!results.length" x-text="l.none"></p>

            <ul class="space-y-3">
                <template x-for="f in shown()" :key="f.id">
                    <li class="rounded-2xl border border-slate-200 overflow-hidden text-sm text-slate-700 break-words flex flex-col sm:flex-row">
                        <div class="sm:w-40 h-32 sm:h-auto flex-shrink-0 bg-slate-100 relative overflow-hidden">
                            <template x-if="f.photo_url && !f.photo_failed">
                                <img :src="f.photo_url" :alt="f.name" loading="lazy" referrerpolicy="no-referrer" x-on:error="f.photo_failed = true" class="w-full h-full object-cover" />
                            </template>
                            <template x-if="!f.photo_url || f.photo_failed">
                                <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-teal-50 to-slate-100 text-teal-700">
                                    <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                </div>
                            </template>
                        </div>
                        <div class="p-4 space-y-1 flex-1 min-w-0">
                            <h4 class="font-bold text-slate-900" x-text="f.name"></h4>
                            <p class="flex flex-wrap gap-1 text-xs">
                                <span class="rounded bg-slate-100 px-1.5 font-semibold" x-text="l.categories[f.category]"></span>
                                <span class="rounded px-1.5 font-semibold" :class="f.status === 'community' || f.status === 'unverified' ? 'bg-amber-100 text-amber-900' : 'bg-emerald-100 text-emerald-900'" x-text="l.status[f.status]"></span>
                                <span x-show="f.stale" class="rounded bg-amber-100 text-amber-900 px-1.5" x-text="l.stale"></span>
                            </p>
                            <p x-show="f.category === 'hospital'" class="text-xs font-semibold" :class="f.emergency === 'yes' ? 'text-slate-900' : 'text-amber-800'"
                                x-text="f.emergency === 'yes' ? l.emergency_yes : l.emergency_unknown"></p>
                            <p class="text-xs font-semibold text-teal-800"
                                x-text="f.distance_km < 1 ? fill(l.distance_m, { m: Math.max(10, Math.round(f.distance_km * 1000)) }) : fill(l.distance, { km: f.distance_km.toFixed(1) })"></p>
                            <p><span class="font-semibold" x-text="l.address + ': '"></span><span x-text="f.address || l.not_listed"></span></p>
                            <p><span class="font-semibold" x-text="l.phone + ': '"></span><span x-text="f.phone || l.not_listed"></span></p>
                            <p><span class="font-semibold" x-text="l.hours + ': '"></span><span x-text="f.opening_hours || l.not_listed"></span></p>
                            <p x-show="f.services.length"><span class="font-semibold" x-text="l.services + ': '"></span><span x-text="f.services.join(', ')"></span></p>
                            <p class="text-xs text-slate-500">
                                <span x-text="f.checked_on ? fill(l.checked_on, { date: f.checked_on }) : l.never_checked"></span>
                                <span x-show="f.source_name === 'OpenStreetMap' && f.updated_on" x-text="' · ' + fill(l.updated_on, { date: f.updated_on })"></span>
                            </p>
                            <p class="flex flex-wrap gap-2 pt-1">
                                <a :href="'https://www.google.com/maps/dir/?api=1&destination=' + f.lat + ',' + f.lon" target="_blank" rel="noopener noreferrer"
                                    class="rounded-full bg-teal-700 px-4 py-2 text-xs font-bold text-white" x-text="l.directions"></a>
                                <template x-if="f.phone"><a :href="'tel:' + f.phone.replace(/[^\d+]/g, '')" class="rounded-full border border-teal-700 px-4 py-2 text-xs font-bold text-teal-800" x-text="fill(l.call, { number: f.phone })"></a></template>
                                <template x-if="f.website"><a :href="f.website" target="_blank" rel="noopener noreferrer" class="rounded-full border border-slate-300 px-4 py-2 text-xs font-bold" x-text="l.website"></a></template>
                                <template x-if="f.source_url"><a :href="f.source_url" target="_blank" rel="noopener noreferrer" class="px-2 py-2 text-xs underline text-slate-600" x-text="l.source"></a></template>
                            </p>
                        </div>
                    </li>
                </template>
            </ul>

            <details class="text-xs text-slate-600">
                <summary class="cursor-pointer font-semibold py-2" x-text="l.status_help"></summary>
                <template x-for="(meaning, key) in l.status_meaning" :key="key">
                    <p><strong x-text="l.status[key] + ': '"></strong><span x-text="meaning"></span></p>
                </template>
            </details>
            <p class="text-[11px] text-slate-500">
                <span x-text="fill(l.retrieved, { date: meta.retrieved_on })"></span>
                <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener noreferrer" class="underline" x-text="l.attribution"></a>
            </p>
        </div>
    </template>
</div>

@endif
