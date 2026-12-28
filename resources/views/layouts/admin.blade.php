<!DOCTYPE html>
@php
    $locale = app()->getLocale();
    $isRtl = in_array($locale, config('pharmasis_identity.rtl_locales', ['ar']), true);
    $items = [
        ['route'=>'admin.dashboard','key'=>'dashboard_overview','active'=>request()->routeIs('admin.dashboard'),'icon'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
        ['route'=>'admin.users.index','key'=>'account_users','active'=>request()->routeIs('admin.users.*'),'icon'=>'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2 M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8 M22 21v-2a4 4 0 0 0-3-3.87 M16 3.13a4 4 0 0 1 0 7.75'],
        ['route'=>'admin.verifications.index','key'=>'account_verification_queue','active'=>request()->routeIs('admin.verifications.*'),'icon'=>'M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z M9 12l2 2 4-4'],
        ['route'=>'admin.billing.index','label'=>__('billing.admin_nav_label'),'active'=>request()->routeIs('admin.billing.*'),'icon'=>'M3 7h18v10H3z M3 11h18 M7 15h4'],
        ['route'=>'account.settings','key'=>'dashboard_settings','active'=>request()->routeIs('account.settings'),'icon'=>'M12 15.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7Z M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06-1.41 1.41-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V20h-2v-.59a1.65 1.65 0 0 0-1-1.51 1.65 1.65 0 0 0-1.82.33l-.06.06-1.41-1.41.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H6v-2h.59a1.65 1.65 0 0 0 1.51-1 1.65 1.65 0 0 0-.33-1.82l-.06-.06 1.41-1.41.06.06a1.65 1.65 0 0 0 1.82.33 1.65 1.65 0 0 0 1-1.51V6h2v.59a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06 1.41 1.41-.06.06a1.65 1.65 0 0 0-.33 1.82 1.65 1.65 0 0 0 1.51 1H20v2h-.59a1.65 1.65 0 0 0-1.01 1Z'],
    ];
@endphp
<html lang="{{ $locale }}" dir="{{ $isRtl ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
    <meta name="robots" content="noindex,nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#edf7f6">
    <title>@yield('title', __('auth_ui.dashboard_title')) | Pharmasis</title>
    <link rel="icon" href="{{ asset('images/icon.png') }}">
    <link rel="stylesheet" href="{{ asset('css/pharmasis-auth.css') }}?v={{ filemtime(public_path('css/pharmasis-auth.css')) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Instrument+Serif&display=swap" rel="stylesheet">
    @include('partials.csrf-guard')
    @include('partials.bot-check')
    <style>
        :root { --admin-ink:#16332d; --admin-muted:#536e67; --admin-primary:#1f6d60; --admin-line:#dce8e3; --admin-background:#eff7f3; }
        *,*::before,*::after { box-sizing:border-box; }
        body { margin:0; font-family:Geist,Inter,system-ui,sans-serif;color:var(--admin-ink); background:#eff7f3; }
        .admin-shell { min-height:100vh;position:relative;isolation:isolate;
            background:linear-gradient(180deg,#28695e 0px,#37816f 155px,#7db49d 300px,#dcece2 489px,#eff7f3 630px,#eff7f3 100%);
        }
        .admin-workspace-toolbar { max-width:1680px; margin:0 auto; padding:15px 26px 8px; display:grid;grid-template-columns:minmax(150px,1fr) auto minmax(150px,1fr); gap:12px;align-items:center;color:white; }
        .admin-brand { display:flex;align-items:center;gap:9px; min-width:0; }
        .admin-brand img {width:44px;height:44px;object-fit:contain;background:transparent;padding:0;flex:none;filter:hue-rotate(-38deg) saturate(.92) brightness(1.30)}
        .admin-brand-name { font-family:'Instrument Serif',Georgia,serif;font-size:1.8rem;line-height:1;letter-spacing:-.025em;white-space:nowrap; }
        .admin-brand-role { display:block;font-size:.68rem;margin-top:3px;color:#e4f5ed; }
        .admin-nav { display:flex;align-items:center;gap:3px;padding:4px;border:1px solid rgba(255,255,255,.24);border-radius:999px;background:rgba(250,255,252,.11);backdrop-filter:blur(10px); }
        .admin-nav-link { display:flex;align-items:center;justify-content:center;gap:7px;border-radius:999px;min-height:40px;padding:9px 14px;color:#f5fffa;font-size:.78rem;font-weight:500;text-decoration:none;transition:background .2s,color .2s;white-space:nowrap; }
        .admin-nav-link svg { width:17px;height:17px;flex-shrink:0; }
        .admin-nav-link:hover { background:rgba(255,255,255,.15); }
        .admin-nav-link[aria-current=page] { background:#fff;color:#1f6d60;font-weight:650;box-shadow:0 2px 8px rgba(13,70,52,.10); }
        .admin-toolbar-actions { display:flex;align-items:center;justify-content:flex-end;gap:12px;font-size:.74rem;min-width:0;}
        .admin-toolbar-actions .admin-name {overflow:hidden;text-overflow:ellipsis;white-space:nowrap;color:#f3fff8;max-width:155px}
        .admin-toolbar-actions button,.admin-toolbar-actions a {color:#f3fff8;white-space:nowrap;font-weight:550;}
        .admin-toolbar-actions button:hover,.admin-toolbar-actions a:hover{text-decoration:underline;}
        .admin-main { min-width:0; }
        .admin-content { width:100%;max-width:1680px;margin:0 auto;padding:10px 26px 25px;min-width:0; }
        .admin-content:not(.admin-overview-content) > div {border:1px solid rgba(255,255,255,.85);border-radius:20px;padding:24px;background:rgba(250,253,251,.91);box-shadow:0 8px 30px rgba(29,70,55,.09);}
        .admin-settings-shell {max-width:680px;margin-inline:auto;}
        .auth-input{width:100%;min-height:44px;border:1px solid #c9d8d1;background:#fff;border-radius:10px;padding:10px 13px;font-size:.9rem;line-height:1.4; color:#16332d;}
        .auth-input:focus{outline:2px solid #1f6d70;outline-offset:2px;}
        .auth-btn-primary,.auth-btn-secondary{display:inline-flex;align-items:center;justify-content:center;min-height:44px;padding:9px 14px;border-radius:9px;font-weight:600;font-size:.83rem;width:100%;background:#1f6d60;color:#fff;border:1px solid #1f6d60;}
        .auth-btn-secondary{background:#f8fcfa;color:#16332d;border-color:#c9d8d1;}
        .auth-back-link{display:inline-flex;align-items:center;justify-content:center;color:#1f6d60;font-weight:600;gap:6px;}
        .admin-table-wrap{border:1px solid #dce8e3;background:rgba(255,255,255,.88);border-radius:14px;overflow-x:auto;}
        .admin-table{width:100%;border-collapse:collapse;text-align:start;min-width:640px;font-size:.8rem;}
        .admin-table th{font-size:.72rem;font-weight:600;color:#5b746a;background:#f3f8f4;text-align:start;padding:11px 13px;white-space:nowrap;}
        .admin-table td{padding:11px 13px;border-top:1px solid #e8eeea;vertical-align:middle;}
        .admin-user-name{font-weight:600;color:#16332d;overflow-wrap:anywhere;}
        .admin-user-email{font-size:.72rem;color:#60766d;overflow-wrap:anywhere;margin-top:2px;}
        .admin-status-chip{font-size:.69rem;display:inline-flex;padding:4px 8px;border-radius:99px;font-weight:600;background:#edf5ef;color:#316b55;line-height:1.3}
        .admin-status-chip[data-status=suspended],.admin-status-chip[data-status=rejected],.admin-status-chip[data-status=revoked],.admin-status-chip[data-status=expired]{background:#fcf1e9;color:#995a39}
        .admin-status-chip[data-status=pending],.admin-status-chip[data-status=needs_information]{background:#fdf3df;color:#93713b}
        .admin-filter{display:flex;flex-wrap:wrap;gap:6px;}
        .admin-filter a{background:#fff;border:1px solid #d6e4db;border-radius:999px;padding:7px 10px;color:#526b60;font-size:.74rem;font-weight:550;}
        .admin-filter a[aria-current=page]{background:#1f6d60;color:#fff;border-color:#1f6d60;}
        .admin-mobile-nav { display:none; }
        .admin-btn { display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:9px 14px;min-height:42px;border:1px solid #c9dcda;border-radius:999px;background:#fff;color:var(--admin-ink);font-size:.8rem;font-weight:600;transition:background .18s,border-color .18s; }
        .admin-btn:hover { border-color:#7caaa7;background:#f3faf9; }
        .admin-btn:disabled { opacity:.65;cursor:wait; }
        .btn-gradient { display:inline-flex;align-items:center;justify-content:center;color:white;background:#1f6d70;border:1px solid #1f6d70;transition:background-color .18s; }
        .btn-gradient:hover { background:#195b5e; }
        .admin-panel { border:1px solid rgba(219,232,224,.95);background:rgba(255,255,255,.96);border-radius:18px;box-shadow:0 5px 20px rgba(19,70,56,.045); }
        .admin-title { font-size:clamp(1.75rem,3vw,2.4rem);font-weight:550;line-height:1.15;letter-spacing:-.04em; }
        .admin-subtitle { font-size:.87rem;color:var(--admin-muted);margin-top:.4rem;line-height:1.5; }
        .admin-overview-heading { color:#fff; margin-bottom:9px; }
        .admin-overview-heading .admin-subtitle { color:#e8f7ee; }
        .admin-live-strip { color:#f1faf4; font-size:.73rem; display:flex;flex-wrap:wrap;align-items:center;gap:6px 14px;margin-bottom:10px; }
        .admin-feature-note{margin-inline-start:auto;color:#e7f7ef}
        .admin-kpis { display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:0;background:rgba(23,82,65,.26);border:1px solid rgba(255,255,255,.26);border-radius:14px; margin-bottom:12px; }
        .admin-kpi { padding:10px 19px;min-width:0;display:flex;flex-direction:column;justify-content:space-between;gap:4px;color:#fff;border-inline-end:1px solid rgba(255,255,255,.19); }
        .admin-kpi:last-child {border-inline-end:0;}
        .admin-kpi dt { color:#e6f4ed;font-size:.77rem;line-height:1.4;min-height:1.3em; }
        .admin-kpi dd { font-size:clamp(1.65rem,2.7vw,2.1rem);line-height:1.15;font-weight:550;letter-spacing:-.045em;font-variant-numeric:tabular-nums;color:#fff; }
        .admin-kpi-urgent dt {color:#fff5d9;}
        .admin-analytics-grid { display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:12px;align-items:stretch; }
        .admin-analytics-panel {padding:12px 16px;min-width:0;}
        .analytics-wide{grid-column:span 5}.analytics-narrow{grid-column:span 3}.analytics-medium{grid-column:span 4}.analytics-audit{grid-column:span 5}.analytics-recent{grid-column:span 7}
        .admin-panel-title{font-size:.93rem;font-weight:650;color:#183e35;letter-spacing:-.01em;}
        .admin-panel-subtitle{font-size:.72rem;color:#607b70;line-height:1.4;margin-top:3px}
        .admin-inline-link{font-size:.73rem;color:#1f6d60;font-weight:600;text-decoration:none}
        .admin-inline-link:hover{text-decoration:underline}
        .admin-role-ring{position:relative;width:126px;height:126px;border-radius:50%;margin:7px auto;
            background:conic-gradient(#287c69 0 var(--role-a,0%),#83c5b0 var(--role-a,0%) var(--role-b,0%),#b9c6a6 var(--role-b,0%) 100%);}
        .admin-role-ring[data-empty=true]{background:#e4ede8;}
        .admin-role-ring::before{content:"";position:absolute;inset:18px;background:white;border-radius:50%}
        .admin-role-ring-content{position:absolute;inset:22%;display:grid;place-content:center;text-align:center;line-height:1.12;gap:4px;min-width:0}.admin-role-ring-content strong{font-size:2rem;line-height:1.05;letter-spacing:-.04em;overflow-wrap:anywhere}.admin-role-ring-content span{font-size:.76rem;line-height:1.18;overflow-wrap:anywhere}
        .admin-role-dot{width:8px;height:8px;border-radius:50%;display:inline-block;flex:none;}
        .role-patient{background:#287c69}.role-clinician{background:#83c5b0}.role-super_admin{background:#b9c6a6}
        .admin-role-legend{display:grid;gap:6px;font-size:.72rem}
        .admin-role-legend>div{display:flex;align-items:center;justify-content:space-between;gap:6px}
        .admin-role-legend>div>span:first-child{display:flex;align-items:center;gap:6px;min-width:0;}
        .admin-verification-row{display:grid;grid-template-columns:minmax(0,1fr) auto;gap:4px;align-items:center;font-size:.74rem;margin-top:8px}
        .admin-verification-row .admin-role-track{grid-column:1/-1}
        .admin-verification-row[data-status=pending] .admin-role-track span{background:#b89c60}
        .admin-verification-row[data-status=needs_information] .admin-role-track span{background:#b7aa78}
        .admin-verification-row[data-status=other] .admin-role-track span{background:#9aab9c}
        .admin-outcomes{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:5px;margin-top:11px;font-size:.68rem;text-align:center;}
        .admin-outcomes>div{background:#f0f5f1;border-radius:8px;padding:4px 3px;min-width:0;overflow-wrap:anywhere}
        .admin-outcomes strong{display:block;font-size:.88rem;margin-top:2px;color:#214d40;font-weight:650;}
        .admin-event>div{display:flex;align-items:center;gap:12px;min-width:0;}
        .admin-event time{white-space:nowrap;font-size:.70rem;}
        @media(max-width:1100px) and (min-width:768px){.analytics-wide{grid-column:span 7}.analytics-narrow{grid-column:span 5}.analytics-medium{grid-column:span 5}.analytics-audit{grid-column:span 7}.analytics-recent{grid-column:span 12}}
        
        .admin-chart { display:grid;grid-template-columns:repeat(7,minmax(0,1fr));align-items:end;gap:10px;min-height:114px;border-bottom:1px solid #e3ede7; background:repeating-linear-gradient(to top,transparent 0,transparent 30px,#eef4ef 31px,#eef4ef 32px); padding:4px 0 0; }
        .admin-chart-col { display:flex;flex-direction:column;align-items:center;justify-content:flex-end;min-width:0;height:114px; }
        .admin-chart-value { font-size:.74rem;font-weight:600;color:#31695e;margin-bottom:5px;line-height:1; }
        .admin-chart-bar { min-height:2px; max-height:90px;width:clamp(12px,2.2vw,32px);border-radius:8px 8px 2px 2px;background:linear-gradient(180deg,#2c8875,#a5d4c1);transition:height .25s ease; }
        .admin-line-chart{height:114px;width:100%;display:block;border-bottom:1px solid #e3ede7;background:repeating-linear-gradient(to top,transparent 0,transparent 27px,#eef4ef 28px,#eef4ef 29px);}
        .admin-chart-labels {display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:10px;padding-top:9px;color:#637970;font-size:.69rem;text-align:center; }
        .admin-role-track { height:6px;border-radius:8px;background:#e7efeb;overflow:hidden; }
        .admin-role-track span { display:block;height:100%;border-radius:8px;background:#388b78;transition:width .25s ease; }
        .admin-event { display:flex;align-items:flex-start;justify-content:space-between;gap:8px;border-bottom:1px solid #edf2ef;padding:7px 0;font-size:.78rem; }
        .admin-event:last-child { border-bottom:0; }
        .admin-event-status { font-size:.69rem;font-weight:600;padding:3px 7px;border-radius:7px;background:#edf3f2;color:#456361;white-space:nowrap; }
        .admin-event-status[data-outcome=denied],.admin-event-status[data-outcome=failed] { color:#a04b32;background:#fcf0e8; }
        .admin-mobile-nav {display:none;}
        :is(a,button,input,select,textarea):focus-visible { outline:2px solid #1f6d70;outline-offset:3px; }
        @media(max-width:1100px){.admin-workspace-toolbar{padding:16px 22px 12px;grid-template-columns:auto 1fr auto}.admin-nav-link{padding:8px 10px;font-size:.74rem}.admin-toolbar-actions .admin-name{display:none}.admin-content{padding:12px 22px 38px;}}
        @media(max-width:767px){
            .admin-shell{background:linear-gradient(180deg,#28695e 0px,#357d69 205px,#679f88 455px,#ddece4 650px,#eff7f3 780px,#eff7f3 100%);}
            .admin-workspace-toolbar{display:flex;justify-content:space-between;gap:8px;padding:15px 16px 12px;}.admin-workspace-toolbar .admin-nav {display:none}.admin-toolbar-actions{gap:8px}.admin-toolbar-actions .admin-site-link{display:none}
            .admin-content {padding:9px 14px calc(100px + env(safe-area-inset-bottom));}.admin-content:not(.admin-overview-content)>div{padding:14px;border-radius:15px}
            .admin-mobile-nav{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));position:fixed;inset-inline:0;bottom:0;z-index:50;background:rgba(255,255,255,.97);backdrop-filter:blur(12px);padding:6px 4px calc(6px + env(safe-area-inset-bottom));border-top:1px solid var(--admin-line);box-shadow:0 -3px 20px rgba(11,31,36,.06)}
            .admin-mobile-nav .admin-nav-link{flex-direction:column;gap:3px;padding:6px 3px;justify-content:center;min-height:52px;border-radius:9px;font-size:.62rem;line-height:1.2;text-align:center;white-space:normal;overflow-wrap:anywhere;color:#55716b;}
            .admin-mobile-nav .admin-nav-link svg{width:21px;height:21px}.admin-mobile-nav .admin-nav-link[aria-current=page]{background:#e4f3ec;color:#1f6d60;}
            .admin-kpis{grid-template-columns:repeat(2,minmax(0,1fr));margin-bottom:12px;}.admin-kpi{padding:11px 13px}.admin-kpi:nth-child(2){border-inline-end:0}.admin-kpi:nth-child(-n+2){border-bottom:1px solid rgba(255,255,255,.19)}
            .admin-title{font-size:1.7rem}
            .admin-table-wrap{border:0;background:transparent;overflow:visible;border-radius:0}
            .admin-table{min-width:0;display:block}.admin-table thead{position:absolute;clip:rect(0,0,0,0);clip-path:inset(50%);width:1px;height:1px;overflow:hidden}
            .admin-table tbody,.admin-table tr{display:block}.admin-table tr{background:#fff;border:1px solid #dce8e3;border-radius:12px;margin-bottom:9px;padding:9px 11px}
            .admin-table td{display:flex;justify-content:space-between;align-items:center;gap:8px;border:none;border-bottom:1px solid #edf2ef;padding:8px 0;text-align:end;min-width:0}
            .admin-table td[data-label]::before{content:attr(data-label);font-size:.71rem;color:#60766d;text-align:start;flex:0 1 40%}
            .admin-table td:last-child{border-bottom:0}.admin-table td.admin-row-identity{display:block;text-align:start;padding-top:4px}
            .admin-table td.admin-row-identity::before{display:none}.admin-table td.admin-row-action{justify-content:flex-end}
            .admin-table td.admin-row-action::before{display:none}.admin-analytics-grid{grid-template-columns:minmax(0,1fr);gap:11px}.admin-analytics-grid>section{grid-column:auto}.admin-analytics-panel{padding:14px}.admin-event>div{display:block}.admin-kpis{background:rgba(26,85,64,.30);}.admin-chart{gap:5px}.admin-chart-labels{gap:5px;font-size:.64rem}
        }
        .admin-dense-grid .admin-analytics-panel { display:flex;flex-direction:column;min-height:0; }
        .admin-dense-grid .chart-fill { flex:1;display:flex;flex-direction:column;justify-content:center;min-height:0; }
        .admin-chart-group{width:100%;align-items:stretch;gap:0;align-self:center}
        .admin-chart-ring-center{align-items:center;justify-content:center;min-height:0}
        .admin-chart-ring-center .admin-role-ring{flex:0 0 auto}
        .admin-chart-funnel{padding-block:3px}
        .admin-priority-group{gap:7px;padding-block:4px}
        .admin-dense-grid .chart-fill{min-height:min-content}
        .admin-dense-grid .admin-role-legend{width:100%}
        .admin-dense-grid .admin-outcomes{margin-top:8px}

        .admin-dense-grid .admin-chart,.admin-dense-grid .admin-line-chart {height:100px;min-height:100px;}
        .admin-dense-grid .admin-chart-col {height:100px;}
        .admin-dense-grid .admin-chart-bar {max-height:82px;}
        .admin-gauge{width:112px;height:112px;position:relative;margin:4px auto;border-radius:50%;background:conic-gradient(#2b8873 var(--gauge-value,0%),#e4eee7 0);display:grid;place-items:center;}
        .admin-gauge::before{position:absolute;inset:14px;content:"";background:#fff;border-radius:50%}
        .admin-gauge-value{position:relative;z-index:1;font-size:1.65rem;font-weight:650;color:#245d50;font-variant-numeric:tabular-nums;}
        .admin-segment-track{height:12px;border-radius:999px;background:#e7efe9;display:flex;overflow:hidden;margin:8px 0 12px;}
        .admin-segment-track span{height:100%;display:block;transition:width .25s ease;}
        .admin-age-recent{background:#338c73}.admin-age-week{background:#87b29b}.admin-age-older{background:#b79555}
        .admin-outcome-allowed{background:#2d8970}.admin-outcome-denied{background:#c29566}.admin-outcome-failed{background:#bd7968}.admin-outcome-info{background:#adc5b4}
        .admin-signal{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 0;border-top:1px solid #e8eeea;font-size:.75rem;}
        .admin-signal:first-child{border-top:0;}
        .admin-signal strong{min-width:30px;padding:4px 8px;border-radius:8px;background:#e9f5ee;color:#2a6855;text-align:center;}
        .admin-signal strong[data-attention=true]{background:#f8efde;color:#936c32;}
        .admin-assistant-launch { background:rgba(255,255,255,.94);color:#1f6d60;font-size:.8rem;font-weight:600;display:inline-flex;align-items:center;gap:8px;min-height:40px;padding:9px 15px;border-radius:99px;box-shadow:0 2px 8px rgba(20,60,47,.1); }
        .admin-assistant-panel{position:fixed;z-index:70;top:var(--assistant-top,116px);right:var(--assistant-right,26px);width:min(500px,calc(100vw - 24px));max-height:min(700px,var(--assistant-available,calc(100dvh - 150px)));margin:0;border-radius:18px;border:1px solid #d6e5dc;padding:15px;color:#16332d;background:#fcfefa;box-shadow:0 12px 48px rgba(12,45,32,.22);overflow:auto;overscroll-behavior:contain;animation:admin-assistant-enter .18s ease-out;transform-origin:top right}
        .admin-assistant-panel[hidden]{display:none!important}
        @keyframes admin-assistant-enter{from{opacity:0;transform:translateY(-5px)}to{opacity:1;transform:translateY(0)}}
        @media(prefers-reduced-motion:reduce){.admin-assistant-panel{animation:none}}
        
        .admin-ai-identity{border:1px solid #dce8e3;border-radius:12px;background:#f0f7f3;padding:12px}
        .admin-ai-thread{display:flex;flex-direction:column;gap:9px;max-height:250px;min-height:145px;overflow:auto;padding:10px 0}
        .admin-ai-bubble{max-width:94%;white-space:pre-wrap;overflow-wrap:anywhere;border-radius:12px;padding:9px 11px;font-size:.85rem;line-height:1.5;background:#edf6ef;color:#21483c}
        .admin-ai-bubble[data-role=user]{align-self:flex-end;background:#e0f0e7}

        .admin-assistant-panel{padding:0!important;background:#fcfdfb;border-radius:18px}
        .admin-ai-header{position:sticky;top:0;z-index:2;display:flex;align-items:center;justify-content:space-between;gap:12px;padding:15px 16px;color:#173e32;background:#fcfdfb;border-radius:18px 18px 0 0;border-bottom:1px solid #e3ebe5}
        .admin-ai-brand{display:flex;align-items:center;gap:12px;min-width:0}
        .admin-ai-avatar{width:36px;height:36px;display:grid;place-items:center;flex:none;background:transparent;border:0}
        .admin-ai-avatar img{width:34px;height:34px;object-fit:contain}
        .admin-ai-header h2{font-size:1.15rem;line-height:1.2;font-weight:650;color:#173e32}
        .admin-ai-header p{font-size:.76rem;line-height:1.4;color:#5b7569;margin-top:4px}
        .admin-ai-close{display:grid;place-items:center;width:35px;height:35px;border:0;border-radius:9px;color:#426354;background:transparent;flex:none}
        .admin-ai-close:hover{background:#e6f1e9}
        .admin-ai-body{padding:15px}
        .admin-ai-identity{background:#fff;border-color:#d9e9df;border-radius:15px;padding:15px;box-shadow:0 4px 14px rgba(41,92,72,.035)}
        .admin-ai-primary{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:39px;padding:9px 15px;border:1px solid #275f50;border-radius:12px;background:#286957;color:white;font-weight:600;font-size:.78rem;transition:background .18s,transform .18s}
        .admin-ai-primary:hover{background:#1e5345;transform:translateY(-1px)}
        .admin-ai-primary:disabled{opacity:.6;transform:none;cursor:wait}
        .admin-ai-thread{min-height:150px;max-height:min(320px,39vh);gap:12px;padding:4px 0 13px}
        .admin-ai-bubble{padding:12px 14px;font-size:.94rem;line-height:1.65;background:transparent;border:0;border-radius:0;box-shadow:none;animation:admin-ai-message .2s ease-out}
        .admin-ai-bubble[data-role=assistant]{white-space:normal;line-height:1.65;padding-inline:2px}
        .admin-ai-bubble p{margin:0 0 8px}.admin-ai-bubble p:last-child{margin-bottom:0}
        .admin-ai-bubble h1,.admin-ai-bubble h2,.admin-ai-bubble h3,.admin-ai-bubble h4,.admin-ai-bubble h5,.admin-ai-bubble h6{font-size:.98rem;font-weight:700;line-height:1.4;color:#1e5746;margin:10px 0 5px}
        .admin-ai-bubble h1:first-child,.admin-ai-bubble h2:first-child,.admin-ai-bubble h3:first-child{margin-top:0}
        .admin-ai-bubble strong{font-weight:700;color:#174b3d}
        .admin-ai-bubble ul,.admin-ai-bubble ol{padding-inline-start:20px;margin:6px 0 9px;list-style:disc}
        .admin-ai-bubble ol{list-style:decimal}.admin-ai-bubble li{margin:3px 0}.admin-ai-bubble li p{margin:0}
        .admin-ai-bubble blockquote{border-inline-start:3px solid #83b69d;padding-inline-start:9px;margin:6px 0;color:#3e6858}
        .admin-ai-bubble code{font-family:ui-monospace,monospace;background:#edf5ef;border-radius:4px;padding:2px 4px;white-space:pre-wrap}
        .admin-ai-bubble pre{white-space:pre-wrap;overflow-wrap:anywhere}
        .admin-ai-bubble hr{border:0;border-top:1px solid #dce9e1;margin:10px 0}
        .admin-ai-bubble[data-role=user]{color:#214d3e;background:#e5f1e9;border-color:#d8e9df;border-radius:12px;text-align:start}
        .admin-ai-suggestions{display:flex;flex-wrap:wrap;gap:6px;margin:4px 0 12px}
        .admin-ai-suggestion{display:inline-flex;align-items:center;min-height:34px;padding:6px 10px;border:1px solid #cfe1d5;border-radius:10px;background:#f8fcf8;color:#275e4b;font-size:.79rem;text-align:start;transition:background .18s,border .18s}
        .admin-ai-suggestion:hover{background:#e8f5ec;border-color:#8ebaa5}
        .admin-ai-composer{border:1px solid #cbded3;border-radius:16px;background:#fff;padding:10px;transition:border .18s,box-shadow .18s}
        .admin-ai-composer:focus-within{border-color:#57947d;box-shadow:0 0 0 3px #dceee2}
        .admin-ai-textarea{width:100%;min-height:54px;max-height:150px;resize:vertical;display:block;background:transparent;border:0;outline:0;padding:4px;font-size:.86rem;color:#183d31;line-height:1.45}
        .admin-ai-composer-actions{display:flex;align-items:center;justify-content:space-between;gap:9px;margin-top:4px}
        .admin-ai-error{flex:1}
        .admin-ai-typing{display:flex;gap:4px;align-items:center;align-self:flex-start;padding:12px 14px;border-radius:12px;background:#e5f0e7}
        .admin-ai-typing i{width:6px;height:6px;border-radius:50%;background:#4f9178;animation:admin-ai-pulse 1.1s ease-in-out infinite}
        .admin-ai-typing i:nth-child(2){animation-delay:.15s}.admin-ai-typing i:nth-child(3){animation-delay:.3s}
        @keyframes admin-ai-pulse{0%,70%,100%{opacity:.45;transform:translateY(0)}35%{opacity:1;transform:translateY(-3px)}}
        @keyframes admin-ai-message{from{opacity:0;transform:translateY(4px)}to{opacity:1;transform:translateY(0)}}
        @media(max-width:767px){.admin-ai-header{padding:12px}.admin-ai-body{padding:12px}.admin-ai-avatar{width:40px;height:40px}.admin-ai-avatar img{width:34px;height:34px}.admin-ai-textarea{font-size:16px}.admin-ai-suggestion{min-height:38px}}
        @media(prefers-reduced-motion:reduce){.admin-ai-typing i,.admin-ai-bubble{animation:none}.admin-ai-primary,.admin-ai-suggestion{transition:none}}
        .admin-ai-error{color:#93592e;font-size:.75rem;min-height:1em}
        @media(min-width:1100px) and (min-height:710px){
            .admin-shell{display:flex;flex-direction:column;min-height:100dvh}
            .admin-workspace-toolbar{width:100%;flex:none;}
            .admin-main{flex:1;display:flex;min-height:0}
            .admin-content{flex:1;width:100%;padding-top:7px;padding-bottom:11px}
            .admin-overview-content{display:flex;flex-direction:column}
            .admin-dense-grid{flex:1;grid-template-columns:repeat(4,minmax(0,1fr));grid-template-rows:repeat(2,minmax(197px,1fr));gap:10px;}
            .admin-dense-grid>.admin-analytics-panel{grid-column:auto; padding:11px 13px;}
            .admin-dense-grid .admin-role-ring{margin:6px auto;width:138px;height:138px;}
            .admin-dense-grid .admin-role-ring::before{inset:19px;}
            .admin-dense-grid .admin-role-legend{gap:4px;font-size:.72rem}
            .admin-dense-grid .admin-verification-row{margin-top:6px;font-size:.72rem}
            .admin-dense-grid .admin-panel-subtitle{margin-top:2px;}
            .admin-overview-heading{margin-bottom:6px}.admin-subtitle{margin-top:.2rem}
            .admin-kpis{margin-bottom:10px}.admin-kpi{padding:8px 16px;}
            .admin-live-strip{margin-bottom:8px}
        }
        @media(min-width:1100px) and (max-height:790px){
            .admin-workspace-toolbar{padding-top:8px;padding-bottom:4px}
            .admin-content{padding-top:4px;padding-bottom:6px}
            .admin-overview-heading{margin-bottom:3px}
            .admin-overview-heading .admin-title{font-size:1.8rem}
            .admin-live-strip{margin-bottom:5px}
            .admin-kpis{margin-bottom:7px}
            .admin-kpi{padding:6px 12px;gap:2px}
            .admin-kpi dd{font-size:1.65rem}
            .admin-dense-grid{gap:8px;grid-template-rows:repeat(2,minmax(188px,1fr))}
            .admin-dense-grid>.admin-analytics-panel{padding:8px 10px}
            .admin-dense-grid .admin-chart,.admin-dense-grid .admin-line-chart,.admin-dense-grid .admin-chart-col{height:70px;min-height:70px}
            .admin-dense-grid .admin-chart-bar{max-height:55px}
            .admin-dense-grid .admin-role-ring{width:96px;height:96px;margin:3px auto}
            .admin-dense-grid .admin-role-ring::before{inset:13px}
            .admin-dense-grid .admin-role-ring-content strong{font-size:1.55rem}.admin-dense-grid .admin-role-ring-content span{font-size:.7rem}
            .admin-dense-grid .admin-role-legend{gap:2px}
            .admin-dense-grid .admin-verification-row{margin-top:3px;gap:2px}
            .admin-dense-grid .admin-gauge{width:76px;height:76px}
            .admin-dense-grid .admin-gauge::before{inset:10px}
            .admin-dense-grid .admin-gauge-value{font-size:1.2rem}
            .admin-dense-grid .admin-outcomes{margin-top:5px}
            .admin-dense-grid .admin-signal{padding:5px 0}
            .admin-dense-grid .mt-3{margin-top:6px}
            .admin-dense-grid .mb-3{margin-bottom:5px}
            .admin-dense-grid .mt-4{margin-top:7px}
        }

        .admin-ai-composer{background:#f8faf8;padding:8px 9px 5px;border-radius:17px}
        .admin-ai-textarea:focus,.admin-ai-textarea:focus-visible{outline:none!important;box-shadow:none!important}
        .admin-ai-textarea{min-height:38px;max-height:120px;resize:none;padding:7px 6px;font-size:.94rem}
        .admin-ai-composer-actions{gap:7px;min-height:37px;margin-top:2px}
        .admin-ai-tool{height:34px;width:34px;display:grid;place-items:center;border-radius:9px;color:#5c7368;flex:none}
        .admin-ai-tool:hover{background:#e8eee9;color:#245f4b}.admin-ai-tool:disabled{opacity:.4;cursor:not-allowed}
        .admin-ai-send{width:35px;height:35px;display:grid;place-items:center;flex:none;border-radius:50%;background:#2c715a;color:#fff;transition:background .18s,border-radius .18s,transform .18s}
        .admin-ai-send:hover{background:#205743}.admin-ai-send:active{transform:scale(.94)}
        .admin-ai-send:disabled{background:#e0e8e1;color:#8ca096;cursor:not-allowed;transform:none}
        .admin-assistant-panel[data-busy=true] .admin-ai-send{border-radius:10px}
        .admin-ai-send svg[hidden],.admin-ai-attachment[hidden]{display:none!important}
        .admin-ai-count{font-size:.65rem;color:#73847a;white-space:nowrap;margin-inline-start:auto;font-variant-numeric:tabular-nums}
        .admin-ai-local-hint{color:#718178;font-size:.64rem;line-height:1.25;min-width:0}
        .admin-ai-keyboard{font-size:.64rem;color:#788981;text-align:center;margin:7px 0 0;line-height:1.4}
        .admin-ai-attachment{max-width:100%;display:flex;align-items:center;gap:6px;border:1px solid #dce8de;border-radius:10px;background:#fff;padding:6px 8px;font-size:.74rem;color:#39614e;margin-bottom:5px}
        .admin-ai-attachment span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1}.admin-ai-attachment button{height:24px;width:24px;border-radius:6px;color:#536f61}.admin-ai-attachment button:hover{background:#e5eee7}
        .admin-ai-error:empty{display:none}.admin-ai-error:not(:empty){font-size:.67rem;margin:6px 4px}
        .admin-ai-bubble[data-role=assistant]{background:#f1f4f1;border-radius:13px 13px 13px 4px;padding:10px 12px}
        .admin-ai-bubble[data-role=user]{background:#245e4c;color:#fff;border-radius:13px 13px 4px 13px}
        @media(max-width:767px){.admin-ai-keyboard{display:none}.admin-ai-textarea{font-size:16px}.admin-ai-send,.admin-ai-tool{width:39px;height:39px}.admin-ai-local-hint{font-size:.61rem}}
        @media(prefers-reduced-motion:reduce){.admin-ai-send{transition:none}}
        .admin-ai-voice-panel{border-top:1px solid #dce8df;margin-top:6px;padding:9px 5px 3px}
        .admin-ai-voice-panel[hidden],.admin-ai-voice-panel [hidden]{display:none!important}
        .admin-ai-voice-panel p{font-size:.73rem;line-height:1.5;color:#456557}
        .admin-ai-voice-status{font-size:.72rem;color:#516f60;margin-top:5px}
        .admin-ai-voice-panel audio{width:100%;height:40px;margin-top:7px}
        .admin-ai-voice-actions{display:flex;flex-wrap:wrap;gap:6px;margin-top:8px}
        .admin-ai-voice-action{border:1px solid #cdded2;background:#fff;color:#386552;padding:7px 10px;border-radius:8px;font-size:.74rem;min-height:34px}
        .admin-ai-voice-action.primary{background:#2c715a;color:white;border-color:#2c715a}
        .admin-ai-tool[data-recording=true]{color:#b24747;background:#f8e7e5}
        .admin-ai-local-hint{flex:1}
        .admin-ai-history-bar{display:flex;align-items:center;gap:8px;color:#64776b;font-size:.69rem;margin:0 0 8px;padding-bottom:7px;border-bottom:1px solid #e5ede7;flex-wrap:wrap}
        .admin-ai-history-bar span{flex:1}
        .admin-ai-history-control{font-size:.69rem;color:#2b7059;padding:4px 6px;border-radius:6px}
        .admin-ai-history-control:hover{background:#e6f2e9}.admin-ai-history-control:disabled{opacity:.5;cursor:wait}
        @media(max-width:767px){.admin-assistant-launch{font-size:.72rem;padding:8px 11px}.admin-assistant-panel{right:12px!important;padding:12px}}
        @media(prefers-reduced-motion:reduce){.admin-nav-link,.admin-btn,.admin-role-track span,.admin-chart-bar,.btn-gradient{transition:none;}}
    </style>
    @include('partials.logout-confirmation-style')
    @stack('head')
</head>
<body>
<div class="admin-shell">
    <div class="admin-workspace-toolbar" aria-label="{{ __('auth_ui.account_admin_governance') }}">
        <a class="admin-brand" href="{{ route('admin.dashboard') }}" aria-label="Pharmasis · {{ __('auth_ui.account_admin_role') }}">
            <img src="{{ asset('images/pharmasis-emblem-share.png') }}" alt="Pharmasis">
            <span><span class="admin-brand-name">Pharmasis</span><span class="admin-brand-role" data-auth-i18n="account_admin_role">{{ __('auth_ui.account_admin_role') }}</span></span>
        </a>
        <nav class="admin-nav" aria-label="{{ __('auth_ui.account_admin_governance') }}">
            @foreach($items as $item)
                <a class="admin-nav-link" href="{{ route($item['route']) }}" @if($item['active']) aria-current="page" @endif>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}"/></svg>
                    <span @if(isset($item['key'])) data-auth-i18n="{{ $item['key']==='account_verification_queue' ? 'account_clinician_verification' : $item['key'] }}" @endif>{{ $item['label'] ?? __($item['key']==='account_verification_queue' ? 'auth_ui.account_clinician_verification' : 'auth_ui.'.$item['key']) }}</span>
                </a>
            @endforeach
        </nav>
        <div class="admin-toolbar-actions">
            <span class="admin-name">{{ auth()->user()?->name }}</span>
            <a class="admin-site-link" href="{{ route('home') }}" aria-label="{{ __('auth_ui.dashboard_open_site') }}"><svg width="18" height="18" viewBox="0 0 24 24" stroke="currentColor" fill="none" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M13 5h6v6M19 5l-9 9M19 13v5a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h5"/></svg></a>
            <form data-logout-confirm method="POST" action="{{ route('logout') }}">@csrf<button type="submit" class="py-2 px-1" data-auth-i18n="sign_out">{{ __('auth_ui.sign_out') }}</button></form>
        </div>
    </div>
    <main id="admin-main" class="admin-main"><div class="admin-content {{ request()->routeIs('admin.dashboard', 'admin.billing.*') ? 'admin-overview-content' : '' }}">@yield('content')</div></main>
    <nav class="admin-mobile-nav" aria-label="{{ __('auth_ui.account_admin_governance') }}">
        @foreach($items as $item)
            <a class="admin-nav-link" href="{{ route($item['route']) }}" @if($item['active']) aria-current="page" @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['icon'] }}"/></svg>
                <span @if(isset($item['key'])) data-auth-i18n="{{ $item['key']==='account_verification_queue' ? 'account_clinician_verification' : $item['key'] }}" @endif>{{ $item['label'] ?? __($item['key']==='account_verification_queue' ? 'auth_ui.account_clinician_verification' : 'auth_ui.'.$item['key']) }}</span>
            </a>
        @endforeach
    </nav>
</div>
@include('partials.navigation-feedback')
@if(request()->routeIs('account.settings')) @include('partials.auth-locale-script') @endif
@stack('scripts')
    @include('partials.logout-confirmation')
</body>
</html>
