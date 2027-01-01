<?php

namespace App\Http\Controllers\Identity;

use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\ClinicianProfile;
use App\Models\User;
use App\Services\Identity\AccountService;
use App\Services\Identity\AdminOverviewService;
use App\Services\Identity\ClinicianVerificationService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminVerificationController extends Controller
{
    public function __construct(
        private ClinicianVerificationService $verifications,
        private AccountService $accounts,
        private AdminOverviewService $overview,
    ) {}

    public function index(Request $request): View
    {
        $statusFilter = $this->filter($request, 'status');
        $search = $this->filter($request, 'q');
        $tab = $request->query('tab') === 'audit' ? 'audit' : 'queue';
        if (! in_array($statusFilter, ClinicianProfile::ALL_STATUSES, true)) $statusFilter = '';

        $query = ClinicianProfile::query()
            ->with('user')
            ->orderByRaw("CASE verification_status WHEN 'pending' THEN 0 WHEN 'needs_information' THEN 1 WHEN 'draft' THEN 2 ELSE 3 END")
            ->orderByDesc('updated_at');

        if ($statusFilter !== '' && in_array($statusFilter, ClinicianProfile::ALL_STATUSES, true)) {
            $query->where('verification_status', $statusFilter);
        }

        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(fn ($q) => $q->whereRaw('LOWER(legal_name) LIKE ?', [$needle])
                ->orWhereHas('user', fn ($u) => $u->whereRaw('LOWER(email) LIKE ?', [$needle])));
        }
        $profiles = $query->paginate(6)->withQueryString();

        $counts = ClinicianProfile::query()
            ->selectRaw('verification_status, COUNT(*) AS total')
            ->groupBy('verification_status')
            ->pluck('total', 'verification_status')
            ->toArray();

        $recentAudit = AuditEvent::query()
            ->select(['id', 'event_type', 'outcome', 'created_at'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(6, ['*'], 'audit_page')->withQueryString();

        return view('admin.verifications.index', [
            'profiles' => $profiles,
            'snapshot' => $this->overview->snapshot(),
            'search' => $search,
            'tab' => $tab,
            'counts' => $counts,
            'statusFilter' => $statusFilter,
            'allStatuses' => ClinicianProfile::ALL_STATUSES,
            'recentAudit' => $recentAudit,
            'refreshedAt' => now(),
            'userCount' => User::query()->count(),
        ]);
    }

    public function show(ClinicianProfile $profile): View
    {
        $profile->load(['user', 'verifier', 'verifications.reviewer']);

        return view('admin.verifications.show', [
            'profile' => $profile,
            'jurisdictionConfig' => config("pharmasis_identity.jurisdictions.{$profile->jurisdiction}", []),
            'verificationSources' => config('pharmasis_identity.verification_sources', []),
        ]);
    }

    public function decide(Request $request, ClinicianProfile $profile): RedirectResponse
    {
        $validated = $request->validate([
            'new_status' => ['required', 'string', 'in:pending,needs_information,verified,rejected,expired,suspended,revoked'],
            'verification_source' => ['required', 'string', 'max:64'],
            'source_issuer' => ['nullable', 'string', 'max:255'],
            'evidence_ref' => ['nullable', 'string', 'max:255'],
            'credential_scope' => ['nullable', 'string', 'max:255'],
            'primary_source_confirmed' => ['nullable', 'boolean'],
            'decision_reason' => ['required', 'string', 'max:1000'],
            'expires_at' => ['nullable', 'date'],
            'review_due_at' => ['nullable', 'date'],
        ]);

        try {
            $this->verifications->decide($request->user(), $profile, [
                ...$validated,
                'primary_source_confirmed' => $request->boolean('primary_source_confirmed'),
                'is_synthetic' => $profile->is_synthetic || app()->environment(['local', 'testing']),
            ]);
        } catch (DomainException $e) {
            return back()->withInput()->withErrors(['decision' => $e->getMessage()]);
        }

        return redirect()->route('admin.verifications.show', $profile)
            ->with('status', "Verification status updated to '{$validated['new_status']}'.");
    }

    public function users(Request $request): View
    {
        $search = $this->filter($request, 'q');
        $role = $this->filter($request, 'role');
        $status = $this->filter($request, 'status');
        if (! in_array($role, ['patient', 'clinician', 'super_admin'], true)) $role = '';
        if (! in_array($status, ['active', 'suspended'], true)) $status = '';
        $query = User::query()->with('clinicianProfile')->latest()->orderByDesc('id');
        if ($search !== '') {
            $needle = '%'.mb_strtolower($search).'%';
            $query->where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', [$needle])->orWhereRaw('LOWER(email) LIKE ?', [$needle]));
        }
        if ($role !== '') $query->where('role', $role);
        if ($status !== '') $query->where('account_status', $status);
        $snapshot = $this->overview->snapshot();
        return view('admin.users.index', [
            'users' => $query->paginate(6)->withQueryString(),
            'snapshot' => $snapshot,
            'guestDirectory' => app(\App\Services\Billing\GuestUsageAnalytics::class)->anonymousDirectory(),
            'roleCounts' => $snapshot['roles'],
            'search' => $search,
            'roleFilter' => $role,
            'statusFilter' => $status,
            'refreshedAt' => now(),
        ]);
    }

    private function filter(Request $request, string $key): string
    {
        $value = $request->query($key, '');
        return is_string($value) ? mb_substr(trim($value), 0, 120) : '';
    }

    public function updateUserStatus(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'account_status' => ['required', 'string', 'in:active,suspended'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $this->accounts->setAccountStatus(
                $request->user(),
                $user,
                $validated['account_status'],
                $validated['reason']
            );
        } catch (DomainException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        return back()->with('status', "Account status updated to '{$validated['account_status']}'.");
    }
}
