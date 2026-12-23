@if(!empty($dbOffline))
    <aside
        x-data="{ visible: true, timer: null, start() { clearTimeout(this.timer); this.timer = setTimeout(() => { this.visible = false }, 5000) }, pause() { clearTimeout(this.timer) }, close() { this.pause(); this.visible = false } }"
        x-init="start()" x-show="visible" @mouseenter="pause()" @mouseleave="start()"
        @focusin="pause()" @focusout="if (!$el.contains($event.relatedTarget)) start()"
        x-transition.opacity.duration.200ms
        class="fixed top-20 sm:top-24 right-3 sm:right-6 z-40 w-[calc(100%-1.5rem)] max-w-sm rounded-2xl border border-slate-200 bg-white px-4 py-3.5 shadow-lg shadow-slate-900/10 motion-reduce:transition-none"
        data-catalog-toast>
        <div class="flex items-start gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-teal-50 text-teal-800" aria-hidden="true">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 11v5m0-8h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
            </span>
            <div class="min-w-0 flex-1" role="status" aria-live="polite">
                <p class="text-sm font-semibold text-slate-800" data-i18n="catalog_toast_title">Medicine catalog status</p>
                @if($hasCatalogResults)
                    <p class="mt-1 text-xs leading-relaxed text-slate-600" data-i18n="catalog_toast_fallback">Local catalog unavailable. Showing OpenFDA reference entries instead.</p>
                @else
                    <p class="mt-1 text-xs leading-relaxed text-slate-600" data-i18n="catalog_toast_unavailable">Local catalog unavailable. No alternate reference entries could be retrieved.</p>
                @endif
            </div>
            <button type="button" @click="close()" aria-label="Close notification" class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-teal-600">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-width="2" d="m6 6 12 12M18 6 6 18"/></svg>
            </button>
        </div>
    </aside>
@endif
