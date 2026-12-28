const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

const source = fs.readFileSync(require('node:path').join(__dirname, '../../public/js/pharmasis-logout-v2.js'), 'utf8');

function setup({ native = true } = {}) {
    const document = new EventTarget();
    const listeners = [];
    const add = document.addEventListener.bind(document);
    document.addEventListener = (type, listener, options) => {
        if (type === 'submit') listeners.push({listener, capture: options === true || options?.capture === true});
        else add(type, listener, options);
    };
    let loadingStarted = 0;
    // Global navigation feedback is registered before the deferred logout script.
    document.addEventListener('submit', event => { if (!event.defaultPrevented) loadingStarted++; });
    const window = new EventTarget();
    const focusable = () => Object.assign(new EventTarget(), { focus() { document.activeElement = this; } });
    const trigger = focusable(), cancel = focusable(), accept = focusable();
    const translations = { en: { title: 'Sign out?' }, id: { title: 'Keluar?' } };
    const title = { dataset: { logoutI18n: 'title' }, textContent: '' };
    const dialog = Object.assign(new EventTarget(), {
        open: false,
        dataset: { logoutTranslations: JSON.stringify(translations) },
        querySelector(selector) { return ({ '[data-logout-cancel]': cancel, '[data-logout-accept]': accept, '#pharmasis-logout-title': title })[selector]; },
        querySelectorAll() { return [title]; },
        close() { this.open = false; this.dispatchEvent(new Event('close')); },
    });
    if (native) dialog.showModal = () => { dialog.open = true; };
    document.getElementById = () => dialog;
    document.documentElement = { lang: 'en' };
    document.activeElement = trigger;
    let confirmResult = false, confirmPrompt = null, submitted = 0;
    window.confirm = prompt => { confirmPrompt = prompt; return confirmResult; };
    const form = {
        matches: selector => selector === 'form[data-logout-confirm]',
        requestSubmit() { const event = submit(this); if (!event.defaultPrevented) submitted++; },
    };
    function submit(target = form) {
        const event = new Event('submit', { cancelable: true });
        Object.defineProperty(event, 'target', { value: target });
        Object.defineProperty(event, 'submitter', { value: trigger });
        for (const {listener} of listeners.filter(l=>l.capture)) listener(event);
        for (const {listener} of listeners.filter(l=>!l.capture)) listener(event);
        return event;
    }
    vm.runInNewContext(source, { document, window, Event, HTMLFormElement: { prototype: { submit() { submitted++; } } } });
    return { document, window, dialog, trigger, cancel, accept, title, submit, submitted: () => submitted, loadingStarted: () => loadingStarted, confirmPrompt: () => confirmPrompt, acceptFallback: () => {confirmResult=true;} };
}

test('logout confirmation cancels without submission, restores focus, and only accepts one POST', () => {
    const h = setup();
    assert.equal(h.submit().defaultPrevented, true);
    assert.equal(h.dialog.open, true);
    assert.equal(h.document.activeElement, h.cancel);
    h.cancel.dispatchEvent(new Event('click'));
    assert.equal(h.dialog.open, false);
    assert.equal(h.document.activeElement, h.trigger);
    assert.equal(h.submitted(), 0);
    assert.equal(h.loadingStarted(), 0);
    h.submit();
    h.dialog.close(); // native Escape also closes the dialog without a submit
    assert.equal(h.submitted(), 0);
    assert.equal(h.loadingStarted(), 0);
    h.submit();
    h.accept.dispatchEvent(new Event('click'));
    assert.equal(h.submitted(), 1);
    assert.equal(h.loadingStarted(), 1);
    h.accept.dispatchEvent(new Event('click'));
    assert.equal(h.submitted(), 1);
});

test('non-logout forms remain untouched and logout language follows the current document', () => {
    const h = setup();
    assert.equal(h.submit({ matches: () => false }).defaultPrevented, false);
    h.document.documentElement.lang = 'id';
    h.window.dispatchEvent(new Event('pharmasis:languageChanged'));
    assert.equal(h.title.textContent, 'Keluar?');
    h.submit();
    assert.equal(h.title.textContent, 'Keluar?');
});

test('browsers without native dialog fall back to localized confirmation', () => {
    const h = setup({ native: false });
    h.document.documentElement.lang = 'id';
    h.window.dispatchEvent(new Event('pharmasis:languageChanged'));
    assert.equal(h.submit().defaultPrevented, true);
    assert.equal(h.confirmPrompt(), 'Keluar?');
    h.acceptFallback();
    assert.equal(h.submit().defaultPrevented, false);
});
