@extends('layouts.admin')

@section('title', 'Review Clinician Application')

@section('content')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('admin.verifications.index') }}" class="text-xs font-semibold text-primary hover:underline">&larr; Back to queue</a>
            <h1 class="text-2xl font-display text-ink-900 mt-1">
                {{ $profile->legal_name }}
                @if ($profile->is_synthetic)
                    <span class="ms-2 px-2 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-bold">SYNTHETIC</span>
                @endif
            </h1>
            <p class="text-xs text-ink-500">{{ $profile->user?->email }} · Current role: <span class="font-mono">{{ $profile->user?->role }}</span> · Status: <span class="font-mono">{{ $profile->verification_status }}</span></p>
        </div>
    </div>

    @if (session('status'))
        <div class="rounded-xl bg-teal-50 border border-teal-200 px-4 py-3 text-sm text-teal-800" role="status">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <div class="rounded-3xl bg-white/90 border border-slate-200/80 shadow-sm p-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div><p class="text-xs text-ink-500">Jurisdiction</p><p class="font-mono font-semibold">{{ $profile->jurisdiction }} ({{ $jurisdictionConfig['enabled'] ?? false ? 'enabled' : 'disabled — fail closed' }})</p></div>
        <div><p class="text-xs text-ink-500">Profession / specialization</p><p>{{ $profile->profession }} {{ $profile->specialization ? '· ' . $profile->specialization : '' }}</p></div>
        <div><p class="text-xs text-ink-500">STR number</p><p class="font-mono">{{ $profile->str_number ?? '—' }} {{ $profile->str_is_lifetime ? '(lifetime)' : '' }}</p></div>
        <div><p class="text-xs text-ink-500">STR ref</p><p class="font-mono text-xs break-all">{{ $profile->str_reference ?? '—' }}</p></div>
        <div><p class="text-xs text-ink-500">SIP number</p><p class="font-mono">{{ $profile->sip_number ?? '—' }}</p></div>
        <div><p class="text-xs text-ink-500">SIP expiry</p><p class="font-mono">{{ optional($profile->sip_expires_at)->toDateString() ?? '—' }}</p></div>
        <div><p class="text-xs text-ink-500">Practice location</p><p>{{ $profile->sip_practice_location ?? '—' }}</p></div>
        <div><p class="text-xs text-ink-500">Scope</p><p>{{ $profile->sip_scope ?? '—' }}</p></div>
    </div>

    <form method="POST" action="{{ route('admin.verifications.decide', $profile) }}" class="rounded-3xl bg-white/90 border border-slate-200/80 shadow-sm p-6 space-y-4">
        @csrf
        <h2 class="text-lg font-semibold text-ink-900">Record human reviewer decision</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="new_status" class="block text-xs font-semibold text-ink-700 mb-1">Decision status</label>
                <select id="new_status" name="new_status" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    <option value="needs_information">needs_information</option>
                    <option value="verified">verified (requires primary source)</option>
                    <option value="rejected">rejected</option>
                    <option value="suspended">suspended</option>
                    <option value="revoked">revoked</option>
                    <option value="expired">expired</option>
                </select>
            </div>
            <div>
                <label for="verification_source" class="block text-xs font-semibold text-ink-700 mb-1">Verification source</label>
                <select id="verification_source" name="verification_source" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                    @foreach ($verificationSources as $key => $label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="source_issuer" class="block text-xs font-semibold text-ink-700 mb-1">Source / issuer</label>
                <input id="source_issuer" name="source_issuer" type="text" value="{{ old('source_issuer') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
            </div>
            <div>
                <label for="evidence_ref" class="block text-xs font-semibold text-ink-700 mb-1">Private evidence ref (optional)</label>
                <input id="evidence_ref" name="evidence_ref" type="text" value="{{ old('evidence_ref') }}" class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm" />
            </div>
        </div>
        <div>
            <label for="decision_reason" class="block text-xs font-semibold text-ink-700 mb-1">Decision reason (required)</label>
            <textarea id="decision_reason" name="decision_reason" rows="3" required class="w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">{{ old('decision_reason') }}</textarea>
        </div>
        <label class="flex items-center gap-2 text-xs text-ink-700">
            <input type="checkbox" name="primary_source_confirmed" value="1" class="rounded border-slate-300 text-primary focus:ring-primary" />
            <span>I confirm primary-source verification was completed against an authorized regulator or issuer (never upload/OCR/AI alone).</span>
        </label>
        <button type="submit" class="btn-gradient rounded-xl px-5 py-2.5 text-sm font-semibold">Record decision</button>
    </form>
</div>
@endsection
