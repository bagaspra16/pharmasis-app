@extends('layouts.app')

@section('title', ($errorTitle ?? 'Database unavailable') . ' | Pharmasis')

@section('content')
<section aria-labelledby="catalog-unavailable" class="max-w-2xl mx-auto px-4 pt-28 pb-16 sm:pt-32 text-center">
    <div class="rounded-2xl border border-slate-200 bg-white px-6 py-10 sm:px-12 sm:py-14">
        <svg aria-hidden="true" class="w-9 h-9 text-teal-800 mx-auto mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
        </svg>
        <p class="text-xs uppercase tracking-[.15em] font-semibold text-teal-800 mb-3">Pharmasis / Reference catalog</p>
        <h1 id="catalog-unavailable" class="font-display text-3xl sm:text-4xl text-ink-900 leading-tight">{{ $errorTitle ?? "Database temporarily unavailable" }}</h1>
        <p class="mt-3 text-sm text-slate-600 max-w-md mx-auto leading-relaxed">
            {{ $errorMessage ?? "The reference database cannot be reached right now. Please try again in a moment." }} An unavailable record does not mean a medicine is safe or absent from other sources.
        </p>
        <div class="flex flex-wrap items-center justify-center gap-3 mt-6">
            <button type="button" onclick="window.location.reload()"
                class="min-h-[44px] px-5 bg-[#0b3b40] text-white text-sm font-semibold rounded-lg hover:bg-teal-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                Try again
            </button>
            <a href="{{ route('home') }}"
                class="inline-flex items-center min-h-[44px] px-4 text-teal-800 text-sm font-semibold rounded-lg hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-teal-700">
                Go to home
            </a>
        </div>
    </div>
</section>
@endsection
