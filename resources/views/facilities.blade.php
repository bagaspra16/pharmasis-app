@extends('layouts.app')

@section('title', 'Nearby Healthcare Facilities')

@section('content')
<div class="min-h-screen bg-[#f4f9f9] text-ink-900">
    <div class="max-w-[1600px] mx-auto px-4 sm:px-6 lg:px-8 pt-24 pb-12">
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
