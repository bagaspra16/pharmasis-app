@extends('layouts.app')

@section('title', $query ? "Search: {$query} | Pharmasis" : 'Browse Medicines | Pharmasis')
@section('meta_description', 'Browse and search medicines by name, generic name or drug class. Review available reference entries and their sources.')

@push('head')
<style>
    .medicine-directory { min-width: 0; }
    .medicine-directory .catalog-panel {
        background: #fff;
        border: 1px solid #dce8e7;
        border-radius: 1.25rem;
    }
    .medicine-directory .catalog-field {
        background: #f2f6f5;
        border: 1px solid transparent;
        border-radius: .5rem;
        min-width: 0;
        min-height: 44px;
    }
    .medicine-directory .catalog-field:focus {
        outline: none;
        border-color: #0f766e;
    }
    .medicine-directory .catalog-entry + .catalog-entry {
        border-top: 1px solid #e3eceb;
    }
    .medicine-directory .catalog-entry {
        overflow-wrap: anywhere;
        transition: background-color .15s;
    }
    @media (hover:hover) {
        .medicine-directory .catalog-entry:hover { background: #f8fbfa; }
    }
    @media (min-width: 1024px) {
        .medicine-directory .catalog-workspace { grid-template-columns: minmax(260px,300px) minmax(0,1fr); }
    }
    @media (min-width: 1024px) and (min-height: 860px) {
        .medicine-directory .catalog-filters { position: sticky; top: 6rem; }
    }
    @media (prefers-reduced-motion: reduce) { .medicine-directory .catalog-entry { transition: none; } }
</style>
@endpush

@section('content')
@include('partials.catalog-source-toast', ['hasCatalogResults' => !empty($fdaResults)])

@php
    $fallback = !empty($fdaMode);
    $activeFilters = array_filter($filters, fn($value) => $value !== null && $value !== '');
    $entries = $fallback ? $fdaResults : $results;
    $focus = 'focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700';
@endphp

<div class="medicine-directory max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-24 sm:pt-28 pb-12">

    {{-- Match the established Facilities and Interactions editorial heading. --}}
    <header class="mx-auto max-w-3xl text-center pb-8 sm:pb-10">
        <p class="mb-3 text-[11px] tracking-[.18em] uppercase font-semibold text-teal-800" data-catalog-i18n="eyebrow">Pharmasis / Reference catalog</p>
        <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl leading-tight text-ink-900" data-catalog-i18n="heading">Browse medicines</h1>
        <p class="mt-3 mx-auto max-w-xl leading-relaxed text-sm sm:text-[15px] text-slate-600" data-catalog-i18n="intro">
            Explore reference information by medicine name, generic name or drug class. Open an entry to read its available details and source.
        </p>
    </header>

    <div class="catalog-workspace grid gap-5 lg:gap-7 lg:items-start">
        {{-- Single workbench. Native controls work without any external JavaScript. --}}
        <aside class="catalog-filters min-w-0 catalog-panel p-4 sm:p-5" aria-labelledby="catalog-search">
            <form method="GET" action="{{ route('drugs.search') }}" id="filterForm">
                <h2 id="catalog-search" class="text-sm font-semibold text-ink-900" data-catalog-i18n="find">Find a medicine</h2>
                <label for="searchInput" class="sr-only" data-catalog-i18n="search_label">Medicine name, generic name or drug class</label>
                <div class="relative mt-3">
                    <svg aria-hidden="true" class="pointer-events-none absolute w-4 h-4 left-3.5 top-1/2 -translate-y-1/2 text-teal-800" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg>
                    <input type="search" name="q" id="searchInput" value="{{ $query }}" placeholder="Name or drug class" data-catalog-placeholder="placeholder" autocomplete="off" class="catalog-field w-full pl-10 pr-3.5 text-base text-ink-900 placeholder:text-slate-500">
                </div>

                @unless($fallback)
                    <div class="mt-5 pt-4 border-t border-teal-900/10">
                        <div class="flex items-center justify-between gap-2 mb-3">
                            <h3 class="text-sm font-semibold text-ink-900" data-catalog-i18n="refine">Refine results</h3>
                            @if($activeFilters)
                                <a href="{{ route('drugs.search', ['q' => $query]) }}" class="text-xs font-medium text-teal-800 hover:underline rounded {{ $focus }}" data-catalog-i18n="reset">Reset</a>
                            @endif
                        </div>
                        <div class="grid grid-cols-1 min-[500px]:grid-cols-2 lg:grid-cols-1 gap-3">
                            <div class="min-w-0">
                                <label for="alphaSelect" class="mb-1.5 block text-xs font-medium text-slate-700" data-catalog-i18n="initial">Name starts with</label>
                                <select name="alpha" id="alphaSelect" class="catalog-field max-w-full w-full px-3 pr-7 text-sm">
                                    <option value="" data-catalog-i18n="all_letters">All letters</option>
                                    @foreach($alphaIndex as $alpha)
                                        <option value="{{ $alpha }}" @selected(($filters['alpha'] ?? '') === $alpha)>{{ strtoupper($alpha) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="min-w-0">
                                <label for="classSelect" class="mb-1.5 block text-xs font-medium text-slate-700" data-catalog-i18n="class">Drug class</label>
                                <select name="drug_class" id="classSelect" class="catalog-field max-w-full w-full px-3 pr-7 text-sm">
                                    <option value="" data-catalog-i18n="all_classes">All classes</option>
                                    @foreach($classes as $class)
                                        <option value="{{ $class }}" @selected(trim($filters['drug_class'] ?? '') === trim($class))>{{ $class }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="min-w-0">
                                <label for="orderSelect" class="mb-1.5 block text-xs font-medium text-slate-700" data-catalog-i18n="sort">Sort by</label>
                                <select name="order" id="orderSelect" class="catalog-field max-w-full w-full px-3 pr-7 text-sm">
                                    <option value="" @selected(empty($filters['order'])) data-catalog-i18n="best">Best match</option>
                                    <option value="alpha" @selected(($filters['order'] ?? '') === 'alpha') data-catalog-i18n="az">A–Z</option>
                                    <option value="newest" @selected(($filters['order'] ?? '') === 'newest') data-catalog-i18n="newest">Recently updated</option>
                                </select>
                            </div>
                            <label class="flex items-center gap-2.5 min-h-[44px] cursor-pointer text-sm text-slate-700">
                                <input type="checkbox" id="verifiedToggle" name="translated" value="1" @checked(!empty($filters['translated'])) class="w-4 h-4 accent-teal-800 rounded {{ $focus }}">
                                <span data-catalog-i18n="translated_only">Translated entries only</span>
                            </label>
                        </div>
                    </div>
                @else
                    <p class="text-xs leading-relaxed text-slate-600 mt-3" data-catalog-i18n="fallback_filters">Name search is available from OpenFDA. Local alphabetical, class, translation and sorting filters cannot be applied while the local catalog is unavailable.</p>
                @endunless

                <button type="submit" class="w-full mt-4 min-h-[44px] rounded-lg bg-[#0b3b40] px-4 text-sm font-semibold text-white hover:bg-teal-900 {{ $focus }}" data-catalog-i18n="{{ $fallback ? 'search_refs' : 'search_meds' }}">
                    {{ $fallback ? 'Search references' : 'Search medicines' }}
                </button>
            </form>
            <div class="mt-4 pt-4 border-t border-teal-900/10">
                <h3 class="text-xs font-semibold text-ink-900" data-catalog-i18n="about">About this catalog</h3>
                <p class="mt-1.5 text-xs leading-relaxed text-slate-600" data-catalog-i18n="method">Entries summarize available reference information, not a clinical recommendation. Translation does not indicate independent clinical verification.</p>
                <p class="mt-2 text-xs leading-relaxed text-slate-600" data-catalog-i18n="caution">Check the original source and consult a qualified health professional before changing how you use a medicine.</p>
                <p class="mt-2 text-xs leading-relaxed text-slate-600" data-catalog-i18n="source_language">Names, drug classes, and excerpts retain their source language.</p>
            </div>
        </aside>

        <section aria-labelledby="catalog-results" class="min-w-0 space-y-4">
            <div class="border-b border-teal-900/10 pb-3 flex items-end justify-between flex-wrap gap-2">
                <div class="min-w-0">
                    <h2 id="catalog-results" class="font-display text-3xl leading-none tracking-tight text-ink-900 break-words" data-catalog-i18n="{{ $query ? 'results' : 'directory' }}">{{ $query ? 'Search results' : 'Medicine directory' }}</h2>
                    @if($query)
                        <p class="mt-2 text-sm leading-relaxed text-slate-600 break-words"><span data-catalog-i18n="for">For</span> “{{ $query }}”</p>
                    @endif
                </div>
                <p class="text-xs sm:text-sm text-slate-600" data-catalog-i18n="{{ $fallback ? ($query ? 'ref_matches' : 'ref_entries') : 'med_count' }}" data-n="{{ $fallback ? count($fdaResults) : number_format($results->total()) }}">
                    @if($fallback)
                        {{ count($fdaResults) }} {{ $query ? 'reference matches returned' : 'reference entries returned' }}
                    @else
                        {{ number_format($results->total()) }} medicines found
                    @endif
                </p>
            </div>

            @include('partials.catalog-source-status', ['hasCatalogResults' => !empty($fdaResults)])

            @if(!$fallback && $activeFilters)
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs text-slate-500" data-catalog-i18n="applied">Applied:</span>
                    @foreach(['alpha' => 'Letter', 'drug_class' => 'Class', 'translated' => 'Translated entries', 'order' => 'Sort'] as $key => $label)
                        @if(!empty($filters[$key]))
                            <a href="{{ route('drugs.search', array_merge(request()->except($key, 'page'), ['q' => $query])) }}" class="inline-flex items-center gap-2 max-w-full min-h-[36px] rounded-lg bg-[#eef5f3] px-3 text-xs font-medium text-teal-800 hover:bg-teal-100 {{ $focus }}">
                                <span class="min-w-0 break-words">
                                    <span data-catalog-i18n="{{ $key }}">{{ $label }}</span>@if($key !== 'translated'): @if($key === 'order')<span data-catalog-i18n="{{ $filters[$key] === 'alpha' ? 'az' : 'newest' }}">{{ $filters[$key] === 'alpha' ? 'A–Z' : 'Recently updated' }}</span>@else{{ $key === 'alpha' ? strtoupper($filters[$key]) : $filters[$key] }}@endif @endif
                                </span>
                                <svg aria-hidden="true" class="w-3 h-3 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></svg>
                                <span class="sr-only" data-catalog-i18n="remove">Remove filter</span>
                            </a>
                        @endif
                    @endforeach
                </div>
            @endif

            @if(count($entries) > 0)
                {{-- Shared compact editorial layout for local and fallback entries. --}}
                <ol class="catalog-panel">
                    @foreach($entries as $entry)
                        @php
                            $name = $fallback ? ($entry['name'] ?? 'Unnamed reference') : ($entry->name ?: 'Unnamed reference');
                            $genericName = $fallback ? ($entry['generic_name'] ?? null) : $entry->generic_name;
                            $class = $fallback ? ($entry['drug_class'] ?? null) : $entry->drug_class;
                            $rawUses = $fallback ? ($entry['uses'] ?? null) : $entry->uses;
                            $preview = \App\Models\Drug::cleanField($rawUses);
                            $source = $fallback ? 'OpenFDA' : ($entry->source ?: 'Source not recorded');
                            $route = $fallback ? route('drugs.show_fda', $entry['slug']) : route('drugs.show', $entry->id);
                        @endphp
                        <li class="catalog-entry first:rounded-t-[1.25rem] last:rounded-b-[1.25rem]">
                            <a href="{{ $route }}" class="group flex items-start gap-3 sm:gap-4 p-4 sm:p-5 rounded-xl {{ $focus }}">
                                <div class="w-11 h-11 sm:w-14 sm:h-14 shrink-0 bg-[#eef5f3] rounded-xl grid place-items-center text-teal-800">
                                    <svg aria-hidden="true" class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M10.5 20.5a4.95 4.95 0 01-7-7l10-10a4.95 4.95 0 017 7zM8.5 8.5l7 7"/></svg>
                                </div>
                                <div class="flex-1 min-w-0">
                                    @if($class)
                                        <p class="text-[11px] sm:text-xs font-medium text-teal-800">{{ $class }}</p>
                                    @endif
                                    <h3 class="text-base sm:text-lg font-semibold leading-snug text-ink-900 group-hover:text-teal-800">@if($name === 'Unnamed reference')<span data-catalog-i18n="unnamed">{{ $name }}</span>@else{{ $name }}@endif</h3>
                                    @if($genericName)
                                        <p class="mt-1 text-sm text-slate-600">{{ $genericName }}</p>
                                    @endif
                                    <p class="mt-2 text-xs sm:text-sm leading-relaxed text-slate-600">
                                        @if($preview){{ Str::limit($preview, 170) }}@else<span data-catalog-i18n="no_description">No description is available in this reference entry.</span>@endif
                                    </p>
                                    <p class="mt-2.5 text-xs leading-relaxed text-slate-500">
                                        <span><span data-catalog-i18n="source">Source:</span> <span class="text-slate-700 font-medium" @if($source === 'Source not recorded') data-catalog-i18n="no_source" @endif>{{ $source }}</span></span>
                                        @if(!$fallback && $entry->translated)
                                            <span aria-hidden="true"> · </span><span data-catalog-i18n="translated_entry">Translated entry</span>
                                        @endif
                                    </p>
                                </div>
                                <svg aria-hidden="true" class="w-4 h-4 mt-3 text-teal-800 shrink-0" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                                <span class="sr-only" data-catalog-i18n="view_details">View reference details</span>
                            </a>
                        </li>
                    @endforeach
                </ol>

                @if(!$fallback && $results->hasPages())
                    @php
                        $paginated = $results->appends(request()->except('page'));
                        $start = max(1, $results->currentPage()-2);
                        $end = min($results->lastPage(), $results->currentPage()+2);
                    @endphp
                    <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
                        <p data-catalog-i18n="showing" data-first="{{ $results->firstItem() }}" data-last="{{ $results->lastItem() }}" data-total="{{ number_format($results->total()) }}">Showing {{ $results->firstItem() }}–{{ $results->lastItem() }} of {{ number_format($results->total()) }}</p>
                        <p data-catalog-i18n="page_count" data-current="{{ $results->currentPage() }}" data-last="{{ $results->lastPage() }}">Page {{ $results->currentPage() }} / {{ $results->lastPage() }}</p>
                    </div>
                    <nav class="flex flex-wrap items-center justify-center gap-1.5" aria-label="Pagination" data-catalog-aria="pagination">
                        @unless($results->onFirstPage())
                            <a href="{{ $paginated->url(1) }}" aria-label="First page" data-catalog-aria="first_page" class="min-w-[40px] min-h-[44px] flex items-center justify-center rounded-lg text-sm text-slate-700 hover:bg-[#eef5f3] {{ $focus }}">«</a>
                            <a href="{{ $paginated->previousPageUrl() }}" aria-label="Previous page" data-catalog-aria="prev_page" class="min-w-[40px] min-h-[44px] flex items-center justify-center rounded-lg text-sm text-slate-700 hover:bg-[#eef5f3] {{ $focus }}">‹</a>
                        @endunless
                        @if($start > 1)<span class="text-xs text-slate-500 px-1">…</span>@endif
                        @for($p = $start; $p <= $end; $p++)
                            @if($p === $results->currentPage())
                                <span aria-current="page" class="min-w-[40px] min-h-[44px] flex items-center justify-center rounded-lg text-xs sm:text-sm font-semibold bg-[#0b3b40] text-white px-2">{{ $p }}</span>
                            @else
                                <a href="{{ $paginated->url($p) }}" aria-label="Page {{ $p }}" data-catalog-aria="page_n" data-n="{{ $p }}" class="min-w-[40px] min-h-[44px] flex items-center justify-center rounded-lg text-xs sm:text-sm text-slate-700 hover:bg-[#eef5f3] px-2 {{ $focus }}">{{ $p }}</a>
                            @endif
                        @endfor
                        @if($end < $results->lastPage())<span class="text-xs text-slate-500 px-1">…</span>@endif
                        @if($results->hasMorePages())
                            <a href="{{ $paginated->nextPageUrl() }}" aria-label="Next page" data-catalog-aria="next_page" class="min-w-[40px] min-h-[44px] flex items-center justify-center rounded-lg text-sm text-slate-700 hover:bg-[#eef5f3] {{ $focus }}">›</a>
                            <a href="{{ $paginated->url($results->lastPage()) }}" aria-label="Last page" data-catalog-aria="last_page" class="min-w-[40px] min-h-[44px] flex items-center justify-center rounded-lg text-sm text-slate-700 hover:bg-[#eef5f3] {{ $focus }}">»</a>
                        @endif
                    </nav>
                @endif
            @else
                <div class="catalog-panel px-5 py-14 text-center">
                    <svg aria-hidden="true" class="mx-auto mb-4 w-9 h-9 text-teal-800" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4M8 11h6"/></svg>
                    <h3 class="font-display text-2xl text-ink-900" data-catalog-i18n="{{ $fallback ? 'empty_ref' : 'empty_meds' }}">{{ $fallback ? 'No alternate reference entries returned' : 'No medicines found' }}</h3>
                    <p class="mx-auto max-w-sm mt-2 text-sm leading-relaxed text-slate-600" data-catalog-i18n="{{ $fallback ? 'empty_ref_msg' : 'empty_msg' }}">{{ $fallback ? 'Coverage is limited while the local catalog is unavailable. Try again later.' : 'Try different keywords or adjust the filters.' }}</p>
                    <a href="{{ $fallback ? request()->fullUrl() : route('drugs.search') }}" class="mt-4 inline-flex items-center justify-center min-h-[44px] rounded-lg bg-[#0b3b40] px-4 text-sm font-semibold text-white hover:bg-teal-900 {{ $focus }}" data-catalog-i18n="{{ $fallback ? 'retry' : 'browse' }}">{{ $fallback ? 'Try again' : 'Browse all' }}</a>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const strings = {
    "en": {
        "eyebrow": "Pharmasis / Reference catalog",
        "heading": "Browse medicines",
        "intro": "Explore reference information by medicine name, generic name or drug class. Open an entry to read its available details and source.",
        "find": "Find a medicine",
        "search_label": "Medicine name, generic name or drug class",
        "placeholder": "Name or drug class",
        "refine": "Refine results",
        "reset": "Reset",
        "initial": "Name starts with",
        "all_letters": "All letters",
        "class": "Drug class",
        "all_classes": "All classes",
        "sort": "Sort by",
        "best": "Best match",
        "az": "A–Z",
        "newest": "Recently updated",
        "translated_only": "Translated entries only",
        "fallback_filters": "Name search is available from OpenFDA. Local alphabetical, class, translation and sorting filters cannot be applied while the local catalog is unavailable.",
        "search_refs": "Search references",
        "search_meds": "Search medicines",
        "about": "About this catalog",
        "method": "Entries summarize available reference information, not a clinical recommendation. Translation does not indicate independent clinical verification.",
        "caution": "Check the original source and consult a qualified health professional before changing how you use a medicine.",
        "source_language": "Names, drug classes, and excerpts retain their source language.",
        "results": "Search results",
        "directory": "Medicine directory",
        "for": "For",
        "ref_matches": "{n} reference matches returned",
        "ref_entries": "{n} reference entries returned",
        "med_count": "{n} medicines found",
        "applied": "Applied:",
        "alpha": "Letter",
        "drug_class": "Class",
        "translated": "Translated entries",
        "order": "Sort",
        "remove": "Remove filter",
        "unnamed": "Unnamed reference",
        "no_description": "No description is available in this reference entry.",
        "source": "Source:",
        "no_source": "Source not recorded",
        "translated_entry": "Translated entry",
        "view_details": "View reference details",
        "showing": "Showing {first}–{last} of {total}",
        "page_count": "Page {current} / {last}",
        "pagination": "Pagination",
        "first_page": "First page",
        "prev_page": "Previous page",
        "next_page": "Next page",
        "last_page": "Last page",
        "page_n": "Page {n}",
        "empty_ref": "No alternate reference entries returned",
        "empty_meds": "No medicines found",
        "empty_ref_msg": "Coverage is limited while the local catalog is unavailable. Try again later.",
        "empty_msg": "Try different keywords or adjust the filters.",
        "retry": "Try again",
        "browse": "Browse all"
    },
    "id": {
        "eyebrow": "Pharmasis / Katalog referensi",
        "heading": "Jelajahi obat",
        "intro": "Jelajahi referensi berdasarkan nama obat, nama generik, atau golongan obat. Buka entri untuk melihat detail dan sumber yang tersedia.",
        "find": "Cari obat",
        "search_label": "Nama obat, nama generik, atau golongan obat",
        "placeholder": "Nama atau golongan obat",
        "refine": "Saring hasil",
        "reset": "Atur ulang",
        "initial": "Huruf awal nama",
        "all_letters": "Semua huruf",
        "class": "Golongan obat",
        "all_classes": "Semua golongan",
        "sort": "Urutkan",
        "best": "Paling relevan",
        "az": "A–Z",
        "newest": "Terakhir diperbarui",
        "translated_only": "Hanya entri terjemahan",
        "fallback_filters": "Pencarian nama tersedia melalui OpenFDA. Filter huruf, golongan, terjemahan, dan pengurutan lokal tidak berlaku saat katalog lokal tidak tersedia.",
        "search_refs": "Cari referensi",
        "search_meds": "Cari obat",
        "about": "Tentang katalog",
        "method": "Entri merangkum referensi yang tersedia, bukan rekomendasi klinis. Terjemahan bukan bukti verifikasi klinis independen.",
        "caution": "Periksa sumber asli dan konsultasikan dengan tenaga kesehatan yang kompeten sebelum mengubah penggunaan obat.",
        "source_language": "Nama, golongan, dan kutipan tetap dalam bahasa sumber.",
        "results": "Hasil pencarian",
        "directory": "Direktori obat",
        "for": "Untuk",
        "ref_matches": "{n} hasil referensi ditemukan",
        "ref_entries": "{n} entri referensi tersedia",
        "med_count": "{n} obat ditemukan",
        "applied": "Filter aktif:",
        "alpha": "Huruf",
        "drug_class": "Golongan",
        "translated": "Entri terjemahan",
        "order": "Urutan",
        "remove": "Hapus filter",
        "unnamed": "Referensi tanpa nama",
        "no_description": "Deskripsi tidak tersedia pada entri referensi ini.",
        "source": "Sumber:",
        "no_source": "Sumber tidak tercatat",
        "translated_entry": "Entri terjemahan",
        "view_details": "Lihat detail referensi",
        "showing": "Menampilkan {first}–{last} dari {total}",
        "page_count": "Halaman {current} / {last}",
        "pagination": "Paginasi",
        "first_page": "Halaman pertama",
        "prev_page": "Halaman sebelumnya",
        "next_page": "Halaman berikutnya",
        "last_page": "Halaman terakhir",
        "page_n": "Halaman {n}",
        "empty_ref": "Referensi alternatif tidak ditemukan",
        "empty_meds": "Obat tidak ditemukan",
        "empty_ref_msg": "Cakupan terbatas saat katalog lokal tidak tersedia. Coba lagi nanti.",
        "empty_msg": "Coba kata kunci lain atau sesuaikan filter.",
        "retry": "Coba lagi",
        "browse": "Lihat semua"
    },
    "ja": {
        "eyebrow": "Pharmasis / 参考資料カタログ",
        "heading": "医薬品を探す",
        "intro": "医薬品名、一般名、薬効分類から参考情報を探せます。各項目で詳細と出典をご確認ください。",
        "find": "医薬品を探す",
        "search_label": "医薬品名、一般名、薬効分類",
        "placeholder": "名前または薬効分類",
        "refine": "検索結果を絞り込む",
        "reset": "リセット",
        "initial": "名前の頭文字",
        "all_letters": "すべての文字",
        "class": "薬効分類",
        "all_classes": "すべての分類",
        "sort": "並べ替え",
        "best": "関連性順",
        "az": "A–Z",
        "newest": "最近更新された順",
        "translated_only": "翻訳済みの項目のみ",
        "fallback_filters": "OpenFDAで名前検索ができます。ローカルカタログが利用できない間は、頭文字、分類、翻訳、並べ替えのフィルターは適用されません。",
        "search_refs": "参考資料を検索",
        "search_meds": "医薬品を検索",
        "about": "このカタログについて",
        "method": "項目は利用可能な参考情報を要約したもので、臨床的な推奨ではありません。翻訳済みであっても独立した臨床検証を意味しません。",
        "caution": "医薬品の使用方法を変更する前に原典を確認し、資格を持つ医療従事者に相談してください。",
        "source_language": "名称、薬効分類、引用文は原文の言語で表示します。",
        "results": "検索結果",
        "directory": "医薬品一覧",
        "for": "検索語：",
        "ref_matches": "参考資料の一致項目 {n} 件",
        "ref_entries": "参考資料 {n} 件",
        "med_count": "医薬品 {n} 件",
        "applied": "適用済み：",
        "alpha": "頭文字",
        "drug_class": "分類",
        "translated": "翻訳済み項目",
        "order": "並べ替え",
        "remove": "フィルターを解除",
        "unnamed": "名称未登録の参考資料",
        "no_description": "この参考資料には説明がありません。",
        "source": "出典：",
        "no_source": "出典未登録",
        "translated_entry": "翻訳済みの項目",
        "view_details": "参考資料の詳細を見る",
        "showing": "全{total}件中 {first}–{last} 件を表示",
        "page_count": "{current} / {last} ページ",
        "pagination": "ページ切り替え",
        "first_page": "最初のページ",
        "prev_page": "前のページ",
        "next_page": "次のページ",
        "last_page": "最後のページ",
        "page_n": "{n} ページ",
        "empty_ref": "代替の参考資料が見つかりませんでした",
        "empty_meds": "医薬品が見つかりません",
        "empty_ref_msg": "ローカルカタログが利用できないため、検索範囲が限られています。後でもう一度お試しください。",
        "empty_msg": "別のキーワードを試すか、フィルターを調整してください。",
        "retry": "再試行",
        "browse": "すべて表示"
    },
    "es": {
        "eyebrow": "Pharmasis / Catálogo de referencias",
        "heading": "Explorar medicamentos",
        "intro": "Busque información de referencia por nombre del medicamento, nombre genérico o clase farmacológica. Abra una entrada para consultar sus detalles y fuente.",
        "find": "Buscar un medicamento",
        "search_label": "Nombre del medicamento, nombre genérico o clase farmacológica",
        "placeholder": "Nombre o clase farmacológica",
        "refine": "Filtrar resultados",
        "reset": "Restablecer",
        "initial": "El nombre empieza por",
        "all_letters": "Todas las letras",
        "class": "Clase farmacológica",
        "all_classes": "Todas las clases",
        "sort": "Ordenar por",
        "best": "Mayor relevancia",
        "az": "A–Z",
        "newest": "Actualizados recientemente",
        "translated_only": "Solo entradas traducidas",
        "fallback_filters": "OpenFDA permite buscar por nombre. Los filtros locales por letra, clase, traducción y orden no se aplican mientras el catálogo local no esté disponible.",
        "search_refs": "Buscar referencias",
        "search_meds": "Buscar medicamentos",
        "about": "Acerca del catálogo",
        "method": "Las entradas resumen la información de referencia disponible; no son recomendaciones clínicas. Una traducción no implica una verificación clínica independiente.",
        "caution": "Consulte la fuente original y a un profesional sanitario cualificado antes de cambiar el uso de un medicamento.",
        "source_language": "Los nombres, las clases y los extractos se conservan en el idioma de origen.",
        "results": "Resultados de búsqueda",
        "directory": "Directorio de medicamentos",
        "for": "Para",
        "ref_matches": "{n} coincidencias de referencia encontradas",
        "ref_entries": "{n} entradas de referencia disponibles",
        "med_count": "{n} medicamentos encontrados",
        "applied": "Filtros aplicados:",
        "alpha": "Letra",
        "drug_class": "Clase",
        "translated": "Entradas traducidas",
        "order": "Orden",
        "remove": "Quitar filtro",
        "unnamed": "Referencia sin nombre",
        "no_description": "Esta entrada de referencia no contiene una descripción.",
        "source": "Fuente:",
        "no_source": "Fuente no registrada",
        "translated_entry": "Entrada traducida",
        "view_details": "Ver detalles de la referencia",
        "showing": "Mostrando {first}–{last} de {total}",
        "page_count": "Página {current} / {last}",
        "pagination": "Paginación",
        "first_page": "Primera página",
        "prev_page": "Página anterior",
        "next_page": "Página siguiente",
        "last_page": "Última página",
        "page_n": "Página {n}",
        "empty_ref": "No se encontraron referencias alternativas",
        "empty_meds": "No se encontraron medicamentos",
        "empty_ref_msg": "La cobertura es limitada mientras el catálogo local no esté disponible. Inténtelo más tarde.",
        "empty_msg": "Pruebe otras palabras clave o ajuste los filtros.",
        "retry": "Intentar de nuevo",
        "browse": "Explorar todos"
    },
    "zh": {
        "eyebrow": "Pharmasis / 参考资料目录",
        "heading": "浏览药品",
        "intro": "按药品名称、通用名或药品类别查阅参考信息。打开条目以查看可用详情和来源。",
        "find": "查找药品",
        "search_label": "药品名称、通用名或药品类别",
        "placeholder": "名称或药品类别",
        "refine": "筛选结果",
        "reset": "重置",
        "initial": "名称首字母",
        "all_letters": "所有字母",
        "class": "药品类别",
        "all_classes": "所有类别",
        "sort": "排序方式",
        "best": "最相关",
        "az": "A–Z",
        "newest": "最近更新",
        "translated_only": "仅显示已翻译条目",
        "fallback_filters": "可通过 OpenFDA 按名称搜索。本地目录无法使用时，不能应用本地字母、类别、翻译和排序筛选条件。",
        "search_refs": "搜索参考资料",
        "search_meds": "搜索药品",
        "about": "关于本目录",
        "method": "条目汇总可用的参考信息，并非临床建议。翻译不代表经过独立临床验证。",
        "caution": "改变用药方式前，请核查原始来源并咨询有资质的医疗专业人员。",
        "source_language": "药品名称、类别及摘录保留来源语言。",
        "results": "搜索结果",
        "directory": "药品目录",
        "for": "搜索词：",
        "ref_matches": "返回 {n} 条匹配参考资料",
        "ref_entries": "返回 {n} 条参考资料",
        "med_count": "找到 {n} 条药品记录",
        "applied": "已应用：",
        "alpha": "字母",
        "drug_class": "类别",
        "translated": "已翻译条目",
        "order": "排序",
        "remove": "移除筛选条件",
        "unnamed": "未命名参考资料",
        "no_description": "此参考条目暂无说明。",
        "source": "来源：",
        "no_source": "未记录来源",
        "translated_entry": "已翻译条目",
        "view_details": "查看参考详情",
        "showing": "显示第 {first}–{last} 条，共 {total} 条",
        "page_count": "第 {current} / {last} 页",
        "pagination": "分页",
        "first_page": "第一页",
        "prev_page": "上一页",
        "next_page": "下一页",
        "last_page": "最后一页",
        "page_n": "第 {n} 页",
        "empty_ref": "未找到替代参考资料",
        "empty_meds": "未找到药品",
        "empty_ref_msg": "本地目录不可用，参考范围有限。请稍后重试。",
        "empty_msg": "请尝试其他关键词或调整筛选条件。",
        "retry": "重试",
        "browse": "浏览全部"
    },
    "ar": {
        "eyebrow": "Pharmasis / فهرس المراجع",
        "heading": "تصفح الأدوية",
        "intro": "استكشف المعلومات المرجعية حسب اسم الدواء أو الاسم العلمي أو الفئة الدوائية. افتح أي مدخل للاطلاع على التفاصيل المتاحة والمصدر.",
        "find": "ابحث عن دواء",
        "search_label": "اسم الدواء أو الاسم العلمي أو الفئة الدوائية",
        "placeholder": "الاسم أو الفئة الدوائية",
        "refine": "تصفية النتائج",
        "reset": "إعادة الضبط",
        "initial": "يبدأ الاسم بحرف",
        "all_letters": "كل الحروف",
        "class": "الفئة الدوائية",
        "all_classes": "كل الفئات",
        "sort": "الترتيب حسب",
        "best": "الأكثر صلة",
        "az": "A–Z",
        "newest": "الأحدث تحديثًا",
        "translated_only": "المدخلات المترجمة فقط",
        "fallback_filters": "يتوفر البحث بالاسم عبر OpenFDA. لا يمكن تطبيق مرشحات الحروف والفئات والترجمة والترتيب المحلية عند تعذر الوصول إلى الفهرس المحلي.",
        "search_refs": "ابحث في المراجع",
        "search_meds": "ابحث عن الأدوية",
        "about": "حول هذا الفهرس",
        "method": "تلخص المدخلات المعلومات المرجعية المتاحة ولا تمثل توصية سريرية. لا تعني الترجمة إجراء تحقق سريري مستقل.",
        "caution": "راجع المصدر الأصلي واستشر مختصًا صحيًا مؤهلًا قبل تغيير طريقة استخدام الدواء.",
        "source_language": "تظل أسماء الأدوية والفئات والمقتطفات بلغة المصدر.",
        "results": "نتائج البحث",
        "directory": "دليل الأدوية",
        "for": "عن",
        "ref_matches": "عدد المراجع المطابقة: {n}",
        "ref_entries": "عدد المدخلات المرجعية المسترجعة: {n}",
        "med_count": "عدد الأدوية التي عُثر عليها: {n}",
        "applied": "المرشحات المطبقة:",
        "alpha": "الحرف",
        "drug_class": "الفئة",
        "translated": "المدخلات المترجمة",
        "order": "الترتيب",
        "remove": "إزالة المرشح",
        "unnamed": "مرجع بلا اسم",
        "no_description": "لا يتوفر وصف في هذا المدخل المرجعي.",
        "source": "المصدر:",
        "no_source": "المصدر غير مسجل",
        "translated_entry": "مدخل مترجم",
        "view_details": "عرض تفاصيل المرجع",
        "showing": "عرض {first}–{last} من {total}",
        "page_count": "الصفحة {current} / {last}",
        "pagination": "ترقيم الصفحات",
        "first_page": "الصفحة الأولى",
        "prev_page": "الصفحة السابقة",
        "next_page": "الصفحة التالية",
        "last_page": "الصفحة الأخيرة",
        "page_n": "الصفحة {n}",
        "empty_ref": "لم يتم العثور على مراجع بديلة",
        "empty_meds": "لم يتم العثور على أدوية",
        "empty_ref_msg": "التغطية محدودة عند تعذر الوصول إلى الفهرس المحلي. حاول مجددًا لاحقًا.",
        "empty_msg": "جرب كلمات مفتاحية مختلفة أو عدّل المرشحات.",
        "retry": "حاول مجددًا",
        "browse": "تصفح الكل"
    },
    "fr": {
        "eyebrow": "Pharmasis / Catalogue de références",
        "heading": "Parcourir les médicaments",
        "intro": "Consultez les références par nom de médicament, nom générique ou classe pharmacologique. Ouvrez une entrée pour voir les détails disponibles et la source.",
        "find": "Rechercher un médicament",
        "search_label": "Nom du médicament, nom générique ou classe pharmacologique",
        "placeholder": "Nom ou classe pharmacologique",
        "refine": "Affiner les résultats",
        "reset": "Réinitialiser",
        "initial": "Nom commençant par",
        "all_letters": "Toutes les lettres",
        "class": "Classe pharmacologique",
        "all_classes": "Toutes les classes",
        "sort": "Trier par",
        "best": "Meilleure correspondance",
        "az": "A–Z",
        "newest": "Récemment mis à jour",
        "translated_only": "Entrées traduites uniquement",
        "fallback_filters": "La recherche par nom est disponible via OpenFDA. Les filtres locaux par lettre, classe, traduction et tri ne s’appliquent pas lorsque le catalogue local est indisponible.",
        "search_refs": "Rechercher des références",
        "search_meds": "Rechercher des médicaments",
        "about": "À propos du catalogue",
        "method": "Les entrées résument les informations de référence disponibles, sans constituer des recommandations cliniques. Une traduction ne démontre pas une validation clinique indépendante.",
        "caution": "Vérifiez la source originale et consultez un professionnel de santé qualifié avant de modifier votre utilisation d’un médicament.",
        "source_language": "Les noms, classes et extraits restent dans la langue de la source.",
        "results": "Résultats de recherche",
        "directory": "Annuaire des médicaments",
        "for": "Pour",
        "ref_matches": "{n} références correspondantes trouvées",
        "ref_entries": "{n} entrées de référence disponibles",
        "med_count": "{n} médicaments trouvés",
        "applied": "Filtres appliqués :",
        "alpha": "Lettre",
        "drug_class": "Classe",
        "translated": "Entrées traduites",
        "order": "Tri",
        "remove": "Supprimer le filtre",
        "unnamed": "Référence sans nom",
        "no_description": "Aucune description disponible pour cette entrée de référence.",
        "source": "Source :",
        "no_source": "Source non renseignée",
        "translated_entry": "Entrée traduite",
        "view_details": "Voir les détails de la référence",
        "showing": "Affichage de {first} à {last} sur {total}",
        "page_count": "Page {current} / {last}",
        "pagination": "Pagination",
        "first_page": "Première page",
        "prev_page": "Page précédente",
        "next_page": "Page suivante",
        "last_page": "Dernière page",
        "page_n": "Page {n}",
        "empty_ref": "Aucune référence alternative trouvée",
        "empty_meds": "Aucun médicament trouvé",
        "empty_ref_msg": "La couverture est limitée lorsque le catalogue local est indisponible. Réessayez plus tard.",
        "empty_msg": "Essayez d’autres mots-clés ou ajustez les filtres.",
        "retry": "Réessayer",
        "browse": "Tout parcourir"
    },
    "de": {
        "eyebrow": "Pharmasis / Referenzkatalog",
        "heading": "Arzneimittel durchsuchen",
        "intro": "Suchen Sie Referenzinformationen nach Arzneimittelname, Wirkstoffbezeichnung oder Arzneimittelklasse. Öffnen Sie einen Eintrag für verfügbare Details und Quellen.",
        "find": "Arzneimittel suchen",
        "search_label": "Arzneimittelname, Wirkstoffbezeichnung oder Arzneimittelklasse",
        "placeholder": "Name oder Arzneimittelklasse",
        "refine": "Ergebnisse filtern",
        "reset": "Zurücksetzen",
        "initial": "Name beginnt mit",
        "all_letters": "Alle Buchstaben",
        "class": "Arzneimittelklasse",
        "all_classes": "Alle Klassen",
        "sort": "Sortieren nach",
        "best": "Beste Übereinstimmung",
        "az": "A–Z",
        "newest": "Zuletzt aktualisiert",
        "translated_only": "Nur übersetzte Einträge",
        "fallback_filters": "Die Namenssuche ist über OpenFDA möglich. Lokale Filter für Anfangsbuchstaben, Klasse, Übersetzung und Sortierung können bei nicht verfügbarem lokalem Katalog nicht angewendet werden.",
        "search_refs": "Referenzen suchen",
        "search_meds": "Arzneimittel suchen",
        "about": "Über diesen Katalog",
        "method": "Einträge fassen verfügbare Referenzinformationen zusammen und stellen keine klinischen Empfehlungen dar. Eine Übersetzung bedeutet keine unabhängige klinische Überprüfung.",
        "caution": "Prüfen Sie die Originalquelle und wenden Sie sich an medizinisches Fachpersonal, bevor Sie die Anwendung eines Arzneimittels ändern.",
        "source_language": "Namen, Arzneimittelklassen und Auszüge bleiben in der Originalsprache.",
        "results": "Suchergebnisse",
        "directory": "Arzneimittelverzeichnis",
        "for": "Für",
        "ref_matches": "{n} passende Referenzen gefunden",
        "ref_entries": "{n} Referenzeinträge verfügbar",
        "med_count": "{n} Arzneimittel gefunden",
        "applied": "Aktive Filter:",
        "alpha": "Buchstabe",
        "drug_class": "Klasse",
        "translated": "Übersetzte Einträge",
        "order": "Sortierung",
        "remove": "Filter entfernen",
        "unnamed": "Unbenannte Referenz",
        "no_description": "Für diesen Referenzeintrag ist keine Beschreibung verfügbar.",
        "source": "Quelle:",
        "no_source": "Quelle nicht erfasst",
        "translated_entry": "Übersetzter Eintrag",
        "view_details": "Referenzdetails ansehen",
        "showing": "{first}–{last} von {total} angezeigt",
        "page_count": "Seite {current} / {last}",
        "pagination": "Seitennavigation",
        "first_page": "Erste Seite",
        "prev_page": "Vorherige Seite",
        "next_page": "Nächste Seite",
        "last_page": "Letzte Seite",
        "page_n": "Seite {n}",
        "empty_ref": "Keine alternativen Referenzen gefunden",
        "empty_meds": "Keine Arzneimittel gefunden",
        "empty_ref_msg": "Bei nicht verfügbarem lokalem Katalog ist der Umfang begrenzt. Versuchen Sie es später erneut.",
        "empty_msg": "Versuchen Sie andere Suchbegriffe oder passen Sie die Filter an.",
        "retry": "Erneut versuchen",
        "browse": "Alle durchsuchen"
    },
    "ko": {
        "eyebrow": "Pharmasis / 참고 자료 목록",
        "heading": "의약품 둘러보기",
        "intro": "의약품명, 일반명 또는 의약품 분류로 참고 정보를 찾아보세요. 항목을 열어 이용 가능한 상세 정보와 출처를 확인할 수 있습니다.",
        "find": "의약품 찾기",
        "search_label": "의약품명, 일반명 또는 의약품 분류",
        "placeholder": "이름 또는 의약품 분류",
        "refine": "결과 필터링",
        "reset": "초기화",
        "initial": "이름 첫 글자",
        "all_letters": "모든 글자",
        "class": "의약품 분류",
        "all_classes": "모든 분류",
        "sort": "정렬 기준",
        "best": "관련성순",
        "az": "A–Z",
        "newest": "최근 업데이트순",
        "translated_only": "번역된 항목만",
        "fallback_filters": "OpenFDA에서 이름으로 검색할 수 있습니다. 로컬 목록을 사용할 수 없을 때는 글자, 분류, 번역 및 정렬 필터를 적용할 수 없습니다.",
        "search_refs": "참고 자료 검색",
        "search_meds": "의약품 검색",
        "about": "이 목록에 대하여",
        "method": "항목은 이용 가능한 참고 정보를 요약한 것이며 임상적 권고가 아닙니다. 번역되었다고 해서 독립적인 임상 검증을 거쳤다는 의미는 아닙니다.",
        "caution": "의약품 사용 방법을 변경하기 전에 원본 출처를 확인하고 자격을 갖춘 의료 전문가와 상담하세요.",
        "source_language": "이름, 분류 및 발췌문은 출처의 언어로 표시됩니다.",
        "results": "검색 결과",
        "directory": "의약품 디렉터리",
        "for": "검색어:",
        "ref_matches": "참고 자료 일치 항목 {n}건",
        "ref_entries": "참고 자료 {n}건",
        "med_count": "의약품 {n}건 검색됨",
        "applied": "적용된 필터:",
        "alpha": "글자",
        "drug_class": "분류",
        "translated": "번역된 항목",
        "order": "정렬",
        "remove": "필터 제거",
        "unnamed": "이름 없는 참고 자료",
        "no_description": "이 참고 항목에는 설명이 없습니다.",
        "source": "출처:",
        "no_source": "출처 미등록",
        "translated_entry": "번역된 항목",
        "view_details": "참고 자료 상세 보기",
        "showing": "전체 {total}건 중 {first}–{last}건 표시",
        "page_count": "{current} / {last}페이지",
        "pagination": "페이지 이동",
        "first_page": "첫 페이지",
        "prev_page": "이전 페이지",
        "next_page": "다음 페이지",
        "last_page": "마지막 페이지",
        "page_n": "{n}페이지",
        "empty_ref": "대체 참고 자료를 찾을 수 없습니다",
        "empty_meds": "의약품을 찾을 수 없습니다",
        "empty_ref_msg": "로컬 목록을 사용할 수 없어 검색 범위가 제한됩니다. 나중에 다시 시도하세요.",
        "empty_msg": "다른 검색어를 입력하거나 필터를 조정하세요.",
        "retry": "다시 시도",
        "browse": "전체 보기"
    },
    "pt": {
        "eyebrow": "Pharmasis / Catálogo de referências",
        "heading": "Explorar medicamentos",
        "intro": "Consulte informações de referência por nome do medicamento, nome genérico ou classe farmacológica. Abra uma entrada para ver os detalhes disponíveis e a fonte.",
        "find": "Encontrar um medicamento",
        "search_label": "Nome do medicamento, nome genérico ou classe farmacológica",
        "placeholder": "Nome ou classe farmacológica",
        "refine": "Refinar resultados",
        "reset": "Redefinir",
        "initial": "Nome começa com",
        "all_letters": "Todas as letras",
        "class": "Classe farmacológica",
        "all_classes": "Todas as classes",
        "sort": "Ordenar por",
        "best": "Mais relevante",
        "az": "A–Z",
        "newest": "Atualizados recentemente",
        "translated_only": "Apenas entradas traduzidas",
        "fallback_filters": "A busca por nome está disponível no OpenFDA. Os filtros locais por letra, classe, tradução e ordenação não podem ser aplicados enquanto o catálogo local estiver indisponível.",
        "search_refs": "Buscar referências",
        "search_meds": "Buscar medicamentos",
        "about": "Sobre este catálogo",
        "method": "As entradas resumem informações de referência disponíveis e não constituem recomendações clínicas. A tradução não demonstra verificação clínica independente.",
        "caution": "Verifique a fonte original e consulte um profissional de saúde qualificado antes de alterar o uso de um medicamento.",
        "source_language": "Os nomes, as classes e os trechos permanecem no idioma de origem.",
        "results": "Resultados da busca",
        "directory": "Diretório de medicamentos",
        "for": "Para",
        "ref_matches": "{n} referências correspondentes encontradas",
        "ref_entries": "{n} entradas de referência disponíveis",
        "med_count": "{n} medicamentos encontrados",
        "applied": "Filtros aplicados:",
        "alpha": "Letra",
        "drug_class": "Classe",
        "translated": "Entradas traduzidas",
        "order": "Ordenação",
        "remove": "Remover filtro",
        "unnamed": "Referência sem nome",
        "no_description": "Não há descrição disponível nesta entrada de referência.",
        "source": "Fonte:",
        "no_source": "Fonte não registrada",
        "translated_entry": "Entrada traduzida",
        "view_details": "Ver detalhes da referência",
        "showing": "Mostrando {first}–{last} de {total}",
        "page_count": "Página {current} / {last}",
        "pagination": "Paginação",
        "first_page": "Primeira página",
        "prev_page": "Página anterior",
        "next_page": "Próxima página",
        "last_page": "Última página",
        "page_n": "Página {n}",
        "empty_ref": "Nenhuma referência alternativa encontrada",
        "empty_meds": "Nenhum medicamento encontrado",
        "empty_ref_msg": "A cobertura é limitada enquanto o catálogo local estiver indisponível. Tente novamente mais tarde.",
        "empty_msg": "Tente outras palavras-chave ou ajuste os filtros.",
        "retry": "Tentar novamente",
        "browse": "Explorar todos"
    },
    "ru": {
        "eyebrow": "Pharmasis / Каталог справочных материалов",
        "heading": "Просмотр лекарств",
        "intro": "Найдите справочную информацию по названию лекарства, международному непатентованному наименованию или классу. Откройте запись, чтобы увидеть доступные сведения и источник.",
        "find": "Найти лекарство",
        "search_label": "Название лекарства, международное непатентованное наименование или класс",
        "placeholder": "Название или класс лекарства",
        "refine": "Уточнить результаты",
        "reset": "Сбросить",
        "initial": "Начальная буква названия",
        "all_letters": "Все буквы",
        "class": "Класс лекарства",
        "all_classes": "Все классы",
        "sort": "Сортировать по",
        "best": "Наиболее подходящие",
        "az": "A–Z",
        "newest": "Недавно обновлённые",
        "translated_only": "Только переведённые записи",
        "fallback_filters": "Поиск по названию доступен через OpenFDA. Пока локальный каталог недоступен, фильтры по начальной букве, классу, переводу и сортировке не применяются.",
        "search_refs": "Поиск справочных материалов",
        "search_meds": "Поиск лекарств",
        "about": "О каталоге",
        "method": "Записи обобщают доступную справочную информацию и не являются клиническими рекомендациями. Перевод не означает независимую клиническую проверку.",
        "caution": "Перед изменением способа применения лекарства проверьте первоисточник и проконсультируйтесь с квалифицированным медицинским специалистом.",
        "source_language": "Названия, классы и выдержки сохраняются на языке источника.",
        "results": "Результаты поиска",
        "directory": "Справочник лекарств",
        "for": "Запрос:",
        "ref_matches": "Совпадений в справочных материалах: {n}",
        "ref_entries": "Получено справочных записей: {n}",
        "med_count": "Найдено лекарств: {n}",
        "applied": "Применены фильтры:",
        "alpha": "Буква",
        "drug_class": "Класс",
        "translated": "Переведённые записи",
        "order": "Сортировка",
        "remove": "Удалить фильтр",
        "unnamed": "Справочная запись без названия",
        "no_description": "Описание в этой справочной записи отсутствует.",
        "source": "Источник:",
        "no_source": "Источник не указан",
        "translated_entry": "Переведённая запись",
        "view_details": "Подробнее о записи",
        "showing": "Показано {first}–{last} из {total}",
        "page_count": "Страница {current} / {last}",
        "pagination": "Навигация по страницам",
        "first_page": "Первая страница",
        "prev_page": "Предыдущая страница",
        "next_page": "Следующая страница",
        "last_page": "Последняя страница",
        "page_n": "Страница {n}",
        "empty_ref": "Альтернативные справочные записи не найдены",
        "empty_meds": "Лекарства не найдены",
        "empty_ref_msg": "Покрытие ограничено, пока локальный каталог недоступен. Попробуйте позже.",
        "empty_msg": "Попробуйте другие ключевые слова или измените фильтры.",
        "retry": "Повторить",
        "browse": "Просмотреть все"
    }
};
    const page = document.querySelector('.medicine-directory');
    if (!page) return;
    function applyCatalogLanguage(lang) {
        const dictionary = strings[lang] || strings.en;
        function translate(key, el) {
            return (dictionary[key] || strings.en[key] || '').replace(/\{(\w+)\}/g, (_, name) => el.dataset[name] ?? '');
        }
        page.querySelectorAll('[data-catalog-i18n]').forEach(el => { el.textContent = translate(el.dataset.catalogI18n, el); });
        page.querySelectorAll('[data-catalog-placeholder]').forEach(el => { el.placeholder = translate(el.dataset.catalogPlaceholder, el); });
        page.querySelectorAll('[data-catalog-aria]').forEach(el => { el.setAttribute('aria-label', translate(el.dataset.catalogAria, el)); });
        // Reference text is escaped server-side and not machine-translated.
    }
    window.addEventListener('pharmasis:languageChanged', event => applyCatalogLanguage(event.detail.lang));
    applyCatalogLanguage(window.PharmasisI18n?.getLanguage() || document.documentElement.lang || 'en');
})();
</script>
@endpush
