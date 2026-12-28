@php
    $supporters = collect(config('healthcare_partners.supporters', []))
        ->filter(fn ($partner) => is_array($partner)
            && ($partner['publication_approved'] ?? false) === true
            && is_string($partner['name'] ?? null) && trim($partner['name']) !== '')
        ->unique(fn ($partner) => mb_strtolower(trim($partner['name'])))
        ->values();
    $partnershipPreview = $supporters->isEmpty();
    $partnershipAnimated = $partnershipPreview || $supporters->count() >= 4;
@endphp

<style>
    .pharma-partner-window { overflow:hidden; }
    .pharma-partner-loop { mask-image:linear-gradient(to right,transparent,#000 7%,#000 93%,transparent); }
    .pharma-partner-track { display:flex; width:max-content; margin-inline:auto; }
    .pharma-partner-group { display:flex; align-items:center; justify-content:center; gap:clamp(2.5rem,5vw,4.5rem); padding:0 2.25rem; min-width:42rem; flex:none; }
    .pharma-partner-loop .pharma-partner-track { width:max-content; margin:0; animation:pharmaPartnerLoop 38s linear infinite; direction:ltr; }
    .pharma-partner-loop:hover .pharma-partner-track,
    .pharma-partner-loop:focus-within .pharma-partner-track { animation-play-state:paused; }
    @keyframes pharmaPartnerLoop { from { transform:translateX(-50%); } to { transform:translateX(0); } }
    .pharma-partner-item { display:flex; align-items:center; gap:.75rem; flex:none; color:#475569; font-size:clamp(.9rem,1.28vw,1.05rem); font-weight:600; white-space:nowrap; }
    .pharma-partner-item img { max-height:46px; max-width:160px; object-fit:contain; }
    .pharma-partner-symbols {display:inline-flex;align-items:center;gap:8px;flex:none}
    .pharma-partner-symbols svg {width:25px;height:25px;color:#3b7965}
    .pharma-partner-symbols .pharma-partner-divider {height:20px;width:1px;background:#cbded2}
    .pharma-partner-symbols img {width:30px;height:30px;object-fit:contain;background:transparent;flex:none}

    .pharma-partner-window:not(.pharma-partner-loop) { overflow-x:auto; }
    @media(prefers-reduced-motion:reduce) {
        .pharma-partner-loop .pharma-partner-track { animation:none; }
        .pharma-partner-loop { overflow-x:auto; }
        .pharma-partner-group[aria-hidden="true"] { display:none; }
        .pharma-partner-loop { mask-image:none; }
    }
</style>
<section id="healthcare-partnerships" x-show="phase === 'intake' && !screening" x-cloak
    class="relative z-10 max-w-4xl mx-auto pt-5 border-t border-slate-200/80 text-center">
    <div class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 mb-5">
        <h2 class="text-xs font-semibold uppercase tracking-[0.14em] text-slate-600"
            data-i18n="{{ $partnershipPreview ? 'partner_concept' : 'partner_supported' }}">{{ $partnershipPreview ? 'Healthcare partnerships' : 'Supported by' }}</h2>
        @if($partnershipPreview)
            <span class="text-[11px] text-slate-500" data-i18n="partner_pending">Partnership concept · No partners announced</span>
        @endif
    </div>
    <div class="pharma-partner-window {{ $partnershipAnimated ? 'pharma-partner-loop' : '' }}" @if($partnershipAnimated) tabindex="0" @endif>
        <div class="pharma-partner-track">
            @for($copy = 0; $copy < ($partnershipAnimated ? 2 : 1); $copy++)
                <div class="pharma-partner-group" @if($copy) aria-hidden="true" @endif>
                    @if($partnershipPreview)
                        @foreach(['partner_hospitals' => 'Hospitals', 'partner_clinics' => 'Primary care clinics', 'partner_pharmacies' => 'Pharmacies', 'partner_health_centres' => 'Community health centers'] as $key => $label)
                            <span class="pharma-partner-item">
                                <span class="pharma-partner-symbols" aria-hidden="true">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round">
                                        @switch($key)
                                            @case('partner_hospitals')<path d="M3 21h18M5 21V4h14v17M9 21v-5h6v5M12 6v6M9 9h6M5 14h2m10 0h2"/>@break
                                            @case('partner_clinics')<path d="M3 21h18M5 21V10l7-6 7 6v11M9 21v-5h6v5M12 8v5m-2.5-2.5h5"/>@break
                                            @case('partner_pharmacies')<path d="M8 4h8v4l-1 1v12H9V9L8 8V4Zm1 9h6m-3-2v4M4 21h16"/>@break
                                            @default<path d="M3 21h18M5 21V9l7-5 7 5v12M9 21v-5h6v5M12 8v6m-3-3h6"/>
                                        @endswitch
                                    </svg>
                                    <span class="pharma-partner-divider"></span>
                                    <img src="{{ asset('images/pharmasis-emblem-share.png') }}" alt="" width="30" height="30">
                                </span>
                                <span data-i18n="{{ $key }}">{{ $label }}</span>
                            </span>
                        @endforeach
                    @else
                        @foreach($supporters as $supporter)
                            <span class="pharma-partner-item">
                                @if(is_string($supporter['logo'] ?? null) && preg_match('~^images/partners/[a-zA-Z0-9._-]+\.(png|webp|jpe?g|svg)$~i', $supporter['logo']) && is_file(public_path($supporter['logo'])))
                                    <img src="{{ asset($supporter['logo']) }}" alt="" loading="lazy" width="135" height="36">
                                @endif
                                <span>{{ $supporter['name'] }}</span>
                            </span>
                        @endforeach
                    @endif
                </div>
            @endfor
        </div>

    </div>
</section>
