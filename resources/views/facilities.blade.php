@extends('layouts.app')

@section('title', 'Nearby Healthcare Facilities')

@section('content')
<div class="min-h-screen text-ink-900">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-24 sm:pt-28 pb-12">
        @if (config('facilities.enabled'))
            @include('partials.facility-page', ['preset' => request('type') === 'emergency' ? 'emergency' : 'all'])
            @include('partials.facility-finder-script')
            @include('partials.facility-page-script')
        @else
            <p class="text-sm text-ink-700">{{ trans('facilities.errors.unavailable') }}</p>
        @endif
    </div>
</div>
@endsection
