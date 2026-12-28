(() => {
    'use strict';
    const dialog = document.getElementById('pharmasis-logout-dialog');
    if (!dialog) return;
    const cancel = dialog.querySelector('[data-logout-cancel]');
    const accept = dialog.querySelector('[data-logout-accept]');
    const title = dialog.querySelector('#pharmasis-logout-title');
    if (!cancel || !accept || !title) return;
    let pending = null;
    let allowed = null;
    let previousFocus = null;
    let translations = {};
    try { translations = JSON.parse(dialog.dataset.logoutTranslations || '{}'); } catch (_) {}
    function updateLanguage() {
        const dictionary = translations[document.documentElement.lang] || translations.en || {};
        dialog.querySelectorAll('[data-logout-i18n]').forEach(node => {
            const value = dictionary[node.dataset.logoutI18n];
            if (value) node.textContent = value;
        });
    }
    updateLanguage();
    window.addEventListener('pharmasis:languageChanged', updateLanguage);

    // Capture before global navigation feedback: an unconfirmed submit must never start loading.
    // The server POST and CSRF token remain intact.
    document.addEventListener('submit', event => {
        const form = event.target;
        if (!form.matches?.('form[data-logout-confirm]')) return;
        if (allowed === form) {
            allowed = null;
            return;
        }
        if (typeof dialog.showModal !== 'function') {
            if (!window.confirm(title.textContent)) event.preventDefault();
            return;
        }
        event.preventDefault();
        if (dialog.open) return;
        updateLanguage();
        pending = form;
        previousFocus = event.submitter || document.activeElement;
        dialog.showModal();
        cancel.focus();
    }, true);
    function dismiss() {
        pending = null;
        const focus = previousFocus;
        previousFocus = null;
        if (dialog.open) dialog.close();
        focus?.focus();
    }
    cancel.addEventListener('click', dismiss);
    dialog.addEventListener('cancel', event => {
        event.preventDefault();
        dismiss();
    });
    dialog.addEventListener('close', () => {
        if (!dialog.open) dismiss();
    });
    accept.addEventListener('click', () => {
        const form = pending;
        if (!form) return;
        pending = null;
        previousFocus = null;
        dialog.close();
        // One authorized submit. Never use a GET, URL navigation, or forged token.
        if (typeof form.requestSubmit === 'function') {
            allowed = form;
            try { form.requestSubmit(); } finally { allowed = null; }
        } else {
            HTMLFormElement.prototype.submit.call(form);
        }
    });
})();
