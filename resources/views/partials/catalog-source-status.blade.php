@if(!empty($dbOffline))
    <div class="mb-4 rounded-xl border border-slate-200 bg-white/80 px-4 py-3 text-xs leading-relaxed text-slate-600" data-catalog-source-status>
        @if($hasCatalogResults)
            <p><strong class="text-slate-800" data-i18n="catalog_source_label">Reference source: OpenFDA</strong> · <span data-i18n="catalog_source_limited">Local catalog unavailable; coverage may be limited.</span></p>
            <p class="mt-1" data-i18n="catalog_source_caution">U.S. drug-label references do not confirm local approval or individual suitability.</p>
        @else
            <p><strong class="text-slate-800" data-i18n="catalog_source_empty">Reference entries not available</strong> · <span data-i18n="catalog_source_retry">The local catalog is unavailable and no alternate entries were retrieved. Please try again later.</span></p>
        @endif
    </div>
@endif
