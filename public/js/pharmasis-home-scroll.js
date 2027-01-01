(() => {
    'use strict';
    if (!document.getElementById('ceksehat-section') || !document.querySelector('.ph-home-content')) return;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const finePointer = window.matchMedia('(any-pointer: fine)');
    const root = document.scrollingElement || document.documentElement;
    let frame = null;
    let target = null;
    let lastFrame = null;
    let commanded = null;
    let direction = 0;
    let pixelInput = false;
    const maxScroll = () => Math.max(0, root.scrollHeight - root.clientHeight);
    const clamp = value => Math.max(0, Math.min(value, maxScroll()));

    function stop() {
        if (frame !== null) window.cancelAnimationFrame(frame);
        frame = null;
        target = lastFrame = commanded = null;
        direction = 0;
        pixelInput = false;
    }

    function scrollFrame(now) {
        frame = null;
        if (target === null || document.hidden || reduced.matches || !finePointer.matches) return stop();
        target = clamp(target);
        const current = window.scrollY;
        const elapsed = lastFrame === null ? 16 : Math.min(40, Math.max(1, now - lastFrame));
        lastFrame = now;
        const remaining = target - current;
        const finished = Math.abs(remaining) <= 1;
        const dampingMs = pixelInput ? 130 : 76;
        const step = Math.max(1, Math.abs(remaining) * (1 - Math.exp(-elapsed / dampingMs)));
        const next = finished ? target : current + Math.sign(remaining) * Math.min(step, Math.abs(remaining));
        // Instant here is intentional: the animation is already eased per frame.
        window.scrollTo({ top: next, behavior: 'instant' });
        commanded = window.scrollY;
        if (finished) return stop();
        frame = window.requestAnimationFrame(scrollFrame);
    }

    function hasNativeScrollTarget(event) {
        for (const element of event.composedPath()) {
            if (!(element instanceof Element)) continue;
            if (element === root || element === document.body) break;
            if (element.matches('input,textarea,select,[contenteditable]:not([contenteditable="false"]),iframe,[role="dialog"],dialog')) return true;
            const style = window.getComputedStyle(element);
            if (/(auto|scroll)/.test(style.overflowY) && element.scrollHeight > element.clientHeight + 1) return true;
            if (/(auto|scroll)/.test(style.overflowX) && element.scrollWidth > element.clientWidth + 1) return true;
        }
        return false;
    }

    function modalIsOpen() {
        if (document.body.style.overflow === 'hidden') return true;
        return [...document.querySelectorAll('dialog[open],[role="dialog"][aria-modal="true"]')]
            .some(element => element.getClientRects().length && window.getComputedStyle(element).visibility !== 'hidden');
    }

    function wheel(event) {
        // Pixel-mode wheels and trackpads already provide their own momentum.
        // Moderate the supplied distance slightly and ease toward it; never invent a second
        // velocity or long inertial tail. Touch, pinch and horizontal gestures
        // remain native.
        const mode = event.deltaMode;
        if (mode !== 0 && mode !== 1 && mode !== 2) return stop();
        if (!event.cancelable || event.defaultPrevented || reduced.matches || !finePointer.matches ||
            event.ctrlKey || event.metaKey || event.altKey || event.shiftKey ||
            event.deltaX !== 0 || !Number.isFinite(event.deltaY) || !event.deltaY ||
            document.hidden || modalIsOpen() || hasNativeScrollTarget(event)) return stop();
        pixelInput = mode === 0;
        const line = pixelInput ? 1 : parseFloat(window.getComputedStyle(root).lineHeight) || 18;
        const unit = pixelInput ? 1 : mode === 1 ? Math.max(16, Math.min(28, line)) : Math.max(1, root.clientHeight * .9);
        const delta = event.deltaY * unit * (pixelInput ? .60 : 1);
        const current = window.scrollY;
        const nextDirection = Math.sign(delta);
        // Reversing wheel direction discards the unconsumed old movement.
        if (target === null || direction !== nextDirection) {
            target = current;
            lastFrame = null;
            commanded = current;
        }
        direction = nextDirection;
        target = clamp(target + delta);
        if (Math.abs(target - current) <= 1) return stop();
        event.preventDefault();
        if (pixelInput) {
            // Bound pending movement during a fast trackpad burst. Apply excess
            // displacement immediately while easing only the last 48–80 px.
            // Thus the page follows the fingers without accumulating drag lag.
            const maxLag = Math.min(80, Math.max(48, root.clientHeight * .07));
            const remaining = target - current;
            if (Math.abs(remaining) > maxLag) {
                window.scrollTo({ top: target - Math.sign(remaining) * maxLag, behavior: 'instant' });
                commanded = window.scrollY;
            }
        }
        if (frame === null) frame = window.requestAnimationFrame(scrollFrame);
    }

    window.addEventListener('wheel', wheel, { passive: false });
    // Competing native navigation always cancels animation, including
    // keyboard, dragging scrollbars, anchors, touch, and history restoration.
    for (const name of ['pointerdown', 'touchstart', 'keydown', 'click', 'hashchange', 'popstate', 'pagehide', 'blur', 'resize']) {
        window.addEventListener(name, stop, { passive: true, capture: true });
    }
    document.addEventListener('visibilitychange', stop);
    reduced.addEventListener?.('change', stop);
    finePointer.addEventListener?.('change', stop);
    window.addEventListener('scroll', () => {
        // Capture external/programmatic movement without modifying it.
        if (frame !== null && commanded !== null && Math.abs(window.scrollY - commanded) > 2) stop();
    }, { passive: true });
})();
