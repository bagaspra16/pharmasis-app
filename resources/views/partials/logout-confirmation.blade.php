@auth
@php
    $logoutTranslations = [];
    foreach (config('pharmasis_identity.locales', ['en']) as $language) {
        $logoutTranslations[$language] = trans('logout_ui', [], $language);
    }
@endphp
<dialog id="pharmasis-logout-dialog" class="pharmasis-logout-dialog"
    aria-labelledby="pharmasis-logout-title" aria-describedby="pharmasis-logout-description"
    data-logout-translations='@json($logoutTranslations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)'>
    <h2 id="pharmasis-logout-title" data-logout-i18n="title">{{ __('logout_ui.title') }}</h2>
    <p id="pharmasis-logout-description" data-logout-i18n="description">{{ __('logout_ui.description') }}</p>
    <div class="pharmasis-logout-actions">
        <button type="button" data-logout-cancel data-logout-i18n="cancel" autofocus>{{ __('logout_ui.cancel') }}</button>
        <button type="button" data-logout-accept data-logout-i18n="confirm">{{ __('logout_ui.confirm') }}</button>
    </div>
</dialog>
<script src="{{ asset('js/pharmasis-logout-v2.js') }}?v={{ filemtime(public_path('js/pharmasis-logout-v2.js')) }}" defer></script>
@endauth
