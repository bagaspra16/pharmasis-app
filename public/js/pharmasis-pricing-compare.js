(() => {
    'use strict';
    document.querySelectorAll('[data-pricing-scroll-top]').forEach(link => {
        link.addEventListener('click', event => {
            if (event.defaultPrevented || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || (event.button && event.button !== 0)) return;
            event.preventDefault();
            const reducedMotion = window.matchMedia?.('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({ top: 0, left: 0, behavior: reducedMotion ? 'instant' : 'smooth' });
        });
    });
    const dialog = document.getElementById('ph-price-compare-dialog');
    if (!dialog) return;
    const closeButton = dialog.querySelector('[data-pricing-compare-close]');
    if (!closeButton) return;
    let opener = null;
    const restore = () => {
        const previous = opener;
        opener = null;
        dialog.removeAttribute('data-fallback');
        previous?.focus({ preventScroll: true });
    };
    const close = () => {
        if (!dialog.hasAttribute('open')) return;
        if (typeof dialog.close === 'function') dialog.close();
        else {
            dialog.removeAttribute('open');
            restore();
        }
    };
    document.querySelectorAll('[data-pricing-compare-open]').forEach(button => {
        button.addEventListener('click', () => {
            if (dialog.hasAttribute('open')) return;
            opener = button;
            if (typeof dialog.showModal === 'function') dialog.showModal();
            else {
                dialog.setAttribute('data-fallback', '');
                dialog.setAttribute('open', '');
            }
            closeButton.focus({ preventScroll: true });
        });
    });
    closeButton.addEventListener('click', close);
    dialog.addEventListener('close', restore);
    dialog.addEventListener('keydown', event => {
        if (event.key === 'Escape' && dialog.hasAttribute('data-fallback')) {
            event.preventDefault();
            close();
        }
    });
})();
