{{-- Component for partials/facility-finder. Include it outside any <template>, where scripts do not run. --}}
@php
    $facilityLanguages = ['en', 'id', 'ja', 'es', 'zh', 'ar', 'fr', 'de', 'ko', 'pt', 'ru'];
    $facilityDictionaries = [];
    foreach ($facilityLanguages as $locale) {
        $facilityDictionaries[$locale] = trans('facilities', [], $locale);
    }
@endphp
<script>
    // Positions and results live only in this component: nothing is written to browser storage.
    function facilityFinder(preset = 'all', initialMode = 'full') {
        const dictionaries = {!! \Illuminate\Support\Js::from($facilityDictionaries) !!};
        const language = () => {
            const selected = window.PharmasisI18n ? window.PharmasisI18n.getLanguage() : 'en';
            return Object.prototype.hasOwnProperty.call(dictionaries, selected) ? selected : 'en';
        };

        return {
            lang: language(), fixedReportLocale: false,
            mode: initialMode || 'full',
            category: preset || 'all',
            radius: {{ (int) config('facilities.default_radius_km') }},
            contextReason: '',
            query: '', places: [], point: null, results: [], meta: null,
            prefetchedData: null, prefetchPromise: null,
            loading: false, locating: false, autoStarted: false, error: '',
            sort: 'distance', onlyPhone: false, onlyHours: false,
            knownNumber: null, fallbackNumber: @js(config('triage.default_emergency_number')), numberCountry: null,

            init() {
                window.addEventListener('pharmasis:languageChanged', () => { if (!this.fixedReportLocale) this.lang = language(); });
            },
            get l() { return dictionaries[this.lang]; },
            get number() { return this.knownNumber || this.fallbackNumber; },
            get mapsSearch() {
                const near = this.point ? `${this.point.lat},${this.point.lon}` : this.query;
                return 'https://www.google.com/maps/search/' + encodeURIComponent('hospital clinic pharmacy near ' + near);
            },
            fill(text, values) {
                return Object.entries(values).reduce((out, [k, v]) => out.replace(':' + k, v ?? ''), text || '');
            },
            shown() {
                const list = this.results.filter(f => (!this.onlyPhone || f.phone) && (!this.onlyHours || f.opening_hours));
                // The server order (nearest first; listed emergency departments first) is kept.
                return this.sort === 'name' ? [...list].sort((a, b) => a.name.localeCompare(b.name)) : list;
            },
            scrollCarousel(delta) {
                if (this.$refs.carousel) {
                    this.$refs.carousel.scrollBy({ left: delta, behavior: 'smooth' });
                }
            },
            async post(url, fields = {}) {
                const body = new FormData();
                Object.entries(fields).forEach(([k, v]) => body.append(k, v));
                const res = await fetch(url, {
                    method: 'POST', body,
                    headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content, 'Accept': 'application/json' },
                });
                return res.json();
            },

            /**
             * Automatically resolves location right on open:
             * 1. Hydrate immediately from background prefetch started during AI processing (0ms wait when ready).
             * 2. In a MediCheck report, attempt high-accuracy GPS with browser consent.
             * 3. If unavailable/declined, use the same-origin approximate IP lookup.
             */
            async autoStart() {
                if (this.autoStarted) return;
                this.autoStarted = true;

                if (!this.prefetchedData && this.prefetchPromise) {
                    this.locating = true;
                    try {
                        const awaited = await this.prefetchPromise;
                        if (awaited) this.prefetchedData = awaited;
                    } catch (e) {}
                    this.locating = false;
                }

                if (this.prefetchedData && this.prefetchedData.point) {
                    const pf = this.prefetchedData;
                    this.point = { ...pf.point };
                    if (pf.fallbackNumber) this.fallbackNumber = pf.fallbackNumber;
                    if (pf.numberCountry) this.numberCountry = pf.numberCountry;
                    if (pf.category === this.category && Array.isArray(pf.results)) {
                        this.results = pf.results.map(r => ({ ...r, photo_failed: false }));
                        this.meta = pf.meta || null;
                        if (pf.meta?.expanded && pf.meta?.radius_km) {
                            this.radius = Number(pf.meta.radius_km);
                        }
                        if (this.results.some(r => !r.photo_url)) {
                            this.hydratePhotos(this.request || 1);
                        }
                        return;
                    }
                    await this.search({ autoExpand: true });
                    return;
                }

                if (window.isSecureContext && navigator.geolocation) {
                    let permission = null;
                    try {
                        permission = navigator.permissions?.query
                            ? (await navigator.permissions.query({ name: 'geolocation' })).state : null;
                    } catch (e) {}
                    if (permission === 'granted' || (this.mode === 'medicore' && permission !== 'denied')) {
                        this.useMyLocation(true);
                        return;
                    }
                }

                await this.locateByIp(false);
            },

            useMyLocation(silentFallbackToIp = false) {
                this.error = '';
                this.places = [];
                if (!navigator.geolocation || !window.isSecureContext) {
                    if (silentFallbackToIp) {
                        this.locateByIp(false);
                        return;
                    }
                    this.error = 'no_geolocation';
                    return;
                }
                this.locating = true;
                navigator.geolocation.getCurrentPosition(
                    pos => {
                        this.locating = false;
                        const metres = Math.round(pos.coords.accuracy || 0);
                        // Preserve 5 decimal places (~1 m) for accurate distance ranking while server coarsens grid to Overpass.
                        this.point = {
                            lat: pos.coords.latitude.toFixed(5),
                            lon: pos.coords.longitude.toFixed(5),
                            label: '',
                            country: '',
                            source: 'gps',
                            accuracy_m: metres > 0 && metres <= 1000 ? metres : null,
                            rough: metres > 1000 || !metres ? 'device' : null,
                            km: Math.max(1, Math.round(metres / 1000)),
                        };
                        if (typeof this.resolveEmergencyNetwork === 'function') this.resolveEmergencyNetwork();
                        this.search({ autoExpand: true });
                    },
                    () => {
                        this.locating = false;
                        if (silentFallbackToIp) {
                            this.locateByIp(false);
                        } else {
                            this.error = 'denied';
                        }
                    },
                    { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 }
                );
            },

            async locateByIp(explicitClick = false) {
                this.error = '';
                this.places = [];
                this.locating = true;
                try {
                    const data = await this.post('/facilities/locate');
                    if (data.emergency) {
                        this.numberCountry = data.emergency.country;
                        this.fallbackNumber = data.emergency.number;
                        if (typeof this.setVisitorEmergencyCountry === 'function') this.setVisitorEmergencyCountry(data.emergency.country);
                    }

                    let loc = data.success && data.location ? data.location : null;
                    const isLocalHost = ['localhost', '127.0.0.1', '::1'].includes(window.location.hostname);

                    // If server only saw a private/internal proxy IP on a remote host, verify visitor's own public IP in browser.
                    if (this.mode !== 'medicore' && (!loc || loc.ip_is_private) && !isLocalHost) {
                        const browserLoc = await this.browserPublicIpLookup();
                        if (browserLoc) {
                            loc = browserLoc;
                        }
                    }

                    if (loc && !loc.ip_is_private && Number.isFinite(Number(loc.lat)) && Number.isFinite(Number(loc.lon))) {
                        this.point = {
                            lat: Number(loc.lat).toFixed(4),
                            lon: Number(loc.lon).toFixed(4),
                            label: loc.label || '',
                            country: loc.country_code || '',
                            source: 'ip',
                            rough: 'ip',
                            km: loc.accuracy_km || 10,
                        };
                        if (typeof this.setVisitorEmergencyCountry === 'function') {
                            const countries = @js(config('facilities.countries'));
                            this.setVisitorEmergencyCountry(countries[(loc.country_code || '').toLowerCase()] || null);
                        }
                        this.locating = false;
                        await this.search({ autoExpand: true });
                        return;
                    }
                } catch (e) {
                    // Fail cleanly into manual fallback if auto-locate couldn't reach endpoint.
                }
                this.locating = false;
                if ((explicitClick || this.mode === 'medicore') && !this.point) {
                    this.error = 'unavailable';
                }
            },

            async browserPublicIpLookup() {
                try {
                    const ctrl = new AbortController();
                    const timer = setTimeout(() => ctrl.abort(), 3500);
                    const res = await fetch('https://ipwho.is/', { signal: ctrl.signal });
                    clearTimeout(timer);
                    if (!res.ok) return null;
                    const d = await res.json();
                    if (!d || d.success !== true || !d.latitude || !d.longitude) return null;
                    return {
                        lat: Number(d.latitude),
                        lon: Number(d.longitude),
                        label: [d.city, d.region, d.country].filter(Boolean).join(', '),
                        country_code: (d.country_code || '').toLowerCase(),
                        accuracy_km: d.city ? 10 : 35,
                        ip_is_private: false,
                    };
                } catch (e) {
                    return null;
                }
            },

            async findPlace() {
                this.error = '';
                this.places = [];
                if (this.query.trim().length < 3) { this.error = 'short'; return; }
                this.loading = true;
                try {
                    const data = await this.post('/facilities/geocode', { query: this.query.trim(), lang: this.lang });
                    if (!data.success) this.error = data.error === 'busy' ? 'busy' : 'unavailable';
                    else if (!data.places.length) this.error = 'no_place';
                    // Several matches: the user chooses rather than the app guessing.
                    else if (data.places.length > 1) this.places = data.places;
                    else { this.usePlace(data.places[0]); return; }
                } catch (e) { this.error = 'unavailable'; }
                this.loading = false;
                if (this.error || this.places.length) { this.meta = null; this.results = []; this.point = null; }
            },
            usePlace(p) {
                this.places = [];
                this.point = { lat: p.lat, lon: p.lon, label: p.label, country: p.country || '', source: 'place', rough: p.wide ? 'place' : null };
                this.search({ autoExpand: false });
            },
            rerun() {
                if (this.point) this.search({ autoExpand: false });
            },
            async search(opts = {}) {
                if (!this.point) return;
                this.loading = true;
                this.error = '';
                this.meta = null;
                this.results = [];
                const request = this.request = (this.request || 0) + 1;
                try {
                    const fields = {
                        lat: this.point.lat,
                        lon: this.point.lon,
                        radius: this.radius,
                        category: this.category,
                        auto_expand: opts.autoExpand ? '1' : '0',
                    };
                    if (this.point.country) fields.country = this.point.country;
                    const data = await this.post('/facilities/search', fields);
                    // A newer search was started while this one was running.
                    if (request !== this.request) return;
                    if (data.emergency) {
                        this.numberCountry = data.emergency.country;
                        this.fallbackNumber = data.emergency.number;
                    }
                    if (!data.success) this.error = 'unavailable';
                    else {
                        this.results = (data.results || []).map(r => ({ ...r, photo_failed: false }));
                        this.meta = data.meta;
                        if (data.meta?.expanded && data.meta?.radius_km) {
                            this.radius = Number(data.meta.radius_km);
                        }
                        this.hydratePhotos(request);
                    }
                } catch (e) {
                    if (request !== this.request) return;
                    this.error = 'unavailable';
                }
                this.loading = false;
            },

            async hydratePhotos(requestId) {
                const missing = this.results
                    .slice(0, 12)
                    .filter(r => !r.photo_url)
                    .map(r => ({ id: r.id, name: r.name, lat: r.lat, lon: r.lon, wikidata: r.wikidata || null, wikipedia: r.wikipedia || null }));
                if (!missing.length) return;
                try {
                    const res = await fetch('/facilities/photos', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                            'Accept': 'application/json',
                        },
                        body: JSON.stringify({ items: missing }),
                    });
                    if (!res.ok || requestId !== this.request) return;
                    const data = await res.json();
                    const map = data.photos || {};
                    this.results = this.results.map(r => (map[r.id] && !r.photo_url) ? { ...r, photo_url: map[r.id], photo_failed: false } : r);
                } catch (e) {}
            },
        };
    }
</script>
