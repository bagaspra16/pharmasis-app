const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const source = fs.readFileSync(require('node:path').join(__dirname, '../../public/js/pharmasis-pricing-compare.js'), 'utf8');

function setup(native = true, reduced = false) {
    let focused = null;
    const focusable = () => Object.assign(new EventTarget(), { focus() { focused = this; } });
    const buttons = [focusable(), focusable(), focusable()];
    const close = focusable();
    const topLink = focusable(), scrolls = [];
    const attrs = new Set();
    const dialog = Object.assign(new EventTarget(), {
        querySelector: () => close,
        setAttribute: name => attrs.add(name),
        removeAttribute: name => attrs.delete(name),
        hasAttribute: name => attrs.has(name),
    });
    if (native) {
        dialog.showModal = () => attrs.add('open');
        dialog.close = () => { attrs.delete('open'); dialog.dispatchEvent(new Event('close')); };
    }
    const document = { getElementById: () => dialog, querySelectorAll: selector => selector === '[data-pricing-scroll-top]' ? [topLink] : buttons };
    vm.runInNewContext(source, { document, window: { matchMedia:()=>({matches:reduced}), scrollTo:options=>scrolls.push({...options}) } });
    return {buttons, close, dialog, topLink, scrolls, focused:()=>focused, open:()=>attrs.has('open')};
}

test('all three comparison triggers open the same modal and closing restores the originating focus', () => {
    const h = setup();
    assert.equal(h.open(), false);
    h.buttons.forEach(button => {
        button.dispatchEvent(new Event('click'));
        assert.equal(h.open(), true);
        assert.equal(h.focused(), h.close);
        h.close.dispatchEvent(new Event('click'));
        assert.equal(h.open(), false);
        assert.equal(h.focused(), button);
    });
});
test('native Escape close restores focus through the close event', () => {
    const h = setup();
    h.buttons[1].dispatchEvent(new Event('click'));
    h.dialog.close();
    assert.equal(h.open(), false);
    assert.equal(h.focused(), h.buttons[1]);
});
test('non-native fallback opens inline, closes with Escape and restores focus', () => {
    const h = setup(false);
    h.buttons[2].dispatchEvent(new Event('click'));
    assert.equal(h.dialog.hasAttribute('data-fallback'), true);
    const escape = new Event('keydown', {cancelable:true});
    Object.defineProperty(escape, 'key', {value:'Escape'});
    h.dialog.dispatchEvent(escape);
    assert.equal(h.open(), false);
    assert.equal(h.dialog.hasAttribute('data-fallback'), false);
    assert.equal(h.focused(), h.buttons[2]);
});

test('Explore Pharmasis scrolls to absolute document top and honors reduced motion', () => {
    for (const reduced of [false,true]) {
        const h=setup(true,reduced);
        const click = new Event('click',{cancelable:true});
        h.topLink.dispatchEvent(click);
        assert.equal(click.defaultPrevented,true);
        assert.deepEqual(h.scrolls,[{top:0,left:0,behavior:reduced?'instant':'smooth'}]);
    }
});
