@extends('layouts.app')

@section('title', 'AI-Powered Symptom Screening & Medicine Directory')
@section('meta_description', (!empty($dbOffline) || !empty($fdaMode))
    ? 'Pharmasis helps you prepare structured pre-consultation symptom notes and explore OpenFDA drug label references. For educational support only. Consult a qualified healthcare professional.'
: 'Pharmasis helps you prepare structured pre-consultation symptom notes and explore medicine reference entries. For educational support only. Consult a qualified healthcare professional.')

@push('head')
<style>@media(prefers-reduced-motion:reduce){html:has(#ceksehat-section){scroll-behavior:auto!important}}</style>
    <script>
        // Home only: the real layout is already server-rendered. Guard just the
        // interactive intake until Alpine has initialized, never introduce a delay.
        (() => {
            const root = document.documentElement;
            // Select the matching decorative skeleton before the body can paint.
            // This preference contains only a UI enum; no input or patient data.
            let mode = 'text';
            try {
                const saved = localStorage.getItem('pharmasis.preferredInputMode');
                if (['text', 'voice', 'search'].includes(saved)) mode = saved;
            } catch (_) { /* private browsing may deny storage */ }
            root.setAttribute('data-home-input-mode', mode);
            root.setAttribute('data-home-booting', '');
            let done = false;
            const release = () => {
                if (done) return;
                done = true;
                clearTimeout(failOpen);
                root.removeAttribute('data-home-booting');
            };
            const failOpen = setTimeout(release, 3000);
            document.addEventListener('alpine:initialized', () => {
                requestAnimationFrame(() => requestAnimationFrame(release));
            }, { once: true });
            window.addEventListener('pageshow', event => { if (event.persisted) release(); });
        })();
    </script>
    <style>
        /* One continuous, airy atmosphere after the main hero. This is the page
           canvas, not a panel behind any card or section. */
        .ph-home-content {
            display: flow-root;
            background:
                radial-gradient(ellipse 108% 26% at 0% 21%, rgba(182,233,215,.67), rgba(227,248,239,.45) 43%, transparent 100%),
                radial-gradient(ellipse 112% 28% at 100% 53%, rgba(186,233,218,.70), rgba(229,248,242,.45) 44%, transparent 100%),
                radial-gradient(ellipse 105% 28% at 12% 85%, rgba(179,231,213,.68), rgba(228,247,240,.46) 45%, transparent 100%),
                linear-gradient(180deg, #f7fcfc 0%, #fff 6%, #fff 96%, #f7fcfc 100%);
        }
        /* Shared editorial hierarchy for the sections after the main intake.
           Functional labels, cards and workflow controls retain their own styles. */
        .ph-home-content .ph-section-heading { margin-bottom: clamp(1.5rem, 3vw, 2.5rem); }
        .ph-home-content .ph-section-kicker {
            display: block; margin: 0 0 .75rem; padding: 0; border: 0; background: transparent;
            color: #276c57; font-size: .72rem; font-weight: 650; letter-spacing: .12em;
            line-height: 1.45; text-transform: uppercase;
        }
        .ph-home-content .ph-section-title {
            font: italic 400 clamp(2rem, 3.6vw, 3.15rem)/1.1 'Instrument Serif', Georgia, serif;
            letter-spacing: -.02em; color: #123c37; margin-block: 0;
        }
        .ph-home-content .ph-section-accent { color: #0f766e; font-style: italic; }
        .ph-home-content .ph-section-deck {
            color: #526b64; font-size: clamp(.85rem, 1.2vw, .96rem); line-height: 1.65;
            margin-block: .75rem 0;
        }
        .ph-home-content #section-cta .ph-section-kicker { color: #9ee6dd; }
        .ph-home-content #section-cta .ph-section-title { color: #fff; }
        .ph-home-content #section-cta .ph-section-deck { color: #d6f2ee; margin-bottom: 1.5rem; }
        /* Quick medicine view: viewport/backdrop never transforms. Only the
           inner panel moves, and the native dialog stays open until exit ends. */
        .ph-quick-dialog {
            position:fixed; inset:0; width:100%; height:100%; max-width:none; max-height:none;
            margin:0; padding:1rem; border:0; background:transparent; overflow:hidden;
            color:inherit; box-sizing:border-box; overscroll-behavior:contain;
        }
        .ph-quick-dialog:not([open]) { display:none; }
        .ph-quick-dialog[open] { display:grid; place-items:center; }
        .ph-quick-dialog::backdrop, .ph-quick-dialog[data-quick-fallback]::before {
            background:rgba(15,23,42,.60); backdrop-filter:blur(5px); -webkit-backdrop-filter:blur(5px);
            opacity:0; transition:opacity 340ms cubic-bezier(.22,1,.36,1);
        }
        .ph-quick-dialog[data-quick-fallback]::before { content:""; position:fixed; inset:0; z-index:-1; }
        .ph-quick-dialog[data-quick-fallback] { z-index:9999; isolation:isolate; }
        .ph-quick-dialog[data-quick-state="open"]::backdrop,
        .ph-quick-dialog[data-quick-state="open"][data-quick-fallback]::before { opacity:1; }
        .ph-quick-dialog[data-quick-state="closing"]::backdrop,
        .ph-quick-dialog[data-quick-state="closing"][data-quick-fallback]::before {
            transition:opacity 280ms cubic-bezier(.4,0,.2,1);
        }
        .ph-quick-panel {
            opacity:0; transform:translateY(7px) scale(.972);
            transition:opacity 340ms cubic-bezier(.22,1,.36,1),transform 340ms cubic-bezier(.22,1,.36,1);
            will-change:opacity,transform;
            overscroll-behavior:contain;
        }
        .ph-quick-panel {
            scrollbar-width:thin; scrollbar-color:rgba(48,105,98,.24) transparent;
        }
        .ph-quick-panel:hover,.ph-quick-panel:focus-within { scrollbar-color:rgba(48,105,98,.43) transparent; }
        .ph-quick-panel::-webkit-scrollbar { width:5px; height:5px; }
        .ph-quick-panel::-webkit-scrollbar-track,.ph-quick-panel::-webkit-scrollbar-corner { background:transparent; }
        .ph-quick-panel::-webkit-scrollbar-thumb { background:rgba(48,105,98,.24); border-radius:999px; }
        .ph-quick-panel:hover::-webkit-scrollbar-thumb,.ph-quick-panel:focus-within::-webkit-scrollbar-thumb { background:rgba(48,105,98,.43); }
        .ph-quick-dialog[data-quick-state="open"] .ph-quick-panel { opacity:1; transform:translateY(0) scale(1); }
        .ph-quick-dialog[data-quick-state="closing"] .ph-quick-panel {
            pointer-events:none; transition:opacity 280ms cubic-bezier(.4,0,.2,1),transform 280ms cubic-bezier(.4,0,.2,1);
        }
        @media(prefers-reduced-motion:reduce){
            .ph-quick-dialog::backdrop,.ph-quick-dialog[data-quick-fallback]::before,.ph-quick-panel{transition:none!important;transform:none!important}
        }
        /* Section-specific preload surfaces keep the actual server-rendered
           geometry in flow. They disappear with the existing home boot guard
           (no added timers), with no invented clinical/history placeholders. */
        html[data-home-booting] .ph-home-content {
            --ph-boot-light:rgba(151,190,182,.29);
            --ph-boot-dark:rgba(217,242,235,.26);
            --ph-boot-inline-start:left;
            pointer-events:none;
        }
        html[dir=rtl][data-home-booting] .ph-home-content { --ph-boot-inline-start:right; }
        /* The old scroll reveal must not blank a section's own boot silhouette. */
        html[data-home-booting] .ph-home-content .reveal{opacity:1!important;transform:none!important;transition:none!important}
        html[data-home-booting] .ph-home-content :is(.ph-section-kicker,.ph-section-title,.ph-section-deck){
            color:transparent!important;
            background-image:linear-gradient(transparent 22%,var(--ph-boot-light) 22%,var(--ph-boot-light) 73%,transparent 73%)!important;
            background-size:72% 1lh;background-repeat:repeat-y;background-position:var(--ph-boot-inline-start,left) center;border-radius:4px;
            text-shadow:none;
        }
        html[data-home-booting] .ph-home-content :is(.ph-section-kicker,.ph-section-title,.ph-section-deck) *{color:transparent!important}
        html[data-home-booting] .ph-home-content .ph-section-kicker{background-size:min(11rem,55%) 1lh}
        html[data-home-booting] .ph-home-content .ph-section-title{background-size:min(26rem,85%) 1lh}
        html[data-home-booting] .ph-home-content .ph-section-deck{background-size:min(28rem,90%) 1lh}
        html[data-home-booting] .ph-home-content .text-center :is(.ph-section-kicker,.ph-section-title,.ph-section-deck),
        html[data-home-booting] .ph-home-content .ph-pricing-header :is(.ph-section-kicker,.ph-section-title,.ph-section-deck){background-position:center center}
        /* Clinical folio: same separate manila holder, white paper and actual
           line widths/heights, but neutral unlabelled bars until localization. */
        html[data-home-booting] #section-conditions :is(.doc-case-specialty,.doc-case-title,.doc-case-symptom,[data-case-static="disclaimer"]){
            color:transparent!important;background-image:linear-gradient(to bottom,transparent 20%,var(--ph-boot-light) 20%,var(--ph-boot-light) 73%,transparent 73%)!important;
            background-size:94% 1lh;background-repeat:repeat-y;background-position:var(--ph-boot-inline-start,left) center;border-radius:3px;
        }
        html[data-home-booting] #section-conditions .doc-case-title{background-size:88% 1lh}
        html[data-home-booting] #section-conditions .doc-case-symptom{background-size:94% 1.3rem}
        html[data-home-booting] #section-conditions [data-case-static="disclaimer"]{background-size:min(34rem,80%) 1lh;background-position:center center}
        html[data-home-booting] #section-conditions .doc-case-severity{visibility:hidden}
        /* Medicine strip: card surfaces, repeated monograph geometry and
           quiet art silhouettes; the moving track waits for real readiness. */
        html[data-home-booting] #section-medicines .med-marquee-track{animation-play-state:paused}
        html[data-home-booting] #section-medicines :is(.med-card__class,.med-card__name,.med-card__generic,.med-card__excerpt,.med-card__actions span,.ph-med-autoscroll-note,[data-i18n="med_repo_browse_btn"]){
            color:transparent!important;background-image:linear-gradient(transparent 23%,var(--ph-boot-light) 23%,var(--ph-boot-light) 72%,transparent 72%)!important;
            background-size:92% 1lh;background-repeat:repeat-y;background-position:var(--ph-boot-inline-start,left) center;border-radius:3px;
        }
        html[data-home-booting] #section-medicines .med-card__name a{color:transparent!important}
        html[data-home-booting] #section-medicines .med-card__art{filter:grayscale(1) opacity(.16)}
        html[data-home-booting] #section-medicines .med-card__actions svg{visibility:hidden}
        /* Integrity: actual pillars and metric bar occupy their own space. */
        html[data-home-booting] #section-goals :is([data-i18n^="pillar_"],[data-i18n^="metric_"],.grid > div > span,.grid > div > p){
            color:transparent!important;background-image:linear-gradient(transparent 22%,var(--ph-boot-light) 22%,var(--ph-boot-light) 72%,transparent 72%)!important;
            background-size:92% 1lh;background-repeat:repeat-y;background-position:var(--ph-boot-inline-start,left) center;border-radius:3px;
        }
        /* Pricing retains each actual card's height and real eligibility controls;
           only the text becomes neutral lines while booting. */
        html[data-home-booting] #section-pricing :is(.ph-price-card__name,.ph-price-card__badge,.ph-price-entry,.ph-price-card__purpose,.ph-price-card__price,.ph-price-card__period,.ph-price-card__features li>span,.ph-price-card__action span,.ph-price-compare-link,.ph-pricing-guest span,.ph-pricing-guest a,.ph-pricing-note span,.ph-pricing-note strong){
            color:transparent!important;background-image:linear-gradient(transparent 22%,var(--ph-boot-light) 22%,var(--ph-boot-light) 72%,transparent 72%)!important;
            background-size:91% 1lh;background-repeat:repeat-y;background-position:var(--ph-boot-inline-start,left) center;border-radius:3px;
        }
        html[data-home-booting] #section-pricing :is(.ph-price-card__features li>span,.ph-pricing-guest span) *{color:transparent!important}
        html[data-home-booting] #section-pricing :is(.ph-price-card__features svg,.ph-price-cta svg){visibility:hidden}
        /* History is never fabricated. Alpine consent/real local records still
           decide whether it exists; mask only content already in that section. */
        html[data-home-booting] .mc-history :is(.mc-history__clear span,.mc-history-card__meta span,.mc-history-card__meta time,.mc-history-card__title,.mc-history-card__preview,.mc-history-card__count,.mc-history-card__open span,.mc-history__empty h3,.mc-history__empty p){
            color:transparent!important;background-image:linear-gradient(transparent 22%,var(--ph-boot-light) 22%,var(--ph-boot-light) 72%,transparent 72%)!important;
            background-size:90% 1lh;background-repeat:repeat-y;background-position:var(--ph-boot-inline-start,left) center;border-radius:3px;
        }
        /* Dark CTA/footer use a material-appropriate pale skeleton. The footer
           wordmark and contact icons are not replaced by invented identities. */
        html[data-home-booting] .ph-home-content #section-cta :is(.ph-section-kicker,.ph-section-title,.ph-section-deck,[data-i18n="cta_btn"]),
        html[data-home-booting] #scroll-wrapper>footer [data-i18n]{
            color:transparent!important;background-image:linear-gradient(transparent 23%,rgba(217,242,235,.26) 23%,rgba(217,242,235,.26) 72%,transparent 72%)!important;
            background-size:86% 1lh;background-repeat:repeat-y;background-position:center center;border-radius:3px;
        }
        html[data-home-booting] #section-cta [data-i18n="cta_btn"]{background-image:linear-gradient(transparent 23%,rgba(151,190,182,.34) 23%,rgba(151,190,182,.34) 72%,transparent 72%)!important}
        html[data-home-booting] #scroll-wrapper>footer [data-i18n]{background-position:var(--ph-boot-inline-start,left) center}
        @media(prefers-reduced-motion:no-preference){
            html[data-home-input-mode]:not([data-home-booting]) .ph-home-content>section:not(#section-how){
                animation:ph-home-content-ready 160ms ease-out;
            }
            @keyframes ph-home-content-ready{from{opacity:.6}to{opacity:1}}
        }
        /* Render only the matching decorative mode in the same flow as the
           stable 36rem intake. The real inputs are unavailable until ready. */
        .mc-home-skeleton { display: none; }
        html[data-home-booting] #mc-intake-shell > :not(.mc-home-skeleton) { display: none !important; }
        html[data-home-booting] .mc-home-skeleton {
            display: flex;
            width: 100%;
            flex-direction: column;
            align-items: center;
            gap: 1rem;
            pointer-events: none;
        }
        .mc-home-skeleton-tabs {
            display: inline-flex;
            flex-wrap: wrap;
            justify-content: center;
            max-width: 100%;
            padding: .375rem;
            border: 1px solid rgba(255,255,255,.95);
            border-radius: 1.5rem;
            background: rgba(255,255,255,.72);
            box-shadow: 0 4px 20px rgba(62,174,177,.09);
        }
        .mc-home-skeleton-tab {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: .375rem;
            padding: .5rem 1.25rem;
            border-radius: 999px;
            min-height: 40px;
            font-size: .75rem;
            font-weight: 600;
            line-height: 1rem;
        }
        .mc-home-skeleton-tab-icon {
            width: 12px;
            height: 12px;
            flex: none;
            border-radius: 4px;
            background: #d5e6e4;
        }
        .mc-home-skeleton-tab-label { position: relative; color: transparent; }
        .mc-home-skeleton-tab-label::before {
            content: "";
            position: absolute;
            inset-inline: 0;
            inset-block-start: 50%;
            height: .5rem;
            transform: translateY(-50%);
            border-radius: 999px;
            background: #d5e6e4;
        }
        html:not([data-home-input-mode="voice"]):not([data-home-input-mode="search"]) .mc-home-skeleton-tab[data-mode="text"],
        html[data-home-input-mode="voice"] .mc-home-skeleton-tab[data-mode="voice"],
        html[data-home-input-mode="search"] .mc-home-skeleton-tab[data-mode="search"] { background: #d5eae7; }
        html:not([data-home-input-mode="voice"]):not([data-home-input-mode="search"]) .mc-home-skeleton-tab[data-mode="text"] .mc-home-skeleton-tab-icon,
        html[data-home-input-mode="voice"] .mc-home-skeleton-tab[data-mode="voice"] .mc-home-skeleton-tab-icon,
        html[data-home-input-mode="search"] .mc-home-skeleton-tab[data-mode="search"] .mc-home-skeleton-tab-icon,
        html:not([data-home-input-mode="voice"]):not([data-home-input-mode="search"]) .mc-home-skeleton-tab[data-mode="text"] .mc-home-skeleton-tab-label::before,
        html[data-home-input-mode="voice"] .mc-home-skeleton-tab[data-mode="voice"] .mc-home-skeleton-tab-label::before,
        html[data-home-input-mode="search"] .mc-home-skeleton-tab[data-mode="search"] .mc-home-skeleton-tab-label::before { background: #a9ceca; }
        .mc-home-skeleton-stage {
            width: 100%;
            min-width: 0;
            min-block-size: 16.5rem;
        }
        .mc-home-skeleton-panel { display: none; width: 100%; min-width: 0; box-sizing: border-box; }
        html:not([data-home-input-mode="voice"]):not([data-home-input-mode="search"]) .mc-home-skeleton-panel[data-mode="text"],
        html[data-home-input-mode="voice"] .mc-home-skeleton-panel[data-mode="voice"],
        html[data-home-input-mode="search"] .mc-home-skeleton-panel[data-mode="search"] { display: flex; }
        .mc-home-skeleton-text {
            flex-direction: column;
            min-height: 14.5rem;
            padding: .75rem;
            border: 1px solid rgba(255,255,255,.95);
            border-radius: 1.5rem;
            background: rgba(255,255,255,.85);
            box-shadow: 0 8px 28px rgba(62,174,177,.10);
        }
        .mc-home-skeleton-row {
            display: flex;
            flex-wrap: wrap;
            gap: .375rem;
            padding: .25rem .75rem .5rem;
            border-bottom: 1px solid #e5eeed;
        }
        .mc-home-skeleton-row span { background: #e0eeec; height: 1.45rem; width: 3.4rem; border-radius: 999px; }
        .mc-home-skeleton-row span:first-child { width: 1.75rem; }
        .mc-home-skeleton-row span:last-child { width: 5rem; margin-inline-start: auto; }
        .mc-home-skeleton-lines {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: .6rem;
            min-block-size: 7.5rem;
            padding: 1rem 1.25rem;
        }
        .mc-home-skeleton-lines span { height: .65rem; width: 78%; border-radius: 999px; background: #e6efee; }
        .mc-home-skeleton-lines span:nth-child(2) { width: 89%; }
        .mc-home-skeleton-lines span:last-child { width: 42%; }
        .mc-home-skeleton-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: .75rem .75rem 0;
            border-top: 1px solid #e5eeed;
        }
        .mc-home-skeleton-footer > span:first-child { width: 7rem; height: .65rem; background: #e0eeec; border-radius: 999px; }
        .mc-home-skeleton-end { width: 2.75rem; height: 2.75rem; background: #bfdeda; border-radius: 50%; }
        .mc-home-skeleton-voice {
            padding-block: 1rem;
            align-items: center;
            flex-direction: column;
            gap: 1rem;
        }
        .mc-home-skeleton-mic {
            display: block;
            position: relative;
            width: 6rem;
            height: 6rem;
            border-radius: 50%;
            background: linear-gradient(155deg,#d2e7e4,#b7d7d3);
            box-shadow: inset 0 2px 3px #fff9, 0 4px 0 #a4c4c1, 0 8px 16px #2b696415;
        }
        .mc-home-skeleton-mic::before {
            content: "";
            position: absolute;
            inset: 0;
            margin: auto;
            width: 1.2rem;
            height: 2.15rem;
            border-radius: 999px;
            background: #91b7b2;
        }
        .mc-home-skeleton-voice-caption {
            width: min(88%,26rem);
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: .35rem;
        }
        .mc-home-skeleton-voice-caption span { display: block; width: 100%; height: .6rem; border-radius: 999px; background: #dceae8; }
        .mc-home-skeleton-voice-caption span:last-child { display: none; width: 58%; }
        .mc-home-skeleton-search { flex-direction: column; }
        .mc-home-skeleton-searchbar {
            display: flex;
            align-items: center;
            gap: .75rem;
            padding: .5rem;
            min-height: 3.9rem;
            border: 1px solid rgba(255,255,255,.95);
            border-radius: 999px;
            background: rgba(255,255,255,.82);
            box-shadow: 0 4px 20px rgba(62,174,177,.09);
        }
        .mc-home-skeleton-search-icon {
            width: 1rem;
            height: 1rem;
            border-radius: 50%;
            background: #d3e5e3;
            margin-inline-start: .75rem;
            flex: none;
        }
        .mc-home-skeleton-search-label { flex: 1; max-width: 12rem; min-width: 2rem; height: .65rem; background: #e2eeec; border-radius: 999px; }
        .mc-home-skeleton-search-action { width: 5.7rem; height: 2.8rem; flex: none; margin-inline-start: auto; background: #bfdeda; border-radius: 999px; }
        @media(min-width: 640px) {
            .mc-home-skeleton-mic { width: 7rem; height: 7rem; }
        }
        @media(min-width: 768px) {
            .mc-home-skeleton-tabs { border-radius: 999px; }
        }
        @media(max-width: 480px) {
            #mc-intake-shell .mc-home-skeleton-stage,
            #mc-intake-shell .mc-intake-stage { min-block-size: 17.25rem; }
            .mc-home-skeleton-tabs { gap: .25rem; }
            .mc-home-skeleton-tab { padding-inline: .75rem; min-height: 44px; }
            .mc-home-skeleton-voice-caption span:last-child { display: block; }
            .mc-home-skeleton-search-icon { margin-inline-start: .25rem; }
            .mc-home-skeleton-search-action { width: 4.6rem; }
        }
        @media (prefers-reduced-motion: no-preference) {
            html[data-home-booting] .mc-home-skeleton-stage { animation: mc-home-skeleton-breathe 1.4s ease-in-out infinite alternate; }
            @keyframes mc-home-skeleton-breathe { from { opacity: .87; } to { opacity: 1; } }
            html[data-home-input-mode]:not([data-home-booting]) #mc-intake-shell > .mc-intake-tabbar,
            html[data-home-input-mode]:not([data-home-booting]) #mc-intake-shell > .mc-intake-stage { animation: mc-home-intake-reveal 140ms ease-out; }
            @keyframes mc-home-intake-reveal { from { opacity: .35; } to { opacity: 1; } }
        }

        /* ── Typography & Base Styles ── */
        .display-italic {
            font-family: 'Instrument Serif', serif;
            font-style: italic;
            font-weight: 400;
            letter-spacing: -0.01em;
        }

        .display-roman {
            font-family: 'Instrument Serif', serif;
            font-style: italic;
            font-weight: 400;
            letter-spacing: -0.015em;
        }

        /* ── Ultra Glassmorphism Base System ── */
        .glass-panel-ultra {
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            border: 1px solid rgba(255, 255, 255, 0.92);
            box-shadow: 0 14px 40px rgba(15, 118, 110, 0.06), 0 1px 0 rgba(255, 255, 255, 0.95) inset;
            border-radius: 1.5rem;
            transition: transform 280ms cubic-bezier(.22, 1, .36, 1), box-shadow 280ms ease, border-color 280ms ease, background-color 280ms ease;
        }

        .glass-panel-ultra:hover {
            background: rgba(255, 255, 255, 0.92);
            box-shadow: 0 20px 48px rgba(15, 118, 110, 0.10), 0 1px 0 rgba(255, 255, 255, 1) inset;
        }

        /* Clinical scenario reference sheets — same neutral glass, paper/mint
           artwork and typography as the medicine directory. */
        .doc-inquiry-card {
            display:flex;flex-direction:column;align-items:stretch;text-align:start;position:relative;isolation:isolate;
            min-width:0;min-height:170px;padding:12px .78rem .52rem;cursor:pointer;
            border:0;background:transparent;border-radius:11px;
            transition:transform .2s ease;
        }
        /* Real two-part folio: warm manila holder and separately inserted
           white page. Fine paper grain, matte edges, directional light and
           a contact shadow distinguish the two physical materials. */
        .doc-inquiry-card::before{
            content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;border-radius:4px 7px 9px 9px;
            border:1px solid rgba(130,104,67,.43);
            background:
                repeating-linear-gradient(112deg,transparent 0 3px,rgba(96,75,46,.018) 3px 4px),
                repeating-linear-gradient(18deg,transparent 0 5px,rgba(255,255,255,.065) 5px 6px),
                linear-gradient(95deg,rgba(101,73,37,.08),transparent 3%,transparent 93%,rgba(101,73,37,.09)),
                linear-gradient(145deg,#e8d8bb 0%,#dfc8a6 41%,#bda075 100%);
            box-shadow:0 16px 22px -13px rgba(74,54,31,.44),1px 5px 8px rgba(74,54,31,.16),2px 2px 0 rgba(134,106,69,.37),
                inset 0 1px 0 rgba(255,248,233,.69),inset 1px 0 2px rgba(255,249,237,.40),inset -1px -1px 2px rgba(105,79,46,.10);
            transition:border-color .2s ease,box-shadow .2s ease;
        }
        .doc-inquiry-card::after{
            content:"";position:absolute;inset-inline:0;inset-block-end:0;height:30px;z-index:1;pointer-events:none;
            border:1px solid rgba(130,104,67,.40);border-top-color:rgba(114,88,53,.30);border-radius:0 0 8px 8px;
            clip-path:polygon(0 5px,12px 0,calc(100% - 12px) 0,100% 5px,100% 100%,0 100%);
            background:
                repeating-linear-gradient(110deg,transparent 0 3px,rgba(96,75,46,.018) 3px 4px),
                repeating-linear-gradient(16deg,transparent 0 5px,rgba(255,255,255,.055) 5px 6px),
                linear-gradient(90deg,rgba(117,87,50,.17) 0%,transparent 4%,transparent 95%,rgba(117,87,50,.18) 100%),
                linear-gradient(180deg,#d5ba90 0%,#e7d0ac 7%,#dfc59e 36%,#c9ab80 100%);
            box-shadow:inset 0 2px 0 rgba(255,249,232,.65),inset 0 4px 5px rgba(107,80,45,.11),
                inset 1px 0 2px rgba(255,245,224,.26),inset -1px -1px 2px rgba(108,76,38,.10);
        }
        .doc-case-paper{
            display:flex;flex-direction:column;flex:1;min-width:0;position:relative;isolation:isolate;
            padding:.9rem .85rem 1.85rem;z-index:0;
            filter:drop-shadow(0 4px 4px rgba(78,57,31,.21)) drop-shadow(1px 0 1px rgba(78,57,31,.10));
        }
        /* A second sheet sits behind the top document, with a tiny stagger
           and contact edge. It does not alter the actual document geometry. */
        .doc-case-paper::after{
            content:"";position:absolute;inset-block-start:-3px;inset-inline-start:3px;inset-inline-end:-4px;inset-block-end:1px;
            z-index:-2;pointer-events:none;border-radius:2px;border:1px solid rgba(139,130,109,.37);
            background:linear-gradient(155deg,#fcfbf6,#eeeae0);
            box-shadow:1px 1px 0 rgba(106,88,61,.14),0 2px 3px rgba(97,75,43,.13);
            transform:rotate(.45deg);transform-origin:bottom center;
        }
        [dir=rtl] .doc-case-paper::after{transform:rotate(-.45deg)}
        .doc-case-paper::before{
            content:"";position:absolute;inset:0;z-index:-1;pointer-events:none;border-radius:2px;
            clip-path:polygon(0 0,calc(100% - 19px) 0,100% 19px,100% 100%,0 100%);
            border:1px solid rgba(149,144,131,.33);
            background:linear-gradient(165deg,#fff 0%,#fdfcf9 75%,#f4f2ed 100%);
            box-shadow:inset 0 1px 0 #fff,inset 0 0 0 1px rgba(255,255,255,.85),inset -1px -2px 4px rgba(122,112,88,.05);
        }
        .doc-case-fold{
            position:absolute;inset-block-start:0;inset-inline-end:0;width:19px;height:19px;z-index:0;pointer-events:none;
            clip-path:polygon(0 0,0 100%,100% 100%);
            border-inline-start:1px solid rgba(154,153,142,.28);border-bottom:1px solid rgba(154,153,142,.29);
            background:linear-gradient(135deg,#f9f8f3 12%,#fff 47%,#dedbd1 100%);
            box-shadow:inset 1px -1px 1px rgba(255,255,255,.6);
        }
        [dir=rtl] .doc-case-paper::before{clip-path:polygon(19px 0,100% 0,100% 100%,0 100%,0 19px)}
        [dir=rtl] .doc-case-fold{clip-path:polygon(100% 0,100% 100%,0 100%);background:linear-gradient(225deg,#f9f8f3 12%,#fff 47%,#dedbd1 100%)}
        .doc-case-grid{row-gap:1.5rem;}
        .doc-inquiry-card:focus-visible{outline:2px solid #0f766e;outline-offset:4px}
        .doc-inquiry-card:hover::before,.doc-inquiry-card:focus-visible::before{border-color:#a98d62;box-shadow:0 17px 25px -13px rgba(74,54,31,.38),0 4px 7px rgba(74,54,31,.12),inset 0 1px 0 rgba(255,248,233,.73),inset 1px 0 2px rgba(255,249,237,.4)}
        .doc-inquiry-card:hover::after,.doc-inquiry-card:focus-visible::after{border-color:#a28c6b}
        @media(hover:hover) and (pointer:fine){.doc-inquiry-card:hover{transform:translateY(-3px)}}
        .doc-inquiry-card:active{transform:scale(.987)}
        .doc-case-meta{display:flex;align-items:flex-start;justify-content:space-between;gap:.5rem;padding-inline-end:12px;padding-bottom:.45rem;margin-bottom:.63rem;border-bottom:1px solid rgba(111,157,150,.28)}
        .doc-case-specialty{font-size:.7rem;line-height:1.35;color:#3d766e;font-weight:620;overflow-wrap:anywhere}
        /* Red triangle, amber diamond, green circle: example level is visible
           without verbose repeated pills; localized text remains available to AT. */
        .doc-case-severity{width:18px;height:18px;flex:none;display:grid;place-items:center}
        .doc-case-severity::before{content:"";display:block;width:10px;height:10px;background:#118267;border-radius:50%;box-shadow:0 0 0 2px rgba(255,255,255,.85)}
        [data-case-level="acute"] .doc-case-severity::before{background:#c64e4e;width:12px;height:11px;border-radius:1px;clip-path:polygon(50% 0,100% 100%,0 100%)}
        [data-case-level="evaluation"] .doc-case-severity::before{background:#b77921;border-radius:2px;transform:rotate(45deg);width:9px;height:9px}
        .doc-case-title{font-size:1.04rem;line-height:1.3;font-weight:630;letter-spacing:-.017em;color:#173d32;overflow-wrap:anywhere;margin:0 0 .65rem}
        .doc-case-symptom{
            font-size:.8rem;color:#405d56;line-height:1.3rem;overflow-wrap:anywhere;margin:0;
            /* Actual symptom lines sit above the ruling, with no fabricated filler. */
            background-image:repeating-linear-gradient(to bottom,transparent 0,transparent calc(1.3rem - 1px),rgba(76,134,127,.16) calc(1.3rem - 1px),rgba(76,134,127,.16) 1.3rem);
        }
        @media(max-width:639px){.doc-inquiry-card{min-height:0;padding:12px .72rem .52rem}.doc-case-paper{padding:.9rem .85rem 1.85rem}.doc-case-title{font-size:1.05rem}}

        /* ── MediCore Layered Document Dossier System ── */
        .dossier-tab-ear {
            padding: 0.6rem 1rem;
            background: rgba(255, 255, 255, 0.70);
            border: 1px solid rgba(203, 213, 225, 0.85);
            border-bottom: none;
            border-top-left-radius: 0.85rem;
            border-top-right-radius: 0.85rem;
            position: relative;
            z-index: 2;
            margin-bottom: -1px;
            transition: background-color 150ms ease, border-color 150ms ease;
        }

        @media (min-width: 640px) {
            .dossier-tab-ear {
                padding: 0.65rem 1.35rem;
            }
        }

        .dossier-tab-ear.active {
            background: #ffffff !important;
            border-color: rgba(13, 148, 136, 0.5) !important;
            box-shadow: 0 -2px 10px rgba(13, 148, 136, 0.06) !important;
        }

        .dossier-binder-sheet {
            background: rgba(255, 255, 255, 0.90);
            backdrop-filter: blur(32px);
            -webkit-backdrop-filter: blur(32px);
            border: 1px solid rgba(203, 213, 225, 0.85);
            border-radius: 1.5rem;
            border-top-left-radius: 0.35rem;
            box-shadow: 0 16px 40px rgba(15, 118, 110, 0.07), 0 1px 0 rgba(255, 255, 255, 0.95) inset;
            position: relative;
            z-index: 1;
        }

        /* Reference directory — a continuous strip of editorial monographs. */
        .med-marquee-container {
            position:relative; width:100%; overflow:hidden; padding:.6rem 0 1.25rem;
            mask-image:linear-gradient(to right,transparent,black 2%,black 98%,transparent);
            -webkit-mask-image:linear-gradient(to right,transparent,black 2%,black 98%,transparent);
        }
        .med-marquee-track {display:flex;width:max-content;animation:medMarqueeScroll 48s linear infinite}
        .med-marquee-group {display:flex;gap:1rem;padding-inline-end:1rem;align-items:stretch;flex:none}
        @media(min-width:640px){.med-marquee-group{gap:1.25rem;padding-inline-end:1.25rem}}
        .med-marquee-container:hover .med-marquee-track,.med-marquee-container:focus-within .med-marquee-track,
        .med-marquee-track.is-paused,.ph-home-content:has(.ph-quick-dialog[open]) .med-marquee-track{animation-play-state:paused}
        @keyframes medMarqueeScroll{to{transform:translateX(-50%)}}
        [dir=rtl] .med-marquee-track{animation-name:medMarqueeScrollRTL}
        @keyframes medMarqueeScrollRTL{to{transform:translateX(50%)}}
        .med-marquee-container:is(:focus-visible,:has(:focus-visible)){overflow-x:auto;mask-image:none;-webkit-mask-image:none}
        .med-marquee-container:is(:focus-visible,:has(:focus-visible)) .med-marquee-track{animation:none;transform:none}
        .med-marquee-container:is(:focus-visible,:has(:focus-visible)) .med-marquee-group[data-duplicate]{display:none}
        .med-marquee-container:focus-visible,.med-card :is(button,a):focus-visible,.ph-med-carousel-control:focus-visible,
        .ph-quick-panel :is(button,a):focus-visible{outline:2px solid #0f766e;outline-offset:3px}
        /* Hover pauses by default; keep a keyboard/AT control without a persistent visible button. */
        .ph-med-carousel-control{position:absolute;inset-inline-end:0;inset-block-end:calc(100% + .35rem);width:44px;height:44px;display:grid;place-items:center;color:#176b65;border:1px solid #c4ddd7;border-radius:12px;background:rgba(255,255,255,.96);box-shadow:inset 0 1px 0 #fff;z-index:2}
        .ph-med-carousel-control:not(:focus-visible){width:1px;height:1px;padding:0;margin:0;overflow:hidden;clip:rect(0,0,0,0);clip-path:inset(50%);white-space:nowrap;border:0;box-shadow:none;pointer-events:none}
        .ph-med-carousel-control:focus-visible{background:#e5f4ef}
        .ph-med-carousel-control svg{width:17px;height:17px}
        .med-card {
            width:320px;max-width:84vw;flex:none;display:flex;flex-direction:column;
            min-height:290px;padding:1.2rem;border:1px solid #b9d5d1;border-radius:19px;
            background:linear-gradient(145deg,rgba(255,255,255,.86),rgba(255,255,255,.46));
            box-shadow:0 14px 30px -16px rgba(23,73,71,.18),inset 0 0 0 1px rgba(255,255,255,.84),inset 0 1px 0 #fff;
            -webkit-backdrop-filter:blur(16px);backdrop-filter:blur(16px);
            transition:transform .2s ease,box-shadow .2s ease,border-color .2s ease;
        }
        .med-card:hover,.med-card:focus-within{border-color:#72afa8;box-shadow:0 18px 34px -17px rgba(23,73,71,.24),inset 0 0 0 1px rgba(255,255,255,.84)}
        @media(hover:hover) and (pointer:fine){.med-card:hover{transform:translateY(-3px)}}
        .med-card__identity{display:grid;grid-template-columns:minmax(0,1fr) 66px;align-items:start;gap:.6rem;margin-bottom:.9rem}
        .med-card__art,.ph-quick-art{width:66px;height:66px;filter:drop-shadow(0 4px 4px rgba(25,84,81,.13))}
        .med-card__class{font-size:.68rem;line-height:1.35;color:#46756e;font-weight:600;margin-bottom:.45rem;overflow-wrap:anywhere}
        .med-card__name{font-size:1.15rem;font-weight:620;line-height:1.28;color:#173d32;letter-spacing:-.025em;overflow-wrap:anywhere}
        .med-card__name a:hover{text-decoration:underline;text-underline-offset:3px}
        .med-card__generic{color:#526b64;font-size:.76rem;line-height:1.45;margin-top:.3rem;overflow-wrap:anywhere}
        .med-card__excerpt{margin:0 0 1rem;color:#405d56;font-size:.83rem;line-height:1.6;overflow-wrap:anywhere;display:-webkit-box;-webkit-line-clamp:4;-webkit-box-orient:vertical;overflow:hidden}
        .med-card__actions{margin-top:auto;display:flex;align-items:center;justify-content:space-between;gap:.5rem;border-top:1px solid #d5e6e2;padding-top:.7rem}
        .med-card__actions a,.med-card__actions button{min-height:44px;display:inline-flex;align-items:center;gap:.4rem;text-align:start;font-size:.79rem;font-weight:620;line-height:1.35;padding:.4rem .5rem;border-radius:8px;color:#176b65}
        .med-card__actions button{background:rgba(255,255,255,.55);border:1px solid #bedbd5}
        .med-card__actions a:hover,.med-card__actions button:hover{background:#eef8f5;color:#10534e}
        .med-card__actions svg{width:14px;height:14px;flex:none}
        [dir=rtl] .med-card__actions svg{transform:scaleX(-1)}
        @media(hover:none),(prefers-reduced-motion:reduce){
            .med-marquee-container{overflow-x:auto;mask-image:none;-webkit-mask-image:none;scroll-snap-type:x proximity}
            .med-marquee-track{animation:none!important;transform:none!important}
            .med-marquee-group[data-duplicate],.ph-med-carousel-control,.ph-med-autoscroll-note{display:none!important}
            .med-card{scroll-snap-align:start}
        }
        @media(hover:none) and (prefers-reduced-motion:no-preference){
            .med-marquee-container[data-mobile-marquee]{scroll-snap-type:none;touch-action:pan-x pan-y;scrollbar-width:none;-webkit-overflow-scrolling:touch}
            .med-marquee-container[data-mobile-marquee]::-webkit-scrollbar{display:none}
            .med-marquee-container[data-mobile-marquee] .med-marquee-group[data-duplicate]{display:flex!important}
            .med-marquee-container[data-mobile-marquee]:is(:focus-visible,:has(:focus-visible)) .med-marquee-group[data-duplicate]{display:none!important}
            .ph-med-carousel-control:focus-visible{display:grid!important}
        }
        /* The quick-view is one reference sheet, not a stack of nested cards. */
        .ph-quick-heading{display:flex;align-items:flex-start;justify-content:space-between;gap:1rem;padding-bottom:1.1rem;border-bottom:1px solid #d9e7e3}
        .ph-quick-identity{display:flex;align-items:flex-start;gap:.75rem;min-width:0;flex:1}
        .ph-quick-art{flex:none;width:58px;height:58px}
        .ph-quick-class{font-size:.72rem;font-weight:620;color:#27726a;line-height:1.4;margin-bottom:.3rem;overflow-wrap:anywhere}
        .ph-quick-title{font:400 clamp(1.45rem,3.5vw,2.1rem)/1.12 'Instrument Serif',Georgia,serif;color:#173d32;overflow-wrap:anywhere;letter-spacing:-.015em}
        .ph-quick-generic{color:#526b64;font-size:.8rem;line-height:1.45;margin-top:.35rem;overflow-wrap:anywhere}
        .ph-quick-controls{display:flex;align-items:center;gap:.4rem;flex:none}
        .ph-quick-control{min-height:44px;min-width:44px;display:inline-flex;align-items:center;justify-content:center;gap:.35rem;padding:.45rem .6rem;border:1px solid #cfdfda;border-radius:9px;background:rgba(255,255,255,.65);font-size:.78rem;font-weight:620;color:#315e58}
        .ph-quick-control:hover{background:#eaf5f1;color:#0f766e}
        .ph-quick-sections{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:1.3rem;padding-block:1.3rem}
        .ph-quick-sections section+section{border-inline-start:1px solid #d9e7e3;padding-inline-start:1.3rem}
        .ph-quick-section-title{font-size:.8rem;line-height:1.4;font-weight:650;color:#176b65;margin-bottom:.55rem}
        .ph-quick-section-title--safety{color:#8a6033}
        .ph-quick-section-copy{font-size:.86rem;line-height:1.65;color:#3b554e;white-space:pre-line;overflow-wrap:anywhere;margin:0}
        .ph-quick-footer{border-top:1px solid #d9e7e3;padding-top:1rem;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:.85rem}
        .ph-quick-caution{font-size:.75rem;line-height:1.45;color:#526b64;flex:1;min-width:12rem}
        .ph-quick-actions{display:flex;align-items:center;justify-content:flex-end;flex-wrap:wrap;gap:.5rem}
        .ph-quick-actions a,.ph-quick-actions button{min-height:44px;padding:.6rem .75rem;display:inline-flex;align-items:center;justify-content:center;gap:.4rem;font-size:.8rem;line-height:1.35;font-weight:620;border-radius:9px;text-align:center;border:1px solid #b7d6cd;color:#176b65;background:rgba(255,255,255,.65)}
        .ph-quick-actions a{background:#0f766e;border-color:#0f766e;color:#fff}.ph-quick-actions a:hover{background:#115e59}.ph-quick-actions button:hover{background:#edf7f3}
        @media(max-width:639px){
            .med-card{width:300px;min-height:280px;padding:1rem}
            .ph-quick-heading{gap:.6rem;flex-wrap:wrap}
            .ph-quick-identity{flex-basis:100%;padding-inline-end:0}
            .ph-quick-controls{margin-inline-start:auto}
            .ph-quick-art{width:48px;height:48px}
            .ph-quick-sections{grid-template-columns:1fr;gap:1rem}
            .ph-quick-sections section+section{border-inline-start:0;border-top:1px solid #d9e7e3;padding-inline-start:0;padding-top:1rem}
            .ph-quick-actions{width:100%}
            .ph-quick-actions button,.ph-quick-actions a{flex:1}
        }

        /* ── Reveal Animation ── */
        .reveal {
            opacity: 1;
            transform: none;
        }

        .reveal.reveal-pending {
            opacity: 0;
            transform: translateY(20px);
            transition: opacity 0.6s ease, transform 0.6s cubic-bezier(.22, 1, .36, 1);
        }

        .reveal.reveal-pending.visible {
            opacity: 1;
            transform: translateY(0);
        }

        @media (prefers-reduced-motion: reduce) {

            .doc-inquiry-card,
            .med-card,
            .dossier-binder-sheet,
            .reveal {
                transition: none !important;
                transform: none !important;
            }

        }
    </style>
@endpush

@section('content')

    @include('partials.catalog-source-toast', ['hasCatalogResults' => $featured->isNotEmpty()])

    {{-- ══════════════════════ HERO SECTION ══════════════════════ --}}
    @include('partials.hero-medicheck-id')

    <div class="ph-home-content">
    <script>
        // During the existing boot window, visually masked content is not
        // keyboard-focusable. No new delay; preserve SSR if scripting is disabled.
        (() => {
            const page = document.currentScript.parentElement, root = document.documentElement;
            if (!root.hasAttribute('data-home-booting') || !('inert' in page) || !window.MutationObserver) return;
            page.inert = true;
            const observer = new MutationObserver(() => {
                if (!root.hasAttribute('data-home-booting')) { page.inert = false; observer.disconnect(); }
            });
            observer.observe(root, {attributes:true,attributeFilter:['data-home-booting']});
        })();
    </script>
    @include('partials.medicore-architecture-art')

    {{-- ══════════════════════ CLINICAL INQUIRIES OVERVIEW (RANDOMIZED & SEVERITY TRIAGED) ══════════════════════ --}}
    @php
        $caseUiLabels = json_decode(file_get_contents(resource_path('clinical-case-ui-localized.json')), true);
        $caseUiLocale = array_key_exists(app()->getLocale(), $caseUiLabels) ? app()->getLocale() : 'en';
        $caseUi = $caseUiLabels[$caseUiLocale];
    @endphp
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20" id="section-conditions" data-case-locale="{{ $caseUiLocale }}">

        <div class="ph-section-heading text-center reveal" data-delay="0">
            <div class="ph-section-kicker"
                data-case-static="badge">
                {{ $caseUi[0] }}
            </div>
            <h2 class="ph-section-title max-w-2xl mx-auto"
                data-case-static="heading">
                {{ $caseUi[1] }}
            </h2>
            <p class="ph-section-deck max-w-xl mx-auto"
                data-case-static="description">
                {{ $caseUi[2] }}
            </p>
        </div>

        @php
            $allClinicalTopics = [
                // ACUTE TRIAGE
                [
                    'severity_label' => 'Acute Triage',
                    'badge_color' => '#dc2626',
                    'badge_bg' => '#fef2f2',
                    'specialty' => 'Tropical Medicine',
                    'title' => 'Dengue Viral Infection',
                    'symptom' => 'Abrupt onset of high fever, retro-orbital eye pain, severe myalgia, arthralgia, and petechial rash.',
                    'query' => 'I have sudden high fever, retro-orbital eye pain, joint ache, and small red spots on skin'
                ],
                [
                    'severity_label' => 'Acute Triage',
                    'badge_color' => '#dc2626',
                    'badge_bg' => '#fef2f2',
                    'specialty' => 'Infectious Disease',
                    'title' => 'Enteric Fever (Typhoid)',
                    'symptom' => 'Step-ladder fever pattern exceeding 5 days with abdominal distension, coated tongue, and severe malaise.',
                    'query' => 'I have persistent step-ladder fever for over five days with severe abdominal cramps and fatigue'
                ],
                [
                    'severity_label' => 'Acute Triage',
                    'badge_color' => '#dc2626',
                    'badge_bg' => '#fef2f2',
                    'specialty' => 'Pulmonology',
                    'title' => 'Bronchial Asthma Attack',
                    'symptom' => 'Expiratory wheezing, paroxysmal nocturnal dyspnea, and progressive chest tightness exacerbated by cold exposure.',
                    'query' => 'I have recurrent wheezing, chest tightness, and shortness of breath triggered by cold air'
                ],
                [
                    'severity_label' => 'Acute Triage',
                    'badge_color' => '#dc2626',
                    'badge_bg' => '#fef2f2',
                    'specialty' => 'Neurology',
                    'title' => 'Severe Migraine with Aura',
                    'symptom' => 'Unilateral pulsating headache of severe intensity accompanied by photophobia, visual disturbances, and nausea.',
                    'query' => 'I have a pulsating headache on one side of my head with nausea and light sensitivity'
                ],
                [
                    'severity_label' => 'Acute Triage',
                    'badge_color' => '#dc2626',
                    'badge_bg' => '#fef2f2',
                    'specialty' => 'Rheumatology',
                    'title' => 'Acute Gouty Arthritis Flare',
                    'symptom' => 'Sudden nocturnal onset of severe joint erythema, swelling, and extreme tenderness at first metatarsophalangeal joint.',
                    'query' => 'Sudden severe throbbing pain, heat, and swelling in my big toe joint that started during the night'
                ],
                [
                    'severity_label' => 'Acute Triage',
                    'badge_color' => '#dc2626',
                    'badge_bg' => '#fef2f2',
                    'specialty' => 'Gastroenterology',
                    'title' => 'Acute Infectious Gastroenteritis',
                    'symptom' => 'Frequent watery bowel movements, nausea, hyperactive bowel sounds, and low-grade dehydration signs.',
                    'query' => 'Frequent watery diarrhea, nausea, low-grade fever, and stomach cramps since yesterday'
                ],

                // MODERATE EVALUATION
                [
                    'severity_label' => 'Moderate Eval',
                    'badge_color' => '#d97706',
                    'badge_bg' => '#fffbeb',
                    'specialty' => 'Cardiovascular',
                    'title' => 'Hypertension & Morning Cephalea',
                    'symptom' => 'Elevated blood pressure readings with occipital morning headache, dizziness upon standing, and neck stiffness.',
                    'query' => 'I have elevated blood pressure readings accompanied by frequent morning headaches and neck stiffness'
                ],
                [
                    'severity_label' => 'Moderate Eval',
                    'badge_color' => '#d97706',
                    'badge_bg' => '#fffbeb',
                    'specialty' => 'Endocrinology',
                    'title' => 'Type 2 Diabetes & Hyperglycemia',
                    'symptom' => 'Polydipsia, polyuria, unexplained fatigue, and persistent fasting blood glucose above 126 mg/dL.',
                    'query' => 'I am experiencing high blood sugar readings, increased thirst, and frequent urination'
                ],
                [
                    'severity_label' => 'Moderate Eval',
                    'badge_color' => '#d97706',
                    'badge_bg' => '#fffbeb',
                    'specialty' => 'Nephrology & Urology',
                    'title' => 'Acute Urinary Tract Infection',
                    'symptom' => 'Dysuria, urinary urgency, increased frequency, suprapubic discomfort, and turbid urine output.',
                    'query' => 'I experience painful burning urination, cloudy urine, and frequent urge to urinate'
                ],
                [
                    'severity_label' => 'Moderate Eval',
                    'badge_color' => '#d97706',
                    'badge_bg' => '#fffbeb',
                    'specialty' => 'Hematology',
                    'title' => 'Iron Deficiency Anemia',
                    'symptom' => 'Chronic generalized weakness, conjunctival pallor, exertional palpitation, and impaired concentration.',
                    'query' => 'I have severe ongoing fatigue, pale conjunctiva, dizziness upon standing, and cold extremities'
                ],
                [
                    'severity_label' => 'Moderate Eval',
                    'badge_color' => '#d97706',
                    'badge_bg' => '#fffbeb',
                    'specialty' => 'Endocrinology',
                    'title' => 'Hypothyroidism Syndrome',
                    'symptom' => 'Unexplained weight gain, cold intolerance, constipation, lethargy, and dry skin texture.',
                    'query' => 'I have unexplained weight gain, chronic fatigue, cold sensitivity, and dry skin'
                ],
                [
                    'severity_label' => 'Moderate Eval',
                    'badge_color' => '#d97706',
                    'badge_bg' => '#fffbeb',
                    'specialty' => 'Neurology',
                    'title' => 'Peripheral Neuropathic Paresthesia',
                    'symptom' => 'Bilateral burning or tingling sensation in feet, reduced vibration perception, and stocking distribution numbness.',
                    'query' => 'Tingling, burning sensations and pins-and-needles numbness in both of my feet'
                ],

                // ROUTINE CARE
                [
                    'severity_label' => 'Routine Care',
                    'badge_color' => '#059669',
                    'badge_bg' => '#ecfdf5',
                    'specialty' => 'Gastroenterology',
                    'title' => 'Gastroesophageal Reflux (GERD)',
                    'symptom' => 'Postprandial retrosternal burning pain, mild acid regurgitation, and epigastric fullness after meals.',
                    'query' => 'I feel a burning sensation in my chest and throat after meals with acid regurgitation'
                ],
                [
                    'severity_label' => 'Routine Care',
                    'badge_color' => '#059669',
                    'badge_bg' => '#ecfdf5',
                    'specialty' => 'Psychiatry',
                    'title' => 'Generalized Anxiety Symptoms',
                    'symptom' => 'Restlessness, mild somatic tension, difficulty relaxing, and occasional autonomic arousal.',
                    'query' => 'I feel persistent restlessness, muscle tension, racing thoughts, and rapid heart rate'
                ],
                [
                    'severity_label' => 'Routine Care',
                    'badge_color' => '#059669',
                    'badge_bg' => '#ecfdf5',
                    'specialty' => 'Musculoskeletal',
                    'title' => 'Mechanical Lumbar Strain',
                    'symptom' => 'Localized lower back stiffness and muscle tenderness exacerbated by prolonged sitting or bending.',
                    'query' => 'I have localized lower back stiffness that sharpens when bending forward or lifting objects'
                ],
                [
                    'severity_label' => 'Routine Care',
                    'badge_color' => '#059669',
                    'badge_bg' => '#ecfdf5',
                    'specialty' => 'Dermatology',
                    'title' => 'Atopic Dermatitis & Eczema',
                    'symptom' => 'Pruritic dry skin patches and localized erythema predominantly in flexural creases.',
                    'query' => 'I have intensely itchy, dry, and red inflamed skin patches in the creases of my elbows and knees'
                ],
                [
                    'severity_label' => 'Routine Care',
                    'badge_color' => '#059669',
                    'badge_bg' => '#ecfdf5',
                    'specialty' => 'Otolaryngology',
                    'title' => 'Allergic Rhinitis & Sinonasal Congestion',
                    'symptom' => 'Clear watery rhinorrhea, paroxysmal sneezing, nasal mucosal itching, and morning congestion.',
                    'query' => 'Frequent sneezing fits, clear runny nose, and itchy watery eyes in the morning'
                ],
                [
                    'severity_label' => 'Routine Care',
                    'badge_color' => '#059669',
                    'badge_bg' => '#ecfdf5',
                    'specialty' => 'Sleep Medicine',
                    'title' => 'Sleep Initiation Insomnia',
                    'symptom' => 'Difficulty initiating sleep exceeding 30 minutes, unrefreshing rest, and daytime lethargy.',
                    'query' => 'Trouble falling asleep at night with racing thoughts and daytime grogginess'
                ],
            ];

            $localizedCasePath = resource_path('clinical-cases-localized.json');
            $localizedCaseData = is_file($localizedCasePath)
                ? (json_decode(file_get_contents($localizedCasePath), true) ?: []) : [];
            $clinicalCaseData = collect($allClinicalTopics)->mapWithKeys(function ($topic) use ($localizedCaseData) {
                return [$topic['title'] => ['en' => $topic] + ($localizedCaseData[$topic['title']] ?? [])];
            })->all();

            // Randomize topics on each load to keep content fresh and dynamic
            $displayedTopics = collect($allClinicalTopics)->shuffle()->take(12);
        @endphp

        {{-- Illustrative clinical reference sheets; preserve the original query and all scenario fields. --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 doc-case-grid reveal" data-delay="100">
            @foreach($displayedTopics as $topic)
                @php
                    $caseLevel = match($topic['severity_label']) {
                        'Acute Triage' => 'acute',
                        'Moderate Eval' => 'evaluation',
                        default => 'routine',
                    };
                    $caseLevelLabel = $caseUi[match($caseLevel) {
                        'acute' => 6,
                        'evaluation' => 7,
                        default => 8,
                    }];
                    $caseLocalized = $clinicalCaseData[$topic['title']][$caseUiLocale] ?? $topic;
                    $caseContentLang = isset($clinicalCaseData[$topic['title']][$caseUiLocale]) ? $caseUiLocale : 'en';
                @endphp
                <button type="button" data-case-key="{{ $topic['title'] }}" data-case-level="{{ $caseLevel }}"
                    onclick="pharmasisSelectCase(this)" class="doc-inquiry-card"
                    aria-label="{{ $caseUi[10] . $caseLocalized['title'] . '. ' . $caseLevelLabel }}"
                    aria-describedby="case-symptom-{{ $loop->index }}">
                    <div class="doc-case-paper">
                        <span class="doc-case-fold" aria-hidden="true"></span>
                    <div class="doc-case-meta">
                        <span class="doc-case-specialty" data-case-field="specialty" lang="{{ $caseContentLang }}">{{ $caseLocalized['specialty'] }}</span>
                        <span class="doc-case-severity" data-case-severity-indicator title="{{ $caseLevelLabel }}" aria-hidden="true"></span>
                        <span class="sr-only" data-case-field="severity_label" lang="{{ $caseUiLocale }}">{{ $caseLevelLabel }}</span>
                    </div>
                    <h3 class="doc-case-title" data-case-field="title" lang="{{ $caseContentLang }}">{{ $caseLocalized['title'] }}</h3>
                    <p class="doc-case-symptom" id="case-symptom-{{ $loop->index }}" data-case-field="symptom" lang="{{ $caseContentLang }}">{{ $caseLocalized['symptom'] }}</p>
                    </div>
                </button>
            @endforeach
        </div>

        <p class="text-center text-xs text-slate-600 mt-8 reveal" data-delay="200" data-case-static="disclaimer">
            {{ $caseUi[9] }}
        </p>

    </section>

    {{-- ══════════════════════ CONTINUOUS MEDICINE CATALOG CAROUSEL ══════════════════════ --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20" id="section-medicines" x-data="pharmasisMedicineCatalog()">

        {{-- Header --}}
        <div class="ph-section-heading flex flex-col sm:flex-row sm:items-end justify-between gap-4 reveal" data-delay="0">
            <div>
                <p class="ph-section-kicker" data-i18n="med_repo_badge">Medicine references</p>
                <h2 class="ph-section-title">
                    <span data-i18n="med_repo_title_1">Explore the medicine</span>
                    <span class="ph-section-accent" data-i18n="med_repo_title_2">reference directory</span>
                </h2>
                <p class="ph-section-deck max-w-lg" data-i18n="med_repo_desc">
                    Choose a medicine to review its reference information or open the full monograph.
                </p>
            </div>

            <div class="relative flex items-center gap-2.5 sm:gap-3 flex-wrap">
                @if($featured->isNotEmpty())
                <span class="ph-med-autoscroll-note text-xs text-slate-600" data-i18n="med_repo_autoscroll">Auto-scrolling · Hover to pause</span>
                <button type="button" class="ph-med-carousel-control" @click="carouselPaused = !carouselPaused"
                    :aria-pressed="carouselPaused" :aria-label="carouselControlLabel" :title="carouselControlLabel">
                    <svg x-show="!carouselPaused" aria-hidden="true" viewBox="0 0 16 16" fill="none"><path d="M5 3v10M11 3v10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    <svg x-show="carouselPaused" x-cloak aria-hidden="true" viewBox="0 0 16 16" fill="none"><path d="M5 3l8 5-8 5V3Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                </button>
                @endif
                <a href="{{ route('drugs.search') }}"
                    class="px-4 sm:px-5 py-2 rounded-full text-xs font-semibold bg-teal-700 hover:bg-teal-800 text-white shadow-sm inline-flex items-center gap-1.5 transition-colors">
                    <span data-i18n="med_repo_browse_btn">Browse Full Directory</span>
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                </a>
            </div>
        </div>

        @include('partials.catalog-source-status', ['hasCatalogResults' => $featured->isNotEmpty()])

        @if($featured->isNotEmpty())
        {{-- Infinite Smooth Auto-Scroll Track (Glassmorphism Cards) --}}
        <div class="med-marquee-container reveal" data-delay="100" tabindex="0" role="region" data-i18n-aria="med_repo_badge" aria-label="Medicine reference directory">
            <div class="med-marquee-track" :class="{ 'is-paused': carouselPaused }">
                @foreach([false, true] as $duplicate)
                <div class="med-marquee-group" @if($duplicate) data-duplicate aria-hidden="true" @endif>
                @foreach($featured as $drug)
                    @php
                        $isDto = $drug instanceof \App\DTOs\DrugDTO;
                        $name = $drug->name ?? 'Unknown Medicine';
                        $generic = $drug->generic_name ?? '';
                        $drugClass = $drug->drug_class ?? 'Therapeutic Agent';
                        $rawUses = \App\Services\MedicineReferenceDisplay::text($drug->uses ?? null);
                        $usesText = $rawUses ?? 'Clinical monograph details available upon inspection.';
                        $sideEffects = \App\Services\MedicineReferenceDisplay::text($drug->side_effects ?? null);
                        $href = $isDto ? route('drugs.show_fda', $drug->slug ?? Str::slug($name)) : route('drugs.show', $drug->id);

                        $drugJson = [
                            'id' => $drug->id ?? null,
                            'name' => $name,
                            'generic' => $generic,
                            'class' => $drugClass,
                            'uses' => $usesText,
                            'side_effects' => $sideEffects,
                            'url' => $href,
                            'is_fda' => !empty($drug->is_fda),
                            'translated' => !empty($drug->translated)
                        ];
                    @endphp

                    <article class="med-card">
                        <div class="med-card__identity">
                            <div class="min-w-0">
                                <p class="med-card__class line-clamp-2" title="{{ $drugClass }}">{{ $drugClass }}</p>
                                <h3 class="med-card__name line-clamp-2" title="{{ $name }}"><a href="{{ $href }}" @if($duplicate) tabindex="-1" @endif>{{ $name }}</a></h3>
                                <p class="med-card__generic line-clamp-2" title="{{ $generic ?: 'Standard Formulation' }}">{{ $generic ?: 'Standard Formulation' }}</p>
                            </div>
                            <svg class="med-card__art" viewBox="0 0 84 84" aria-hidden="true" focusable="false"><use href="#mc-art-catalog"/></svg>
                        </div>
                        <p class="med-card__excerpt">{{ Str::limit($usesText, 180) }}</p>
                        <div class="med-card__actions">
                            <button @click="openDetailModal({{ json_encode($drugJson) }}, $event)" type="button" @if($duplicate) tabindex="-1" @endif data-i18n-title="med_repo_quick_info">
                                <span data-i18n="med_repo_quick_info">Quick Info</span>
                            </button>
                            <a href="{{ $href }}" @if($duplicate) tabindex="-1" @endif>
                                <span data-i18n="med_repo_monograph">Monograph</span>
                                <svg aria-hidden="true" viewBox="0 0 20 20" fill="none"><path d="M4 10h12m-5-5 5 5-5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                            </a>
                        </div>
                    </article>
                @endforeach
                </div>
                @endforeach
            </div>
        </div>

        @endif

        {{-- Quick View Modal (Alpine) — AI Humanized + In-Modal Language Switcher --}}
        <dialog x-ref="quickModalDialog" class="ph-quick-dialog" data-quick-state="closed"
            aria-labelledby="ph-quick-medicine-title" aria-modal="true"
            @click.self="closeDetailModal()" @cancel.prevent="handleQuickEscape()"
            @keydown.escape.stop.prevent="handleQuickEscape()">

            <div class="ph-quick-panel bg-white/95 backdrop-blur-xl rounded-2xl sm:rounded-3xl max-w-2xl lg:max-w-3xl w-full max-h-[88vh] overflow-y-auto p-5 sm:p-6 shadow-2xl border border-white/90 relative">
                <template x-if="humanizedDrug">
                    <div class="flex flex-col">
                        <header class="ph-quick-heading">
                            <div class="ph-quick-identity">
                                <svg class="ph-quick-art" viewBox="0 0 84 84" aria-hidden="true" focusable="false"><use href="#mc-art-catalog"/></svg>
                                <div class="min-w-0">
                                    <p class="ph-quick-class" x-text="humanizedDrug.displayClass || humanizedDrug.class"></p>
                                    <h3 id="ph-quick-medicine-title" class="ph-quick-title" x-text="humanizedDrug.name"></h3>
                                    <p class="ph-quick-generic" x-text="humanizedDrug.displayGeneric || (humanizedDrug.generic ? 'Generic: ' + humanizedDrug.generic : 'Standard Formulation')"></p>
                                </div>
                            </div>

                            <div class="ph-quick-controls">
                                {{-- In-Modal Context Language Switcher --}}
                                <div class="relative" @click.outside="contextLangOpen = false">
                                    <button type="button" @click="contextLangOpen = !contextLangOpen"
                                        class="ph-quick-control" :aria-expanded="contextLangOpen" data-i18n-aria="med_repo_context_lang" aria-label="Context language">
                                        <svg class="w-3 h-3 text-teal-700 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
                                        </svg>
                                        <span class="uppercase font-mono tracking-wider font-bold" x-text="contextLang.toUpperCase()"></span>
                                        <svg class="w-2.5 h-2.5 text-teal-500 transition-transform duration-200" :class="{ 'rotate-180': contextLangOpen }" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <div x-show="contextLangOpen" x-cloak
                                        x-transition:enter="transition ease-out duration-150"
                                        x-transition:enter-start="opacity-0 translate-y-1 scale-95"
                                        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                                        x-transition:leave="transition ease-in duration-100"
                                        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                                        x-transition:leave-end="opacity-0 translate-y-1 scale-95"
                                        class="absolute right-0 top-full mt-1.5 w-44 rounded-xl p-1 z-50 shadow-xl border border-slate-200/80 max-h-56 overflow-y-auto"
                                        style="background: rgba(255,255,255,0.98); backdrop-filter: blur(16px);">
                                        <template x-for="lang in availableLangs" :key="lang.code">
                                            <button type="button" @click="switchContextLang(lang.code)"
                                                class="w-full flex items-center gap-2 px-2 py-1.5 rounded-lg text-xs transition-colors"
                                                :class="contextLang === lang.code ? 'bg-teal-50 text-teal-800 font-bold' : 'hover:bg-slate-50 text-slate-700 font-medium'">
                                                <span class="w-5 text-center text-[9px] font-bold font-mono uppercase bg-slate-100 text-slate-600 border border-slate-200 rounded px-0.5" x-text="lang.code"></span>
                                                <span class="truncate" x-text="lang.native"></span>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                {{-- Close Button --}}
                                <button type="button" data-quick-close @click="closeDetailModal()"
                                    class="ph-quick-control"
                                    data-i18n-aria="pricing_compare_close" aria-label="Close modal">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        </header>

                        <p x-show="humanizedDrug.sourceTextNotLocalized" class="text-xs text-slate-600 mt-2" x-text="window.PharmasisI18n?.translations[contextLang]?.med_repo_original_language || 'Medical reference text is displayed in its original language.'"></p>
                        <div class="ph-quick-sections">
                            <section>
                                <h4 class="ph-quick-section-title" data-i18n="med_repo_indications">Therapeutic Indications</h4>
                                <p class="ph-quick-section-copy" x-text="humanizedDrug.displayUses || humanizedDrug.uses"></p>
                            </section>
                            <section>
                                <h4 class="ph-quick-section-title ph-quick-section-title--safety" data-i18n="med_repo_adverse">Adverse Effects &amp; Precautions</h4>
                                <p class="ph-quick-section-copy" x-text="humanizedDrug.displaySideEffects || humanizedDrug.side_effects || 'Consult a healthcare professional regarding potential adverse reactions.'"></p>
                            </section>
                        </div>
                        <footer class="ph-quick-footer">
                            <p class="ph-quick-caution" data-i18n="med_repo_reference_only">Reference excerpt · not clinically verified</p>
                            <div class="ph-quick-actions">
                                <button
                                    @click="closeDetailModal(() => pharmasisFillCondition('Provide comprehensive clinical details for ' + humanizedDrug.name + ' (' + (humanizedDrug.generic || '') + ')'))"
                                    type="button" data-i18n="med_repo_analyze_btn">
                                    Analyze with MediCheck
                                </button>
                                <a :href="humanizedDrug.url">
                                    <span data-i18n="med_repo_open_monograph">Full Monograph</span>
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                    </svg>
                                </a>
                            </div>
                        </footer>
                    </div>
                </template>
            </div>
        </dialog>

    </section>

    {{-- MediCore architecture uses a reviewed illustrative catalog, not treatment instructions. --}}
    @php
        $architecturePath = resource_path('medicore-architecture-localized.json');
        $architectureData = is_file($architecturePath)
            ? (json_decode(file_get_contents($architecturePath), true) ?: []) : [];
        $architecturePreviewModes = array_intersect_key(
            $architectureData[app()->getLocale()] ?? [],
            array_flip(['medi_facts','medi_check','medi_combo'])
        );
        $architecturePreviewMode = reset($architecturePreviewModes) ?: null;
        $architecturePreviewStage = $architecturePreviewMode['stages'][0] ?? null;
    @endphp

    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20 overflow-hidden" id="section-how" x-data="medicoreArchitecture()">
        <style>
            #section-how .mc-workflow { max-width: 1050px; margin-inline: auto; }
            #section-how .mc-workflow-skeleton { display: none; }
            html[data-home-booting] #section-how .mc-workflow:not(.mc-workflow-skeleton) { display:none!important; }
            html[data-home-booting] #section-how .mc-workflow-skeleton { display:block; }
            #section-how .mc-workflow-skeleton .mc-sk-copy {
                color:transparent;
                background:linear-gradient(transparent 15%,#dfecea 15%,#dfecea 75%,transparent 75%);
                border-radius:3px;
                -webkit-box-decoration-break:clone;
                box-decoration-break:clone;
            }
            #section-how .mc-workflow-skeleton .mc-node {
                background:linear-gradient(145deg,#e9f1ef,#dce9e6);border-radius:18px;box-shadow:inset 0 1px 1px #fff;color:transparent;
            }
            #section-how .mc-workflow-skeleton .mc-track { stroke:#dfebe9; }
            #section-how .mc-workflow-skeleton li::marker { color:#dfecea; }
            @media(prefers-reduced-motion:no-preference) {
                html[data-home-input-mode]:not([data-home-booting]) #section-how .mc-workflow:not(.mc-workflow-skeleton) {
                    animation:mc-home-intake-reveal 140ms ease-out;
                }
            }
            #section-how .mc-toolbar { display: flex; align-items: center; justify-content: center; position:relative; gap: 16px; padding-block: 0 18px; border-bottom: 1px solid #dbe5e5; }
            #section-how .mc-mode-switch { display: flex; align-items: center; flex-wrap: wrap; gap: 16px 28px; }
            #section-how .mc-mode { display: inline-flex; align-items: center; gap: 8px; padding: 8px 0; position: relative; color: #64748b; font-size: 13px; font-weight: 600; text-align: start; }
            #section-how .mc-mode::after { position: absolute; content: ""; height: 2px; inset-inline: 0; bottom: 0; background: transparent; border-radius: 2px; }
            #section-how .mc-mode.is-current { color: #0f766e; }
            #section-how .mc-mode.is-current::after { background: #0f766e; }
            #section-how .mc-flow-controls { display: inline-flex; align-items: center; justify-content: center; min-width:44px; min-height:44px; padding:10px; color:#145e59; border:1px solid #c9dfd9; border-radius:12px; background:rgba(255,255,255,.52); box-shadow:inset 0 1px 0 #fff; flex-shrink:0; }
            #section-how .mc-flow-controls:hover { background:#e9f6f2; color:#0f766e; }
            #section-how .mc-flow-controls svg { width:18px;height:18px; }
            /* Auto-advance is optional; keep a usable keyboard/AT pause control
               without a permanent decorative button on the right. */
            #section-how .mc-flow-controls:not(:focus-visible){position:absolute;width:1px;height:1px;min-width:0;min-height:0;padding:0;clip-path:inset(50%);overflow:hidden;white-space:nowrap;border:0;box-shadow:none}
            #section-how .mc-flow-controls:focus-visible{position:absolute;inset-inline-end:0;top:0;z-index:2;outline:2px solid #0f766e;outline-offset:3px}
            #section-how button:focus-visible { outline: 2px solid #0f766e; outline-offset: 5px; border-radius: 4px; }
            #section-how .mc-canvas { position: relative; height: 320px; isolation: isolate; margin-block: 12px 4px; }
            #section-how .mc-orbit { pointer-events: none; position: absolute; inset: 0; width: 100%; height: 100%; overflow: visible; }
            #section-how .mc-orbit-mobile { display: none; }
            #section-how .mc-track { fill: none; stroke: #b8ceca; stroke-width: 1.7; vector-effect: non-scaling-stroke; stroke-linecap: round; }
            #section-how .mc-track.is-passed { stroke: #448e82; stroke-width: 2; }
            #section-how .mc-track-progress { fill:none;stroke:#0f766e;stroke-width:2.5;stroke-linecap:round;vector-effect:non-scaling-stroke;stroke-dasharray:1;stroke-dashoffset:1; }
            #section-how .mc-step { position: absolute; inset-inline-start: var(--x); top: var(--y); transform: translate(-50%, -43px); width: 23%; display: flex; flex-direction: column; align-items: center; gap: 12px; text-align: center; color: #475569; background: transparent; z-index: 1; }
            [dir=rtl] #section-how .mc-step { transform: translate(50%, -43px); }
            [dir=rtl] #section-how .mc-orbit { transform: scaleX(-1); }
            #section-how .mc-step:nth-of-type(1) { --x: 12.5%; --y: 25%; }
            #section-how .mc-step:nth-of-type(2) { --x: 37.5%; --y: 60%; }
            #section-how .mc-step:nth-of-type(3) { --x: 62.5%; --y: 25%; }
            #section-how .mc-step:nth-of-type(4) { --x: 87.5%; --y: 60%; }
            #section-how .mc-node { width:86px; height:86px; display:grid; place-items:center; flex-shrink:0; transition: transform .25s ease, filter .25s ease; }
            #section-how .mc-art { width:100%; height:100%; overflow:visible; filter:drop-shadow(0 5px 4px rgba(25,84,81,.14)); }
            #section-how .mc-stage-title { font-size:14px; line-height:1.35; font-weight:600; overflow-wrap:anywhere; max-width:100%; background:transparent; padding:3px 6px; }
            #section-how .mc-step.is-active .mc-node { transform:translateY(-3px) scale(1.09); filter:saturate(1.15); }
            #section-how .mc-step.is-active .mc-stage-title { color:#0f766e; font-weight:700; }
            #section-how .mc-step:hover .mc-node { transform:translateY(-3px) scale(1.05); }
            #section-how .mc-step.is-active:hover .mc-node { transform:translateY(-3px) scale(1.09); }
            #section-how .mc-step.is-passed .mc-stage-title { color:#315e58; }
            #section-how .mc-details { padding-block: 24px 6px; border-top: 1px solid #dbe5e5; }
            #section-how .mc-detail-grid { display: grid; grid-template-columns: minmax(0, .85fr) minmax(0, 1.15fr); gap: 24px 42px; }
            #section-how .mc-detail-heading { display: flex; align-items: start; gap: 12px; }
            #section-how .mc-detail-heading .mc-node { width:48px; height:48px; }
            #section-how .mc-details h4 { color: #134e4a; font-weight: 600; font-size: 13px; }
            #section-how .mc-detail-caption { color: #64748b; font-size: 11px; font-weight: 600; margin-bottom: 6px; }
            #section-how .mc-output { padding-block: 12px; border-top: 1px solid #dbe5e5; }
            #section-how .mc-output:first-of-type { border-top: 0; padding-top: 0; }
            #section-how .mc-output ul { list-style: disc; padding-inline-start: 18px; color: #52616b; }
            @media (max-width: 639px) {
                #section-how .mc-toolbar { flex-wrap: wrap; gap: 8px; }
                #section-how .mc-mode-switch { gap: 12px 18px; }
                #section-how .mc-mode { font-size: 12px; }
                #section-how .mc-canvas { height: 510px; margin-block: 20px 0; }
                #section-how .mc-orbit-desktop { display: none; }
                #section-how .mc-orbit-mobile { display: block; }
                #section-how .mc-step { width: 48%; transform:translate(-50%,-34px);gap:6px; }
                [dir=rtl] #section-how .mc-step { transform:translate(50%,-34px); }
                #section-how .mc-step .mc-node { width:68px;height:68px; }
                #section-how .mc-stage-title { font-size:12px; }
                #section-how .mc-step:nth-of-type(1) { --x: 27%; --y: 8%; }
                #section-how .mc-step:nth-of-type(2) { --x: 73%; --y: 31%; }
                #section-how .mc-step:nth-of-type(3) { --x: 27%; --y: 54%; }
                #section-how .mc-step:nth-of-type(4) { --x: 73%; --y: 77%; }
                #section-how .mc-detail-grid { grid-template-columns: 1fr; gap: 20px; }
            }
            @media (prefers-reduced-motion: reduce) {
                #section-how .mc-track { animation: none; }
                #section-how .mc-node { transition: none; }
                #section-how .mc-step .mc-node { transform:none!important; }
                #section-how .mc-track-progress { visibility:hidden; }
            }
        </style>

        <header class="ph-section-heading text-center">
            <p class="ph-section-kicker" x-text="labels[0]">MediCore Architecture</p>
            <h2 class="ph-section-title max-w-3xl mx-auto"><span x-text="labels[1].split('MediCore')[0]"></span><span class="ph-section-accent">MediCore</span><span x-text="labels[1].split('MediCore')[1] || ''"> Clinical Architecture</span></h2>
            <p class="ph-section-deck max-w-2xl mx-auto" x-text="labels[2]">Three layers illustrate how Pharmasis organizes references and pre-consultation information. Examples are not clinical validation.</p>
        </header>

        {{-- Workflow controls and diagram are hydrated on the client; reserve the
             real default mode geometry from the server's illustrative catalog. --}}
        @if($architecturePreviewMode && $architecturePreviewStage)
            <div class="mc-workflow mc-workflow-skeleton" aria-hidden="true">
                <div class="mc-toolbar">
                    <div class="mc-mode-switch">
                        @foreach($architecturePreviewModes as $modeKey=>$mode)
                            <span class="mc-mode"><span class="mc-sk-copy">{{ ['medi_facts'=>'MediFacts','medi_check'=>'MediCheck','medi_combo'=>'MediCombo'][$modeKey] }}</span></span>
                        @endforeach
                    </div>
                </div>
                <div class="mc-canvas">
                    <svg class="mc-orbit mc-orbit-desktop" viewBox="0 0 1000 320" preserveAspectRatio="none">
                        <path class="mc-track" d="M125 80 C240 80 260 192 375 192 M375 192 C490 192 510 80 625 80 M625 80 C740 80 760 192 875 192"/>
                    </svg>
                    <svg class="mc-orbit mc-orbit-mobile" viewBox="0 0 400 510" preserveAspectRatio="none">
                        <path class="mc-track" d="M108 40.8 C190 40.8 210 158.1 292 158.1 M292 158.1 C210 158.1 190 275.4 108 275.4 M108 275.4 C190 275.4 210 392.7 292 392.7"/>
                    </svg>
                    @foreach($architecturePreviewMode['stages'] ?? [] as $stage)
                        <span class="mc-step"><span class="mc-node"></span><span class="mc-stage-title"><span class="mc-sk-copy">{{ $stage['title'] ?? '' }}</span></span></span>
                    @endforeach
                </div>
                <div class="mc-details">
                    <div class="mc-detail-grid">
                        <div class="min-w-0">
                            <p class="mc-detail-caption"><span class="mc-sk-copy">{{ $architecturePreviewMode['title'] ?? '' }}</span></p>
                            <p class="text-sm font-medium text-slate-800 leading-relaxed mb-4"><span class="mc-sk-copy">{{ $architecturePreviewMode['summary'] ?? '' }}</span></p>
                            <div class="mc-detail-heading mb-5">
                                <span class="mc-node flex-shrink-0"></span>
                                <div class="min-w-0">
                                    <h4><span class="mc-sk-copy">{{ $architecturePreviewStage['title'] ?? '' }}</span></h4>
                                    <p class="mt-1 text-sm text-slate-600 leading-relaxed"><span class="mc-sk-copy">{{ $architecturePreviewStage['desc'] ?? '' }}</span></p>
                                </div>
                            </div>
                            <p class="mc-detail-caption"><span class="mc-sk-copy">Sample query</span></p>
                            <p class="text-sm text-slate-600 leading-relaxed"><span class="mc-sk-copy">{{ $architecturePreviewMode['sampleInput'] ?? '' }}</span></p>
                        </div>
                        <div class="min-w-0">
                            <p class="mc-detail-caption"><span class="mc-sk-copy">Illustrative output</span></p>
                            @foreach($architecturePreviewMode['outputs'] ?? [] as $output)
                                <div class="mc-output">
                                    <p class="text-[11px] font-semibold text-teal-800"><span class="mc-sk-copy">{{ $output['role'] ?? '' }}</span></p>
                                    <h4 class="mt-1"><span class="mc-sk-copy">{{ $output['title'] ?? '' }}</span></h4>
                                    <p class="mt-1 text-xs leading-relaxed text-slate-600"><span class="mc-sk-copy">{{ $output['summary'] ?? '' }}</span></p>
                                    <ul class="mt-2 space-y-1 text-xs leading-relaxed">
                                        @foreach($output['points'] ?? [] as $point)
                                            <li><span class="mc-sk-copy">{{ $point }}</span></li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>
        @endif
        <p x-show="!modes.length" class="text-sm text-slate-600 text-center" x-text="labels[4]"></p>
        <div class="mc-workflow" x-show="modes.length" x-cloak
            @focusin="setKeyboardFocus($event.target.matches(':focus-visible'))" @focusout="if (!$el.contains($event.relatedTarget)) setKeyboardFocus(false)">
            <div class="mc-toolbar">
                <div class="mc-mode-switch" role="group" :aria-label="labels[3]">
                    <template x-for="(mode, mIdx) in modes" :key="mode.id">
                        <button type="button" class="mc-mode" :class="{ 'is-current': activeMode === mIdx }"
                            @click="choose(mIdx, 0)" :aria-pressed="activeMode === mIdx">
                            <span x-text="({medi_facts:'MediFacts',medi_check:'MediCheck',medi_combo:'MediCombo'})[mode.id]"></span>
                        </button>
                    </template>
                </div>
                <button type="button" class="mc-flow-controls" @click="togglePlay()"
                    :aria-label="playing ? labels[5] : labels[6]" :title="playing ? labels[5] : labels[6]">
                    <svg x-show="playing" aria-hidden="true" width="14" height="14" viewBox="0 0 16 16" fill="none"><path d="M5 3v10M11 3v10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>
                    <svg x-show="!playing" aria-hidden="true" width="14" height="14" viewBox="0 0 16 16" fill="none"><path d="M5 3l8 5-8 5V3Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/></svg>
                </button>
            </div>
            <div class="mc-canvas" :class="{ 'is-paused': !isPlaying }" :aria-label="active?.title">
                <svg class="mc-orbit mc-orbit-desktop" viewBox="0 0 1000 320" preserveAspectRatio="none" aria-hidden="true">
                    <path class="mc-track" :class="{ 'is-passed': activeStage > 0 }" d="M125 80 C240 80 260 192 375 192"/>
                    <path class="mc-track" :class="{ 'is-passed': activeStage > 1 }" d="M375 192 C490 192 510 80 625 80"/>
                    <path class="mc-track" :class="{ 'is-passed': activeStage > 2 }" d="M625 80 C740 80 760 192 875 192"/>
                    <path class="mc-track-progress" x-show="activeStage === 0" pathLength="1" :style="{strokeDashoffset: 1-progress}" d="M125 80 C240 80 260 192 375 192"/>
                    <path class="mc-track-progress" x-show="activeStage === 1" pathLength="1" :style="{strokeDashoffset: 1-progress}" d="M375 192 C490 192 510 80 625 80"/>
                    <path class="mc-track-progress" x-show="activeStage === 2" pathLength="1" :style="{strokeDashoffset: 1-progress}" d="M625 80 C740 80 760 192 875 192"/>
                </svg>
                <svg class="mc-orbit mc-orbit-mobile" viewBox="0 0 400 510" preserveAspectRatio="none" aria-hidden="true">
                    <path class="mc-track" :class="{ 'is-passed': activeStage > 0 }" d="M108 40.8 C190 40.8 210 158.1 292 158.1"/>
                    <path class="mc-track" :class="{ 'is-passed': activeStage > 1 }" d="M292 158.1 C210 158.1 190 275.4 108 275.4"/>
                    <path class="mc-track" :class="{ 'is-passed': activeStage > 2 }" d="M108 275.4 C190 275.4 210 392.7 292 392.7"/>
                    <path class="mc-track-progress" x-show="activeStage === 0" pathLength="1" :style="{strokeDashoffset: 1-progress}" d="M108 40.8 C190 40.8 210 158.1 292 158.1"/>
                    <path class="mc-track-progress" x-show="activeStage === 1" pathLength="1" :style="{strokeDashoffset: 1-progress}" d="M292 158.1 C210 158.1 190 275.4 108 275.4"/>
                    <path class="mc-track-progress" x-show="activeStage === 2" pathLength="1" :style="{strokeDashoffset: 1-progress}" d="M108 275.4 C190 275.4 210 392.7 292 392.7"/>
                </svg>
                <template x-for="(stage, sIdx) in (active?.stages || [])" :key="active.id + ':' + stage.num">
                    <button type="button" class="mc-step" @click="choose(activeMode, sIdx)"
                        :class="{ 'is-active': activeStage === sIdx, 'is-passed': sIdx < activeStage }"
                        :aria-pressed="activeStage === sIdx" :aria-label="active.title + ': ' + stage.title">
                        <span class="mc-node" aria-hidden="true"><svg class="mc-art" viewBox="0 0 84 84" aria-hidden="true" focusable="false"><use :href="'#mc-art-' + artworkFor(active.id, sIdx)"/></svg></span>
                        <span class="mc-stage-title" x-text="stage.title"></span>
                    </button>
                </template>
            </div>

            <div class="mc-details" aria-live="off">
                <div class="mc-detail-grid">
                    <div class="min-w-0">
                        <p class="mc-detail-caption" x-text="active?.title"></p>
                        <p class="text-sm font-medium text-slate-800 leading-relaxed mb-4" x-text="active?.summary"></p>
                        <div class="mc-detail-heading mb-5">
                            <span class="mc-node flex-shrink-0" aria-hidden="true"><svg class="mc-art" viewBox="0 0 84 84" aria-hidden="true" focusable="false"><use :href="'#mc-art-' + artworkFor(active?.id, activeStage)"/></svg></span>
                            <div class="min-w-0">
                                <h4 x-text="currentStage?.title"></h4>
                                <p class="mt-1 text-sm text-slate-600 leading-relaxed" x-text="currentStage?.desc"></p>
                            </div>
                        </div>
                        <p class="mc-detail-caption" x-text="labels[7]"></p>
                        <p class="text-sm text-slate-600 leading-relaxed" x-text="active?.sampleInput"></p>
                    </div>
                    <div class="min-w-0">
                        <p class="mc-detail-caption" x-text="labels[8]"></p>
                        <template x-for="(out, oIdx) in (active?.outputs || [])" :key="oIdx">
                            <div class="mc-output">
                                <p class="text-[11px] font-semibold text-teal-800" x-text="out.role"></p>
                                <h4 class="mt-1" x-text="out.title"></h4>
                                <p class="mt-1 text-xs leading-relaxed text-slate-600" x-text="out.summary"></p>
                                <ul class="mt-2 space-y-1 text-xs leading-relaxed">
                                    <template x-for="(point, pIdx) in out.points" :key="pIdx">
                                        <li x-text="point"></li>
                                    </template>
                                </ul>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ══════════════════════ CORE MISSION & VALUES (UNIFIED SINGLE GLASS PANEL) ══════════════════════ --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20" id="section-goals">

        <div class="relative rounded-3xl overflow-hidden p-6 sm:p-10 lg:p-14 border border-white/90 reveal" data-delay="0"
            style="background: rgba(255, 255, 255, 0.75); backdrop-filter: blur(28px); -webkit-backdrop-filter: blur(28px); box-shadow: 0 24px 60px rgba(15, 118, 110, 0.08), 0 1px 0 rgba(255, 255, 255, 1) inset;">

            {{-- Subtle ambient glow --}}
            <div class="absolute -top-24 -right-24 w-96 h-96 bg-teal-500/10 rounded-full blur-3xl pointer-events-none">
            </div>
            <div class="absolute -bottom-24 -left-24 w-80 h-80 bg-emerald-500/10 rounded-full blur-3xl pointer-events-none">
            </div>

            <div class="relative z-10">
                {{-- Top Header & Overview --}}
                <div class="ph-section-heading max-w-3xl">
                    <div class="ph-section-kicker"
                        data-i18n="mission_badge">
                        Clinical Integrity
                    </div>
                    <h2 class="ph-section-title"
                        data-i18n="mission_title">
                        Our approach to clinical integrity
                    </h2>
                    <p class="ph-section-deck" data-i18n="mission_desc">
                        Pharmasis helps people prepare for healthcare consultations and explore medicine references. Our focus is clear information, traceable sources and responsible use of AI. Clinical decisions remain with qualified healthcare professionals.
                    </p>
                </div>

                {{-- 3 Key Pillars (Simple, clean typography layout - no nested cards) --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8 pt-6 sm:pt-8 border-t border-slate-200/80">
                    <div>
                        <span
                            class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-teal-700 block mb-1.5 sm:mb-2">01</span>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 mb-1.5" data-i18n="pillar_1_title">Traceable
                            Reference Sources</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-3" data-i18n="pillar_1_desc">
                            Approximately 16,000 historical WebMD entries and 67,000 OpenFDA label records form a collection of about 83,000 raw reference entries. Deduplication, licensing and pharmacist review are pending.
                        </p>
                    </div>

                    <div>
                        <span
                            class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-teal-700 block mb-1.5 sm:mb-2">02</span>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 mb-1.5" data-i18n="pillar_2_title">
                            Rule-Based Safety Triage</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed" data-i18n="pillar_2_desc">
                            Draft urgency screening designed to surface warning signs before AI synthesis; pending formal clinician review.
                        </p>
                    </div>

                    <div>
                        <span
                            class="text-[10px] sm:text-xs font-bold uppercase tracking-wider text-teal-700 block mb-1.5 sm:mb-2">03</span>
                        <h3 class="text-base sm:text-lg font-bold text-slate-900 mb-1.5" data-i18n="pillar_3_title">
                            Dual-Format Syntheses</h3>
                        <p class="text-xs sm:text-sm text-slate-600 leading-relaxed" data-i18n="pillar_3_desc">
                            Produces easy-to-understand explanations for patients and concise summaries for physicians.
                        </p>
                    </div>
                </div>

                {{-- Clean Metrics Bar (honest, non-fabricated scope & status) --}}
                <div
                    class="grid grid-cols-2 sm:grid-cols-4 gap-4 sm:gap-6 pt-6 sm:pt-8 mt-6 sm:mt-8 border-t border-slate-200/60">
                    <div>
                        <span class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900">~83,000</span>
                        <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5 sm:mt-1" data-i18n="metric_1_label">Raw
                            Reference Entries</p>
                        <p class="text-[9px] text-slate-400 mt-0.5" data-i18n="metric_1_note">Historical WebMD + OpenFDA (review pending)</p>
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900" data-i18n="metric_2_value">Draft</span>
                        <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5 sm:mt-1" data-i18n="metric_2_label">Triage
                            Validation Status</p>
                        <p class="text-[9px] text-slate-400 mt-0.5" data-i18n="metric_2_note">Clinician review required</p>
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900">EN / ID</span>
                        <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5 sm:mt-1" data-i18n="metric_3_label">Tested
                            Core Languages</p>
                        <p class="text-[9px] text-slate-400 mt-0.5" data-i18n="metric_3_note">Pre-consultation support</p>
                    </div>
                    <div>
                        <span class="text-xl sm:text-2xl md:text-3xl font-bold text-slate-900" data-i18n="metric_4_value">Pilot</span>
                        <p class="text-[10px] sm:text-xs text-slate-500 mt-0.5 sm:mt-1" data-i18n="metric_4_label">Educational &amp; Pre-Consult</p>
                        <p class="text-[9px] text-slate-400 mt-0.5" data-i18n="metric_4_note">Not medical diagnosis</p>
                    </div>
                </div>
            </div>

        </div>

    </section>

    @include('partials.home-pricing')

    {{-- ══════════════════════ AI HISTORY MODAL ══════════════════════ --}}
    @include('partials.medicheck-history')

    {{-- ══════════════════════ CTA CALLOUT (INTERACTIVE MOUSE-TRACKING GRID) ══════════════════════ --}}
    <section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 md:py-20" id="section-cta">
        <div class="relative overflow-hidden rounded-3xl p-6 sm:p-12 md:p-16 text-center text-white"
            style="background: linear-gradient(135deg, #04181a 0%, #08383b 45%, #0f5256 80%, #156b70 100%); box-shadow: 0 24px 64px rgba(4, 24, 26, 0.35);"
            x-data="socialGrid()" @mousemove="handleMouseMove" x-ref="container">

            {{-- Interactive Grid Layer 1: Base grid --}}
            <div class="absolute inset-0 z-0 opacity-15 pointer-events-none">
                <svg class="w-full h-full text-teal-400">
                    <defs>
                        <pattern id="cta-grid-base" width="40" height="40" patternUnits="userSpaceOnUse" :x="gridOffsetX"
                            :y="gridOffsetY">
                            <path d="M 40 0 L 0 0 0 40" fill="none" stroke="currentColor" stroke-width="1" />
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#cta-grid-base)" />
                </svg>
            </div>

            {{-- Interactive Grid Layer 2: Mouse tracking spotlight --}}
            <div class="absolute inset-0 z-0 opacity-60 pointer-events-none transition-opacity duration-300"
                :style="`mask-image: radial-gradient(380px circle at ${mouseX}px ${mouseY}px, black, transparent); -webkit-mask-image: radial-gradient(380px circle at ${mouseX}px ${mouseY}px, black, transparent);`">
                <svg class="w-full h-full text-teal-200">
                    <defs>
                        <pattern id="cta-grid-active" width="40" height="40" patternUnits="userSpaceOnUse" :x="gridOffsetX"
                            :y="gridOffsetY">
                            <path d="M 40 0 L 0 0 0 40" fill="none" stroke="currentColor" stroke-width="1.5" />
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#cta-grid-active)" />
                </svg>
            </div>

            {{-- Ambient Blobs --}}
            <div class="absolute inset-0 pointer-events-none z-0">
                <div class="absolute -top-20 -right-20 w-80 h-80 rounded-full bg-teal-400/20 blur-[100px]"></div>
                <div class="absolute -bottom-20 -left-20 w-80 h-80 rounded-full bg-emerald-400/20 blur-[100px]"></div>
            </div>

            {{-- Card Content --}}
            <div class="relative z-10 max-w-3xl mx-auto reveal" data-delay="0">
                <span
                    class="ph-section-kicker"
                    data-i18n="cta_badge">
                    Direct Health Navigation
                </span>

                <h2 class="ph-section-title"
                    data-i18n="cta_title">
                    Healthcare Intelligence Platform
                </h2>

                <p class="ph-section-deck max-w-xl mx-auto"
                    data-i18n="cta_desc">
                    Search reference medicine entries, review potential drug interactions, and prepare structured pre-consultation symptom notes.
                </p>

                {{-- Single Action Button --}}
                <div class="flex items-center justify-center">
                    <a href="{{ route('home') }}#ceksehat-section"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-3 px-7 sm:px-9 py-3.5 sm:py-4 rounded-full text-xs sm:text-sm font-bold bg-white text-teal-950 hover:bg-slate-50 transition-all duration-300 shadow-[0_12px_36px_rgba(0,0,0,0.25)] hover:shadow-[0_20px_48px_rgba(0,0,0,0.35)] active:scale-95 group">
                        <span data-i18n="cta_btn">Launch MediCore Screening</span>
                        <svg class="w-4 h-4 text-teal-700 group-hover:translate-x-1 transition-transform" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
                                d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </a>
                </div>
            </div>
        </div>
    </section>
    </div>

@endsection

@push('scripts')
<script defer src="{{ asset('js/pharmasis-mobile-marquee.js') }}?v={{ filemtime(public_path('js/pharmasis-mobile-marquee.js')) }}"></script>
<script defer src="{{ asset('js/pharmasis-home-scroll.js') }}?v={{ filemtime(public_path('js/pharmasis-home-scroll.js')) }}"></script>
    @include('partials.hero-medicheck-id-scripts')
    @include('partials.facility-finder-script')

    <script>
        function pharmasisMedicineCatalog() {
            return {
                selectedDrug: null, humanizedDrug: null, contextLangOpen: false, carouselPaused: false,
                contextLang: window.PharmasisI18n?.getLanguage?.() || 'en',
                carouselLang: window.PharmasisI18n?.getLanguage?.() || 'en',
                quickEpoch: 0, quickTimer: null, quickFrame: null, quickExitCleanup: null, quickReturnFocus: null,
                quickScrollSnapshot: null, quickLanguageListener: null,
                get availableLangs() { return window.PharmasisI18n?.languages || []; },
                get carouselControlLabel() {
                    const lang = this.carouselLang;
                    const labels = workflowControls[lang] || workflowControls.en;
                    return labels[this.carouselPaused ? 1 : 0];
                },
                quickReducedMotion() { return window.matchMedia?.('(prefers-reduced-motion: reduce)').matches === true; },
                clearQuickMotion() {
                    if (this.quickTimer !== null) window.clearTimeout(this.quickTimer);
                    if (this.quickFrame !== null) window.cancelAnimationFrame(this.quickFrame);
                    this.quickExitCleanup?.();
                    this.quickExitCleanup = null;
                    this.quickTimer = null; this.quickFrame = null;
                },
                lockQuickScroll() {
                    if (this.quickScrollSnapshot) return;
                    const html = document.documentElement, body = document.body;
                    this.quickScrollSnapshot = { rootOverflow: html.style.overflowY, bodyOverflow: body.style.overflow, gutter: html.style.scrollbarGutter };
                    if (window.innerWidth > html.clientWidth) html.style.scrollbarGutter = 'stable';
                    html.style.overflowY = 'hidden'; body.style.overflow = 'hidden';
                },
                unlockQuickScroll() {
                    if (!this.quickScrollSnapshot) return;
                    const html = document.documentElement, body = document.body, before = this.quickScrollSnapshot;
                    html.style.overflowY = before.rootOverflow; body.style.overflow = before.bodyOverflow; html.style.scrollbarGutter = before.gutter;
                    this.quickScrollSnapshot = null;
                },
                openDetailModal(drug, event) {
                    const dialog = this.$refs.quickModalDialog;
                    if (!dialog) return;
                    this.clearQuickMotion();
                    const epoch = ++this.quickEpoch;
                    if (!dialog.hasAttribute('open')) this.quickReturnFocus = event?.currentTarget || document.activeElement;
                    this.contextLang = window.PharmasisI18n?.getLanguage?.() || 'en';
                    this.contextLangOpen = false;
                    this.selectedDrug = drug;
                    this.humanizedDrug = window.PharmasisI18n ? window.PharmasisI18n.humanizeDrug(drug, this.contextLang) : drug;
                    this.$nextTick(() => {
                        if (epoch !== this.quickEpoch) return;
                        this.lockQuickScroll();
                        if (!dialog.hasAttribute('open')) {
                            dialog.dataset.quickState = 'closed';
                            if (typeof dialog.showModal === 'function') dialog.showModal();
                            else { dialog.setAttribute('data-quick-fallback', ''); dialog.setAttribute('open', ''); }
                        }
                        dialog.querySelector('[data-quick-close]')?.focus({preventScroll:true});
                        if (this.quickReducedMotion()) { dialog.dataset.quickState = 'open'; return; }
                        // A painted closed state makes first opening animate; reopening
                        // mid-exit reverses the same transitions rather than jumping.
                        this.quickFrame = window.requestAnimationFrame(() => {
                            this.quickFrame = window.requestAnimationFrame(() => {
                                this.quickFrame = null;
                                if (epoch === this.quickEpoch) dialog.dataset.quickState = 'open';
                            });
                        });
                    });
                },
                handleQuickEscape() {
                    if (this.contextLangOpen) { this.contextLangOpen = false; return; }
                    this.closeDetailModal();
                },
                closeDetailModal(afterClose = null) {
                    const dialog = this.$refs.quickModalDialog;
                    if (!dialog || !dialog.hasAttribute('open') || dialog.dataset.quickState === 'closing') return;
                    this.clearQuickMotion();
                    const epoch = ++this.quickEpoch;
                    this.contextLangOpen = false;
                    dialog.dataset.quickState = 'closing';
                    const finish = () => {
                        if (epoch !== this.quickEpoch) return;
                        this.clearQuickMotion();
                        if (typeof dialog.close === 'function' && !dialog.hasAttribute('data-quick-fallback')) dialog.close();
                        else { dialog.removeAttribute('open'); dialog.removeAttribute('data-quick-fallback'); }
                        dialog.dataset.quickState = 'closed';
                        this.unlockQuickScroll();
                        const opener = this.quickReturnFocus;
                        this.quickReturnFocus = null;
                        opener?.focus({preventScroll:true});
                        if (typeof afterClose === 'function') afterClose();
                    };
                    if (this.quickReducedMotion()) { finish(); return; }
                    const panel = dialog.querySelector('.ph-quick-panel');
                    const onEnd = event => {
                        if (event.target === panel && event.propertyName === 'transform') finish();
                    };
                    panel?.addEventListener('transitionend', onEnd);
                    this.quickExitCleanup = () => panel?.removeEventListener('transitionend', onEnd);
                    // Start the 280ms exit timeline before its watchdog; normally
                    // transitionend closes the dialog exactly when the panel finishes.
                    void panel?.offsetWidth;
                    this.quickTimer = window.setTimeout(finish, 310);
                },
                switchContextLang(code) {
                    this.contextLang = code; this.contextLangOpen = false;
                    if (this.selectedDrug && window.PharmasisI18n) this.humanizedDrug = window.PharmasisI18n.humanizeDrug(this.selectedDrug, code);
                },
                init() {
                    this.quickLanguageListener = e => {
                        this.contextLang = e.detail.lang;
                        this.carouselLang = e.detail.lang;
                        if (this.selectedDrug && window.PharmasisI18n) this.humanizedDrug = window.PharmasisI18n.humanizeDrug(this.selectedDrug, e.detail.lang);
                    };
                    window.addEventListener('pharmasis:languageChanged', this.quickLanguageListener);
                },
                destroy() {
                    ++this.quickEpoch; this.clearQuickMotion(); this.unlockQuickScroll();
                    if (this.quickLanguageListener) window.removeEventListener('pharmasis:languageChanged', this.quickLanguageListener);
                },
            };
        }

        const architectureCatalog = {!! \Illuminate\Support\Js::from($architectureData) !!};
        const architectureLabels = {
            en: ['MediCore Architecture','MediCore Clinical Architecture','Three layers illustrate how Pharmasis organizes references and pre-consultation information. Examples are not clinical validation.','Workflow','Illustrative workflow is not available in this language yet.'],
            id: ['Arsitektur MediCore','Arsitektur Klinis MediCore','Tiga lapisan menggambarkan cara Pharmasis menata referensi dan informasi pra-konsultasi. Contoh ini bukan validasi klinis.','Alur kerja','Alur kerja ilustratif belum tersedia dalam bahasa ini.'],
            ja: ['MediCore アーキテクチャ','MediCore 臨床アーキテクチャ','3つの層は参考資料と診察前の情報を整理する仕組みの例です。臨床検証ではありません。','処理フロー','この言語の例はまだ利用できません。'],
            es: ['Arquitectura MediCore','Arquitectura clínica de MediCore','Tres capas ilustran cómo Pharmasis organiza referencias e información previa a la consulta. Los ejemplos no constituyen validación clínica.','Flujo de trabajo','El flujo ilustrativo aún no está disponible en este idioma.'],
            zh: ['MediCore 架构','MediCore 临床架构','三个层级展示 Pharmasis 如何组织参考资料和就诊前信息。示例不代表临床验证。','工作流程','此语言的示例流程暂不可用。'],
            ar: ['بنية MediCore','البنية السريرية لـ MediCore','توضح ثلاث طبقات كيفية تنظيم Pharmasis للمراجع ومعلومات ما قبل الاستشارة. الأمثلة ليست تحققًا سريريًا.','سير العمل','سير العمل التوضيحي غير متاح بهذه اللغة بعد.'],
            fr: ['Architecture MediCore','Architecture clinique de MediCore','Trois couches illustrent la façon dont Pharmasis organise les références et les données préalables à la consultation. Ces exemples ne constituent pas une validation clinique.','Parcours','Le parcours illustratif n’est pas encore disponible dans cette langue.'],
            de: ['MediCore-Architektur','Klinische MediCore-Architektur','Drei Ebenen veranschaulichen, wie Pharmasis Referenzen und Informationen vor einer Konsultation organisiert. Die Beispiele sind keine klinische Validierung.','Ablauf','Der illustrative Ablauf ist in dieser Sprache noch nicht verfügbar.'],
            ko: ['MediCore 아키텍처','MediCore 임상 아키텍처','세 단계는 Pharmasis가 참고 자료와 상담 전 정보를 정리하는 방법을 보여 줍니다. 예시는 임상 검증이 아닙니다.','작업 흐름','이 언어의 예시 흐름은 아직 제공되지 않습니다.'],
            pt: ['Arquitetura MediCore','Arquitetura clínica do MediCore','Três camadas ilustram como a Pharmasis organiza referências e informações pré-consulta. Os exemplos não constituem validação clínica.','Fluxo de trabalho','O fluxo ilustrativo ainda não está disponível neste idioma.'],
            ru: ['Архитектура MediCore','Клиническая архитектура MediCore','Три уровня показывают, как Pharmasis организует справочные материалы и сведения перед консультацией. Примеры не являются клинической валидацией.','Рабочий процесс','Иллюстративный процесс пока недоступен на этом языке.'],
        };

        const workflowControls = {
            en: ['Pause animation','Play animation','Sample query','Illustrative output'],
            id: ['Jeda animasi','Putar animasi','Contoh pertanyaan','Luaran ilustratif'],
            ja: ['アニメーションを一時停止','アニメーションを再生','入力例','出力例'],
            es: ['Pausar animación','Reproducir animación','Consulta de ejemplo','Resultado ilustrativo'],
            zh: ['暂停动画','播放动画','示例问题','示例输出'],
            ar: ['إيقاف الحركة مؤقتًا','تشغيل الحركة','سؤال نموذجي','مخرجات توضيحية'],
            fr: ['Mettre en pause','Reprendre l’animation','Exemple de question','Résultat illustratif'],
            de: ['Animation pausieren','Animation abspielen','Beispielanfrage','Beispielergebnis'],
            ko: ['애니메이션 일시 정지','애니메이션 재생','질문 예시','출력 예시'],
            pt: ['Pausar animação','Reproduzir animação','Consulta de exemplo','Resultado ilustrativo'],
            ru: ['Приостановить анимацию','Запустить анимацию','Пример запроса','Пример результата'],
        };
        function medicoreArchitecture() {
            return {
                activeMode: 0, activeStage: 0, modes: [], lang: 'en',
                playing: false, focused: false, visible: true, observer: null,
                clockId: null, lastFrame: null, elapsed: 0, duration: 4000, progress: 0, completed: false,
                languageListener: null, visibilityListener: null, motionPreference: null, motionListener: null,
                get labels() {
                    return [...(architectureLabels[this.lang] || architectureLabels.en), ...(workflowControls[this.lang] || workflowControls.en)];
                },
                get isPlaying() { return this.playing && !this.focused && !this.motionPreference?.matches; },
                get active() { return this.modes[this.activeMode]; },
                get currentStage() { return this.active?.stages?.[this.activeStage]; },
                artworkFor(mode, stage) {
                    const illustrations = {
                        medi_facts: ['request', 'search', 'evidence', 'info'],
                        medi_check: ['notes', 'questions', 'findings', 'consult'],
                        medi_combo: ['med-notes', 'search', 'compare', 'report'],
                    };
                    return illustrations[mode]?.[stage] || 'sheet';
                },
                updateModes() {
                    this.lang = window.PharmasisI18n?.getLanguage() || 'en';
                    const catalog = architectureCatalog[this.lang] || {};
                    this.modes = ['medi_facts','medi_check','medi_combo'].filter(key => catalog[key]).map(key => ({id: key, ...catalog[key]}));
                    if (this.activeMode >= this.modes.length) this.activeMode = 0;
                    if (this.activeStage >= (this.active?.stages?.length || 0)) this.activeStage = 0;
                },
                choose(mode, stage) {
                    if (!this.modes[mode]?.stages?.[stage]) return;
                    this.activeMode = mode;
                    this.activeStage = stage;
                    this.resetProgress(3000);
                },
                stopClock() {
                    if (this.clockId !== null) window.cancelAnimationFrame(this.clockId);
                    this.clockId = null;
                    this.lastFrame = null;
                },
                syncClock() {
                    if (!this.isPlaying || !this.visible || document.hidden || !this.modes.length) {
                        this.stopClock();
                        return;
                    }
                    if (this.clockId === null) this.clockId = window.requestAnimationFrame(now => this.tick(now));
                },
                resetProgress(duration = 4000) {
                    this.stopClock();
                    this.duration = duration;
                    this.elapsed = 0;
                    this.progress = 0;
                    this.completed = false;
                    this.syncClock();
                },
                tick(now) {
                    this.clockId = null;
                    if (!this.isPlaying || !this.visible || document.hidden || !this.modes.length) {
                        this.stopClock();
                        return;
                    }
                    if (this.completed) {
                        this.advance();
                        this.duration = 4000;
                        this.elapsed = 0;
                        this.progress = 0;
                        this.completed = false;
                        this.lastFrame = now;
                    } else {
                        const dt = this.lastFrame === null ? 0 : Math.max(0, now - this.lastFrame);
                        this.lastFrame = now;
                        this.elapsed = Math.min(this.duration, this.elapsed + dt);
                        this.progress = this.elapsed / this.duration;
                        // Paint one fully filled frame before advancing exactly once.
                        this.completed = this.progress >= 1;
                    }
                    this.syncClock();
                },
                setKeyboardFocus(focused) {
                    this.focused = focused;
                    this.syncClock();
                },
                advance() {
                    if (!this.modes.length || !this.active?.stages?.length) return;
                    if (this.activeStage + 1 < this.active.stages.length) {
                        this.activeStage += 1;
                    } else {
                        this.activeMode = (this.activeMode + 1) % this.modes.length;
                        this.activeStage = 0;
                    }
                },
                togglePlay() { this.playing = !this.playing; this.syncClock(); },
                init() {
                    this.updateModes();
                    this.motionPreference = window.matchMedia?.('(prefers-reduced-motion: reduce)');
                    this.playing = !this.motionPreference?.matches;
                    this.motionListener = event => { if (event.matches) this.playing = false; this.syncClock(); };
                    this.motionPreference?.addEventListener?.('change', this.motionListener);
                    this.languageListener = () => this.updateModes();
                    window.addEventListener('pharmasis:languageChanged', this.languageListener);
                    if (window.IntersectionObserver) {
                        this.observer = new IntersectionObserver(entries => {
                            this.visible = entries.some(entry => entry.isIntersecting);
                            this.syncClock();
                        });
                        this.visible = false;
                        this.observer.observe(this.$el);
                    }
                    this.visibilityListener = () => this.syncClock();
                    document.addEventListener('visibilitychange', this.visibilityListener);
                    this.syncClock();
                },
                destroy() {
                    this.stopClock();
                    if (this.visibilityListener) document.removeEventListener('visibilitychange', this.visibilityListener);
                    this.observer?.disconnect();
                    if (this.languageListener) window.removeEventListener('pharmasis:languageChanged', this.languageListener);
                    if (this.motionListener) this.motionPreference?.removeEventListener?.('change', this.motionListener);
                },
            };
        }
        const clinicalCases = {!! \Illuminate\Support\Js::from($clinicalCaseData) !!};
        const caseLabels = {!! \Illuminate\Support\Js::from($caseUiLabels) !!};
        function clinicalCaseLocale() {
            const lang = window.PharmasisI18n?.getLanguage?.() ||
                document.getElementById('section-conditions')?.dataset.caseLocale ||
                document.documentElement?.getAttribute('data-ssr-locale') || 'en';
            return caseLabels[lang] ? lang : 'en';
        }
        const caseStaticFields = ['badge','heading','description','file','intake','action','acute','moderate','routine','disclaimer','aria'];
        function localizedClinicalCase(card) {
            const lang = clinicalCaseLocale();
            const variants = clinicalCases[card.dataset.caseKey];
            return {lang, variant: variants?.[lang] || variants?.en, base: variants?.en, contentLang: variants?.[lang] ? lang : 'en'};
        }
        function renderClinicalCases() {
            const lang = clinicalCaseLocale();
            const labels = caseLabels[lang] || caseLabels.en;
            document.querySelectorAll('[data-case-static]').forEach(el => {
                const i = caseStaticFields.indexOf(el.dataset.caseStatic);
                if (i >= 0) el.textContent = labels[i];
            });
            document.querySelectorAll('[data-case-key]').forEach(card => {
                const {variant, base, contentLang} = localizedClinicalCase(card);
                if (!variant || !base) return;
                const severity = ({'Acute Triage': 6,'Moderate Eval': 7,'Routine Care': 8})[base.severity_label];
                card.querySelectorAll('[data-case-field]').forEach(el => {
                    const field = el.dataset.caseField;
                    el.textContent = field === 'severity_label' ? labels[severity] : (variant[field] || base[field] || '');
                    el.lang = field === 'severity_label' ? lang : contentLang;
                });
                const severityLabel = labels[severity] || base.severity_label;
                card.querySelector('[data-case-severity-indicator]')?.setAttribute('title', severityLabel);
                card.setAttribute('aria-label', labels[10] + variant.title + '. ' + severityLabel);
            });
            const section = document.getElementById('section-conditions');
            if (section) section.dataset.caseLocale = lang;
        }
        function pharmasisSelectCase(card) {
            const {variant} = localizedClinicalCase(card);
            if (variant?.query) pharmasisFillCondition(variant.query);
        }
        window.addEventListener('pharmasis:languageChanged', renderClinicalCases);
        renderClinicalCases();
        document.addEventListener('DOMContentLoaded', renderClinicalCases);

        // ── Pre-fill symptom text and scroll smoothly ──
        function pharmasisFillCondition(query) {
            const section = document.getElementById('ceksehat-section');
            if (section) {
                section.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }

            setTimeout(() => {
                const root = document.getElementById('ceksehat-root');
                if (root && root._x_dataStack) {
                    const data = root._x_dataStack[0];
                    if (data) {
                        data.symptoms = query;
                        data.activeTab = 'text';
                        const ta = root.querySelector('[x-ref="symptomTextarea"]') || root.querySelector('textarea');
                        if (ta) {
                            ta.focus();
                            ta.value = query;
                        }
                    }
                }
                const textareas = document.querySelectorAll('textarea[placeholder*="symptom"], textarea[placeholder*="Describe"], textarea[placeholder*="Keluhan"]');
                textareas.forEach(ta => {
                    ta.value = query;
                    ta.dispatchEvent(new Event('input', { bubbles: true }));
                    ta.focus();
                });
            }, 500);
        }

        // ── Reveal on scroll observer ──
        (function initReveal() {
            if (!('IntersectionObserver' in window) || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const els = document.querySelectorAll('.reveal');
            const io = new IntersectionObserver((entries) => {
                entries.forEach(e => {
                    if (e.isIntersecting) {
                        const delay = parseInt(e.target.dataset.delay || 0);
                        setTimeout(() => e.target.classList.add('visible'), delay);
                        io.unobserve(e.target);
                    }
                });
            }, { threshold: 0.1 });
            els.forEach(el => {
                // Below-hero sections now use the shared boot reveal; a second
                // scroll-triggered hidden state would erase their preload and
                // can flash blank when a user refreshes deep down the page.
                if (el.closest('.ph-home-content')) return;
                // Never blank content that's already visible on the first paint.
                if (el.getBoundingClientRect().top > window.innerHeight) {
                    el.classList.add('reveal-pending');
                    io.observe(el);
                }
            });
        })();
    </script>
@endpush