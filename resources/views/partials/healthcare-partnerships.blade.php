@php
    $attributions = collect(config('healthcare_partners.attributions', []))
        ->filter(fn ($entry) => is_array($entry)
            && is_string($entry['name'] ?? null) && trim($entry['name']) !== ''
            && is_string($entry['role_key'] ?? null))
        ->map(fn ($entry) => [
            'name' => $entry['name'], 'role_key' => $entry['role_key'],
            'attribution_mark' => $entry['mark'] ?? null,
            'logo_contains_name' => ($entry['mark_contains_name'] ?? false) === true,
        ]);
    $contributors = collect(config('healthcare_partners.contributors', []))
        ->filter(fn ($entry) => is_array($entry)
            && is_string($entry['name'] ?? null) && trim($entry['name']) !== ''
            && is_string($entry['role_key'] ?? null)
            && ($entry['publication_approved'] ?? false) === true)
        ->concat($attributions)
        ->unique(fn ($entry) => mb_strtolower(trim($entry['name'])))
        ->values();
    $supporters = collect(config('healthcare_partners.supporters', []))
        ->filter(fn ($partner) => is_array($partner)
            && ($partner['publication_approved'] ?? false) === true
            && is_string($partner['name'] ?? null) && trim($partner['name']) !== '')
        ->unique(fn ($partner) => mb_strtolower(trim($partner['name'])))
        ->values();
    $contributorAnimated = $contributors->count() >= 4;
    $partnershipAnimated = $supporters->count() >= 4;
@endphp

<style>
    .pharma-partner-window{overflow:hidden}
    .pharma-partner-loop{mask-image:linear-gradient(to right,transparent,#000 6%,#000 94%,transparent)}
    .pharma-partner-track{display:flex;width:max-content;margin-inline:auto}
    .pharma-partner-group{display:flex;align-items:center;justify-content:center;gap:clamp(2.5rem,5vw,4.5rem);padding:0 2.25rem;flex:none}
    .pharma-partner-loop .pharma-partner-track{width:max-content;margin:0;animation:pharmaPartnerLoop 38s linear infinite;direction:ltr}
    .pharma-partner-loop:hover .pharma-partner-track,.pharma-partner-loop:focus-within .pharma-partner-track{animation-play-state:paused}
    @keyframes pharmaPartnerLoop{from{transform:translateX(-50%)}to{transform:translateX(0)}}
    .pharma-partner-item{display:flex;align-items:center;gap:.75rem;flex:none;color:#475569;font-size:clamp(.9rem,1.28vw,1.05rem);font-weight:600;white-space:nowrap}
    .pharma-partner-logo{display:inline-flex;width:135px;height:36px;flex:none}
    .pharma-partner-logo img{max-height:36px;max-width:135px;object-fit:contain;filter:grayscale(1)}
    .pharma-contributor-item{display:flex;align-items:center;gap:.75rem;flex:none;white-space:normal;text-align:start}
    .pharma-contributor-mark{width:40px;height:40px;flex:none;display:grid;place-items:center;color:#62696d}
    .pharma-contributor-logo{width:100%;height:100%;object-fit:contain;flex:none;filter:grayscale(1);mix-blend-mode:multiply;opacity:.85}
    .pharma-contributor-wordmark{display:block;width:132px;height:31px;object-fit:contain;object-position:left center;filter:grayscale(1);mix-blend-mode:multiply;opacity:.86}
    .pharma-contributor-name{font-size:clamp(1.05rem,1.6vw,1.35rem);font-weight:640;letter-spacing:-.035em;line-height:1.2;color:#394246;margin:0;white-space:nowrap}
    /* Contributor text is attribution, not an imitation of a protected wordmark. */
    .pharma-contributor-badge .pharma-contributor-wordmark{width:95px;height:52px;object-position:center}
    .pharma-contributor-type .pharma-contributor-name{font-size:clamp(1.25rem,1.8vw,1.55rem);font-weight:680;letter-spacing:-.045em;line-height:1.2}
    .pharma-contributor-role{color:#667073;font-size:.70rem;font-weight:500;line-height:1.45;margin:.28rem 0 0;max-width:14rem;white-space:normal}
    .pharma-partner-window:not(.pharma-partner-loop){overflow-x:auto}
    .pharma-partner-loop:focus-visible{outline:2px solid #0f766e;outline-offset:3px;overflow-x:auto;mask-image:none}
    .pharma-partner-loop:focus-visible .pharma-partner-track{animation:none;transform:none}
    .pharma-partner-loop:focus-visible .pharma-partner-group[aria-hidden="true"]{display:none}
    /* Keep actual strip and card geometry in flow while loading; no fictitious logos. */
    html[data-home-booting] #healthcare-partnerships[x-cloak]{display:block!important}
    html[data-home-booting] #healthcare-partnerships .pharma-partner-track{animation-play-state:paused}
    html[data-home-booting] #healthcare-partnerships .pharma-partner-placeholder,
    html[data-home-booting] #healthcare-partnerships .pharma-contributor-placeholder{
        color:transparent!important;background-image:linear-gradient(transparent 24%,#dceae8 24%,#dceae8 72%,transparent 72%);
        background-size:90% 1lh;background-repeat:repeat-y;border-radius:3px;
    }
    html[data-home-booting] #healthcare-partnerships :is(.pharma-partner-logo,.pharma-contributor-mark,.pharma-contributor-wordmark-shell){background:#dceae8;border-radius:5px}
    html[data-home-booting] #healthcare-partnerships :is(.pharma-partner-logo img,.pharma-contributor-logo,.pharma-contributor-wordmark){visibility:hidden}
    @media(prefers-reduced-motion:no-preference){
        html[data-home-input-mode]:not([data-home-booting]) #healthcare-partnerships{animation:pharmaPartnerReveal 140ms ease-out}
        @keyframes pharmaPartnerReveal{from{opacity:.45}to{opacity:1}}
    }
    @media(hover:none),(prefers-reduced-motion:reduce){
        .pharma-partner-loop .pharma-partner-track{animation:none;transform:none}
        .pharma-partner-loop{overflow-x:auto;mask-image:none}
        .pharma-partner-group[aria-hidden="true"]{display:none}
    }
    @media(hover:none) and (prefers-reduced-motion:no-preference){
        .pharma-partner-loop[data-mobile-marquee]{direction:ltr;touch-action:pan-x pan-y;scrollbar-width:none;-webkit-overflow-scrolling:touch}
        .pharma-partner-loop[data-mobile-marquee]::-webkit-scrollbar{display:none}
        .pharma-partner-loop[data-mobile-marquee] .pharma-partner-group[aria-hidden="true"]{display:flex}
        .pharma-partner-loop[data-mobile-marquee]:focus-visible .pharma-partner-group[aria-hidden="true"]{display:none}
    }
</style>

@if($contributors->isNotEmpty() || $supporters->isNotEmpty())
<section id="healthcare-partnerships" x-show="phase === 'intake' && !screening" x-cloak
    class="relative z-10 max-w-4xl mx-auto pt-5 border-t border-slate-200/80 text-center">
    @if($contributors->isNotEmpty())
        <h2 class="pharma-partner-placeholder inline-block text-xs font-semibold uppercase tracking-[0.14em] text-slate-600 mb-5"
            data-i18n="contributor_title">Collaborations &amp; contributors</h2>
        <div class="pharma-partner-window {{ $contributorAnimated ? 'pharma-partner-loop' : '' }}"
            @if($contributorAnimated) x-bind:tabindex="phase === 'intake' && !screening ? 0 : -1" tabindex="-1" @endif
            role="region" data-i18n-aria="contributor_title" aria-label="Collaborations and contributors">
            <div class="pharma-partner-track">
                @for($copy = 0; $copy < ($contributorAnimated ? 2 : 1); $copy++)
                    <div class="pharma-partner-group" @if($copy) aria-hidden="true" @endif>
                        @foreach($contributors as $entry)
                            <div class="pharma-contributor-item" data-i18n-title="{{ $entry['role_key'] }}" title="{{ app(\App\Services\UiTranslationService::class)->get($entry['role_key']) }}">
                                @php
                                    $logoSrc = null;
                                    $logoPath = $entry['logo'] ?? null;
                                    $mark = $entry['attribution_mark'] ?? null;
                                    if (is_string($mark) && in_array($mark, [
                                        'puskesmas-emblem-monochrome.png', 'groq-official-demo-badge.svg',
                                        'webmd-official-wordmark.svg', 'openfda-official-wordmark.png',
                                        'domainesia-official-wordmark.svg',
                                    ], true) && is_file(resource_path('attribution-marks/'.$mark))) {
                                        $mime = str_ends_with($mark, '.svg') ? 'image/svg+xml' : 'image/png';
                                        $logoSrc = 'data:'.$mime.';base64,'.base64_encode(file_get_contents(resource_path('attribution-marks/'.$mark)));
                                    } elseif (($entry['logo_publication_approved'] ?? false) === true && is_string($logoPath) && preg_match('~^images/partners/[a-zA-Z0-9._-]+\.(png|webp|jpe?g|svg)$~i', $logoPath) && is_file(public_path($logoPath))) {
                                        $logoSrc = asset($logoPath);
                                    }
                                    $hasLogo = $logoSrc !== null;
                                    $hasWordmark = $hasLogo && ($entry['logo_contains_name'] ?? false) === true;
                                @endphp
                                @if($hasLogo && !$hasWordmark)
                                    <span class="pharma-contributor-mark" aria-hidden="true"><img class="pharma-contributor-logo" src="{{ $logoSrc }}" width="40" height="40" alt=""></span>
                                @endif
                                <div class="{{ !$hasLogo ? 'pharma-contributor-type' : '' }}">
                                    @if($hasWordmark)
                                        <div class="pharma-contributor-wordmark-shell {{ $entry['name'] === 'Groq' ? 'pharma-contributor-badge' : '' }}"><img class="pharma-contributor-wordmark" src="{{ $logoSrc }}" alt="{{ $entry['name'] }}" width="132" height="31"></div>
                                    @else
                                        <p class="pharma-contributor-name pharma-contributor-placeholder">{{ $entry['name'] }}</p>
                                    @endif
                                    <p class="pharma-contributor-role sr-only" data-i18n="{{ $entry['role_key'] }}">{{ app(\App\Services\UiTranslationService::class)->get($entry['role_key']) }}</p>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endfor
            </div>
        </div>
        <p class="pharma-contributor-placeholder mt-3 text-[10px] text-slate-500 leading-relaxed" data-i18n="contributor_disclosure">Activity acknowledgement, historical references and service providers; no formal partnership or endorsement implied.</p>
    @endif
    @if($supporters->isNotEmpty())
        <div class="{{ $contributors->isNotEmpty() ? 'mt-5 pt-4 border-t border-slate-200/80' : '' }}">
            <h2 class="pharma-partner-placeholder inline-block text-xs font-semibold uppercase tracking-[0.14em] text-slate-600 mb-5" data-i18n="partner_supported">Supported by</h2>
            <div class="pharma-partner-window {{ $partnershipAnimated ? 'pharma-partner-loop' : '' }}" @if($partnershipAnimated) x-bind:tabindex="phase === 'intake' && !screening ? 0 : -1" tabindex="-1" @endif>
                <div class="pharma-partner-track">
                    @for($copy = 0; $copy < ($partnershipAnimated ? 2 : 1); $copy++)
                        <div class="pharma-partner-group" @if($copy) aria-hidden="true" @endif>
                            @foreach($supporters as $supporter)
                                <span class="pharma-partner-item">
                                    @if(($supporter['logo_publication_approved'] ?? false) === true && is_string($supporter['logo'] ?? null) && preg_match('~^images/partners/[a-zA-Z0-9._-]+\.(png|webp|jpe?g|svg)$~i', $supporter['logo']) && is_file(public_path($supporter['logo'])))
                                        <span class="pharma-partner-logo" aria-hidden="true"><img src="{{ asset($supporter['logo']) }}" alt="" loading="lazy" width="135" height="36"></span>
                                    @endif
                                    <span class="pharma-partner-placeholder">{{ $supporter['name'] }}</span>
                                </span>
                            @endforeach
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    @endif
</section>
@endif
