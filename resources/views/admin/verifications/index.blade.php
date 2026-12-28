@extends('layouts.admin')
@section('title', __('auth_ui.account_verification_queue'))
@section('content')
@include('admin.partials.management-charts')
<div class="management-workspace">
    <div class="management-heading"><div><h1 class="admin-title">{{ __('auth_ui.account_verification_queue') }}</h1><p class="admin-subtitle">{{ __('auth_ui.dashboard_manage_verification') }}</p></div><a href="{{ route('admin.users.index') }}" class="admin-btn">{{ __('auth_ui.dashboard_manage_users') }}</a></div>
    <div class="management-grid">
        <section class="management-card"><h2 class="management-label">{{ __('auth_ui.dashboard_verification_breakdown') }}</h2><div class="management-chart-body">@include('admin.partials.management-ring',['values'=>$snapshot['verification_counts'],'colors'=>['verified'=>'#388e70','pending'=>'#e1bb78','needs_information'=>'#d49772','draft'=>'#a2b9ad','other'=>'#d4e0d9'],'labels'=>['verified'=>__('auth_ui.dashboard_verified'),'pending'=>__('auth_ui.account_status_pending'),'needs_information'=>__('auth_ui.account_status_needs_information'),'draft'=>__('auth_ui.account_status_draft'),'other'=>__('auth_ui.dashboard_other')]])</div></section>
        <section class="management-card"><h2 class="management-label">{{ __('auth_ui.dashboard_queue_age') }}</h2><div class="management-chart-body"><strong class="management-number">{{ $snapshot['pending'] }}</strong>@php $peak=max(1,max($snapshot['queue_aging'])); @endphp @foreach($snapshot['queue_aging'] as $key=>$value)<div class="management-mini-row"><span>{{ __('auth_ui.dashboard_queue_'.$key) }}</span><strong>{{ $value }}</strong><div class="management-mini-track" aria-hidden="true"><span style="width:{{ $value/$peak*100 }}%"></span></div></div>@endforeach</div></section>
        <section class="management-card"><h2 class="management-label">{{ __('auth_ui.dashboard_audit_volume') }}</h2><div class="management-chart-body">@include('admin.partials.management-spark',['series'=>$snapshot['audit_daily']])</div></section>
        <section class="management-card"><h2 class="management-label">{{ __('auth_ui.dashboard_priority') }}</h2><div class="management-chart-body"><div class="management-legend">@foreach(['overdue_reviews'=>'dashboard_review_due','expiring_credentials'=>'dashboard_expiring','recent_denied_failed'=>'dashboard_denied_failed'] as $key=>$label)<div class="management-legend-row"><span>{{ __('auth_ui.'.$label) }}</span><strong class="management-number" style="font-size:1.2rem">{{ $snapshot['priorities'][$key] }}</strong></div>@endforeach</div></div></section>
    </div>
    <section class="management-list">
        <div class="management-list-heading"><nav class="management-tabs" aria-label="{{ __('auth_ui.account_verification_queue') }}"><a href="{{ route('admin.verifications.index') }}" @if($tab==='queue') aria-current="page" @endif>{{ __('admin_management.applications') }}</a><a href="{{ route('admin.verifications.index',['tab'=>'audit']) }}" @if($tab==='audit') aria-current="page" @endif>{{ __('admin_management.audit_log') }}</a></nav>
        @if($tab==='queue')<form class="management-controls" method="GET" action="{{ route('admin.verifications.index') }}"><input class="management-control" type="search" name="q" value="{{ $search }}" aria-label="{{ __('admin_management.search') }}" placeholder="{{ __('admin_management.search') }}"><select class="management-control" name="status" aria-label="{{ __('auth_ui.account_status') }}"><option value="">{{ __('auth_ui.admin_all') }}</option>@foreach($allStatuses as $st)<option value="{{ $st }}" @selected($statusFilter===$st)>{{ __('auth_ui.account_status_'.$st) }} ({{ $counts[$st] ?? 0 }})</option>@endforeach</select><button type="submit" class="admin-btn">{{ __('admin_management.filter') }}</button></form>@endif</div>
        @if($tab==='queue')
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead><tr>
                <th>{{ __('auth_ui.admin_applicant') }}</th><th>{{ __('auth_ui.admin_jurisdiction') }}</th><th>{{ __('auth_ui.admin_profession') }}</th><th>{{ __('auth_ui.account_status') }}</th><th>{{ __('auth_ui.admin_updated') }}</th><th class="text-end">{{ __('auth_ui.admin_action') }}</th>
            </tr></thead>
            <tbody>
                @forelse($profiles as $profile)
                @php $state=$profile->verification_status; if($state==='verified' && !$profile->isCurrentlyVerified()) $state='expired'; @endphp
                <tr>
                    <td class="admin-row-identity"><p class="admin-user-name">{{ $profile->legal_name }} @if($profile->is_synthetic)<span class="admin-status-chip">{{ __('auth_ui.account_synthetic') }}</span>@endif</p><p class="admin-user-email" dir="auto">{{ $profile->user?->email }}</p></td>
                    <td data-label="{{ __('auth_ui.admin_jurisdiction') }}">{{ $profile->jurisdiction }}</td>
                    <td data-label="{{ __('auth_ui.admin_profession') }}">{{ config('pharmasis_identity.professions.'.$profile->profession, $profile->profession) }}</td>
                    <td data-label="{{ __('auth_ui.account_status') }}"><span class="admin-status-chip" data-status="{{ $state }}">{{ __('auth_ui.account_status_'.$state) }}</span></td>
                    <td data-label="{{ __('auth_ui.admin_updated') }}" class="text-ink-600">{{ $profile->updated_at?->translatedFormat('d M Y') }}</td>
                    <td class="admin-row-action text-end"><a href="{{ route('admin.verifications.show', $profile) }}" class="admin-btn">{{ __('auth_ui.admin_review') }}</a></td>
                </tr>
                @empty<tr><td colspan="6" class="text-center py-6 text-ink-600">{{ __('auth_ui.admin_empty') }}</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    @include('admin.partials.management-pagination',['records'=>$profiles])
    @else
        <div class="admin-table-wrap"><table class="admin-table"><thead><tr><th>{{ __('auth_ui.dashboard_activity') }}</th><th>{{ __('auth_ui.admin_updated') }}</th><th>{{ __('auth_ui.account_status') }}</th></tr></thead><tbody>
        @forelse($recentAudit as $event)
        @php $category=str_starts_with($event->event_type,'auth.') || str_starts_with($event->event_type,'authz.') ? 'dashboard_event_auth' : (str_contains($event->event_type,'clinician') || str_contains($event->event_type,'verification') ? 'dashboard_event_verification' : 'dashboard_event_admin'); @endphp
        <tr><td class="admin-row-identity"><p class="admin-user-name">{{ __('auth_ui.'.$category) }}</p></td><td data-label="{{ __('auth_ui.admin_updated') }}">{{ $event->created_at?->translatedFormat('d M, H:i') }}</td><td data-label="{{ __('auth_ui.account_status') }}"><span class="admin-event-status" data-outcome="{{ $event->outcome }}">{{ __('auth_ui.dashboard_outcome_'.(in_array($event->outcome,['allowed','denied','failed','info'],true)? $event->outcome:'info')) }}</span></td></tr>
        @empty<tr><td colspan="3">{{ __('auth_ui.dashboard_empty') }}</td></tr>@endforelse
        </tbody></table></div>
        @include('admin.partials.management-pagination',['records'=>$recentAudit])
    @endif
    </section>
</div>
@endsection
