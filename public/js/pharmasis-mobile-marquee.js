(() => {
    'use strict';
    const touch = window.matchMedia('(hover: none)');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const views = [...document.querySelectorAll('.med-marquee-container,.pharma-partner-loop')];
    if (!views.length) return;
    const entries = views.map(view => {
        const medicine = view.classList.contains('med-marquee-container');
        const track = view.querySelector(medicine ? '.med-marquee-track' : '.pharma-partner-track');
        const group = track?.firstElementChild;
        return { view, track, group, medicine, visible: false, touching: false, pauseUntil: 0, position: 0, written: null };
    }).filter(e => e.group && e.track.children.length > 1);
    let raf = null, last = null;
    const enabled = () => touch.matches && !reduced.matches;
    const suspend = entry => { entry.pauseUntil = performance.now() + 1400; entry.position = Math.abs(entry.view.scrollLeft); };
    function stop() {
        if (raf !== null) cancelAnimationFrame(raf);
        raf = last = null;
    }
    function sync() {
        if (!enabled() || document.hidden || !entries.some(e => e.visible)) { stop(); return; }
        if (raf === null) raf = requestAnimationFrame(tick);
    }
    function tick(now) {
        raf = null;
        if (!enabled() || document.hidden || !entries.some(e => e.visible)) return stop();
        const dt = last === null ? 0 : Math.min(50, now - last);
        last = now;
        for (const e of entries) {
            if (!e.visible || !e.view.hasAttribute('data-mobile-marquee')) continue;
            const {view, track, group} = e;
            const groupWidth = group.offsetWidth;
            const keyboardFocus = view.contains(document.activeElement) && document.activeElement?.matches(':focus-visible');
            if (e.touching || now < e.pauseUntil || keyboardFocus || track.classList.contains('is-paused') ||
                document.querySelector('dialog[open]') || document.body.style.overflow === 'hidden' ||
                document.documentElement.hasAttribute('data-home-booting') || groupWidth <= view.clientWidth) continue;
            // Fractional accumulation prevents integer scrollLeft rounding from stalling slow motion.
            const actual = Math.abs(view.scrollLeft);
            if (e.written === null || Math.abs(actual - e.written) > 1) e.position = actual;
            e.position = (e.position + dt * (e.medicine ? .024 : .020)) % groupWidth;
            const sign = getComputedStyle(view).direction === 'rtl' ? -1 : 1;
            view.scrollLeft = sign * e.position;
            e.written = Math.abs(view.scrollLeft);
        }
        sync();
    }
    function refresh() {
        for (const e of entries) {
            if (enabled()) e.view.setAttribute('data-mobile-marquee', '');
            else {
                e.view.removeAttribute('data-mobile-marquee');
                e.written = null;
            }
            e.position = Math.abs(e.view.scrollLeft);
        }
        sync();
    }
    const observer = 'IntersectionObserver' in window ? new IntersectionObserver(changes => {
        for (const change of changes) {
            const e = entries.find(candidate => candidate.view === change.target);
            if (e) e.visible = change.isIntersecting;
        }
        sync();
    }) : null;
    for (const e of entries) {
        const begin = () => { e.touching = true; suspend(e); };
        const end = () => { e.touching = false; suspend(e); sync(); };
        e.view.addEventListener('touchstart', begin, { passive: true });
        e.view.addEventListener('touchend', end, { passive: true });
        e.view.addEventListener('touchcancel', end, { passive: true });
        e.view.addEventListener('scroll', () => {
            if (e.written === null || Math.abs(Math.abs(e.view.scrollLeft) - e.written) > 1) suspend(e);
        }, { passive: true });
        e.view.addEventListener('focusout', () => suspend(e));
        if (observer) observer.observe(e.view); else e.visible = true;
    }
    touch.addEventListener?.('change', refresh);
    reduced.addEventListener?.('change', refresh);
    document.addEventListener('visibilitychange', sync);
    window.addEventListener('pagehide', stop);
    window.addEventListener('pageshow', refresh);
    refresh();
})();
