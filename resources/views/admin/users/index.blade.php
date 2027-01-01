@extends('layouts.admin')
@section('title', __('auth_ui.account_users'))
@section('content')
@include('admin.partials.management-charts')
<div class="management-workspace">
    <div class="management-heading"><div><h1 class="admin-title">{{ __('auth_ui.account_users') }}</h1><p class="admin-subtitle">{{ __('auth_ui.dashboard_manage_users') }}</p></div><a href="{{ route('admin.verifications.index') }}" class="admin-btn">{{ __('auth_ui.account_verification_queue') }}</a></div>
    <div class="management-grid">
        <section class="management-card"><h2 class="management-label">{{ __('auth_ui.dashboard_roles') }}</h2><div class="management-chart-body">@include('admin.partials.management-ring',['values'=>$snapshot['roles'],'colors'=>['patient'=>'#368d70','clinician'=>'#83bc9e','super_admin'=>'#bca574'],'labels'=>['patient'=>__('auth_ui.account_patient_role'),'clinician'=>__('auth_ui.account_clinician_role'),'super_admin'=>__('auth_ui.account_admin_role')]])</div></section>
        <section class="management-card"><h2 class="management-label">{{ __('auth_ui.account_status') }}</h2><div class="management-chart-body">@php $activePct=$snapshot['total'] ? $snapshot['active']/$snapshot['total']*100 : 0; @endphp<strong class="management-number">{{ round($activePct) }}%</strong><div class="management-bar" aria-hidden="true"><span style="width:{{ $activePct }}%;background:#348d71"></span><span style="width:{{ $snapshot['total'] ? $snapshot['suspended']/$snapshot['total']*100 : 0 }}%;background:#d7a083"></span></div><div class="management-legend"><div class="management-legend-row"><span>{{ __('auth_ui.dashboard_active') }}</span><strong>{{ $snapshot['active'] }}</strong></div><div class="management-legend-row"><span>{{ __('auth_ui.dashboard_suspended') }}</span><strong>{{ $snapshot['suspended'] }}</strong></div></div></div></section>
        <section class="management-card"><h2 class="management-label">{{ __('auth_ui.dashboard_email_coverage') }}</h2><div class="management-chart-body">@php $emailPct=$snapshot['total'] ? $snapshot['email_verification']['verified']/$snapshot['total']*100 : 0; @endphp<strong class="management-number">{{ round($emailPct) }}%</strong><div class="management-bar" aria-hidden="true"><span style="width:{{ $emailPct }}%;background:#448e73"></span></div><div class="management-legend"><div class="management-legend-row"><span>{{ __('admin_management.verified') }}</span><strong>{{ $snapshot['email_verification']['verified'] }}</strong></div><div class="management-legend-row"><span>{{ __('admin_management.unverified') }}</span><strong>{{ $snapshot['email_verification']['unverified'] }}</strong></div></div></div></section>
        <section class="management-card"><h2 class="management-label">{{ __('auth_ui.dashboard_new_accounts') }}</h2><div class="management-chart-body">@include('admin.partials.management-spark',['series'=>$snapshot['registrations']])</div></section>
    </div>
    <section class="management-list" id="guest-browsers">
        <div class="management-list-heading"><div><h2>{{ __('admin_analytics.guest_directory') }}</h2><p class="admin-panel-subtitle">{{ __('admin_analytics.guest_scope', ['days'=>$snapshot['guest_usage']['window_days']]) }}</p></div>
        <strong class="management-number">{{ $snapshot['guest_usage']['available'] ? number_format($snapshot['guest_usage']['no_sign_in']) : '—' }}</strong></div>
        @if($snapshot['guest_usage']['available'])
            @unless($snapshot['guest_usage']['tracking_enabled'])<p class="admin-panel-subtitle mb-2">{{ __('admin_analytics.guest_tracking_disabled') }}</p>@endunless
            <div class="grid gap-2 sm:grid-cols-3 text-xs text-slate-700 mb-2">
                <div>{{ __('admin_analytics.guest_total') }}: <strong>{{ number_format($snapshot['guest_usage']['browsers']) }}</strong></div>
                <div>{{ __('admin_analytics.guest_signed_in') }}: <strong>{{ number_format($snapshot['guest_usage']['observed_sign_in']) }}</strong></div>
                <div>{{ __('admin_analytics.guest_actions') }}: <strong>{{ number_format($snapshot['guest_usage']['successful_actions']) }}</strong></div>
            </div>
            <details open class="text-sm">
                <summary class="cursor-pointer font-semibold text-primary-deep">{{ __('admin_analytics.guest_directory_limit') }}</summary>
                <div class="admin-table-wrap mt-2"><table class="admin-table"><thead><tr>
                    <th>{{ __('admin_analytics.guest_alias') }}</th><th>{{ __('admin_analytics.guest_last_seen') }}</th><th>{{ __('admin_analytics.guest_completed') }}</th><th>{{ __('admin_analytics.guest_remaining') }}</th>
                </tr></thead><tbody>
                @forelse($guestDirectory as $guest)
                    <tr><td class="admin-row-identity">{{ $guest['label'] }}</td><td data-label="{{ __('admin_analytics.guest_last_seen') }}">{{ \Illuminate\Support\Carbon::parse($guest['last_seen'])->locale(app()->getLocale())->translatedFormat('d M Y') }}</td><td data-label="{{ __('admin_analytics.guest_completed') }}">{{ number_format($guest['successful_actions']) }}</td><td data-label="{{ __('admin_analytics.guest_remaining') }}">{{ $guest['remaining']===null?'—':number_format($guest['remaining']) }}</td></tr>
                @empty <tr><td colspan="4">{{ __('admin_analytics.guest_none') }}</td></tr> @endforelse
                </tbody></table></div>
                @include('admin.partials.management-pagination',['records'=>$guestDirectory])
            </details>
            <p class="admin-panel-subtitle mt-2">{{ __('admin_analytics.guest_conversion') }}</p>
        @else <p class="text-sm">{{ __('admin_analytics.guest_unavailable') }}</p> @endif
    </section>
    @if (session('status'))<div class="rounded-xl bg-teal-50 border border-teal-200 px-4 py-3 text-sm text-teal-800" role="status">{{ session('status') }}</div>@endif
    @if ($errors->any())<div class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-800" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <section class="management-list">
        <div class="management-list-heading"><h2>{{ __('admin_management.user_directory') }}</h2><form class="management-controls" method="GET" action="{{ route('admin.users.index') }}"><input class="management-control" type="search" name="q" value="{{ $search }}" aria-label="{{ __('admin_management.search') }}" placeholder="{{ __('admin_management.search') }}"><select class="management-control" name="role" aria-label="{{ __('auth_ui.admin_role') }}"><option value="">{{ __('auth_ui.admin_role') }}: {{ __('auth_ui.admin_all') }}</option>@foreach(['patient'=>'account_patient_role','clinician'=>'account_clinician_role','super_admin'=>'account_admin_role'] as $role=>$key)<option value="{{ $role }}" @selected($roleFilter===$role)>{{ __('auth_ui.'.$key) }}</option>@endforeach</select><select class="management-control" name="status" aria-label="{{ __('auth_ui.account_status') }}"><option value="">{{ __('auth_ui.account_status') }}: {{ __('auth_ui.admin_all') }}</option><option value="active" @selected($statusFilter==='active')>{{ __('auth_ui.account_active') }}</option><option value="suspended" @selected($statusFilter==='suspended')>{{ __('auth_ui.account_suspended_status') }}</option></select><button class="admin-btn" type="submit">{{ __('admin_management.filter') }}</button></form></div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr>
                <th>{{ __('auth_ui.admin_user') }}</th><th>{{ __('auth_ui.admin_role') }}</th><th>{{ __('auth_ui.account_status') }}</th><th>{{ __('auth_ui.account_clinician_verification') }}</th><th class="text-end">{{ __('auth_ui.admin_action') }}</th>
            </tr></thead>
            <tbody>
                @forelse($users as $u)
                @php
                    $roleKey = match($u->role) { 'super_admin'=>'account_admin_role','clinician'=>'account_clinician_role',default=>'account_patient_role' };
                    $state = $u->clinicianProfile?->verification_status;
                    if($state==='verified' && !$u->clinicianProfile->isCurrentlyVerified()) $state='expired';
                @endphp
                <tr>
                    <td class="admin-row-identity"><p class="admin-user-name">{{ $u->name }}</p><p class="admin-user-email" dir="auto">{{ $u->email }}</p></td>
                    <td data-label="{{ __('auth_ui.admin_role') }}">{{ __('auth_ui.'.$roleKey) }}</td>
                    <td data-label="{{ __('auth_ui.account_status') }}"><span class="admin-status-chip" data-status="{{ $u->account_status }}">{{ __($u->isActive() ? 'auth_ui.account_active' : 'auth_ui.account_suspended_status') }}</span></td>
                    <td data-label="{{ __('auth_ui.account_clinician_verification') }}">@if($state)<span class="admin-status-chip" data-status="{{ $state }}">{{ __('auth_ui.account_status_'.$state) }}</span>@else — @endif</td>
                    <td class="admin-row-action text-end">
                        @if($u->role !== \App\Models\User::ROLE_SUPER_ADMIN && auth()->id() !== $u->id)
                            <details class="text-start">
                                <summary class="cursor-pointer text-xs font-semibold {{ $u->isActive() ? 'text-rose-700' : 'text-primary-deep' }}">{{ __($u->isActive() ? 'auth_ui.admin_suspend' : 'auth_ui.admin_reactivate') }}</summary>
                                <form method="POST" action="{{ route('admin.users.status', $u->public_id) }}" class="mt-2 min-w-[140px] space-y-2">
                                    @csrf
                                    <input type="hidden" name="account_status" value="{{ $u->isActive() ? 'suspended' : 'active' }}">
                                    <label class="block text-xs" for="reason-{{ $u->public_id }}">{{ __('auth_ui.admin_reason') }}</label>
                                    <input id="reason-{{ $u->public_id }}" name="reason" type="text" required maxlength="500" class="auth-input text-xs">
                                    <button type="submit" class="admin-btn text-xs">{{ __($u->isActive() ? 'auth_ui.admin_suspend' : 'auth_ui.admin_reactivate') }}</button>
                                </form>
                            </details>
                        @else — @endif
                    </td>
                </tr>
                @empty<tr><td colspan="5">{{ __('auth_ui.admin_empty') }}</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.management-pagination',['records'=>$users])
    </section>
</div>
@endsection
