@php
    $sharedAuthLocaleMeta = config('pharmasis_identity.locale_meta', []);
    $sharedAuthI18nBundle = [];
    foreach (array_keys($sharedAuthLocaleMeta) as $code) {
        $sharedAuthI18nBundle[$code] = trans('auth_ui', [], $code);
    }
@endphp
    <script>
        window.__PHARMASIS_AUTH_META__ = @json($sharedAuthLocaleMeta);
        window.__PHARMASIS_AUTH_I18N__ = @json($sharedAuthI18nBundle);
        window.__PHARMASIS_AUTH_TITLE_KEY__ = @json($__env->yieldContent('auth_title_key', ''));

        (function () {
            const metaMap = window.__PHARMASIS_AUTH_META__ || {};
            const dictMap = window.__PHARMASIS_AUTH_I18N__ || {};
            const titleKey = window.__PHARMASIS_AUTH_TITLE_KEY__ || '';
            const supported = Object.keys(metaMap);

            function persistLocale(code) {
                try {
                    localStorage.setItem('pharmasis_lang', code);
                } catch (e) {}
                document.cookie = 'pharmasis_lang=' + encodeURIComponent(code) + ';path=/;max-age=31536000;SameSite=Lax';
            }

            // Safe DOM rendering that accents ONLY the literal word "Pharmasis" (no innerHTML).
            function setAccentedBrandText(el, text) {
                while (el.firstChild) {
                    el.removeChild(el.firstChild);
                }
                const parts = String(text || '').split(/(Pharmasis)/);
                parts.forEach(function (part) {
                    if (!part) return;
                    if (part === 'Pharmasis') {
                        const span = document.createElement('span');
                        span.className = 'text-primary-deep';
                        span.textContent = 'Pharmasis';
                        el.appendChild(span);
                    } else {
                        el.appendChild(document.createTextNode(part));
                    }
                });
            }

            function applyAuthLocale(code, persist) {
                if (!supported.includes(code)) return;
                const meta = metaMap[code] || { dir: 'ltr' };
                const dict = dictMap[code] || dictMap.en || {};

                document.documentElement.lang = code;
                document.documentElement.dir = meta.dir === 'rtl' ? 'rtl' : 'ltr';

                document.querySelectorAll('[data-auth-i18n]').forEach(function (el) {
                    const key = el.getAttribute('data-auth-i18n');
                    if (key && dict[key]) el.textContent = dict[key];
                });

                document.querySelectorAll('[data-auth-brand-heading]').forEach(function (el) {
                    const key = el.getAttribute('data-auth-brand-heading');
                    if (key && dict[key]) setAccentedBrandText(el, dict[key]);
                });

                document.querySelectorAll('[data-auth-i18n-aria]').forEach(function (el) {
                    const key = el.getAttribute('data-auth-i18n-aria');
                    if (key && dict[key]) el.setAttribute('aria-label', dict[key]);
                });

                document.querySelectorAll('[data-password-toggle]').forEach(function (btn) {
                    if (dict.show_password) btn.dataset.labelShow = dict.show_password;
                    if (dict.hide_password) btn.dataset.labelHide = dict.hide_password;
                    const pressed = btn.getAttribute('aria-pressed') === 'true';
                    btn.setAttribute('aria-label', pressed ? btn.dataset.labelHide : btn.dataset.labelShow);
                });

                if (titleKey && dict[titleKey]) {
                    document.title = dict[titleKey] + ' | Pharmasis';
                }

                if (persist) {
                    persistLocale(code);
                    window.dispatchEvent(new CustomEvent('pharmasis:languageChanged', {
                        detail: { lang: code, meta: meta, isInteractive: true }
                    }));
                }
            }

            // Account-creation preferred language selector updates UI & RTL immediately and persists.
            document.querySelectorAll('[data-auth-locale-select]').forEach(function (sel) {
                sel.addEventListener('change', function () {
                    applyAuthLocale(sel.value, true);
                });
            });

        })();
    </script>
