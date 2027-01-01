<?php

namespace App\Services\Identity;

use App\Models\AuditEvent;
use App\Models\ClinicianProfile;
use App\Models\User;

class AdminOverviewService
{
    public function snapshot(): array
    {
        $roles = User::query()->selectRaw('role, COUNT(*) AS total')->groupBy('role')->pluck('total', 'role');
        $statuses = User::query()->selectRaw('account_status, COUNT(*) AS total')->groupBy('account_status')->pluck('total', 'account_status');
        $pending = ClinicianProfile::query()->whereIn('verification_status', ['pending', 'needs_information'])->count();
        // Same current-access predicate as the clinician report gate.
        $verified = ClinicianProfile::query()
            ->where('verification_status', ClinicianProfile::STATUS_VERIFIED)
            ->whereHas('user', fn ($q) => $q->where('role', User::ROLE_CLINICIAN)
                ->where('account_status', User::STATUS_ACTIVE)->whereNull('suspended_at'))
            ->where(fn ($q) => $q->whereNull('sip_expires_at')->orWhereDate('sip_expires_at', '>', today()))
            ->where(fn ($q) => $q->where('str_is_lifetime', true)->orWhereNull('str_expires_at')->orWhereDate('str_expires_at', '>', today()))
            ->count();

        $firstDay = today()->subDays(6);
        $dailyRegistrations = User::query()
            ->whereBetween('created_at', [$firstDay, now()])
            ->selectRaw('DATE(created_at) AS registration_day, COUNT(*) AS total')
            ->groupByRaw('DATE(created_at)')
            ->pluck('total', 'registration_day');
        $registrations = collect(range(0, 6))->map(function ($offset) use ($firstDay, $dailyRegistrations) {
            $day = $firstDay->copy()->addDays($offset)->toDateString();
            return ['date' => $day, 'count' => (int) ($dailyRegistrations[$day] ?? 0)];
        })->all();

        $verificationStatuses = ClinicianProfile::query()
            ->selectRaw('verification_status, COUNT(*) AS total')
            ->groupBy('verification_status')->pluck('total', 'verification_status');
        $verificationCounts = [
            'verified' => $verified,
            'pending' => (int) ($verificationStatuses['pending'] ?? 0),
            'needs_information' => (int) ($verificationStatuses['needs_information'] ?? 0),
            'draft' => (int) ($verificationStatuses['draft'] ?? 0),
        ];
        $verificationCounts['other'] = max(0, (int) $verificationStatuses->sum() - array_sum($verificationCounts));

        $auditWindow = AuditEvent::query()->whereBetween('created_at', [$firstDay, now()]);
        $auditByDay = (clone $auditWindow)->selectRaw('DATE(created_at) AS event_day, COUNT(*) AS total')
            ->groupByRaw('DATE(created_at)')->pluck('total', 'event_day');
        $auditDaily = collect(range(0, 6))->map(function ($offset) use ($firstDay, $auditByDay) {
            $day = $firstDay->copy()->addDays($offset)->toDateString();
            return ['date' => $day, 'count' => (int) ($auditByDay[$day] ?? 0)];
        })->all();
        $auditOutcomes = (clone $auditWindow)->selectRaw('outcome, COUNT(*) AS total')->groupBy('outcome')->pluck('total', 'outcome');
        $auditCounts = collect(['allowed', 'denied', 'failed', 'info'])->mapWithKeys(fn ($key) => [$key => (int) ($auditOutcomes[$key] ?? 0)])->all();

        $accountEmailVerified = User::query()->whereNotNull('email_verified_at')->count();
        $waiting = ClinicianProfile::query()->whereIn('verification_status', ['pending', 'needs_information']);
        $queueAging = [
            'recent' => (clone $waiting)->where('updated_at', '>=', now()->subDay())->count(),
            'week' => (clone $waiting)->where('updated_at', '<', now()->subDay())->where('updated_at', '>=', now()->subDays(7))->count(),
            'older' => (clone $waiting)->where('updated_at', '<', now()->subDays(7))->count(),
        ];
        $reviewDue = ClinicianProfile::query()->where('verification_status', 'verified')
            ->whereNotNull('review_due_at')->whereDate('review_due_at', '<=', today())->count();
        $expiring = ClinicianProfile::query()->where('verification_status', 'verified')
            ->where(fn ($q) => $q->whereBetween('sip_expires_at', [today(), today()->addDays(30)])
                ->orWhere(fn ($p) => $p->where('str_is_lifetime', false)->whereBetween('str_expires_at', [today(), today()->addDays(30)])))
            ->count();
        $deniedToday = AuditEvent::query()->whereIn('outcome', ['denied', 'failed'])->where('created_at', '>=', now()->subDay())->count();

        // Aggregate and event categories only. No actor identifiers, metadata or clinical records.
        $events = AuditEvent::query()->select(['event_type', 'outcome', 'created_at'])
            ->latest('created_at')->orderByDesc('id')->limit(6)->get()->map(fn ($event) => [
                'category' => str_starts_with($event->event_type, 'auth.') || str_starts_with($event->event_type, 'authz.')
                    ? 'dashboard_event_auth'
                    : (str_contains($event->event_type, 'clinician') || str_contains($event->event_type, 'verification')
                        ? 'dashboard_event_verification' : 'dashboard_event_admin'),
                'outcome' => in_array($event->outcome, ['allowed', 'denied', 'failed', 'info'], true) ? $event->outcome : 'info',
                'at' => $event->created_at?->toIso8601String(),
            ])->values();

        return [
            'guest_usage' => app(\App\Services\Billing\GuestUsageAnalytics::class)->summary(),
            'total' => (int) $roles->sum(),
            'active' => (int) ($statuses['active'] ?? 0),
            'suspended' => (int) ($statuses['suspended'] ?? 0),
            'verified' => $verified,
            'pending' => $pending,
            'roles' => [
                'patient' => (int) ($roles['patient'] ?? 0),
                'clinician' => (int) ($roles['clinician'] ?? 0),
                'super_admin' => (int) ($roles['super_admin'] ?? 0),
            ],
            'registrations' => $registrations,
            'email_verification' => ['verified'=>$accountEmailVerified,'unverified'=>max(0,(int)$roles->sum()-$accountEmailVerified)],
            'queue_aging' => $queueAging,
            'priorities' => ['overdue_reviews'=>$reviewDue,'expiring_credentials'=>$expiring,'recent_denied_failed'=>$deniedToday],
            'verification_counts' => $verificationCounts,
            'audit_daily' => $auditDaily,
            'audit_outcomes' => $auditCounts,
            'events' => $events,
            'updated_at' => now()->toIso8601String(),
        ];
    }
}
