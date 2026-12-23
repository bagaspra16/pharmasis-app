{{-- Page-only behaviour for /facilities. Searching and locating stay in facilityFinder(). --}}
<script>
    function facilityPage(preset) {
        const component = facilityFinder(preset, 'full');
        const lookUpFirstPhotos = component.hydratePhotos;
        const extra = {
            emergencyNumbers: @js(config('triage.emergency_numbers')),
            emergencySources: @js(config('facilities.emergency_sources')),
            visitorEmergencyCountry: '',
            manualEmergencyCountry: '',
            get emergencyCountry() { return this.manualEmergencyCountry || this.visitorEmergencyCountry; },
            get localEmergencyNumber() { return this.emergencyNumbers[this.emergencyCountry] || ''; },
            get localEmergencySource() { return this.emergencySources[this.emergencyCountry] || ''; },
            setVisitorEmergencyCountry(country) {
                this.visitorEmergencyCountry = this.emergencyNumbers[country] ? country : '';
            },
            async resolveEmergencyNetwork() {
                try {
                    const result = await this.post('/facilities/locate');
                    this.setVisitorEmergencyCountry(result.emergency?.country);
                } catch (e) { /* The explicit country selector remains available. */ }
            },
            limit: 12,
            moreTypes: false,
            mainTypes: ['all', 'emergency', 'hospital', 'puskesmas', 'clinic', 'pharmacy'],
            otherTypes: ['care', 'doctor', 'dentist', 'laboratory'],
            radii: @js(array_values(config('facilities.radius_km'))),
            icons: {
                all: 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
                emergency: 'M12 3l9.5 17h-19zM12 10v4M12 17h.01',
                hospital: 'M4 21V6a1 1 0 011-1h14a1 1 0 011 1v15M2 21h20M12 8v6M9 11h6',
                puskesmas: 'M3 11l9-7 9 7M5 10v11h14V10M12 12v6M9 15h6',
                clinic: 'M6 3v6a4 4 0 008 0V3M10 13v3a5 5 0 0010 0v-2M20 14a2 2 0 100-4 2 2 0 000 4z',
                pharmacy: 'M10.5 20.5a4.95 4.95 0 01-7-7l10-10a4.95 4.95 0 017 7zM8.5 8.5l7 7',
                care: 'M3 12h4l2-6 4 12 2-6h6',
                doctor: 'M12 12a4 4 0 100-8 4 4 0 000 8zM4 21a8 8 0 0116 0',
                dentist: 'M8 3C5 3 4 5.5 4 8c0 4 2 5 2.5 9 .3 2 1 4 2 4 1.8 0 1.2-6 3.500-6s1.700 6 3.500 6c1 0 1.700-2 2-4C18 13 20 12 20 8c0-2.500-1-5-4-5-1.700 0-2.300 1-4 1s-2.300-1-4-1z',
                laboratory: 'M9 3h6M10 3v6l-5.500 9.500A1.700 1.700 0 006 21h12a1.700 1.700 0 001.500-2.500L14 9V3M8 15h8',
            },

            get u() { return this.l.ui; },
            typeName(key) { return this.u.types[key]; },
            choose(key) {
                if (this.category === key) return;
                this.category = key;
                this.limit = 12;
                this.rerun();
            },
            chooseRadius(km) {
                if (this.radius === km) return;
                this.radius = km;
                this.limit = 12;
                this.rerun();
            },
            visible() { return this.shown().slice(0, this.limit); },
            retry() {
                this.error = '';
                if (this.point) this.search({ autoExpand: false });
                else this.locateByIp(true);
            },
            clearFilters() { this.onlyPhone = false; this.onlyHours = false; },
            message(code) { return code ? (this.u.errors[code] || this.l.errors[code]) : ''; },
            placeName() {
                if (!this.point) return '';
                return this.point.label || (this.point.source === 'gps' ? this.l.my_location : this.l.ip_location);
            },
            distance(km) {
                return km < 1 ? Math.max(10, Math.round(km * 1000)) + ' m' : km.toFixed(1) + ' km';
            },
            directions(f) { return 'https://www.google.com/maps/dir/?api=1&destination=' + f.lat + ',' + f.lon; },
            dial(phone) { return 'tel:' + phone.replace(/[^\d+]/g, ''); },

            // Photos already on a record were attached by map contributors. Remember which, then look up the rest.
            hydratePhotos(request) {
                this.results.forEach(r => r.tagged = !!r.photo_url);
                return lookUpFirstPhotos.call(this, request);
            },
            async photosFor(list) {
                const missing = list.filter((r, i) => !r.photo_url && !r.photo_asked && this.results.indexOf(r) >= 12).slice(0, 12);
                if (!missing.length) return;
                missing.forEach(r => r.photo_asked = true);
                try {
                    const res = await fetch('/facilities/photos', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content },
                        body: JSON.stringify({ items: missing.map(r => ({ id: r.id, name: r.name, lat: r.lat, lon: r.lon, wikidata: r.wikidata || null, wikipedia: r.wikipedia || null })) }),
                    });
                    if (!res.ok) return;
                    const photos = (await res.json()).photos || {};
                    missing.forEach(r => { if (photos[r.id]) r.photo_url = photos[r.id]; });
                } catch (e) { /* the default cover stays */ }
            },
            fileName(url) {
                try { return decodeURIComponent(url.split('?')[0].split('/').pop()).replace(/^\d+px-/, ''); }
                catch (e) { return ''; }
            },
            // A looked-up photo is a guess by name, so its file name must point to a health facility or a logo.
            showPhoto(f) {
                if (!f.photo_url || f.photo_failed) return false;
                const name = this.fileName(f.photo_url).replace(/[_-]+/g, ' ');
                return f.tagged || /(hospital|rumah ?sakit|\brs(u|ud|up|ia|ab)?\b|klinik|clinic|puskesmas|apotek|apotik|pharmacy|medical|medika|logo)/i.test(name);
            },
            isLogo(f) { return /logo/i.test(this.fileName(f.photo_url)); },
            photoSource(url) {
                const wiki = url.split('?')[0].match(/(?:upload|thumb)\.wikimedia\.org\/wikipedia\/([a-z-]+)\//);
                if (!wiki && !url.startsWith('https://commons.wikimedia.org/')) return url;
                // Thumbnail addresses end in ".../File.jpg/500px-File.jpg".
                const parts = url.split('?')[0].split('/');
                const name = url.includes('/thumb/') ? parts[parts.length - 2] : parts[parts.length - 1];
                const host = wiki && wiki[1] !== 'commons' ? wiki[1] + '.wikipedia.org' : 'commons.wikimedia.org';
                return 'https://' + host + '/wiki/File:' + name;
            },
        };

        // defineProperties keeps getters live; Object.assign would freeze their values.
        return Object.defineProperties(component, Object.getOwnPropertyDescriptors(extra));
    }
</script>
