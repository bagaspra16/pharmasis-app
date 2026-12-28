@if (session('status'))
    <div class="mb-5 rounded-xl border border-teal-200 bg-teal-50/90 px-3.5 py-2.5 text-sm text-teal-900 leading-snug" role="status" aria-live="polite">
        {{ session('status') }}
    </div>
@endif

@if ($errors->any())
    <div class="mb-5 rounded-xl border border-rose-200 bg-rose-50/90 px-3.5 py-2.5 text-sm text-rose-900 leading-snug" role="alert">
        @if ($errors->count() === 1)
            <p>{{ $errors->first() }}</p>
        @else
            <ul class="list-disc ps-4 space-y-1">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
    </div>
@endif
