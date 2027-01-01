<!doctype html>
@php
    $locale=app()->getLocale();
    $rtl=in_array($locale,config('pharmasis_identity.rtl_locales',['ar']),true);
    $clinical=$user->isVerifiedClinician();
    $dash=$clinical?'clinician.workspace':'patient.dashboard';
    $roleKey=$clinical?'account_clinician_role':'account_patient_role';
    $nav=[
        ['route'=>$dash,'label'=>__('auth_ui.dashboard_overview'),'icon'=>'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z'],
        ['route'=>'home','label'=>__('auth_ui.back_home'),'icon'=>'M3 10l9-8 9 8v10h-6v-6H9v6H3z'],
        ['route'=>'account.billing','label'=>__('billing.nav_label'),'icon'=>'M3 7h18v10H3z M3 11h18 M7 15h4'],
        ['route'=>'account.settings','label'=>__('auth_ui.dashboard_settings'),'icon'=>'M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.542-.94 3.31.827 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.542-.827 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.542.94-3.31-.827-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.542.827-3.31 2.37-2.37a1.724 1.724 0 0 0 2.572-1.065Z M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z'],
    ];
@endphp
<html lang="{{ $locale }}" dir="{{ $rtl?'rtl':'ltr' }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<meta name="csrf-token" content="{{ csrf_token() }}"><meta name="robots" content="noindex,nofollow">
<title>@yield('title') | Pharmasis</title>
<link rel="icon" href="{{ asset('images/pharmasis-emblem-share.png') }}">
<link rel="stylesheet" href="{{ asset('css/pharmasis-auth.css') }}?v={{ filemtime(public_path('css/pharmasis-auth.css')) }}">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600;700&family=Instrument+Serif&display=swap" rel="stylesheet">
@include('partials.csrf-guard')
@include('partials.bot-check')
<style>
:root{--personal-ink:#173c31;--personal-muted:#547267;--personal-green:#276c57;--personal-line:#dce8df;--personal-bg:#f1f7f1}
*,*::before,*::after{box-sizing:border-box}
body{margin:0;font-family:Geist,Inter,system-ui,sans-serif;color:var(--personal-ink);background:var(--personal-bg)}
.personal-shell{min-height:100dvh;background:radial-gradient(ellipse at 0 0,#d9efe1 0%,transparent 60%),#f3f7f2}
.personal-shell.is-clinician{background:linear-gradient(180deg,#e3ede7 0,#f4f7f3 420px,#f4f7f3)}
.personal-toolbar{max-width:1500px;margin:auto;padding:18px 30px;display:grid;grid-template-columns:minmax(160px,1fr) auto minmax(160px,1fr);align-items:center;gap:12px}
.personal-brand{display:flex;align-items:center;gap:8px;text-decoration:none;color:#275d49;min-width:0}
.personal-brand img{width:42px;height:42px;object-fit:contain}
.personal-brand strong{display:block;font-family:'Instrument Serif',Georgia,serif;font-size:1.9rem;line-height:1}
.personal-brand small{font-size:.72rem;display:block;margin-top:3px;color:#52796b}
.personal-nav{display:flex;align-items:center;gap:4px;padding:4px;background:#fff9;border:1px solid #dce8df;border-radius:999px}
.personal-nav a,.personal-mobile-nav a{display:flex;align-items:center;justify-content:center;gap:7px;padding:9px 14px;min-height:42px;border-radius:999px;color:#3c6155;font-size:.82rem;font-weight:550;text-decoration:none}
.personal-nav a[aria-current=page]{background:#276c57;color:#fff;box-shadow:0 3px 8px #326f4d19}
.personal-nav a:hover{background:#e1eee4;color:#275d49}
.personal-nav a svg,.personal-mobile-nav a svg{width:17px;height:17px;flex:none}
.personal-session{display:flex;justify-content:end;align-items:center;gap:10px;min-width:0;font-size:.8rem}
.personal-session form button{padding:8px 13px;border-radius:999px;border:1px solid #b8d1c0;background:#fff9;color:#285c46;font-weight:600;min-height:40px}
.personal-session .name{max-width:150px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
.personal-content{width:100%;max-width:1500px;margin:0 auto;padding:5px 30px 36px;min-width:0}
.personal-mobile-nav{display:none}
.personal-status{margin:0 0 10px;background:#fff;border:1px solid #cbe0cf;padding:10px 14px;border-radius:12px;color:#2d624d;font-size:.85rem}
@media(max-width:1000px){.personal-toolbar{padding:15px 20px;grid-template-columns:auto 1fr auto}.personal-nav a{padding:8px 10px;font-size:.74rem}.personal-session .name{display:none}.personal-content{padding:5px 20px 30px}}
@media(max-width:767px){.personal-toolbar{display:flex;justify-content:space-between;padding:14px 15px}.personal-brand img{width:36px;height:36px}.personal-brand strong{font-size:1.6rem}.personal-nav{display:none}.personal-content{padding:6px 14px calc(94px + env(safe-area-inset-bottom))}.personal-mobile-nav{position:fixed;z-index:30;display:flex;align-items:center;justify-content:space-around;gap:4px;left:0;right:0;bottom:0;background:#fafffaed;border-top:1px solid #d5e4d7;backdrop-filter:blur(12px);padding:7px 6px calc(7px + env(safe-area-inset-bottom));}.personal-mobile-nav a{flex:1;display:flex;flex-direction:column;gap:3px;text-align:center;padding:6px 4px;font-size:.67rem;border-radius:12px;line-height:1.2;min-height:52px;min-width:0}.personal-mobile-nav a[aria-current=page]{background:#e0efe3;color:#1b5e43;font-weight:650}.personal-mobile-nav a svg{width:20px;height:20px}}
@media(prefers-reduced-motion:reduce){*{scroll-behavior:auto!important;animation-duration:.01ms!important}}
</style>
@include('partials.logout-confirmation-style')
    @stack('head')
</head>
<body>
<div class="personal-shell {{ $clinical?'is-clinician':'is-patient' }}">
<header class="personal-toolbar">
<a href="{{ route('account.show') }}" class="personal-brand"><img src="{{ asset('images/pharmasis-emblem-share.png') }}" alt=""><span><strong>Pharmasis</strong><small>{{ __('auth_ui.'.$roleKey) }}</small></span></a>
<nav class="personal-nav" aria-label="Pharmasis">
@foreach($nav as $item)<a href="{{ route($item['route']) }}" @if((request()->routeIs($item['route']) || ($item['route']==='account.settings' && request()->routeIs('patient.preferences.*')))) aria-current="page" @endif><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $item['icon'] }}"/></svg>{{ $item['label'] }}</a>@endforeach
</nav>
<div class="personal-session"><span class="name">{{ $user->name }}</span><form data-logout-confirm method="POST" action="{{ route('logout') }}">@csrf<button type="submit">{{ __('auth_ui.sign_out') }}</button></form></div>
</header>
<main class="personal-content">@if(session('status'))<p role="status" class="personal-status">{{ session('status') }}</p>@endif @yield('content')</main>
<nav class="personal-mobile-nav" aria-label="Pharmasis">
@foreach($nav as $item)<a href="{{ route($item['route']) }}" @if((request()->routeIs($item['route']) || ($item['route']==='account.settings' && request()->routeIs('patient.preferences.*')))) aria-current="page" @endif><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $item['icon'] }}"/></svg><span>{{ $item['label'] }}</span></a>@endforeach
</nav>
</div>
@stack('scripts')
    @include('partials.logout-confirmation')
</body>
</html>
